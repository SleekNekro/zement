<?php

/**
 * Portes de Zement (transportistas «Paquetería» y «Palé completo»):
 *
 * - Las tarifas están en data/shipping.json (sacadas de la hoja de portes de Zement) y las calcula
 *   ZementShippingRates: bultos de paquetería por peso de cada envase y palé por CP exacto.
 * - Cada transportista tiene un tramo de peso sin precio en sus zonas para que PrestaShop lo
 *   ofrezca; el importe real lo pone este módulo. Si no hay tarifa para el destino, el
 *   transportista no aparece (el cliente puede pedir presupuesto o recoger en fábrica).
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
    public const PALLET = 'pallet';

    public const HOOKS = ['actionFilterDeliveryOptionList'];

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
        $this->description = 'Portes de paquetería por bultos y de palé completo por código postal, con las tarifas de Zement.';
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

        $net = match ($this->service()) {
            self::PARCEL => $this->rates()->parcelNet($country, $postcode, $unitWeights),
            self::PALLET => $this->rates()->palletNet($country, $postcode, array_sum($unitWeights)),
            default => null,
        };

        return $net ?? false;
    }

    /**
     * País y CP de la dirección de entrega; sin dirección todavía, el país del visitante y CP vacío.
     *
     * @return array{0: string, 1: string}
     */
    private function destination(Cart $cart): array
    {
        $address = new Address((int) $cart->id_address_delivery);
        if (Validate::isLoadedObject($address)) {
            return [(string) Country::getIsoById((int) $address->id_country), (string) $address->postcode];
        }

        $country = $this->context->country ?? null;

        return [$country instanceof Country ? (string) $country->iso_code : '', ''];
    }

    /** Servicio (parcel, pallet) del transportista que se está calculando, por su referencia. */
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
