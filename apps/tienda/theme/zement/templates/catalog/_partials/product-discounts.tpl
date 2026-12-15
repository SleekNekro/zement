{**
 * Bloque de descuentos de la ficha (Zement): en lugar de la tabla de Hummingbird, «¿Lo necesitas
 * por palés?» con el enlace para pedir precio (módulo zementcommerce, displayZementPallet).
 * Conserva la clase js-product-discounts: PrestaShop lo vuelve a pintar al cambiar de envase.
 *}
{capture name='zm_pallet'}{if $product.show_price}{hook h='displayZementPallet' product=$product}{/if}{/capture}
<section class="product__discounts js-product-discounts"{if !($smarty.capture.zm_pallet|trim)} hidden{/if}>
    {$smarty.capture.zm_pallet nofilter}
</section>
