<?php

/**
 * Pedidos → Circuito de pedidos.
 *
 * - Lista: contadores del panel general (pedidos nuevos, pendientes de pago, cobros por validar,
 *   por autorizar, autorizados y bloqueados) que filtran la lista, y los seis estados de cada
 *   pedido.
 * - Ficha («Ver»): pedido (cliente, artículos, portes aparte, total), estados, cobros
 *   (apuntar, anular, validar), autorizar, albarán de carga y fabricación (PDF, reenviar a
 *   Satine, albarán firmado, validar la salida), bloquear, cancelar, notas e historial.
 *
 * Cada acción comprueba el rol del empleado (ZementOpsRoles) y va por POST con el token del panel.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../zementops.php';

class AdminZementOpsController extends ModuleAdminController
{
    /** Contador => [título, condición SQL sobre la operación «a»]. */
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = ZementOpsOperations::TABLE;
        $this->identifier = 'id_order';
        $this->className = '';
        $this->lang = false;
        $this->list_no_link = false;
        $this->_defaultOrderBy = 'id_order';
        $this->_defaultOrderWay = 'DESC';
        $this->allow_export = true;

        parent::__construct();

        $this->_select = 'o.reference, o.date_add AS order_date, o.total_paid_tax_incl AS total, CONCAT(c.firstname, \' \', c.lastname, IF(c.company <> \'\', CONCAT(\' · \', c.company), \'\')) AS customer';
        $this->_join = 'JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = a.id_order
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = o.id_customer';
        $where = ZementOpsCounters::where((string) Tools::getValue('zmCounter'));
        if ($where !== null) {
            $this->_where = ' AND ' . $where;
        }

        $this->fields_list = [
            'id_order' => ['title' => 'ID', 'class' => 'fixed-width-xs', 'align' => 'center', 'filter_key' => 'a!id_order'],
            'reference' => ['title' => 'Pedido', 'filter_key' => 'o!reference'],
            'order_date' => ['title' => 'Fecha', 'type' => 'datetime', 'filter_key' => 'o!date_add'],
            'customer' => ['title' => 'Cliente', 'havingFilter' => true],
            'total' => ['title' => 'Total', 'type' => 'price', 'align' => 'text-right', 'search' => false],
            'order_status' => $this->statusColumn(ZementOpsStatus::ORDER),
            'payment_status' => $this->statusColumn(ZementOpsStatus::PAYMENT),
            'delivery_status' => $this->statusColumn(ZementOpsStatus::DELIVERY),
            'invoice_status' => $this->statusColumn(ZementOpsStatus::INVOICE),
            'is_blocked' => ['title' => 'Bloqueado', 'type' => 'bool', 'align' => 'center', 'filter_key' => 'a!is_blocked', 'callback' => 'blockedBadge'],
        ];
        $this->addRowAction('view');
    }

    /** Mensaje de la última acción (tras la redirección). */
    public function init(): void
    {
        parent::init();
        $message = (string) $this->context->cookie->__get('zementops_flash');
        if ($message !== '') {
            $this->confirmations[] = $message;
            $this->context->cookie->__unset('zementops_flash');
        }
    }

    public function setMedia($isNewTheme = false): void
    {
        parent::setMedia($isNewTheme);
        $this->addCSS(_MODULE_DIR_ . 'zementops/views/css/admin.css');
    }

    public function initToolbar(): void
    {
        parent::initToolbar();
        unset($this->toolbar_btn['new']);
    }

    public function initContent(): void
    {
        if (!ZementOpsRoles::can($this->context->employee, 'view')) {
            $this->errors[] = 'Tu perfil no tiene acceso al circuito de pedidos.';

            return;
        }
        parent::initContent();
    }

    public function renderList(): string
    {
        $counts = ZementOpsCounters::counts();
        $active = (string) Tools::getValue('zmCounter');
        $counters = [];
        foreach (ZementOpsCounters::DEFINITIONS as $key => $definition) {
            $isReady = $definition[1] !== null;
            $counters[] = [
                'title' => $definition[0],
                'count' => $isReady ? $counts[$key] : '—',
                'note' => $definition[2] ?? '',
                'url' => $isReady ? $this->context->link->getAdminLink(ZementOps::ADMIN_TAB, true, [], $active === $key ? [] : ['zmCounter' => $key]) : '',
                'isActive' => $active === $key,
            ];
        }
        $this->context->smarty->assign('zementOpsCounters', $counters);

        return $this->module->fetch('module:zementops/views/templates/admin/counters.tpl') . parent::renderList();
    }

    public function postProcess(): void
    {
        if (Tools::getIsset('zmDownload')) {
            $this->downloadReceipt((int) Tools::getValue('zmDownload'));
        }
        if (Tools::getIsset('zmDelivery')) {
            $this->downloadDelivery((int) Tools::getValue('id_order'), (string) Tools::getValue('zmDelivery'));
        }
        $action = (string) Tools::getValue('zmAction');
        if ($action === '' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            parent::postProcess();

            return;
        }

        $idOrder = (int) Tools::getValue('id_order');
        $employee = $this->context->employee;
        $idEmployee = (int) $employee->id;
        $permission = match ($action) {
            'addPayment', 'voidPayment', 'validatePayment' => 'payment',
            'authorize' => 'authorize',
            'block', 'unblock' => 'block',
            'cancel' => 'cancel',
            'note' => 'note',
            'sendFactory', 'validateShipment', 'rectify' => 'delivery',
            default => null,
        };
        if ($permission === null || !ZementOpsRoles::can($employee, $permission)) {
            $this->errors[] = 'Tu perfil no puede hacer esto.';

            return;
        }

        try {
            $done = match ($action) {
                'addPayment' => $this->addPayment($idOrder, $idEmployee),
                'voidPayment' => $this->voidPayment($idEmployee),
                'validatePayment' => $this->step(fn () => ZementOpsOperations::validatePayment($idOrder, $idEmployee), 'Cobro validado.'),
                'authorize' => $this->step(fn () => ZementOpsOperations::authorize($idOrder, $idEmployee), 'Pedido autorizado.'),
                'block' => $this->step(fn () => ZementOpsOperations::block($idOrder, trim((string) Tools::getValue('reason')), $idEmployee), 'Pedido bloqueado.'),
                'unblock' => $this->step(fn () => ZementOpsOperations::unblock($idOrder, $idEmployee), 'Pedido desbloqueado.'),
                'cancel' => ZementOpsOperations::cancel($idOrder, trim((string) Tools::getValue('reason')), $idEmployee, true) ? 'Pedido cancelado.' : 'El pedido ya estaba cancelado.',
                'note' => $this->addNote($idOrder, $idEmployee),
                'sendFactory' => $this->sendFactory($idOrder),
                'validateShipment' => $this->validateShipment($idOrder, $idEmployee),
                'rectify' => $this->rectify($idOrder, $idEmployee),
            };
        } catch (RuntimeException $exception) {
            $this->errors[] = $exception->getMessage();
            $done = null;
        }

        if ($done !== null && $this->errors === []) {
            $this->redirectToView($idOrder, $done);
        }
    }

    public function renderView(): string
    {
        $idOrder = (int) Tools::getValue('id_order');
        $operation = ZementOpsOperations::get($idOrder);
        $order = new Order($idOrder);
        if ($operation === null || !Validate::isLoadedObject($order)) {
            $this->errors[] = 'Este pedido no está en el circuito.';

            return '';
        }

        $employee = $this->context->employee;
        $currency = new Currency((int) $order->id_currency);
        $locale = Tools::getContextLocale($this->context);
        $money = static fn (float $amount): string => $locale->formatPrice($amount, $currency->iso_code);
        $amounts = ZementOpsOperations::receivedAmounts($idOrder);
        $expected = (float) $operation['expected_amount'];

        $payments = array_map(fn (array $payment): array => [
            'id' => (int) $payment['id_zementops_payment'],
            'amount' => $money((float) $payment['amount']),
            'method' => $payment['method'],
            'receivedOn' => Tools::displayDate($payment['received_on']),
            'reference' => $payment['bank_reference'],
            'dueOn' => $payment['due_on'] ? Tools::displayDate($payment['due_on']) : '',
            'note' => $payment['note'],
            'employee' => trim((string) $payment['employee']) ?: 'Automático',
            'receiptUrl' => $payment['receipt_file'] !== '' ? $this->viewUrl($idOrder, ['zmDownload' => (int) $payment['id_zementops_payment']]) : '',
            'receiptName' => $payment['receipt_name'],
            'isVoid' => (bool) $payment['is_void'],
            'voidReason' => $payment['void_reason'],
        ], ZementOpsOperations::payments($idOrder));

        $log = array_map(static fn (array $line): array => [
            'date' => Tools::displayDate($line['date_add'], true),
            'type' => ZementOpsStatus::TYPES[$line['type']] ?? match ($line['type']) {
                'native' => 'PrestaShop',
                'note' => 'Nota',
                default => 'Sistema',
            },
            'change' => $line['to_status'] !== '' && isset(ZementOpsStatus::LABELS[$line['type']])
                ? ($line['from_status'] !== '' ? ZementOpsStatus::label($line['type'], $line['from_status']) . ' → ' : '') . ZementOpsStatus::label($line['type'], $line['to_status'])
                : '',
            'message' => $line['message'],
            'employee' => trim((string) $line['employee']) ?: 'Automático',
        ], ZementOpsLog::forOrder($idOrder));

        $this->context->smarty->assign('zementOp', [
            'idOrder' => $idOrder,
            'reference' => $order->reference,
            'date' => Tools::displayDate($order->date_add, true),
            'orderUrl' => $this->context->link->getAdminLink('AdminOrders', true, ['route' => 'admin_orders_view', 'orderId' => $idOrder]),
            'customer' => $this->customerData($order),
            'lines' => $this->orderLines($order, $money),
            'totals' => [
                'products' => $money((float) $order->total_products_wt),
                'discounts' => (float) $order->total_discounts_tax_incl > 0 ? $money(-(float) $order->total_discounts_tax_incl) : '',
                'shipping' => $money((float) $order->total_shipping_tax_incl),
                'tax' => $money((float) $order->total_paid_tax_incl - (float) $order->total_paid_tax_excl),
                'total' => $money((float) $order->total_paid_tax_incl),
            ],
            'statuses' => ZementOps::statusChips($operation),
            'isBlocked' => (bool) $operation['is_blocked'],
            'blockReason' => $operation['block_reason'],
            'isCancelled' => $operation['order_status'] === ZementOpsStatus::ORDER_CANCELLED,
            'paymentMethod' => $operation['payment_method'],
            'expected' => $money($expected),
            'received' => $money(array_sum($amounts)),
            'outstanding' => $money(ZementOpsRules::outstanding($expected, $amounts)),
            'outstandingRaw' => number_format(ZementOpsRules::outstanding($expected, $amounts), 2, '.', ''),
            'payments' => $payments,
            'validationBlocker' => ZementOpsRules::validationBlocker($operation['order_status'], $operation['payment_status'], $expected, $amounts),
            'authorizationBlocker' => ZementOpsRules::authorizationBlocker($operation['order_status'], $operation['payment_status'], (bool) $operation['is_blocked']),
            'isPaymentOpen' => in_array($operation['payment_status'], [ZementOpsStatus::PAYMENT_PENDING, ZementOpsStatus::PAYMENT_PARTIAL, ZementOpsStatus::PAYMENT_RECEIVED], true),
            'validated' => $operation['validated_at'] ? Tools::displayDate($operation['validated_at'], true) . $this->employeeName((int) $operation['validated_by']) : '',
            'authorized' => $operation['authorized_at'] ? Tools::displayDate($operation['authorized_at'], true) . $this->employeeName((int) $operation['authorized_by']) : '',
            'log' => $log,
            'delivery' => $this->deliveryData($operation),
            'can' => [
                'payment' => ZementOpsRoles::can($employee, 'payment'),
                'authorize' => ZementOpsRoles::can($employee, 'authorize'),
                'block' => ZementOpsRoles::can($employee, 'block'),
                'cancel' => ZementOpsRoles::can($employee, 'cancel'),
                'note' => ZementOpsRoles::can($employee, 'note'),
                'delivery' => ZementOpsRoles::can($employee, 'delivery'),
            ],
            'formUrl' => $this->viewUrl($idOrder),
            'listUrl' => $this->context->link->getAdminLink(ZementOps::ADMIN_TAB),
            'nonce' => bin2hex(random_bytes(16)),
            'today' => date('Y-m-d'),
        ]);

        return $this->module->fetch('module:zementops/views/templates/admin/operation.tpl');
    }

    /** Etiqueta de un estado en la lista. */
    public function statusBadge(string $value, array $row, string $type = ''): string
    {
        return '<span class="zm-ops-tag zm-ops-tag--' . ZementOpsStatus::tone($type, $value) . '">' . htmlspecialchars(ZementOpsStatus::label($type, $value)) . '</span>';
    }

    public function orderBadge(string $value, array $row): string
    {
        return $this->statusBadge($value, $row, ZementOpsStatus::ORDER);
    }

    public function paymentBadge(string $value, array $row): string
    {
        return $this->statusBadge($value, $row, ZementOpsStatus::PAYMENT);
    }

    public function deliveryBadge(string $value, array $row): string
    {
        return $this->statusBadge($value, $row, ZementOpsStatus::DELIVERY);
    }

    public function invoiceBadge(string $value, array $row): string
    {
        return $this->statusBadge($value, $row, ZementOpsStatus::INVOICE);
    }

    public function blockedBadge(string $value, array $row): string
    {
        return (int) $value === 1 ? '<span class="zm-ops-tag zm-ops-tag--danger">Bloqueado</span>' : '';
    }

    /** @return array<string, mixed> */
    private function statusColumn(string $type): array
    {
        return [
            'title' => ZementOpsStatus::TYPES[$type],
            'type' => 'select',
            'list' => ZementOpsStatus::LABELS[$type],
            'filter_key' => 'a!' . $type . '_status',
            'callback' => $type . 'Badge',
            'align' => 'center',
        ];
    }

    private function addPayment(int $idOrder, int $idEmployee): string
    {
        $amount = (float) str_replace(',', '.', (string) Tools::getValue('amount'));
        $receivedOn = (string) Tools::getValue('received_on');
        $dueOn = (string) Tools::getValue('due_on');
        if (!Validate::isDate($receivedOn)) {
            throw new RuntimeException('La fecha del cobro no es válida.');
        }
        if ($dueOn !== '' && !Validate::isDate($dueOn)) {
            throw new RuntimeException('La fecha de vencimiento no es válida.');
        }
        $nonce = (string) Tools::getValue('nonce');
        if (!preg_match('/^[a-f0-9]{32}$/', $nonce)) {
            throw new RuntimeException('Formulario caducado: vuelve a cargar la página.');
        }
        $receipt = ZementOpsFiles::store($_FILES['receipt'] ?? [], ZementOpsFiles::RECEIPTS);

        $added = ZementOpsOperations::addPayment($idOrder, [
            'amount' => round($amount, 2),
            'method' => mb_substr(trim((string) Tools::getValue('method')) ?: 'Transferencia', 0, 64),
            'received_on' => $receivedOn,
            'bank_reference' => mb_substr(trim((string) Tools::getValue('bank_reference')), 0, 128),
            'due_on' => $dueOn !== '' ? $dueOn : null,
            'note' => mb_substr(trim((string) Tools::getValue('note')), 0, 255),
            'receipt_file' => $receipt['file'] ?? '',
            'receipt_name' => $receipt['name'] ?? '',
        ], $nonce, $idEmployee);

        return $added ? 'Cobro apuntado.' : 'Ese cobro ya estaba apuntado.';
    }

    private function voidPayment(int $idEmployee): string
    {
        ZementOpsOperations::voidPayment((int) Tools::getValue('id_payment'), trim((string) Tools::getValue('reason')), $idEmployee);

        return 'Cobro anulado.';
    }

    private function addNote(int $idOrder, int $idEmployee): string
    {
        $note = trim((string) Tools::getValue('note'));
        if ($note === '') {
            throw new RuntimeException('La nota está vacía.');
        }
        ZementOpsLog::add($idOrder, 'note', mb_substr($note, 0, 2000), $idEmployee);

        return 'Nota añadida.';
    }

    /** Crea el albarán si falta (pedido autorizado) y lo envía, o lo reenvía con un enlace nuevo. */
    private function sendFactory(int $idOrder): string
    {
        $operation = ZementOpsOperations::get($idOrder) ?? throw new RuntimeException('El pedido no está en el circuito.');
        if (in_array($operation['order_status'], [ZementOpsStatus::ORDER_RECEIVED, ZementOpsStatus::ORDER_PAYMENT_PENDING, ZementOpsStatus::ORDER_CANCELLED], true)) {
            throw new RuntimeException('Solo se envía a fabricación un pedido autorizado y no cancelado.');
        }
        $delivery = ZementOpsDelivery::forOrder($idOrder);
        if ($delivery !== null && $delivery['validated_at'] !== null) {
            throw new RuntimeException('La salida ya está validada.');
        }
        if ($delivery === null) {
            ZementOpsDelivery::create($idOrder);
        }

        return ZementOpsFactory::send($idOrder) ? 'Enviado a fabricación con un enlace nuevo (el anterior ya no sirve).' : throw new RuntimeException('No se pudo enviar: mira el historial.');
    }

    /** Anula el albarán vigente, emite el rectificado con las líneas actuales y lo envía a Satine. */
    private function rectify(int $idOrder, int $idEmployee): string
    {
        $new = ZementOpsDelivery::rectify($idOrder, (string) Tools::getValue('reason'), $idEmployee);
        $isSent = ZementOpsFactory::send($idOrder);

        return 'Albarán rectificado: ' . $new['number'] . ($isSent ? ', enviado a Satine.' : '. No se ha podido enviar a Satine: mira el aviso.');
    }

    private function validateShipment(int $idOrder, int $idEmployee): string
    {
        $delivery = ZementOpsDelivery::forOrder($idOrder) ?? throw new RuntimeException('El pedido no tiene albarán.');
        $note = trim((string) Tools::getValue('note'));
        if ($note === '') {
            throw new RuntimeException('Escribe cómo se ha resuelto la diferencia.');
        }
        $done = ZementOpsDelivery::validateShipment((int) $delivery['id_zementops_delivery'], $idEmployee, 'Salida validada a mano: ' . mb_substr($note, 0, 500));

        return $done ? 'Salida validada: el pedido pasa a «Enviado» y el cliente recibe su correo.' : 'La salida ya estaba validada.';
    }

    /** @return array<string, mixed>|null */
    private function deliveryData(array $operation): ?array
    {
        $idOrder = (int) $operation['id_order'];
        $delivery = ZementOpsDelivery::forOrder($idOrder);
        $isAuthorized = !in_array($operation['order_status'], [ZementOpsStatus::ORDER_RECEIVED, ZementOpsStatus::ORDER_PAYMENT_PENDING], true);
        $voided = array_map(fn (array $row): array => [
            'number' => $row['number'],
            'date' => Tools::displayDate($row['voided_at'], true),
            'reason' => $row['void_reason'],
            'employee' => trim((string) $row['employee']) ?: 'Automático',
            'pdfUrl' => $this->viewUrl($idOrder, ['zmDelivery' => 'pdf', 'id_delivery' => (int) $row['id_zementops_delivery']]),
        ], ZementOpsDelivery::voided($idOrder));
        if ($delivery === null) {
            return ['exists' => false, 'voided' => $voided, 'canCreate' => $isAuthorized && $operation['order_status'] !== ZementOpsStatus::ORDER_CANCELLED];
        }
        $date = static fn (?string $value): string => $value ? Tools::displayDate($value, true) : '';
        $waiting = ZementOpsDeliveryRules::waiting($delivery);

        return [
            'exists' => true,
            'number' => $delivery['number'],
            'pdfUrl' => $this->viewUrl($idOrder, ['zmDelivery' => 'pdf']),
            'signedUrl' => $delivery['signed_file'] !== '' ? $this->viewUrl($idOrder, ['zmDelivery' => 'signed']) : '',
            'steps' => [
                ['title' => 'Enviado a Satine', 'date' => $date($delivery['sent_at'])],
                ['title' => 'Recibido por Satine', 'date' => $date($delivery['received_at'])],
                ['title' => 'Carga preparada', 'date' => $date($delivery['prepared_at'])],
                ['title' => 'Albarán firmado subido', 'date' => $date($delivery['signed_at'])],
                ['title' => 'Salida validada', 'date' => $date($delivery['validated_at']) . $this->employeeName((int) $delivery['validated_by'])],
            ],
            'sendError' => $delivery['sent_at'] === null ? (string) $delivery['send_error'] : '',
            'attempts' => (int) $delivery['send_attempts'],
            'lines' => array_map(static fn (array $line): array => [
                'name' => $line['name'],
                'reference' => $line['reference'],
                'ordered' => (int) $line['quantity_ordered'],
                'prepared' => $line['quantity_prepared'] === null ? '' : (string) (int) $line['quantity_prepared'],
                'isDifferent' => $line['quantity_prepared'] !== null && (int) $line['quantity_prepared'] !== (int) $line['quantity_ordered'],
            ], ZementOpsDelivery::lines((int) $delivery['id_zementops_delivery'])),
            'packages' => $delivery['packages'] ?? '',
            'weight' => $delivery['weight'] !== null ? number_format((float) $delivery['weight'], 2, ',', '.') . ' kg' : '',
            'estimatedWeight' => number_format((float) $delivery['estimated_weight'], 2, ',', '.') . ' kg',
            'shippedOn' => $delivery['shipped_on'] ? Tools::displayDate($delivery['shipped_on']) : '',
            'tracking' => $delivery['tracking_number'],
            'difference' => trim((string) $delivery['difference']),
            'voided' => $voided,
            'waiting' => $waiting === null || $operation['order_status'] === ZementOpsStatus::ORDER_CANCELLED ? null : [
                'what' => ZementOpsDeliveryRules::WAIT_TEXT[$waiting[0]][0],
                'todo' => ZementOpsDeliveryRules::WAIT_TEXT[$waiting[0]][1],
                'days' => ZementOpsDeliveryRules::workingDaysSince(new DateTimeImmutable($waiting[1]), new DateTimeImmutable()),
                'isOverdue' => ZementOpsDeliveryRules::isOverdue($waiting[0], ZementOpsDeliveryRules::workingDaysSince(new DateTimeImmutable($waiting[1]), new DateTimeImmutable()), ZementOpsReminders::limits()),
            ],
            'canResend' => $delivery['validated_at'] === null && $operation['order_status'] !== ZementOpsStatus::ORDER_CANCELLED,
            'canRectify' => $delivery['validated_at'] === null && $operation['order_status'] !== ZementOpsStatus::ORDER_CANCELLED,
            'canValidate' => $delivery['signed_at'] !== null && $delivery['validated_at'] === null && $operation['order_status'] !== ZementOpsStatus::ORDER_CANCELLED,
        ];
    }

    private function downloadDelivery(int $idOrder, string $what): void
    {
        $idDelivery = (int) Tools::getValue('id_delivery');
        $delivery = $idDelivery > 0 ? ZementOpsDelivery::find($idDelivery) : ZementOpsDelivery::forOrder($idOrder);
        if ($delivery !== null && (int) $delivery['id_order'] !== $idOrder) {
            $delivery = null;
        }
        if (!ZementOpsRoles::can($this->context->employee, 'view') || $delivery === null) {
            $this->errors[] = 'No hay albarán que descargar.';

            return;
        }
        if ($what === 'signed') {
            ZementOpsFiles::download(ZementOpsFiles::SIGNED, (string) $delivery['signed_file'], $delivery['number'] . '-firmado.' . pathinfo((string) $delivery['signed_file'], PATHINFO_EXTENSION));
        }
        $pdf = ZementOpsDeliveryPdf::render($delivery, 'es');
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: inline; filename="' . ZementOpsDeliveryPdf::fileName($delivery) . '"');
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }

    private function step(callable $step, string $message): string
    {
        $step();

        return $message;
    }

    private function downloadReceipt(int $idPayment): void
    {
        if (!ZementOpsRoles::can($this->context->employee, 'view')) {
            $this->errors[] = 'Tu perfil no tiene acceso al circuito de pedidos.';

            return;
        }
        $payment = Db::getInstance()->getRow('SELECT receipt_file, receipt_name FROM `' . _DB_PREFIX_ . ZementOpsOperations::PAYMENTS . '` WHERE id_zementops_payment = ' . $idPayment);
        if ($payment) {
            ZementOpsFiles::download(ZementOpsFiles::RECEIPTS, (string) $payment['receipt_file'], (string) $payment['receipt_name']);
        }
    }

    private function redirectToView(int $idOrder, string $message): never
    {
        $this->context->cookie->__set('zementops_flash', $message);
        Tools::redirectAdmin($this->viewUrl($idOrder));
    }

    /** @param array<string, int|string> $params */
    private function viewUrl(int $idOrder, array $params = []): string
    {
        return $this->context->link->getAdminLink(ZementOps::ADMIN_TAB, true, [], ['id_order' => $idOrder, 'view' . $this->table => 1] + $params);
    }

    /** @return array<string, string> */
    private function customerData(Order $order): array
    {
        $customer = new Customer((int) $order->id_customer);
        $invoice = new Address((int) $order->id_address_invoice);
        $delivery = new Address((int) $order->id_address_delivery);
        $format = static fn (Address $address): string => Validate::isLoadedObject($address)
            ? AddressFormat::generateAddress($address, [], ', ')
            : '';

        return [
            'name' => trim($customer->firstname . ' ' . $customer->lastname),
            'company' => (string) ($invoice->company ?: $customer->company),
            'taxId' => (string) ($invoice->vat_number ?: $invoice->dni),
            'email' => (string) $customer->email,
            'phone' => (string) ($invoice->phone_mobile ?: $invoice->phone),
            'invoiceAddress' => $format($invoice),
            'deliveryAddress' => $format($delivery),
            'url' => $this->context->link->getAdminLink('AdminCustomers', true, ['route' => 'admin_customers_view', 'customerId' => (int) $customer->id]),
        ];
    }

    /** @return list<array<string, string>> */
    private function orderLines(Order $order, callable $money): array
    {
        return array_map(static fn (array $line): array => [
            'name' => (string) $line['product_name'],
            'reference' => (string) $line['product_reference'],
            'quantity' => (string) (int) $line['product_quantity'],
            'unit' => $money((float) $line['unit_price_tax_incl']),
            'total' => $money((float) $line['total_price_tax_incl']),
        ], $order->getProductsDetail());
    }

    private function employeeName(int $idEmployee): string
    {
        if ($idEmployee <= 0) {
            return '';
        }
        $employee = new Employee($idEmployee);

        return Validate::isLoadedObject($employee) ? ' · ' . $employee->firstname . ' ' . $employee->lastname : '';
    }
}
