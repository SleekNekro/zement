{**
 * Sellos del producto. Sin el de «Fuera de stock» cuando el producto aún no se vende
 * (sin precio: TODO en el catálogo): ahí no aporta nada y se repetiría en todo el listado.
 * Al profesional, sin los de descuento: el «−12 %» sería su tarifa, en todos los productos
 * (el precio tachado de la ficha ya lo explica).
 *}
{$zementFlags = []}
{$zementIsPro = !empty($modules.zementcommerce.isPro)}
{foreach from=$product.flags item=flag}
    {if ($flag.type !== 'out_of_stock' || $product.show_price) && !($zementIsPro && in_array($flag.type, ['discount', 'on-sale']))}
        {$zementFlags[] = $flag}
    {/if}
{/foreach}

{if !empty($zementFlags)}
    {block name='product_flags'}
        <ul class="product-flags js-product-flags">
            {foreach from=$zementFlags item=flag}
                <li class="badge {$flag.type}">{$flag.label nofilter}</li>
            {/foreach}
        </ul>
    {/block}
{/if}
