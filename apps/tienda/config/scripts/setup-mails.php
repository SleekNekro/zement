<?php

/**
 * Plantillas de correo de la tienda con la marca y el tono de Zement (16/12/2026), idempotente.
 *
 * - Textos de los correos (config/translations/emails.php): español de tú y sin «descargue su
 *   factura» en los 8 idiomas (las facturas se hacen en Gespymes).
 * - Engancha zementcommerce a actionGetMailLayoutTransformations (ZementMailBrand): azul marino
 *   de Zement y sin «Powered by PrestaShop» en el pie.
 * - Regenera las plantillas del tema «modern» en todos los idiomas, como el botón «Generar» de
 *   Diseño → Tema de email: van a mails/<idioma>/ y a los correos de los módulos de PrestaShop.
 *   Hay que repetirlo tras actualizar PrestaShop o cambiar de tema de correo.
 *
 * Uso: pnpm tienda:mails
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_MODULE_DIR_ . 'zementcommerce/zementcommerce.php';

$module = Module::getInstanceByName('zementcommerce');
if (!$module instanceof ZementCommerce || !Module::isInstalled('zementcommerce')) {
    throw new RuntimeException('zementcommerce no está instalado (pnpm tienda:commerce).');
}
$module->registerHook('actionGetMailLayoutTransformations');
echo "= zementcommerce enganchado a la generación de correos\n";

require_once __DIR__ . '/ShopTranslations.php';
$count = ShopTranslations::saveAll(require __DIR__ . '/../translations/emails.php');
echo "· {$count} textos de correo adaptados\n";

// La consola lee las traducciones de su caché: sin borrarla, saldrían los textos de antes.
// Cada entorno y cada aplicación (admin, front…) tiene la suya: var/cache/<entorno>[/<app>]/translations.
$caches = array_merge(
    glob(_PS_ROOT_DIR_ . '/var/cache/*/translations', GLOB_ONLYDIR) ?: [],
    glob(_PS_ROOT_DIR_ . '/var/cache/*/*/translations', GLOB_ONLYDIR) ?: []
);
foreach ($caches as $cache) {
    Tools::deleteDirectory($cache);
}

$theme = (string) (Configuration::get('PS_MAIL_THEME') ?: 'modern');
foreach (Language::getLanguages(false) as $language) {
    $locale = (string) $language['locale'];
    $command = 'php ' . escapeshellarg(_PS_ROOT_DIR_ . '/bin/console') . ' prestashop:mail:generate '
        . escapeshellarg($theme) . ' ' . escapeshellarg($locale) . ' --overwrite=1 --no-interaction 2>&1';
    exec($command, $output, $status);
    if ($status !== 0) {
        throw new RuntimeException("No se pudieron generar los correos en {$locale}:\n" . implode("\n", $output));
    }
    echo "· correos ({$theme}) generados en {$locale}\n";
    $output = [];
}
echo "Hecho. Los correos salen con los textos, el color y el pie de Zement.\n";
