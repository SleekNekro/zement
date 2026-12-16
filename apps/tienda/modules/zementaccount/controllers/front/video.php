<?php

/**
 * Entrega un vídeo (o su portada) a un cliente con acceso, por rangos (ZementAccountStorage).
 * Sin sesión o sin acceso: 403. El fichero no tiene dirección pública.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../zementaccount.php';

class ZementAccountVideoModuleFrontController extends ModuleFrontController
{
    public function init(): void
    {
        parent::init();

        $customer = $this->context->customer;
        if (!$customer->isLogged() || $customer->isGuest() || !ZementAccountAccess::hasAccess((int) $customer->id)) {
            $this->deny(403);
        }

        $video = new ZementAccountVideo((int) Tools::getValue('id'));
        if (!Validate::isLoadedObject($video) || !$video->active) {
            $this->deny(404);
        }

        $isPoster = (bool) Tools::getValue('poster');
        $file = $isPoster ? (string) $video->poster : (string) $video->file;
        $path = ZementAccountStorage::path($file);
        if ($path === null) {
            $this->deny(404);
        }
        $mime = $isPoster
            ? (string) array_search(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ZementAccountStorage::IMAGE_TYPES, true)
            : (string) $video->mime;

        ZementAccountStorage::stream($path, $mime ?: 'application/octet-stream');
    }

    private function deny(int $code): never
    {
        http_response_code($code);
        header('Cache-Control: no-store');
        exit;
    }
}
