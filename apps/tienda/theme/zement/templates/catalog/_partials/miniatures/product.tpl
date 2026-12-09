{**
 * Miniatura de producto de Hummingbird, como tarjeta de escaparate (Zement):
 * - arriba, la foto cuadrada con las insignias (novedad, descuento); las normas de la ficha
 *   (EN 13813…) no van sobre la foto, solo en la ficha del producto;
 * - la familia (Microcemento, Imprimaciones…) en una casilla abajo a la izquierda de la foto
 *   (zementcommerce, familyNames), para que se sepa qué es aunque se vean todas las familias juntas;
 * - el nombre y, debajo, para qué sirve en una línea (zementcommerce, displayProductListReviews);
 * - precio («desde» con varios envases), envases y botón de compra a todo el ancho
 *   (zementcommerce, displayZementCardBuy). «IVA incl.» o «sin IVA» según la cuenta.
 * Si el módulo no tiene datos del producto, queda el pie de Hummingbird tal cual.
 * Textos: config/translations/zement.php («(tax incl.)» / «(tax excl.)»).
 *}
{extends file='parent:catalog/_partials/miniatures/product.tpl'}

{block name='product_miniature_top'}
  <div class="{$componentName}__top">
    {include file='catalog/_partials/product-flags.tpl'}

    {include file='catalog/_partials/miniatures/product-image.tpl'}

    {if isset($modules.zementcommerce.familyNames[$product.id_category_default])}
      <span class="{$componentName}__family">{$modules.zementcommerce.familyNames[$product.id_category_default]}</span>
    {/if}
  </div>
{/block}

{block name='product_miniature_bottom'}
  {if $configuration.display_taxes_label && $configuration.taxes_enabled}
    {assign var='zmTax' value=$product.labels.tax_short}
  {else}
    {assign var='zmTax' value=''}
  {/if}
  {capture name='zm_buy'}{hook h='displayZementCardBuy' product=$product tax=$zmTax}{/capture}

  {if $smarty.capture.zm_buy|trim}
    <div class="{$componentName}__bottom zm-card">
      <div class="{$componentName}__infos">
        <a class="{$componentName}__title" href="{$product.url}">{$product.name}</a>
        {hook h='displayProductListReviews' product=$product}
      </div>

      {$smarty.capture.zm_buy nofilter}
    </div>
  {else}
    {$smarty.block.parent}
  {/if}
{/block}

{block name='product_price' append}
  {if $configuration.display_taxes_label && $configuration.taxes_enabled}
    <span class="{$componentName}__tax">{$product.labels.tax_short}</span>
  {/if}
{/block}
