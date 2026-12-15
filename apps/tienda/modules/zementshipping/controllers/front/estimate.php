<?php

/**
 * Carrito → «Calcula el porte»: guarda en la cookie el país y el CP que pone el cliente (los usa
 * ZementShipping::destination mientras no haya dirección) y vuelve al carrito, que ya enseña el
 * porte de ese destino. Formulario normal (funciona sin JavaScript), con el token de la tienda.
 */

declare(strict_types=1);

class ZementShippingEstimateModuleFrontController extends ModuleFrontController
{
    public function postProcess(): void
    {
        $back = $this->context->link->getPageLink('cart', null, null, ['action' => 'show']) . '#zm-ship-estimate';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || Tools::getValue('token') !== Tools::getToken(false)) {
            Tools::redirect($back);
        }

        $iso = strtoupper(trim((string) Tools::getValue('country')));
        $postcode = substr(trim((string) Tools::getValue('postcode')), 0, 12);
        $countryId = (int) Country::getByIso($iso, true);
        $cookie = $this->context->cookie;

        if ($countryId === 0) {
            Tools::redirect($back);
        }
        $country = new Country($countryId);
        if ($postcode === '' || ($country->need_zip_code && !$country->checkZipCode($postcode))) {
            $cookie->{ZementShipping::COOKIE_INVALID} = $iso;
        } else {
            $cookie->{ZementShipping::COOKIE_COUNTRY} = $iso;
            $cookie->{ZementShipping::COOKIE_POSTCODE} = strtoupper($postcode);
        }
        $cookie->write();

        Tools::redirect($back);
    }
}
