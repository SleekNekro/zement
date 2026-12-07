<?php

/**
 * Canal de WhatsApp del asistente (WhatsApp Business Platform, Cloud API de Meta).
 *
 * - Meta manda cada mensaje recibido al webhook (controllers/front/whatsapp.php) firmado con el
 *   secreto de la app; sin firma válida no se hace nada.
 * - La conversación de cada número se guarda 24 horas (la ventana en la que WhatsApp deja
 *   contestar libremente) en zm_zement_wa_message, con el número cifrado; pasado ese tiempo se
 *   borra. El asistente (ZementAssistant) recibe los últimos mensajes y contesta.
 * - Si el asistente pasa la conversación al equipo (precios, pedidos, incidencias…), se avisa por
 *   correo a la tienda con el número y el resumen, para contestar desde WhatsApp Business.
 * - Solo se leen mensajes de texto; a un audio, una foto u otro tipo se contesta que escriba.
 * - Ajustes en Módulos › Zement · Venta › Configurar (ID del número, token, secreto de la app,
 *   token de verificación). En modo desarrollo, ZEMENT_WA_GRAPH_URL cambia la API de Meta por
 *   otra (para probar sin enviar nada).
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementAssistant.php';

final class ZementWhatsApp
{
    public const TABLE = 'zement_wa_message';

    public const ENABLED = 'ZEMENT_WA_ENABLED';
    public const PHONE_ID = 'ZEMENT_WA_PHONE_ID';
    public const TOKEN = 'ZEMENT_WA_TOKEN';
    public const APP_SECRET = 'ZEMENT_WA_APP_SECRET';
    public const VERIFY_TOKEN = 'ZEMENT_WA_VERIFY_TOKEN';
    public const GRAPH_URL = 'ZEMENT_WA_GRAPH_URL';

    /** Versión de la Graph API de Meta: subirla cuando Meta anuncie el fin de esta. */
    private const GRAPH = 'https://graph.facebook.com/v23.0';
    private const KEEP_SECONDS = 86400;
    private const MAX_REPLY = 4000;

    /** Respuesta a lo que no es texto (en dos idiomas: aún no se sabe el del cliente). */
    private const ONLY_TEXT = "Solo puedo leer mensajes de texto: escríbeme tu pregunta, por favor.\nI can only read text messages: please type your question.";

    public function __construct(private readonly Context $context)
    {
    }

    public static function ensureTable(): void
    {
        Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_zement_wa_message` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `wa_message_id` VARCHAR(128) NULL,
                `contact` CHAR(64) NOT NULL,
                `role` ENUM(\'user\', \'assistant\') NOT NULL,
                `text` TEXT NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_zement_wa_message`),
                UNIQUE KEY `wa_message_id` (`wa_message_id`),
                KEY `contact` (`contact`, `date_add`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    /** Activado y con todos los datos de Meta. */
    public function enabled(): bool
    {
        foreach ([self::PHONE_ID, self::TOKEN, self::APP_SECRET, self::VERIFY_TOKEN] as $key) {
            if ($this->setting($key) === '') {
                return false;
            }
        }

        return (bool) Configuration::get(self::ENABLED);
    }

    /** Alta del webhook en Meta (GET): devuelve el reto si el token de verificación coincide. */
    public function verify(string $mode, string $token, string $challenge): ?string
    {
        $expected = $this->setting(self::VERIFY_TOKEN);
        if ($mode !== 'subscribe' || $expected === '' || !hash_equals($expected, $token)) {
            return null;
        }

        return $challenge;
    }

    /** Firma de Meta (cabecera X-Hub-Signature-256) del cuerpo tal cual llegó. */
    public function signatureValid(string $body, string $header): bool
    {
        $secret = $this->setting(self::APP_SECRET);
        if ($secret === '' || !str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $secret), substr($header, 7));
    }

    /**
     * Mensajes de un aviso de Meta: [{id, from, type, text}]. Los avisos de estado (entregado,
     * leído) no traen mensajes.
     *
     * @return list<array{id: string, from: string, type: string, text: string}>
     */
    public function messages(array $payload): array
    {
        $phoneId = $this->setting(self::PHONE_ID);
        $found = [];
        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);
                if (($change['field'] ?? '') !== 'messages' || (string) ($value['metadata']['phone_number_id'] ?? '') !== $phoneId) {
                    continue;
                }
                foreach ((array) ($value['messages'] ?? []) as $message) {
                    $id = (string) ($message['id'] ?? '');
                    $from = preg_replace('/\D/', '', (string) ($message['from'] ?? ''));
                    if ($id === '' || $from === '') {
                        continue;
                    }
                    $type = (string) ($message['type'] ?? '');
                    $found[] = [
                        'id' => $id,
                        'from' => $from,
                        'type' => $type,
                        'text' => $type === 'text' ? trim((string) ($message['text']['body'] ?? '')) : '',
                    ];
                }
            }
        }

        return $found;
    }

    /** Contesta un mensaje (una sola vez aunque Meta lo reenvíe). */
    public function handle(array $message): void
    {
        $this->purge();
        $contact = hash_hmac('sha256', $message['from'], _COOKIE_KEY_);
        if (!$this->store($message['id'], $contact, 'user', $message['text'] !== '' ? $message['text'] : '[' . $message['type'] . ']')) {
            return;
        }
        $this->markRead($message['id']);

        if ($message['type'] !== 'text' || $message['text'] === '') {
            $this->send($message['from'], self::ONLY_TEXT);

            return;
        }

        $errors = ZementAssistant::ERRORS['es'];
        $assistant = new ZementAssistant($this->context);
        try {
            if (!$assistant->enabled()) {
                throw new ZementAssistantException('assistantError');
            }
            $result = $assistant->reply($this->conversation($contact), 'es', 'wa:' . $message['from']);
        } catch (ZementAssistantException $error) {
            $text = $errors[$error->getMessage()] ?? $errors['assistantError'];
            $this->send($message['from'], str_replace('{email}', 'info@zement.es', $text));

            return;
        }

        $reply = mb_substr(self::whatsAppFormat($result['reply']), 0, self::MAX_REPLY);
        if ($this->send($message['from'], $reply)) {
            $this->store(null, $contact, 'assistant', $reply);
        }
        if ($result['handoff'] !== null) {
            $this->notifyTeam($message['from'], $result['handoff']);
        }
    }

    /**
     * Del Markdown del asistente al formato de WhatsApp: **negrita** → *negrita*, sin almohadillas
     * de título ni enlaces [texto](url) (WhatsApp enseña la URL tal cual).
     */
    public static function whatsAppFormat(string $text): string
    {
        $text = (string) preg_replace('/\*\*(.+?)\*\*/u', '*$1*', $text);
        $text = (string) preg_replace('/^#{1,6}\s+/mu', '', $text);

        return (string) preg_replace('/\[([^\]]+)\]\((https?:[^)\s]+)\)/u', '$1: $2', $text);
    }

    /** @return list<array{role: string, text: string}> */
    private function conversation(string $contact): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT role, text FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE contact = \'' . pSQL($contact) . '\'
            ORDER BY id_zement_wa_message DESC LIMIT ' . (int) ZementAssistant::MAX_MESSAGES
        ) ?: [];
        $conversation = [];
        foreach (array_reverse($rows) as $row) {
            // Lo que no era texto no se manda al asistente.
            if ($row['role'] === 'user' && preg_match('/^\[[a-z_]+\]$/', (string) $row['text'])) {
                continue;
            }
            $conversation[] = ['role' => (string) $row['role'], 'text' => (string) $row['text']];
        }

        return $conversation;
    }

    /** Guarda un mensaje; false si ese mensaje de Meta ya estaba (reenvío). */
    private function store(?string $waId, string $contact, string $role, string $text): bool
    {
        return (bool) Db::getInstance()->execute(
            'INSERT IGNORE INTO `' . _DB_PREFIX_ . self::TABLE . '` (wa_message_id, contact, role, text, date_add) VALUES ('
            . ($waId === null ? 'NULL' : '\'' . pSQL($waId) . '\'') . ', \'' . pSQL($contact) . '\', \'' . pSQL($role) . '\', \''
            . pSQL(mb_substr($text, 0, ZementAssistant::MAX_CHARS * 3), true) . '\', NOW())'
        ) && Db::getInstance()->Affected_Rows() > 0;
    }

    private function purge(): void
    {
        Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE date_add < DATE_SUB(NOW(), INTERVAL ' . self::KEEP_SECONDS . ' SECOND)'
        );
    }

    private function send(string $to, string $text): bool
    {
        return $this->graph([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $text],
        ]);
    }

    /** Marca el mensaje como leído (los dos tics azules) mientras el asistente contesta. */
    private function markRead(string $waId): void
    {
        $this->graph(['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => $waId]);
    }

    private function graph(array $body): bool
    {
        $base = _PS_MODE_DEV_ && $this->setting(self::GRAPH_URL) !== '' ? rtrim($this->setting(self::GRAPH_URL), '/') : self::GRAPH;
        $curl = curl_init($base . '/' . rawurlencode($this->setting(self::PHONE_ID)) . '/messages');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->setting(self::TOKEN),
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => (string) json_encode($body, JSON_UNESCAPED_UNICODE),
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($status >= 200 && $status < 300) {
            return true;
        }
        PrestaShopLogger::addLog(
            'WhatsApp: la API de Meta respondió ' . $status . ' ' . mb_substr($error !== '' ? $error : (string) $response, 0, 400),
            3,
            null,
            'ZementWhatsApp'
        );

        return false;
    }

    /** @param array{reason: string, summary: string} $handoff */
    private function notifyTeam(string $phone, array $handoff): void
    {
        $idLang = (int) (Language::getIdByIso('es') ?: Configuration::get('PS_LANG_DEFAULT'));
        $shopEmail = (string) Configuration::get('PS_SHOP_EMAIL');
        $esc = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        try {
            Mail::send(
                $idLang,
                'zement_handoff',
                'WhatsApp: un cliente necesita al equipo (+' . $phone . ')',
                [
                    '{phone}' => $esc('+' . $phone),
                    '{phone_link}' => $esc('https://wa.me/' . $phone),
                    '{reason}' => $esc($handoff['reason']),
                    '{summary}' => $esc($handoff['summary']),
                ],
                $shopEmail,
                null,
                null,
                null,
                null,
                null,
                __DIR__ . '/mails/'
            );
        } catch (Throwable $error) {
            PrestaShopLogger::addLog('WhatsApp: no se pudo avisar al equipo: ' . $error->getMessage(), 3, null, 'ZementWhatsApp');
        }
    }

    private function setting(string $key): string
    {
        return trim((string) Configuration::get($key));
    }
}
