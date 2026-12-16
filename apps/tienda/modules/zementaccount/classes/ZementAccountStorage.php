<?php

/**
 * Ficheros de los vídeos, fuera de la parte pública de la tienda (var/ no se sirve: responde 403,
 * y cada carpeta lleva además su .htaccess). Solo los entrega el controlador «video» a quien
 * tiene acceso, con peticiones por rangos para poder avanzar y para Safari.
 *
 * - videos/: los publicados, con nombre aleatorio.
 * - inbox/: los que se suben por SFTP cuando pesan más de lo que admite el formulario del panel;
 *   el panel los lista y, al elegir uno, lo mueve a videos/.
 */

declare(strict_types=1);

final class ZementAccountStorage
{
    /** Tipos admitidos por su contenido (finfo), con la extensión con la que se guardan. */
    public const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private const CHUNK = 1048576;

    public static function root(): string
    {
        return _PS_ROOT_DIR_ . '/var/modules/zementaccount';
    }

    public static function videoDir(): string
    {
        return self::root() . '/videos';
    }

    public static function inboxDir(): string
    {
        return self::root() . '/inbox';
    }

    /** Crea las carpetas con su .htaccess (Apache) que niega el acceso directo. */
    public static function ensureDirs(): void
    {
        foreach ([self::root(), self::videoDir(), self::inboxDir()] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException("No se pudo crear {$dir}");
            }
            if (!is_file($dir . '/.htaccess')) {
                file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
            }
        }
    }

    /**
     * Guarda un fichero subido desde el panel si su contenido es de uno de los tipos dados.
     *
     * @param array{tmp_name?: string, error?: int, size?: int} $upload entrada de $_FILES
     * @param array<string, string> $types tipo MIME => extensión
     *
     * @return array{file: string, mime: string, size: int}
     */
    public static function storeUpload(array $upload, array $types): array
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '')) {
            throw new RuntimeException(self::uploadError((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        return self::place($upload['tmp_name'], $types, true);
    }

    /**
     * Mueve a la carpeta de vídeos un fichero de la bandeja de entrada (subido por SFTP).
     *
     * @return array{file: string, mime: string, size: int}
     */
    public static function takeFromInbox(string $name): array
    {
        $name = basename($name);
        if (!in_array($name, self::inbox(), true)) {
            throw new RuntimeException('Ese fichero ya no está en la carpeta de subida.');
        }

        return self::place(self::inboxDir() . '/' . $name, self::VIDEO_TYPES, false);
    }

    /** @return list<string> ficheros de vídeo que esperan en la bandeja de entrada */
    public static function inbox(): array
    {
        self::ensureDirs();
        $files = [];
        foreach (scandir(self::inboxDir()) ?: [] as $file) {
            if ($file[0] !== '.' && is_file(self::inboxDir() . '/' . $file)
                && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::VIDEO_TYPES, true)) {
                $files[] = $file;
            }
        }
        sort($files);

        return $files;
    }

    public static function path(string $file): ?string
    {
        $path = self::videoDir() . '/' . basename($file);

        return $file !== '' && is_file($path) ? $path : null;
    }

    public static function remove(string $file): void
    {
        $path = self::path($file);
        if ($path !== null) {
            unlink($path);
        }
    }

    /**
     * Envía el fichero al navegador, entero o por el rango pedido (Range: bytes=a-b), y termina.
     * Sin caché compartida: el contenido es solo para clientes con acceso.
     */
    public static function stream(string $path, string $mime): never
    {
        $size = (int) filesize($path);
        $start = 0;
        $end = $size - 1;

        if (preg_match('/^bytes=(\d*)-(\d*)$/', (string) ($_SERVER['HTTP_RANGE'] ?? ''), $range)) {
            if ($range[1] === '' && $range[2] !== '') {
                $start = max(0, $size - (int) $range[2]);
            } else {
                $start = (int) $range[1];
                $end = $range[2] === '' ? $end : min($end, (int) $range[2]);
            }
            if ($start > $end || $start >= $size) {
                header('HTTP/1.1 416 Range Not Satisfiable');
                header("Content-Range: bytes */{$size}");
                exit;
            }
            header('HTTP/1.1 206 Partial Content');
            header("Content-Range: bytes {$start}-{$end}/{$size}");
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . ($end - $start + 1));
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline');

        $handle = fopen($path, 'rb');
        fseek($handle, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($handle) && !connection_aborted()) {
            $chunk = fread($handle, min(self::CHUNK, $left));
            echo $chunk;
            flush();
            $left -= strlen($chunk);
        }
        fclose($handle);
        exit;
    }

    /**
     * @param array<string, string> $types
     *
     * @return array{file: string, mime: string, size: int}
     */
    private static function place(string $source, array $types, bool $uploaded): array
    {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($source);
        if (!isset($types[$mime])) {
            throw new RuntimeException('Tipo de fichero no admitido (' . ($mime ?: 'desconocido') . '). Admitidos: ' . implode(', ', array_unique($types)) . '.');
        }

        self::ensureDirs();
        $file = bin2hex(random_bytes(16)) . '.' . $types[$mime];
        $target = self::videoDir() . '/' . $file;
        $moved = $uploaded ? move_uploaded_file($source, $target) : rename($source, $target);
        if (!$moved) {
            throw new RuntimeException('No se pudo guardar el fichero en el servidor.');
        }
        @chmod($target, 0664);

        return ['file' => $file, 'mime' => $mime, 'size' => (int) filesize($target)];
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El fichero supera el tamaño máximo de subida del servidor ('
                . ini_get('upload_max_filesize') . '). Súbelo por SFTP a la carpeta de subida y elígelo en la lista.',
            UPLOAD_ERR_NO_FILE => 'No se ha elegido ningún fichero.',
            UPLOAD_ERR_PARTIAL => 'La subida se ha cortado. Inténtalo de nuevo.',
            default => 'No se pudo subir el fichero (error ' . $code . ').',
        };
    }
}
