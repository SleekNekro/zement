{**
 * Lista del carrito (Zement), sobre la de Hummingbird. Único cambio: el carrito vacío es un
 * estado propio con dos salidas (abrir «Compra por familia» o volver a la portada). Está aquí y no
 * en cart-empty.tpl porque el tema vuelve a pintar este bloque al quitar la última línea.
 *}
{block name='cart_detailed_product'}
  {* .cart-overview needed for JS *}
  <div class="cart__overview cart-overview js-cart"
    data-refresh-url="{url entity='cart' params=['ajax' => true, 'action' => 'refresh']}"
    tabindex="-1"
  >
    {if $cart.products}
      <div class="cart__list js-cart-list" role="list" aria-label="{l s='Products in cart' d='Shop.Theme.Checkout'}">
        {foreach from=$cart.products item=product}
          <div class="cart__item js-cart-item" role="listitem">
            {block name='cart_detailed_product_line'}
              {include file='checkout/_partials/cart-detailed-product-line.tpl' product=$product}
            {/block}
          </div>
        {/foreach}
      </div>
    {else}
      <div class="zm-cart-empty">
        <i class="material-icons zm-cart-empty__icon" aria-hidden="true">&#xE8CC;</i>
        <p class="zm-cart-empty__title">{l s='Your cart is empty' d='Shop.Theme.Checkout'}</p>
        <p class="zm-cart-empty__text">{l s='Choose by family or go back to the shop home page.' d='Shop.Theme.Checkout'}</p>
        <div class="zm-cart-empty__actions">
          {* Abre el menú de la cabecera (family-menu.tpl); sin JavaScript, lleva a la portada. *}
          <a class="btn btn-primary" href="{$urls.pages.index}" data-zm-open-shop-menu>
            <i class="material-icons" aria-hidden="true">&#xE5D2;</i>
            {l s='Shop by family' d='Shop.Theme.Checkout'}
          </a>
          {* A la última familia vista, si la hay (assets/js/zement-nav.js); si no, a la portada. *}
          <a class="btn btn-outline-primary" href="{$urls.pages.index}" data-zm-last-listing>{l s='Back to the shop' d='Shop.Theme.Checkout'}</a>
        </div>
      </div>
    {/if}
  </div>
{/block}
