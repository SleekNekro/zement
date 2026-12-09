{**
 * Línea del carrito: desplegable para cambiar de envase o de color (hookDisplayZementCartSwap).
 * Cada opción, la combinación (el precio por unidad ya sale en la línea). Lo maneja
 * views/js/cart-swap.js.
 *}
<label class="zm-swap">
    <span class="visually-hidden">{$zementCartSwap.label} · {$zementCartSwap.name}</span>
    <select class="form-select form-select-sm zm-swap__select"
        data-zm-cart-swap
        data-id-product="{$zementCartSwap.productId}"
        data-current="{$zementCartSwap.current}"
        data-qty="{$zementCartSwap.quantity}"
    >
        {foreach from=$zementCartSwap.options item=option}
            <option value="{$option.id}"{if $option.id == $zementCartSwap.current} selected{/if}>{$option.label}</option>
        {/foreach}
    </select>
</label>
