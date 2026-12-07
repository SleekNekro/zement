<?php

/**
 * Fichas de la lista de la calculadora (views/js/planner.js): GET ?products=1,2,3 descarga un ZIP
 * con las fichas en el idioma de la página; POST JSON {token, products, email} las envía por correo
 * (ZementSheetMail::sendProject, con el mismo límite que «Enviar por correo» de una ficha).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementSheetMail.php';
require_once __DIR__ . '/../../ZementPlannerStrings.php';

class ZementCommerceSheetsModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $mail = new ZementSheetMail($this->context);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->send($mail);
        }

        $ids = array_map('intval', explode(',', (string) Tools::getValue('products')));
        $sheets = $mail->projectSheets($ids);
        if ($sheets === [] || !class_exists('ZipArchive')) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo ZementPlannerStrings::forLanguage($this->context->language->iso_code)['sheetsError'];
            exit;
        }

        $path = tempnam(sys_get_temp_dir(), 'zm-sheets');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $names = [];
        foreach ($sheets as $sheet) {
            $name = $sheet['file_name'];
            if (isset($names[$name])) {
                continue;
            }
            $names[$name] = true;
            $zip->addFile(_PS_DOWNLOAD_DIR_ . $sheet['file'], $name);
        }
        $zip->close();

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="zement-fichas.zip"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
        unlink($path);
        exit;
    }

    private function send(ZementSheetMail $mail): never
    {
        $strings = ZementPlannerStrings::forLanguage($this->context->language->iso_code);
        $input = json_decode((string) file_get_contents('php://input'), true);
        $result = 'error';
        $email = '';
        if (is_array($input) && ($input['token'] ?? '') === Tools::getToken(false) && is_array($input['products'] ?? null)) {
            $email = trim((string) ($input['email'] ?? ''));
            try {
                $back = $this->context->link->getModuleLink($this->module->name, 'planner');
                $result = $mail->sendProject(array_map('intval', $input['products']), $email, $back);
            } catch (Throwable $error) {
                PrestaShopLogger::addLog('Fichas de la calculadora por correo: ' . $error->getMessage(), 2, null, 'ZementSheetMail');
            }
        }

        $key = ['sent' => 'sheetsSent', 'invalid' => 'sheetsInvalid', 'limit' => 'sheetsLimit'][$result] ?? 'sheetsError';
        http_response_code($result === 'sent' ? 200 : ($result === 'error' ? 500 : 422));
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'result' => $result,
            'message' => str_replace('%s', $email, $strings[$key]),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
