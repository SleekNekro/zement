<?php

/**
 * Comprobación de NIF-IVA en VIES (servicio de la Comisión Europea), con caché en la tabla
 * zement_vat_check para no preguntar en cada cálculo de precio:
 *
 * - válido: se guarda 30 días; no válido: 1 día (el cliente puede corregirlo en VIES o aquí).
 * - VIES no responde: se guarda como «sin respuesta» 15 minutos y, mientras, se cobra el IVA
 *   (nunca se quita el IVA sin una respuesta positiva de VIES).
 */

declare(strict_types=1);

final class ZementVies
{
    public const TABLE = 'zement_vat_check';

    private const ENDPOINT = 'https://ec.europa.eu/taxation_customs/vies/rest-api/check-vat-number';
    private const TIMEOUT = 6;
    private const TTL = ['valid' => 30 * 86400, 'invalid' => 86400, 'unknown' => 900];
    private const RESULTS = ['valid' => true, 'invalid' => false, 'unknown' => null];

    /** @var array<string, bool|null> resultados ya consultados en esta petición */
    private static array $memo = [];

    /** true válido, false no válido, null sin respuesta de VIES. */
    public static function check(string $prefix, string $number): ?bool
    {
        $key = $prefix . $number;
        if (array_key_exists($key, self::$memo)) {
            return self::$memo[$key];
        }

        $cached = self::cached($key);
        if ($cached !== null) {
            return self::$memo[$key] = self::RESULTS[$cached];
        }

        $result = self::ask($prefix, $number);
        self::store($key, $result);

        return self::$memo[$key] = $result;
    }

    public static function createTable(): bool
    {
        return Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `vat` VARCHAR(16) NOT NULL PRIMARY KEY,
                `result` ENUM("valid", "invalid", "unknown") NOT NULL,
                `checked_at` DATETIME NOT NULL
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function dropTable(): bool
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    /** Resultado guardado y vigente («valid», «invalid» o «unknown»); null si no hay. */
    private static function cached(string $key): ?string
    {
        $row = Db::getInstance()->getRow(
            'SELECT `result`, UNIX_TIMESTAMP(`checked_at`) AS `at` FROM `' . _DB_PREFIX_ . self::TABLE
            . '` WHERE `vat` = "' . pSQL($key) . '"'
        );
        if (!$row || time() - (int) $row['at'] > self::TTL[$row['result']]) {
            return null;
        }

        return (string) $row['result'];
    }

    private static function store(string $key, ?bool $result): void
    {
        $value = $result === null ? 'unknown' : ($result ? 'valid' : 'invalid');
        Db::getInstance()->execute(
            'REPLACE INTO `' . _DB_PREFIX_ . self::TABLE . '` (`vat`, `result`, `checked_at`) VALUES ("'
            . pSQL($key) . '", "' . $value . '", NOW())'
        );
    }

    private static function ask(string $prefix, string $number): ?bool
    {
        $curl = curl_init(self::ENDPOINT);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['countryCode' => $prefix, 'vatNumber' => $number]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::TIMEOUT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if (!is_string($body) || $status !== 200) {
            return null;
        }

        $data = json_decode($body, true);

        // Sin el campo «valid» (país de VIES caído, demasiadas consultas…): sin respuesta.
        return is_array($data) && is_bool($data['valid'] ?? null) ? $data['valid'] : null;
    }
}
