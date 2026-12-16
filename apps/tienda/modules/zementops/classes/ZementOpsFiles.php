<?php

/**
 * Documentos de la operación (por ahora, justificantes de cobro), fuera de la parte pública:
 * var/modules/zementops/<carpeta>/, con nombre aleatorio. Solo los descarga el panel.
 */

declare(strict_types=1);

final class ZementOpsFiles
{
    /** Tipos admitidos por su contenido, con su extensión. */
    public const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public const RECEIPTS = 'receipts';

    public static function dir(string $folder): string
    {
        return _PS_ROOT_DIR_ . '/var/modules/zementops/' . $folder;
    }

    public static function ensureDirs(): void
    {
        foreach ([dirname(self::dir(self::RECEIPTS)), self::dir(self::RECEIPTS)] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException("No se pudo crear {$dir}");
            }
            if (!is_file($dir . '/.htaccess')) {
                file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
            }
        }
    }

    /**
     * Guarda un fichero subido (PDF, JPG o PNG).
     *
     * @param array{tmp_name?: string, error?: int, name?: string} $upload entrada de $_FILES
     *
     * @return array{file: string, name: string}|null null si no se ha subido nada
     */
    public static function store(array $upload, string $folder): ?array
    {
        $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '')) {
            throw new RuntimeException('No se pudo subir el justificante (error ' . $error . ').');
        }
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if (!isset(self::TYPES[$mime])) {
            throw new RuntimeException('El justificante tiene que ser PDF, JPG o PNG.');
        }
        self::ensureDirs();
        $file = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($upload['tmp_name'], self::dir($folder) . '/' . $file)) {
            throw new RuntimeException('No se pudo guardar el justificante.');
        }

        return ['file' => $file, 'name' => mb_substr(basename((string) ($upload['name'] ?? $file)), 0, 255)];
    }

    /** Envía el fichero para descargarlo y termina. */
    public static function download(string $folder, string $file, string $name): never
    {
        $path = self::dir($folder) . '/' . basename($file);
        if ($file === '' || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        $mime = (string) array_search(pathinfo($path, PATHINFO_EXTENSION), self::TYPES, true);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name ?: $file) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
