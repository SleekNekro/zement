<?php

/**
 * Portada de la tienda: instala el módulo zementhome y quita de la portada los bloques de
 * demostración de PrestaShop (carrusel, banner, texto, destacados y novedades) y la pone primera.
 * Solo los desengancha de displayHome: los módulos siguen instalados y se pueden volver a enganchar.
 *
 * Cabecera: el menú «☰ Compra por familia» de zementhome (displayTop, el primero) sustituye al
 * menú lateral de ps_mainmenu, que se desengancha de displayTop (sigue instalado: para volver
 * atrás, engancharlo otra vez y quitar zementhome de displayTop).
 *
 * Uso: pnpm tienda:home   (copia apps/tienda/config al contenedor; ZEMENT_WEB_URL=https://… para
 *      otra dirección de la web)
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';

// Instalar un módulo actualiza traducciones con el traductor de Symfony: en CLI hay que
// arrancar el núcleo para que SymfonyContainer::getInstance() funcione.
global $kernel;
$kernel = new AdminKernel('prod', false);
$kernel->boot();

// ps_newproducts: con todo el catálogo recién importado, «novedades» repetiría la tienda entera.
// ps_bestsellers y ps_specials se quedan: no muestran nada hasta que haya ventas u ofertas.
const ZEMENT_HOME_DEMO_MODULES = [
    'ps_imageslider',
    'ps_banner',
    'ps_customtext',
    'ps_featuredproducts',
    'ps_newproducts',
];

$home = Module::getInstanceByName('zementhome');

if (!$home instanceof Module) {
    throw new RuntimeException('No encuentro el módulo zementhome (¿está montado en modules/?).');
}

if (!Module::isInstalled('zementhome')) {
    $home->install() || throw new RuntimeException('No se pudo instalar zementhome.');
    echo "+ zementhome instalado\n";
} else {
    echo "= zementhome ya instalado\n";
}

if (!$home->isRegisteredInHook('displayHome')) {
    $home->registerHook('displayHome');
    echo "+ zementhome enganchado a displayHome\n";
}

// Ganchos que vacían la caché de la portada (instalaciones anteriores a la 0.2.0).
foreach (ZementHome::CACHE_HOOKS as $hook) {
    if (!$home->isRegisteredInHook($hook)) {
        $home->registerHook($hook);
        echo "+ zementhome enganchado a {$hook}\n";
    }
}

// La portada de Zement, la primera en displayHome.
$home->updatePosition((int) Hook::getIdByName('displayHome'), false, 1);

// Pie: asesoramiento y «Tu cuenta» (el tema lo pinta con {hook h='displayFooter' mod='zementhome'}).
if (!$home->isRegisteredInHook('displayFooter')) {
    $home->registerHook('displayFooter');
    echo "+ zementhome enganchado a displayFooter (asesoramiento y «Tu cuenta»)\n";
}

// Menú de la cabecera: «Compra por familia» en lugar del menú lateral de ps_mainmenu.
if (!$home->isRegisteredInHook('displayTop')) {
    $home->registerHook('displayTop');
    echo "+ zementhome enganchado a displayTop (menú «Compra por familia»)\n";
}
$home->updatePosition((int) Hook::getIdByName('displayTop'), false, 1);
$mainMenu = Module::getInstanceByName('ps_mainmenu');
if ($mainMenu instanceof Module && $mainMenu->isRegisteredInHook('displayTop')) {
    $mainMenu->unregisterHook('displayTop');
    echo "- ps_mainmenu quitado de la cabecera (lo sustituye «Compra por familia»)\n";
}

foreach (ZEMENT_HOME_DEMO_MODULES as $name) {
    $module = Module::getInstanceByName($name);
    if ($module instanceof Module && $module->isRegisteredInHook('displayHome')) {
        $module->unregisterHook('displayHome');
        echo "- {$name} quitado de la portada\n";
    }
}

// «Ver el sistema» de la portada: página del sistema de microcemento en la web, en cada idioma
// (config/web-routes.php + slug de apps/web/src/content/systems.json).
const ZEMENT_SYSTEM_SLUGS = [
    'es' => 'microcemento', 'en' => 'microcement', 'de' => 'mikrozement', 'fr' => 'microciment',
    'it' => 'microcemento', 'pl' => 'mikrocement', 'no' => 'mikrosement', 'fi' => 'mikrosementti',
];
$webUrl = rtrim(getenv('ZEMENT_WEB_URL') ?: 'http://localhost:4321', '/');
$webRoutes = require __DIR__ . '/../web-routes.php';
$systemUrls = [];
foreach (Language::getLanguages(false) as $language) {
    $iso = $language['iso_code'];
    $systemUrls[(int) $language['id_lang']] = $webUrl . ($webRoutes[$iso] ?? $webRoutes['en'])['system'] . (ZEMENT_SYSTEM_SLUGS[$iso] ?? ZEMENT_SYSTEM_SLUGS['en']) . '/';
}
Configuration::updateValue('ZEMENT_SYSTEM_URL', $systemUrls);
echo "· «Ver el sistema» → {$systemUrls[(int) Language::getIdByIso('es')]} (y el resto de idiomas)\n";

Tools::clearSf2Cache();
Tools::clearSmartyCache();
