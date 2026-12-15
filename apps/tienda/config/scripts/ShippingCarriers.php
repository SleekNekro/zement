<?php

/**
 * Transportistas y pesos de setup-shipping.php: zonas, grupos, impuestos y tramo de peso de los
 * transportistas del módulo zementshipping (nombres y textos: ZementShippingStrings del módulo).
 */

declare(strict_types=1);

final class ShippingCarriers
{
    /** Tramo único de peso, sin precio: el importe lo calcula el módulo. */
    private const RANGE_MAX_KG = 100000;

    /** Grupo de impuestos de la tienda (lo crea el importador del catálogo). */
    private const TAX_GROUP = 'IVA 21 % (UE)';

    /**
     * Crea o actualiza el transportista de un servicio (por su referencia, si ya existe).
     *
     * @param array{module: bool, name: array<string, string>, delay: array<string, string>} $definition
     */
    public static function save(string $service, array $definition, int $reference): Carrier
    {
        $existing = $reference ? Carrier::getCarrierByReference($reference) : false;
        $carrier = $existing instanceof Carrier ? $existing : new Carrier();
        $isModule = $definition['module'];

        $carrier->name = $definition['name']['es'];
        $carrier->active = true;
        $carrier->deleted = false;
        $carrier->url = '';
        $carrier->is_free = !$isModule;
        $carrier->shipping_handling = false;
        $carrier->range_behavior = 0;
        $carrier->is_module = $isModule;
        $carrier->shipping_external = $isModule;
        $carrier->need_range = $isModule;
        $carrier->external_module_name = $isModule ? 'zementshipping' : '';
        $carrier->shipping_method = $isModule ? Carrier::SHIPPING_METHOD_WEIGHT : Carrier::SHIPPING_METHOD_FREE;
        $carrier->position = array_search($service, array_keys(ZementShippingStrings::CARRIERS), true);
        foreach (Language::getLanguages(false) as $language) {
            $iso = $language['iso_code'];
            $carrier->delay[(int) $language['id_lang']] = $definition['delay'][$iso] ?? $definition['delay']['en'];
        }
        $carrier->save() || throw new RuntimeException("No se pudo guardar el transportista {$service}.");
        if (!$carrier->id_reference) {
            $carrier->id_reference = (int) $carrier->id;
            $carrier->save();
        }

        $carrier->setTaxRulesGroup(self::taxGroupId(), true);
        self::saveGroups($carrier);
        self::saveZones($carrier, $isModule);

        return $carrier;
    }

    /**
     * Pone a cada producto y combinación el peso de su envase.
     *
     * @param array{products: list<array<string, mixed>>, formatNames: array<string, array<string, string>>} $catalog
     *
     * @return int productos actualizados
     */
    public static function applyWeights(array $catalog): int
    {
        $db = Db::getInstance();
        $idEs = (int) Language::getIdByIso('es');
        $groups = json_decode((string) Configuration::get('ZEMENT_ATTRIBUTE_GROUPS'), true) ?: [];
        $formatGroup = (int) ($groups['format'] ?? 0);
        $updated = 0;

        foreach ($catalog['products'] as $entry) {
            $formats = $entry['formats'] ?? [];
            if ($formats === []) {
                continue;
            }
            $idProduct = (int) $db->getValue('SELECT id_product FROM `' . _DB_PREFIX_ . "product_lang`
                WHERE id_lang = {$idEs} AND link_rewrite = '" . pSQL($entry['key']) . "'");
            if (!$idProduct) {
                continue;
            }

            $base = self::formatWeight((string) $formats[0]['size']);
            $byName = [];
            foreach ($formats as $format) {
                $name = str_replace('{size}', (string) $format['size'], $catalog['formatNames'][$format['container']]['es']);
                $byName[$name] = self::formatWeight((string) $format['size']);
            }

            $product = new Product($idProduct);
            $product->weight = $base;
            $product->save();

            foreach ($product->getAttributeCombinations($idEs) as $row) {
                if ((int) $row['id_attribute_group'] !== $formatGroup) {
                    continue;
                }
                $combination = new Combination((int) $row['id_product_attribute']);
                $combination->weight = round(($byName[$row['attribute_name']] ?? $base) - $base, 6);
                $combination->save();
            }
            ++$updated;
        }

        return $updated;
    }

    /** Peso en kg de un tamaño de la tarifa: «20 kg», «14+1 kg», «5 L» (≈ kg), «250 ml»; si no, 0. */
    public static function formatWeight(string $size): float
    {
        if (!preg_match('/^([\d+.,\s]+)\s*(kg|l|ml)$/iu', trim($size), $match)) {
            return 0.0;
        }
        $amount = array_sum(array_map(
            static fn (string $part): float => (float) str_replace(',', '.', trim($part)),
            explode('+', $match[1])
        ));

        return strtolower($match[2]) === 'ml' ? $amount / 1000 : $amount;
    }

    /**
     * Borrado lógico de los transportistas que no son de Zement (los de demostración).
     *
     * @param list<int> $references los de Zement
     */
    public static function retireOthers(array $references): int
    {
        $retired = 0;
        foreach (Carrier::getCarriers((int) Language::getIdByIso('es'), false, false, false, null, Carrier::ALL_CARRIERS) as $row) {
            if (in_array((int) $row['id_reference'], $references, true)) {
                continue;
            }
            $carrier = new Carrier((int) $row['id_carrier']);
            $carrier->deleted = true;
            $carrier->active = false;
            $carrier->save();
            ++$retired;
        }

        return $retired;
    }

    private static function taxGroupId(): int
    {
        $id = (int) Db::getInstance()->getValue('SELECT id_tax_rules_group FROM `' . _DB_PREFIX_ . "tax_rules_group`
            WHERE deleted = 0 AND name = '" . pSQL(self::TAX_GROUP) . "'");

        return $id ?: throw new RuntimeException('Falta el grupo de impuestos «' . self::TAX_GROUP . '» (pnpm tienda:catalog).');
    }

    private static function saveGroups(Carrier $carrier): void
    {
        $groups = array_map(static fn (array $group): int => (int) $group['id_group'], Group::getGroups((int) Language::getIdByIso('es')));
        $carrier->setGroups($groups, true);
    }

    /**
     * Todas las zonas activas; a los del módulo, un tramo de peso sin precio (al crearlo,
     * PrestaShop le pone precio 0 en cada zona del transportista).
     */
    private static function saveZones(Carrier $carrier, bool $withRange): void
    {
        $db = Db::getInstance();
        $id = (int) $carrier->id;
        $db->delete('carrier_zone', "id_carrier = {$id}");
        $db->delete('delivery', "id_carrier = {$id}");
        $db->delete('range_weight', "id_carrier = {$id}");

        foreach (Zone::getZones(true) as $zone) {
            $carrier->addZone((int) $zone['id_zone']);
        }

        if ($withRange) {
            $range = new RangeWeight();
            $range->id_carrier = $id;
            $range->delimiter1 = 0;
            $range->delimiter2 = self::RANGE_MAX_KG;
            $range->add() || throw new RuntimeException("No se pudo crear el tramo de peso del transportista {$id}.");
        }
    }
}
