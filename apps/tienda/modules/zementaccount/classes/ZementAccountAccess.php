<?php

/**
 * Acceso de cada cliente a los vídeos de aplicación.
 *
 * - Automático: en cuanto tiene un pedido en un estado pagado (estado con «Considerar el pedido
 *   como pagado»: pago aceptado, en preparación, enviado, entregado…). Un pedido por transferencia
 *   que aún no se ha cobrado no da acceso.
 * - Manual: desde la ficha del cliente en el panel se concede o se retira. Una retirada manual
 *   manda sobre los pedidos (no se vuelve a conceder sola).
 *
 * La tabla guarda solo las decisiones (quién, cuándo, por qué). Sin fila, el acceso se calcula
 * con los pedidos, así que también cuenta lo comprado antes de instalar el módulo.
 */

declare(strict_types=1);

final class ZementAccountAccess
{
    public const TABLE = 'zementaccount_access';

    public const SOURCE_ORDER = 'order';
    public const SOURCE_MANUAL = 'manual';

    public const LOCKED = 'locked';
    public const PENDING = 'pending';
    public const GRANTED = 'granted';

    public static function createTable(): void
    {
        Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
            `id_customer` INT UNSIGNED NOT NULL,
            `granted` TINYINT(1) NOT NULL,
            `source` VARCHAR(10) NOT NULL,
            `id_order` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_employee` INT UNSIGNED NOT NULL DEFAULT 0,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_customer`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    /** @return array{granted: string, source: string, id_order: string, id_employee: string, date_upd: string}|null */
    public static function decision(int $idCustomer): ?array
    {
        $row = Db::getInstance()->getRow(
            'SELECT granted, source, id_order, id_employee, date_upd FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE id_customer = ' . $idCustomer
        );

        return $row ?: null;
    }

    public static function hasAccess(int $idCustomer): bool
    {
        return self::status($idCustomer) === self::GRANTED;
    }

    /** granted, pending (tiene pedidos, ninguno pagado) o locked. */
    public static function status(int $idCustomer): string
    {
        if ($idCustomer <= 0) {
            return self::LOCKED;
        }
        $decision = self::decision($idCustomer);
        if ($decision !== null) {
            return (int) $decision['granted'] === 1 ? self::GRANTED : self::LOCKED;
        }
        if (self::firstPaidOrder($idCustomer) > 0) {
            return self::GRANTED;
        }

        return Order::getCustomerNbOrders($idCustomer) > 0 ? self::PENDING : self::LOCKED;
    }

    /**
     * Un pedido ha pasado a un estado pagado: deja constancia del acceso (sin pisar una
     * decisión manual).
     */
    public static function grantFromOrder(int $idCustomer, int $idOrder): void
    {
        if ($idCustomer <= 0 || self::decision($idCustomer) !== null) {
            return;
        }
        self::save($idCustomer, true, self::SOURCE_ORDER, $idOrder, 0);
    }

    public static function setManual(int $idCustomer, bool $granted, int $idEmployee): void
    {
        self::save($idCustomer, $granted, self::SOURCE_MANUAL, 0, $idEmployee);
    }

    /** Vuelve al cálculo automático por pedidos (borra la decisión manual). */
    public static function reset(int $idCustomer): void
    {
        Db::getInstance()->delete(self::TABLE, 'id_customer = ' . $idCustomer);
    }

    public static function firstPaidOrder(int $idCustomer): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT o.id_order FROM `' . _DB_PREFIX_ . 'orders` o
            JOIN `' . _DB_PREFIX_ . 'order_history` oh ON oh.id_order = o.id_order
            JOIN `' . _DB_PREFIX_ . 'order_state` os ON os.id_order_state = oh.id_order_state
            WHERE o.id_customer = ' . $idCustomer . ' AND os.paid = 1
            ORDER BY oh.date_add ASC'
        );
    }

    private static function save(int $idCustomer, bool $granted, string $source, int $idOrder, int $idEmployee): void
    {
        Db::getInstance()->insert(self::TABLE, [
            'id_customer' => $idCustomer,
            'granted' => (int) $granted,
            'source' => pSQL($source),
            'id_order' => $idOrder,
            'id_employee' => $idEmployee,
            'date_upd' => date('Y-m-d H:i:s'),
        ], false, true, Db::REPLACE);
    }
}
