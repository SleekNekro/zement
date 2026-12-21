<?php

/**
 * Observaciones de una zona de la calculadora, o la descripción de su acabado con `mode: finish`
 * (POST desde views/js/planner.js, con el token de la tienda): devuelve en JSON los avisos y
 * cambios que propone ZementZoneReview.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementZoneReview.php';
require_once __DIR__ . '/../../ZementPlannerStrings.php';

class ZementCommerceZoneReviewModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $strings = ZementPlannerStrings::forLanguage($this->context->language->iso_code);
        $reviews = new ZementZoneReview($this->context);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$reviews->enabled()) {
            $this->json(['error' => $strings['reviewError']], 404);
        }

        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input) || ($input['token'] ?? '') !== Tools::getToken(false) || !is_string($input['notes'] ?? null) || !is_array($input['zone'] ?? null)) {
            $this->json(['error' => $strings['reviewError']], 400);
        }

        try {
            $result = $reviews->review($input['notes'], $input['zone'], ($input['mode'] ?? '') === 'finish' ? 'finish' : 'notes');
        } catch (ZementZoneReviewException $error) {
            $code = $error->getMessage();
            $this->json(['error' => $strings[$code] ?? $strings['reviewError'], 'code' => $code], $code === 'reviewLimit' ? 429 : 422);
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
