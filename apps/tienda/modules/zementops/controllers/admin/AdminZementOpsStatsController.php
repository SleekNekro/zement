<?php

/**
 * Pedidos → Control y estadísticas (especificación del 16/12/2026, pantalla 9): ventas por país,
 * cliente y artículo del periodo, cobros pendientes e incidencias; cada tabla se exporta a CSV.
 * Solo Administración, Dirección y el SuperAdmin (ZementOpsRoles: stats).
 *
 * Pendiente: ventas por tarifa (falta la tabla de tramos) y costes y márgenes (fase 3c).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../zementops.php';

class AdminZementOpsStatsController extends ModuleAdminController
{
    private const EXPORTS = ['countries', 'customers', 'products', 'receivables'];

    public function __construct()
    {
        $this->bootstrap = true;

        parent::__construct();
    }

    public function setMedia($isNewTheme = false): void
    {
        parent::setMedia($isNewTheme);
        $this->addCSS(_MODULE_DIR_ . 'zementops/views/css/admin.css');
    }

    public function initContent(): void
    {
        if (!ZementOpsRoles::can($this->context->employee, 'stats')) {
            $this->errors[] = 'Tu perfil no tiene acceso a las estadísticas del circuito.';
            parent::initContent();

            return;
        }
        $period = ZementOpsPeriod::resolve((string) Tools::getValue('preset'), (string) Tools::getValue('from'), (string) Tools::getValue('to'), new DateTimeImmutable());
        $stats = new ZementOpsStats($period, (int) $this->context->language->id);
        $export = (string) Tools::getValue('export');
        if (in_array($export, self::EXPORTS, true)) {
            $this->sendCsv($export, $period, $stats);
        }

        $this->context->smarty->assign('zementStats', $this->viewData($period, $stats));
        $this->content = $this->module->fetch('module:zementops/views/templates/admin/stats.tpl');
        parent::initContent();
    }

    /** @return array<string, mixed> */
    private function viewData(ZementOpsPeriod $period, ZementOpsStats $stats): array
    {
        $money = $this->moneyFormatter();
        $summary = $stats->summary();
        $receivables = ZementOpsStats::receivables();
        $params = ['preset' => $period->preset, 'from' => $period->from, 'to' => $period->to];
        $exportUrls = [];
        foreach (self::EXPORTS as $export) {
            $exportUrls[$export] = $this->link($params + ['export' => $export]);
        }
        $withMoney = static fn (array $rows, array $keys): array => array_map(static function (array $row) use ($keys, $money): array {
            foreach ($keys as $key) {
                $row[$key] = $money((float) $row[$key]);
            }

            return $row;
        }, $rows);

        return [
            'period' => $period,
            'label' => $period->label(),
            'presets' => ZementOpsPeriod::PRESETS,
            'form' => $this->formFields(),
            'formUrl' => $this->link(),
            'exportUrls' => $exportUrls,
            'kpis' => [
                ['Ventas netas de producto', $money($summary['net']), 'Sin IVA ni portes, con descuentos y abonos'],
                ['Pedidos vendidos', (string) $summary['orders'], 'Autorizados o más adelante'],
                ['Pedido medio', $money($summary['average']), 'Venta neta de producto'],
                ['Portes cobrados', $money($summary['shipping']), 'Sin IVA, aparte del margen'],
                ['Abonado', $money($summary['refunded']), 'Ya restado de las ventas'],
                ['Esperando cobro', $money($summary['waitingAmount']), sprintf('%d pedido(s) del periodo sin autorizar', $summary['waitingOrders'])],
                ['Pendiente de cobrar', $money(array_sum(array_column($receivables, 'outstanding'))), 'Hoy, todos los pedidos'],
            ],
            'countries' => $withMoney($stats->byCountry(), ['net']),
            'customers' => $withMoney($stats->byCustomer(), ['net']),
            'products' => $withMoney($stats->byProduct(), ['net']),
            'receivables' => array_map(fn (array $row): array => [
                'url' => $this->context->link->getAdminLink(ZementOps::ADMIN_TAB, true, [], ['id_order' => $row['id_order'], 'viewzementops_operation' => 1]),
                'label' => ZementOpsStatus::label(ZementOpsStatus::PAYMENT, $row['status']),
                'tone' => ZementOpsStatus::tone(ZementOpsStatus::PAYMENT, $row['status']),
            ] + $row + ['expectedText' => $money($row['expected']), 'receivedText' => $money($row['received']), 'outstandingText' => $money($row['outstanding'])], $receivables),
            'incidents' => array_map(fn (array $row): array => $row + [
                'url' => $this->context->link->getAdminLink(ZementOps::ADMIN_TAB, true, [], ['id_order' => $row['id_order'], 'viewzementops_operation' => 1]),
            ], $stats->incidents()),
        ];
    }

    /** Descarga una tabla en CSV (punto y coma y BOM, para que Excel en español la abra bien). */
    private function sendCsv(string $export, ZementOpsPeriod $period, ZementOpsStats $stats): never
    {
        [$header, $rows] = match ($export) {
            'countries' => [['País', 'Pedidos', 'Venta neta de producto'], array_map(static fn (array $r): array => [$r['country'], $r['orders'], $r['net']], $stats->byCountry())],
            'customers' => [['Cliente', 'Correo', 'Pedidos', 'Venta neta de producto', 'Último pedido'], array_map(static fn (array $r): array => [$r['customer'], $r['email'], $r['orders'], $r['net'], $r['last']], $stats->byCustomer(PHP_INT_MAX))],
            'products' => [['Artículo', 'Referencia', 'Unidades', 'Venta neta (antes de descuentos del pedido)'], array_map(static fn (array $r): array => [$r['product'], $r['reference'], $r['units'], $r['net']], $stats->byProduct(PHP_INT_MAX))],
            'receivables' => [['Pedido', 'Cliente', 'Fecha', 'Esperado', 'Recibido', 'Pendiente', 'Días'], array_map(static fn (array $r): array => [$r['reference'], $r['customer'], $r['date'], $r['expected'], $r['received'], $r['outstanding'], $r['days']], ZementOpsStats::receivables())],
        };
        $name = 'zement-' . $export . ($export === 'receivables' ? '-' . date('Y-m-d') : '-' . $period->from . '-' . $period->to) . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ';', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(static fn (mixed $value): string => is_float($value) ? number_format($value, 2, ',', '') : (string) $value, $row), ';', '"', '');
        }
        fclose($out);
        exit;
    }

    /** Campos ocultos del formulario GET del periodo (controlador y token del enlace del panel). */
    private function formFields(): array
    {
        parse_str((string) parse_url($this->link(), PHP_URL_QUERY), $fields);

        return array_diff_key($fields, array_flip(['preset', 'from', 'to']));
    }

    private function link(array $params = []): string
    {
        return $this->context->link->getAdminLink(ZementOps::STATS_TAB, true, [], $params);
    }

    private function moneyFormatter(): Closure
    {
        $locale = Tools::getContextLocale($this->context);
        $iso = (new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT')))->iso_code;

        return static fn (float $amount): string => $locale->formatPrice($amount, $iso);
    }
}
