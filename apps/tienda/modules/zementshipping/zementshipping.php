<?php

/**
 * Portes de Zement (transportista «Paquetería»; el palé no se vende en la tienda: su precio lo
 * envían los comerciales; la recogida en fábrica no es una opción de envío: el carrito y la caja
 * invitan a escribir para acordarla):
 *
 * - Las tarifas están en data/shipping.json (sacadas de la hoja de portes de Zement) y las calcula
 *   ZementShippingRates: bultos de paquetería por peso de cada envase.
 * - Cada transportista tiene un tramo de peso sin precio en sus zonas para que PrestaShop lo
 *   ofrezca; el importe real lo pone este módulo. Si no hay tarifa para el destino, el
 *   transportista no aparece y la caja no deja seguir (el cliente pide presupuesto).
 * - En el carrito, sin dirección todavía, el cliente puede poner país y CP
 *   (controllers/front/estimate.php); se guardan en la cookie y el porte se calcula con ellos.
 * - Transportistas, zonas, impuestos y pesos de los envases: config/scripts/setup-shipping.php
 *   (pnpm tienda:shipping), que guarda la referencia de cada uno en ZEMENTSHIPPING_CARRIERS.
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/ZementShippingRates.php';
require_once __DIR__ . '/ZementShippingStrings.php';

class ZementShipping extends CarrierModule
{
    /** Clave de cada servicio en ZEMENTSHIPPING_CARRIERS (servicio → id_reference del transportista). */
    public const PARCEL = 'parcel';

    public const HOOKS = ['actionFilterDeliveryOptionList', 'actionPresentCart', 'displayBeforeCarrier', 'displayZementShippingEstimate'];

    /** Campos de la cookie con el destino que el cliente pone en el carrito (sin dirección aún). */
    public const COOKIE_COUNTRY = 'zmShipCountry';
    public const COOKIE_POSTCODE = 'zmShipPostcode';
    public const COOKIE_INVALID = 'zmShipInvalid';

    /** @var int lo rellena PrestaShop con el transportista que está calculando */
    public $id_carrier;

    private ?ZementShippingRates $rates = null;

    public function __construct()
    {
        $this->name = 'zementshipping';
        $this->tab = 'shipping_logistics';
        $this->version = '0.1.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Zement · Portes';
        $this->description = 'Portes de paquetería por bultos y destino, con las tarifas de Zement.';
    }

    public function install(): bool
    {
        return parent::install() && $this->registerHook(self::HOOKS);
    }

    /**
     * Nombre de cada transportista de Zement en el idioma del cliente (PrestaShop lo guarda solo
     * en español).
     *
     * @param array{delivery_option_list: array<int, array<string, array<string, mixed>>>} $params
     */
    public function hookActionFilterDeliveryOptionList(array $params): void
    {
        $services = array_flip(array_map('intval', $this->carrierReferences()));
        $iso = (string) $this->context->language->iso_code;

        foreach ($params['delivery_option_list'] as &$options) {
            foreach ($options as &$option) {
                foreach ($option['carrier_list'] ?? [] as $entry) {
                    $carrier = $entry['instance'] ?? null;
                    $service = $carrier instanceof Carrier ? ($services[(int) $carrier->id_reference] ?? null) : null;
                    $names = ZementShippingStrings::CARRIERS[$service]['name'] ?? null;
                    if ($names !== null) {
                        $carrier->name = $names[$iso] ?? $names['en'];
                    }
                }
            }
        }
    }

    /**
     * @param Cart $params
     * @param float $shipping_cost
     *
     * @return float|false
     */
    public function getOrderShippingCost($params, $shipping_cost)
    {
        return $this->getPackageShippingCost($params, $shipping_cost, $params->getProducts());
    }

    /**
     * @param Cart $params
     *
     * @return float|false
     */
    public function getOrderShippingCostExternal($params)
    {
        return $this->getOrderShippingCost($params, 0.0);
    }

    /**
     * Neto del porte para los productos del paquete, o false si el servicio no está disponible.
     *
     * @param list<array<string, mixed>> $products
     *
     * @return float|false
     */
    public function getPackageShippingCost(Cart $cart, float $shippingCost, array $products)
    {
        [$country, $postcode] = $this->destination($cart);
        $unitWeights = [];
        foreach ($products as $product) {
            if (!empty($product['is_virtual'])) {
                continue;
            }
            $weight = max(0.0, (float) $product['weight']);
            array_push($unitWeights, ...array_fill(0, (int) $product['cart_quantity'], $weight));
        }
        if ($country === '' || $unitWeights === []) {
            return false;
        }

        $net = $this->service() === self::PARCEL
            ? $this->rates()->parcelNet($country, $postcode, $unitWeights)
            : null;

        return $net ?? false;
    }

    /**
     * Resumen del carrito: sin destino todavía, el transporte dice «Se calcula en la caja» (no se
     * supone ninguno: decisión del 15/12/2026); con un destino sin tarifa de paquetería, «A
     * presupuesto». En los dos casos no hay transportista y PrestaShop pondría «Gratis».
     *
     * @param array{presentedCart: ArrayAccess<string, mixed>} $params
     */
    public function hookActionPresentCart(array $params): void
    {
        $cart = $this->context->cart;
        if (!$cart instanceof Cart || !$cart->nbProducts()) {
            return;
        }
        [$country, $postcode] = $this->destination($cart);
        $strings = ZementShippingStrings::estimate((string) $this->context->language->iso_code);
        if ($country === '') {
            $value = $strings['atCheckout'];
        } elseif ($this->rates()->parcelGroup($country, $postcode) === null) {
            $value = $strings['onQuote'];
        } else {
            return;
        }

        $presented = $params['presentedCart'];
        $subtotals = $presented['subtotals'];
        if (!is_array($subtotals) || !isset($subtotals['shipping'])) {
            return;
        }
        $subtotals['shipping']['value'] = $value;
        $presented['subtotals'] = $subtotals;
    }

    /**
     * Caja, paso de envío (encima de los transportistas): si la dirección no tiene tarifa de
     * paquetería, lo explica y ofrece pedir presupuesto; siempre, «¿Prefieres recogerlo en
     * fábrica? Escríbenos» (la recogida no es una opción de envío: se acuerda por correo).
     */
    public function hookDisplayBeforeCarrier(array $params): string
    {
        $cart = $params['cart'] ?? $this->context->cart;
        if (!$cart instanceof Cart || !$cart->nbProducts()) {
            return '';
        }
        $html = '';
        $address = $this->addressOf($cart);
        $country = $address === null ? '' : (string) Country::getIsoById((int) $address->id_country);
        if ($address !== null && $this->rates()->parcelGroup($country, (string) $address->postcode) === null) {
            $strings = ZementShippingStrings::estimate((string) $this->context->language->iso_code);
            $place = Country::getNameById((int) $this->context->language->id, (int) $address->id_country);
            $where = trim((string) $address->postcode) !== '' ? $address->postcode . ', ' . $place : (string) $place;
            $html .= '<p class="zm-ship-estimate__message zm-ship-estimate__message--quote zm-ship-estimate__message--checkout">'
                . htmlspecialchars(sprintf($strings['quote'], $where), ENT_QUOTES) . ' '
                . '<a href="' . htmlspecialchars($this->context->link->getPageLink('contact'), ENT_QUOTES) . '">'
                . htmlspecialchars($strings['quoteLink'], ENT_QUOTES) . '</a>.</p>';
        }

        return $html . $this->pickupNote($cart, 'checkout');
    }

    /**
     * «¿Prefieres recogerlo en nuestra fábrica…? Escríbenos y lo organizamos»: abre el formulario
     * de contacto con el pedido escrito (unidades, producto y envase) y un hueco para el día. En
     * una sola línea: la redirección canónica de PrestaShop no admite saltos de línea en la URL.
     */
    private function pickupNote(Cart $cart, string $place): string
    {
        $strings = ZementShippingStrings::estimate((string) $this->context->language->iso_code);
        $items = [];
        foreach ($cart->getProducts() as $product) {
            $items[] = (int) $product['cart_quantity'] . ' × ' . $product['name']
                . (!empty($product['attributes_small']) ? ' (' . $product['attributes_small'] . ')' : '');
        }
        $lines = [$strings['pickupRequest'], $strings['pickupOrder'] . ': ' . implode('; ', $items), $strings['pickupDate'] . ': '];
        $url = $this->context->link->getPageLink('contact') . '?message=' . rawurlencode(implode(' | ', $lines));

        return '<p class="zm-ship-pickup zm-ship-pickup--' . $place . '">'
            . htmlspecialchars($strings['pickupAsk'], ENT_QUOTES) . ' '
            . '<a href="' . htmlspecialchars($url, ENT_QUOTES) . '">' . htmlspecialchars($strings['pickupLink'], ENT_QUOTES) . '</a></p>';
    }

    /**
     * Carrito: país y código postal para calcular el porte antes de la caja, solo si el carrito aún
     * no tiene dirección de entrega (con dirección, el porte ya es el suyo); y siempre, la
     * invitación a escribir para recoger en fábrica. Va en el resumen, que PrestaShop vuelve a
     * pintar al cambiar cantidades.
     */
    public function hookDisplayZementShippingEstimate(): string
    {
        $cart = $this->context->cart;
        if (!$cart instanceof Cart || !$cart->nbProducts()) {
            return '';
        }
        if ($this->addressOf($cart) !== null) {
            return $this->pickupNote($cart, 'cart');
        }

        $languageId = (int) $this->context->language->id;
        $strings = ZementShippingStrings::estimate((string) $this->context->language->iso_code);
        [$country, $postcode] = $this->destination($cart);
        $visitor = $this->context->country ?? null;
        $selected = $country !== '' ? $country : ($visitor instanceof Country ? (string) $visitor->iso_code : '');
        $countries = [];
        foreach (Country::getCountries($languageId, true) as $row) {
            $countries[(string) $row['iso_code']] = (string) $row['name'];
        }
        // Orden alfabético del idioma («Bélgica» antes que «Bulgaria»).
        $collator = class_exists(Collator::class) ? new Collator((string) $this->context->language->locale) : null;
        uasort($countries, static fn (string $a, string $b): int => $collator !== null
            ? (int) $collator->compare($a, $b)
            : strcasecmp(Tools::replaceAccentedChars($a), Tools::replaceAccentedChars($b)));

        $cookie = $this->context->cookie;
        $invalid = (string) ($cookie->{self::COOKIE_INVALID} ?? '');
        if ($invalid !== '') {
            unset($cookie->{self::COOKIE_INVALID});
            $cookie->write();
        }
        $place = $countries[$country] ?? $country;
        $where = $postcode !== '' ? $postcode . ', ' . $place : $place;
        if ($invalid !== '') {
            $status = 'invalid';
            $message = sprintf($strings['invalid'], $countries[$invalid] ?? $invalid);
        } elseif ($country === '') {
            $status = 'hint';
            $message = $strings['hint'];
        } elseif ($this->rates()->parcelGroup($country, $postcode) === null) {
            $status = 'quote';
            $message = sprintf($strings['quote'], $where);
        } else {
            $status = 'done';
            $message = sprintf($strings['done'], $where);
        }

        $this->context->smarty->assign('zementEstimate', [
            'action' => $this->context->link->getModuleLink($this->name, 'estimate'),
            'contact' => $this->context->link->getPageLink('contact'),
            'countries' => $countries,
            'country' => $selected,
            'postcode' => $postcode,
            'status' => $status,
            'message' => $message,
            'strings' => $strings,
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/estimate.tpl') . $this->pickupNote($cart, 'cart');
    }

    /**
     * País y CP de la dirección de entrega; sin dirección todavía, los que el cliente puso en el
     * carrito o, si no, ninguno: el porte no se calcula hasta saber el destino (no se supone la
     * península).
     *
     * @return array{0: string, 1: string}
     */
    private function destination(Cart $cart): array
    {
        $address = $this->addressOf($cart);
        if ($address !== null) {
            return [(string) Country::getIsoById((int) $address->id_country), (string) $address->postcode];
        }

        $cookie = $this->context->cookie ?? null;
        $estimated = $cookie ? (string) ($cookie->{self::COOKIE_COUNTRY} ?? '') : '';
        if ($estimated !== '') {
            return [$estimated, (string) ($cookie->{self::COOKIE_POSTCODE} ?? '')];
        }

        return ['', ''];
    }

    private function addressOf(Cart $cart): ?Address
    {
        $address = new Address((int) $cart->id_address_delivery);

        return Validate::isLoadedObject($address) ? $address : null;
    }

    /** Servicio (parcel) del transportista que se está calculando, por su referencia. */
    private function service(): ?string
    {
        $reference = (int) (new Carrier((int) $this->id_carrier))->id_reference;
        $service = array_search($reference, array_map('intval', $this->carrierReferences()), true);

        return is_string($service) ? $service : null;
    }

    /** @return array<string, int> servicio → id_reference (lo guarda setup-shipping.php) */
    private function carrierReferences(): array
    {
        return json_decode((string) Configuration::get('ZEMENTSHIPPING_CARRIERS'), true) ?: [];
    }

    private function rates(): ZementShippingRates
    {
        return $this->rates ??= ZementShippingRates::fromFile(__DIR__ . '/data/shipping.json');
    }
}
