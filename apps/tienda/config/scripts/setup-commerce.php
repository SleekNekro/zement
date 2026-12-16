<?php

/**
 * Herramientas de venta (módulo zementcommerce, fase 1 del plan comercial):
 *
 * - Instala el módulo y lo engancha (miniaturas, ficha, portada, barra superior, rutas).
 * - «Volver a la web» de la barra superior: portada de la web en cada idioma
 *   (config/web-routes.php), guardada en ZEMENT_WEB_HOME_URL.
 * - Productos relacionados nativos (accesorios) que citan las fichas: malla entre capas,
 *   disolvente, imprimación, resina… (apps/tienda/catalog/commerce.json → related).
 * - Fase 2: datos de empresa para la barra de confianza (config/company.php → ZEMENT_COMPANY).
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

// Enlaces de la barra superior, a la derecha de «Contacte con nosotros».
$nav = (int) Hook::getIdByName('displayNav1');
$module->updatePosition($nav, true, 99);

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
