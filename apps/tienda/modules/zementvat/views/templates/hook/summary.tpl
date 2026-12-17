{**
 * Resumen del carrito y de la caja: compra sin IVA (NIF-IVA válido en VIES) o NIF-IVA pendiente
 * de validar (se cobra el IVA mientras tanto).
 *}
<p class="zm-vat-notice{if $zementVatExempt} zm-vat-notice--exempt{/if}" role="status">{$zementVatNotice|escape:'html':'UTF-8'}</p>
