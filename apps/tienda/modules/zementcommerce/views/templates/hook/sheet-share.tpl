{**
 * «Enviar por correo» junto a «Descargar ficha técnica» (catalog/_partials/zement-sheet.tpl):
 * la tienda envía el PDF adjunto a la dirección escrita. Funciona sin JavaScript (formulario
 * normal); views/js/sheet-share.js lo envía sin salir de la página.
 *
 * Va dentro del formulario de compra, que no admite otro dentro: los campos apuntan con
 * form="zm-sheet-share-form" al formulario vacío que el mismo gancho pinta fuera (part='form',
 * catalog/product.tpl).
 *}
{if $zementSheetPart == 'form'}
<form id="zm-sheet-share-form" method="post" action="{$zementSheetAction}" hidden></form>
{else}
<details class="zm-sheet-share" id="zm-sheet-share" data-zm-sheet-share data-zm-sending="{$zementSheetStrings.sending}" data-zm-error="{$zementSheetStrings.error}"{if $zementSheetResult} open{/if}>
  <summary class="zm-sheet-share__toggle">
    <i class="material-icons" aria-hidden="true">&#xE0BE;</i>
    {$zementSheetStrings.toggle}
  </summary>
  <div class="zm-sheet-share__form">
    <input type="hidden" form="zm-sheet-share-form" name="token" value="{$static_token}">
    <input type="hidden" form="zm-sheet-share-form" name="id_attachment" value="{$zementSheetAttachment|intval}">
    <label class="zm-sheet-share__label" for="zm-sheet-share-email">{$zementSheetStrings.email}</label>
    <div class="zm-sheet-share__row">
      <input class="form-control" form="zm-sheet-share-form" id="zm-sheet-share-email" type="email" name="email" required maxlength="255" autocomplete="email" inputmode="email" aria-describedby="zm-sheet-share-hint zm-sheet-share-status">
      <button type="submit" form="zm-sheet-share-form" class="btn btn-primary">{$zementSheetStrings.send}</button>
    </div>
    <p class="zm-sheet-share__hint" id="zm-sheet-share-hint">{$zementSheetStrings.hint}</p>
    <p class="zm-sheet-share__status{if $zementSheetResult && $zementSheetResult != 'sent'} zm-sheet-share__status--error{/if}" id="zm-sheet-share-status" role="status" data-zm-sheet-status>{if $zementSheetResult}{$zementSheetMessage}{/if}</p>
  </div>
</details>
{/if}
