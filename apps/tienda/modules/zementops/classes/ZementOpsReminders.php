<?php

/**
 * Recordatorio diario de pedidos en marcha en el almacén (decisión del 16/12/2026).
 *
 * - Una vez al día laborable, desde las 8:00, llega a la tienda un correo con los pedidos que Satine
 *   tiene entre manos: primero los que llevan parados en un paso más días laborables de los que
 *   tocan, con qué preguntar en el almacén; después los que van en plazo.
 * - Lo lanza la tarea programada del hosting (enlace con clave, ver cronUrl()) o, si no hay, la
 *   primera visita al panel del día. Una fila por día en la tabla de secuencias garantiza que solo
 *   sale un correo aunque coincidan las dos.
 * - Sin pedidos en marcha no se envía nada.
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementOpsDelivery.php';
require_once __DIR__ . '/ZementOpsDeliveryRules.php';
require_once __DIR__ . '/ZementOpsFactory.php';

final class ZementOpsReminders
{
    /** Días laborables por paso, en JSON (vacío = valores de partida). */
    public const CONFIG_DAYS = 'ZEMENTOPS_REMIND_DAYS';

    /** 0 = sin recordatorio diario. */
    public const CONFIG_ENABLED = 'ZEMENTOPS_REMIND_ENABLED';

    /** Pasos que se pueden ajustar en el panel (el de «no ha llegado a Satine» avisa siempre). */
    public const EDITABLE = [
        ZementOpsDeliveryRules::WAIT_RECEIVED,
        ZementOpsDeliveryRules::WAIT_LOAD,
        ZementOpsDeliveryRules::WAIT_SHIP,
        ZementOpsDeliveryRules::WAIT_VALIDATE,
    ];

    private const START_HOUR = 8;

    /** @return array<string, int> */
    public static function limits(): array
    {
        $saved = json_decode((string) Configuration::get(self::CONFIG_DAYS), true);
        $limits = ZementOpsDeliveryRules::REMIND_DAYS;
        foreach (self::EDITABLE as $step) {
            if (is_array($saved) && isset($saved[$step]) && is_int($saved[$step]) && $saved[$step] >= 1 && $saved[$step] <= 30) {
                $limits[$step] = $saved[$step];
            }
        }

        return $limits;
    }

    /** @param array<string, int> $limits */
    public static function saveLimits(array $limits): void
    {
        $clean = [];
        foreach (self::EDITABLE as $step) {
            $clean[$step] = max(1, min(30, (int) ($limits[$step] ?? ZementOpsDeliveryRules::REMIND_DAYS[$step])));
        }
        Configuration::updateValue(self::CONFIG_DAYS, json_encode($clean));
    }

    /** Clave del enlace de la tarea programada: derivada de la clave secreta de la tienda. */
    public static function cronKey(): string
    {
        return hash_hmac('sha256', 'zementops-remind', _COOKIE_KEY_);
    }

    public static function cronUrl(): string
    {
        return Context::getContext()->link->getModuleLink('zementops', 'remind', ['k' => self::cronKey()]);
    }

    /**
     * Envía el recordatorio de hoy si toca y no ha salido ya.
     *
     * @return string qué ha pasado (para la tarea programada)
     */
    public static function runIfDue(?DateTimeImmutable $now = null): string
    {
        $now ??= new DateTimeImmutable();
        if (!(bool) Configuration::get(self::CONFIG_ENABLED)) {
            return 'Recordatorio apagado.';
        }
        if ((int) $now->format('N') > 5 || (int) $now->format('G') < self::START_HOUR) {
            return 'Hoy o a esta hora no toca.';
        }
        $items = self::items($now);
        if ($items === []) {
            return 'Sin pedidos en marcha.';
        }
        if (!self::claimDay($now)) {
            return 'Ya enviado hoy.';
        }
        $isSent = self::send($items);
        if ($isSent) {
            foreach ($items as $item) {
                ZementOpsDelivery::markReminded((int) $item['id_delivery'], $now->format('Y-m-d'));
            }
        } else {
            PrestaShopLogger::addLog('No se pudo enviar el recordatorio de pedidos en marcha.', 2, null, 'ZementOps');
        }

        return $isSent ? 'Recordatorio enviado (' . count($items) . (count($items) === 1 ? ' pedido).' : ' pedidos).') : 'No se pudo enviar.';
    }

    /**
     * Pedidos en marcha, los parados primero (y entre ellos, los que más llevan).
     *
     * @return list<array{id_delivery: int, reference: string, number: string, what: string, todo: string, days: int, isOverdue: bool}>
     */
    public static function items(DateTimeImmutable $now): array
    {
        $limits = self::limits();
        $items = [];
        foreach (ZementOpsDelivery::open() as $delivery) {
            $waiting = ZementOpsDeliveryRules::waiting($delivery);
            if ($waiting === null) {
                continue;
            }
            $days = ZementOpsDeliveryRules::workingDaysSince(new DateTimeImmutable($waiting[1]), $now);
            $items[] = [
                'id_delivery' => (int) $delivery['id_zementops_delivery'],
                'reference' => (string) $delivery['reference'],
                'number' => (string) $delivery['number'],
                'what' => ZementOpsDeliveryRules::WAIT_TEXT[$waiting[0]][0],
                'todo' => ZementOpsDeliveryRules::WAIT_TEXT[$waiting[0]][1],
                'days' => $days,
                'isOverdue' => ZementOpsDeliveryRules::isOverdue($waiting[0], $days, $limits),
            ];
        }
        usort($items, static fn (array $a, array $b): int => [$b['isOverdue'], $b['days']] <=> [$a['isOverdue'], $a['days']]);

        return $items;
    }

    /** Primera llamada del día: una fila por día; si ya existe, otro proceso se ha adelantado. */
    private static function claimDay(DateTimeImmutable $now): bool
    {
        return Db::getInstance()->insert(ZementOpsDelivery::SEQUENCES, [
            'name' => 'remind' . $now->format('md'),
            'year' => (int) $now->format('Y'),
            'value' => 1,
        ], false, true, Db::INSERT_IGNORE) && Db::getInstance()->Affected_Rows() > 0;
    }

    /** @param list<array{reference: string, number: string, what: string, todo: string, days: int, isOverdue: bool}> $items */
    private static function send(array $items): bool
    {
        $e = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $overdue = array_values(array_filter($items, static fn (array $item): bool => $item['isOverdue']));
        $onTime = array_values(array_filter($items, static fn (array $item): bool => !$item['isOverdue']));
        $line = static fn (array $item): string => $item['reference'] . ' (albarán ' . $item['number'] . '): ' . $item['what'] . ', ' . $item['days'] . ' día' . ($item['days'] === 1 ? '' : 's') . ' laborable' . ($item['days'] === 1 ? '' : 's') . '.';

        $html = '';
        $txt = '';
        if ($overdue !== []) {
            $html .= '<strong>Hay que preguntar en el almacén</strong><br>';
            $txt .= "HAY QUE PREGUNTAR EN EL ALMACÉN\n";
            foreach ($overdue as $item) {
                $html .= '· <strong>' . $e($line($item)) . '</strong><br>&nbsp;&nbsp;' . $e($item['todo']) . '<br>';
                $txt .= '- ' . $line($item) . "\n  " . $item['todo'] . "\n";
            }
            $html .= '<br>';
            $txt .= "\n";
        }
        if ($onTime !== []) {
            $html .= '<strong>En marcha y en plazo</strong><br>';
            $txt .= "EN MARCHA Y EN PLAZO\n";
            foreach ($onTime as $item) {
                $html .= '· ' . $e($line($item)) . '<br>';
                $txt .= '- ' . $line($item) . "\n";
            }
        }
        $subject = $overdue !== []
            ? 'Pedidos en marcha: ' . count($overdue) . ' para preguntar en el almacén'
            : 'Pedidos en marcha: ' . count($onTime) . ' en plazo';

        return ZementOpsFactory::internalMail('zementops_reminder', $subject, [
            '{intro}' => $e(count($items) === 1 ? 'Hay 1 pedido en el almacén de Satine.' : 'Hay ' . count($items) . ' pedidos en el almacén de Satine.'),
            '{items_html}' => $html,
            '{items_txt}' => $txt,
            '{panel_hint}' => 'En el panel: Pedidos → Circuito de pedidos. Satine confirma cada paso desde el enlace de su correo; si se le ha perdido, «Reenviar a Satine» le manda otro.',
        ]);
    }
}
