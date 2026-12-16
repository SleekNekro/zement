<?php

/**
 * Cálculos de «Calcula tu proyecto» guardados en la cuenta del cliente. Se guarda el proyecto
 * en el mismo formato que el enlace de compartir (zonas, margen, cantidades a mano y productos
 * quitados; sin datos personales), así que «Abrir» es ese mismo enlace (#proyecto=…).
 */

declare(strict_types=1);

final class ZementAccountCalc
{
    public const TABLE = 'zementaccount_calc';

    public const MAX_PER_CUSTOMER = 30;
    public const MAX_NAME = 80;
    public const MAX_BYTES = 20000;

    public static function createTable(): void
    {
        Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
            `id_zementaccount_calc` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_customer` INT UNSIGNED NOT NULL,
            `name` VARCHAR(' . self::MAX_NAME . ') NOT NULL,
            `zones` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `data` MEDIUMTEXT NOT NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_zementaccount_calc`),
            KEY `id_customer` (`id_customer`, `date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    /** @return list<array{id: int, name: string, zones: int, data: string, date_add: string}> */
    public static function forCustomer(int $idCustomer): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT id_zementaccount_calc AS id, name, zones, data, date_add FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE id_customer = ' . $idCustomer . ' ORDER BY date_add DESC, id_zementaccount_calc DESC'
        ) ?: [];

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'zones' => (int) $row['zones'],
            'data' => (string) $row['data'],
            'date_add' => (string) $row['date_add'],
        ], $rows);
    }

    public static function count(int $idCustomer): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_customer = ' . $idCustomer
        );
    }

    /**
     * Guarda un proyecto validado por su forma (no por su contenido: lo vuelve a leer la
     * calculadora, que descarta lo que no entiende).
     *
     * @param mixed $project lo que manda la calculadora, leído como objetos (json_decode sin assoc)
     *
     * @return int id del cálculo guardado; 0 si no es válido; -1 si ya tiene el máximo
     */
    public static function add(int $idCustomer, string $name, mixed $project): int
    {
        if (!$project instanceof stdClass || !isset($project->zones) || !is_array($project->zones) || $project->zones === []) {
            return 0;
        }
        $data = json_encode($project, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($data === false || strlen($data) > self::MAX_BYTES) {
            return 0;
        }
        if (self::count($idCustomer) >= self::MAX_PER_CUSTOMER) {
            return -1;
        }

        $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)) ?? '');
        $name = mb_substr($name, 0, self::MAX_NAME);
        Db::getInstance()->insert(self::TABLE, [
            'id_customer' => $idCustomer,
            'name' => pSQL($name),
            'zones' => min(65535, count($project->zones)),
            'data' => pSQL($data, true),
            'date_add' => date('Y-m-d H:i:s'),
        ]);

        return (int) Db::getInstance()->Insert_ID();
    }

    public static function delete(int $idCustomer, int $id): bool
    {
        return Db::getInstance()->delete(
            self::TABLE,
            'id_zementaccount_calc = ' . $id . ' AND id_customer = ' . $idCustomer
        ) && Db::getInstance()->Affected_Rows() > 0;
    }

    /** Enlace «Abrir»: la calculadora con el proyecto en el fragmento, como el de compartir. */
    public static function openUrl(string $plannerUrl, string $data): string
    {
        $code = rtrim(strtr(base64_encode($data), '+/', '-_'), '=');

        return $plannerUrl . '#proyecto=' . $code;
    }
}
