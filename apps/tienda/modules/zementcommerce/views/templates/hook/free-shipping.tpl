{**
 * Carrito: cuánto falta para cada objetivo del pedido (hoy, el descuento profesional desde un
 * importe), con una barra de progreso. Ya no hay envío gratis (15/12/2026).
 *}
{foreach from=$zementCartGoals item=goal}
    <div class="zm-free-shipping">
        <p class="zm-free-shipping__text">{$goal.text}</p>
        <div class="zm-free-shipping__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{$goal.progress}" aria-label="{$goal.text}">
            <span style="width: {$goal.progress}%"></span>
        </div>
    </div>
{/foreach}
