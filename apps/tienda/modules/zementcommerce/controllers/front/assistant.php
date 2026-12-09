<?php

/**
 * Asistente de Zement (ZementAssistant).
 *
 * - POST (JSON, con el token de la tienda): {token, messages: [{role, text}…], product?} →
 *   {reply, handoff}. Lo usan la burbuja de la tienda (ZementAssistantBubble) y el chat de prueba;
 *   «product» es el id del producto de la ficha abierta, si la hay.
 * - GET: chat de prueba, solo con el modo desarrollo de PrestaShop. WhatsApp llama a
 *   ZementAssistant desde su propio webhook.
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
            $result = $assistant->reply($input['messages'], $iso, Tools::getRemoteAddr(), $this->channelNote($input['product'] ?? null));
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

    /**
     * Nota para el modelo: escribe desde el chat de la tienda (el equipo no contesta por aquí) y,
     * si está en una ficha, qué producto ve. Solo productos activos de la tienda.
     */
    private function channelNote(mixed $productId): string
    {
        $note = 'Channel: the chat window of the online shop. The team cannot write back in this chat, '
            . 'so after hand_off ask the customer to email or phone the team. Buttons with the email and phone appear under your reply: do not list the contact details yourself.';
        $id = is_int($productId) || (is_string($productId) && ctype_digit($productId)) ? (int) $productId : 0;
        if ($id <= 0) {
            return $note;
        }
        $row = Db::getInstance()->getRow(
            'SELECT pl.name, es.link_rewrite AS `key`
            FROM `' . _DB_PREFIX_ . 'product_shop` ps
            JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.id_product = ps.id_product AND pl.id_shop = ps.id_shop AND pl.id_lang = ' . (int) $this->context->language->id . '
            JOIN `' . _DB_PREFIX_ . 'product_lang` es ON es.id_product = ps.id_product AND es.id_shop = ps.id_shop AND es.id_lang = ' . (int) Language::getIdByIso('es') . '
            WHERE ps.id_product = ' . $id . ' AND ps.id_shop = ' . (int) $this->context->shop->id . ' AND ps.active = 1'
        );
        if (!$row) {
            return $note;
        }

        return $note . "\nThe customer is looking at the shop page of {$row['name']} (product key {$row['key']}). "
            . 'When they say "this product" or ask about quantities without naming one, they mean it.';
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
