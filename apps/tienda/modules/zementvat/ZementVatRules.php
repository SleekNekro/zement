<?php

/**
 * Reglas del IVA intracomunitario (decisión del 17/12/2026): una empresa de otro país de la UE con
 * NIF-IVA válido compra al 0 % (inversión del sujeto pasivo); el resto, al 21 % español.
 *
 * Sin PrestaShop ni red: solo decide si un destino y un NIF-IVA pueden ir sin IVA y cómo se
 * consultan en VIES. La comprobación en VIES la hace ZementVies.
 */

declare(strict_types=1);

final class ZementVatRules
{
    /** País de la tienda: sus clientes pagan siempre el IVA español. */
    public const HOME_COUNTRY = 'ES';

    /** Países de la UE (ISO 3166) → prefijo del NIF-IVA en VIES (Grecia usa «EL»). */
    public const EU = [
        'AT' => 'AT', 'BE' => 'BE', 'BG' => 'BG', 'CY' => 'CY', 'CZ' => 'CZ', 'DE' => 'DE',
        'DK' => 'DK', 'EE' => 'EE', 'ES' => 'ES', 'FI' => 'FI', 'FR' => 'FR', 'GR' => 'EL',
        'HR' => 'HR', 'HU' => 'HU', 'IE' => 'IE', 'IT' => 'IT', 'LT' => 'LT', 'LU' => 'LU',
        'LV' => 'LV', 'MT' => 'MT', 'NL' => 'NL', 'PL' => 'PL', 'PT' => 'PT', 'RO' => 'RO',
        'SE' => 'SE', 'SI' => 'SI', 'SK' => 'SK',
    ];

    /**
     * NIF-IVA listo para VIES si el destino puede ir sin IVA; null si no (España, fuera de la UE,
     * sin número, número de otro país o con forma imposible).
     *
     * @return array{country: string, number: string}|null
     */
    public static function candidate(string $countryIso, string $vatNumber): ?array
    {
        $countryIso = strtoupper(trim($countryIso));
        if ($countryIso === self::HOME_COUNTRY || !isset(self::EU[$countryIso])) {
            return null;
        }

        $prefix = self::EU[$countryIso];
        $number = self::normalize($vatNumber);
        if ($number === '') {
            return null;
        }

        // Con prefijo de país, tiene que ser el del destino (Grecia admite también «GR»).
        $given = substr($number, 0, 2);
        if ($given === $prefix || ($prefix === 'EL' && $given === 'GR')) {
            $number = substr($number, 2);
        } elseif (in_array($given, self::EU, true) || isset(self::EU[$given])) {
            return null;
        }

        if (preg_match('/^[0-9A-Z+*]{2,12}$/', $number) !== 1) {
            return null;
        }

        return ['country' => $prefix, 'number' => $number];
    }

    /** Mayúsculas y sin espacios, puntos, guiones ni barras. */
    public static function normalize(string $vatNumber): string
    {
        return (string) preg_replace('/[\s.\-\/]/', '', strtoupper(trim($vatNumber)));
    }
}
