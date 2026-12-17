<?php

/**
 * Pruebas de las reglas del IVA intracomunitario (modules/zementvat/ZementVatRules.php): qué
 * destinos y NIF-IVA pueden ir sin IVA y cómo se consultan en VIES. No necesita PrestaShop ni red,
 * pero sí PHP: se ejecuta en el contenedor con `pnpm test:vat`.
 */

declare(strict_types=1);

require __DIR__ . '/../modules/zementvat/ZementVatRules.php';

$failures = 0;

$check = static function (string $name, mixed $expected, mixed $actual) use (&$failures): void {
    $ok = $expected === $actual;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . ($ok ? '' : ' → esperado ' . var_export($expected, true) . ', sale ' . var_export($actual, true)) . "\n";
};

$check('España: siempre con IVA', null, ZementVatRules::candidate('ES', 'ESB12345678'));
$check('Noruega (fuera de la UE): no aplica', null, ZementVatRules::candidate('NO', '123456789MVA'));
$check('sin número', null, ZementVatRules::candidate('FR', '  '));
$check('Francia con prefijo y espacios', ['country' => 'FR', 'number' => '12345678901'], ZementVatRules::candidate('fr', 'fr 123 456 789 01'));
$check('Francia sin prefijo', ['country' => 'FR', 'number' => '12345678901'], ZementVatRules::candidate('FR', '12345678901'));
$check('Alemania con puntos y guiones', ['country' => 'DE', 'number' => '123456789'], ZementVatRules::candidate('DE', 'DE-123.456.789'));
$check('número de otro país: con IVA', null, ZementVatRules::candidate('FR', 'DE123456789'));
$check('número español con entrega en Francia: con IVA', null, ZementVatRules::candidate('FR', 'ESB12345678'));
$check('Grecia usa EL en VIES', ['country' => 'EL', 'number' => '123456789'], ZementVatRules::candidate('GR', 'EL123456789'));
$check('Grecia admite GR', ['country' => 'EL', 'number' => '123456789'], ZementVatRules::candidate('GR', 'GR123456789'));
$check('Austria (U tras el prefijo)', ['country' => 'AT', 'number' => 'U12345678'], ZementVatRules::candidate('AT', 'ATU12345678'));
$check('Austria sin prefijo', ['country' => 'AT', 'number' => 'U12345678'], ZementVatRules::candidate('AT', 'U12345678'));
$check('Irlanda con letras', ['country' => 'IE', 'number' => '1234567WA'], ZementVatRules::candidate('IE', 'IE1234567WA'));
$check('demasiado largo', null, ZementVatRules::candidate('IT', 'IT1234567890123'));
$check('caracteres raros', null, ZementVatRules::candidate('PT', 'PT12345#789'));
$check('normalizar', 'FR12345678901', ZementVatRules::normalize(' fr 123.456-789/01 '));

echo $failures === 0 ? "\nTodo bien.\n" : "\n{$failures} fallos.\n";
exit($failures === 0 ? 0 : 1);
