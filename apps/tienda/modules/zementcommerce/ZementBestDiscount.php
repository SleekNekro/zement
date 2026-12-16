<?php

/**
 * Norma de descuentos de Zement: un solo descuento por línea, siempre el mayor.
 *
 * PrestaShop aplica el porcentaje de un cupón sobre el precio ya rebajado (palé o un precio
 * específico), así que los sumaría. Aquí un cupón de porcentaje solo completa la línea hasta su
 * porcentaje contado sobre el precio sin rebajas: con palé −22 % y cupón −15 %, el cupón no
 * añade nada; con un precio específico −10 % y cupón −15 %, la línea queda en −15 %.
 *
 * Cupones afectados: porcentaje sobre el pedido, sobre un producto o sobre una selección de
 * productos, sin importe fijo, envío gratuito ni regalo (esos siguen el cálculo de PrestaShop).
 * Se usan los dos ganchos del núcleo para que el total del carrito (actionApplyCartRule) y el
 * importe que se muestra del cupón (actionGetCartRuleContextualValue) coincidan.
 */

declare(strict_types=1);

use PrestaShop\PrestaShop\Core\Cart\AmountImmutable;
use PrestaShop\PrestaShop\Core\Cart\CartRow;

final class ZementBestDiscount
{
    /** Cupones que siguen la norma: solo porcentaje, sobre pedido, producto o selección. */
    public static function handles(CartRule $rule): bool
    {
        // reduction_product: 0 pedido, > 0 un producto, -2 selección (-1, el más barato, no).
        $target = (int) $rule->reduction_product;

        return (float) $rule->reduction_percent > 0
            && (float) $rule->reduction_amount <= 0
            && !(int) $rule->free_shipping
            && !(int) $rule->gift_product
            && ($target >= 0 || $target === -2);
    }

    /**
     * Calculador del carrito: rebaja cada línea afectada solo hasta el porcentaje del cupón.
     *
     * @param array<string, mixed> $params parámetros de actionApplyCartRule
     */
    public static function apply(array &$params): void
    {
        $rule = $params['cart_rule'];
        if (!self::handles($rule)) {
            return;
        }

        $selection = self::selection($rule, $params['cart']);
        $percent = (float) $rule->reduction_percent / 100;
        foreach ($params['cart_rule_calculator']->getCartRows() as $row) {
            /** @var CartRow $row */
            $product = $row->getRowData();
            if (!self::concerns($rule, $product, $selection)) {
                continue;
            }
            $quantity = (int) $product['cart_quantity'];
            $final = $row->getFinalTotalPrice();
            $extra = new AmountImmutable(
                self::extra($final->getTaxIncluded(), (float) $product['price_without_reduction'] * $quantity, $percent),
                self::extra($final->getTaxExcluded(), (float) $product['price_without_reduction_without_tax'] * $quantity, $percent)
            );
            $row->applyFlatDiscount($extra);
            $params['cart_rule_data']->addDiscountApplied($extra);
        }

        $params['is_applied_by_modules'] = true;
    }

    /**
     * Importe del cupón que se muestra (resumen del carrito, pedido): el mismo cálculo.
     *
     * @param array<string, mixed> $params parámetros de actionGetCartRuleContextualValue
     */
    public static function contextualValue(array &$params): void
    {
        $rule = $params['cart_rule'];
        if (!self::handles($rule)) {
            return;
        }

        $context = $params['context'] ?? Context::getContext();
        $products = $params['package']['products'] ?? $context->cart->getProducts();
        $selection = self::selection($rule, $context->cart);
        $percent = (float) $rule->reduction_percent / 100;
        $useTax = (bool) $params['use_tax'];
        $value = 0.0;
        foreach ($products as $product) {
            if (!self::concerns($rule, $product, $selection)) {
                continue;
            }
            $quantity = (int) $product['cart_quantity'];
            $current = (float) ($useTax ? $product['total_wt'] : $product['total']);
            $base = (float) ($useTax ? $product['price_without_reduction'] : $product['price_without_reduction_without_tax']);
            $value += self::extra($current, $base * $quantity, $percent);
        }

        $params['contextualValueFromModules'] = $value;
    }

    /** Lo que falta para llegar al porcentaje del cupón sobre el precio sin rebajas (≥ 0). */
    private static function extra(float $current, float $base, float $percent): float
    {
        return max(0.0, $current - $base * (1 - $percent));
    }

    /**
     * Productos de la selección del cupón («idproducto-idcombinación»), o null si no es de selección.
     *
     * @return string[]|null
     */
    private static function selection(CartRule $rule, Cart $cart): ?array
    {
        if ((int) $rule->reduction_product !== -2) {
            return null;
        }
        $selected = $rule->checkProductRestrictionsFromCart($cart, true, false);

        return is_array($selected) ? $selected : [];
    }

    /**
     * @param array<string, mixed> $product línea del carrito
     * @param string[]|null $selection
     */
    private static function concerns(CartRule $rule, array $product, ?array $selection): bool
    {
        $target = (int) $rule->reduction_product;
        if ($target > 0) {
            return (int) $product['id_product'] === $target;
        }
        if ($selection !== null) {
            return in_array($product['id_product'] . '-' . $product['id_product_attribute'], $selection, true)
                || in_array($product['id_product'] . '-0', $selection, true);
        }

        return true;
    }
}
