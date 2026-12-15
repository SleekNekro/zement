<?php

/**
 * Pruebas del cálculo de portes (modules/zementshipping/ZementShippingRates.php) con las tarifas
 * reales de data/shipping.json. No necesita PrestaShop, pero sí PHP: se ejecuta en el contenedor
 * con `pnpm test:shipping`. Las cifras esperadas salen de la hoja de portes (IVA incluido).
 */

declare(strict_types=1);

require __DIR__ . '/../modules/zementshipping/ZementShippingRates.php';

$rates = ZementShippingRates::fromFile(__DIR__ . '/../modules/zementshipping/data/shipping.json');
$failures = 0;

$check = static function (string $name, mixed $expected, mixed $actual) use (&$failures): void {
    $ok = $expected === $actual;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . ($ok ? '' : ' → esperado ' . var_export($expected, true) . ', sale ' . var_export($actual, true)) . "\n";
};
// Precio con IVA al 21 %, redondeado como en la caja.
$withVat = static fn (?float $net): ?float => $net === null ? null : round($net * 1.21, 2);

// Paquetería: un cubo de 20 kg (hoja «Cubos 20 kg», clase L, con recogida).
$check('cubo a Castellón', 28.9, $withVat($rates->parcelNet('ES', '12001', [20.0])));
$check('cubo a Baleares', 61.2, $withVat($rates->parcelNet('ES', '07001', [20.0])));
$check('cubo a Portugal', 31.9, $withVat($rates->parcelNet('PT', '1000-001', [20.0])));
$check('cubo a Francia (Euro I)', 38.5, $withVat($rates->parcelNet('FR', '75001', [20.0])));
$check('cubo a Italia (Euro II)', 42.9, $withVat($rates->parcelNet('IT', '00118', [20.0])));
$check('cubo a Suecia (Euro III)', 97.5, $withVat($rates->parcelNet('SE', '11122', [20.0])));
$check('sin CP todavía: tarifa del país', 28.9, $withVat($rates->parcelNet('ES', '', [20.0])));

// Bultos de hasta 30 kg; la recogida, una vez.
$check('dos cubos = dos bultos', 2, $rates->countParcels([20.0, 20.0]));
$check('cubo + bote de 5 kg = un bulto', 1, $rates->countParcels([20.0, 5.0]));
$check('tres cubos de 20 = tres bultos', 3, $rates->countParcels([20.0, 20.0, 20.0]));
$check('seis botes de 5 kg = un bulto', 1, $rates->countParcels(array_fill(0, 6, 5.0)));
$check('dos cubos a la península', 54.8, $withVat($rates->parcelNet('ES', '28001', [20.0, 20.0])));

// Destinos sin tarifa de paquetería.
$check('Canarias', null, $rates->parcelNet('ES', '35001', [20.0]));
$check('Ceuta', null, $rates->parcelNet('ES', '51001', [20.0]));
$check('Madeira', null, $rates->parcelNet('PT', '9000-001', [20.0]));
$check('Suiza', null, $rates->parcelNet('CH', '8001', [20.0]));

// Palé completo: solo el CP exacto y hasta 1.000 kg (precios netos de la hoja «Palés»).
$check('palé a 28001', 116.55, $rates->palletNet('ES', '28001', 880.0));
$check('palé de Repair (48 cubos)', 116.55, $rates->palletNet('ES', '28001', 960.0));
$check('palé a Lisboa sin guion', 194.53, $rates->palletNet('PT', '1000001', 400.0));
$check('palé a 28002 (otro CP)', null, $rates->palletNet('ES', '28002', 880.0));
$check('más de un palé', null, $rates->palletNet('ES', '28001', 1040.0));
$check('palé sin CP', null, $rates->palletNet('ES', '', 200.0));

echo $failures === 0 ? "\nTodo bien.\n" : "\n{$failures} fallos.\n";
exit($failures === 0 ? 0 : 1);
