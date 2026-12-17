{**
 * Precios de la ficha (Zement): el precio que ve la cuenta, grande, con «IVA incl.» o «sin IVA»
 * al lado; debajo, pequeño, el precio sin IVA cuando se muestra con IVA. Sustituye a la pastilla
 * «IVA incluido» y al «… sin IVA» sueltos de Hummingbird.
 *}
{extends file='parent:catalog/_partials/product-prices.tpl'}

{block name='product_price'}
    <div class="product__prices-block zm-price">
        {if $product.has_discount}
            <div class="product__discount-price zm-price__old">
                {hook h='displayProductPriceBlock' product=$product type="old_price"}
                <span class="product__regular-price">
                    <span class="visually-hidden">{l s='Regular price: ' d='Shop.Theme.Catalog'}</span>
                    {$product.regular_price}
                </span>
            </div>
        {/if}

        <p class="zm-price__main">
            <span class="product__price zm-price__amount">
                {capture name='custom_price'}{hook h='displayProductPriceBlock' product=$product type='custom_price' hook_origin='product_sheet'}{/capture}
                {if !empty($smarty.capture.custom_price)}
                    {$smarty.capture.custom_price nofilter}
                {else}
                    <span class="visually-hidden">{l s='Price: ' d='Shop.Theme.Catalog'}</span>
                    {$product.price}
                {/if}
            </span>
            {if $configuration.display_taxes_label && $configuration.taxes_enabled}
                <span class="zm-price__tax">{$product.labels.tax_short}</span>
            {/if}
        </p>

        {* Sin IVA aplicado (p. ej. empresa de la UE con NIF-IVA: zementvat), no se repite el precio. *}
        {if $priceDisplay == 0 && $configuration.taxes_enabled && $product.price_amount > $product.price_tax_exc}
            <p class="zm-price__alt">{$product.price_tax_excluded} {l s='Tax excluded' d='Shop.Theme.Global'}</p>
        {/if}

        {if $displayUnitPrice}
            <p class="product__unit-price zm-price__alt">
                {l s='(%unit_price%)' sprintf=['%unit_price%' => $product.unit_price_full] d='Shop.Theme.Catalog'}
            </p>
        {/if}

        {capture name='product_price_hooks'}{hook h='displayProductPriceBlock' product=$product type="price"}{hook h='displayProductPriceBlock' product=$product type="after_price"}{/capture}
        {if $smarty.capture.product_price_hooks|trim}
            <div class="product__tax-infos">{$smarty.capture.product_price_hooks nofilter}</div>
        {/if}
    </div>
{/block}
