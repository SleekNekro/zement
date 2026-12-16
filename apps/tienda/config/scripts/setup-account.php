<?php

/**
 * Área de cliente (16/12/2026), idempotente:
 *
 * - Instala el módulo zementaccount (vídeos de aplicación y cálculos guardados) o, si ya está,
 *   crea lo que falte (tablas, carpetas, ganchos).
 * - Pestaña Clientes → Vídeos de aplicación.
 * - Perfil de empleado «Comercial»: clientes, pedidos, presupuestos, servicio al cliente, cupones
 *   (reglas del carrito) y vídeos; el catálogo solo para consultar. Sin precios (productos ni
 *   reglas de precio), configuración ni módulos. Los permisos del perfil se rehacen cada vez a
 *   partir de COMMERCIAL_ACCESS (lo que se cambie a mano en el panel se pierde al repetirlo).
 *
 * Uso: pnpm tienda:account
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';

// Instalar módulos usa el traductor de Symfony: en CLI hay que arrancar el núcleo.
global $kernel;
$kernel = new AdminKernel('prod', false);
$kernel->boot();

/** Pestaña del panel => permiso: view (consultar) o all (consultar, crear, editar y borrar). */
const COMMERCIAL_ACCESS = [
    'AdminDashboard' => 'view',
    'SELL' => 'view',
    'AdminParentOrders' => 'view',
    'AdminOrders' => 'all',
    'AdminSlip' => 'all',
    'AdminCarts' => 'all',
    'AdminZementQuotes' => 'all',
    'AdminZementOps' => 'view',
    'AdminParentCustomer' => 'view',
    'AdminCustomers' => 'all',
    'AdminAddresses' => 'all',
    'AdminZementVideos' => 'all',
    'AdminParentCustomerThreads' => 'view',
    'AdminCustomerThreads' => 'all',
    'AdminOrderMessage' => 'all',
    'AdminReturn' => 'all',
    'AdminCatalog' => 'view',
    'AdminProducts' => 'view',
    'AdminParentCartRules' => 'view',
    'AdminCartRules' => 'all',
];

const COMMERCIAL_NAMES = [
    'es' => 'Comercial',
    'en' => 'Sales',
    'de' => 'Vertrieb',
    'fr' => 'Commercial',
    'it' => 'Commerciale',
    'pl' => 'Handlowiec',
    'no' => 'Selger',
    'fi' => 'Myyjä',
];

const VIDEO_TAB_NAMES = [
    'es' => 'Vídeos de aplicación',
    'en' => 'Application videos',
    'de' => 'Verarbeitungsvideos',
    'fr' => 'Vidéos d’application',
    'it' => 'Video di applicazione',
    'pl' => 'Filmy instruktażowe',
    'no' => 'Påføringsvideoer',
    'fi' => 'Asennusvideot',
];

/** @param array<string, string> $names iso => texto */
function zementNames(array $names): array
{
    $byLang = [];
    foreach (Language::getLanguages(false) as $language) {
        $byLang[(int) $language['id_lang']] = $names[$language['iso_code']] ?? $names['es'];
    }

    return $byLang;
}

// Módulo.
$module = Module::getInstanceByName('zementaccount');
if (!$module) {
    throw new RuntimeException('No encuentro el módulo zementaccount (¿está montado en modules/? pnpm tienda:up).');
}
if (!Module::isInstalled('zementaccount')) {
    $module->install() || throw new RuntimeException('No se pudo instalar zementaccount.');
    echo "+ zementaccount instalado\n";
} else {
    ZementAccountVideo::createTables();
    ZementAccountAccess::createTable();
    ZementAccountCalc::createTable();
    ZementAccountStorage::ensureDirs();
    $module->registerHook(ZementAccount::HOOKS);
    if (!Module::isEnabled('zementaccount')) {
        $module->enable();
    }
    echo "= zementaccount al día (tablas, carpetas y ganchos)\n";
}
echo '· vídeos en ' . ZementAccountStorage::videoDir() . "\n";
echo '· carpeta de subida por SFTP: ' . ZementAccountStorage::inboxDir() . "\n";

// Pestaña Clientes → Vídeos de aplicación.
$tabId = (int) Tab::getIdFromClassName(ZementAccount::ADMIN_TAB);
$tab = new Tab($tabId ?: null);
$tab->class_name = ZementAccount::ADMIN_TAB;
$tab->module = 'zementaccount';
$tab->id_parent = (int) Tab::getIdFromClassName('AdminParentCustomer');
$tab->active = true;
$tab->name = zementNames(VIDEO_TAB_NAMES);
$tab->save();
echo ($tabId ? '= ' : '+ ') . "pestaña Clientes → Vídeos de aplicación\n";

// Perfil «Comercial».
$profileId = (int) Db::getInstance()->getValue(
    'SELECT id_profile FROM `' . _DB_PREFIX_ . 'profile_lang` WHERE name = \'' . pSQL(COMMERCIAL_NAMES['es']) . '\''
);
$isNewProfile = $profileId === 0;
$profile = new Profile($profileId ?: null);
$profile->name = zementNames(COMMERCIAL_NAMES);
$profile->save();
$profileId = (int) $profile->id;
echo ($isNewProfile ? '+ ' : '= ') . "perfil «Comercial» (id {$profileId})\n";

// Permisos desde cero: primero se quitan todos los del perfil y después se dan los de la lista.
Db::getInstance()->delete('access', 'id_profile = ' . $profileId);
Db::getInstance()->delete('module_access', 'id_profile = ' . $profileId);
$access = new Access();
foreach (COMMERCIAL_ACCESS as $className => $level) {
    $id = (int) Tab::getIdFromClassName($className);
    if ($id <= 0) {
        echo "  ! no existe la pestaña {$className}\n";
        continue;
    }
    $access->updateLgcAccess($profileId, $id, $level, true, false);
    echo "  · {$className}: " . ($level === 'all' ? 'todo' : 'consultar') . "\n";
}

Tools::clearAllCache();
echo "Hecho. Los empleados se crean en Parámetros avanzados → Equipo, con el perfil «Comercial».\n";
