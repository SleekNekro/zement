<?php

/**
 * Gestor de impuestos para una dirección exenta (empresa de otro país de la UE con NIF-IVA válido
 * en VIES): ningún impuesto, ni en los productos ni en el porte. Lo devuelve el hook taxManager
 * de zementvat; para el resto de direcciones PrestaShop usa sus reglas de impuestos.
 */

declare(strict_types=1);

final class ZementVatExemptTaxManager implements TaxManagerInterface
{
    public static function isAvailableForThisAddress(Address $address): bool
    {
        return ZementVat::exemptVat($address) !== null;
    }

    public function getTaxCalculator(): TaxCalculator
    {
        return new TaxCalculator([]);
    }
}
