<?php

/**
 * Pedidos → Circuito de pedidos.
 *
 * - Lista: contadores del panel general (pedidos nuevos, pendientes de pago, cobros por validar,
 *   por autorizar, autorizados y bloqueados) que filtran la lista, y los seis estados de cada
 *   pedido.
 * - Ficha («Ver»): pedido (cliente, artículos, portes aparte, total), estados, cobros
 *   (apuntar, anular, validar), autorizar, bloquear, cancelar, notas e historial.
 *
 * Cada acción comprueba el rol del empleado (ZementOpsRoles) y va por POST con el token del panel.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../zementops.php';

class AdminZementOpsController extends ModuleAdminController
{
    /** Contador => [título, condición SQL sobre la operación «a»]. */
    private const COUNTERS = [
        'new_orders' => ['Nuevos sin cobro', 'a.order_status IN (\'received\', \'payment_pending\') AND a.payment_status = \'pending\' AND a.is_blocked = 0'],
        'payment_pending' => ['Pendientes de pago', 'a.order_status IN (\'received\', \'payment_pending\') AND a.payment_status IN (\'pending\', \'partial\')'],
        'to_validate' => ['Cobros por validar', 'a.order_status IN (\'received\', \'payment_pending\') AND a.payment_status = \'received\''],
        'to_authorize' => ['Por autorizar', 'a.order_status IN (\'received\', \'payment_pending\') AND a.payment_status = \'validated\''],
        'authorized' => ['Autorizados', 'a.order_status = \'authorized\''],
        'blocked' => ['Bloqueados', 'a.is_blocked = 1 AND a.order_status <> \'cancelled\''],
    ];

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
        $counter = (string) Tools::getValue('zmCounter');
        if (isset(self::COUNTERS[$counter])) {
            $this->_where = ' AND ' . self::COUNTERS[$counter][1];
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
        $counts = ZementOpsOperations::counters();
        $active = (string) Tools::getValue('zmCounter');
        $counters = [];
        foreach (self::COUNTERS as $key => [$title]) {
            $counters[] = [
                'title' => $title,
                'count' => $counts[$key] ?? 0,
                'url' => $this->context->link->getAdminLink(ZementOps::ADMIN_TAB, true, [], $active === $key ? [] : ['zmCounter' => $key]),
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
            'can' => [
                'payment' => ZementOpsRoles::can($employee, 'payment'),
                'authorize' => ZementOpsRoles::can($employee, 'authorize'),
                'block' => ZementOpsRoles::can($employee, 'block'),
                'cancel' => ZementOpsRoles::can($employee, 'cancel'),
                'note' => ZementOpsRoles::can($employee, 'note'),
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
