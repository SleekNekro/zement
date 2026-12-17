<?php

/**
 * IVA intracomunitario de Zement (decisión del 17/12/2026): una empresa de otro país de la UE con
 * NIF-IVA válido en VIES compra al 0 % (inversión del sujeto pasivo); el resto paga el 21 %.
 *
 * - actionTaxManager (antes taxManager): si la dirección de entrega (PS_TAX_ADDRESS_TYPE) es de otro país de la UE y su
 *   NIF-IVA (o el de la dirección de facturación del mismo país) es válido en VIES, PrestaShop
 *   calcula sin impuestos (productos y porte).
 * - actionValidateCustomerAddressForm: si VIES dice que el NIF-IVA no es válido, el formulario de
 *   dirección lo marca; si VIES no responde, se guarda y se cobra el IVA hasta poder validarlo.
 * - actionSubmitCustomerAddressForm: guarda el NIF-IVA en mayúsculas y sin espacios.
 * - displayCheckoutSummaryTop: aviso en el resumen del carrito y de la caja.
 * - actionPresentProduct, actionPresentProductListing y actionPresentCart: para un cliente exento,
 *   «IVA incl.» pasa a «sin IVA» (los textos «(tax excl.)» que ya traduce la tienda) y el total
 *   de la caja, a «Total (sin IVA)».
 * - actionValidateOrder: nota privada en el pedido para facturarlo en Gespymes como entrega
 *   intracomunitaria exenta y declararlo en el modelo 349.
 *
 * Reglas: ZementVatRules (sin PrestaShop, con pruebas en tests/vat-rules.php). VIES y su caché:
 * ZementVies. Instalación: config/scripts/setup-vat.php (pnpm tienda:vat).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/ZementVatRules.php';
require_once __DIR__ . '/ZementVies.php';
require_once __DIR__ . '/ZementVatExemptTaxManager.php';
require_once __DIR__ . '/ZementVatStrings.php';

class ZementVat extends Module
{
    /** actionTaxManager es el nombre actual de taxManager: el núcleo llama a hookTaxManager(). */
    public const HOOKS = [
        'actionTaxManager',
        'actionValidateCustomerAddressForm',
        'actionSubmitCustomerAddressForm',
        'displayCheckoutSummaryTop',
        'actionPresentProduct',
        'actionPresentProductListing',
        'actionPresentCart',
        'actionValidateOrder',
    ];

    /** Nota interna del pedido exento (solo en el panel, en español). %s = NIF-IVA. */
    public const ORDER_NOTE = 'Venta intracomunitaria sin IVA: NIF-IVA %s válido en VIES. Factura en Gespymes al 0 %% '
        . 'con el NIF-IVA del cliente y la mención «Entrega intracomunitaria exenta (art. 25 de la Ley 37/1992 del IVA)»; '
        . 'declarar en el modelo 349.';

    /** @var array<int, string|null> dirección de impuestos → NIF-IVA exento, en esta petición */
    private static array $contextVat = [];

    public function __construct()
    {
        $this->name = 'zementvat';
        $this->tab = 'billing_invoicing';
        $this->version = '0.1.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = 'Zement · IVA intracomunitario';
        $this->description = 'Sin IVA para empresas de otro país de la UE con NIF-IVA válido en VIES.';
    }

    public function install(): bool
    {
        return parent::install() && ZementVies::createTable() && $this->registerHook(self::HOOKS);
    }

    public function uninstall(): bool
    {
        return ZementVies::dropTable() && parent::uninstall();
    }

    /**
     * NIF-IVA (con prefijo de VIES) si la dirección compra sin IVA; null si paga el IVA.
     */
    public static function exemptVat(Address $address): ?string
    {
        $candidate = self::candidateFor($address);
        if ($candidate === null || ZementVies::check($candidate['country'], $candidate['number']) !== true) {
            return null;
        }

        return $candidate['country'] . $candidate['number'];
    }

    /** @param array{address: Address, params: int} $params */
    public function hookTaxManager(array $params): ZementVatExemptTaxManager|false
    {
        $address = $params['address'] ?? null;

        return $address instanceof Address && ZementVatExemptTaxManager::isAvailableForThisAddress($address)
            ? new ZementVatExemptTaxManager()
            : false;
    }

    /** @param array{form: CustomerAddressForm} $params */
    public function hookActionValidateCustomerAddressForm(array $params): bool
    {
        $form = $params['form'];
        $vatField = $form->getField('vat_number');
        $countryField = $form->getField('id_country');
        if (!$vatField || !$countryField) {
            return true;
        }

        $candidate = ZementVatRules::candidate(
            (string) Country::getIsoById((int) $countryField->getValue()),
            (string) $vatField->getValue()
        );
        if ($candidate === null || ZementVies::check($candidate['country'], $candidate['number']) !== false) {
            return true;
        }

        $vatField->addError($this->texts()['invalid']);

        return false;
    }

    /** @param array{address: Address} $params */
    public function hookActionSubmitCustomerAddressForm(array $params): void
    {
        $address = $params['address'];
        if ($address instanceof Address && $address->vat_number) {
            $address->vat_number = ZementVatRules::normalize((string) $address->vat_number);
        }
    }

    public function hookDisplayCheckoutSummaryTop(): string
    {
        $cart = $this->context->cart;
        $idAddress = $cart ? (int) $cart->{Configuration::get('PS_TAX_ADDRESS_TYPE') ?: 'id_address_delivery'} : 0;
        if (!$idAddress) {
            return '';
        }

        $address = new Address($idAddress);
        $candidate = self::candidateFor($address);
        if ($candidate === null) {
            return '';
        }

        $vat = $candidate['country'] . $candidate['number'];
        $valid = ZementVies::check($candidate['country'], $candidate['number']);
        if ($valid === false) {
            return '';
        }

        $texts = $this->texts();
        $this->context->smarty->assign([
            'zementVatNotice' => sprintf($valid ? $texts['exempt'] : $texts['pending'], $vat),
            'zementVatExempt' => $valid === true,
        ]);

        return $this->fetch('module:zementvat/views/templates/hook/summary.tpl');
    }

    /** @param array{presentedProduct: mixed} $params */
    public function hookActionPresentProduct(array $params): void
    {
        $this->relabelProduct($params['presentedProduct'] ?? null);
    }

    /** @param array{presentedProduct: mixed} $params */
    public function hookActionPresentProductListing(array $params): void
    {
        $this->relabelProduct($params['presentedProduct'] ?? null);
    }

    /** @param array{presentedCart: mixed} $params */
    public function hookActionPresentCart(array $params): void
    {
        $cart = $params['presentedCart'] ?? null;
        if (!$cart instanceof ArrayAccess || self::contextExemptVat() === null) {
            return;
        }

        $cart['labels'] = $this->exemptLabels();
        $totals = $cart['totals'];
        if (is_array($totals) && isset($totals['total_including_tax'])) {
            $totals['total_including_tax']['label'] = $this->trans('Total (tax excl.)', [], 'Shop.Theme.Checkout');
            $cart['totals'] = $totals;
        }
    }

    /**
     * Nota privada del pedido (se ve en el panel): la factura de Gespymes va al 0 % con el NIF-IVA
     * del cliente y la mención de entrega intracomunitaria exenta, y la venta va al modelo 349.
     *
     * @param array{order: Order} $params
     */
    public function hookActionValidateOrder(array $params): void
    {
        $order = $params['order'] ?? null;
        if (!$order instanceof Order) {
            return;
        }

        $address = new Address((int) $order->{Configuration::get('PS_TAX_ADDRESS_TYPE') ?: 'id_address_delivery'});
        $vat = self::exemptVat($address);
        if ($vat === null) {
            return;
        }

        $note = sprintf(self::ORDER_NOTE, $vat);
        $order->note = trim(($order->note ? $order->note . "\n" : '') . $note);
        $order->update();
    }

    /** NIF-IVA exento de la dirección de impuestos del carrito actual; null si paga el IVA. */
    public static function contextExemptVat(): ?string
    {
        $cart = Context::getContext()->cart;
        $idAddress = $cart ? (int) $cart->{Configuration::get('PS_TAX_ADDRESS_TYPE') ?: 'id_address_delivery'} : 0;
        if (!$idAddress) {
            return null;
        }

        if (!array_key_exists($idAddress, self::$contextVat)) {
            self::$contextVat[$idAddress] = self::exemptVat(new Address($idAddress));
        }

        return self::$contextVat[$idAddress];
    }

    private function relabelProduct(mixed $product): void
    {
        if ($product instanceof ArrayAccess && self::contextExemptVat() !== null) {
            $product['labels'] = $this->exemptLabels();
        }
    }

    /** @return array{tax_short: string, tax_long: string} */
    private function exemptLabels(): array
    {
        return [
            'tax_short' => $this->trans('(tax excl.)', [], 'Shop.Theme.Global'),
            'tax_long' => $this->trans('Tax excluded', [], 'Shop.Theme.Global'),
        ];
    }

    /** @return array{country: string, number: string}|null */
    private static function candidateFor(Address $address): ?array
    {
        $vatNumber = self::vatNumberFor($address);
        if (!$address->id_country || $vatNumber === '') {
            return null;
        }

        return ZementVatRules::candidate((string) Country::getIsoById((int) $address->id_country), $vatNumber);
    }

    /**
     * NIF-IVA de la dirección o, si es la de entrega del carrito y no lo lleva, el de la dirección
     * de facturación (los datos fiscales van ahí) cuando es del mismo país.
     */
    private static function vatNumberFor(Address $address): string
    {
        if ($address->vat_number) {
            return (string) $address->vat_number;
        }

        $cart = Context::getContext()->cart;
        if (!$cart || !$address->id || (int) $address->id !== (int) $cart->id_address_delivery
            || !$cart->id_address_invoice || (int) $cart->id_address_invoice === (int) $address->id) {
            return '';
        }

        $invoice = new Address((int) $cart->id_address_invoice);

        return (int) $invoice->id_country === (int) $address->id_country ? (string) $invoice->vat_number : '';
    }

    /** @return array{exempt: string, pending: string, invalid: string} */
    private function texts(): array
    {
        return ZementVatStrings::forLanguage((string) $this->context->language->iso_code);
    }
}
