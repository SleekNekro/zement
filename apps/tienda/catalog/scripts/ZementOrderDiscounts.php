<?php

/**
 * Descuento de un grupo profesional que solo se aplica desde un importe mínimo del pedido
 * (catalog.json → discounts.groups.<grupo>.minOrder, en euros sin IVA): una regla de carrito sin
 * código, solo para ese grupo, que se aplica sola cuando el carrito llega al mínimo.
 *
 * - No se suma al precio de palé: zementcommerce (ZementBestDiscount) hace que la regla solo
 *   complete cada línea hasta su porcentaje sobre el precio sin rebajas.
 * - Las reglas se guardan en ZEMENT_ORDER_DISCOUNTS (id_group => id_cart_rule, percent,
 *   minOrder) para reutilizarlas al repetir la importación y para los avisos de la tienda
 *   («Mi cuenta», «te faltan X €» en el carrito). Si un grupo deja de tener mínimo, su regla se
 *   desactiva.
 *
 * Lo usa import-catalog.php (pnpm tienda:catalog).
 */

declare(strict_types=1);

final class ZementOrderDiscounts
{
    public const CONFIG = 'ZEMENT_ORDER_DISCOUNTS';

    /** Nombre de la regla (lo ve el cliente en el carrito y en la factura). */
    private const NAMES = [
        'es' => 'Tarifa %s (−%s %%)',
        'en' => '%s rate (−%s %%)',
        'de' => 'Tarif %s (−%s %%)',
        'fr' => 'Tarif %s (−%s %%)',
        'it' => 'Tariffa %s (−%s %%)',
        'pl' => 'Cennik %s (−%s %%)',
        'no' => 'Pris %s (−%s %%)',
        'fi' => 'Hinnasto %s (−%s %%)',
    ];

    /**
     * @param array<int, array{name: string, percent: float, minOrder: float}> $groups id_group => regla
     * @param array<string, int> $languages iso => id_lang
     */
    public static function save(array $groups, array $languages): void
    {
        $saved = json_decode((string) Configuration::get(self::CONFIG), true) ?: [];
        $currency = (int) Currency::getIdByIsoCode('EUR') ?: (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $result = [];

        foreach ($groups as $idGroup => $rule) {
            $cartRule = new CartRule((int) ($saved[$idGroup]['id'] ?? 0) ?: null);
            $percent = rtrim(rtrim(number_format($rule['percent'], 2, ',', ''), '0'), ',');
            foreach ($languages as $iso => $idLang) {
                $cartRule->name[$idLang] = sprintf(self::NAMES[$iso] ?? self::NAMES['en'], $rule['name'], $percent);
            }
            $cartRule->description = "Catálogo (pnpm tienda:catalog): {$rule['name']}, −{$percent} % desde {$rule['minOrder']} € sin IVA.";
            $cartRule->code = '';
            $cartRule->highlight = false;
            $cartRule->active = true;
            $cartRule->quantity = 1000000;
            $cartRule->quantity_per_user = 1000000;
            $cartRule->priority = 1;
            $cartRule->partial_use = false;
            $cartRule->date_from = '2026-01-01 00:00:00';
            $cartRule->date_to = '2099-12-31 23:59:59';
            $cartRule->minimum_amount = $rule['minOrder'];
            $cartRule->minimum_amount_tax = false;
            $cartRule->minimum_amount_currency = $currency;
            $cartRule->minimum_amount_shipping = false;
            $cartRule->group_restriction = true;
            $cartRule->reduction_percent = $rule['percent'];
            $cartRule->reduction_amount = 0;
            $cartRule->reduction_product = 0;
            $cartRule->reduction_exclude_special = false;
            $cartRule->free_shipping = false;
            $cartRule->save();

            $id = (int) $cartRule->id;
            $db = Db::getInstance();
            $db->delete('cart_rule_group', 'id_cart_rule = ' . $id);
            $db->insert('cart_rule_group', ['id_cart_rule' => $id, 'id_group' => (int) $idGroup]);

            $result[$idGroup] = ['id' => $id, 'percent' => $rule['percent'], 'minOrder' => $rule['minOrder']];
            echo "  · {$rule['name']}: −{$percent} % en pedidos desde {$rule['minOrder']} € sin IVA (regla de carrito {$id})\n";
        }

        foreach ($saved as $idGroup => $old) {
            if (!isset($result[$idGroup])) {
                $cartRule = new CartRule((int) $old['id']);
                if (Validate::isLoadedObject($cartRule)) {
                    $cartRule->active = false;
                    $cartRule->save();
                }
            }
        }

        Configuration::updateValue(self::CONFIG, json_encode($result));
    }
}
