<?php

/**
 * Operación de cada pedido: sus seis estados, sus cobros recibidos y su historial.
 *
 * Sin duplicados ni pasos repetidos por un doble clic: cada cambio de estado es un UPDATE
 * condicionado al estado de partida, y solo si cambia una fila se apunta en el historial y se
 * lanzan sus efectos. Cada cobro lleva un identificador del formulario (nonce) único.
 *
 * Nada se borra: un cobro mal apuntado se anula con motivo y queda en la lista.
 *
 * Al autorizar se lanza el gancho actionZementOpsAuthorized (id_order): ahí se engancharán el
 * albarán de carga y el envío a fabricación (fase 3b).
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementOpsLog.php';
require_once __DIR__ . '/ZementOpsRules.php';
require_once __DIR__ . '/ZementOpsStatus.php';

final class ZementOpsOperations
{
    public const TABLE = 'zementops_operation';
    public const PAYMENTS = 'zementops_payment';

    public static function createTables(): void
    {
        $db = Db::getInstance();
        $engine = _MYSQL_ENGINE_;
        $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . "` (
            `id_order` INT UNSIGNED NOT NULL,
            `order_status` VARCHAR(24) NOT NULL,
            `payment_status` VARCHAR(24) NOT NULL,
            `delivery_status` VARCHAR(24) NOT NULL,
            `invoice_status` VARCHAR(24) NOT NULL,
            `accounting_status` VARCHAR(24) NOT NULL,
            `purchase_status` VARCHAR(24) NOT NULL,
            `expected_amount` DECIMAL(20,6) NOT NULL DEFAULT 0,
            `id_currency` INT UNSIGNED NOT NULL DEFAULT 0,
            `payment_method` VARCHAR(255) NOT NULL DEFAULT '',
            `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
            `block_reason` VARCHAR(255) NOT NULL DEFAULT '',
            `validated_by` INT UNSIGNED NOT NULL DEFAULT 0,
            `validated_at` DATETIME NULL,
            `authorized_by` INT UNSIGNED NOT NULL DEFAULT 0,
            `authorized_at` DATETIME NULL,
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_order`),
            KEY `order_status` (`order_status`),
            KEY `payment_status` (`payment_status`)
        ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4");
        $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::PAYMENTS . "` (
            `id_zementops_payment` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_order` INT UNSIGNED NOT NULL,
            `amount` DECIMAL(20,6) NOT NULL,
            `method` VARCHAR(64) NOT NULL DEFAULT '',
            `received_on` DATE NOT NULL,
            `bank_reference` VARCHAR(128) NOT NULL DEFAULT '',
            `due_on` DATE NULL,
            `receipt_file` VARCHAR(100) NOT NULL DEFAULT '',
            `receipt_name` VARCHAR(255) NOT NULL DEFAULT '',
            `note` VARCHAR(255) NOT NULL DEFAULT '',
            `nonce` CHAR(32) NOT NULL,
            `id_employee` INT UNSIGNED NOT NULL DEFAULT 0,
            `date_add` DATETIME NOT NULL,
            `is_void` TINYINT(1) NOT NULL DEFAULT 0,
            `void_reason` VARCHAR(255) NOT NULL DEFAULT '',
            `voided_by` INT UNSIGNED NOT NULL DEFAULT 0,
            `voided_at` DATETIME NULL,
            PRIMARY KEY (`id_zementops_payment`),
            UNIQUE KEY `nonce` (`nonce`),
            KEY `id_order` (`id_order`)
        ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Alta de la operación de un pedido (una sola vez). Pasa directamente a «Pendiente de pago»:
     * nada sigue hasta que administración valide el cobro.
     *
     * @return bool true si se ha creado ahora
     */
    public static function open(Order $order, string $origin): bool
    {
        $now = date('Y-m-d H:i:s');
        $created = Db::getInstance()->insert(self::TABLE, [
            'id_order' => (int) $order->id,
            'order_status' => ZementOpsStatus::ORDER_RECEIVED,
            'payment_status' => ZementOpsStatus::PAYMENT_PENDING,
            'delivery_status' => ZementOpsStatus::DELIVERY_NONE,
            'invoice_status' => ZementOpsStatus::INVOICE_PENDING,
            'accounting_status' => ZementOpsStatus::ACCOUNTING_NONE,
            'purchase_status' => ZementOpsStatus::PURCHASE_PENDING,
            'expected_amount' => (float) $order->total_paid_tax_incl,
            'id_currency' => (int) $order->id_currency,
            'payment_method' => pSQL((string) $order->payment),
            'date_add' => $now,
            'date_upd' => $now,
        ], false, true, Db::INSERT_IGNORE) && Db::getInstance()->Affected_Rows() > 0;

        if ($created) {
            ZementOpsLog::add((int) $order->id, ZementOpsStatus::ORDER, $origin, 0, '', ZementOpsStatus::ORDER_RECEIVED);
            self::move((int) $order->id, ZementOpsStatus::ORDER, [ZementOpsStatus::ORDER_RECEIVED], ZementOpsStatus::ORDER_PAYMENT_PENDING, 0, 'A la espera de que administración compruebe el cobro.');
        }

        return $created;
    }

    /** @return array<string, string>|null */
    public static function get(int $idOrder): ?array
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_order = ' . $idOrder);

        return $row ?: null;
    }

    /** @return list<array<string, string>> cobros del pedido, también los anulados */
    public static function payments(int $idOrder): array
    {
        return Db::getInstance()->executeS(
            'SELECT p.*, CONCAT(e.firstname, \' \', e.lastname) AS employee
            FROM `' . _DB_PREFIX_ . self::PAYMENTS . '` p
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = p.id_employee
            WHERE p.id_order = ' . $idOrder . ' ORDER BY p.received_on ASC, p.id_zementops_payment ASC'
        ) ?: [];
    }

    /** @return list<float> importes vigentes (sin anulados) */
    public static function receivedAmounts(int $idOrder): array
    {
        return array_map('floatval', array_column(Db::getInstance()->executeS(
            'SELECT amount FROM `' . _DB_PREFIX_ . self::PAYMENTS . '` WHERE id_order = ' . $idOrder . ' AND is_void = 0'
        ) ?: [], 'amount'));
    }

    /**
     * Apunta un cobro recibido. Un formulario enviado dos veces (mismo nonce) no lo duplica.
     *
     * @param array{amount: float, method: string, received_on: string, bank_reference: string, due_on: ?string, note: string, receipt_file?: string, receipt_name?: string} $data
     *
     * @return bool true si se ha apuntado ahora
     */
    public static function addPayment(int $idOrder, array $data, string $nonce, int $idEmployee): bool
    {
        $operation = self::get($idOrder);
        if ($operation === null) {
            throw new RuntimeException('El pedido no está en el circuito.');
        }
        if (in_array($operation['payment_status'], [ZementOpsStatus::PAYMENT_VALIDATED, ZementOpsStatus::PAYMENT_REFUNDED], true)) {
            throw new RuntimeException('El cobro ya está ' . mb_strtolower(ZementOpsStatus::label(ZementOpsStatus::PAYMENT, $operation['payment_status'])) . ': no se pueden añadir más.');
        }
        if ($data['amount'] <= 0) {
            throw new RuntimeException('El importe tiene que ser mayor que cero.');
        }

        $added = Db::getInstance()->insert(self::PAYMENTS, [
            'id_order' => $idOrder,
            'amount' => $data['amount'],
            'method' => pSQL($data['method']),
            'received_on' => pSQL($data['received_on']),
            'bank_reference' => pSQL($data['bank_reference']),
            'due_on' => $data['due_on'] !== null ? pSQL($data['due_on']) : null,
            'receipt_file' => pSQL($data['receipt_file'] ?? ''),
            'receipt_name' => pSQL($data['receipt_name'] ?? ''),
            'note' => pSQL($data['note']),
            'nonce' => pSQL($nonce),
            'id_employee' => $idEmployee,
            'date_add' => date('Y-m-d H:i:s'),
        ], true, true, Db::INSERT_IGNORE) && Db::getInstance()->Affected_Rows() > 0;

        if ($added) {
            ZementOpsLog::add($idOrder, ZementOpsStatus::PAYMENT, 'Cobro apuntado: ' . self::money($data['amount'])
                . ' (' . $data['method'] . ($data['bank_reference'] !== '' ? ', ref. ' . $data['bank_reference'] : '') . ').', $idEmployee);
            self::refreshPayment($idOrder, $idEmployee);
        }

        return $added;
    }

    public static function voidPayment(int $idPayment, string $reason, int $idEmployee): void
    {
        $payment = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . self::PAYMENTS . '` WHERE id_zementops_payment = ' . $idPayment);
        if (!$payment) {
            throw new RuntimeException('Cobro no encontrado.');
        }
        $operation = self::get((int) $payment['id_order']);
        if ($operation !== null && $operation['payment_status'] === ZementOpsStatus::PAYMENT_VALIDATED) {
            throw new RuntimeException('El cobro ya está validado: no se puede anular un pago apuntado.');
        }
        if (trim($reason) === '') {
            throw new RuntimeException('Escribe el motivo de la anulación.');
        }
        Db::getInstance()->update(self::PAYMENTS, [
            'is_void' => 1,
            'void_reason' => pSQL($reason),
            'voided_by' => $idEmployee,
            'voided_at' => date('Y-m-d H:i:s'),
        ], 'id_zementops_payment = ' . $idPayment . ' AND is_void = 0');
        if (Db::getInstance()->Affected_Rows() > 0) {
            ZementOpsLog::add((int) $payment['id_order'], ZementOpsStatus::PAYMENT, 'Cobro de ' . self::money((float) $payment['amount']) . ' anulado: ' . $reason, $idEmployee);
            self::refreshPayment((int) $payment['id_order'], $idEmployee);
        }
    }

    /** Administración comprueba que el cobro está completo y lo valida. */
    public static function validatePayment(int $idOrder, int $idEmployee): void
    {
        $operation = self::get($idOrder) ?? throw new RuntimeException('El pedido no está en el circuito.');
        $amounts = self::receivedAmounts($idOrder);
        $blocker = ZementOpsRules::validationBlocker($operation['order_status'], $operation['payment_status'], (float) $operation['expected_amount'], $amounts);
        if ($blocker !== null) {
            throw new RuntimeException($blocker);
        }
        $moved = self::move($idOrder, ZementOpsStatus::PAYMENT, [ZementOpsStatus::PAYMENT_RECEIVED], ZementOpsStatus::PAYMENT_VALIDATED, $idEmployee, 'Cobro comprobado y validado: ' . self::money(array_sum($amounts)) . '.', [
            'validated_by' => $idEmployee,
            'validated_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$moved) {
            throw new RuntimeException('El cobro ha cambiado mientras tanto: vuelve a cargar la página.');
        }
    }

    /**
     * Autoriza el pedido (una sola vez) y lanza actionZementOpsAuthorized. Si el pedido de
     * PrestaShop aún espera el pago, pasa a «Pago aceptado» (correo al cliente).
     */
    public static function authorize(int $idOrder, int $idEmployee): void
    {
        $operation = self::get($idOrder) ?? throw new RuntimeException('El pedido no está en el circuito.');
        $blocker = ZementOpsRules::authorizationBlocker($operation['order_status'], $operation['payment_status'], (bool) $operation['is_blocked']);
        if ($blocker !== null) {
            throw new RuntimeException($blocker);
        }

        $moved = self::move($idOrder, ZementOpsStatus::ORDER, [ZementOpsStatus::ORDER_RECEIVED, ZementOpsStatus::ORDER_PAYMENT_PENDING], ZementOpsStatus::ORDER_AUTHORIZED, $idEmployee, 'Pedido autorizado: puede pasar a fabricación.', [
            'authorized_by' => $idEmployee,
            'authorized_at' => date('Y-m-d H:i:s'),
        ], 'AND payment_status = \'' . ZementOpsStatus::PAYMENT_VALIDATED . '\' AND is_blocked = 0');
        if (!$moved) {
            throw new RuntimeException('El pedido ha cambiado mientras tanto: vuelve a cargar la página.');
        }

        self::markNativePaid($idOrder, $idEmployee);
        Hook::exec('actionZementOpsAuthorized', ['id_order' => $idOrder, 'id_employee' => $idEmployee]);
    }

    public static function block(int $idOrder, string $reason, int $idEmployee): void
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Escribe el motivo del bloqueo.');
        }
        Db::getInstance()->update(self::TABLE, [
            'is_blocked' => 1,
            'block_reason' => pSQL($reason),
            'date_upd' => date('Y-m-d H:i:s'),
        ], 'id_order = ' . $idOrder . ' AND is_blocked = 0 AND order_status <> \'' . ZementOpsStatus::ORDER_CANCELLED . '\'');
        if (Db::getInstance()->Affected_Rows() > 0) {
            ZementOpsLog::add($idOrder, ZementOpsStatus::ORDER, 'Pedido bloqueado: ' . $reason, $idEmployee);
        }
    }

    public static function unblock(int $idOrder, int $idEmployee): void
    {
        Db::getInstance()->update(self::TABLE, [
            'is_blocked' => 0,
            'block_reason' => '',
            'date_upd' => date('Y-m-d H:i:s'),
        ], 'id_order = ' . $idOrder . ' AND is_blocked = 1');
        if (Db::getInstance()->Affected_Rows() > 0) {
            ZementOpsLog::add($idOrder, ZementOpsStatus::ORDER, 'Pedido desbloqueado.', $idEmployee);
        }
    }

    /**
     * Cancela la operación. Desde el panel también cancela el pedido de PrestaShop (con su
     * correo); si la cancelación llega de PrestaShop, solo se apunta.
     *
     * @return bool false si ya estaba cancelado
     */
    public static function cancel(int $idOrder, string $reason, int $idEmployee, bool $alsoNative): bool
    {
        $operation = self::get($idOrder) ?? throw new RuntimeException('El pedido no está en el circuito.');
        if ($alsoNative && trim($reason) === '') {
            throw new RuntimeException('Escribe el motivo de la cancelación.');
        }
        $active = array_diff(array_keys(ZementOpsStatus::LABELS[ZementOpsStatus::ORDER]), [ZementOpsStatus::ORDER_CANCELLED]);
        $moved = self::move($idOrder, ZementOpsStatus::ORDER, $active, ZementOpsStatus::ORDER_CANCELLED, $idEmployee, 'Pedido cancelado' . ($reason !== '' ? ': ' . $reason : '.'));
        if (!$moved) {
            return false;
        }
        if ($operation['order_status'] !== ZementOpsStatus::ORDER_PAYMENT_PENDING && $operation['order_status'] !== ZementOpsStatus::ORDER_RECEIVED) {
            // Ya autorizado o más allá: puede haber albarán, fabricación o cobro que ajustar.
            ZementOpsLog::add($idOrder, 'system', 'Aviso a administración: el pedido se ha cancelado después de autorizarlo. Revisa el cobro y los documentos.', 0);
        }
        if ($alsoNative) {
            $order = new Order($idOrder);
            $canceled = (int) Configuration::get('PS_OS_CANCELED');
            if (Validate::isLoadedObject($order) && (int) $order->getCurrentState() !== $canceled) {
                $order->setCurrentState($canceled, $idEmployee);
            }
        }

        return true;
    }

    /** El pedido se ha reembolsado en PrestaShop: el cobro pasa a «Reembolsado». */
    public static function refund(int $idOrder, int $idEmployee, string $message): void
    {
        $current = self::get($idOrder);
        if ($current === null) {
            return;
        }
        $from = array_diff(array_keys(ZementOpsStatus::LABELS[ZementOpsStatus::PAYMENT]), [ZementOpsStatus::PAYMENT_REFUNDED]);
        self::move($idOrder, ZementOpsStatus::PAYMENT, $from, ZementOpsStatus::PAYMENT_REFUNDED, $idEmployee, $message);
    }

    /**
     * Cuenta las operaciones por grupo del panel general (las claves son las de ZementOps::COUNTERS).
     *
     * @return array<string, int>
     */
    public static function counters(): array
    {
        $row = Db::getInstance()->getRow(
            'SELECT
                SUM(order_status IN (\'received\', \'payment_pending\') AND payment_status = \'pending\' AND is_blocked = 0) AS new_orders,
                SUM(order_status IN (\'received\', \'payment_pending\') AND payment_status IN (\'pending\', \'partial\')) AS payment_pending,
                SUM(order_status IN (\'received\', \'payment_pending\') AND payment_status = \'received\') AS to_validate,
                SUM(order_status IN (\'received\', \'payment_pending\') AND payment_status = \'validated\') AS to_authorize,
                SUM(order_status = \'authorized\') AS authorized,
                SUM(is_blocked = 1 AND order_status <> \'cancelled\') AS blocked
            FROM `' . _DB_PREFIX_ . self::TABLE . '`'
        ) ?: [];

        return array_map('intval', $row);
    }

    /**
     * Cambia un estado si está en uno de los de partida. Solo si cambia una fila se apunta en el
     * historial: así un doble clic o dos personas a la vez no repiten el paso.
     *
     * @param list<string> $from
     * @param array<string, mixed> $extra columnas que se guardan a la vez
     */
    public static function move(int $idOrder, string $type, array $from, string $to, int $idEmployee, string $message, array $extra = [], string $condition = ''): bool
    {
        if (!ZementOpsStatus::isValid($type, $to)) {
            throw new InvalidArgumentException("Estado no válido: {$type} → {$to}");
        }
        $column = $type . '_status';
        $current = (string) Db::getInstance()->getValue('SELECT `' . $column . '` FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_order = ' . $idOrder);
        $list = implode(', ', array_map(static fn (string $status): string => '\'' . pSQL($status) . '\'', $from));

        Db::getInstance()->update(self::TABLE, [$column => pSQL($to), 'date_upd' => date('Y-m-d H:i:s')] + $extra, 'id_order = ' . $idOrder . ' AND `' . $column . '` IN (' . $list . ') ' . $condition);
        if (Db::getInstance()->Affected_Rows() < 1) {
            return false;
        }
        ZementOpsLog::add($idOrder, $type, $message, $idEmployee, $current, $to);

        return true;
    }

    /** Recalcula el estado del cobro con lo recibido (hasta que se valida). */
    private static function refreshPayment(int $idOrder, int $idEmployee): void
    {
        $operation = self::get($idOrder);
        if ($operation === null) {
            return;
        }
        $status = ZementOpsRules::paymentStatus((float) $operation['expected_amount'], self::receivedAmounts($idOrder), false, false);
        $open = [ZementOpsStatus::PAYMENT_PENDING, ZementOpsStatus::PAYMENT_PARTIAL, ZementOpsStatus::PAYMENT_RECEIVED];
        if ($status !== $operation['payment_status'] && in_array($operation['payment_status'], $open, true)) {
            self::move($idOrder, ZementOpsStatus::PAYMENT, [$operation['payment_status']], $status, $idEmployee, 'Cobro: ' . ZementOpsStatus::label(ZementOpsStatus::PAYMENT, $status)
                . ' (pendiente: ' . self::money(ZementOpsRules::outstanding((float) $operation['expected_amount'], self::receivedAmounts($idOrder))) . ').');
        }
    }

    /** Pedido de PrestaShop que aún espera el pago → «Pago aceptado». */
    private static function markNativePaid(int $idOrder, int $idEmployee): void
    {
        $order = new Order($idOrder);
        if (!Validate::isLoadedObject($order)) {
            return;
        }
        $state = new OrderState((int) $order->getCurrentState());
        if (Validate::isLoadedObject($state) && !$state->paid && (int) $state->id !== (int) Configuration::get('PS_OS_CANCELED')) {
            $order->setCurrentState((int) Configuration::get('PS_OS_PAYMENT'), $idEmployee);
        }
    }

    private static function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.') . ' €';
    }
}
