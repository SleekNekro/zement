<?php

/**
 * Documentos de la operación (justificantes de cobro y albaranes firmados), fuera de la parte
 * pública: var/modules/zementops/<carpeta>/, con nombre aleatorio. Los descarga el panel; el
 * albarán firmado lo sube Satine desde su enlace.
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
    public const SIGNED = 'signed';

    public static function dir(string $folder): string
    {
        return _PS_ROOT_DIR_ . '/var/modules/zementops/' . $folder;
    }

    public static function ensureDirs(): void
    {
        foreach ([dirname(self::dir(self::RECEIPTS)), self::dir(self::RECEIPTS), self::dir(self::SIGNED)] as $dir) {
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
     * @param string $label cómo se llama el documento en los mensajes de error
     *
     * @return array{file: string, name: string}|null null si no se ha subido nada
     */
    public static function store(array $upload, string $folder, string $label = 'el justificante'): ?array
    {
        $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('No se pudo subir ' . $label . ': pesa demasiado. Prueba con una foto más pequeña o un PDF.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '')) {
            throw new RuntimeException('No se pudo subir ' . $label . ' (error ' . $error . ').');
        }
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if (!isset(self::TYPES[$mime])) {
            throw new RuntimeException(ucfirst($label) . ' tiene que ser PDF, JPG o PNG.');
        }
        self::ensureDirs();
        $file = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($upload['tmp_name'], self::dir($folder) . '/' . $file)) {
            throw new RuntimeException('No se pudo guardar ' . $label . '.');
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
