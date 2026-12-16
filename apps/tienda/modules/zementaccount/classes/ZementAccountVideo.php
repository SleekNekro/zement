<?php

/**
 * Vídeo de aplicación: título y descripción en cada idioma, fichero de vídeo (y portada opcional)
 * guardados fuera de la parte pública (ZementAccountStorage) y orden en la lista.
 */

declare(strict_types=1);

class ZementAccountVideo extends ObjectModel
{
    public const TABLE = 'zementaccount_video';

    /** @var string|array<int, string> */
    public $title;

    /** @var string|array<int, string> */
    public $description;

    /** @var string nombre del fichero en la carpeta de vídeos */
    public $file = '';

    /** @var string tipo MIME comprobado al subirlo */
    public $mime = '';

    /** @var int bytes */
    public $size = 0;

    /** @var string portada opcional (imagen) en la misma carpeta */
    public $poster = '';

    /** @var int */
    public $position = 0;

    /** @var bool */
    public $active = true;

    /** @var string */
    public $date_add;

    /** @var string */
    public $date_upd;

    public static $definition = [
        'table' => self::TABLE,
        'primary' => 'id_zementaccount_video',
        'multilang' => true,
        'fields' => [
            'file' => ['type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 100],
            'mime' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 40],
            'size' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'poster' => ['type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 100],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'title' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'required' => true, 'size' => 160],
            'description' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 2000],
        ],
    ];

    public static function createTables(): void
    {
        $db = Db::getInstance();
        $engine = _MYSQL_ENGINE_;
        $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . "` (
            `id_zementaccount_video` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `file` VARCHAR(100) NOT NULL DEFAULT '',
            `mime` VARCHAR(40) NOT NULL DEFAULT '',
            `size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `poster` VARCHAR(100) NOT NULL DEFAULT '',
            `position` INT UNSIGNED NOT NULL DEFAULT 0,
            `active` TINYINT(1) NOT NULL DEFAULT 1,
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_zementaccount_video`)
        ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4");
        $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . "_lang` (
            `id_zementaccount_video` INT UNSIGNED NOT NULL,
            `id_lang` INT UNSIGNED NOT NULL,
            `title` VARCHAR(160) NOT NULL DEFAULT '',
            `description` TEXT NULL,
            PRIMARY KEY (`id_zementaccount_video`, `id_lang`)
        ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Vídeos publicados, en su orden, con el título y la descripción del idioma.
     *
     * @return list<array<string, mixed>>
     */
    public static function published(int $idLang): array
    {
        return Db::getInstance()->executeS(
            'SELECT v.id_zementaccount_video AS id, v.mime, v.poster, vl.title, vl.description
            FROM `' . _DB_PREFIX_ . self::TABLE . '` v
            JOIN `' . _DB_PREFIX_ . self::TABLE . '_lang` vl
                ON vl.id_zementaccount_video = v.id_zementaccount_video AND vl.id_lang = ' . $idLang . '
            WHERE v.active = 1 AND v.file <> \'\'
            ORDER BY v.position ASC, v.id_zementaccount_video ASC'
        ) ?: [];
    }

    /** Borrado en bloque desde la lista: cada vídeo con sus ficheros. */
    public function deleteSelection(array $ids): bool
    {
        $result = true;
        foreach ($ids as $id) {
            $video = new self((int) $id);
            $result = Validate::isLoadedObject($video) && $video->delete() && $result;
        }

        return $result;
    }

    public function delete(): bool
    {
        $files = [$this->file, $this->poster];
        if (!parent::delete()) {
            return false;
        }
        foreach (array_filter($files) as $file) {
            ZementAccountStorage::remove($file);
        }

        return true;
    }
}
