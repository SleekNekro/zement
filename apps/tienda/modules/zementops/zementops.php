<?php

/**
 * Circuito operativo del pedido (especificación del 16/12/2026): estados independientes, cobros,
 * autorización, albarán de carga, fabricación e historial.
 *
 * - Cada pedido de la web abre una operación (actionValidateOrder) en «Pendiente de pago».
 * - Pago con tarjeta: si la pasarela lo confirma y cuadra al céntimo, el cobro se valida y el
 *   pedido se autoriza solo (decisión del 16/12/2026; interruptor ZEMENTOPS_AUTO_AUTHORIZE).
 * - Transferencia: Administración apunta los cobros, los valida y autoriza el pedido en
 *   Pedidos → Circuito de pedidos. Sin autorización no sigue nada.
 * - Fase 3b: al autorizar se crea el albarán de carga y se envía a Satine con su enlace
 *   (ZementOpsFactory). El albarán va adjunto a los correos «Preparación en curso» y «Enviado».
 * - Cancelaciones y reembolsos hechos en el pedido de PrestaShop se llevan a la operación; el
 *   resto de cambios de estado de PrestaShop se apuntan en su historial.
 * - En la página del pedido de PrestaShop, un recuadro con los estados y el enlace a su ficha.
 *
 * Instalación, pestaña, perfiles y alta de los pedidos anteriores: config/scripts/setup-ops.php
 * (pnpm tienda:ops).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/ZementOpsCounters.php';
require_once __DIR__ . '/classes/ZementOpsDelivery.php';
require_once __DIR__ . '/classes/ZementOpsDeliveryPdf.php';
require_once __DIR__ . '/classes/ZementOpsDeliveryRules.php';
require_once __DIR__ . '/classes/ZementOpsFactory.php';
require_once __DIR__ . '/classes/ZementOpsFiles.php';
require_once __DIR__ . '/classes/ZementOpsLog.php';
require_once __DIR__ . '/classes/ZementOpsOperations.php';
require_once __DIR__ . '/classes/ZementOpsPeriod.php';
require_once __DIR__ . '/classes/ZementOpsReminders.php';
require_once __DIR__ . '/classes/ZementOpsRoles.php';
require_once __DIR__ . '/classes/ZementOpsRules.php';
require_once __DIR__ . '/classes/ZementOpsStats.php';
require_once __DIR__ . '/classes/ZementOpsStatus.php';

class ZementOps extends Module
{
    public const HOOKS = [
        'actionValidateOrder',
        'actionOrderStatusPostUpdate',
        'displayAdminOrderSide',
        'actionEmailSendBefore',
        'actionZementOpsAuthorized',
        'actionZementOpsCancelled',
        'displayBackOfficeHeader',
    ];

    public const ADMIN_TAB = 'AdminZementOps';
    public const STATS_TAB = 'AdminZementOpsStats';

    /** Ganchos propios: autorización y cancelación de la operación. */
    public const HOOK_AUTHORIZED = 'actionZementOpsAuthorized';
    public const HOOK_CANCELLED = 'actionZementOpsCancelled';

    /** 1 = el pago con tarjeta que cuadra se valida y autoriza solo. */
    public const CONFIG_AUTO_AUTHORIZE = 'ZEMENTOPS_AUTO_AUTHORIZE';

    /** Correos de PrestaShop que llevan el albarán adjunto. */
    private const MAILS_WITH_DELIVERY = ['preparation', 'shipped'];

    public function __construct()
    {
        $this->name = 'zementops';
        $this->tab = 'administration';
        $this->version = '0.2.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Zement · Circuito de pedidos';
        $this->description = 'Estados independientes, cobros, autorización, albarán de carga, fabricación e historial de cada pedido.';
    }

    public function install(): bool
    {
        ZementOpsOperations::createTables();
        ZementOpsDelivery::createTables();
        ZementOpsLog::createTable();
        ZementOpsFiles::ensureDirs();
        $this->registerOwnHook();

        return parent::install() && $this->registerHook(self::HOOKS);
    }

    /** Desinstalar no borra operaciones, cobros ni historial. */
    public function uninstall(): bool
    {
        return parent::uninstall();
    }

    public function registerOwnHook(): void
    {
        $hooks = [
            self::HOOK_AUTHORIZED => ['Zement: pedido autorizado', 'Cobro validado y pedido autorizado (id_order, id_employee).'],
            self::HOOK_CANCELLED => ['Zement: pedido cancelado', 'Operación del circuito cancelada (id_order, id_employee).'],
        ];
        foreach ($hooks as $name => [$title, $description]) {
            if (!Hook::getIdByName($name)) {
                $hook = new Hook();
                $hook->name = $name;
                $hook->title = $title;
                $hook->description = $description;
                $hook->add();
            }
        }
    }

    /** Módulos → Configurar: correo de fabricación y autorización automática de la tarjeta. */
    public function getContent(): string
    {
        $output = '';
        if (Tools::isSubmit('submitZementOps')) {
            $email = trim((string) Tools::getValue(ZementOpsFactory::CONFIG_EMAIL));
            if ($email !== '' && !Validate::isEmail($email)) {
                $output .= $this->displayError('El correo de fabricación no es válido.');
            } else {
                Configuration::updateValue(ZementOpsFactory::CONFIG_EMAIL, $email);
                Configuration::updateValue(ZementOpsFactory::CONFIG_NAME, mb_substr(trim((string) Tools::getValue(ZementOpsFactory::CONFIG_NAME)), 0, 64));
                Configuration::updateValue(self::CONFIG_AUTO_AUTHORIZE, (int) (bool) Tools::getValue(self::CONFIG_AUTO_AUTHORIZE));
                Configuration::updateValue(ZementOpsReminders::CONFIG_ENABLED, (int) (bool) Tools::getValue(ZementOpsReminders::CONFIG_ENABLED));
                $days = [];
                foreach (ZementOpsReminders::EDITABLE as $step) {
                    $days[$step] = (int) Tools::getValue('ZEMENTOPS_REMIND_' . strtoupper($step));
                }
                ZementOpsReminders::saveLimits($days);
                $output .= $this->displayConfirmation('Guardado.');
            }
        }

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitZementOps';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->fields_value = [
            ZementOpsFactory::CONFIG_EMAIL => (string) Configuration::get(ZementOpsFactory::CONFIG_EMAIL),
            ZementOpsFactory::CONFIG_NAME => (string) Configuration::get(ZementOpsFactory::CONFIG_NAME),
            self::CONFIG_AUTO_AUTHORIZE => (int) Configuration::get(self::CONFIG_AUTO_AUTHORIZE),
            ZementOpsReminders::CONFIG_ENABLED => (int) Configuration::get(ZementOpsReminders::CONFIG_ENABLED),
        ];
        $limits = ZementOpsReminders::limits();
        $labels = [
            ZementOpsDeliveryRules::WAIT_RECEIVED => 'Sin confirmar que lo tienen',
            ZementOpsDeliveryRules::WAIT_LOAD => 'Carga sin preparar',
            ZementOpsDeliveryRules::WAIT_SHIP => 'Carga lista sin salir',
            ZementOpsDeliveryRules::WAIT_VALIDATE => 'Salida con diferencias sin validar',
        ];
        $dayInputs = [];
        foreach (ZementOpsReminders::EDITABLE as $step) {
            $name = 'ZEMENTOPS_REMIND_' . strtoupper($step);
            $helper->fields_value[$name] = $limits[$step];
            $dayInputs[] = ['type' => 'text', 'name' => $name, 'label' => $labels[$step], 'suffix' => 'días laborables', 'class' => 'fixed-width-sm'];
        }

        return $output . $helper->generateForm([[
            'form' => [
                'legend' => ['title' => 'Fabricación y autorización'],
                'input' => [
                    ['type' => 'text', 'name' => ZementOpsFactory::CONFIG_EMAIL, 'label' => 'Correo de fabricación', 'desc' => 'Recibe el pedido de fabricación y el albarán de cada pedido autorizado, con el enlace para confirmar la carga y la salida.'],
                    ['type' => 'text', 'name' => ZementOpsFactory::CONFIG_NAME, 'label' => 'Nombre en el saludo', 'desc' => 'Por ejemplo, el nombre de la fábrica.'],
                    ['type' => 'switch', 'name' => self::CONFIG_AUTO_AUTHORIZE, 'label' => 'Autorizar solo el pago con tarjeta', 'is_bool' => true, 'desc' => 'Si la pasarela confirma el pago y el importe coincide con el pedido, se valida el cobro y se autoriza sin esperar a Administración.', 'values' => [['id' => 'on', 'value' => 1, 'label' => 'Sí'], ['id' => 'off', 'value' => 0, 'label' => 'No']]],
                ],
                'submit' => ['title' => 'Guardar'],
            ],
        ], [
            'form' => [
                'legend' => ['title' => 'Recordatorio de pedidos en marcha'],
                'description' => 'Cada día laborable, desde las 8:00, llega al correo de la tienda la lista de pedidos que tiene Satine, con los que llevan parados más días de la cuenta para preguntar en el almacén. Lo lanza la primera visita al panel del día; para que llegue aunque nadie entre, programa en el hosting una visita diaria a: ' . ZementOpsReminders::cronUrl(),
                'input' => array_merge([
                    ['type' => 'switch', 'name' => ZementOpsReminders::CONFIG_ENABLED, 'label' => 'Enviar el recordatorio', 'is_bool' => true, 'values' => [['id' => 'remind_on', 'value' => 1, 'label' => 'Sí'], ['id' => 'remind_off', 'value' => 0, 'label' => 'No']]],
                ], $dayInputs),
                'submit' => ['title' => 'Guardar'],
            ],
        ]]);
    }

    /**
     * Primera visita al panel del día: lanza el recordatorio de pedidos en marcha si la tarea
     * programada del hosting no lo ha hecho ya. Nunca rompe la página.
     */
    public function hookDisplayBackOfficeHeader(array $params): string
    {
        $today = date('Y-m-d');
        if (Configuration::get('ZEMENTOPS_REMIND_CHECKED') !== $today) {
            try {
                ZementOpsReminders::runIfDue();
                if ((int) date('G') >= 8) {
                    Configuration::updateValue('ZEMENTOPS_REMIND_CHECKED', $today);
                }
            } catch (Throwable $e) {
                PrestaShopLogger::addLog('Recordatorio de pedidos en marcha: ' . $e->getMessage(), 2, null, 'ZementOps');
            }
        }

        return '';
    }

    /** Pedido nuevo de la web: abre su operación y, si ya llega cobrado, apunta el cobro. */
    public function hookActionValidateOrder(array $params): void
    {
        $order = $params['order'] ?? null;
        $state = $params['orderStatus'] ?? null;
        if (!$order instanceof Order || !Validate::isLoadedObject($order)) {
            return;
        }
        $method = (string) $order->payment;
        if (!ZementOpsOperations::open($order, 'Pedido recibido de la web (' . ($method !== '' ? $method : 'sin forma de pago') . ').')) {
            return;
        }
        if ($state instanceof OrderState && $state->paid) {
            $this->recordGatewayPayment($order, $state, 'Apuntado por el módulo de pago al crear el pedido.');
        }
    }

    /** Cambios de estado en el pedido de PrestaShop: cancelación y reembolso, y al historial. */
    public function hookActionOrderStatusPostUpdate(array $params): void
    {
        $idOrder = (int) ($params['id_order'] ?? 0);
        $state = $params['newOrderStatus'] ?? null;
        if ($idOrder <= 0 || !$state instanceof OrderState || ZementOpsOperations::get($idOrder) === null) {
            return;
        }
        $employee = $this->context->employee;
        $idEmployee = $employee !== null ? (int) $employee->id : 0;
        $name = is_array($state->name) ? (string) ($state->name[(int) Configuration::get('PS_LANG_DEFAULT')] ?? reset($state->name)) : (string) $state->name;

        ZementOpsLog::add($idOrder, 'native', 'Estado del pedido en PrestaShop: «' . $name . '».', $idEmployee);
        // Pasarela que confirma el pago después de crear el pedido (aviso de pago, sin empleado).
        $operation = ZementOpsOperations::get($idOrder);
        if ($state->paid && ($employee === null || !$employee->id) && $operation !== null
            && in_array($operation['order_status'], [ZementOpsStatus::ORDER_RECEIVED, ZementOpsStatus::ORDER_PAYMENT_PENDING], true)
            && $operation['payment_status'] === ZementOpsStatus::PAYMENT_PENDING) {
            $order = new Order($idOrder);
            if (Validate::isLoadedObject($order)) {
                $this->recordGatewayPayment($order, $state, 'Apuntado al confirmar la pasarela el pago.');
            }
        }
        if ((int) $state->id === (int) Configuration::get('PS_OS_CANCELED')) {
            ZementOpsOperations::cancel($idOrder, 'cancelado en el pedido de PrestaShop', $idEmployee, false);
        }
        if ((int) $state->id === (int) Configuration::get('PS_OS_REFUND')) {
            ZementOpsOperations::refund($idOrder, $idEmployee, 'Reembolsado en el pedido de PrestaShop.');
        }
    }

    /** Pedido autorizado: albarán de carga y envío a fabricación. Un fallo no deshace la autorización. */
    public function hookActionZementOpsAuthorized(array $params): void
    {
        $idOrder = (int) ($params['id_order'] ?? 0);
        try {
            if (ZementOpsDelivery::create($idOrder) !== null) {
                ZementOpsFactory::send($idOrder);
            }
        } catch (Throwable $exception) {
            ZementOpsLog::add($idOrder, 'system', 'Aviso a administración: no se pudo generar o enviar el albarán (' . $exception->getMessage() . '). Reinténtalo desde la ficha.', 0);
        }
    }

    /** Operación cancelada: si Satine ya tenía el pedido, se le avisa. */
    public function hookActionZementOpsCancelled(array $params): void
    {
        try {
            ZementOpsFactory::notifyCancelled((int) ($params['id_order'] ?? 0));
        } catch (Throwable $exception) {
            ZementOpsLog::add((int) ($params['id_order'] ?? 0), 'system', 'No se pudo avisar a Satine de la cancelación (' . $exception->getMessage() . '): llámales.', 0);
        }
    }

    /**
     * Correos «Preparación en curso» y «Enviado» de PrestaShop: llevan el albarán en el idioma del
     * pedido y, al salir, también el albarán firmado.
     */
    public function hookActionEmailSendBefore(array $params): void
    {
        $template = (string) ($params['template'] ?? '');
        $idOrder = (int) ($params['templateVars']['{id_order}'] ?? 0);
        if (!in_array($template, self::MAILS_WITH_DELIVERY, true) || $idOrder <= 0) {
            return;
        }
        $delivery = ZementOpsDelivery::forOrder($idOrder);
        if ($delivery === null) {
            return;
        }
        try {
            $attachments = $params['fileAttachment'] ?? null;
            $list = empty($attachments) ? [] : (isset($attachments['content']) ? [$attachments] : array_values($attachments));
            $iso = (string) Language::getIsoById((int) $params['idLang']) ?: 'es';
            $list[] = ['content' => ZementOpsDeliveryPdf::render($delivery, $iso), 'name' => ZementOpsDeliveryPdf::fileName($delivery), 'mime' => 'application/pdf'];
            $signed = ZementOpsFiles::dir(ZementOpsFiles::SIGNED) . '/' . basename((string) $delivery['signed_file']);
            if ($template === 'shipped' && $delivery['signed_file'] !== '' && is_file($signed)) {
                $extension = pathinfo($signed, PATHINFO_EXTENSION);
                $list[] = [
                    'content' => (string) file_get_contents($signed),
                    'name' => $delivery['number'] . '-firmado.' . $extension,
                    'mime' => (string) array_search($extension, ZementOpsFiles::TYPES, true),
                ];
            }
            $params['fileAttachment'] = $list;
        } catch (Throwable $exception) {
            ZementOpsLog::add($idOrder, 'system', 'El correo «' . $template . '» ha salido sin el albarán (' . $exception->getMessage() . ').', 0);
        }
    }

    /** Página del pedido de PrestaShop: estados de la operación y enlace a su ficha. */
    public function hookDisplayAdminOrderSide(array $params): string
    {
        $idOrder = (int) ($params['id_order'] ?? 0);
        $operation = ZementOpsOperations::get($idOrder);
        if ($operation === null || !ZementOpsRoles::can($this->context->employee, 'view')) {
            return '';
        }
        $this->context->smarty->assign('zementOps', [
            'statuses' => self::statusChips($operation),
            'isBlocked' => (bool) $operation['is_blocked'],
            'blockReason' => $operation['block_reason'],
            'url' => $this->context->link->getAdminLink(self::ADMIN_TAB, true, [], ['id_order' => $idOrder, 'viewzementops_operation' => 1]),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/admin/order-side.tpl');
    }

    /**
     * Etiquetas de los seis estados para las plantillas.
     *
     * @param array<string, string> $operation
     *
     * @return list<array{type: string, label: string, tone: string}>
     */
    public static function statusChips(array $operation): array
    {
        $chips = [];
        foreach (ZementOpsStatus::TYPES as $type => $title) {
            $status = (string) $operation[$type . '_status'];
            $chips[] = [
                'type' => $title,
                'label' => ZementOpsStatus::label($type, $status),
                'tone' => ZementOpsStatus::tone($type, $status),
            ];
        }

        return $chips;
    }

    /**
     * Cobro confirmado por la pasarela: se apunta con lo realmente pagado y, si cuadra con el
     * pedido y no lo ha puesto un empleado, se valida y autoriza solo.
     */
    private function recordGatewayPayment(Order $order, OrderState $state, string $note): void
    {
        $idOrder = (int) $order->id;
        $paid = $this->paidAmount($order);
        if ($paid > 0) {
            ZementOpsOperations::addPayment($idOrder, [
                'amount' => $paid,
                'method' => (string) $order->payment,
                'received_on' => date('Y-m-d'),
                'bank_reference' => $this->transactionId($order),
                'due_on' => null,
                'note' => $note,
            ], md5('order-paid-' . $idOrder), 0);
        }

        $operation = ZementOpsOperations::get($idOrder);
        $isAuto = $operation !== null && ZementOpsDeliveryRules::canAutoAuthorize(
            (bool) Configuration::get(self::CONFIG_AUTO_AUTHORIZE),
            (bool) $state->paid,
            $this->context->employee !== null && (int) $this->context->employee->id > 0,
            (float) $operation['expected_amount'],
            $paid
        );
        if ($isAuto) {
            $this->deferAuthorization($idOrder, (string) $order->payment);
        }
    }

    /**
     * Autoriza al final de la petición: la pasarela avisa en mitad de la creación del pedido (o del
     * cambio de estado), y si el albarán pusiera ya «Preparación en curso», PrestaShop apuntaría
     * después su «Pago aceptado» encima.
     */
    private function deferAuthorization(int $idOrder, string $method): void
    {
        register_shutdown_function(static function () use ($idOrder, $method): void {
            $fatal = error_get_last();
            if ($fatal !== null && in_array($fatal['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                return;
            }
            try {
                ZementOpsLog::add($idOrder, 'system', 'Pago con tarjeta confirmado por la pasarela (' . $method . ') y cuadra con el pedido: se valida y autoriza solo.', 0);
                ZementOpsOperations::validatePayment($idOrder, 0);
                ZementOpsOperations::authorize($idOrder, 0);
            } catch (Throwable $exception) {
                ZementOpsLog::add($idOrder, 'system', 'No se pudo autorizar solo: ' . $exception->getMessage() . ' Hazlo desde la ficha.', 0);
            }
        });
    }

    /** Lo que ha cobrado de verdad la pasarela (pagos del pedido), o el total pagado que apunta. */
    private function paidAmount(Order $order): float
    {
        $sum = 0.0;
        foreach ($order->getOrderPaymentCollection() as $payment) {
            $sum += (float) $payment->amount;
        }

        return round($sum > 0 ? $sum : (float) $order->total_paid_real, 2);
    }

    /** Referencia de la transacción que guarda el módulo de pago, si la hay. */
    private function transactionId(Order $order): string
    {
        foreach ($order->getOrderPaymentCollection() as $payment) {
            if ((string) $payment->transaction_id !== '') {
                return (string) $payment->transaction_id;
            }
        }

        return '';
    }
}
