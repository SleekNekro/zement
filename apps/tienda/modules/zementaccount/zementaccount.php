<?php

/**
 * Área de cliente de Zement (16/12/2026): lo que tiene un cliente con cuenta además de sus
 * pedidos y direcciones (nativos de PrestaShop; las facturas se hacen en Gespymes):
 *
 * - Vídeos de aplicación (/mi-cuenta/videos): solo con acceso (ZementAccountAccess), que llega
 *   con la primera compra pagada o se concede desde la ficha del cliente en el panel. Los vídeos
 *   se suben en Clientes → Vídeos de aplicación y se sirven desde var/ (ZementAccountStorage).
 * - Mis cálculos y presupuestos (/mi-cuenta/calculos): lo que guarda en «Calcula tu proyecto»
 *   (ZementAccountCalc) y los presupuestos que ha creado con la sesión iniciada.
 *
 * Instalación, pestaña del panel y perfil «Comercial»: config/scripts/setup-account.php
 * (pnpm tienda:account).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/ZementAccountStrings.php';
require_once __DIR__ . '/classes/ZementAccountAccess.php';
require_once __DIR__ . '/classes/ZementAccountCalc.php';
require_once __DIR__ . '/classes/ZementAccountStorage.php';
require_once __DIR__ . '/classes/ZementAccountVideo.php';

class ZementAccount extends Module
{
    public const HOOKS = [
        'moduleRoutes',
        'displayCustomerAccount',
        'displayAdminCustomers',
        'actionOrderStatusPostUpdate',
        'actionFrontControllerSetMedia',
    ];

    public const ADMIN_TAB = 'AdminZementVideos';

    public function __construct()
    {
        $this->name = 'zementaccount';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Zement · Área de cliente';
        $this->description = 'Vídeos de aplicación para clientes con compra y cálculos guardados en la cuenta.';
    }

    public function install(): bool
    {
        ZementAccountVideo::createTables();
        ZementAccountAccess::createTable();
        ZementAccountCalc::createTable();
        ZementAccountStorage::ensureDirs();

        return parent::install() && $this->registerHook(self::HOOKS);
    }

    /** Desinstalar no borra vídeos, accesos ni cálculos: se conservan para reinstalar. */
    public function uninstall(): bool
    {
        return parent::uninstall();
    }

    /** @return array<string, array<string, mixed>> */
    public function hookModuleRoutes(): array
    {
        return [
            'module-zementaccount-videos' => [
                'controller' => 'videos',
                'rule' => 'mi-cuenta/videos',
                'keywords' => [],
                'params' => ['fc' => 'module', 'module' => $this->name],
            ],
            'module-zementaccount-calcs' => [
                'controller' => 'calcs',
                'rule' => 'mi-cuenta/calculos',
                'keywords' => [],
                'params' => ['fc' => 'module', 'module' => $this->name],
            ],
        ];
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        $controller = $this->context->controller;
        if (!$controller instanceof FrontController) {
            return;
        }
        $page = $controller->getPageName();
        if (str_starts_with($page, 'module-' . $this->name . '-') || in_array($page, ['my-account', 'module-zementcommerce-planner'], true)) {
            $controller->registerStylesheet(
                'zementaccount',
                'modules/' . $this->name . '/views/css/account.css',
                ['media' => 'all', 'priority' => 270]
            );
        }
    }

    /** Enlaces del menú de «Mi cuenta» (portada de la cuenta y barra lateral). */
    public function hookDisplayCustomerAccount(): string
    {
        $strings = ZementAccountStrings::forLanguage($this->context->language->iso_code);
        $current = (string) Tools::getValue('controller');
        $isOwn = Tools::getValue('module') === $this->name;
        $this->context->smarty->assign('zementAccountLinks', [
            [
                'id' => 'zm_videos_link',
                'url' => $this->context->link->getModuleLink($this->name, 'videos'),
                'label' => $strings['videosLink'],
                'icon' => '&#xE04A;',
                'isActive' => $isOwn && $current === 'videos',
            ],
            [
                'id' => 'zm_calcs_link',
                'url' => $this->context->link->getModuleLink($this->name, 'calcs'),
                'label' => $strings['calcsLink'],
                'icon' => '&#xEA5F;',
                'isActive' => $isOwn && $current === 'calcs',
            ],
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/account-links.tpl');
    }

    /** Un pedido pasa a un estado pagado: el cliente tiene acceso a los vídeos. */
    public function hookActionOrderStatusPostUpdate(array $params): void
    {
        $state = $params['newOrderStatus'] ?? null;
        if (!$state instanceof OrderState || !$state->paid) {
            return;
        }
        $order = new Order((int) ($params['id_order'] ?? 0));
        if (Validate::isLoadedObject($order)) {
            ZementAccountAccess::grantFromOrder((int) $order->id_customer, (int) $order->id);
        }
    }

    /** Ficha del cliente en el panel: estado del acceso a los vídeos y botones para cambiarlo. */
    public function hookDisplayAdminCustomers(array $params): string
    {
        $idCustomer = (int) ($params['id_customer'] ?? 0);
        if ($idCustomer <= 0) {
            return '';
        }
        $decision = ZementAccountAccess::decision($idCustomer);
        $status = ZementAccountAccess::status($idCustomer);
        $paidOrder = ZementAccountAccess::firstPaidOrder($idCustomer);

        $reason = match (true) {
            $decision !== null && $decision['source'] === ZementAccountAccess::SOURCE_MANUAL => ((int) $decision['granted'] === 1 ? 'Concedido' : 'Retirado')
                . ' a mano el ' . Tools::displayDate($decision['date_upd'], true)
                . $this->employeeName((int) $decision['id_employee']),
            $decision !== null => 'Por el pedido ' . (int) $decision['id_order'] . ', pagado el ' . Tools::displayDate($decision['date_upd'], true),
            $paidOrder > 0 => 'Por el pedido ' . $paidOrder . ' (pagado)',
            $status === ZementAccountAccess::PENDING => 'Tiene pedidos, pero ninguno pagado todavía',
            default => 'Sin compras',
        };

        $link = $this->context->link->getAdminLink(self::ADMIN_TAB, true, [], ['id_customer' => $idCustomer]);
        $this->context->smarty->assign('zementAccess', [
            'isGranted' => $status === ZementAccountAccess::GRANTED,
            'reason' => $reason,
            'isManual' => $decision !== null && $decision['source'] === ZementAccountAccess::SOURCE_MANUAL,
            'canEdit' => $this->context->employee !== null && Access::isGranted(
                'ROLE_MOD_TAB_' . strtoupper(self::ADMIN_TAB) . '_UPDATE',
                (int) $this->context->employee->id_profile
            ),
            'grantUrl' => $link . '&zmAccess=grant',
            'revokeUrl' => $link . '&zmAccess=revoke',
            'resetUrl' => $link . '&zmAccess=reset',
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/admin/customer-access.tpl');
    }

    /** Datos que usa «Calcula tu proyecto» para ofrecer «Guardar en tu cuenta». */
    public function plannerConfig(): array
    {
        $customer = $this->context->customer;
        $isLogged = $customer->isLogged() && !$customer->isGuest();

        return [
            'strings' => array_filter(
                ZementAccountStrings::forLanguage($this->context->language->iso_code),
                static fn (string $key): bool => str_starts_with($key, 'save'),
                ARRAY_FILTER_USE_KEY
            ),
            'isLogged' => $isLogged,
            'saveUrl' => $isLogged ? $this->context->link->getModuleLink($this->name, 'calcs', ['ajax' => 1]) : null,
            'token' => $isLogged ? Tools::getToken(false) : null,
            'mineUrl' => $this->context->link->getModuleLink($this->name, 'calcs'),
            'loginUrl' => $this->context->link->getPageLink(
                'authentication',
                null,
                null,
                ['back' => $this->context->link->getModuleLink('zementcommerce', 'planner')]
            ),
            'maxName' => ZementAccountCalc::MAX_NAME,
        ];
    }

    private function employeeName(int $idEmployee): string
    {
        if ($idEmployee <= 0) {
            return '';
        }
        $employee = new Employee($idEmployee);

        return Validate::isLoadedObject($employee) ? ' por ' . $employee->firstname . ' ' . $employee->lastname : '';
    }
}
