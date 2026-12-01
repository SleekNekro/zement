<?php

/**
 * Comprobación en vivo del CIF / NIF-IVA en VIES desde el formulario de alta (views/js/zementpro.js).
 * Solo informa: la decisión la toma el servidor al enviar (ZementPro::verify).
 *
 * POST token + vat → JSON { status, needsDocument, message }. Con el token estático de la tienda y
 * un límite de 10 consultas por IP cada 10 minutos (la IP se guarda como hash).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class ZementProVatModuleFrontController extends ModuleFrontController
{
    private const LIMIT = 10;
    private const WINDOW_MINUTES = 10;

    /** @var ZementPro */
    public $module;

    public function postProcess(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $strings = ZementProStrings::forLanguage((string) $this->context->language->iso_code);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || Tools::getValue('token') !== Tools::getToken(false)) {
            $this->reply(403, ['status' => 'error']);
        }
        if (!$this->withinLimit()) {
            $this->reply(429, ['status' => 'error', 'message' => $strings['errorTooMany']]);
        }

        $input = trim((string) Tools::getValue('vat'));
        $vat = ZementProVat::normalize($input);
        $vies = ZementProVat::check($input);
        $isSpanish = ZementProVat::isSpanish($vat['country']);

        $reply = match (true) {
            $vies['status'] === ZementProVat::VALID => [
                'needsDocument' => false,
                'message' => $vies['name'] !== '' ? sprintf($strings['viesValid'], $vies['name']) : $strings['viesValidNoName'],
            ],
            // España sin VIES: se envía igual; el documento es opcional y ayuda a aprobar antes.
            $isSpanish => ['needsDocument' => true, 'message' => $strings['viesNotFoundEs']],
            $vies['status'] === ZementProVat::INVALID => ['needsDocument' => false, 'message' => $strings['errorVatInvalid']],
            $vies['status'] === ZementProVat::UNSUPPORTED => ['needsDocument' => false, 'message' => $strings['viesUnsupported']],
            default => ['needsDocument' => false, 'message' => $strings['viesUnavailable']],
        };

        $this->reply(200, ['status' => $vies['status']] + $reply);
    }

    /** Cuenta la consulta y dice si la IP sigue dentro del límite. */
    private function withinLimit(): bool
    {
        $db = Db::getInstance();
        $table = _DB_PREFIX_ . 'zementpro_vat_check';
        $hash = hash('sha256', Tools::getRemoteAddr() . _COOKIE_KEY_);

        // Limpieza barata: nada de más de un día.
        $db->execute('DELETE FROM `' . $table . '` WHERE `date_add` < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $count = (int) $db->getValue(
            'SELECT COUNT(*) FROM `' . $table . '` WHERE `ip_hash` = "' . pSQL($hash) . '"
             AND `date_add` > DATE_SUB(NOW(), INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );
        if ($count >= self::LIMIT) {
            return false;
        }
        $db->insert('zementpro_vat_check', ['ip_hash' => pSQL($hash), 'date_add' => date('Y-m-d H:i:s')]);

        return true;
    }

    /** @param array<string, mixed> $body */
    private function reply(int $code, array $body): never
    {
        http_response_code($code);
        exit(json_encode($body, JSON_UNESCAPED_UNICODE));
    }
}
