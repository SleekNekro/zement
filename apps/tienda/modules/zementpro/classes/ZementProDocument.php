<?php

/**
 * Documento de verificación profesional (certificado de situación censal de la AEAT o modelo
 * 036/037): solo cuando el NIF es español y VIES no lo encuentra.
 *
 * - PDF, JPG o PNG de 5 MB como máximo; el tipo se comprueba con finfo (contenido), no por la
 *   extensión.
 * - Se guarda en var/modules/zementpro/documents/, que la web no sirve (var/ lleva «Require all
 *   denied» y la carpeta su propio .htaccess), con un nombre aleatorio: nunca el original.
 * - Se descarga solo desde el panel (AdminZementProRequests) y se borra al decidir la solicitud,
 *   al borrar el cliente o a los 60 días en revisión (ZementPro::purgeDocuments).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ZementProDocument
{
    public const FIELD = 'zm_pro_document';
    public const MAX_BYTES = 5 * 1024 * 1024;

    /** Días que un documento puede seguir en disco con la solicitud en revisión. */
    public const KEEP_DAYS = 60;

    /** Tipos aceptados (MIME comprobado → extensión en disco). */
    private const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /** Error del fichero subido (clave de ZementProStrings), o null si es válido o no se ha subido. */
    public static function validate(?array $file): ?string
    {
        if (!self::isUploaded($file)) {
            return null;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'errorDocumentSize'
                : 'errorDocumentUpload';
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            return 'errorDocumentSize';
        }

        return self::mimeOf((string) $file['tmp_name']) === null ? 'errorDocumentType' : null;
    }

    /** @param array<string, mixed>|null $file entrada de $_FILES */
    public static function isUploaded(?array $file): bool
    {
        return is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Guarda el fichero (ya validado) con un nombre aleatorio.
     *
     * @return array{name: string, mime: string}|null
     */
    public static function store(array $file): ?array
    {
        $mime = self::mimeOf((string) $file['tmp_name']);
        if ($mime === null || !self::ensureDirectory()) {
            return null;
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        $target = self::directory() . $name;
        $moved = is_uploaded_file((string) $file['tmp_name'])
            ? move_uploaded_file((string) $file['tmp_name'], $target)
            : rename((string) $file['tmp_name'], $target); // Solo en las pruebas de línea de comandos.

        if (!$moved) {
            return null;
        }
        @chmod($target, 0640);

        return ['name' => $name, 'mime' => $mime];
    }

    public static function path(string $name): ?string
    {
        // El nombre lo genera store(): hexadecimal y extensión conocida. Nada de rutas.
        if (!preg_match('/^[0-9a-f]{32}\.(pdf|jpg|png)$/', $name)) {
            return null;
        }
        $path = self::directory() . $name;

        return is_file($path) ? $path : null;
    }

    public static function delete(string $name): void
    {
        $path = self::path($name);
        if ($path !== null) {
            @unlink($path);
        }
    }

    public static function directory(): string
    {
        return _PS_ROOT_DIR_ . '/var/modules/zementpro/documents/';
    }

    private static function mimeOf(string $path): ?string
    {
        if ($path === '' || !is_file($path)) {
            return null;
        }
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);

        return isset(self::TYPES[$mime]) ? $mime : null;
    }

    /** Crea la carpeta con su propio cierre (además del de var/). */
    private static function ensureDirectory(): bool
    {
        $directory = self::directory();
        if (!is_dir($directory) && !@mkdir($directory, 0750, true)) {
            return false;
        }
        if (!is_file($directory . '.htaccess')) {
            file_put_contents($directory . '.htaccess', "Require all denied\n");
        }
        if (!is_file($directory . 'index.php')) {
            file_put_contents($directory . 'index.php', "<?php\nheader('HTTP/1.1 403 Forbidden');\nexit;\n");
        }

        return is_writable($directory);
    }
}
