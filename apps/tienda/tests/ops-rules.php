<?php

/**
 * Pruebas de las reglas del circuito del pedido (modules/zementops/classes/ZementOpsRules.php):
 * estado del cobro y cuándo se puede validar y autorizar. No necesita PrestaShop, pero sí PHP:
 * se ejecuta en el contenedor con `pnpm test:ops`.
 */

declare(strict_types=1);

require __DIR__ . '/../modules/zementops/classes/ZementOpsRules.php';

$failures = 0;

$check = static function (string $name, mixed $expected, mixed $actual) use (&$failures): void {
    $ok = $expected === $actual;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . ($ok ? '' : ' → esperado ' . var_export($expected, true) . ', sale ' . var_export($actual, true)) . "\n";
};

// Estado del cobro.
$check('sin cobros: pendiente', 'pending', ZementOpsRules::paymentStatus(1210.0, [], false, false));
$check('una parte: parcial', 'partial', ZementOpsRules::paymentStatus(1210.0, [500.0], false, false));
$check('todo en dos veces: recibido sin conciliar', 'received', ZementOpsRules::paymentStatus(1210.0, [600.0, 610.0], false, false));
$check('decimales que no cuadran por coma flotante', 'received', ZementOpsRules::paymentStatus(0.3, [0.1, 0.2], false, false));
$check('de más: recibido sin conciliar', 'received', ZementOpsRules::paymentStatus(100.0, [120.0], false, false));
$check('validado manda sobre lo recibido', 'validated', ZementOpsRules::paymentStatus(100.0, [], true, false));
$check('reembolsado manda sobre todo', 'refunded', ZementOpsRules::paymentStatus(100.0, [100.0], true, true));
$check('pendiente de cobrar', 710.0, ZementOpsRules::outstanding(1210.0, [500.0]));
$check('cobrado de más: nada pendiente', 0.0, ZementOpsRules::outstanding(100.0, [120.0]));

// Validar el cobro: solo con todo cobrado.
$check('validar con todo cobrado', null, ZementOpsRules::validationBlocker('payment_pending', 'received', 1210.0, [1210.0]));
$check('no validar un parcial', true, is_string(ZementOpsRules::validationBlocker('payment_pending', 'partial', 1210.0, [500.0])));
$check('no validar sin cobros', true, is_string(ZementOpsRules::validationBlocker('payment_pending', 'pending', 1210.0, [])));
$check('no validar dos veces', 'El cobro ya está validado.', ZementOpsRules::validationBlocker('authorized', 'validated', 10.0, [10.0]));
$check('no validar un pedido cancelado', 'El pedido está cancelado.', ZementOpsRules::validationBlocker('cancelled', 'received', 10.0, [10.0]));

// Autorizar: cobro validado, sin bloqueo y una sola vez.
$check('autorizar con cobro validado', null, ZementOpsRules::authorizationBlocker('payment_pending', 'validated', false));
$check('transferencia sin cobrar: retenido', 'Falta validar el cobro.', ZementOpsRules::authorizationBlocker('payment_pending', 'pending', false));
$check('cobro recibido sin validar: retenido', 'Falta validar el cobro.', ZementOpsRules::authorizationBlocker('payment_pending', 'received', false));
$check('bloqueado: no se autoriza', true, is_string(ZementOpsRules::authorizationBlocker('payment_pending', 'validated', true)));
$check('ya autorizado: no se repite', 'El pedido ya está «Autorizado».', ZementOpsRules::authorizationBlocker('authorized', 'validated', false));
$check('cancelado: no se autoriza', 'El pedido ya está «Cancelado».', ZementOpsRules::authorizationBlocker('cancelled', 'validated', false));

echo $failures === 0 ? "\nTodo bien.\n" : "\n{$failures} fallos.\n";
exit($failures === 0 ? 0 : 1);
