<?php

/**
 * Webhook de WhatsApp (ZementWhatsApp), la dirección que se da a Meta:
 * /module/zementcommerce/whatsapp.
 *
 * - GET: alta del webhook en Meta (hub.mode, hub.verify_token, hub.challenge).
 * - POST: mensajes recibidos, firmados por Meta. Se contesta 200 enseguida (Meta reintenta si
 *   tarda) y después se procesan, con la conexión ya cerrada.
 *
 * No pasa por la tienda normal (sesión, redirecciones, página de mantenimiento): Meta no es un
 * visitante y el webhook debe responder aunque la tienda esté cerrada.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementWhatsApp.php';

class ZementCommerceWhatsappModuleFrontController extends ModuleFrontController
{
    public function init(): void
    {
        $whatsapp = new ZementWhatsApp($this->context);

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // PHP cambia los puntos de hub.mode por guiones bajos.
            $challenge = $whatsapp->verify(
                (string) ($_GET['hub_mode'] ?? ''),
                (string) ($_GET['hub_verify_token'] ?? ''),
                (string) ($_GET['hub_challenge'] ?? ''),
            );
            $this->finish($challenge === null ? 403 : 200, $challenge ?? 'Forbidden');
            exit;
        }

        $body = (string) file_get_contents('php://input');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$whatsapp->signatureValid($body, (string) ($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''))) {
            $this->finish(403, 'Forbidden');
            exit;
        }

        $this->finish(200, 'OK');
        if (!$whatsapp->enabled()) {
            exit;
        }
        $payload = json_decode($body, true);
        ignore_user_abort(true);
        set_time_limit(180);
        foreach ($whatsapp->messages(is_array($payload) ? $payload : []) as $message) {
            try {
                $whatsapp->handle($message);
            } catch (Throwable $error) {
                PrestaShopLogger::addLog('WhatsApp: ' . $error->getMessage(), 3, null, 'ZementWhatsApp');
            }
        }
        exit;
    }

    /** Responde y cierra la conexión; lo que siga se hace sin que Meta espere. */
    private function finish(int $status, string $text): void
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        header('Content-Length: ' . strlen($text));
        header('Connection: close');
        echo $text;
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();

            return;
        }
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }
}
