<?php

/**
 * Panel general del circuito (especificación del 16/12/2026, pantalla 1): contadores que filtran la
 * lista. Una sola definición para contar y para filtrar; las condiciones usan el alias `a` de la
 * tabla de operaciones.
 *
 * Fabricación, cargas y expedidos se llenan con el albarán de carga (fase 3b); factura,
 * contabilidad y compra, cuando las fases siguientes muevan esos estados; las alertas de margen
 * llegan con las compras (3c).
 */

declare(strict_types=1);

final class ZementOpsCounters
{
    private const WAITING = 'a.order_status IN (\'received\', \'payment_pending\')';

    /** Clave => [título, condición SQL o null si aún no se puede calcular, motivo]. */
    public const DEFINITIONS = [
        'new_orders' => ['Nuevos sin cobro', self::WAITING . ' AND a.payment_status = \'pending\' AND a.is_blocked = 0'],
        'payment_pending' => ['Pendientes de pago', self::WAITING . ' AND a.payment_status IN (\'pending\', \'partial\')'],
        'to_validate' => ['Cobros por validar', self::WAITING . ' AND a.payment_status = \'received\''],
        'to_authorize' => ['Por autorizar', self::WAITING . ' AND a.payment_status = \'validated\''],
        'authorized' => ['Autorizados', 'a.order_status = \'authorized\''],
        'in_production' => ['En fabricación', 'a.order_status IN (\'sent_to_factory\', \'in_preparation\')'],
        'loads_pending' => ['Cargas pendientes', 'a.delivery_status IN (\'generated\', \'sent\') AND a.order_status <> \'cancelled\''],
        'shipped' => ['Expedidos', 'a.order_status IN (\'load_confirmed\', \'shipped\')'],
        'invoices_pending' => ['Facturas pendientes', 'a.delivery_status = \'signed\' AND a.invoice_status IN (\'pending\', \'send_error\') AND a.order_status <> \'cancelled\''],
        'to_post' => ['Pendientes de contabilizar', 'a.accounting_status IN (\'pending\', \'incident\')'],
        'supplier_invoices' => ['Facturas de proveedor pendientes', 'a.order_status IN (\'sent_to_factory\', \'in_preparation\', \'load_confirmed\', \'shipped\', \'delivered\') AND a.purchase_status IN (\'pending_invoice\', \'to_reconcile\', \'incident\')'],
        'margin_alerts' => ['Alertas de margen', null, 'Llega con las compras (fase 3c)'],
        'blocked' => ['Bloqueados', 'a.is_blocked = 1 AND a.order_status <> \'cancelled\''],
    ];

    public static function where(string $key): ?string
    {
        return self::DEFINITIONS[$key][1] ?? null;
    }

    /** @return array<string, int> */
    public static function counts(): array
    {
        $sums = [];
        foreach (self::DEFINITIONS as $key => $definition) {
            if ($definition[1] !== null) {
                $sums[] = 'COALESCE(SUM(' . $definition[1] . '), 0) AS `' . $key . '`';
            }
        }
        $row = Db::getInstance()->getRow('SELECT ' . implode(', ', $sums) . ' FROM `' . _DB_PREFIX_ . ZementOpsOperations::TABLE . '` a') ?: [];

        return array_map('intval', $row);
    }
}
