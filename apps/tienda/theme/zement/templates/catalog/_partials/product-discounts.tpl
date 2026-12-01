{**
 * Descuentos por cantidad de la ficha (Zement): en lugar de la tabla de Hummingbird, el aviso de
 * palé del envase elegido con su botón «+ 1 palé» (módulo zementcommerce, displayZementPallet).
 * Conserva la clase js-product-discounts: PrestaShop lo vuelve a pintar al cambiar de envase.
 *}
{capture name='zm_pallet'}{if $product.show_price && $product.quantity_discounts|count}{hook h='displayZementPallet' product=$product}{/if}{/capture}
<section class="product__discounts js-product-discounts"{if !($smarty.capture.zm_pallet|trim)} hidden{/if}>
    {$smarty.capture.zm_pallet nofilter}
</section>
