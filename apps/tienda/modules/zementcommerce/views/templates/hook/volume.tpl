{**
 * Ficha: «Para pedidos de volumen, consulta nuestros descuentos» y el enlace al formulario de
 * contacto con el producto escrito (ZementCommerce::hookDisplayZementVolume).
 *}
<p class="zm-volume-note">
    {$zementStrings.volumeAsk}
    <a class="zm-volume-note__link" href="{$zementVolume.url|escape:'html':'UTF-8'}">{$zementStrings.volumeAskLink}</a>
</p>
