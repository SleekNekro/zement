<?php

/**
 * Asistente de Zement (ZementAssistant).
 *
 * - POST (JSON, con el token de la tienda): {token, messages: [{role, text}…]} → {reply, handoff}.
 * - GET: chat de prueba, solo con el modo desarrollo de PrestaShop. El canal público (WhatsApp)
 *   llamará a ZementAssistant desde su propio webhook.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementAssistant.php';

class ZementCommerceAssistantModuleFrontController extends ModuleFrontController
{
    public function setMedia(): void
    {
        parent::setMedia();

        $path = 'modules/' . $this->module->name . '/views/';
        $this->registerStylesheet('zementcommerce-assistant', $path . 'css/assistant.css', ['media' => 'all', 'priority' => 260]);
        $this->registerJavascript('zementcommerce-assistant', $path . 'js/assistant.js', ['position' => 'bottom', 'priority' => 230]);
    }

    public function postProcess(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        $iso = (string) $this->context->language->iso_code;
        $assistant = new ZementAssistant($this->context);
        if (!$assistant->enabled()) {
            $this->json(['error' => $this->error('assistantError', $iso)], 404);
        }

        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input) || ($input['token'] ?? '') !== Tools::getToken(false) || !is_array($input['messages'] ?? null)) {
            $this->json(['error' => $this->error('assistantError', $iso)], 400);
        }

        try {
            $result = $assistant->reply($input['messages'], $iso, Tools::getRemoteAddr());
        } catch (ZementAssistantException $error) {
            $code = $error->getMessage();
            $this->json(['error' => $this->error($code, $iso), 'code' => $code], $code === 'assistantLimit' ? 429 : 422);
        }

        $this->json($result);
    }

    public function initContent(): void
    {
        if (!_PS_MODE_DEV_) {
            Tools::redirect('index.php?controller=404');
        }
        parent::initContent();

        $assistant = new ZementAssistant($this->context);
        $this->context->smarty->assign([
            'zementAssistantEnabled' => $assistant->enabled(),
            'zementAssistantJson' => json_encode([
                'url' => $this->context->link->getModuleLink($this->module->name, 'assistant'),
                'token' => Tools::getToken(false),
                'maxMessages' => ZementAssistant::MAX_MESSAGES,
                'maxChars' => ZementAssistant::MAX_CHARS,
                'error' => $this->error('assistantError', (string) $this->context->language->iso_code),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_THROW_ON_ERROR),
        ]);
        $this->setTemplate('module:' . $this->module->name . '/views/templates/front/assistant.tpl');
    }

    private function error(string $code, string $iso): string
    {
        $texts = ZementAssistant::ERRORS[$iso] ?? ZementAssistant::ERRORS['es'];

        return str_replace('{email}', 'info@zement.es', $texts[$code] ?? $texts['assistantError']);
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
