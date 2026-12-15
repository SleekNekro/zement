{**
 * Bloque de descuentos de la ficha (Zement): en lugar de la tabla de Hummingbird, «Para pedidos de
 * volumen, consulta nuestros descuentos» con el enlace de contacto (módulo zementcommerce,
 * displayZementVolume). Conserva la clase js-product-discounts: PrestaShop lo vuelve a pintar al
 * cambiar de envase.
 *}
{capture name='zm_volume'}{if $product.show_price}{hook h='displayZementVolume' product=$product}{/if}{/capture}
<section class="product__discounts js-product-discounts"{if !($smarty.capture.zm_volume|trim)} hidden{/if}>
    {$smarty.capture.zm_volume nofilter}
</section>
