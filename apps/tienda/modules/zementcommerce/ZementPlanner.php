<?php

/**
 * Calculadora de proyecto («Calcula tu proyecto», controlador «planner»): reúne para el
 * navegador las reglas del manual técnico (data/commerce.json → planner, desde
 * apps/tienda/catalog/planner.json) y, de cada producto que citan, su nombre, ficha, foto y
 * envases con precio en el idioma, grupo e impuestos del visitante. El cálculo se hace en
 * views/js/planner-calc.js.
 */

declare(strict_types=1);

final class ZementPlanner
{
    /** Tamaño del envase en el nombre del formato en español: «Cubo de 20 kg», «Kit de 14+1 kg». */
    private const SIZE = '/(\d+(?:[.,]\d+)?(?:\+\d+(?:[.,]\d+)?)*)\s*(kg|L|ml|m²)/u';

    public function __construct(private readonly Context $context)
    {
    }

    /** @return array<string, mixed> */
    public function config(): array
    {
        $json = (string) file_get_contents(__DIR__ . '/data/commerce.json');
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $planner = $data['planner'];
        $ids = $this->activeProductIds();
        $products = [];

        foreach ($this->productKeys($planner) as $key) {
            $id = $ids[$key] ?? null;
            if ($id !== null) {
                $products[$key] = $this->product($id, $data['products'][$key] ?? []);
            }
        }

        $link = $this->context->link;

        return [
            'rules' => $planner,
            'products' => $products,
            'cartUrl' => $link->getPageLink('cart'),
            'cartShowUrl' => $link->getPageLink('cart', null, null, ['action' => 'show']),
            'contactUrl' => $link->getPageLink('contact'),
            'colorUrl' => isset($ids['zement-color-lab']) ? $link->getProductLink($ids['zement-color-lab']) : null,
            'locale' => str_replace('_', '-', (string) $this->context->language->locale),
            'currency' => $this->context->currency->iso_code,
            'taxLabel' => $this->taxIncluded() ? 'incl' : 'excl',
        ];
    }

    /**
     * Claves que cita el planificador: capas, productos de preparación y protección, recetas,
     * acabados y decorativos.
     *
     * @return list<string>
     */
    private function productKeys(array $planner): array
    {
        $found = array_merge(array_keys($planner['layers']), array_keys($planner['decor']));
        $pending = [$planner];

        while ($pending !== []) {
            $node = array_pop($pending);
            foreach ($node as $name => $value) {
                if (in_array($name, ['product', 'finish'], true) && is_string($value)) {
                    $found[] = $value;
                } elseif (in_array($name, ['base', 'baseTile', 'layers'], true) && is_array($value)) {
                    $found = array_merge($found, array_column($value, 0));
                } elseif (in_array($name, ['finishes', 'over'], true) && is_array($value)) {
                    $found = array_merge($found, $value);
                } elseif ($name === 'products' && is_array($value)) {
                    // Malla: tipo → producto; tiempos: producto → esperas.
                    foreach ($value as $key => $item) {
                        $found[] = is_string($item) ? $item : (string) $key;
                    }
                } elseif (is_array($value)) {
                    $pending[] = $value;
                }
            }
        }

        $found[] = 'zement-color-lab';

        return array_values(array_unique($found));
    }

    /**
     * Productos activos por su clave (URL amigable en español, la del catálogo).
     *
     * @return array<string, int>
     */
    private function activeProductIds(): array
    {
        $shop = (int) $this->context->shop->id;
        $rows = Db::getInstance()->executeS(
            'SELECT pl.id_product, pl.link_rewrite FROM `' . _DB_PREFIX_ . 'product_lang` pl
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.id_product = pl.id_product AND ps.id_shop = ' . $shop . '
            WHERE ps.active = 1 AND pl.id_lang = ' . (int) Language::getIdByIso('es') . ' AND pl.id_shop = ' . $shop
        ) ?: [];

        return array_map('intval', array_column($rows, 'id_product', 'link_rewrite'));
    }

    /**
     * Nombre, ficha, foto y envases de un producto. Cada envase es una combinación (formato y,
     * si lo hay, color o acabado) con su tamaño y precio.
     *
     * @param array<string, array<string, mixed>> $info datos de ficha por idioma (commerce.json)
     *
     * @return array<string, mixed>
     */
    private function product(int $id, array $info): array
    {
        $idLang = (int) $this->context->language->id;
        $product = new Product($id, false, $idLang);
        $iso = $this->context->language->iso_code;
        $orderable = (bool) $product->available_for_order && (bool) $product->show_price;
        // Un solo formato no lleva atributo «Formato»: se toma el de la ficha.
        $label = (string) ($info[$iso]['format'] ?? $info['en']['format'] ?? '');
        $size = $this->size((string) ($info['es']['format'] ?? $label));
        $single = $size === null ? null : ['label' => $label] + $size;
        $packs = $this->combinations($id, $single);

        if ($packs === [] && $single !== null) {
            $packs[] = ['id' => 0, 'variant' => null, 'variantName' => null] + $single;
        }

        foreach ($packs as &$pack) {
            $pack['price'] = round(Product::getPriceStatic($id, $this->taxIncluded(), $pack['id'] ?: null), 2);
        }
        unset($pack);

        $cover = Product::getCover($id);
        $rewrite = (string) $product->link_rewrite;

        return [
            'id' => $id,
            'name' => (string) $product->name,
            'url' => $this->context->link->getProductLink($product),
            'image' => $cover ? $this->context->link->getImageLink($rewrite, $id . '-' . (int) $cover['id_image'], 'small_default') : null,
            'orderable' => $orderable,
            'minimal' => max(1, (int) $product->minimal_quantity),
            'packs' => $packs,
            'about' => $this->about((string) $product->description_short),
        ];
    }

    /**
     * «Qué es» del producto para el botón de información de la lista: el subtítulo y el resumen
     * de su ficha técnica, que la importación del catálogo pone en la descripción corta.
     *
     * @return array{title: string, text: string}|null
     */
    private function about(string $html): ?array
    {
        $title = '';
        if (preg_match('/<p class="zm-sheet__subtitle">(.*?)<\/p>/su', $html, $match)) {
            $title = $this->plain($match[1]);
            $html = str_replace($match[0], '', $html);
        }
        $text = $this->plain($html);
        if (mb_strlen($text) > 320) {
            // Hasta el último punto antes del límite, para no cortar una frase.
            $cut = mb_substr($text, 0, 320);
            $end = mb_strrpos($cut, '. ');
            $text = $end !== false && $end > 120 ? mb_substr($cut, 0, $end + 1) : rtrim($cut) . '…';
        }

        return $title === '' && $text === '' ? null : ['title' => $title, 'text' => $text];
    }

    private function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace('</p>', '</p> ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Combinaciones del producto: formato (nombre en el idioma, tamaño leído del nombre en
     * español; sin atributo de formato, `$single`) y el otro atributo, color o acabado:
     * `variant` es su clave estable, la del catálogo (catalog.json → variants, que es también
     * el nombre en inglés: Matt, Brass…), y `variantName` el nombre en el idioma de la página
     * («Mate», «Latón»…). La calculadora guarda la clave; `legacy` es el nombre en español que
     * guardaba antes, para traducir a la clave los proyectos y enlaces de entonces.
     *
     * @param array{label: string, size: float, unit: string}|null $single
     *
     * @return list<array{id: int, label: string, variant: string|null, variantName: string|null, legacy?: string, size: float, unit: string}>
     */
    private function combinations(int $id, ?array $single): array
    {
        $groups = json_decode((string) Configuration::get('ZEMENT_ATTRIBUTE_GROUPS'), true) ?: [];
        $formatGroup = (int) ($groups['format'] ?? 0);
        $idLang = (int) $this->context->language->id;
        $idEs = (int) Language::getIdByIso('es');
        // Sin inglés instalado, la clave es el nombre en español.
        $idEn = (int) Language::getIdByIso('en') ?: $idEs;
        $rows = Db::getInstance()->executeS(
            'SELECT pa.id_product_attribute, a.id_attribute_group, al.name, es.name AS name_es, en.name AS name_en
            FROM `' . _DB_PREFIX_ . 'product_attribute` pa
            JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pac ON pac.id_product_attribute = pa.id_product_attribute
            JOIN `' . _DB_PREFIX_ . 'attribute` a ON a.id_attribute = pac.id_attribute
            JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute AND al.id_lang = ' . $idLang . '
            JOIN `' . _DB_PREFIX_ . 'attribute_lang` es ON es.id_attribute = a.id_attribute AND es.id_lang = ' . $idEs . '
            LEFT JOIN `' . _DB_PREFIX_ . 'attribute_lang` en ON en.id_attribute = a.id_attribute AND en.id_lang = ' . $idEn . '
            WHERE pa.id_product = ' . $id . '
            ORDER BY a.position, pa.id_product_attribute'
        ) ?: [];

        $combinations = [];
        foreach ($rows as $row) {
            $combination = (int) $row['id_product_attribute'];
            $combinations[$combination] ??= ['id' => $combination, 'label' => '', 'variant' => null, 'variantName' => null];
            if ((int) $row['id_attribute_group'] === $formatGroup) {
                $size = $this->size((string) $row['name_es']);
                $combinations[$combination] = ['label' => (string) $row['name']] + ($size ?? []) + $combinations[$combination];
            } else {
                $key = (string) ($row['name_en'] ?? '') ?: (string) $row['name_es'];
                $combinations[$combination]['variant'] = $key;
                $combinations[$combination]['variantName'] = (string) $row['name'];
                if ((string) $row['name_es'] !== $key) {
                    $combinations[$combination]['legacy'] = (string) $row['name_es'];
                }
            }
        }

        if ($single !== null) {
            foreach ($combinations as &$combination) {
                if (!isset($combination['size'])) {
                    $combination = $single + $combination;
                }
            }
            unset($combination);
        }

        return array_values(array_filter($combinations, fn (array $combination): bool => isset($combination['size'])));
    }

    /** @return array{size: float, unit: string}|null */
    private function size(string $name): ?array
    {
        if (!preg_match(self::SIZE, $name, $match)) {
            return null;
        }

        $size = array_sum(array_map(fn (string $part): float => (float) str_replace(',', '.', $part), explode('+', $match[1])));
        $unit = $match[2];
        if ($unit === 'ml') {
            [$size, $unit] = [$size / 1000, 'L'];
        }

        return ['size' => $size, 'unit' => $unit];
    }

    private function taxIncluded(): bool
    {
        return (int) Product::getTaxCalculationMethod((int) $this->context->cookie->id_customer) !== PS_TAX_EXC;
    }
}
