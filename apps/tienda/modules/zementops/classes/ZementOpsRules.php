<?php

/**
 * Reglas del circuito sin PrestaShop (se prueban con `pnpm test:ops`): estado del cobro según lo
 * recibido y qué hace falta para validar el cobro y autorizar el pedido.
 *
 * - Cobro: pendiente (nada), parcial (menos de lo esperado), recibido sin conciliar (todo, falta
 *   que administración lo compruebe), validado o reembolsado. Los importes se comparan en
 *   céntimos para no fallar por decimales.
 * - Autorizar: solo con el cobro validado, sin bloqueo y desde «Pendiente de pago» o «Recibido».
 *   La web no envía nada a fabricación antes de esa autorización.
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementOpsStatus.php';

final class ZementOpsRules
{
    /**
     * @param list<float> $receipts importes recibidos vigentes (sin los anulados)
     */
    public static function paymentStatus(float $expected, array $receipts, bool $isValidated, bool $isRefunded): string
    {
        if ($isRefunded) {
            return ZementOpsStatus::PAYMENT_REFUNDED;
        }
        if ($isValidated) {
            return ZementOpsStatus::PAYMENT_VALIDATED;
        }
        $received = self::cents(array_sum($receipts));
        if ($received <= 0) {
            return ZementOpsStatus::PAYMENT_PENDING;
        }

        return $received < self::cents($expected) ? ZementOpsStatus::PAYMENT_PARTIAL : ZementOpsStatus::PAYMENT_RECEIVED;
    }

    /** Lo que falta por cobrar (nunca negativo). */
    public static function outstanding(float $expected, array $receipts): float
    {
        return max(0, self::cents($expected) - self::cents(array_sum($receipts))) / 100;
    }

    /**
     * Motivo por el que no se puede validar el cobro, o null si se puede.
     *
     * @param list<float> $receipts
     */
    public static function validationBlocker(string $orderStatus, string $paymentStatus, float $expected, array $receipts): ?string
    {
        if ($orderStatus === ZementOpsStatus::ORDER_CANCELLED) {
            return 'El pedido está cancelado.';
        }
        if ($paymentStatus === ZementOpsStatus::PAYMENT_VALIDATED) {
            return 'El cobro ya está validado.';
        }
        if ($paymentStatus === ZementOpsStatus::PAYMENT_REFUNDED) {
            return 'El cobro está reembolsado.';
        }
        if (self::cents(array_sum($receipts)) < self::cents($expected)) {
            return 'Falta cobrar ' . number_format(self::outstanding($expected, $receipts), 2, ',', '.') . ' €: registra el cobro completo antes de validarlo.';
        }

        return null;
    }

    /** Motivo por el que no se puede autorizar el pedido, o null si se puede. */
    public static function authorizationBlocker(string $orderStatus, string $paymentStatus, bool $isBlocked): ?string
    {
        if ($isBlocked) {
            return 'El pedido está bloqueado: desbloquéalo antes de autorizarlo.';
        }
        if (!in_array($orderStatus, [ZementOpsStatus::ORDER_RECEIVED, ZementOpsStatus::ORDER_PAYMENT_PENDING], true)) {
            return 'El pedido ya está «' . ZementOpsStatus::label(ZementOpsStatus::ORDER, $orderStatus) . '».';
        }
        if ($paymentStatus !== ZementOpsStatus::PAYMENT_VALIDATED) {
            return 'Falta validar el cobro.';
        }

        return null;
    }

    public static function cents(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
