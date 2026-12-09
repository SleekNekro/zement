<?php

/**
 * Asistente de Zement (ZementAssistant).
 *
 * - POST (JSON, con el token de la tienda): {token, messages: [{role, text}…], product?} →
 *   {reply, handoff, products}. Lo usan la burbuja de la tienda (ZementAssistantBubble) y el chat de
 *   prueba; «product» es el id del producto de la ficha abierta, si la hay.
 * - POST desde la web de marca (burbuja de apps/web): sin token, pero solo desde su origen
 *   (ZEMENT_WEB_ORIGINS, lo guarda setup-commerce.php) y con {channel: 'web', page?: 'system'}.
 *   El token de la tienda tampoco es secreto para un visitante (va en la página): lo que frena el
 *   abuso son los límites del asistente por IP y al día.
 * - «products»: productos de la tienda que nombra la respuesta ({key, name}), para enlazarlos.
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
        $web = $this->webOrigin();
        if ($web !== null) {
            header('Access-Control-Allow-Origin: ' . $web);
            header('Vary: Origin');
        }
        $assistant = new ZementAssistant($this->context);
        if (!$assistant->enabled()) {
            $this->json(['error' => $this->error('assistantError', $iso)], 404);
        }

        $input = json_decode((string) file_get_contents('php://input'), true);
        $fromWeb = $web !== null && is_array($input) && ($input['channel'] ?? null) === 'web';
        if (!is_array($input) || !is_array($input['messages'] ?? null) || (!$fromWeb && ($input['token'] ?? '') !== Tools::getToken(false))) {
            $this->json(['error' => $this->error('assistantError', $iso)], 400);
        }

        $note = $fromWeb ? $this->webNote(($input['page'] ?? null) === 'system') : $this->channelNote($input['product'] ?? null);
        try {
            $result = $assistant->reply($input['messages'], $iso, Tools::getRemoteAddr(), $note);
        } catch (ZementAssistantException $error) {
            $code = $error->getMessage();
            $this->json(['error' => $this->error($code, $iso), 'code' => $code], $code === 'assistantLimit' ? 429 : 422);
        }

        $this->json($result + ['products' => $this->mentionedProducts($result['reply'])]);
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

    /** Origen de la web de marca si la petición viene de ella; null si no. */
    private function webOrigin(): ?string
    {
        $origin = rtrim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''), '/');
        $allowed = array_filter(array_map('trim', explode(',', (string) Configuration::get('ZEMENT_WEB_ORIGINS'))));

        return $origin !== '' && in_array($origin, $allowed, true) ? $origin : null;
    }

    /**
     * Nota para el modelo en la web de marca: el visitante aún está conociendo los sistemas.
     * Se le orienta por sistema y capas y se le lleva a la tienda (botones bajo el chat).
     */
    private function webNote(bool $systemPage): string
    {
        $note = 'Channel: the chat window of the Zement brand website, where visitors discover the microcement systems before buying. '
            . 'Think in systems: work out where it goes (floor, wall, wet area, outdoors), the substrate and the look they want, then recommend the complete Zement system with its layers in order (preparation and primer, base coats, finish coats, varnish) and name each product. '
            . 'When you recommend products, end with one short line inviting them to buy in the online shop or to plan the full shopping list with the shop\'s project calculator. Buttons for the shop, the calculator and each product you name appear under your reply, so do not write URLs. '
            . 'The team cannot write back in this chat: after hand_off ask the customer to email or phone the team; buttons with the email and phone appear under your reply, so do not list the contact details yourself.';
        if ($systemPage) {
            $note .= "\nThe visitor is reading the page of the Zement microcement system.";
        }

        return $note;
    }

    /**
     * Productos activos de la tienda que la respuesta nombra, en el orden en que aparecen (como
     * mucho 4), con su clave estable (/z/p/<clave>) y el nombre en el idioma de la petición.
     *
     * @return list<array{key: string, name: string}>
     */
    private function mentionedProducts(string $reply): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT pl.name, es.link_rewrite AS `key`
            FROM `' . _DB_PREFIX_ . 'product_shop` ps
            JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.id_product = ps.id_product AND pl.id_shop = ps.id_shop AND pl.id_lang = ' . (int) $this->context->language->id . '
            JOIN `' . _DB_PREFIX_ . 'product_lang` es ON es.id_product = ps.id_product AND es.id_shop = ps.id_shop AND es.id_lang = ' . (int) Language::getIdByIso('es') . '
            WHERE ps.id_shop = ' . (int) $this->context->shop->id . ' AND ps.active = 1'
        ) ?: [];
        // Nombres largos primero: «Basis Grob 0,6 Aqua Mix» antes que «Basis…». Coma o punto da igual.
        usort($rows, static fn (array $a, array $b): int => mb_strlen($b['name']) <=> mb_strlen($a['name']));
        $text = mb_strtolower(str_replace(',', '.', $reply));
        $found = [];
        foreach ($rows as $row) {
            $name = mb_strtolower(str_replace(',', '.', (string) $row['name']));
            $variants = array_unique([$name, (string) preg_replace('/^zement\s+/u', '', $name)]);
            foreach ($variants as $variant) {
                $at = mb_strlen($variant) >= 4 ? mb_strpos($text, $variant) : false;
                if ($at !== false) {
                    // Se tapa para que un nombre más corto contenido en él no cuente otra vez.
                    $text = mb_substr($text, 0, $at) . str_repeat('·', mb_strlen($variant)) . mb_substr($text, $at + mb_strlen($variant));
                    $found[$at] = ['key' => (string) $row['key'], 'name' => (string) $row['name']];
                    break;
                }
            }
        }
        ksort($found);

        return array_slice(array_values($found), 0, 4);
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
