<?php

/**
 * Herramientas de venta (módulo zementcommerce, fase 1 del plan comercial):
 *
 * - Instala el módulo y lo engancha (miniaturas, ficha, portada, barra superior, rutas).
 * - Enlace «Profesionales» de la barra superior: sección de profesionales de la web en cada
 *   idioma (config/web-routes.php), guardado en ZEMENT_PROFESSIONALS_URL; «Volver a la web»: portada
 *   de la web en cada idioma, guardada en ZEMENT_WEB_HOME_URL.
 * - Productos relacionados nativos (accesorios) que citan las fichas: malla entre capas,
 *   disolvente, imprimación, resina… (apps/tienda/catalog/commerce.json → related).
 * - Fase 2: datos de empresa para la barra de confianza (config/company.php → ZEMENT_COMPANY)
 *   y grupos profesionales Aplicador y Distribuidor con precio sin IVA (ver ZEMENT_PRO_GROUPS).
 * - Presupuestos de la calculadora: tabla zm_zement_quote y pestaña Pedidos → Presupuestos.
 * - Fichas técnicas por correo: tabla zm_zement_sheet_mail (límite de envíos por visitante).
 * - WhatsApp del asistente: tabla zm_zement_wa_message (conversaciones de 24 horas).
 *
 * Antes: python3 apps/tienda/catalog/scripts/build_commerce.py (lo hace pnpm tienda:commerce).
 * Uso: pnpm tienda:commerce   (ZEMENT_WEB_URL=https://… para otra dirección de la web)
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';

// Instalar módulos usa el traductor de Symfony: en CLI hay que arrancar el núcleo.
global $kernel;
$kernel = new AdminKernel('prod', false);
$kernel->boot();

$webUrl = rtrim(getenv('ZEMENT_WEB_URL') ?: 'http://localhost:4321', '/');
$webRoutes = require __DIR__ . '/../web-routes.php';

$module = Module::getInstanceByName('zementcommerce');
if (!$module instanceof Module) {
    throw new RuntimeException('No encuentro el módulo zementcommerce (¿está montado en modules/? pnpm tienda:up).');
}

if (!Module::isInstalled('zementcommerce')) {
    $module->install() || throw new RuntimeException('No se pudo instalar zementcommerce.');
    echo "+ zementcommerce instalado\n";
}

foreach (ZementCommerce::HOOKS as $hook) {
    if (!$module->isRegisteredInHook($hook)) {
        $module->registerHook($hook);
        echo "+ enganchado a {$hook}\n";
    }
}

// «Profesionales» en la barra superior, a la derecha de «Contacte con nosotros».
$nav = (int) Hook::getIdByName('displayNav1');
$module->updatePosition($nav, true, 99);

$professionals = [];
foreach (Language::getLanguages(false) as $language) {
    $routes = $webRoutes[$language['iso_code']] ?? $webRoutes['en'];
    $professionals[(int) $language['id_lang']] = $webUrl . $routes['professionals'];
}
Configuration::updateValue('ZEMENT_PROFESSIONALS_URL', $professionals);
echo "· «Profesionales» → {$webUrl}{$webRoutes['es']['professionals']} (y el resto de idiomas)\n";

// «Volver a la web» en la barra superior: portada de la web en el idioma de la tienda.
$webHome = [];
foreach (Language::getLanguages(false) as $language) {
    $routes = $webRoutes[$language['iso_code']] ?? $webRoutes['en'];
    $webHome[(int) $language['id_lang']] = $webUrl . $routes['home'];
}
Configuration::updateValue('ZEMENT_WEB_HOME_URL', $webHome);
echo "· «Volver a la web» → {$webUrl}{$webRoutes['es']['home']} (y el resto de idiomas)\n";

// Productos relacionados (accesorios nativos), por clave del catálogo (= URL amigable en español).
$data = json_decode((string) file_get_contents(_PS_MODULE_DIR_ . 'zementcommerce/data/commerce.json'), true, 512, JSON_THROW_ON_ERROR);
$ids = array_column(
    Db::getInstance()->executeS(
        'SELECT id_product, link_rewrite FROM `' . _DB_PREFIX_ . 'product_lang` WHERE id_lang = ' . (int) Language::getIdByIso('es')
    ),
    'id_product',
    'link_rewrite'
);

$count = 0;
foreach ($data['related'] as $key => $relatedKeys) {
    if (!isset($ids[$key])) {
        continue;
    }
    $product = new Product((int) $ids[$key]);
    $product->deleteAccessories();
    $accessories = array_values(array_filter(array_map(static fn (string $related) => $ids[$related] ?? null, $relatedKeys)));
    $product->changeAccessories(array_map('intval', $accessories));
    ++$count;
}
echo "· productos relacionados en {$count} fichas\n";

// Datos de empresa para la barra de confianza (lo pendiente va a null y no se muestra).
$company = require __DIR__ . '/../company.php';

// Aviso de cookies: política de cookies de la web en cada idioma y Google Analytics 4.
$cookies = [];
foreach (Language::getLanguages(false) as $language) {
    $cookies[(int) $language['id_lang']] = $webUrl . ($webRoutes[$language['iso_code']] ?? $webRoutes['en'])['cookies'];
}
Configuration::updateValue('ZEMENT_COOKIES_URL', $cookies);
// Política de privacidad de la web en cada idioma: enlace del aviso del asistente (burbuja).
$privacy = [];
foreach (Language::getLanguages(false) as $language) {
    $privacy[(int) $language['id_lang']] = $webUrl . ($webRoutes[$language['iso_code']] ?? $webRoutes['en'])['privacy'];
}
Configuration::updateValue('ZEMENT_PRIVACY_URL', $privacy);
// Orígenes desde los que la web de marca puede usar el asistente (su burbuja): el de la web y los
// de ZEMENT_WEB_ORIGINS (separados por comas), p. ej. otro puerto de desarrollo.
$origins = [];
foreach ([$webUrl, ...explode(',', (string) getenv('ZEMENT_WEB_ORIGINS'))] as $url) {
    $parts = parse_url(trim($url));
    if (isset($parts['scheme'], $parts['host'])) {
        $origins[] = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
Configuration::updateValue('ZEMENT_WEB_ORIGINS', implode(',', array_unique($origins)));
Configuration::updateValue('ZEMENT_GA4_ID', (string) ($company['ga4Id'] ?? ''));
echo '· aviso de cookies' . (empty($company['ga4Id']) ? ' (sin Google Analytics: TODO ga4Id)' : " con Google Analytics {$company['ga4Id']}") . "\n";
Configuration::updateValue('ZEMENT_COMPANY', json_encode($company, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "· barra de confianza con los datos de config/company.php\n";

/*
 * Grupos profesionales. Ven el precio sin IVA y todo el catálogo; el descuento de cada grupo
 * es TODO (tarifa de Zement): hasta entonces, 0 %. Las altas profesionales llegan como
 * solicitudes (módulo zementpro, pnpm tienda:pro) y se aprueban en Clientes → Solicitudes
 * profesionales; el descuento de cada grupo está en config/pro.php.
 */
const ZEMENT_PRO_GROUPS = [
    'Aplicador' => [
        'es' => 'Aplicador', 'en' => 'Applicator', 'de' => 'Verarbeiter', 'fr' => 'Applicateur',
        'it' => 'Applicatore', 'pl' => 'Wykonawca', 'no' => 'Applikatør', 'fi' => 'Asentaja',
    ],
    'Distribuidor' => [
        'es' => 'Distribuidor', 'en' => 'Distributor', 'de' => 'Händler', 'fr' => 'Distributeur',
        'it' => 'Distributore', 'pl' => 'Dystrybutor', 'no' => 'Forhandler', 'fi' => 'Jälleenmyyjä',
    ],
];
$db = Db::getInstance();
$customerGroup = (int) Configuration::get('PS_CUSTOMER_GROUP');
$idEs = (int) Language::getIdByIso('es');

foreach (ZEMENT_PRO_GROUPS as $esName => $names) {
    $id = (int) $db->getValue('SELECT id_group FROM `' . _DB_PREFIX_ . "group_lang` WHERE id_lang = {$idEs} AND name = '" . pSQL($esName) . "'");
    $group = new Group($id ?: null);
    foreach (Language::getLanguages(false) as $language) {
        $group->name[(int) $language['id_lang']] = $names[$language['iso_code']] ?? $names['en'];
    }
    $group->price_display_method = PS_TAX_EXC;
    $group->show_prices = true;
    if (!$id) {
        $group->reduction = 0; // El descuento de la tarifa va en cada producto (config/pro.php).
    }
    $group->save();
    $groupId = (int) $group->id;

    // Mismo acceso que los clientes: categorías, módulos (pagos incluidos) y transportistas.
    $db->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . "category_group` (id_category, id_group)
        SELECT id_category, {$groupId} FROM `" . _DB_PREFIX_ . "category_group` WHERE id_group = {$customerGroup}");
    $db->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . "module_group` (id_module, id_shop, id_group)
        SELECT id_module, id_shop, {$groupId} FROM `" . _DB_PREFIX_ . "module_group` WHERE id_group = {$customerGroup}");
    $db->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . "carrier_group` (id_carrier, id_group)
        SELECT id_carrier, {$groupId} FROM `" . _DB_PREFIX_ . "carrier_group` WHERE id_group = {$customerGroup}");

    echo ($id ? '= ' : '+ ') . "grupo {$esName} (id {$groupId}, precio sin IVA)\n";
}

// Presupuestos de la calculadora (ZementQuote): tabla y pestaña Pedidos → Presupuestos.
require_once _PS_MODULE_DIR_ . 'zementcommerce/ZementQuote.php';
ZementQuote::ensureTable();
$tabId = (int) Tab::getIdFromClassName('AdminZementQuotes');
$tab = new Tab($tabId ?: null);
$tab->class_name = 'AdminZementQuotes';
$tab->module = 'zementcommerce';
$tab->id_parent = (int) Tab::getIdFromClassName('AdminParentOrders');
$tab->active = true;
$tabNames = ZementQuoteStrings::adminTab();
foreach (Language::getLanguages(false) as $language) {
    $tab->name[(int) $language['id_lang']] = $tabNames[$language['iso_code']] ?? $tabNames['en'];
}
$tab->save();
echo ($tabId ? '= ' : '+ ') . "pestaña Pedidos → Presupuestos\n";

// «Enviar por correo» de la ficha técnica (ZementSheetMail): registro de envíos para el límite.
require_once _PS_MODULE_DIR_ . 'zementcommerce/ZementSheetMail.php';
ZementSheetMail::ensureTable();
echo "= registro de fichas enviadas por correo\n";

// WhatsApp del asistente (ZementWhatsApp): conversaciones de las últimas 24 horas.
require_once _PS_MODULE_DIR_ . 'zementcommerce/ZementWhatsApp.php';
ZementWhatsApp::ensureTable();
echo "= conversaciones de WhatsApp\n";

Tools::clearSf2Cache();
Tools::clearSmartyCache();
echo "Herramientas de venta listas.\n";
