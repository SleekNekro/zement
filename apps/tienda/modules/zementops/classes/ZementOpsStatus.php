<?php

/**
 * Estados independientes de cada operación (especificación «Circuito operativo del pedido»,
 * 16/12/2026): pedido, cobro, albarán, factura, contabilidad y compra. Claves en inglés (se
 * guardan en la base de datos) y etiquetas del panel en español.
 *
 * «Cancelado / bloqueado» del pedido son dos cosas: cancelado es un estado final y bloqueado es
 * una marca aparte (con motivo) que retiene el pedido en el estado en que esté.
 */

declare(strict_types=1);

final class ZementOpsStatus
{
    public const ORDER = 'order';
    public const PAYMENT = 'payment';
    public const DELIVERY = 'delivery';
    public const INVOICE = 'invoice';
    public const ACCOUNTING = 'accounting';
    public const PURCHASE = 'purchase';

    public const ORDER_RECEIVED = 'received';
    public const ORDER_PAYMENT_PENDING = 'payment_pending';
    public const ORDER_AUTHORIZED = 'authorized';
    public const ORDER_SENT_TO_FACTORY = 'sent_to_factory';
    public const ORDER_IN_PREPARATION = 'in_preparation';
    public const ORDER_LOAD_CONFIRMED = 'load_confirmed';
    public const ORDER_SHIPPED = 'shipped';
    public const ORDER_DELIVERED = 'delivered';
    public const ORDER_CANCELLED = 'cancelled';

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PARTIAL = 'partial';
    public const PAYMENT_RECEIVED = 'received';
    public const PAYMENT_VALIDATED = 'validated';
    public const PAYMENT_REFUNDED = 'refunded';

    public const DELIVERY_NONE = 'none';
    public const DELIVERY_GENERATED = 'generated';
    public const DELIVERY_SENT = 'sent';
    public const DELIVERY_SIGNED = 'signed';
    public const DELIVERY_VOIDED = 'voided';
    public const INVOICE_PENDING = 'pending';
    public const ACCOUNTING_NONE = 'none';
    public const PURCHASE_PENDING = 'pending_invoice';

    /** Etiqueta del panel de cada estado, por tipo. */
    public const LABELS = [
        self::ORDER => [
            self::ORDER_RECEIVED => 'Recibido',
            self::ORDER_PAYMENT_PENDING => 'Pendiente de pago',
            self::ORDER_AUTHORIZED => 'Autorizado',
            self::ORDER_SENT_TO_FACTORY => 'Enviado a fabricación',
            self::ORDER_IN_PREPARATION => 'En preparación',
            self::ORDER_LOAD_CONFIRMED => 'Carga confirmada',
            self::ORDER_SHIPPED => 'Expedido',
            self::ORDER_DELIVERED => 'Entregado',
            self::ORDER_CANCELLED => 'Cancelado',
        ],
        self::PAYMENT => [
            self::PAYMENT_PENDING => 'Pendiente',
            self::PAYMENT_PARTIAL => 'Parcial',
            self::PAYMENT_RECEIVED => 'Recibido sin conciliar',
            self::PAYMENT_VALIDATED => 'Validado',
            self::PAYMENT_REFUNDED => 'Reembolsado',
        ],
        self::DELIVERY => [
            self::DELIVERY_NONE => 'No generado',
            self::DELIVERY_GENERATED => 'Generado',
            self::DELIVERY_SENT => 'Enviado',
            self::DELIVERY_SIGNED => 'Firmado y salida validada',
            self::DELIVERY_VOIDED => 'Rectificado / anulado',
        ],
        self::INVOICE => [
            self::INVOICE_PENDING => 'Pendiente',
            'issued' => 'Emitida',
            'sent' => 'Enviada',
            'send_error' => 'Error de envío',
            'rectified' => 'Rectificada',
        ],
        self::ACCOUNTING => [
            self::ACCOUNTING_NONE => 'Sin factura',
            'pending' => 'Pendiente de contabilizar',
            'posted' => 'Contabilizada',
            'incident' => 'Incidencia contable',
        ],
        self::PURCHASE => [
            self::PURCHASE_PENDING => 'Pendiente de factura',
            'received' => 'Recibida',
            'to_reconcile' => 'Por conciliar',
            'reconciled' => 'Conciliada',
            'incident' => 'Incidencia',
        ],
    ];

    /** Título de cada tipo de estado en el panel. */
    public const TYPES = [
        self::ORDER => 'Pedido',
        self::PAYMENT => 'Cobro',
        self::DELIVERY => 'Albarán',
        self::INVOICE => 'Factura',
        self::ACCOUNTING => 'Contabilidad',
        self::PURCHASE => 'Compra',
    ];

    /** Color de la etiqueta (clases badge de Bootstrap del panel). */
    private const TONES = [
        self::ORDER_CANCELLED => 'danger',
        self::ORDER_AUTHORIZED => 'success',
        self::PAYMENT_VALIDATED => 'success',
        self::PAYMENT_PARTIAL => 'warning',
        self::PAYMENT_RECEIVED => 'info',
        self::PAYMENT_REFUNDED => 'secondary',
        self::ORDER_PAYMENT_PENDING => 'warning',
        self::ORDER_SENT_TO_FACTORY => 'info',
        self::ORDER_IN_PREPARATION => 'info',
        self::ORDER_LOAD_CONFIRMED => 'info',
        self::ORDER_SHIPPED => 'success',
        self::ORDER_DELIVERED => 'success',
    ];

    public static function label(string $type, string $status): string
    {
        return self::LABELS[$type][$status] ?? $status;
    }

    public static function tone(string $type, string $status): string
    {
        if ($type === self::PAYMENT && $status === self::PAYMENT_PENDING) {
            return 'warning';
        }
        if ($type === self::DELIVERY) {
            return match ($status) {
                self::DELIVERY_GENERATED => 'warning',
                self::DELIVERY_SENT => 'info',
                self::DELIVERY_SIGNED => 'success',
                default => 'secondary',
            };
        }

        return self::TONES[$status] ?? 'secondary';
    }

    public static function isValid(string $type, string $status): bool
    {
        return isset(self::LABELS[$type][$status]);
    }
}
