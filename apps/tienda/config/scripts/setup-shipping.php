<?php

/**
 * Portes de la tienda (módulo zementshipping, tarifas en modules/zementshipping/data/shipping.json):
 *
 * - Instala el módulo.
 * - Peso de cada envase, sacado de su tamaño en catalog.json («20 kg», «14+1 kg» → 15; «5 L» se
 *   cuenta como 5 kg; «250 ml» como 0,25 kg; lo que no es peso ni volumen, como el rollo de malla,
 *   0 kg). Se guarda en el producto (formato principal) y en cada combinación.
 * - Transportista «Paquetería» (lo calcula el módulo). La recogida en fábrica no es una opción
 *   de envío (15/12/2026): el carrito y la caja invitan a escribir para acordarla. El palé no se
 *   vende en la tienda: su precio lo envían los comerciales. Se crean una vez y se actualizan por su referencia (ZEMENTSHIPPING_CARRIERS),
 *   para todos los grupos de clientes, con el IVA de la tienda.
 * - Retira (borrado lógico) los demás transportistas: los de demostración de PrestaShop y los
 *   de palé y recogida en fábrica que hubo antes. Quita el recargo de manipulación global. No hay envío gratis (company.php → freeShippingFrom vacío).
 *
 * Uso: pnpm tienda:shipping   (después de pnpm tienda:catalog, que crea productos y combinaciones)
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require_once _PS_ROOT_DIR_ . '/app/AdminKernel.php';
require_once __DIR__ . '/PaymentCarriers.php';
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
$saved = json_decode((string) Configuration::get('ZEMENTSHIPPING_CARRIERS'), true) ?: [];
$carriers = [];
foreach (ZementShippingStrings::CARRIERS as $service => $definition) {
    $carrier = ShippingCarriers::save($service, $definition, (int) ($saved[$service] ?? 0));
    $carriers[$service] = (int) $carrier->id_reference;
    echo "· {$definition['name']['es']} (id {$carrier->id})\n";
}
Configuration::updateValue('ZEMENTSHIPPING_CARRIERS', json_encode($carriers));

$retired = ShippingCarriers::retireOthers(array_values($carriers));
echo "· otros transportistas retirados (demostración, palé, recogida): {$retired}\n";
echo '· formas de pago permitidas con los transportistas: ' . PaymentCarriers::allowAll() . " permisos nuevos\n";

Configuration::updateValue('PS_SHIPPING_HANDLING', 0);
$parcel = Carrier::getCarrierByReference($carriers[ZementShipping::PARCEL]);
Configuration::updateValue('PS_CARRIER_DEFAULT', (int) $parcel->id);
echo "· sin recargo de manipulación; transportista por defecto: paquetería\n";
