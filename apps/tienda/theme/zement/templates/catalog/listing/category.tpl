{**
 * Listado de familia: el del tema padre con UNA sola barra sobre los productos. El contador y el
 * orden del tema (catalog/_partials/products-top.tpl) se pasan al módulo zementcommerce (gancho
 * displayZementListingTools), que los junta con los filtros rápidos (Textura) y la vista
 * «Tarjetas / Tabla». Si el módulo no pinta nada (familia de un solo producto), la barra lleva
 * solo el contador y el orden. La Gama (subfamilias) sigue en la cabecera de la familia.
 *}
{extends file='parent:catalog/listing/category.tpl'}

{block name='product_list_top'}
  {capture name='zm_list_top'}{$smarty.block.parent}{/capture}
  {capture name='zm_list_tools'}{hook h='displayZementListingTools' category=$category top=$smarty.capture.zm_list_top}{/capture}
  {if $smarty.capture.zm_list_tools|trim}
    {$smarty.capture.zm_list_tools nofilter}
  {else}
    <div class="zm-toolbar">
      <div class="zm-toolbar__meta">{$smarty.capture.zm_list_top nofilter}</div>
    </div>
  {/if}
{/block}
