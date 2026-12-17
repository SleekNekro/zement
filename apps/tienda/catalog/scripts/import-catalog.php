<?php

/**
 * Importa el catálogo de Zement en PrestaShop a partir de las fichas técnicas extraídas.
 *
 * Lee la carpeta preparada por import.sh dentro del contenedor:
 *   catalog.json         familias, tarifa (formatos con su PVP web sin IVA), descuentos e IVA
 *   products/<key>.json  contenido de la ficha en los 8 idiomas (extract_sheets.py)
 *   descriptions.json    descripción comercial de cada producto (titular y párrafo, 8 idiomas):
 *                        sustituye al resumen de la ficha junto al botón de compra
 *   images/<key>.jpg     muestra del efecto acabado, si la ficha la trae
 *   images/envases/<key>--<envase>-<tamaño>.png  foto del envase de cada formato (PNG
 *                        transparente; si no hay, vale la .jpg)
 *   images/envases/<key>--<envase>-<tamaño>--<valor>.png  la de cada color o acabado, si la hay
 *                        (import-envases.mjs)
 *   pdfs/<key>-<iso>.pdf ficha técnica original de cada idioma
 *   pdfs/<key>-sds[--<color>]-<iso>.pdf  hoja de seguridad de cada idioma (y color), con la lista
 *                        en pdfs/safety.json (stage_pdfs.py)
 *
 * Familias (categories): las que llevan «parent» son subfamilias de esa familia; el producto va
 * a su subfamilia (categoría por defecto) y también a la familia, para que la familia liste todos
 * sus productos. «hidden» desactiva la subfamilia. Cada familia se reconoce por su clave
 * (configuración ZEMENT_CATEGORIES, clave => id_category), así que se puede renombrar. La
 * lista de ps_mainmenu se sigue guardando por si se vuelve a enganchar ese módulo.
 *
 * Formatos («formats» en catalog.json): el primero da el precio del producto; con varios, se
 * crean como combinaciones del atributo «Formato», con el nombre del envase en cada idioma
 * (formatNames). Sin formatos no hay precio: se ve la ficha sin compra («Solicitar presupuesto»).
 * «variants» añade un segundo atributo (color o acabado, variantGroups): una combinación por
 * formato y valor, con el precio del formato. Los grupos de atributos se guardan en
 * ZEMENT_ATTRIBUTE_GROUPS (format, color, finish => id_attribute_group).
 *
 * Productos con «active»: false: se importan desactivados y sin visibilidad (no se venden de
 * momento; no se borran). «name» en un producto con ficha sustituye al nombre de la ficha.
 *
 * Descuentos (discounts): no hay descuentos por tipo de cliente (todos pagan el precio público;
 * decisión del 16/12/2026). Si hay descuento de palé (discounts.pallet; hoy null: el precio de
 * palé se pide a los comerciales), se crea un precio específico para todos desde el palé del
 * formato principal. Los cupones no se suman a él (zementcommerce, ZementBestDiscount).
 * Se rehacen en cada importación (se borran los precios específicos del producto que no son de
 * un cliente, un carrito o una regla de catálogo).
 *
 * IVA (tax): un grupo de reglas con el mismo tipo para los países de la lista; el resto, sin IVA.
 *
 * Es idempotente: el producto se reconoce por su URL amigable en español (= clave del JSON).
 * Al repetirlo se actualizan textos, familias, imagen y fichas PDF; no toca la referencia si ya
 * se ha puesto en el panel y catalog.json no trae otra.
 *
 * Precios (decisión del 16/12/2026): manda el panel. catalog.json solo da el precio inicial: un
 * producto que ya tiene precio lo conserva, y cada envase o variante que ya existía conserva su
 * precio final (se reconoce por sus atributos), aunque las combinaciones se rehagan. Solo los
 * productos, envases y variantes nuevos toman el precio de catalog.json. Con
 * --prices-from-catalog se vuelven a poner todos los de catalog.json (pisa los del panel).
 *
 * Uso: docker exec zement-prestashop-1 php /tmp/zement-catalog/scripts/import-catalog.php
 *      [--deactivate-others]    desactiva los productos y categorías de demostración
 *      [--prices-from-catalog]  pone los precios de catalog.json aunque se hayan cambiado en el panel
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require __DIR__ . '/ZementSheetHtml.php';

final class ZementCatalogImporter
{
    private const ROOT = '/tmp/zement-catalog';
    private const ATTACHMENT_NAME_SIZE = 32;
    // Límite de la descripción corta (PS_PRODUCT_SHORT_DESC_LIMIT, 800 de serie): el resumen junto
    // al botón de compra es el titular y el párrafo de descriptions.json, que puede pasar de 800.
    private const SHORT_DESC_LIMIT = 2000;

    /** Atributo de los formatos de venta, en los 8 idiomas. */
    private const FORMAT_GROUP = [
        'es' => 'Formato', 'en' => 'Format', 'de' => 'Gebinde', 'fr' => 'Format',
        'it' => 'Formato', 'pl' => 'Opakowanie', 'no' => 'Pakning', 'fi' => 'Pakkaus',
    ];

    /**
     * Nombre que ve el cliente del grupo «Formato» (carrito, pedido, correos): el mismo que pone la
     * ficha sobre los botones («Envase», Container en config/translations/zement.php).
     */
    private const FORMAT_PUBLIC = [
        'es' => 'Envase', 'en' => 'Container', 'de' => 'Gebinde', 'fr' => 'Contenant',
        'it' => 'Confezione', 'pl' => 'Opakowanie', 'no' => 'Emballasje', 'fi' => 'Pakkaus',
    ];

    /** «Hoja de seguridad» en cada idioma: lo que enseña la ficha del producto. */
    private const SAFETY_LABEL = [
        'es' => 'Hoja de seguridad', 'en' => 'Safety data sheet', 'de' => 'Sicherheitsdatenblatt',
        'fr' => 'Fiche de données de sécurité', 'it' => 'Scheda di sicurezza',
        'pl' => 'Karta charakterystyki', 'no' => 'Sikkerhetsdatablad', 'fi' => 'Käyttöturvallisuustiedote',
    ];

    /** Lo mismo, corto para el nombre del adjunto (máx. 32 caracteres con « (FR)»). */
    private const SAFETY_SHORT = [
        'es' => 'Hoja de seguridad', 'en' => 'Safety data sheet', 'de' => 'Sicherheitsdatenblatt',
        'fr' => 'Fiche de sécurité', 'it' => 'Scheda di sicurezza',
        'pl' => 'Karta charakterystyki', 'no' => 'Sikkerhetsdatablad', 'fi' => 'Käyttöturvallisuustiedote',
    ];

    /** Colores de las hojas de seguridad por color que no están en variantNames (Color Lab). */
    private const SAFETY_COLORS = [
        // Color Lab: los PDF traen los nombres en español.
        'amarillo' => ['es' => 'Amarillo', 'en' => 'Yellow', 'de' => 'Gelb', 'fr' => 'Jaune', 'it' => 'Giallo', 'pl' => 'Żółty', 'no' => 'Gul', 'fi' => 'Keltainen'],
        'amarillo-oxido' => ['es' => 'Amarillo óxido', 'en' => 'Yellow oxide', 'de' => 'Oxidgelb', 'fr' => 'Jaune oxyde', 'it' => 'Giallo ossido', 'pl' => 'Żółty tlenkowy', 'no' => 'Oksydgul', 'fi' => 'Oksidikeltainen'],
        'azul-marino' => ['es' => 'Azul marino', 'en' => 'Navy blue', 'de' => 'Marineblau', 'fr' => 'Bleu marine', 'it' => 'Blu marino', 'pl' => 'Granatowy', 'no' => 'Marineblå', 'fi' => 'Laivastonsininen'],
        'blanco' => ['es' => 'Blanco', 'en' => 'White', 'de' => 'Weiß', 'fr' => 'Blanc', 'it' => 'Bianco', 'pl' => 'Biały', 'no' => 'Hvit', 'fi' => 'Valkoinen'],
        'magenta' => ['es' => 'Magenta', 'en' => 'Magenta', 'de' => 'Magenta', 'fr' => 'Magenta', 'it' => 'Magenta', 'pl' => 'Magenta', 'no' => 'Magenta', 'fi' => 'Magenta'],
        'negro' => ['es' => 'Negro', 'en' => 'Black', 'de' => 'Schwarz', 'fr' => 'Noir', 'it' => 'Nero', 'pl' => 'Czarny', 'no' => 'Svart', 'fi' => 'Musta'],
        'rojo' => ['es' => 'Rojo', 'en' => 'Red', 'de' => 'Rot', 'fr' => 'Rouge', 'it' => 'Rosso', 'pl' => 'Czerwony', 'no' => 'Rød', 'fi' => 'Punainen'],
    ];

    /** @var array<string, array<string, string>>|null clave => color («» si no hay) => nombre en el PDF */
    private ?array $safety = null;

    /** @var array<string, array<string, string>> valor => iso => nombre (variantNames del catálogo) */
    private array $variantNames = [];

    /** @var array<string, array<string, string>> grupo => iso => nombre (formato + variantGroups) */
    private array $groupNames = [];

    /** @var array<string, int> grupo («format», «color», «finish») => id_attribute_group */
    private array $attributeGroups = [];

    /** @var array<string, string|null> clave de familia => clave de su familia padre */
    private array $parents = [];

    /** @var array<int, list<int>> id_category => productos en el orden de catalog.json */
    private array $categoryProducts = [];

    /** @var array<string, mixed> descriptions.json: clave => titular y párrafo por idioma */
    private array $descriptions = [];

    /** @var array<string, true> grupos de atributos ya guardados en esta importación */
    private array $savedGroups = [];

    /** @var array<string, array<string, string>> envase => iso => «Cubo de {size}» */
    private array $formatNames = [];

    private float $palletDiscount = 0.0;

    /** Precio del producto antes de esta importación: base de los impactos de sus combinaciones. */
    private float $previousPrice = 0.0;

    private int $taxGroup = 0;

    /** @var array<string, int> iso => id_lang */
    private array $languages = [];

    /** @var array<string, int> clave de familia => id_category */
    private array $categories = [];

    /** @var list<int> */
    private array $importedProducts = [];

    private int $homeCategory;

    public function __construct(private readonly bool $deactivateOthers, private readonly bool $pricesFromCatalog = false)
    {
        $this->homeCategory = (int) Configuration::get('PS_HOME_CATEGORY');
    }

    public function run(): void
    {
        $catalog = $this->readJson(self::ROOT . '/catalog.json');

        if ((int) Configuration::get('PS_PRODUCT_SHORT_DESC_LIMIT') < self::SHORT_DESC_LIMIT) {
            Configuration::updateValue('PS_PRODUCT_SHORT_DESC_LIMIT', self::SHORT_DESC_LIMIT);
        }

        foreach ($catalog['languages'] as $iso) {
            $id = (int) Language::getIdByIso($iso, true);
            if ($id === 0) {
                throw new RuntimeException("Idioma {$iso} sin instalar: ejecutar install-languages.php");
            }
            $this->languages[$iso] = $id;
        }

        $known = json_decode((string) Configuration::get('ZEMENT_CATEGORIES'), true) ?: [];
        foreach ($catalog['categories'] as $category) {
            $parent = $category['parent'] ?? null;
            if ($parent !== null && !isset($this->categories[$parent])) {
                throw new RuntimeException("La familia {$parent} tiene que ir antes que su subfamilia {$category['key']}");
            }
            $this->parents[$category['key']] = $parent;
            $this->categories[$category['key']] = $this->saveCategory($category, (int) ($known[$category['key']] ?? 0));
        }
        Configuration::updateValue('ZEMENT_CATEGORIES', json_encode($this->categories));

        $this->orderCategories();

        $this->groupNames = ['format' => self::FORMAT_GROUP]
            + array_filter($catalog['variantGroups'] ?? [], 'is_array');
        $this->attributeGroups = json_decode((string) Configuration::get('ZEMENT_ATTRIBUTE_GROUPS'), true) ?: [];
        $this->formatNames = array_filter($catalog['formatNames'], 'is_array');
        $this->palletDiscount = (float) ($catalog['discounts']['pallet'] ?? 0);
        $this->taxGroup = $this->saveTaxGroup($catalog['tax']);

        $this->descriptions = $this->readJson(self::ROOT . '/descriptions.json');
        $this->variantNames = array_filter($catalog['variantNames'] ?? [], 'is_array');

        foreach ($catalog['products'] as $entry) {
            // Sin ficha técnica todavía («sheet»: false): solo nombre y formatos.
            $sheet = ($entry['sheet'] ?? true) === false
                ? null
                : $this->readJson(self::ROOT . "/products/{$entry['key']}.json");
            $this->importedProducts[] = $this->saveProduct($entry, $sheet);
        }

        $this->orderProducts();
        Configuration::updateValue('ZEMENT_ATTRIBUTE_GROUPS', json_encode($this->attributeGroups));

        if ($this->deactivateOthers) {
            $this->deactivateOthers();
        }

        Tools::clearSf2Cache();
        echo count($this->importedProducts) . " productos importados.\n";
    }

    /**
     * Descripción de familia o subfamilia como HTML seguro. Formato de catalog.json:
     * { "lead": {idioma: texto}, "points": [ {idioma: texto}, … ] } → <p>lead</p><ul><li>…</li></ul>.
     * También admite el formato antiguo (texto plano por idioma) → <p>texto</p>. Todo se escapa:
     * el JSON nunca lleva HTML.
     *
     * @param array<string, mixed>|null $description
     */
    private function categoryDescription(?array $description, string $iso): string
    {
        if ($description === null) {
            return '';
        }
        $text = static fn (array $byLanguage): string => htmlspecialchars(
            (string) ($byLanguage[$iso] ?? $byLanguage['es'] ?? ''),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
        if (!isset($description['lead'])) {
            return '<p>' . $text($description) . '</p>';
        }
        $html = '<p>' . $text($description['lead']) . '</p>';
        $points = array_map(fn (array $point): string => '<li>' . $text($point) . '</li>', $description['points'] ?? []);

        return $points === [] ? $html : $html . '<ul>' . implode('', $points) . '</ul>';
    }

    /**
     * @param array<string, mixed> $data
     * @param int $knownId id guardado para su clave (0 = se busca por nombre o se crea)
     */
    private function saveCategory(array $data, int $knownId): int
    {
        $idEs = $this->languages['es'];
        $parentId = isset($data['parent']) ? $this->categories[$data['parent']] : $this->homeCategory;
        if ($knownId && !Validate::isLoadedObject(new Category($knownId))) {
            $knownId = 0;
        }
        if (!$knownId) {
            $row = Category::searchByNameAndParentCategoryId($idEs, $data['name']['es'], $parentId);
            $knownId = $row ? (int) $row['id_category'] : 0;
        }
        $existing = $knownId > 0;
        $category = new Category($existing ? $knownId : null);

        $category->id_parent = $parentId;
        // Subfamilia sin productos a la venta todavía («hidden»): creada, pero desactivada.
        $category->active = empty($data['hidden']);

        foreach ($this->languages as $iso => $idLang) {
            $name = $data['name'][$iso] ?? $data['name']['es'];
            $category->name[$idLang] = $name;
            $category->link_rewrite[$idLang] = Tools::str2url($name);
            $category->description[$idLang] = $this->categoryDescription($data['description'] ?? null, $iso);
        }

        $category->save();
        echo ($existing ? '= ' : '+ ') . (isset($data['parent']) ? '  subfamilia ' : 'familia ')
            . "{$data['key']} (id {$category->id})" . (empty($data['hidden']) ? '' : ' · oculta') . "\n";

        return (int) $category->id;
    }

    /**
     * Orden de catalog.json en el árbol de categorías (posición entre hermanas) y en la lista de
     * ps_mainmenu (hoy desenganchado de la cabecera).
     */
    private function orderCategories(): void
    {
        $db = Db::getInstance();
        $positions = [];

        foreach ($this->categories as $key => $id) {
            $parent = $this->parents[$key] ?? '';
            $position = $positions[$parent] ?? 0;
            $positions[$parent] = $position + 1;
            $db->update('category', ['position' => $position], 'id_category = ' . (int) $id);
            $db->update('category_shop', ['position' => $position], 'id_category = ' . (int) $id);
        }
        Category::regenerateEntireNtree();

        $families = array_filter(
            $this->categories,
            fn (string $key): bool => $this->parents[$key] === null,
            ARRAY_FILTER_USE_KEY
        );
        $items = implode(',', array_map(static fn (int $id): string => 'CAT' . $id, $families));
        Configuration::updateValue('MOD_BLOCKTOPMENU_ITEMS', $items);
    }

    /**
     * Ids de la familia del producto y de sus familias padre, de la más concreta a la general.
     *
     * @return list<int>
     */
    private function categoryPath(string $key): array
    {
        $path = [];
        for ($current = $key; $current !== null; $current = $this->parents[$current] ?? null) {
            $path[] = $this->categories[$current]
                ?? throw new RuntimeException("Familia desconocida: {$current}");
        }

        return $path;
    }

    /** Posición de los productos en cada familia y subfamilia: el orden de catalog.json. */
    private function orderProducts(): void
    {
        $db = Db::getInstance();

        foreach ($this->categoryProducts as $categoryId => $products) {
            foreach ($products as $position => $productId) {
                $db->update(
                    'category_product',
                    ['position' => $position],
                    'id_category = ' . (int) $categoryId . ' AND id_product = ' . (int) $productId
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $sheet
     */
    private function saveProduct(array $entry, ?array $sheet): int
    {
        $key = $entry['key'];
        $idEs = $this->languages['es'];
        $existingId = (int) Db::getInstance()->getValue(
            'SELECT id_product FROM `' . _DB_PREFIX_ . 'product_lang`
            WHERE id_lang = ' . $idEs . " AND link_rewrite = '" . pSQL($key) . "'"
        );
        $product = new Product($existingId ?: null, false);
        $categoryIds = $this->categoryPath($entry['category']);
        $categoryId = $categoryIds[0];
        $formats = $entry['formats'] ?? [];
        $hasPrice = $formats !== [];
        $isActive = ($entry['active'] ?? true) !== false;
        // Nombre comercial que sustituye al de la ficha (igual en los 8 idiomas).
        $rename = $sheet !== null ? ($entry['name'] ?? null) : null;

        foreach ($this->languages as $iso => $idLang) {
            $description = ZementSheetHtml::descriptionFor($this->descriptions, $key, $iso);

            if ($sheet === null) {
                // TODO: ficha técnica. Sin ella, solo el nombre y la descripción comercial si la hay.
                $product->name[$idLang] = $entry['name'];
                $product->link_rewrite[$idLang] = $iso === 'es' ? $key : Tools::str2url($entry['name']);
                $product->description_short[$idLang] = $description !== null
                    ? ZementSheetHtml::descriptionSummary($description)
                    : '';
                $product->description[$idLang] = '';
                $product->meta_title[$idLang] = $entry['name'];
                $product->meta_description[$idLang] = $description !== null
                    ? ZementSheetHtml::shorten($description['text'])
                    : '';
                continue;
            }

            $content = $sheet['languages'][$iso] ?? $sheet['languages']['es'];
            $html = new ZementSheetHtml($content, $sheet['languages']['es'] ?? null, $description);

            $name = $rename ?? $content['name'];
            $product->name[$idLang] = $name;
            $product->link_rewrite[$idLang] = $iso === 'es' ? $key : Tools::str2url($name);
            $product->description_short[$idLang] = $html->summary();
            $product->description[$idLang] = $html->body();
            $product->meta_title[$idLang] = $name;
            $product->meta_description[$idLang] = $html->metaDescription();
        }

        $product->id_category_default = $categoryId;
        $product->state = Product::STATE_SAVED;
        $product->visibility = $isActive ? 'both' : 'none';
        $product->condition = 'new';
        // Sin precio (TODO) no se enseña «0,00 €» ni el botón de compra: solo la ficha.
        $product->available_for_order = $hasPrice;
        $product->show_price = $hasPrice;
        $product->minimal_quantity = 1;

        // Precio del producto = PVP web (sin IVA) del formato principal; sin tarifa, 0 y sin compra.
        // Si ya tenía precio, manda el del panel (ver la cabecera).
        $this->previousPrice = (float) $product->price;
        $panelPrice = $existingId && !$this->pricesFromCatalog && (float) $product->price > 0 ? (float) $product->price : null;
        $product->price = $panelPrice ?? ($hasPrice ? (float) $formats[0]['price'] : 0);
        if (($entry['reference'] ?? null) !== null) {
            $product->reference = (string) $entry['reference'];
        }
        $product->id_tax_rules_group = $this->taxGroup;
        if (!$isActive) {
            // No se vende de momento: desactivado, no borrado.
            $product->active = false;
        } elseif (!$existingId || $hasPrice) {
            // Con precio se publica; uno nuevo sin precio también (se ve la ficha, sin compra).
            $product->active = true;
        }

        $product->save();
        $product->deleteCategories();
        $product->addToCategories($categoryIds);
        foreach ($categoryIds as $id) {
            $this->categoryProducts[$id][] = (int) $product->id;
        }
        // Fotos: primero el envase de cada formato (la del principal es la portada), después la
        // muestra del acabado de la ficha.
        // Con colores o acabados, cada uno puede tener su foto; si no, vale la del formato.
        $variants = $entry['variants'] ?? null;
        $packaging = array_map(fn (array $format): ?string => $this->packagingFile($key, $format), $formats);
        $variantPackaging = array_map(
            fn (array $format): array => array_map(
                fn (string $value): ?string => $this->packagingFile($key, $format, $value),
                $variants['values'] ?? []
            ),
            $formats
        );
        $packagingFiles = [];
        foreach (array_keys($formats) as $position) {
            $own = array_values(array_filter($variantPackaging[$position]));
            $packagingFiles = [...$packagingFiles, ...($own ?: array_filter([$packaging[$position]]))];
        }
        // Sin formatos de venta (sin precio todavía), «photo» dice qué envase enseñar.
        if ($formats === [] && is_array($entry['photo'] ?? null)) {
            $packagingFiles = array_filter([$this->packagingFile($key, $entry['photo'])]);
        }
        $imageIds = $this->replaceImages(
            $product,
            [...$packagingFiles, ...($sheet['images'] ?? [])],
            $key
        );
        if ($sheet !== null) {
            $this->replaceAttachments($product, $sheet, $key);
        } else {
            echo "  · {$key}: sin ficha técnica (TODO: ficha, textos e imagen)\n";
        }
        $main = $this->replaceFormats($product, $formats, $packaging, $imageIds, $variants, $variantPackaging);
        $this->replaceSpecificPrices($product, $hasPrice, $entry['pallet'] ?? null, $main);
        Search::indexation(false, (int) $product->id);

        echo ($existingId ? '= ' : '+ ') . "{$key} (id {$product->id})"
            . match (true) {
                !$isActive => ' · desactivado (no se vende de momento)',
                $hasPrice => ' · ' . number_format((float) $formats[0]['price'], 2, ',', '') . ' € sin IVA',
                default => ' · sin precio: se ve la ficha con «Solicitar presupuesto»',
            } . "\n";

        return (int) $product->id;
    }

    /**
     * Formatos de venta como combinaciones (atributo «Formato»), si hay más de uno o si el
     * producto tiene variantes. El nombre sale de formatNames (envase + tamaño) en cada idioma; el
     * precio de cada combinación es la diferencia con el del formato principal. Con «variants»
     * (color, acabado), una combinación por formato y valor, con el precio del formato.
     * Cada combinación enseña la foto de su color o acabado ($variantPackaging, por formato y
     * valor) o, si no la hay, la de su formato.
     *
     * @param list<array<string, mixed>> $formats
     * @param array{group: string, values: list<string>}|null $variants
     * @param list<list<string|null>> $variantPackaging
     *
     * @return int primera combinación del formato principal (0 si el producto no tiene combinaciones)
     */
    private function replaceFormats(
        Product $product,
        array $formats,
        array $packaging = [],
        array $imageIds = [],
        ?array $variants = null,
        array $variantPackaging = []
    ): int {
        // Precio final de cada combinación que ya existía, por sus atributos (manda el panel).
        $kept = $this->pricesFromCatalog ? [] : $this->combinationPrices($product);
        $product->deleteProductAttributes();

        if ($variants !== null && $formats === []) {
            echo "  ! variantes sin formatos: no se crean (hace falta un precio)\n";
            $variants = null;
        }
        if (count($formats) < 2 && $variants === null) {
            return 0;
        }

        $base = (float) $product->price;
        $main = 0;
        $values = $variants['values'] ?? [null];
        $withFormat = count($formats) > 1;

        foreach ($formats as $position => $format) {
            $names = [];
            foreach ($this->languages as $iso => $idLang) {
                $names[$idLang] = $this->formatName($format, $iso);
            }
            foreach ($values as $index => $value) {
                // Cada combinación enseña la foto de su envase (la de su color o acabado, si la
                // hay) y la muestra del acabado de la ficha, no los otros envases.
                $own = $variantPackaging[$position][$index] ?? $packaging[$position] ?? null;
                $others = array_filter([...$packaging, ...array_merge(...$variantPackaging)]);
                $images = array_values(array_filter(
                    $imageIds,
                    static fn (string $file): bool => $file === $own || !in_array($file, $others, true),
                    ARRAY_FILTER_USE_KEY
                ));

                $attributes = $withFormat ? [$this->attributeId('format', $names)] : [];
                if ($value !== null) {
                    $attribute = $this->attributeId($variants['group'], $this->variantName($value));
                    $attributes[] = $attribute;
                    // El selector ordena por la posición del atributo: la de variantNames, no la
                    // de creación (Cobre y Bronce los comparten varios productos).
                    // Variable propia: $position es la del formato (combinación por defecto y fotos).
                    $valuePosition = array_search($value, array_keys($this->variantNames), true);
                    if ($valuePosition !== false) {
                        Db::getInstance()->update('attribute', ['position' => (int) $valuePosition], 'id_attribute = ' . $attribute);
                    }
                }

                $combination = new Combination();
                $combination->id_product = (int) $product->id;
                $combination->reference = (string) ($format['reference'] ?? '');
                $finalPrice = $kept[$this->attributeKey($attributes)] ?? (float) $format['price'];
                $combination->price = $finalPrice - $base;
                $combination->minimal_quantity = 1;
                $combination->default_on = $position === 0 && $index === 0;
                $combination->add();
                $combination->setAttributes($attributes);
                StockAvailable::setQuantity((int) $product->id, (int) $combination->id, 0);
                if ($own !== null) {
                    $combination->setImages($images);
                }
                $main = $main ?: (int) $combination->id;
            }
        }

        Product::updateDefaultAttribute((int) $product->id);
        echo '  · ' . count($formats) . ' formatos'
            . ($variants === null ? '' : ' × ' . count($values) . " variantes ({$variants['group']})") . "\n";

        return $main;
    }

    /**
     * Precio final (sin IVA) de cada combinación del producto, por la clave de sus atributos.
     *
     * @return array<string, float>
     */
    private function combinationPrices(Product $product): array
    {
        $base = $this->previousPrice;
        $rows = Db::getInstance()->executeS(
            'SELECT pa.id_product_attribute, pa.price, pac.id_attribute FROM `' . _DB_PREFIX_ . 'product_attribute` pa
            JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pac ON pac.id_product_attribute = pa.id_product_attribute
            WHERE pa.id_product = ' . (int) $product->id
        ) ?: [];
        $attributes = [];
        $prices = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_product_attribute'];
            $attributes[$id][] = (int) $row['id_attribute'];
            $prices[$id] = $base + (float) $row['price'];
        }
        $kept = [];
        foreach ($attributes as $id => $ids) {
            $kept[$this->attributeKey($ids)] = $prices[$id];
        }

        return $kept;
    }

    /** @param list<int> $attributes */
    private function attributeKey(array $attributes): string
    {
        sort($attributes);

        return implode('-', $attributes);
    }

    /**
     * Nombre de un color o acabado en cada idioma: el de variantNames o, si no está, el nombre
     * comercial igual en todos. Un valor traducido es un atributo distinto del mismo valor sin
     * traducir (se reconocen por el nombre en español).
     *
     * @return array<int, string> id_lang => nombre
     */
    private function variantName(string $value): array
    {
        $names = [];
        foreach ($this->languages as $iso => $idLang) {
            $names[$idLang] = $this->variantNames[$value][$iso] ?? $value;
        }

        return $names;
    }

    /** @param array<string, mixed> $format «Cubo de 20 kg», «20 kg bucket»… */
    private function formatName(array $format, string $iso): string
    {
        $names = $this->formatNames[$format['container']]
            ?? throw new RuntimeException("Envase sin nombre en formatNames: {$format['container']}");

        return str_replace('{size}', (string) $format['size'], $names[$iso] ?? $names['es']);
    }

    /**
     * Valor de un atributo (formato, color, acabado) en su grupo; crea el grupo y el valor si no
     * existen. Los grupos de Zement se reconocen por ZEMENT_ATTRIBUTE_GROUPS, no por el nombre
     * (la instalación trae un «Color» de demostración).
     *
     * @param array<int, string> $names id_lang => nombre del valor
     */
    private function attributeId(string $groupKey, array $names): int
    {
        $db = Db::getInstance();
        $idEs = $this->languages['es'];
        $groupNames = $this->groupNames[$groupKey]
            ?? throw new RuntimeException("Grupo de variantes sin nombre en variantGroups: {$groupKey}");
        $groupId = (int) ($this->attributeGroups[$groupKey] ?? 0);

        if (!isset($this->savedGroups[$groupKey])) {
            if ($groupId && !Validate::isLoadedObject(new AttributeGroup($groupId))) {
                $groupId = 0;
            }
            if (!$groupId && $groupKey === 'format') {
                // Instalaciones anteriores: el grupo «Formato» se reconocía por su nombre.
                $groupId = (int) $db->getValue('SELECT id_attribute_group FROM `' . _DB_PREFIX_ . "attribute_group_lang`
                    WHERE id_lang = {$idEs} AND name = '" . pSQL(self::FORMAT_GROUP['es']) . "'");
            }
            $group = new AttributeGroup($groupId ?: null);
            foreach ($this->languages as $iso => $idLang) {
                $group->name[$idLang] = $groupNames[$iso] ?? $groupNames['es'];
                $public = $groupKey === 'format' ? self::FORMAT_PUBLIC : $groupNames;
                $group->public_name[$idLang] = $public[$iso] ?? $public['es'];
            }
            $group->group_type = 'radio';
            $group->save();
            $groupId = (int) $group->id;
            $this->attributeGroups[$groupKey] = $groupId;
            $this->savedGroups[$groupKey] = true;
        }

        $id = (int) $db->getValue('SELECT a.id_attribute FROM `' . _DB_PREFIX_ . 'attribute` a
            JOIN `' . _DB_PREFIX_ . "attribute_lang` al ON al.id_attribute = a.id_attribute AND al.id_lang = {$idEs}
            WHERE a.id_attribute_group = {$groupId} AND al.name = '" . pSQL($names[$idEs]) . "'");
        $attribute = new ProductAttribute($id ?: null);
        $attribute->id_attribute_group = $groupId;
        foreach ($names as $idLang => $name) {
            $attribute->name[$idLang] = mb_substr($name, 0, 128);
        }
        $attribute->save();

        return (int) $attribute->id;
    }

    /**
     * Descuento de palé como precio específico (ver la cabecera).
     *
     * @param int $main combinación del formato principal, al que se refiere el palé (0 = producto)
     */
    private function replaceSpecificPrices(Product $product, bool $hasPrice, ?int $pallet, int $main): void
    {
        $productId = (int) $product->id;
        Db::getInstance()->delete(
            'specific_price',
            "id_product = {$productId} AND id_customer = 0 AND id_cart = 0 AND id_specific_price_rule = 0"
        );

        if (!$hasPrice) {
            return;
        }

        // Sin descuento de palé (precio de palé solo bajo petición): no hay tramo por cantidad.
        if ($pallet === null || $this->palletDiscount <= 0) {
            return;
        }

        // TODO: palé de los demás formatos (la ficha solo da el del formato principal).
        $this->addDiscount($productId, $main, $pallet, $this->palletDiscount);
        echo "  · palé: desde {$pallet} uds., −{$this->palletDiscount} %\n";
    }

    private function addDiscount(int $productId, int $combination, int $fromQuantity, float $percent): void
    {
        $price = new SpecificPrice();
        $price->id_product = $productId;
        $price->id_product_attribute = $combination;
        $price->id_shop = 0;
        $price->id_currency = 0;
        $price->id_country = 0;
        $price->id_group = 0;
        $price->id_customer = 0;
        $price->from_quantity = $fromQuantity;
        $price->price = -1;
        $price->reduction = $percent / 100;
        $price->reduction_type = 'percentage';
        $price->reduction_tax = 1;
        $price->from = '0000-00-00 00:00:00';
        $price->to = '0000-00-00 00:00:00';
        $price->add();
    }

    /**
     * Grupo de reglas de IVA de catalog.json → tax: el mismo tipo en cada país de la lista.
     * Las reglas se rehacen en cada importación.
     *
     * @param array<string, mixed> $tax
     */
    private function saveTaxGroup(array $tax): int
    {
        $db = Db::getInstance();
        $rate = (float) $tax['rate'];

        $idTax = (int) $db->getValue('SELECT id_tax FROM `' . _DB_PREFIX_ . "tax`
            WHERE deleted = 0 AND active = 1 AND rate = {$rate} ORDER BY id_tax");
        if (!$idTax) {
            $newTax = new Tax();
            foreach ($this->languages as $idLang) {
                $newTax->name[$idLang] = 'IVA ' . rtrim(rtrim(number_format($rate, 2, ',', ''), '0'), ',') . ' %';
            }
            $newTax->rate = $rate;
            $newTax->active = true;
            $newTax->add();
            $idTax = (int) $newTax->id;
        }

        $idGroup = (int) $db->getValue('SELECT id_tax_rules_group FROM `' . _DB_PREFIX_ . "tax_rules_group`
            WHERE deleted = 0 AND name = '" . pSQL($tax['name']) . "'");
        $group = new TaxRulesGroup($idGroup ?: null);
        $group->name = $tax['name'];
        $group->active = true;
        $group->save();

        $db->delete('tax_rule', 'id_tax_rules_group = ' . (int) $group->id);
        foreach ($tax['countries'] as $iso) {
            $idCountry = (int) Country::getByIso($iso);
            if (!$idCountry) {
                throw new RuntimeException("País desconocido en tax.countries: {$iso}");
            }
            $rule = new TaxRule();
            $rule->id_tax_rules_group = (int) $group->id;
            $rule->id_country = $idCountry;
            $rule->id_state = 0;
            $rule->zipcode_from = '0';
            $rule->zipcode_to = '0';
            $rule->id_tax = $idTax;
            $rule->behavior = 0;
            $rule->description = '';
            $rule->add();
        }

        echo "IVA: «{$tax['name']}», {$rate} % en " . count($tax['countries']) . " países\n";

        return (int) $group->id;
    }

    /**
     * Foto del envase de un formato, si existe: «envases/<clave>--cubo-20-kg.png» (o .jpg); con
     * $value (color o acabado), la de ese valor: «envases/<clave>--bote-5-kg--gold.png».
     *
     * @param array<string, mixed> $format
     */
    private function packagingFile(string $key, array $format, ?string $value = null): ?string
    {
        $slug = static fn (string $text): string
            => trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
        $size = $slug((string) $format['size']);
        $suffix = $value === null ? '' : '--' . $slug($value);
        foreach (['png', 'jpg'] as $extension) {
            $file = "envases/{$key}--{$format['container']}-{$size}{$suffix}.{$extension}";
            if (is_file(self::ROOT . "/images/{$file}")) {
                return $file;
            }
        }

        return null;
    }

    /**
     * @param list<string> $files
     *
     * @return array<string, int> archivo => id_image
     */
    private function replaceImages(Product $product, array $files, string $key): array
    {
        $product->deleteImages();
        $ids = [];

        foreach ($files as $position => $file) {
            $source = self::ROOT . "/images/{$file}";
            if (!is_file($source)) {
                continue;
            }

            $image = new Image();
            $image->id_product = (int) $product->id;
            $image->position = $position + 1;
            $image->cover = $position === 0;

            foreach ($this->languages as $idLang) {
                $image->legend[$idLang] = mb_substr((string) $product->name[$idLang], 0, 128);
            }

            $image->add();
            $base = $image->getPathForCreation();
            copy($source, $base . '.jpg');

            // PrestaShop nombra .jpg todas las fotos; una PNG (envase transparente) se guarda en PNG
            // dentro, para no perder la transparencia, sea cual sea la configuración PS_IMAGE_QUALITY.
            $png = str_ends_with($file, '.png');
            foreach (ImageType::getImagesTypes('products') as $type) {
                ImageManager::resize(
                    $source,
                    $base . '-' . stripslashes($type['name']) . '.jpg',
                    (int) $type['width'],
                    (int) $type['height'],
                    $png ? 'png' : 'jpg',
                    $png
                );
            }
            $ids[$file] = (int) $image->id;
        }

        if (!$files) {
            echo "  · {$key}: sin imagen (TODO: foto de producto)\n";
        }

        return $ids;
    }

    /** @param array<string, mixed> $sheet */
    private function replaceAttachments(Product $product, array $sheet, string $key): void
    {
        $productId = (int) $product->id;
        // Solo las fichas de este producto (<clave>-<idioma>.pdf, <clave>-sds-<idioma>.pdf y
        // <clave>-sds--<color>-<idioma>.pdf): con LIKE '<clave>-%' la clave «zement-latex» borraba
        // también las de «zement-latex-flex».
        $old = Db::getInstance()->executeS(
            'SELECT id_attachment FROM `' . _DB_PREFIX_ . "attachment` WHERE file_name REGEXP '^"
            . pSQL($key) . "-(sds(--[a-z0-9-]+)?-)?[a-z]{2}\\\\.pdf$'"
        );

        foreach ($old as $row) {
            (new Attachment((int) $row['id_attachment']))->delete();
        }

        $ids = [];

        foreach (array_keys($this->languages) as $iso) {
            $source = self::ROOT . "/pdfs/{$key}-{$iso}.pdf";
            if (!is_file($source)) {
                echo "  ! falta la ficha {$key}-{$iso}.pdf\n";
                continue;
            }

            $content = $sheet['languages'][$iso];
            // «FICHA TÉCNICA» → «Ficha técnica»; en alemán los sustantivos van en mayúscula.
            $label = mb_strtolower($content['label']);
            $label = $iso === 'de'
                ? mb_convert_case($label, MB_CASE_TITLE)
                : mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
            $label = mb_substr($label, 0, self::ATTACHMENT_NAME_SIZE - 5) . ' (' . strtoupper($iso) . ')';

            $attachment = new Attachment();
            $attachment->file = sha1(uniqid($key . $iso, true));
            $attachment->file_name = "{$key}-{$iso}.pdf";
            $attachment->mime = 'application/pdf';
            $attachment->file_size = (int) filesize($source);

            foreach ($this->languages as $idLang) {
                $attachment->name[$idLang] = $label;
                $attachment->description[$idLang] = $content['name'] . ' · ' . $content['subtitle'];
            }

            copy($source, _PS_DOWNLOAD_DIR_ . $attachment->file);
            $attachment->add();
            $ids[] = (int) $attachment->id;
        }

        $ids = [...$ids, ...$this->addSafetySheets($key, $sheet)];

        Attachment::attachToProduct($productId, $ids);
        Product::updateCacheAttachment($productId);
    }

    /**
     * Hojas de seguridad del producto (pdfs/safety.json, de stage_pdfs.py): una por idioma, o una
     * por color e idioma. El nombre del adjunto (máx. 32 caracteres) es «<Hoja> (ES)», o el color
     * traducido al idioma de la página; la descripción, «Hoja de seguridad» en ese idioma, que es
     * lo que enseña la ficha (catalog/_partials/zement-sheet.tpl).
     *
     * @param array<string, mixed> $sheet
     *
     * @return list<int>
     */
    private function addSafetySheets(string $key, array $sheet): array
    {
        $this->safety ??= is_file(self::ROOT . '/pdfs/safety.json')
            ? $this->readJson(self::ROOT . '/pdfs/safety.json')
            : [];
        $variants = $this->safety[$key] ?? [];
        $ids = [];

        foreach ($variants as $variant => $original) {
            $suffix = $variant === '' ? '-sds' : "-sds--{$variant}";
            foreach (array_keys($this->languages) as $iso) {
                $fileName = "{$key}{$suffix}-{$iso}.pdf";
                $source = self::ROOT . "/pdfs/{$fileName}";
                if (!is_file($source)) {
                    echo "  ! falta la hoja de seguridad {$fileName}\n";
                    continue;
                }

                $attachment = new Attachment();
                $attachment->file = sha1(uniqid($fileName, true));
                $attachment->file_name = $fileName;
                $attachment->mime = 'application/pdf';
                $attachment->file_size = (int) filesize($source);

                foreach ($this->languages as $pageIso => $idLang) {
                    $attachment->name[$idLang] = $variant === ''
                        ? self::SAFETY_SHORT[$iso] . ' (' . strtoupper($iso) . ')'
                        : mb_substr($this->safetyVariantName((string) $variant, (string) $original, $pageIso), 0, self::ATTACHMENT_NAME_SIZE);
                    $attachment->description[$idLang] = self::SAFETY_LABEL[$pageIso];
                }

                copy($source, _PS_DOWNLOAD_DIR_ . $attachment->file);
                $attachment->add();
                $ids[] = (int) $attachment->id;
            }
        }

        return $ids;
    }

    /**
     * Color de la hoja de seguridad en el idioma de la página: el del selector (variantNames, con
     * el valor en minúsculas, «brass»), si no SAFETY_COLORS, si no el del PDF.
     */
    private function safetyVariantName(string $variant, string $original, string $iso): string
    {
        foreach ($this->variantNames as $value => $names) {
            if (strtolower((string) $value) === $variant && isset($names[$iso])) {
                return $names[$iso];
            }
        }

        return self::SAFETY_COLORS[$variant][$iso]
            ?? mb_convert_case(mb_strtolower($original), MB_CASE_TITLE);
    }

    private function deactivateOthers(): void
    {
        $db = Db::getInstance();
        $keep = implode(',', array_map('intval', $this->importedProducts));
        $categories = implode(',', array_map('intval', $this->categories));
        $protected = (int) Configuration::get('PS_ROOT_CATEGORY') . ',' . $this->homeCategory;

        $db->execute('UPDATE `' . _DB_PREFIX_ . "product` SET active = 0 WHERE id_product NOT IN ({$keep})");
        $db->execute('UPDATE `' . _DB_PREFIX_ . "product_shop` SET active = 0 WHERE id_product NOT IN ({$keep})");
        $db->execute(
            'UPDATE `' . _DB_PREFIX_ . "category` SET active = 0
            WHERE id_category NOT IN ({$categories},{$protected})"
        );

        echo "Productos y categorías de demostración desactivados (no borrados).\n";
    }

    /** @return array<string, mixed> */
    private function readJson(string $path): array
    {
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new RuntimeException("JSON no válido: {$path}");
        }

        return $data;
    }
}

(new ZementCatalogImporter(
    in_array('--deactivate-others', $argv, true),
    in_array('--prices-from-catalog', $argv, true),
))->run();
