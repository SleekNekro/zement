<?php

/**
 * Paso al área de cliente (decisión del 16/12/2026): quita el área de profesionales de una tienda
 * que ya la tenía. Sin descuentos por tipo de cliente: todos pagan el precio público.
 *
 * 1. Los clientes de los grupos profesionales (ZEMENT_PRO_GROUPS: Aplicador, Distribuidor) pasan
 *    al grupo Cliente (PS_CUSTOMER_GROUP), como grupo principal y como único grupo.
 * 2. Borra esos grupos. PrestaShop borra con ellos sus precios específicos (la tarifa de cada
 *    producto) y desactiva las reglas de carrito que solo eran suyas (el −40 % del Distribuidor
 *    desde 1.000 €, ZEMENT_ORDER_DISCOUNTS); por si acaso, esas reglas se desactivan aquí también.
 * 3. Desinstala el módulo zementpro si sus archivos siguen en la tienda; si no, quita a mano su
 *    registro (módulo, ganchos y pestaña Clientes → Solicitudes profesionales).
 * 4. Borra la configuración que ya no se usa y desactiva el modo B2B (razón social y CIF en el
 *    registro): los datos fiscales se piden en la dirección de facturación.
 * 5. Desengancha zementcommerce del carrito (el aviso «te faltan X € para tu −40 %»).
 *
 * Las solicitudes profesionales (tablas zementpro_request y zementpro_vat_check) y sus documentos
 * (var/modules/zementpro) se conservan, salvo con --purge, que los borra sin vuelta atrás.
 *
 * Es idempotente: se puede repetir. Hay que ejecutarlo antes de quitar la carpeta del módulo
 * zementpro del servidor (en local, antes de recrear el contenedor sin su montaje).
 *
 * Uso: pnpm tienda:remove-pro            (conserva las solicitudes)
 *      pnpm tienda:remove-pro --purge    (borra también las solicitudes y los documentos)
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';

// Desinstalar módulos y borrar grupos usa servicios de Symfony: en CLI hay que arrancar el núcleo.
global $kernel;
$kernel = new AdminKernel('prod', false);
$kernel->boot();

$purge = in_array('--purge', $argv, true);
$db = Db::getInstance();
$customerGroup = (int) Configuration::get('PS_CUSTOMER_GROUP');

// Grupos profesionales: los guardados por setup-pro.php y, por si faltara, los de su nombre.
$proGroups = array_map('intval', array_values(json_decode((string) Configuration::get('ZEMENT_PRO_GROUPS'), true) ?: []));
$idEs = (int) Language::getIdByIso('es');
foreach (['Aplicador', 'Distribuidor'] as $name) {
    $id = (int) $db->getValue('SELECT id_group FROM `' . _DB_PREFIX_ . "group_lang` WHERE id_lang = {$idEs} AND name = '" . pSQL($name) . "'");
    if ($id) {
        $proGroups[] = $id;
    }
}
$reserved = [$customerGroup, (int) Configuration::get('PS_GUEST_GROUP'), (int) Configuration::get('PS_UNIDENTIFIED_GROUP')];
$proGroups = array_values(array_diff(array_unique(array_filter($proGroups)), $reserved));

// 1. Clientes de esos grupos → Cliente.
if ($proGroups !== []) {
    $in = implode(',', $proGroups);
    $customers = array_map('intval', array_column($db->executeS(
        'SELECT DISTINCT id_customer FROM `' . _DB_PREFIX_ . "customer` WHERE id_default_group IN ({$in})
        UNION SELECT DISTINCT id_customer FROM `" . _DB_PREFIX_ . "customer_group` WHERE id_group IN ({$in})"
    ) ?: [], 'id_customer'));
    foreach ($customers as $idCustomer) {
        $customer = new Customer($idCustomer);
        if (!Validate::isLoadedObject($customer)) {
            continue;
        }
        if (in_array((int) $customer->id_default_group, $proGroups, true)) {
            $customer->id_default_group = $customerGroup;
            $customer->update();
        }
        $groups = array_diff(array_map('intval', $customer->getGroups()), $proGroups);
        $customer->updateGroup(array_values(array_unique([...$groups, $customerGroup])));
    }
    echo '· ' . count($customers) . " clientes pasan al grupo Cliente\n";
}

// 2. Reglas de carrito del pedido mínimo profesional y grupos.
foreach (json_decode((string) Configuration::get('ZEMENT_ORDER_DISCOUNTS'), true) ?: [] as $rule) {
    $cartRule = new CartRule((int) ($rule['id'] ?? 0));
    if (Validate::isLoadedObject($cartRule) && $cartRule->active) {
        $cartRule->active = false;
        $cartRule->update();
        echo "· regla de carrito {$cartRule->id} desactivada\n";
    }
}

foreach ($proGroups as $idGroup) {
    $group = new Group($idGroup);
    if (Validate::isLoadedObject($group)) {
        $name = $group->name[$idEs] ?? $idGroup;
        $group->delete();
        echo "- grupo {$name} (id {$idGroup}) y sus precios específicos\n";
    }
}

// 3. Módulo zementpro.
$module = Module::getInstanceByName('zementpro');
if ($module instanceof Module && Module::isInstalled('zementpro')) {
    $module->uninstall() || throw new RuntimeException('No se pudo desinstalar zementpro.');
    echo "- módulo zementpro desinstalado\n";
} else {
    $idModule = (int) $db->getValue('SELECT id_module FROM `' . _DB_PREFIX_ . "module` WHERE name = 'zementpro'");
    if ($idModule) {
        foreach (['hook_module', 'hook_module_exceptions', 'module_shop', 'module_group', 'module_country', 'module_currency', 'module_carrier'] as $table) {
            $db->delete($table, "id_module = {$idModule}");
        }
        $db->delete('module', "id_module = {$idModule}");
        echo "- registro del módulo zementpro (sin archivos)\n";
    }
    $idTab = (int) Tab::getIdFromClassName('AdminZementProRequests');
    if ($idTab) {
        (new Tab($idTab))->delete();
        echo "- pestaña Clientes → Solicitudes profesionales\n";
    }
}

if ($purge) {
    $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'zementpro_request`, `' . _DB_PREFIX_ . 'zementpro_vat_check`');
    $documents = _PS_ROOT_DIR_ . '/var/modules/zementpro';
    if (is_dir($documents)) {
        Tools::deleteDirectory($documents);
    }
    echo "- solicitudes profesionales y documentos borrados\n";
} else {
    echo "= solicitudes profesionales conservadas (--purge para borrarlas)\n";
}

// 4. Configuración que ya no se usa y modo B2B.
foreach (['ZEMENT_PRO_GROUPS', 'ZEMENT_ORDER_DISCOUNTS', 'ZEMENT_PROFESSIONALS_URL', 'ZEMENTPRO_VIES_TEST'] as $key) {
    Configuration::deleteByName($key);
}
Configuration::updateValue('PS_B2B_ENABLE', 0);
echo "· modo B2B desactivado\n";

// 5. zementcommerce, fuera del carrito.
$commerce = Module::getInstanceByName('zementcommerce');
if ($commerce instanceof Module && $commerce->isRegisteredInHook('displayShoppingCart')) {
    $commerce->unregisterHook('displayShoppingCart');
    echo "- zementcommerce desenganchado de displayShoppingCart\n";
}

Tools::clearAllCache();
echo "Hecho. Después: pnpm tienda:footer (quita «Profesionales» del pie).\n";
