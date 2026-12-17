<?php

/**
 * IVA intracomunitario (módulo zementvat; decisión del 17/12/2026): instala el módulo, crea su
 * caché de VIES y lo engancha. Empresas de otro país de la UE con NIF-IVA válido en VIES compran
 * sin IVA; el resto sigue con el «IVA 21 % (UE)» de la tienda.
 *
 * Uso: pnpm tienda:vat
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';

// Instalar módulos usa el traductor de Symfony: en CLI hay que arrancar el núcleo.
global $kernel;
$kernel = new AdminKernel('prod', false);
$kernel->boot();

$module = Module::getInstanceByName('zementvat');
if (!$module instanceof Module) {
    throw new RuntimeException('No encuentro el módulo zementvat (¿está montado en modules/? pnpm tienda:up).');
}
if (!Module::isInstalled('zementvat')) {
    $module->install() || throw new RuntimeException('No se pudo instalar zementvat.');
    echo "+ zementvat instalado\n";
}
ZementVies::createTable();
foreach (ZementVat::HOOKS as $hook) {
    if (!$module->isRegisteredInHook($hook)) {
        $module->registerHook($hook);
        echo "+ enganchado a {$hook}\n";
    }
}

echo "IVA intracomunitario listo: dirección de impuestos = " . Configuration::get('PS_TAX_ADDRESS_TYPE') . "\n";
