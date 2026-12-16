{**
 * Ficha del cliente en el panel: acceso a los vídeos de aplicación.
 *}
<div class="col">
    <div class="card zm-video-access">
        <h3 class="card-header">
            <i class="material-icons" aria-hidden="true">video_library</i>
            Vídeos de aplicación
        </h3>
        <div class="card-body">
            <p class="mb-1">
                {if $zementAccess.isGranted}
                    <span class="badge badge-success">Con acceso</span>
                {else}
                    <span class="badge badge-secondary">Sin acceso</span>
                {/if}
            </p>
            <p class="text-muted">{$zementAccess.reason}</p>
            {if $zementAccess.canEdit}
                {if $zementAccess.isGranted}
                    <a class="btn btn-outline-secondary btn-sm" href="{$zementAccess.revokeUrl}">Retirar acceso</a>
                {else}
                    <a class="btn btn-primary btn-sm" href="{$zementAccess.grantUrl}">Dar acceso</a>
                {/if}
                {if $zementAccess.isManual}
                    <a class="btn btn-link btn-sm" href="{$zementAccess.resetUrl}">Volver al automático (por compras)</a>
                {/if}
            {/if}
        </div>
    </div>
</div>
