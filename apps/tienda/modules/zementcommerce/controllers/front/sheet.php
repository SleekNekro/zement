<?php

/**
 * «Enviar por correo» de la ficha técnica y la hoja de seguridad (ZementSheetMail): los documentos
 * marcados (id_attachment[]) en un solo correo. Con JavaScript
 * (views/js/sheet-share.js) responde en JSON; sin él, vuelve a la ficha del producto con el
 * resultado (?zm_sheet=…), que muestra el gancho displayZementSheetShare.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementSheetMail.php';

class ZementCommerceSheetModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $strings = ZementSheetMail::strings($this->context->language->iso_code);
        $json = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $chosen = Tools::getValue('id_attachment');
        $ids = array_values(array_map('intval', is_array($chosen) ? $chosen : [$chosen]));
        $idAttachment = $ids[0] ?? 0;
        $email = trim((string) Tools::getValue('email'));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || Tools::getValue('token') !== Tools::getToken(false)) {
            $result = 'error';
        } else {
            try {
                $result = (new ZementSheetMail($this->context))->sendDocuments($ids, $email);
            } catch (Throwable $error) {
                PrestaShopLogger::addLog('Ficha por correo: ' . $error->getMessage(), 2, null, 'ZementSheetMail', $idAttachment);
                $result = 'error';
            }
        }

        $message = in_array($result, ['sent', 'sentMany'], true)
            ? str_replace('%s', $email, $strings[$result])
            : $strings[$result];
        $ok = in_array($result, ['sent', 'sentMany'], true);

        if ($json) {
            http_response_code($ok ? 200 : ($result === 'error' ? 500 : 422));
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['result' => $result, 'message' => $message], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $productId = (int) Db::getInstance()->getValue(
            'SELECT id_product FROM `' . _DB_PREFIX_ . 'product_attachment` WHERE id_attachment = ' . $idAttachment
        );
        $back = $productId > 0
            ? $this->context->link->getProductLink($productId)
            : $this->context->link->getPageLink('index');
        Tools::redirect($back . (str_contains($back, '?') ? '&' : '?') . 'zm_sheet=' . $result . '#zm-sheet-share');
    }
}
