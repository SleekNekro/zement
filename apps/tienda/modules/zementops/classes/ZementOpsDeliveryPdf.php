<?php

/**
 * PDF del albarán de carga, sin precios (Satine solo recibe lo necesario para preparar el pedido,
 * especificación del 16/12/2026). Lleva destino, transporte, líneas con la cantidad pedida y,
 * cuando Satine la confirma, la preparada, los bultos, el peso y los recuadros de firma.
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementOpsDelivery.php';
require_once __DIR__ . '/ZementOpsDeliveryStrings.php';

final class ZementOpsDeliveryPdf
{
    /** @param array<string, string> $delivery */
    public static function fileName(array $delivery): string
    {
        return $delivery['number'] . '.pdf';
    }

    /**
     * @param array<string, string> $delivery
     *
     * @return string el PDF
     */
    public static function render(array $delivery, string $iso): string
    {
        $s = ZementOpsDeliveryStrings::forLanguage($iso);
        $order = new Order((int) $delivery['id_order']);
        $address = new Address((int) $order->id_address_delivery);
        $customer = new Customer((int) $order->id_customer);
        $carrier = new Carrier((int) $order->id_carrier, (int) Language::getIdByIso($iso) ?: null);
        $idLang = (int) (Language::getIdByIso($iso) ?: Configuration::get('PS_LANG_DEFAULT'));
        $kg = static fn (?string $value): string => $value === null || $value === '' ? '' : number_format((float) $value, 2, ',', '.');
        $isPrepared = $delivery['prepared_at'] !== null;

        $context = Context::getContext();
        $smarty = $context->smarty->createData($context->smarty);
        $smarty->assign([
            's' => $s,
            'delivery' => $delivery,
            'logo' => self::logoPath(),
            'issuer' => self::issuer($idLang),
            'date' => (new DateTimeImmutable((string) $delivery['date_add']))->format('d/m/Y'),
            'orderReference' => (string) $order->reference,
            'replaces' => $delivery['replaces_id'] ? sprintf($s['replaces'], (string) (ZementOpsDelivery::find((int) $delivery['replaces_id'])['number'] ?? '')) : '',
            'deliverTo' => array_values(array_filter([
                trim($address->firstname . ' ' . $address->lastname) ?: trim($customer->firstname . ' ' . $customer->lastname),
                (string) $address->company,
                (string) $address->address1,
                (string) $address->address2,
                trim($address->postcode . ' ' . $address->city),
                Country::getNameById($idLang, (int) $address->id_country) ?: '',
                ($address->phone_mobile ?: $address->phone) !== '' ? $s['phone'] . ' ' . ($address->phone_mobile ?: $address->phone) : '',
            ], static fn (string $line): bool => trim($line) !== '')),
            'carrier' => Validate::isLoadedObject($carrier) ? (string) $carrier->name : '',
            'lines' => array_map(static fn (array $line): array => [
                'name' => $line['name'],
                'reference' => $line['reference'],
                'ordered' => (int) $line['quantity_ordered'],
                'prepared' => $line['quantity_prepared'] === null ? '' : (string) (int) $line['quantity_prepared'],
            ], ZementOpsDelivery::lines((int) $delivery['id_zementops_delivery'])),
            'isPrepared' => $isPrepared,
            'packages' => $delivery['packages'] ?? '',
            'weight' => $isPrepared ? $kg($delivery['weight']) : '',
            'estimatedWeight' => $kg($delivery['estimated_weight']),
            'shippedOn' => $delivery['shipped_on'] ? (new DateTimeImmutable((string) $delivery['shipped_on']))->format('d/m/Y') : '',
            'tracking' => (string) $delivery['tracking_number'],
        ]);
        $template = _PS_MODULE_DIR_ . 'zementops/views/templates/pdf/delivery.tpl';
        $html = $context->smarty->createTemplate($template, $smarty)->fetch();

        $pdf = new ZementOpsPdf(false, 'P');
        $pdf->setFontForLang('pl'); // DejaVu Sans: tildes, ł, ø, ä… en todos los idiomas
        $pdf->footerText = $delivery['number'] . ' · ' . sprintf($s['page'], $pdf->getAliasNumPage(), $pdf->getAliasNbPages());
        $pdf->SetTitle($s['title'] . ' ' . $delivery['number']);
        $pdf->SetAuthor((string) Configuration::get('PS_SHOP_NAME'));
        $pdf->createHeader('');
        $pdf->createFooter('');
        $pdf->createPagination('');
        $pdf->createContent($html);
        $pdf->SetHeaderMargin(0);
        $pdf->SetFooterMargin(14);
        $pdf->setMargins(16, 16, 16);
        $pdf->SetAutoPageBreak(true, 22);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

        return $pdf->render(self::fileName($delivery), 'S');
    }

    /** @return list<string> */
    private static function issuer(int $idLang): array
    {
        $country = (int) Configuration::get('PS_SHOP_COUNTRY_ID');
        $city = trim(Configuration::get('PS_SHOP_CODE') . ' ' . Configuration::get('PS_SHOP_CITY'));

        return array_values(array_filter([
            (string) Configuration::get('PS_SHOP_NAME'),
            (string) Configuration::get('PS_SHOP_DETAILS'),
            (string) Configuration::get('PS_SHOP_ADDR1'),
            (string) Configuration::get('PS_SHOP_ADDR2'),
            $city !== '' ? $city . ($country ? ' (' . Country::getNameById($idLang, $country) . ')' : '') : '',
            (string) Configuration::get('PS_SHOP_PHONE'),
            (string) Configuration::get('PS_SHOP_EMAIL'),
        ], static fn (string $line): bool => trim($line) !== ''));
    }

    private static function logoPath(): ?string
    {
        $logo = (string) (Configuration::get('PS_LOGO_INVOICE') ?: Configuration::get('PS_LOGO'));
        $path = _PS_IMG_DIR_ . $logo;

        return $logo !== '' && is_file($path) ? $path : null;
    }
}

final class ZementOpsPdf extends PDFGenerator
{
    public string $footerText = '';

    public function Footer(): void
    {
        $this->SetY(-14);
        $this->SetFont('dejavusans', '', 7);
        $this->SetTextColor(107, 112, 117);
        $this->Cell(0, 6, $this->footerText, 0, 0, 'C');
    }
}
