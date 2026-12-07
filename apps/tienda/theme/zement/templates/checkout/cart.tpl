{**
 * Carrito (Zement), sobre el de Hummingbird. Único cambio: «Continuar comprando» lleva a la
 * última familia vista (assets/js/zement-nav.js); sin ella, o sin JavaScript, a la portada.
 *}
{extends file='parent:checkout/cart.tpl'}

{block name='continue_shopping'}
  <a class="cart__continue-shopping btn btn-outline-primary" href="{$urls.pages.index}" data-zm-last-listing>
    <i class="material-icons rtl-flip" aria-hidden="true">&#xE5C4;</i>
    {l s='Continue shopping' d='Shop.Theme.Actions'}
  </a>
{/block}
