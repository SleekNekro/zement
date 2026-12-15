{**
 * Ficha: «Desde 36 uds. (un palé), nuestro equipo comercial te envía el precio» y el enlace para
 * pedirlo (el precio de palé no se publica). El enlace abre el formulario de contacto con el
 * mensaje escrito.
 *}
<p class="zm-pallet-note">
    {$zementPallet.text}
    <a class="zm-pallet-note__link" href="{$zementPallet.url|escape:'html':'UTF-8'}">{$zementStrings.palletAskLink}</a>
</p>
