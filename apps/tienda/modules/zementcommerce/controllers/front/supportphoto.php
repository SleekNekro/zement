<?php

/**
 * Foto del soporte de la calculadora (POST desde views/js/planner.js, con el token de la
 * tienda): devuelve en JSON el soporte que propone ZementSupportPhoto. La foto no se guarda.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementSupportPhoto.php';
require_once __DIR__ . '/../../ZementPlannerStrings.php';

class ZementCommerceSupportPhotoModuleFrontController extends ModuleFrontController
{
    private const ZONES = ['floor', 'wall', 'bath-wall', 'bath-floor', 'floor-out', 'facade'];

    public function postProcess(): void
    {
        $strings = ZementPlannerStrings::forLanguage($this->context->language->iso_code);
        $photos = new ZementSupportPhoto($this->context);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$photos->enabled()) {
            $this->json(['error' => $strings['photoError']], 404);
        }

        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input) || ($input['token'] ?? '') !== Tools::getToken(false) || !is_string($input['image'] ?? null)) {
            $this->json(['error' => $strings['photoError']], 400);
        }
        $zone = in_array($input['zone'] ?? '', self::ZONES, true) ? (string) $input['zone'] : 'floor';

        try {
            $result = $photos->analyse($input['image'], $zone);
        } catch (ZementSupportPhotoException $error) {
            $code = $error->getMessage();
            $this->json(['error' => $strings[$code] ?? $strings['photoError'], 'code' => $code], $code === 'photoLimit' ? 429 : 422);
        }

        $this->json($result);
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
