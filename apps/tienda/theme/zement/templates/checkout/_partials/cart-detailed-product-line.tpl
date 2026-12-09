{**
 * Línea del carrito (Zement), sobre la de Hummingbird: foto sobre blanco, nombre enlazado, envase y
 * color o acabado (con desplegable para cambiarlos: displayZementCartSwap, módulo zementcommerce),
 * precio por unidad (tachado si hay descuento) y aviso de palé (displayCartExtraProductInfo), cantidad con −/+, total de la línea a la
 * derecha y quitar con icono de papelera. Conserva las clases js-* y los data-* que usa el tema
 * para cambiar la cantidad y quitar la línea sin recargar.
 *}
<div class="product-line zm-line">
  <a class="zm-line__media" href="{$product.url}" tabindex="-1" aria-hidden="true">
    {* Sin foto propia PrestaShop da su imagen genérica («-default-»): en su lugar, la firma. *}
    {if $product.default_image && ($product.default_image.bySize.default_xs.url|replace:'-default-':'') == $product.default_image.bySize.default_xs.url}
      <img
        class="zm-line__img"
        src="{$product.default_image.bySize.default_xs.url}"
        srcset="{$product.default_image.bySize.default_xs.url}, {$product.default_image.bySize.default_md.url} 2x"
        width="{$product.default_image.bySize.default_xs.width}"
        height="{$product.default_image.bySize.default_xs.height}"
        loading="lazy"
        alt=""
      >
    {else}
      <span class="zm-line__placeholder"><img src="{$urls.theme_assets}img/zement-logo-navy.svg" alt="" width="2034" height="438" loading="lazy"></span>
    {/if}
  </a>

  <div class="zm-line__info">
    <a class="zm-line__name" href="{$product.url}" data-id_customization="{$product.id_customization|intval}">{$product.name}</a>

    {if is_array($product.customizations) && $product.customizations|count}
      {include file='catalog/_partials/product-customization-modal.tpl' product=$product}
    {/if}

    {* Envase o color: desplegable para cambiarlo (zementcommerce); si no hay, el texto. *}
    {capture name='zmSwap'}{hook h='displayZementCartSwap' product=$product}{/capture}
    {if $smarty.capture.zmSwap|trim}
      {$smarty.capture.zmSwap nofilter}
    {else}
      {foreach from=$product.attributes key="attribute" item="value"}
        <span class="zm-line__attr">{$attribute}: {$value}</span>
      {/foreach}
    {/if}

    <p class="zm-line__unit">
      {if $product.has_discount}
        <s class="zm-line__regular">{$product.regular_price}</s>
      {/if}
      <span class="zm-line__price">{$product.price}</span>
      <span class="zm-line__each">{l s='each' d='Shop.Theme.Checkout'}</span>
    </p>

    {hook h='displayCartExtraProductInfo' product=$product}
  </div>

  <div class="zm-line__qty quantity-button js-quantity-button">
    {if !empty($product.is_gift)}
      <span class="zm-line__gift">
        <i class="material-icons" aria-hidden="true">&#xE8B1;</i>{$product.quantity} {l s='Gift(s)' d='Shop.Theme.Checkout'}
      </span>
    {else}
      {include file='components/qty-input.tpl'
        attributes=[
          "class"=>"js-cart-line-product-quantity form-control",
          "name"=>"product-quantity-spin",
          "data-update-url"=>"{$product.update_quantity_url}",
          "data-product-id"=>"{$product.id_product}",
          "value"=>"{$product.quantity}",
          "min"=>"{$product.minimal_quantity}"
        ]
      }
    {/if}
  </div>

  {if empty($product.is_gift)}
    <p class="zm-line__total">{$product.total}</p>

    <a class="zm-line__remove js-remove-from-cart"
      rel="nofollow"
      href="{$product.remove_from_cart_url}"
      data-link-action="delete-from-cart"
      data-id-product="{$product.id_product|escape:'javascript'}"
      data-id-product-attribute="{$product.id_product_attribute|escape:'javascript'}"
      data-id-customization="{$product.id_customization|escape:'javascript'}"
      data-product-url="{$product.url|escape:'javascript'}"
      data-product-name="{$product.name|escape:'htmlall':'UTF-8'}"
      aria-label="{l s='Remove %productName% from cart' sprintf=['%productName%' => $product.name] d='Shop.Theme.Checkout'}"
    >
      <i class="material-icons" aria-hidden="true">&#xE872;</i>
      <span class="zm-line__remove-text">{l s='Remove' d='Shop.Theme.Checkout'}</span>
    </a>
  {/if}

  {block name='hook_cart_extra_product_actions'}
    {hook h='displayCartExtraProductActions' product=$product}
  {/block}
</div>
