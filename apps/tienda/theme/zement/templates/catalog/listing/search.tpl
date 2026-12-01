{**
 * Resultados de búsqueda: los de Hummingbird con la misma barra que las familias (contador y
 * orden en una fila, catalog/listing/category.tpl), sin filtros rápidos ni vista en tabla.
 *}
{extends file='parent:catalog/listing/search.tpl'}

{block name='product_list_top'}
  <div class="zm-toolbar">
    <div class="zm-toolbar__meta">{$smarty.block.parent}</div>
  </div>
{/block}
