{**
 * Página del pedido de PrestaShop: estados del circuito y enlace a su ficha.
 *}
<div class="card mt-2">
    <div class="card-header">
        <h3 class="card-header-title">Circuito del pedido</h3>
    </div>
    <div class="card-body">
        {if $zementOps.isBlocked}
            <div class="alert alert-danger" role="alert">Bloqueado: {$zementOps.blockReason}</div>
        {/if}
        <dl class="mb-2">
            {foreach $zementOps.statuses as $status}
                <dt class="small text-muted">{$status.type}</dt>
                <dd><span class="badge badge-{$status.tone}">{$status.label}</span></dd>
            {/foreach}
        </dl>
        <a class="btn btn-outline-secondary btn-sm" href="{$zementOps.url}">Abrir la ficha del circuito</a>
    </div>
</div>
