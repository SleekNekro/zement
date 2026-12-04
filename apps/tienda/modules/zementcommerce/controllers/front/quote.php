<?php

/**
 * Presupuestos de la calculadora (/presupuesto), con ZementQuote:
 *
 * - POST (desde views/js/planner.js, con el token de la tienda): crea el presupuesto, lo envía
 *   por correo si hay dirección y devuelve su número y los enlaces en JSON.
 * - GET ?q=<enlace secreto>: el PDF (&download=1 para descargarlo); &cart=1 pone los
 *   materiales en el carrito y lleva a él.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementQuote.php';

class ZementCommerceQuoteModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $quotes = new ZementQuote($this->context);

        if (Tools::getIsset('q')) {
            $quote = $quotes->find((string) Tools::getValue('q'));
            if ($quote === null) {
                Tools::redirect($this->context->link->getModuleLink($this->module->name, 'planner'));
            }
            if (Tools::getValue('cart')) {
                $quotes->addToCart($quote);
                Tools::redirect($this->context->link->getPageLink('cart', null, null, ['action' => 'show']));
            }
            $this->sendPdf($quotes->pdf($quote), $quotes->pdfName($quote), (bool) Tools::getValue('download'));
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Tools::redirect($this->context->link->getModuleLink($this->module->name, 'planner'));
        }

        $strings = $quotes->strings();
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input) || ($input['token'] ?? '') !== Tools::getToken(false)) {
            $this->json(['error' => $strings['quoteError']], 400);
        }

        try {
            $quote = $quotes->create($input);
        } catch (ZementQuoteException $error) {
            $this->json(['error' => $strings[$error->getMessage()] ?? $strings['quoteError']], 422);
        }

        $emailed = false;
        if ($quote['email'] !== '' && !empty($input['send'])) {
            try {
                $emailed = $quotes->send($quote, $quotes->pdf($quote));
            } catch (Throwable $error) {
                PrestaShopLogger::addLog('Presupuesto ' . $quote['reference'] . ': ' . $error->getMessage(), 2, null, 'ZementQuote', (int) $quote['id_zement_quote']);
            }
        }

        $this->json([
            'reference' => $quote['reference'],
            'pdfUrl' => $quotes->link($quote),
            'downloadUrl' => $quotes->link($quote, 'download'),
            'cartUrl' => $quotes->link($quote, 'cart'),
            'emailed' => $emailed,
            'email' => $quote['email'],
        ]);
    }

    private function sendPdf(string $pdf, string $name, bool $download): never
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $name . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex');
        echo $pdf;
        exit;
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
