<?php

/**
 * Pruebas de las reglas del circuito del pedido (modules/zementops/classes/ZementOpsRules.php y
 * ZementOpsDeliveryRules.php): estado del cobro, cuándo se puede validar y autorizar (también solo,
 * con tarjeta) y el albarán de carga. No necesita PrestaShop, pero sí PHP:
 * se ejecuta en el contenedor con `pnpm test:ops`.
 */

declare(strict_types=1);

require __DIR__ . '/../modules/zementops/classes/ZementOpsRules.php';
require __DIR__ . '/../modules/zementops/classes/ZementOpsPeriod.php';
require __DIR__ . '/../modules/zementops/classes/ZementOpsDeliveryRules.php';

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

// Autorización automática del pago con tarjeta.
$check('tarjeta que cuadra: se autoriza sola', true, ZementOpsDeliveryRules::canAutoAuthorize(true, true, false, 1210.0, 1210.0));
$check('tarjeta que cuadra por coma flotante', true, ZementOpsDeliveryRules::canAutoAuthorize(true, true, false, 0.3, 0.1 + 0.2));
$check('tarjeta de menos: espera a administración', false, ZementOpsDeliveryRules::canAutoAuthorize(true, true, false, 1210.0, 1200.0));
$check('tarjeta de más: espera a administración', false, ZementOpsDeliveryRules::canAutoAuthorize(true, true, false, 1210.0, 1300.0));
$check('estado sin pagar (transferencia): no', false, ZementOpsDeliveryRules::canAutoAuthorize(true, false, false, 100.0, 100.0));
$check('lo marca un empleado: no', false, ZementOpsDeliveryRules::canAutoAuthorize(true, true, true, 100.0, 100.0));
$check('interruptor apagado: no', false, ZementOpsDeliveryRules::canAutoAuthorize(false, true, false, 100.0, 100.0));
$check('pedido a cero: no', false, ZementOpsDeliveryRules::canAutoAuthorize(true, true, false, 0.0, 0.0));

// Albarán de carga.
$lines = [
    ['reference' => 'ZB-20', 'name' => 'Basis 20 kg', 'ordered' => 4, 'prepared' => 4],
    ['reference' => '', 'name' => 'Malla', 'ordered' => 2, 'prepared' => 2],
];
$check('carga que cuadra: sin diferencias', [], ZementOpsDeliveryRules::differences($lines));
$lines[0]['prepared'] = 3;
$check('falta material: una diferencia', ['Basis 20 kg (ZB-20): pedido 4, preparado 3'], ZementOpsDeliveryRules::differences($lines));
$lines[1]['prepared'] = 5;
$check('de más también es diferencia', 2, count(ZementOpsDeliveryRules::differences($lines)));
$check('primer paso: recibido', 'received', ZementOpsDeliveryRules::nextStep(false, false, false));
$check('después: carga', 'load', ZementOpsDeliveryRules::nextStep(true, false, false));
$check('después: salida', 'ship', ZementOpsDeliveryRules::nextStep(true, true, false));
$check('con la salida: nada más', null, ZementOpsDeliveryRules::nextStep(true, true, true));
$check('cantidad válida', 12, ZementOpsDeliveryRules::quantity(' 12 '));
$check('cantidad cero vale (no se preparó)', 0, ZementOpsDeliveryRules::quantity('0'));
$check('cantidad con decimales: no', null, ZementOpsDeliveryRules::quantity('1,5'));
$check('cantidad negativa: no', null, ZementOpsDeliveryRules::quantity('-1'));
$check('peso con coma', 42.5, ZementOpsDeliveryRules::weight('42,5'));
$check('peso con punto', 42.25, ZementOpsDeliveryRules::weight('42.25'));
$check('peso con texto: no', null, ZementOpsDeliveryRules::weight('42 kg'));
$check('número de albarán', 'AC2026-00012', ZementOpsDeliveryRules::number(2026, 12));

// Rectificar el albarán.
$check('rectificar: se puede', null, ZementOpsDeliveryRules::rectifyBlocker(true, false, false, 'Cambia la dirección'));
$check('rectificar sin albarán: no', 'El pedido no tiene albarán.', ZementOpsDeliveryRules::rectifyBlocker(false, false, false, 'x'));
$check('rectificar con la salida validada: no', true, str_starts_with((string) ZementOpsDeliveryRules::rectifyBlocker(true, true, false, 'x'), 'La salida ya está validada'));
$check('rectificar un pedido cancelado: no', 'El pedido está cancelado.', ZementOpsDeliveryRules::rectifyBlocker(true, false, true, 'x'));
$check('rectificar sin motivo: no', 'Escribe el motivo de la rectificación.', ZementOpsDeliveryRules::rectifyBlocker(true, false, false, '  '));

// Seguimiento de pedidos en marcha.
$base = ['date_add' => '2026-12-14 09:00:00', 'sent_at' => null, 'received_at' => null, 'prepared_at' => null, 'signed_at' => null, 'validated_at' => null];
$check('sin enviar: espera el envío', ['send', '2026-12-14 09:00:00'], ZementOpsDeliveryRules::waiting($base));
$check('enviado: espera el recibido', ['received', '2026-12-14 10:00:00'], ZementOpsDeliveryRules::waiting(['sent_at' => '2026-12-14 10:00:00'] + $base));
$check('recibido: espera la carga', 'load', ZementOpsDeliveryRules::waiting(['sent_at' => 'a', 'received_at' => 'b'] + $base)[0]);
$check('carga lista: espera la salida', 'ship', ZementOpsDeliveryRules::waiting(['sent_at' => 'a', 'received_at' => 'b', 'prepared_at' => 'c'] + $base)[0]);
$check('firmado con diferencias: espera validar', 'validate', ZementOpsDeliveryRules::waiting(['sent_at' => 'a', 'received_at' => 'b', 'prepared_at' => 'c', 'signed_at' => 'd'] + $base)[0]);
$check('validado: no espera nada', null, ZementOpsDeliveryRules::waiting(['validated_at' => 'e'] + $base));
$friday = new DateTimeImmutable('2026-12-18 17:00');
$check('mismo día: 0 laborables', 0, ZementOpsDeliveryRules::workingDaysSince($friday, new DateTimeImmutable('2026-12-18 19:00')));
$check('viernes → lunes: 1 laborable', 1, ZementOpsDeliveryRules::workingDaysSince($friday, new DateTimeImmutable('2026-12-21 08:00')));
$check('viernes → miércoles: 3 laborables', 3, ZementOpsDeliveryRules::workingDaysSince($friday, new DateTimeImmutable('2026-12-23 08:00')));
$check('sin recibido 1 día: hay que preguntar', true, ZementOpsDeliveryRules::isOverdue('received', 1));
$check('carga 2 días (plazo 3): en plazo', false, ZementOpsDeliveryRules::isOverdue('load', 2));
$check('no llegó a Satine: avisa el mismo día', true, ZementOpsDeliveryRules::isOverdue('send', 0));
$check('plazo ajustado en el panel', false, ZementOpsDeliveryRules::isOverdue('received', 1, ['received' => 2]));

// Periodo de las estadísticas.
$today = new DateTimeImmutable('2026-03-31 18:00');
$period = static function (string $preset, string $from = '', string $to = '') use ($today): string {
    $resolved = ZementOpsPeriod::resolve($preset, $from, $to, $today);

    return $resolved->preset . ' ' . $resolved->from . ' ' . $resolved->to;
};
$check('este mes', 'month 2026-03-01 2026-03-31', $period('month'));
$check('mes anterior (febrero, sin saltar a marzo)', 'last_month 2026-02-01 2026-02-28', $period('last_month'));
$check('este año', 'year 2026-01-01 2026-03-31', $period('year'));
$check('últimos 12 meses: desde el día 1', 'last_12 2025-04-01 2026-03-31', $period('last_12'));
$check('a mano', 'custom 2025-12-01 2025-12-31', $period('custom', '2025-12-01', '2025-12-31'));
$check('a mano al revés: se ordena', 'custom 2025-12-01 2025-12-31', $period('custom', '2025-12-31', '2025-12-01'));
$check('a mano con fecha imposible: mes en curso', 'custom 2026-03-01 2026-03-31', $period('custom', '2026-02-30', 'x'));
$check('atajo desconocido: este mes', 'month 2026-03-01 2026-03-31', $period('cualquiera'));
$check('etiqueta', 'Mes anterior (01/02/2026 – 28/02/2026)', ZementOpsPeriod::resolve('last_month', '', '', $today)->label());

echo $failures === 0 ? "\nTodo bien.\n" : "\n{$failures} fallos.\n";
exit($failures === 0 ? 0 : 1);
