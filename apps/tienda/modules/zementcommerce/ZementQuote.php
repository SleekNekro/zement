<?php

/**
 * Presupuestos de «Calcula tu proyecto» (controlador «quote», /presupuesto):
 *
 * - De Zement: los materiales de la lista de compra con los precios de la tienda para el cliente
 *   (su tarifa y los descuentos por cantidad), base, IVA y total; válido VALID_DAYS días.
 * - Para el cliente de un profesional: sus datos, su margen sobre materiales y su mano de obra
 *   por m² de cada zona, con el IVA que aplica. Su precio de compra no aparece en el documento.
 *
 * El navegador solo manda qué productos, envases y cuántos: los precios se calculan aquí. Cada
 * presupuesto se guarda (tabla zm_zement_quote) con un enlace secreto para descargarlo y pasarlo
 * a pedido; el panel lo lista en Pedidos → Presupuestos. El PDF sale de la plantilla
 * views/templates/pdf/quote.tpl con el generador de PDF de PrestaShop, y el correo de
 * mails/<iso>/zement_quote.(html|txt).
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementQuoteStrings.php';

final class ZementQuote
{
    public const TABLE = 'zement_quote';
    public const VALID_DAYS = 30;

    private const MAX_LINES = 60;
    private const MAX_ZONES = 20;
    /** Presupuestos por visitante: [segundos => máximo]. */
    private const CREATE_LIMITS = [3600 => 10, 86400 => 30];
    /** Correos por visitante (cualquier destinatario): [segundos => máximo]. */
    private const MAIL_LIMITS = [3600 => 3, 86400 => 10];

    public function __construct(private readonly Context $context)
    {
    }

    /** Crea la tabla si falta (también la crea setup-commerce.php al desplegar). */
    public static function ensureTable(): void
    {
        Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_zement_quote` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `reference` VARCHAR(20) NOT NULL DEFAULT \'\',
                `token` CHAR(32) NOT NULL,
                `mode` VARCHAR(8) NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `id_currency` INT UNSIGNED NOT NULL,
                `id_customer` INT UNSIGNED NOT NULL DEFAULT 0,
                `name` VARCHAR(120) NOT NULL DEFAULT \'\',
                `email` VARCHAR(255) NOT NULL DEFAULT \'\',
                `total_tax_excl` DECIMAL(20,6) NOT NULL DEFAULT 0,
                `total_tax_incl` DECIMAL(20,6) NOT NULL DEFAULT 0,
                `data` MEDIUMTEXT NOT NULL,
                `visitor` CHAR(64) NOT NULL,
                `emailed` TINYINT(1) NOT NULL DEFAULT 0,
                `valid_until` DATE NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_zement_quote`),
                UNIQUE KEY `token` (`token`),
                KEY `visitor` (`visitor`, `date_add`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    /** @return array<string, string> */
    public function strings(): array
    {
        return ZementQuoteStrings::forLanguage($this->context->language->iso_code);
    }

    /**
     * Valida lo que manda la calculadora, calcula precios y totales y guarda el presupuesto.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed> el presupuesto guardado
     *
     * @throws ZementQuoteException con la clave del texto de error para el visitante
     */
    public function create(array $input): array
    {
        self::ensureTable();

        $mode = ($input['mode'] ?? '') === 'pro' ? 'pro' : 'shop';
        $email = trim((string) ($input['email'] ?? ''));
        if ($email !== '' && !Validate::isEmail($email)) {
            throw new ZementQuoteException('quoteEmailInvalid');
        }
        if ($this->tooMany(self::CREATE_LIMITS, false)) {
            throw new ZementQuoteException('quoteLimit');
        }

        $lines = $this->priceLines(is_array($input['lines'] ?? null) ? $input['lines'] : []);
        if ($lines === []) {
            throw new ZementQuoteException('quoteError');
        }

        $data = [
            'lines' => $lines,
            'zones' => $this->zones($input['zones'] ?? []),
            'pending' => $this->texts($input['pending'] ?? [], 10, 300),
            'margin' => $this->number($input['margin'] ?? 0, 0, 100),
            // Versión de las reglas de la calculadora: el presupuesto conserva con cuáles se hizo.
            'rules' => $this->rulesVersion(),
        ];
        $data['pro'] = $mode === 'pro' ? $this->pro(is_array($input['pro'] ?? null) ? $input['pro'] : []) : null;
        $data['totals'] = $mode === 'pro' ? $this->proTotals($data) : $this->shopTotals($lines);

        $name = $this->text($input['name'] ?? '', 120);
        if ($mode === 'pro' && $name === '') {
            $name = $data['pro']['company'];
        }

        $token = bin2hex(random_bytes(16));
        $now = new DateTimeImmutable();
        $db = Db::getInstance();
        $db->insert(self::TABLE, [
            'token' => $token,
            'mode' => $mode,
            'id_lang' => (int) $this->context->language->id,
            'id_currency' => (int) $this->context->currency->id,
            'id_customer' => (int) $this->context->customer->id,
            'name' => pSQL($name),
            'email' => pSQL($email),
            'total_tax_excl' => (float) $data['totals']['base'],
            'total_tax_incl' => (float) $data['totals']['total'],
            'data' => pSQL(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), true),
            'visitor' => pSQL($this->visitor()),
            'valid_until' => $now->modify('+' . self::VALID_DAYS . ' days')->format('Y-m-d'),
            'date_add' => $now->format('Y-m-d H:i:s'),
        ]);
        $id = (int) $db->Insert_ID();
        $reference = sprintf('Z%s-%05d', $now->format('Y'), $id);
        $db->update(self::TABLE, ['reference' => pSQL($reference)], 'id_zement_quote = ' . $id);

        return $this->find($token) ?? throw new ZementQuoteException('quoteError');
    }

    /** @return array<string, mixed>|null */
    public function find(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        self::ensureTable();
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE token = \'' . pSQL($token) . '\''
        );
        if (!$row) {
            return null;
        }
        $row['data'] = json_decode((string) $row['data'], true) ?: [];

        return $row;
    }

    public function pdfName(array $quote): string
    {
        return $quote['reference'] . '.pdf';
    }

    /** PDF del presupuesto, en su idioma. */
    public function pdf(array $quote): string
    {
        $iso = (string) Language::getIsoById((int) $quote['id_lang']) ?: 'es';
        $strings = ZementQuoteStrings::forLanguage($iso);
        $currency = Currency::getCurrencyInstance((int) $quote['id_currency']);
        $locale = Tools::getContextLocale($this->context);
        $money = fn (float $amount): string => $locale->formatPrice($amount, $currency->iso_code);
        $number = fn (float $value): string => $locale->formatNumber($value);
        $date = fn (string $value): string => (new DateTimeImmutable($value))->format('d/m/Y');
        $data = $quote['data'];
        $isPro = $quote['mode'] === 'pro';
        $totals = $data['totals'];

        $smarty = $this->context->smarty->createData($this->context->smarty);
        $smarty->assign([
            's' => $strings,
            'quote' => $quote,
            'isPro' => $isPro,
            'issuer' => $isPro ? $this->proIssuer($data['pro']) : $this->shopIssuer(),
            'logo' => $isPro ? null : $this->logoPath(),
            'client' => $isPro ? array_filter([$data['pro']['client'], $data['pro']['site'] !== '' ? $strings['pdfSite'] . ': ' . $data['pro']['site'] : '']) : array_filter([$quote['name'], $quote['email']]),
            'date' => $date((string) $quote['date_add']),
            'validUntil' => $date((string) $quote['valid_until']),
            'zones' => implode(';  ', array_map(fn (array $zone): string => $zone['label'] . ', ' . $number((float) $zone['area']) . ' m²', $data['zones'])),
            'zoneTimes' => array_values(array_filter(array_map(
                fn (array $zone): string => ($zone['time'] ?? '') === '' ? '' : $zone['label'] . ': ' . $zone['time'],
                $data['zones'],
            ))),
            'zoneNotes' => array_values(array_filter(array_map(
                fn (array $zone): string => ($zone['notes'] ?? '') === '' ? '' : $zone['label'] . ': ' . $zone['notes'],
                $data['zones'],
            ))),
            'lines' => array_map(fn (array $line): array => [
                'name' => $line['name'],
                'format' => $line['format'],
                'qty' => $line['qty'],
                'unit' => $line['unit'] === null ? $strings['pdfOnRequest'] : $money((float) $line['unit']),
                'amount' => $line['amount'] === null ? '' : $money((float) $line['amount']),
            ], $isPro ? $this->proLines($data) : $data['lines']),
            'labour' => $isPro ? array_map(fn (array $item): array => [
                'name' => $this->fill($strings['pdfLabourLine'], $item['label']),
                'detail' => $number((float) $item['area']) . ' m² × ' . $money((float) $item['rate']),
                'amount' => $money((float) $item['amount']),
            ], $totals['labour']) : [],
            'materialsTotal' => $isPro ? $money((float) $totals['materials']) : null,
            'labourTotal' => $isPro && $totals['labour'] !== [] ? $money((float) $totals['labourTotal']) : null,
            'base' => $money((float) $totals['base']),
            'vatLabel' => $totals['vatRate'] === null ? $strings['pdfVat'] : $this->fill($strings['pdfVatRate'], $number((float) $totals['vatRate'])),
            'vat' => $money((float) $totals['vat']),
            'total' => $money((float) $totals['total']),
            'pending' => $data['pending'],
            'rules' => ($data['rules'] ?? '') === '' ? null : $this->fill($strings['pdfRules'], $date((string) $data['rules'])),
            'note' => $isPro ? $strings['pdfNotePro'] : $this->fill($strings['pdfNoteShop'], $number((float) $data['margin'])),
            'orderUrl' => $isPro ? null : $this->link($quote, 'cart'),
        ]);
        $template = _PS_MODULE_DIR_ . 'zementcommerce/views/templates/pdf/quote.tpl';
        $html = $this->context->smarty->createTemplate($template, $smarty)->fetch();
        $pdf = new ZementQuotePdf(false, 'P');
        $pdf->setFontForLang('pl'); // DejaVu Sans: tildes, ł, ø, ä… en todos los idiomas
        $pdf->footerText = $quote['reference'] . ' · ' . $this->fill($strings['pdfPage'], $pdf->getAliasNumPage(), $pdf->getAliasNbPages());
        $pdf->SetTitle($strings['pdfTitle'] . ' ' . $quote['reference']);
        $pdf->SetAuthor($isPro ? (string) $data['pro']['company'] : (string) Configuration::get('PS_SHOP_NAME'));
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

        return $pdf->render($this->pdfName($quote), 'S');
    }

    /**
     * Envía el presupuesto al correo que dio el cliente, con el PDF. Los de Zement llevan copia
     * oculta a la tienda; los de un profesional no (son su negocio).
     */
    public function send(array $quote, string $pdf): bool
    {
        if ($quote['email'] === '' || $this->tooMany(self::MAIL_LIMITS, true)) {
            return false;
        }

        $idLang = (int) $quote['id_lang'];
        $strings = ZementQuoteStrings::forLanguage((string) Language::getIsoById($idLang) ?: 'es');
        $isPro = $quote['mode'] === 'pro';
        $company = json_decode((string) Configuration::get('ZEMENT_COMPANY'), true) ?: [];
        $shopEmail = (string) Configuration::get('PS_SHOP_EMAIL');
        $name = $quote['name'] !== '' ? $quote['name'] : $quote['email'];
        $e = fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $validUntil = (new DateTimeImmutable((string) $quote['valid_until']))->format('d/m/Y');

        $sent = Mail::send(
            $idLang,
            'zement_quote',
            $this->fill($isPro ? $strings['mailSubjectPro'] : $strings['mailSubject'], $quote['reference']),
            [
                '{hello}' => $e($this->fill($strings['mailHello'], $name)),
                '{intro}' => $e($isPro
                    ? $this->fill($strings['mailIntroPro'], $quote['reference'], (string) ($quote['data']['pro']['client'] ?: '—'))
                    : $this->fill($strings['mailIntro'], $quote['reference'], $validUntil)),
                '{order_text}' => $e($strings['mailOrder']),
                '{order_button}' => $e($strings['mailOrderButton']),
                '{order_url}' => $e($this->link($quote, 'cart')),
                '{help}' => $e($this->fill($strings['mailHelp'], (string) ($company['phone'] ?? Configuration::get('PS_SHOP_PHONE')))),
            ],
            $quote['email'],
            $quote['name'] !== '' ? $quote['name'] : null,
            null,
            null,
            ['content' => $pdf, 'name' => $this->pdfName($quote), 'mime' => 'application/pdf'],
            null,
            _PS_MODULE_DIR_ . 'zementcommerce/mails/',
            false,
            null,
            !$isPro && Validate::isEmail($shopEmail) ? $shopEmail : null,
            Validate::isEmail($shopEmail) ? $shopEmail : null
        );

        if ($sent) {
            Db::getInstance()->update(self::TABLE, ['emailed' => 1], 'id_zement_quote = ' . (int) $quote['id_zement_quote']);
        }

        return (bool) $sent;
    }

    /** Pone los materiales del presupuesto en el carrito del visitante (lo crea si no hay). */
    public function addToCart(array $quote): void
    {
        $context = $this->context;
        if (!Validate::isLoadedObject($context->cart)) {
            $cart = new Cart();
            $cart->id_lang = (int) $context->language->id;
            $cart->id_currency = (int) $context->currency->id;
            $cart->id_shop_group = (int) $context->shop->id_shop_group;
            $cart->id_shop = (int) $context->shop->id;
            $cart->id_guest = (int) $context->cookie->id_guest;
            if ($context->customer->isLogged()) {
                $cart->id_customer = (int) $context->customer->id;
                $address = (int) Address::getFirstCustomerAddressId($cart->id_customer);
                $cart->id_address_delivery = $address;
                $cart->id_address_invoice = $address;
                $cart->secure_key = $context->customer->secure_key;
            }
            $cart->add();
            $context->cart = $cart;
            $context->cookie->id_cart = (int) $cart->id;
            $context->cookie->write();
        }

        foreach ($quote['data']['lines'] ?? [] as $line) {
            if ($line['unit'] === null) {
                continue;
            }
            $context->cart->updateQty((int) $line['qty'], (int) $line['product'], (int) $line['attribute'] ?: null);
        }
    }

    public function link(array $quote, string $action = 'pdf'): string
    {
        $params = ['q' => $quote['token']];
        if ($action !== 'pdf') {
            $params[$action] = 1;
        }

        return $this->context->link->getModuleLink('zementcommerce', 'quote', $params, null, (int) $quote['id_lang']);
    }

    /**
     * Precio de cada envase con la tarifa del visitante y el descuento por cantidad.
     *
     * @param array<mixed> $input [{product, attribute, qty}]
     *
     * @return list<array<string, mixed>>
     */
    private function priceLines(array $input): array
    {
        $idLang = (int) $this->context->language->id;
        $lines = [];

        foreach (array_slice($input, 0, self::MAX_LINES) as $item) {
            $id = (int) ($item['product'] ?? 0);
            $attribute = (int) ($item['attribute'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($id <= 0 || $qty < 1 || $qty > 9999) {
                continue;
            }
            $product = new Product($id, false, $idLang);
            if (!Validate::isLoadedObject($product) || !$product->active) {
                continue;
            }
            if ($attribute > 0 && !$this->attributeOf($id, $attribute)) {
                continue;
            }
            $orderable = (bool) $product->available_for_order && (bool) $product->show_price;
            $excl = $orderable ? round(Product::getPriceStatic($id, false, $attribute ?: null, 6, null, false, true, $qty), 2) : null;
            $incl = $orderable ? round(Product::getPriceStatic($id, true, $attribute ?: null, 6, null, false, true, $qty), 2) : null;

            $lines[] = [
                'product' => $id,
                'attribute' => $attribute,
                'qty' => $qty,
                'name' => (string) $product->name,
                'format' => $this->formatName($product, $attribute, $idLang),
                'unit' => $excl,
                'unitIncl' => $incl,
                'amount' => $excl === null ? null : round($excl * $qty, 2),
                'amountIncl' => $incl === null ? null : round($incl * $qty, 2),
                'taxRate' => $orderable ? (float) $product->getTaxesRate() : null,
            ];
        }

        return $lines;
    }

    private function attributeOf(int $product, int $attribute): bool
    {
        return (bool) Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'product_attribute` WHERE id_product = ' . $product . ' AND id_product_attribute = ' . $attribute
        );
    }

    /**
     * Envase de la línea: los atributos de la combinación (formato, color, acabado) y, si la
     * combinación no lleva formato (producto de un solo envase), el de la ficha (commerce.json).
     */
    private function formatName(Product $product, int $attribute, int $idLang): string
    {
        $groups = json_decode((string) Configuration::get('ZEMENT_ATTRIBUTE_GROUPS'), true) ?: [];
        $formatGroup = (int) ($groups['format'] ?? 0);
        $rows = $attribute <= 0 ? [] : (Db::getInstance()->executeS(
            'SELECT a.id_attribute_group, al.name FROM `' . _DB_PREFIX_ . 'product_attribute_combination` pac
            JOIN `' . _DB_PREFIX_ . 'attribute` a ON a.id_attribute = pac.id_attribute
            JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute AND al.id_lang = ' . $idLang . '
            WHERE pac.id_product_attribute = ' . $attribute . ' ORDER BY a.position'
        ) ?: []);
        $names = array_column($rows, 'name');

        if (!in_array($formatGroup, array_map('intval', array_column($rows, 'id_attribute_group')), true)) {
            $single = $this->singleFormat($product, $idLang);
            if ($single !== '') {
                $names[] = $single;
            }
        }

        return implode(' · ', $names);
    }

    private function singleFormat(Product $product, int $idLang): string
    {
        static $catalog = null;
        $catalog ??= json_decode((string) file_get_contents(__DIR__ . '/data/commerce.json'), true)['products'] ?? [];
        $key = (string) Db::getInstance()->getValue(
            'SELECT link_rewrite FROM `' . _DB_PREFIX_ . 'product_lang` WHERE id_product = ' . (int) $product->id
            . ' AND id_lang = ' . (int) Language::getIdByIso('es') . ' AND id_shop = ' . (int) $this->context->shop->id
        );
        $info = $catalog[$key] ?? [];
        $iso = (string) Language::getIsoById($idLang);

        return (string) ($info[$iso]['format'] ?? $info['en']['format'] ?? '');
    }

    /** @return array<string, mixed> */
    private function shopTotals(array $lines): array
    {
        $priced = array_filter($lines, fn (array $line): bool => $line['amount'] !== null);
        $base = round(array_sum(array_column($priced, 'amount')), 2);
        $total = round(array_sum(array_column($priced, 'amountIncl')), 2);
        $rates = array_unique(array_map(fn (array $line): string => (string) $line['taxRate'], $priced));

        return [
            'base' => $base,
            'vat' => round($total - $base, 2),
            'vatRate' => count($rates) === 1 ? (float) reset($rates) : null,
            'total' => $total,
        ];
    }

    /** Materiales al precio para el cliente del profesional (su compra + su margen). */
    private function proLines(array $data): array
    {
        $factor = 1 + ((float) $data['pro']['markup']) / 100;

        return array_map(function (array $line) use ($factor): array {
            if ($line['unit'] === null) {
                return $line;
            }
            $unit = round((float) $line['unit'] * $factor, 2);

            return ['unit' => $unit, 'amount' => round($unit * $line['qty'], 2)] + $line;
        }, $data['lines']);
    }

    /** @return array<string, mixed> */
    private function proTotals(array $data): array
    {
        $materials = round(array_sum(array_map(
            fn (array $line): float => (float) ($line['amount'] ?? 0),
            $this->proLines($data)
        )), 2);
        $labour = [];
        foreach ($data['pro']['labour'] as $item) {
            if ($item['rate'] > 0 && $item['area'] > 0) {
                $labour[] = $item + ['amount' => round($item['rate'] * $item['area'], 2)];
            }
        }
        $labourTotal = round(array_sum(array_column($labour, 'amount')), 2);
        $base = round($materials + $labourTotal, 2);
        $vat = round($base * $data['pro']['vat'] / 100, 2);

        return [
            'materials' => $materials,
            'labour' => $labour,
            'labourTotal' => $labourTotal,
            'base' => $base,
            'vat' => $vat,
            'vatRate' => (float) $data['pro']['vat'],
            'total' => round($base + $vat, 2),
        ];
    }

    /** @return array<string, mixed> */
    private function pro(array $input): array
    {
        $labour = [];
        foreach (array_slice(is_array($input['labour'] ?? null) ? $input['labour'] : [], 0, self::MAX_ZONES) as $item) {
            $labour[] = [
                'label' => $this->text($item['label'] ?? '', 80),
                'area' => $this->number($item['area'] ?? 0, 0, 100000),
                'rate' => $this->number($item['rate'] ?? 0, 0, 10000),
            ];
        }

        return [
            'company' => $this->text($input['company'] ?? '', 120),
            'taxId' => $this->text($input['taxId'] ?? '', 40),
            'contact' => $this->text($input['contact'] ?? '', 120),
            'client' => $this->text($input['client'] ?? '', 120),
            'site' => $this->text($input['site'] ?? '', 200),
            'markup' => $this->number($input['markup'] ?? 0, 0, 500),
            'vat' => $this->number($input['vat'] ?? 21, 0, 50),
            'labour' => $labour,
        ];
    }

    /** @return list<array{label: string, area: float, notes: string, time: string}> */
    /** Fecha de las reglas de la calculadora (data/commerce.json → planner → version). */
    private function rulesVersion(): string
    {
        $data = json_decode((string) file_get_contents(__DIR__ . '/data/commerce.json'), true);
        $version = (string) ($data['planner']['version'] ?? '');

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $version) ? $version : '';
    }

    private function zones(mixed $input): array
    {
        $zones = [];
        foreach (array_slice(is_array($input) ? $input : [], 0, self::MAX_ZONES) as $zone) {
            $area = $this->number($zone['area'] ?? 0, 0, 100000);
            if ($area > 0) {
                $zones[] = [
                    'label' => $this->text($zone['label'] ?? '', 80),
                    'area' => $area,
                    // Observaciones del cliente sobre la zona (calculadora): van en el PDF.
                    'notes' => $this->text($zone['notes'] ?? '', 500),
                    // Duración aproximada que calcula la calculadora (texto ya traducido).
                    'time' => $this->text($zone['time'] ?? '', 240),
                ];
            }
        }

        return $zones;
    }

    /** @return list<string> */
    private function texts(mixed $input, int $max, int $length): array
    {
        $texts = array_map(fn (mixed $text): string => $this->text($text, $length), array_slice(is_array($input) ? $input : [], 0, $max));

        return array_values(array_filter($texts, fn (string $text): bool => $text !== ''));
    }

    private function text(mixed $value, int $length): string
    {
        $text = is_scalar($value) ? (string) $value : '';
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));

        return mb_substr($text, 0, $length);
    }

    private function number(mixed $value, float $min, float $max): float
    {
        $number = is_numeric($value) ? (float) $value : 0.0;

        return max($min, min($max, round($number, 2)));
    }

    /** @return list<string> */
    private function shopIssuer(): array
    {
        $company = json_decode((string) Configuration::get('ZEMENT_COMPANY'), true) ?: [];
        $country = (int) Configuration::get('PS_SHOP_COUNTRY_ID');
        $city = trim(Configuration::get('PS_SHOP_CODE') . ' ' . Configuration::get('PS_SHOP_CITY'));

        return array_values(array_filter([
            (string) Configuration::get('PS_SHOP_NAME'),
            (string) Configuration::get('PS_SHOP_DETAILS'),
            (string) Configuration::get('PS_SHOP_ADDR1'),
            (string) Configuration::get('PS_SHOP_ADDR2'),
            $city !== '' ? $city . ($country ? ' (' . Country::getNameById((int) $this->context->language->id, $country) . ')' : '') : '',
            (string) ($company['phone'] ?? Configuration::get('PS_SHOP_PHONE')),
            (string) ($company['email'] ?? Configuration::get('PS_SHOP_EMAIL')),
        ], fn (string $line): bool => trim($line) !== ''));
    }

    /** @return list<string> */
    private function proIssuer(array $pro): array
    {
        return array_values(array_filter([$pro['company'], $pro['taxId'], $pro['contact']], fn (string $line): bool => $line !== ''));
    }

    private function logoPath(): ?string
    {
        $logo = (string) (Configuration::get('PS_LOGO_INVOICE') ?: Configuration::get('PS_LOGO'));
        $path = _PS_IMG_DIR_ . $logo;

        return $logo !== '' && is_file($path) ? $path : null;
    }

    /** Huella del visitante para los límites (no se guarda la IP en claro). */
    private function visitor(): string
    {
        return hash('sha256', Tools::getRemoteAddr() . '|' . _COOKIE_KEY_);
    }

    /** @param array<int, int> $limits */
    private function tooMany(array $limits, bool $emailed): bool
    {
        foreach ($limits as $seconds => $max) {
            $count = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE . '`
                WHERE visitor = \'' . pSQL($this->visitor()) . '\'
                AND date_add > \'' . pSQL(date('Y-m-d H:i:s', time() - $seconds)) . '\''
                . ($emailed ? ' AND emailed = 1' : '')
            );
            if ($count >= $max) {
                return true;
            }
        }

        return false;
    }

    private function fill(string $text, string ...$values): string
    {
        foreach ($values as $value) {
            $position = strpos($text, '%s');
            if ($position === false) {
                break;
            }
            $text = substr_replace($text, $value, $position, 2);
        }

        return $text;
    }
}

final class ZementQuoteException extends RuntimeException
{
}

/** Generador de PDF de la tienda con el pie del presupuesto: número y «Página n de m». */
final class ZementQuotePdf extends PDFGenerator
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
