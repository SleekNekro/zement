<?php

/**
 * Historial de cada operación: quién, cuándo y qué cambió (estados, cobros, bloqueos, notas,
 * reintentos y cambios del estado de PrestaShop). Solo se añade: no hay borrado ni edición; una
 * corrección es otra línea.
 */

declare(strict_types=1);

final class ZementOpsLog
{
    public const TABLE = 'zementops_log';

    public static function createTable(): void
    {
        Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
            `id_zementops_log` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_order` INT UNSIGNED NOT NULL,
            `type` VARCHAR(16) NOT NULL,
            `from_status` VARCHAR(24) NOT NULL DEFAULT \'\',
            `to_status` VARCHAR(24) NOT NULL DEFAULT \'\',
            `message` TEXT NOT NULL,
            `id_employee` INT UNSIGNED NOT NULL DEFAULT 0,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_zementops_log`),
            KEY `id_order` (`id_order`, `date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    /** @param string $type tipo de estado (ZementOpsStatus) o «note», «system», «native» */
    public static function add(int $idOrder, string $type, string $message, int $idEmployee = 0, string $from = '', string $to = ''): void
    {
        Db::getInstance()->insert(self::TABLE, [
            'id_order' => $idOrder,
            'type' => pSQL($type),
            'from_status' => pSQL($from),
            'to_status' => pSQL($to),
            'message' => pSQL($message),
            'id_employee' => $idEmployee,
            'date_add' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<array<string, string>> del más reciente al más antiguo, con el nombre del empleado */
    public static function forOrder(int $idOrder): array
    {
        return Db::getInstance()->executeS(
            'SELECT l.*, CONCAT(e.firstname, \' \', e.lastname) AS employee
            FROM `' . _DB_PREFIX_ . self::TABLE . '` l
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = l.id_employee
            WHERE l.id_order = ' . $idOrder . ' ORDER BY l.date_add DESC, l.id_zementops_log DESC'
        ) ?: [];
    }
}
