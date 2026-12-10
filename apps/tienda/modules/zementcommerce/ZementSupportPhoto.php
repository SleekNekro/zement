<?php

/**
 * «Sube una foto del soporte» en la calculadora: Claude mira la foto y propone el tipo de
 * soporte (azulejo, mortero u hormigón, soporte débil, placa o tablero), el tipo de zona si no es
 * la elegida (suelo, pared, baño, exterior, fachada, piscina) y avisa si ve humedad o fisuras. El
 * cliente confirma la propuesta en el formulario.
 *
 * - La foto no se guarda: llega en la petición, se manda a la API de Claude y se descarta.
 * - Sin clave de API (ZEMENT_ANTHROPIC_API_KEY, en Módulos › Zement · Venta › Configurar) o sin
 *   el SDK instalado (vendor/, con composer install), la calculadora no ofrece la foto.
 * - Límites: unas pocas fotos por visitante y hora, y un máximo diario para toda la tienda.
 * - Pruebas sin clave: con el modo desarrollo de PrestaShop, ZEMENT_PHOTO_MOCK = tile, mineral,
 *   weak, board, damp, cracks, unclear o error devuelve esa respuesta simulada.
 */

declare(strict_types=1);

final class ZementSupportPhotoException extends RuntimeException
{
}

final class ZementSupportPhoto
{
    public const KEY_SETTING = 'ZEMENT_ANTHROPIC_API_KEY';
    public const MOCK_SETTING = 'ZEMENT_PHOTO_MOCK';
    public const MOCKS = ['tile', 'mineral', 'weak', 'board', 'damp', 'cracks', 'zone', 'unclear', 'error'];

    /** Lado mayor de la foto que manda el navegador (la API no aprovecha más). */
    public const MAX_SIDE = 1568;
    private const MAX_BYTES = 3 * 1024 * 1024;
    private const MODEL = 'claude-opus-5-5';
    private const PER_HOUR = 8;
    private const PER_DAY = 300;

    /** Soportes que puede proponer la foto (los de la calculadora salvo «no lo sé»). */
    private const SUPPORTS = ['tile', 'mineral', 'weak', 'board'];

    private const LANGUAGES = [
        'es' => 'Spanish (informal «tú»)',
        'en' => 'English',
        'de' => 'German (informal «du»)',
        'fr' => 'French (formal «vous»)',
        'it' => 'Italian (informal «tu»)',
        'pl' => 'Polish (informal)',
        'no' => 'Norwegian Bokmål',
        'fi' => 'Finnish',
    ];

    private const ZONES = [
        'floor' => 'an interior floor',
        'wall' => 'an interior wall',
        'bath-wall' => 'a bathroom or shower wall',
        'bath-floor' => 'a bathroom or shower floor',
        'floor-out' => 'an exterior floor or terrace',
        'facade' => 'a façade',
        'stairs' => 'a staircase',
        'worktop' => 'a worktop, washbasin or piece of furniture',
        'garage' => 'a garage floor',
        'pool' => 'a swimming pool',
    ];

    private const SYSTEM = <<<'TXT'
        You help customers of a microcement shop identify the substrate they want to cover, from one photo they took.
        Classify what the photo shows into exactly one substrate type:
        - "tile": ceramic or porcelain tiles, marble, terrazzo, or other glazed or polished hard surfaces with joints.
        - "mineral": sound cement mortar, concrete, render or plaster that looks firm, even and intact.
        - "weak": mortar, concrete or render that crumbles, flakes, is dusty, has hollow or patched areas, or shows fine stable cracks.
        - "board": plasterboard (drywall), gypsum board, wood, OSB, chipboard or other panels.
        - "unclear": the photo does not show a surface clearly enough to tell (too far, too dark, blurred, covered, painted so the base cannot be seen, or not a building surface at all).
        Also report two flags, true only when you can see clear evidence in the photo:
        - "damp": damp stains, tide marks, mould, efflorescence (white salts), peeling caused by moisture, or standing water.
        - "cracks": visible cracks in the substrate (not tile joints).
        Also say what kind of zone the photo shows, in "zone":
        - "floor": an interior floor (not a bathroom); "wall": an interior wall (not a bathroom); "bath-wall": a bathroom or shower wall; "bath-floor": a bathroom floor or shower tray area; "floor-out": an exterior floor, terrace or balcony; "facade": an exterior wall of a building; "stairs": a staircase; "worktop": a kitchen worktop, washbasin or piece of furniture; "garage": a garage floor; "pool": a swimming pool.
        - "unclear": you cannot tell the kind of zone from the photo (a close-up of the surface usually is "unclear").
        Choose "confidence": "high" when the type is evident, "medium" when it is likely, "low" when you are guessing.
        Write "note" for the customer: one or two short sentences saying what you see that led to your answer, in the language you are asked for. Do not recommend products or give instructions.
        TXT;

    public function __construct(private readonly Context $context)
    {
    }

    /** La calculadora ofrece la foto: hay clave y SDK, o una respuesta simulada en desarrollo. */
    public function enabled(): bool
    {
        if ($this->mock() !== null) {
            return true;
        }

        return $this->apiKey() !== '' && is_file(__DIR__ . '/vendor/autoload.php');
    }

    /**
     * Analiza la foto (base64 de un JPEG, PNG o WebP) y devuelve la propuesta para el formulario.
     *
     * @return array{suggestion: string|null, zone: string|null, damp: bool, cracks: bool, confidence: string, note: string}
     *
     * @throws ZementSupportPhotoException photoInvalid, photoLimit o photoError
     */
    public function analyse(string $base64, string $zoneType): array
    {
        $image = base64_decode($base64, true);
        if ($image === false || $image === '' || strlen($image) > self::MAX_BYTES) {
            throw new ZementSupportPhotoException('photoInvalid');
        }
        $size = @getimagesizefromstring($image);
        $mediaType = is_array($size) ? (string) $size['mime'] : '';
        if (!in_array($mediaType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new ZementSupportPhotoException('photoInvalid');
        }
        // La foto ya no hace falta: solo viaja el base64 recibido.
        unset($image);

        $this->countRequest();

        $mock = $this->mock();
        $answer = $mock !== null ? $this->mockAnswer($mock) : $this->ask($base64, $mediaType, $zoneType);

        return $this->proposal($answer, $zoneType);
    }

    /**
     * @return array{support: string, zone: string, damp: bool, cracks: bool, confidence: string, note: string}
     */
    private function ask(string $base64, string $mediaType, string $zoneType): array
    {
        require_once __DIR__ . '/vendor/autoload.php';

        $iso = (string) $this->context->language->iso_code;
        $language = self::LANGUAGES[$iso] ?? self::LANGUAGES['en'];
        $zone = self::ZONES[$zoneType] ?? 'a floor or wall';

        $client = new Anthropic\Client(
            apiKey: $this->apiKey(),
            requestOptions: ['timeout' => 45.0, 'maxRetries' => 1],
        );

        try {
            $message = $client->beta->messages->create(
                model: self::MODEL,
                maxTokens: 4096,
                system: self::SYSTEM,
                messages: [[
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'image',
                            'source' => ['type' => 'base64', 'mediaType' => $mediaType, 'data' => $base64],
                        ],
                        [
                            'type' => 'text',
                            'text' => "The customer wants to apply microcement on {$zone} (the zone they selected; say in \"zone\" what the photo actually shows). Classify the substrate in this photo. Write the note in {$language}.",
                        ],
                    ],
                ]],
                outputConfig: [
                    'effort' => 'low',
                    'format' => ['type' => 'json_schema', 'schema' => self::schema()],
                ],
                // Si el modelo declina por política, la API reintenta con el modelo de respaldo.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (Anthropic\Core\Exceptions\RateLimitException | Anthropic\Core\Exceptions\OverloadedException $error) {
            $this->log('API ocupada: ' . $error->getMessage());
            throw new ZementSupportPhotoException('photoError');
        } catch (Anthropic\Core\Exceptions\AuthenticationException | Anthropic\Core\Exceptions\PermissionDeniedException $error) {
            $this->log('Clave de API rechazada: ' . $error->getMessage(), 3);
            throw new ZementSupportPhotoException('photoError');
        } catch (Anthropic\Core\Exceptions\APIStatusException $error) {
            $this->log('Error de la API: ' . $error->getMessage());
            throw new ZementSupportPhotoException('photoError');
        } catch (Anthropic\Core\Exceptions\APIConnectionException $error) {
            $this->log('Sin conexión con la API: ' . $error->getMessage());
            throw new ZementSupportPhotoException('photoError');
        }

        if ($message->stopReason !== 'end_turn') {
            $this->log('Respuesta sin terminar: ' . (string) $message->stopReason);
            throw new ZementSupportPhotoException('photoError');
        }

        foreach ($message->content as $block) {
            if ($block->type !== 'text') {
                continue;
            }
            $data = json_decode($block->text, true);
            if (is_array($data) && isset($data['support'], $data['zone'], $data['damp'], $data['cracks'], $data['confidence'], $data['note'])) {
                return [
                    'support' => (string) $data['support'],
                    'zone' => (string) $data['zone'],
                    'damp' => (bool) $data['damp'],
                    'cracks' => (bool) $data['cracks'],
                    'confidence' => (string) $data['confidence'],
                    'note' => (string) $data['note'],
                ];
            }
        }

        $this->log('Respuesta sin el formato pedido.');
        throw new ZementSupportPhotoException('photoError');
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'support' => ['type' => 'string', 'enum' => [...self::SUPPORTS, 'unclear']],
                'zone' => ['type' => 'string', 'enum' => [...array_keys(self::ZONES), 'unclear']],
                'damp' => ['type' => 'boolean'],
                'cracks' => ['type' => 'boolean'],
                'confidence' => ['type' => 'string', 'enum' => ['high', 'medium', 'low']],
                'note' => ['type' => 'string'],
            ],
            'required' => ['support', 'zone', 'damp', 'cracks', 'confidence', 'note'],
            'additionalProperties' => false,
        ];
    }

    /**
     * Humedad, fisuras o placa: «revisión técnica» (la calculadora no da el sistema sin verlo).
     * Si no se distingue el soporte, no se propone nada. La zona solo se propone si se ve y no es
     * la que eligió el cliente.
     *
     * @param array{support: string, zone: string, damp: bool, cracks: bool, confidence: string, note: string} $answer
     *
     * @return array{suggestion: string|null, zone: string|null, damp: bool, cracks: bool, confidence: string, note: string}
     */
    private function proposal(array $answer, string $zoneType): array
    {
        $zone = isset(self::ZONES[$answer['zone']]) && $answer['zone'] !== $zoneType && $answer['confidence'] !== 'low' ? $answer['zone'] : null;
        $support = $answer['support'];
        $suggestion = in_array($support, self::SUPPORTS, true) && $answer['confidence'] !== 'low' ? $support : null;
        if ($answer['damp'] || $answer['cracks']) {
            $suggestion = 'unknown';
        }

        return [
            'suggestion' => $suggestion,
            'zone' => $zone,
            'damp' => $answer['damp'],
            'cracks' => $answer['cracks'],
            'confidence' => $answer['confidence'],
            'note' => mb_substr(trim($answer['note']), 0, 400),
        ];
    }

    /**
     * Cuenta la petición: como mucho PER_HOUR por visitante (IP) y hora, y PER_DAY al día en
     * total. Se guarda en la caché de PrestaShop con la IP cifrada.
     *
     * @throws ZementSupportPhotoException photoLimit
     */
    private function countRequest(): void
    {
        $dir = _PS_CACHE_DIR_ . 'zementcommerce';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        $handle = fopen($dir . '/photo-limits.json', 'c+');
        if ($handle === false) {
            return;
        }

        try {
            flock($handle, LOCK_EX);
            $data = json_decode((string) stream_get_contents($handle), true);
            $now = time();
            $day = date('Y-m-d', $now);
            if (!is_array($data) || ($data['day'] ?? '') !== $day) {
                $data = ['day' => $day, 'total' => 0, 'visitors' => []];
            }
            $visitor = hash_hmac('sha256', Tools::getRemoteAddr(), _COOKIE_KEY_);
            $recent = array_values(array_filter(
                (array) ($data['visitors'][$visitor] ?? []),
                static fn ($time): bool => is_int($time) && $time > $now - 3600,
            ));
            if (count($recent) >= self::PER_HOUR || (int) $data['total'] >= self::PER_DAY) {
                throw new ZementSupportPhotoException('photoLimit');
            }
            $recent[] = $now;
            $data['visitors'][$visitor] = $recent;
            $data['total'] = (int) $data['total'] + 1;
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($data));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function apiKey(): string
    {
        return trim((string) Configuration::get(self::KEY_SETTING));
    }

    private function mock(): ?string
    {
        if (!_PS_MODE_DEV_) {
            return null;
        }
        $mock = (string) Configuration::get(self::MOCK_SETTING);

        return in_array($mock, self::MOCKS, true) ? $mock : null;
    }

    /**
     * @return array{support: string, zone: string, damp: bool, cracks: bool, confidence: string, note: string}
     */
    private function mockAnswer(string $mock): array
    {
        if ($mock === 'error') {
            throw new ZementSupportPhotoException('photoError');
        }
        $flags = in_array($mock, ['damp', 'cracks'], true);

        return [
            'support' => match (true) {
                $flags => 'mineral',
                $mock === 'zone' => 'tile',
                default => $mock,
            },
            'zone' => $mock === 'zone' ? 'bath-wall' : 'unclear',
            'damp' => $mock === 'damp',
            'cracks' => $mock === 'cracks',
            'confidence' => $mock === 'unclear' ? 'low' : 'high',
            'note' => 'Respuesta simulada (' . $mock . '): no se ha mandado la foto a la API.',
        ];
    }

    private function log(string $message, int $severity = 2): void
    {
        PrestaShopLogger::addLog('Foto del soporte: ' . mb_substr($message, 0, 500), $severity, null, 'ZementSupportPhoto');
    }
}
