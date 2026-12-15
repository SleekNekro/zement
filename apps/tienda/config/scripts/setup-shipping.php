<?php

/**
 * Portes de la tienda (módulo zementshipping, tarifas en modules/zementshipping/data/shipping.json):
 *
 * - Instala el módulo.
 * - Peso de cada envase, sacado de su tamaño en catalog.json («20 kg», «14+1 kg» → 15; «5 L» se
 *   cuenta como 5 kg; «250 ml» como 0,25 kg; lo que no es peso ni volumen, como el rollo de malla,
 *   0 kg). Se guarda en el producto (formato principal) y en cada combinación.
 * - Transportistas «Paquetería» y «Palé completo» (los calcula el módulo) y «Recogida en fábrica»
 *   (sin porte: lo recoge el cliente o su agencia). Se crean una vez y se actualizan por su
 *   referencia (ZEMENTSHIPPING_CARRIERS), para todos los grupos de clientes, con el IVA de la tienda.
 * - Retira (borrado lógico) los transportistas de demostración de PrestaShop y quita el recargo de
 *   manipulación global. El envío gratis sigue en company.php (setup-settings.php).
 *
 * Uso: pnpm tienda:shipping   (después de pnpm tienda:catalog, que crea productos y combinaciones)
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';
require_once __DIR__ . '/ShippingCarriers.php';

// Instalar módulos usa el traductor de Symfony: en CLI hay que arrancar el núcleo.
global $kernel;
$kernel = new AdminKernel('prod', false);
$kernel->boot();

$module = Module::getInstanceByName('zementshipping');
if (!$module instanceof Module) {
    throw new RuntimeException('No encuentro el módulo zementshipping (¿está montado en modules/? pnpm tienda:up).');
}
if (!Module::isInstalled('zementshipping')) {
    $module->install() || throw new RuntimeException('No se pudo instalar zementshipping.');
    echo "+ zementshipping instalado\n";
}
foreach (ZementShipping::HOOKS as $hook) {
    if (!$module->isRegisteredInHook($hook)) {
        $module->registerHook($hook);
        echo "+ enganchado a {$hook}\n";
    }
}

// Pesos de los envases.
$catalog = json_decode((string) file_get_contents(__DIR__ . '/../catalog.json'), true, 512, JSON_THROW_ON_ERROR);
echo '· pesos: ' . ShippingCarriers::applyWeights($catalog) . " productos al día\n";

// Transportistas.
$carriers = json_decode((string) Configuration::get('ZEMENTSHIPPING_CARRIERS'), true) ?: [];
foreach (ZementShippingStrings::CARRIERS as $service => $definition) {
    $carrier = ShippingCarriers::save($service, $definition, (int) ($carriers[$service] ?? 0));
    $carriers[$service] = (int) $carrier->id_reference;
    echo "· {$definition['name']['es']} (id {$carrier->id})\n";
}
Configuration::updateValue('ZEMENTSHIPPING_CARRIERS', json_encode($carriers));

$retired = ShippingCarriers::retireOthers(array_values($carriers));
echo "· transportistas de demostración retirados: {$retired}\n";

Configuration::updateValue('PS_SHIPPING_HANDLING', 0);
$parcel = Carrier::getCarrierByReference($carriers[ZementShipping::PARCEL]);
Configuration::updateValue('PS_CARRIER_DEFAULT', (int) $parcel->id);
echo "· sin recargo de manipulación; transportista por defecto: paquetería\n";
