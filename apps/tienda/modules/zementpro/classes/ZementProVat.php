<?php

/**
 * NIF-IVA y VIES (registro de operadores intracomunitarios de la Comisión Europea).
 *
 * - normalize(): quita espacios, puntos y guiones y separa el prefijo de país. Sin prefijo, España
 *   (un NIF, NIE o CIF español nunca empieza por dos letras). Grecia es EL en VIES (GR → EL).
 * - check(): consulta la API REST de VIES. valid / invalid; unavailable si VIES o el país no
 *   responden (no se bloquea a nadie por una caída); unsupported si el país no está en VIES
 *   (Noruega, Suiza, Reino Unido…): se revisa a mano.
 *
 * Modo prueba (ZEMENTPRO_VIES_TEST = 1): usa el servicio de pruebas de VIES, donde el número
 * «100» es válido y «200» no lo es. Desactivado por defecto.
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ZementProVat
{
    public const VALID = 'valid';
    public const INVALID = 'invalid';
    public const UNAVAILABLE = 'unavailable';
    public const UNSUPPORTED = 'unsupported';

    private const ENDPOINT = 'https://ec.europa.eu/taxation_customs/vies/rest-api/check-vat-number';
    private const TEST_ENDPOINT = 'https://ec.europa.eu/taxation_customs/vies/rest-api/check-vat-test-service';
    private const TIMEOUT = 6;

    /** Estados miembros en VIES (EL = Grecia, XI = Irlanda del Norte). */
    private const VIES_COUNTRIES = [
        'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'EL', 'ES', 'FI', 'FR', 'HR', 'HU', 'IE',
        'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK', 'XI',
    ];

    /** @var array<string, array<string, string>> Consultas ya hechas en esta petición */
    private static array $cache = [];

    /**
     * @return array{country: string, number: string, vat: string} vat = país + número (p. ej. ESB12345678)
     */
    public static function normalize(string $input): array
    {
        $clean = strtoupper((string) preg_replace('/[\s.\-\/]+/', '', $input));
        if (preg_match('/^([A-Z]{2})([0-9A-Z]+)$/', $clean, $match)) {
            $country = $match[1] === 'GR' ? 'EL' : $match[1];
            $number = $match[2];
        } else {
            $country = 'ES';
            $number = $clean;
        }

        return ['country' => $country, 'number' => $number, 'vat' => $country . $number];
    }

    public static function isSpanish(string $country): bool
    {
        return $country === 'ES';
    }

    /**
     * @return array{status: string, name: string, address: string, request: string, date: string}
     */
    public static function check(string $input, ?string $endpoint = null): array
    {
        $vat = self::normalize($input);
        $result = ['status' => self::UNAVAILABLE, 'name' => '', 'address' => '', 'request' => '', 'date' => date('Y-m-d H:i:s')];

        if ($vat['number'] === '' || !preg_match('/^[0-9A-Z]{2,14}$/', $vat['number'])) {
            return ['status' => self::INVALID] + $result;
        }
        if (!in_array($vat['country'], self::VIES_COUNTRIES, true)) {
            return ['status' => self::UNSUPPORTED] + $result;
        }
        if (isset(self::$cache[$vat['vat']])) {
            return self::$cache[$vat['vat']];
        }

        $test = (bool) Configuration::get('ZEMENTPRO_VIES_TEST');
        $url = $endpoint ?? ($test ? self::TEST_ENDPOINT : self::ENDPOINT);
        $body = self::post($url, ['countryCode' => $vat['country'], 'vatNumber' => $vat['number']]);

        if (is_array($body) && array_key_exists('valid', $body)) {
            $isValid = $body['valid'] === true;
            $result = [
                'status' => $isValid ? self::VALID : self::INVALID,
                'name' => $isValid ? self::clean($body['name'] ?? '') : '',
                'address' => $isValid ? self::clean($body['address'] ?? '') : '',
                'request' => substr((string) ($body['requestIdentifier'] ?? ''), 0, 64),
                'date' => $result['date'],
            ];
        }

        return self::$cache[$vat['vat']] = $result;
    }

    /** @return array<string, mixed>|null JSON de respuesta, o null si no hay respuesta válida */
    private static function post(string $url, array $payload): ?array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::TIMEOUT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
        ]);
        $response = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if (!is_string($response) || $code !== 200) {
            return null;
        }
        $body = json_decode($response, true);

        return is_array($body) ? $body : null;
    }

    /** VIES devuelve «---» cuando el país no publica el dato. */
    private static function clean(mixed $value): string
    {
        $text = trim(preg_replace('/\s+/', ' ', (string) $value) ?? '');

        return $text === '---' ? '' : mb_substr($text, 0, 255);
    }
}
