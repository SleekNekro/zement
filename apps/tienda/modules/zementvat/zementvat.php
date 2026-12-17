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
    ];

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
