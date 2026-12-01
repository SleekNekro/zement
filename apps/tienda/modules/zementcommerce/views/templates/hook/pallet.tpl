{**
 * Ficha: aviso de palé del envase elegido y botón «+ 1 palé» (views/js/pallet.js), en lugar de
 * la tabla de descuentos por cantidad. Precio con el descuento real y el IVA de la cuenta.
 *}
<div class="zm-pallet-note">
    <p class="zm-pallet-note__text">
        {$zementStrings.palletNote|sprintf:$zementPallet.qty:$zementPallet.price}
        {if $zementPallet.saving}
            <span class="zm-pallet-note__saving">{$zementStrings.palletSave|sprintf:$zementPallet.saving|ucfirst}</span>
        {/if}
    </p>
    <button type="button" class="zm-qty__pallet zm-pallet" data-zm-pallet="{$zementPallet.qty}">
        {$zementStrings.dialogPallet|sprintf:$zementPallet.qty}
    </button>
</div>
