<?php

/**
 * Circuito operativo del pedido, fases 3a, 3b y 3d (16/12/2026), idempotente:
 *
 * - Instala el módulo zementops (o crea lo que falte: tablas, carpetas, ganchos).
 * - Fabricación (fase 3b): correo y nombre de Satine desde config/company.php → factory (si
 *   están; si no, se quedan los del panel, Módulos → Zement · Circuito de pedidos → Configurar) y
 *   autorización automática del pago con tarjeta activada la primera vez.
 * - Pestañas Pedidos → Circuito de pedidos y Pedidos → Control y estadísticas (fase 3d).
 * - Perfiles de empleado de la especificación: Administración (cobros, autorización; más
 *   adelante facturas y contabilidad), Operaciones (fabricación y carga) y Dirección (consulta y
 *   estadísticas). El Comercial (setup-account.php) consulta. Los permisos de estos tres perfiles
 *   se rehacen cada vez desde PROFILES; el rol de cada perfil va en ZEMENTOPS_PROFILE_ROLES.
 * - Pedidos anteriores: entran en el circuito en «Pendiente de pago». Si PrestaShop ya los daba por
 *   pagados, se apunta el cobro, que queda «Recibido sin conciliar» hasta que administración lo
 *   valide. Los cancelados entran cancelados y los reembolsados, con el cobro reembolsado.
 * - Facturas: se hacen en Gespymes, así que PrestaShop no las emite (PS_INVOICE = 0). Sin esto,
 *   «Pago aceptado» crearía una factura propia con otra numeración.
 *
 * Uso: pnpm tienda:ops
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';

global $kernel;
$kernel = new AdminKernel('prod', false);
$kernel->boot();

/** Pestaña => nombres por idioma (las dos, bajo Pedidos). */
const TABS = [
    'AdminZementOps' => [
        'es' => 'Circuito de pedidos', 'en' => 'Order workflow', 'de' => 'Bestellablauf', 'fr' => 'Circuit des commandes',
        'it' => 'Flusso degli ordini', 'pl' => 'Obieg zamówień', 'no' => 'Ordreflyt', 'fi' => 'Tilausten kulku',
    ],
    'AdminZementOpsStats' => [
        'es' => 'Control y estadísticas', 'en' => 'Control and statistics', 'de' => 'Kontrolle und Statistik', 'fr' => 'Contrôle et statistiques',
        'it' => 'Controllo e statistiche', 'pl' => 'Kontrola i statystyki', 'no' => 'Kontroll og statistikk', 'fi' => 'Seuranta ja tilastot',
    ],
];

/** Perfil => [rol, nombres por idioma, pestaña => view|all]. */
const PROFILES = [
    'Administración' => [
        'role' => 'administration',
        'names' => ['es' => 'Administración', 'en' => 'Administration', 'de' => 'Verwaltung', 'fr' => 'Administration', 'it' => 'Amministrazione', 'pl' => 'Administracja', 'no' => 'Administrasjon', 'fi' => 'Hallinto'],
        'access' => [
            'AdminDashboard' => 'view', 'SELL' => 'view',
            'AdminParentOrders' => 'view', 'AdminOrders' => 'all', 'AdminSlip' => 'all', 'AdminCarts' => 'view',
            'AdminZementQuotes' => 'all', 'AdminZementOps' => 'all', 'AdminZementOpsStats' => 'view',
            'AdminParentCustomer' => 'view', 'AdminCustomers' => 'all', 'AdminAddresses' => 'all', 'AdminZementVideos' => 'all',
            'AdminParentCustomerThreads' => 'view', 'AdminCustomerThreads' => 'all', 'AdminOrderMessage' => 'all', 'AdminReturn' => 'all',
            'AdminCatalog' => 'view', 'AdminProducts' => 'view',
            'AdminParentCartRules' => 'view', 'AdminCartRules' => 'all',
            'AdminStats' => 'view',
        ],
    ],
    'Operaciones' => [
        'role' => 'operations',
        'names' => ['es' => 'Operaciones', 'en' => 'Operations', 'de' => 'Betrieb', 'fr' => 'Opérations', 'it' => 'Operazioni', 'pl' => 'Operacje', 'no' => 'Drift', 'fi' => 'Toiminnot'],
        'access' => [
            'AdminDashboard' => 'view', 'SELL' => 'view',
            'AdminParentOrders' => 'view', 'AdminOrders' => 'view', 'AdminZementOps' => 'all',
            'AdminCatalog' => 'view', 'AdminProducts' => 'view',
        ],
    ],
    'Dirección' => [
        'role' => 'management',
        'names' => ['es' => 'Dirección', 'en' => 'Management', 'de' => 'Geschäftsleitung', 'fr' => 'Direction', 'it' => 'Direzione', 'pl' => 'Zarząd', 'no' => 'Ledelse', 'fi' => 'Johto'],
        'access' => [
            'AdminDashboard' => 'view', 'SELL' => 'view',
            'AdminParentOrders' => 'view', 'AdminOrders' => 'view', 'AdminZementOps' => 'view', 'AdminZementOpsStats' => 'view', 'AdminZementQuotes' => 'view',
            'AdminParentCustomer' => 'view', 'AdminCustomers' => 'view',
            'AdminCatalog' => 'view', 'AdminProducts' => 'view',
            'AdminStats' => 'view',
        ],
    ],
];

/** @param array<string, string> $names */
function zementOpsNames(array $names): array
{
    $byLang = [];
    foreach (Language::getLanguages(false) as $language) {
        $byLang[(int) $language['id_lang']] = $names[$language['iso_code']] ?? $names['es'];
    }

    return $byLang;
}

function zementOpsProfileId(string $name): int
{
    return (int) Db::getInstance()->getValue(
        'SELECT id_profile FROM `' . _DB_PREFIX_ . 'profile_lang` WHERE name = \'' . pSQL($name) . '\''
    );
}

// Módulo.
$module = Module::getInstanceByName('zementops');
if (!$module) {
    throw new RuntimeException('No encuentro el módulo zementops (¿está montado en modules/? pnpm tienda:up).');
}
if (!Module::isInstalled('zementops')) {
    $module->install() || throw new RuntimeException('No se pudo instalar zementops.');
    echo "+ zementops instalado\n";
} else {
    ZementOpsOperations::createTables();
    ZementOpsDelivery::createTables();
    ZementOpsLog::createTable();
    ZementOpsFiles::ensureDirs();
    $module->registerOwnHook();
    $module->registerHook(ZementOps::HOOKS);
    if (!Module::isEnabled('zementops')) {
        $module->enable();
    }
    echo "= zementops al día (tablas, carpetas y ganchos)\n";
}

// Pestañas bajo Pedidos.
foreach (TABS as $className => $names) {
    $tabId = (int) Tab::getIdFromClassName($className);
    $tab = new Tab($tabId ?: null);
    $tab->class_name = $className;
    $tab->module = 'zementops';
    $tab->id_parent = (int) Tab::getIdFromClassName('AdminParentOrders');
    $tab->active = true;
    $tab->name = zementOpsNames($names);
    $tab->save();
    echo ($tabId ? '= ' : '+ ') . "pestaña Pedidos → {$names['es']}\n";
}

// Perfiles y sus permisos (desde cero cada vez).
$roles = [];
$access = new Access();
foreach (PROFILES as $name => $profileData) {
    $profileId = zementOpsProfileId($name);
    $isNew = $profileId === 0;
    $profile = new Profile($profileId ?: null);
    $profile->name = zementOpsNames($profileData['names']);
    $profile->save();
    $profileId = (int) $profile->id;
    $roles[$profileId] = $profileData['role'];

    Db::getInstance()->delete('access', 'id_profile = ' . $profileId);
    Db::getInstance()->delete('module_access', 'id_profile = ' . $profileId);
    foreach ($profileData['access'] as $className => $level) {
        $id = (int) Tab::getIdFromClassName($className);
        if ($id <= 0) {
            echo "  ! no existe la pestaña {$className}\n";
            continue;
        }
        $access->updateLgcAccess($profileId, $id, $level, true, false);
    }
    echo ($isNew ? '+ ' : '= ') . "perfil «{$name}» (id {$profileId}): " . count($profileData['access']) . " pestañas\n";
}
$commercial = zementOpsProfileId('Comercial');
if ($commercial > 0) {
    $roles[$commercial] = ZementOpsRoles::SALES;
    echo "= perfil «Comercial»: consulta (sus pestañas, en setup-account.php)\n";
}
Configuration::updateValue(ZementOpsRoles::CONFIG, json_encode($roles));

// Fabricación y autorización automática de la tarjeta (fase 3b).
$company = require __DIR__ . '/../company.php';
$factory = $company['factory'] ?? [];
if (($factory['email'] ?? null) !== null) {
    Configuration::updateValue(ZementOpsFactory::CONFIG_EMAIL, (string) $factory['email']);
}
if (($factory['name'] ?? null) !== null) {
    Configuration::updateValue(ZementOpsFactory::CONFIG_NAME, (string) $factory['name']);
}
echo Validate::isEmail((string) Configuration::get(ZementOpsFactory::CONFIG_EMAIL))
    ? '= correo de fabricación: ' . Configuration::get(ZementOpsFactory::CONFIG_EMAIL) . "\n"
    : "  ! falta el correo de fabricación (company.php → factory.email o el panel): los albaranes se generan pero no se envían\n";
if (Configuration::get(ZementOps::CONFIG_AUTO_AUTHORIZE) === false) {
    Configuration::updateValue(ZementOps::CONFIG_AUTO_AUTHORIZE, 1);
}
echo '= pago con tarjeta que cuadra: ' . (Configuration::get(ZementOps::CONFIG_AUTO_AUTHORIZE) ? 'se autoriza solo' : 'lo autoriza Administración') . "\n";

if (Configuration::get(ZementOpsReminders::CONFIG_ENABLED) === false) {
    Configuration::updateValue(ZementOpsReminders::CONFIG_ENABLED, 1);
}
echo '= recordatorio de pedidos en marcha: ' . (Configuration::get(ZementOpsReminders::CONFIG_ENABLED) ? 'cada día laborable desde las 8:00 (tarea programada: ' . ZementOpsReminders::cronUrl() . ')' : 'apagado') . "\n";

// Facturas: las emite Gespymes, no PrestaShop.
Configuration::updateValue('PS_INVOICE', 0);
echo "= facturas de PrestaShop desactivadas (se hacen en Gespymes)\n";

// Pedidos anteriores.
$paidState = 'SELECT 1 FROM `' . _DB_PREFIX_ . 'order_history` oh JOIN `' . _DB_PREFIX_ . 'order_state` os ON os.id_order_state = oh.id_order_state WHERE oh.id_order = o.id_order AND os.paid = 1';
$orders = Db::getInstance()->executeS(
    'SELECT o.id_order, o.current_state, EXISTS(' . $paidState . ') AS was_paid FROM `' . _DB_PREFIX_ . 'orders` o
    LEFT JOIN `' . _DB_PREFIX_ . ZementOpsOperations::TABLE . '` op ON op.id_order = o.id_order
    WHERE op.id_order IS NULL ORDER BY o.id_order'
) ?: [];
foreach ($orders as $row) {
    $order = new Order((int) $row['id_order']);
    ZementOpsOperations::open($order, 'Alta al instalar el circuito (pedido anterior).');
    $state = (int) $row['current_state'];
    if ((int) $row['was_paid'] === 1) {
        ZementOpsOperations::addPayment((int) $order->id, [
            'amount' => (float) $order->total_paid_tax_incl,
            'method' => (string) $order->payment,
            'received_on' => substr((string) $order->date_add, 0, 10),
            'bank_reference' => '',
            'due_on' => null,
            'note' => 'Alta al instalar: PrestaShop ya lo daba por pagado. Compruébalo antes de validar.',
        ], md5('install-paid-' . $order->id), 0);
    }
    if ($state === (int) Configuration::get('PS_OS_REFUND')) {
        ZementOpsOperations::refund((int) $order->id, 0, 'Alta al instalar: reembolsado en PrestaShop.');
    }
    if ($state === (int) Configuration::get('PS_OS_CANCELED')) {
        ZementOpsOperations::cancel((int) $order->id, 'ya estaba cancelado en PrestaShop', 0, false);
    }
}
echo '+ pedidos anteriores dados de alta: ' . count($orders) . "\n";

Tools::clearAllCache();
echo "Hecho. Asigna los perfiles a los empleados en Parámetros avanzados → Equipo.\n";
