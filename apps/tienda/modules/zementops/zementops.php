<?php

/**
 * Circuito operativo del pedido (especificación del 16/12/2026), fase 3a: estados
 * independientes, cobros, autorización e historial.
 *
 * - Cada pedido de la web abre una operación (actionValidateOrder) en «Pendiente de pago».
 *   Un pago con tarjeta que llega ya cobrado apunta su cobro solo, pero también hay que validarlo.
 * - Administración apunta los cobros (transferencias), los valida y autoriza el pedido en
 *   Pedidos → Circuito de pedidos. Sin autorización no sigue nada.
 * - Cancelaciones y reembolsos hechos en el pedido de PrestaShop se llevan a la operación; el
 *   resto de cambios de estado de PrestaShop se apuntan en su historial.
 * - En la página del pedido de PrestaShop, un recuadro con los estados y el enlace a su ficha.
 *
 * Fase 3b: albarán de carga y envío a fabricación (gancho actionZementOpsAuthorized).
 * Instalación, pestaña, perfiles y alta de los pedidos anteriores: config/scripts/setup-ops.php
 * (pnpm tienda:ops).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/ZementOpsCounters.php';
require_once __DIR__ . '/classes/ZementOpsFiles.php';
require_once __DIR__ . '/classes/ZementOpsLog.php';
require_once __DIR__ . '/classes/ZementOpsOperations.php';
require_once __DIR__ . '/classes/ZementOpsPeriod.php';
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
    ];

    public const ADMIN_TAB = 'AdminZementOps';
    public const STATS_TAB = 'AdminZementOpsStats';

    /** Gancho propio que lanza la autorización. */
    public const HOOK_AUTHORIZED = 'actionZementOpsAuthorized';

    public function __construct()
    {
        $this->name = 'zementops';
        $this->tab = 'administration';
        $this->version = '0.1.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Zement · Circuito de pedidos';
        $this->description = 'Estados independientes, cobros, autorización e historial de cada pedido.';
    }

    public function install(): bool
    {
        ZementOpsOperations::createTables();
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
        if (!Hook::getIdByName(self::HOOK_AUTHORIZED)) {
            $hook = new Hook();
            $hook->name = self::HOOK_AUTHORIZED;
            $hook->title = 'Zement: pedido autorizado';
            $hook->description = 'Cobro validado y pedido autorizado por administración (id_order, id_employee).';
            $hook->add();
        }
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
            ZementOpsOperations::addPayment((int) $order->id, [
                'amount' => (float) $order->total_paid_tax_incl,
                'method' => $method,
                'received_on' => date('Y-m-d'),
                'bank_reference' => $this->transactionId($order),
                'due_on' => null,
                'note' => 'Apuntado por el módulo de pago al crear el pedido.',
            ], md5('order-paid-' . $order->id), 0);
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
        if ((int) $state->id === (int) Configuration::get('PS_OS_CANCELED')) {
            ZementOpsOperations::cancel($idOrder, 'cancelado en el pedido de PrestaShop', $idEmployee, false);
        }
        if ((int) $state->id === (int) Configuration::get('PS_OS_REFUND')) {
            ZementOpsOperations::refund($idOrder, $idEmployee, 'Reembolsado en el pedido de PrestaShop.');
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
