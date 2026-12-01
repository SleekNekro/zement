{**
 * Contador y orden del listado (Hummingbird, con #js-product-list-top, que PrestaShop vuelve a
 * pintar al ordenar). Zement: el contador es «N productos» (o «4 de 11 productos» con una gama
 * filtrada en el servidor, ?sub=) y guarda el total en data-zm-total para que listing.js lo
 * restituya al quitar los filtros; el orden, compacto, con su etiqueta.
 *}
{$zmSubs = $modules.zementcommerce.subfamilyFilter|default:null}
{$zmTotal = $listing.pagination.total_items|intval}
{capture assign='zmTotalText'}{if $zmTotal === 1}{l s='1 product' d='Shop.Theme.Catalog'}{else}{l s='%count% products' sprintf=['%count%' => $zmTotal] d='Shop.Theme.Catalog'}{/if}{/capture}

<div id="js-product-list-top">
  <div class="products__selection">
    {if $zmTotal > 0}
      <p class="products__count" data-zm-count data-zm-total="{$zmTotalText}">
        {if $zmSubs && $zmSubs.active}{$zmSubs.shown}{else}{$zmTotalText}{/if}
      </p>
    {/if}

    <div class="products__sort">
      {block name='sort_by'}
        {include file='catalog/_partials/sort-orders.tpl' sort_orders=$listing.sort_orders}
      {/block}

      {if !empty($listing.rendered_facets) && !isset($page.body_classes['layout-full-width'])}
        <button id="search_filter_toggler" class="products__filter-button btn btn-outline-primary js-search-toggler" data-bs-toggle="offcanvas" data-bs-target="#offcanvas-faceted">
          <i class="material-icons" aria-hidden="true">&#xE152;</i>
          {l s='Filter' d='Shop.Theme.Actions'}
        </button>
      {/if}
    </div>
  </div>
</div>
