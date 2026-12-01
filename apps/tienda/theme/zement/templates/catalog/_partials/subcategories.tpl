{**
 * Zement: en una familia con subfamilias, las subfamilias no son páginas aparte sino un filtro
 * («Gama») de la misma página: cada una es un enlace a la familia con `?sub=<clave>` (módulo
 * zementcommerce, ZementSubfamilies). El servidor ya pinta la página filtrada (oculta las tarjetas
 * de las otras subfamilias), así que funciona sin JavaScript; con él (views/js/listing.js), el
 * filtro cambia sin recargar, junto a «Textura» y la vista en tabla, y actualiza la dirección.
 * Con una sola gama visible no se muestra (no hay nada que elegir). El número de productos
 * («4 de 11 productos») va en la barra del listado (products-top.tpl).
 * En el resto de categorías, la lista de subcategorías de Hummingbird.
 *}
{$zmSubs = $modules.zementcommerce.subfamilyFilter|default:null}

{if $zmSubs}
  {if $zmSubs.items|count > 1}
  <div class="zm-subs" data-zm-subs data-zm-active="{$zmSubs.active|default:''}" data-zm-family="{$zmSubs.familyName}">
    <span class="zm-listing__label" id="zm-subs-label">{$zmSubs.label}</span>
    <ul class="zm-subs__list" aria-labelledby="zm-subs-label">
      <li>
        <a class="zm-chip" href="{$zmSubs.allUrl}" data-zm-sub=""{if !$zmSubs.active} aria-current="true"{/if}>{$zmSubs.allLabel}</a>
      </li>
      {foreach from=$zmSubs.items item=item}
        <li>
          <a class="zm-chip" href="{$item.url}" data-zm-sub="{$item.key}" data-zm-sub-name="{$item.name}"{if $item.active} aria-current="true"{/if}>{$item.name}</a>
        </li>
      {/foreach}
    </ul>

    {* Descripción de cada gama (la genera la importación del catálogo, escapada): se ve la activa. *}
    {foreach from=$zmSubs.items item=item}
      {if $item.description}
        <div class="zm-subs__desc rich-text" data-zm-sub-desc="{$item.key}"{if !$item.active} hidden{/if}>{$item.description nofilter}</div>
      {/if}
    {/foreach}

    {if $zmSubs.active && $zmSubs.hide}
      {* Sin JavaScript: el servidor oculta las tarjetas de las otras subfamilias. *}
      <style data-zm-sub-style>
        {foreach from=$zmSubs.hide item=id name=zmHide}#js-product-list .products > :has([data-id-product="{$id|intval}"]){if !$smarty.foreach.zmHide.last}, {/if}{/foreach} { display: none; }
      </style>
    {/if}
  </div>
  {/if}
{else}
  {include file='parent:catalog/_partials/subcategories.tpl'}
{/if}
