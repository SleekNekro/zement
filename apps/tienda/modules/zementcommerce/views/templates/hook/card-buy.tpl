{**
 * Tarjeta de producto: precio, envases y botón de compra (hookDisplayZementCardBuy).
 * Sin JavaScript, los envases son etiquetas y el botón añade el marcado (el que abre la ficha).
 * Con views/js/card.js se eligen en la tarjeta: cambian el precio y la combinación, y el botón
 * abre una ventana para elegir envase y cantidad antes de añadir.
 *}
<div class="zm-buy" data-zm-buy>
    {if $zementBuy.showPrice}
        <p class="zm-buy__price" aria-label="{$zementStrings.cardPrice|sprintf:$zementBuy.name}">
            {if $zementBuy.from}<span class="zm-buy__from" data-zm-buy-from>{$zementStrings.cardFrom}</span>{/if}
            <span class="zm-buy__amount" data-zm-buy-amount>{$zementBuy.price}</span>
            {if $zementBuy.tax}<span class="zm-buy__tax">{$zementBuy.tax}</span>{/if}
        </p>
    {/if}

    {if $zementBuy.formats}
        <ul class="zm-buy__formats" aria-label="{$zementStrings.cardFormats}"{if $zementBuy.selectable} data-zm-buy-formats{/if}>
            {foreach from=$zementBuy.formats item=format}
                <li>
                    <span class="zm-buy__format"
                        {if $zementBuy.selectable}
                            data-zm-buy-format="{$format.id}" data-zm-buy-price="{$format.price}"
                            data-zm-buy-selected="{if $format.id == $zementBuy.selected}true{else}false{/if}"
                        {/if}>{$format.label}</span>
                </li>
            {/foreach}
        </ul>
    {/if}

    <div class="zm-buy__actions">
        {if $zementBuy.orderable && !$zementBuy.variant}
            {* Con JS, el botón abre la ventana de cantidad (card.js); sin JS, añade 1 envase. *}
            <form class="zm-buy__form" action="{$urls.pages.cart}" method="post"
                {if $zementBuy.dialog}data-zm-buy-dialog="{$zementBuy.dialog|json_encode|escape:'html':'UTF-8'}"
                    data-zm-buy-tax="{$zementBuy.tax|escape:'html':'UTF-8'}"{/if}>
                <input type="hidden" name="id_product" value="{$zementBuy.productId}">
                {if $zementBuy.selected}
                    <input type="hidden" name="id_product_attribute" value="{$zementBuy.selected}" data-zm-buy-attribute>
                {/if}
                <input type="hidden" name="qty" value="{$zementBuy.minimal}" data-zm-buy-qty>
                <input type="hidden" name="token" value="{$static_token}">
                <input type="hidden" name="add" value="1">
                <input type="hidden" name="action" value="update">
                <button type="submit" class="btn btn-primary zm-buy__button" data-button-action="add-to-cart"
                    aria-label="{$zementStrings.cardAdd|sprintf:$zementBuy.name}">
                    <i class="material-icons" aria-hidden="true">&#xe854;</i>
                    {l s='Add to cart' d='Shop.Theme.Actions'}
                </button>
            </form>
        {elseif $zementBuy.orderable}
            <a class="btn btn-primary zm-buy__button" href="{$zementBuy.url}">{$zementBuy.variant}</a>
        {elseif !$zementBuy.showPrice}
            <a class="btn btn-primary zm-buy__button" href="{$zementBuy.quote}">{$zementStrings.quote}</a>
        {else}
            <a class="btn btn-outline-primary zm-buy__button" href="{$zementBuy.url}">{l s='See details' d='Shop.Theme.Actions'}</a>
        {/if}
    </div>
</div>
