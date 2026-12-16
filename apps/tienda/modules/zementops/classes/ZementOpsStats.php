<?php

/**
 * Estadísticas y control del circuito (especificación del 16/12/2026, pantalla 9).
 *
 * - Venta: pedido autorizado o más adelante en el circuito (no cuenta lo que espera el cobro ni lo
 *   cancelado), por fecha del pedido.
 * - Venta neta de producto: productos sin IVA, menos los descuentos del pedido y lo abonado. Los
 *   portes se cobran aparte y no entran (como en el margen bruto de la especificación).
 * - Por artículo: líneas sin IVA y unidades sin las devueltas, antes de los descuentos del pedido.
 * - Cobros pendientes: todo lo que falta por cobrar hoy, sin periodo.
 */

declare(strict_types=1);

final class ZementOpsStats
{
    private const SOLD = 'op.order_status NOT IN (\'received\', \'payment_pending\', \'cancelled\')';
    private const WAITING = 'op.order_status IN (\'received\', \'payment_pending\')';

    public function __construct(private readonly ZementOpsPeriod $period, private readonly int $idLang)
    {
    }

    /** @return array{orders: int, net: float, shipping: float, refunded: float, average: float, waitingOrders: int, waitingAmount: float} */
    public function summary(): array
    {
        $row = Db::getInstance()->getRow(
            'SELECT COUNT(*) AS orders, COALESCE(SUM(' . self::net() . '), 0) AS net,
                COALESCE(SUM(o.total_shipping_tax_excl / o.conversion_rate), 0) AS shipping,
                COALESCE(SUM(COALESCE(s.refunded, 0) / o.conversion_rate), 0) AS refunded
            FROM ' . $this->orders() . ' WHERE ' . self::SOLD . ' AND ' . $this->inPeriod()
        ) ?: [];
        $waiting = Db::getInstance()->getRow(
            'SELECT COUNT(*) AS orders, COALESCE(SUM(op.expected_amount), 0) AS amount
            FROM ' . $this->orders() . ' WHERE ' . self::WAITING . ' AND ' . $this->inPeriod()
        ) ?: [];
        $orders = (int) ($row['orders'] ?? 0);
        $net = (float) ($row['net'] ?? 0);

        return [
            'orders' => $orders,
            'net' => $net,
            'shipping' => (float) ($row['shipping'] ?? 0),
            'refunded' => (float) ($row['refunded'] ?? 0),
            'average' => $orders > 0 ? $net / $orders : 0.0,
            'waitingOrders' => (int) ($waiting['orders'] ?? 0),
            'waitingAmount' => (float) ($waiting['amount'] ?? 0),
        ];
    }

    /** @return list<array{country: string, orders: int, net: float}> */
    public function byCountry(): array
    {
        return $this->rows(
            'SELECT COALESCE(cl.name, \'—\') AS country, COUNT(*) AS orders, SUM(' . self::net() . ') AS net
            FROM ' . $this->orders() . '
            LEFT JOIN `' . _DB_PREFIX_ . 'address` ad ON ad.id_address = o.id_address_delivery
            LEFT JOIN `' . _DB_PREFIX_ . 'country_lang` cl ON cl.id_country = ad.id_country AND cl.id_lang = ' . $this->idLang . '
            WHERE ' . self::SOLD . ' AND ' . $this->inPeriod() . '
            GROUP BY ad.id_country, cl.name ORDER BY net DESC'
        );
    }

    /** @return list<array{customer: string, email: string, orders: int, net: float, last: string}> */
    public function byCustomer(int $limit = 25): array
    {
        return $this->rows(
            'SELECT CONCAT(c.firstname, \' \', c.lastname, IF(c.company <> \'\', CONCAT(\' · \', c.company), \'\')) AS customer,
                c.email, COUNT(*) AS orders, SUM(' . self::net() . ') AS net, MAX(o.date_add) AS last
            FROM ' . $this->orders() . '
            JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = o.id_customer
            WHERE ' . self::SOLD . ' AND ' . $this->inPeriod() . '
            GROUP BY o.id_customer ORDER BY net DESC LIMIT ' . $limit
        );
    }

    /** @return list<array{product: string, reference: string, units: int, net: float}> */
    public function byProduct(int $limit = 25): array
    {
        return $this->rows(
            'SELECT MAX(od.product_name) AS product, MAX(od.product_reference) AS reference,
                SUM(od.product_quantity - od.product_quantity_refunded) AS units,
                SUM(od.unit_price_tax_excl * (od.product_quantity - od.product_quantity_refunded) / o.conversion_rate) AS net
            FROM ' . $this->orders() . '
            JOIN `' . _DB_PREFIX_ . 'order_detail` od ON od.id_order = o.id_order
            WHERE ' . self::SOLD . ' AND ' . $this->inPeriod() . '
            GROUP BY od.product_id, od.product_attribute_id ORDER BY net DESC LIMIT ' . $limit
        );
    }

    /** @return list<array{id_order: int, reference: string, customer: string, date: string, status: string, expected: float, received: float, outstanding: float, days: int}> */
    public static function receivables(): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT op.id_order, o.reference, o.date_add AS date, op.payment_status AS status, op.expected_amount AS expected,
                CONCAT(c.firstname, \' \', c.lastname, IF(c.company <> \'\', CONCAT(\' · \', c.company), \'\')) AS customer,
                COALESCE((SELECT SUM(p.amount) FROM `' . _DB_PREFIX_ . ZementOpsOperations::PAYMENTS . '` p WHERE p.id_order = op.id_order AND p.is_void = 0), 0) AS received,
                DATEDIFF(CURDATE(), o.date_add) AS days
            FROM `' . _DB_PREFIX_ . ZementOpsOperations::TABLE . '` op
            JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = op.id_order
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = o.id_customer
            WHERE op.order_status <> \'cancelled\' AND op.payment_status IN (\'pending\', \'partial\')
            ORDER BY o.date_add'
        ) ?: [];

        return array_map(static function (array $row): array {
            $received = (float) $row['received'];
            $expected = (float) $row['expected'];

            return [
                'id_order' => (int) $row['id_order'],
                'reference' => (string) $row['reference'],
                'customer' => (string) $row['customer'],
                'date' => (string) $row['date'],
                'status' => (string) $row['status'],
                'expected' => $expected,
                'received' => $received,
                'outstanding' => ZementOpsRules::outstanding($expected, [$received]),
                'days' => (int) $row['days'],
            ];
        }, $rows);
    }

    /** Bloqueos vigentes y avisos a administración del periodo. @return list<array{id_order: int, reference: string, date: string, what: string}> */
    public function incidents(): array
    {
        $blocked = Db::getInstance()->executeS(
            'SELECT op.id_order, o.reference, op.date_upd AS date, CONCAT(\'Bloqueado: \', op.block_reason) AS what
            FROM `' . _DB_PREFIX_ . ZementOpsOperations::TABLE . '` op
            JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = op.id_order
            WHERE op.is_blocked = 1 AND op.order_status <> \'cancelled\''
        ) ?: [];
        $alerts = Db::getInstance()->executeS(
            'SELECT l.id_order, o.reference, l.date_add AS date, l.message AS what
            FROM `' . _DB_PREFIX_ . ZementOpsLog::TABLE . '` l
            JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = l.id_order
            WHERE l.type = \'system\' AND ' . $this->between('l.date_add')
        ) ?: [];
        $rows = array_merge($blocked, $alerts);
        usort($rows, static fn (array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));

        return array_map(static fn (array $row): array => [
            'id_order' => (int) $row['id_order'],
            'reference' => (string) $row['reference'],
            'date' => (string) $row['date'],
            'what' => (string) $row['what'],
        ], $rows);
    }

    /** Venta neta de producto de un pedido, en la moneda de la tienda. */
    private static function net(): string
    {
        return '(o.total_products - o.total_discounts_tax_excl - COALESCE(s.refunded, 0)) / o.conversion_rate';
    }

    private function orders(): string
    {
        return '`' . _DB_PREFIX_ . ZementOpsOperations::TABLE . '` op
            JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = op.id_order
            LEFT JOIN (SELECT id_order, SUM(total_products_tax_excl) AS refunded FROM `' . _DB_PREFIX_ . 'order_slip` GROUP BY id_order) s ON s.id_order = o.id_order';
    }

    private function inPeriod(): string
    {
        return $this->between('o.date_add');
    }

    private function between(string $column): string
    {
        return $column . ' BETWEEN \'' . pSQL($this->period->from) . ' 00:00:00\' AND \'' . pSQL($this->period->to) . ' 23:59:59\'';
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $sql): array
    {
        return array_map(static function (array $row): array {
            foreach (['orders', 'units'] as $key) {
                if (isset($row[$key])) {
                    $row[$key] = (int) $row[$key];
                }
            }
            if (isset($row['net'])) {
                $row['net'] = (float) $row['net'];
            }

            return $row;
        }, Db::getInstance()->executeS($sql) ?: []);
    }
}
