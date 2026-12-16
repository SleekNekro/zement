<?php

/**
 * Reglas del albarán de carga y de la autorización automática, sin PrestaShop (se prueban con
 * `pnpm test:ops`).
 *
 * - Tarjeta: un cobro que confirma la pasarela (sin empleado de por medio) y que coincide al
 *   céntimo con lo esperado se valida y autoriza solo (decisión del 16/12/2026). Si no coincide,
 *   espera a Administración como una transferencia.
 * - Carga: Satine confirma las cantidades reales de cada línea. Cualquier diferencia con lo pedido
 *   (de más o de menos) retiene la salida hasta que Administración u Operaciones la validen.
 * - Pasos del enlace de Satine, en orden: recibido → carga preparada → salida con el albarán
 *   firmado. Cada uno solo desde el anterior.
 * - Rectificar: se anula el albarán vigente y se emite otro, mientras la salida no esté validada.
 * - Seguimiento: un pedido que lleva en el mismo paso más días laborables (lunes a viernes) de los
 *   que toca entra en el recordatorio diario a la tienda, para preguntar en el almacén.
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementOpsRules.php';

final class ZementOpsDeliveryRules
{
    public const STEP_RECEIVED = 'received';
    public const STEP_LOAD = 'load';
    public const STEP_SHIP = 'ship';

    /** Pasos en los que un pedido puede quedarse parado (para el recordatorio). */
    public const WAIT_SEND = 'send';
    public const WAIT_RECEIVED = 'received';
    public const WAIT_LOAD = 'load';
    public const WAIT_SHIP = 'ship';
    public const WAIT_VALIDATE = 'validate';

    /**
     * Días laborables que puede pasar un pedido en cada paso antes de recordarlo. Valores de
     * partida, ajustables en Módulos → Zement · Circuito de pedidos → Configurar.
     */
    public const REMIND_DAYS = [
        self::WAIT_SEND => 0,
        self::WAIT_RECEIVED => 1,
        self::WAIT_LOAD => 3,
        self::WAIT_SHIP => 2,
        self::WAIT_VALIDATE => 1,
    ];

    /** Qué falta en cada paso y qué hacer, para el recordatorio y la ficha. */
    public const WAIT_TEXT = [
        self::WAIT_SEND => ['No ha llegado a Satine', 'Revisa el correo de fabricación y pulsa «Reenviar a Satine».'],
        self::WAIT_RECEIVED => ['Satine no ha confirmado que lo tiene', 'Pregunta en el almacén si les ha llegado el pedido.'],
        self::WAIT_LOAD => ['La carga no está preparada', 'Pregunta en el almacén cuándo estará lista la carga.'],
        self::WAIT_SHIP => ['La carga está lista pero no ha salido', 'Pregunta en el almacén cuándo sale y que suban el albarán firmado.'],
        self::WAIT_VALIDATE => ['Salida con diferencias sin validar', 'Revisa la diferencia, ajusta el pedido y valida la salida en la ficha.'],
    ];

    /** El cobro llega confirmado por la pasarela y cuadra: se autoriza sin esperar a nadie. */
    public static function canAutoAuthorize(bool $isEnabled, bool $isPaidState, bool $byEmployee, float $expected, float $paid): bool
    {
        return $isEnabled
            && $isPaidState
            && !$byEmployee
            && ZementOpsRules::cents($expected) > 0
            && ZementOpsRules::cents($expected) === ZementOpsRules::cents($paid);
    }

    /**
     * Líneas cuya cantidad preparada no es la pedida.
     *
     * @param list<array{reference: string, name: string, ordered: int, prepared: int}> $lines
     *
     * @return list<string> una frase por diferencia, vacía si todo cuadra
     */
    public static function differences(array $lines): array
    {
        $differences = [];
        foreach ($lines as $line) {
            if ($line['prepared'] !== $line['ordered']) {
                $differences[] = $line['name'] . ($line['reference'] !== '' ? ' (' . $line['reference'] . ')' : '')
                    . ': pedido ' . $line['ordered'] . ', preparado ' . $line['prepared'];
            }
        }

        return $differences;
    }

    /**
     * Paso que toca ahora en el enlace de Satine, o null si ya no queda ninguno.
     */
    public static function nextStep(bool $isReceived, bool $isPrepared, bool $isShipped): ?string
    {
        return match (true) {
            $isShipped => null,
            $isPrepared => self::STEP_SHIP,
            $isReceived => self::STEP_LOAD,
            default => self::STEP_RECEIVED,
        };
    }

    /** Cantidad escrita por Satine: entero de 0 a 99 999; null si no es válida. */
    public static function quantity(string $value): ?int
    {
        $value = trim($value);
        if (!preg_match('/^\d{1,5}$/', $value)) {
            return null;
        }

        return (int) $value;
    }

    /** Peso en kg con coma o punto (hasta 99 999,99); null si no es válido. */
    public static function weight(string $value): ?float
    {
        $value = str_replace(',', '.', trim($value));
        if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $value)) {
            return null;
        }

        return (float) $value;
    }

    /**
     * Motivo por el que no se puede rectificar el albarán, o null si se puede: hace falta uno
     * vigente, sin la salida validada y con el pedido sin cancelar.
     */
    public static function rectifyBlocker(bool $hasDelivery, bool $isValidated, bool $isCancelled, string $reason): ?string
    {
        return match (true) {
            !$hasDelivery => 'El pedido no tiene albarán.',
            $isCancelled => 'El pedido está cancelado.',
            $isValidated => 'La salida ya está validada: el albarán firmado es el definitivo.',
            trim($reason) === '' => 'Escribe el motivo de la rectificación.',
            default => null,
        };
    }

    /**
     * Paso en el que está esperando el albarán vigente y desde cuándo, o null si no espera nada
     * (salida validada).
     *
     * @param array{date_add: string, sent_at: ?string, received_at: ?string, prepared_at: ?string, signed_at: ?string, validated_at: ?string} $delivery
     *
     * @return array{0: string, 1: string}|null [paso, fecha desde la que espera]
     */
    public static function waiting(array $delivery): ?array
    {
        return match (true) {
            $delivery['validated_at'] !== null => null,
            $delivery['signed_at'] !== null => [self::WAIT_VALIDATE, $delivery['signed_at']],
            $delivery['prepared_at'] !== null => [self::WAIT_SHIP, $delivery['prepared_at']],
            $delivery['received_at'] !== null => [self::WAIT_LOAD, $delivery['received_at']],
            $delivery['sent_at'] !== null => [self::WAIT_RECEIVED, $delivery['sent_at']],
            default => [self::WAIT_SEND, $delivery['date_add']],
        };
    }

    /** Días laborables (lunes a viernes) entre el día de $from (sin contarlo) y $today. */
    public static function workingDaysSince(DateTimeImmutable $from, DateTimeImmutable $today): int
    {
        $day = $from->setTime(0, 0);
        $end = $today->setTime(0, 0);
        $count = 0;
        while ($day < $end) {
            $day = $day->modify('+1 day');
            if ((int) $day->format('N') <= 5) {
                ++$count;
            }
        }

        return $count;
    }

    /** @param array<string, int> $limits días por paso (REMIND_DAYS u otros del panel) */
    public static function isOverdue(string $step, int $workingDays, array $limits = self::REMIND_DAYS): bool
    {
        return $workingDays >= ($limits[$step] ?? self::REMIND_DAYS[$step] ?? 1);
    }

    /** Número de albarán: AC<año>-<n.º con 5 cifras>, p. ej. AC2026-00012. */
    public static function number(int $year, int $sequence): string
    {
        return sprintf('AC%d-%05d', $year, $sequence);
    }
}
