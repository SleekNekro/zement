{**
 * Carrito: «Calcula el porte» con país y código postal (ZementShipping::hookDisplayZementShippingEstimate).
 * Formulario normal: vuelve al carrito con el porte de ese destino en el resumen.
 *}
<form class="zm-ship-estimate" id="zm-ship-estimate" action="{$zementEstimate.action|escape:'html':'UTF-8'}" method="post">
    <input type="hidden" name="token" value="{$static_token}">
    <p class="zm-ship-estimate__title">{$zementEstimate.strings.title}</p>
    <div class="zm-ship-estimate__fields">
        <label class="zm-ship-estimate__field" for="zm-ship-country">
            <span class="zm-ship-estimate__label">{$zementEstimate.strings.country}</span>
            <select class="form-select" id="zm-ship-country" name="country" autocomplete="country">
                {foreach from=$zementEstimate.countries key=iso item=name}
                    <option value="{$iso|escape:'html':'UTF-8'}"{if $iso === $zementEstimate.country} selected{/if}>{$name|escape:'html':'UTF-8'}</option>
                {/foreach}
            </select>
        </label>
        <label class="zm-ship-estimate__field" for="zm-ship-postcode">
            <span class="zm-ship-estimate__label">{$zementEstimate.strings.postcode}</span>
            <input class="form-control" id="zm-ship-postcode" type="text" name="postcode" value="{$zementEstimate.postcode|escape:'html':'UTF-8'}" autocomplete="postal-code" maxlength="12" required{if $zementEstimate.status === 'invalid'} aria-invalid="true"{/if}>
        </label>
        <button class="btn btn-outline-primary zm-ship-estimate__submit" type="submit">{$zementEstimate.strings.submit}</button>
    </div>
    <p class="zm-ship-estimate__message zm-ship-estimate__message--{$zementEstimate.status}" role="status">
        {$zementEstimate.message|escape:'html':'UTF-8'}
        {if $zementEstimate.status === 'quote'}
            <a href="{$zementEstimate.contact|escape:'html':'UTF-8'}">{$zementEstimate.strings.quoteLink}</a>.
        {/if}
    </p>
</form>
