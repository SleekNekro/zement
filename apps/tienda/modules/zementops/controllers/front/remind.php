<?php

/**
 * Enlace para la tarea programada del hosting: lanza el recordatorio diario de pedidos en marcha.
 *
 * Sin usuario: la clave del enlace (ZementOpsReminders::cronKey) sale de la clave secreta de la
 * tienda. No muestra datos de pedidos, solo qué ha pasado.
 */

declare(strict_types=1);

class ZementOpsRemindModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $auth = false;

    /** @var bool */
    public $ajax = true;

    public function initContent(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        if (!hash_equals(ZementOpsReminders::cronKey(), (string) Tools::getValue('k'))) {
            http_response_code(404);
            exit('No encontrado.');
        }
        exit(ZementOpsReminders::runIfDue());
    }
}
