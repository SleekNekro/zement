{**
 * Ficha de una operación: albarán de carga y fabricación (fase 3b). Datos de
 * AdminZementOpsController::deliveryData().
 *}
<div class="panel">
    <h3 class="panel-heading">Albarán de carga y fabricación</h3>
    {if !$zementOp.delivery.exists}
        <p>Aún no hay albarán. Se genera y se envía a Satine solo al autorizar el pedido.</p>
        {if $zementOp.delivery.canCreate && $zementOp.can.delivery}
            <form method="post" action="{$zementOp.formUrl}">
                <input type="hidden" name="zmAction" value="sendFactory">
                <button type="submit" class="btn btn-primary">Generar el albarán y enviarlo a Satine</button>
            </form>
        {/if}
    {else}
        <p>
            Albarán <strong>{$zementOp.delivery.number}</strong>
            · <a href="{$zementOp.delivery.pdfUrl}" target="_blank" rel="noopener">Ver el PDF</a>
            {if $zementOp.delivery.signedUrl} · <a href="{$zementOp.delivery.signedUrl}">Descargar el albarán firmado</a>{/if}
        </p>

        {if $zementOp.delivery.waiting}
            <div class="alert {if $zementOp.delivery.waiting.isOverdue}alert-warning{else}alert-info{/if}" role="status">
                <strong>{$zementOp.delivery.waiting.what}</strong>
                · {$zementOp.delivery.waiting.days} día{if $zementOp.delivery.waiting.days != 1}s{/if} laborable{if $zementOp.delivery.waiting.days != 1}s{/if}
                {if $zementOp.delivery.waiting.isOverdue}<br>{$zementOp.delivery.waiting.todo}{/if}
            </div>
        {/if}
        {if $zementOp.delivery.sendError}
            <div class="alert alert-warning" role="alert">No ha llegado a Satine ({$zementOp.delivery.attempts} intento{if $zementOp.delivery.attempts != 1}s{/if}): {$zementOp.delivery.sendError}</div>
        {/if}
        {if $zementOp.delivery.difference}
            <div class="alert alert-danger" role="alert"><strong>La carga no coincide con el pedido.</strong><br>{$zementOp.delivery.difference|escape:'html':'UTF-8'|nl2br}</div>
        {/if}

        <dl class="zm-ops-statuses">
            {foreach $zementOp.delivery.steps as $step}
                <div>
                    <dt>{$step.title}</dt>
                    <dd>{if $step.date}{$step.date}{else}<span class="zm-ops-tag zm-ops-tag--secondary">Pendiente</span>{/if}</dd>
                </div>
            {/foreach}
        </dl>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Artículo</th>
                        <th scope="col">Referencia</th>
                        <th scope="col" class="text-right">Pedido</th>
                        <th scope="col" class="text-right">Preparado</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $zementOp.delivery.lines as $line}
                        <tr{if $line.isDifferent} class="danger"{/if}>
                            <td>{$line.name}</td>
                            <td>{$line.reference}</td>
                            <td class="text-right">{$line.ordered}</td>
                            <td class="text-right">{$line.prepared}</td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        <p class="zm-ops-hint">
            Bultos: {$zementOp.delivery.packages|default:'—'}
            · Peso: {$zementOp.delivery.weight|default:'—'} (estimado {$zementOp.delivery.estimatedWeight})
            {if $zementOp.delivery.shippedOn} · Salida: {$zementOp.delivery.shippedOn}{/if}
            {if $zementOp.delivery.tracking} · Seguimiento: {$zementOp.delivery.tracking}{/if}
        </p>

        {if $zementOp.can.delivery}
            <div class="zm-ops-actions">
                {if $zementOp.delivery.canValidate}
                    <form method="post" action="{$zementOp.formUrl}" class="form-inline">
                        <input type="hidden" name="zmAction" value="validateShipment">
                        <label class="sr-only" for="zm-shipment-note">Cómo se ha resuelto la diferencia</label>
                        <input class="form-control" id="zm-shipment-note" name="note" placeholder="Cómo se ha resuelto la diferencia" maxlength="500" required>
                        <button type="submit" class="btn btn-success">Validar la salida</button>
                    </form>
                {/if}
                {if $zementOp.delivery.canRectify}
                    <form method="post" action="{$zementOp.formUrl}" class="form-inline" onsubmit="return confirm('¿Rectificar el albarán? Se anula y se envía a Satine uno nuevo con las líneas actuales del pedido.');">
                        <input type="hidden" name="zmAction" value="rectify">
                        <label class="sr-only" for="zm-rectify-reason">Motivo de la rectificación</label>
                        <input class="form-control zm-ops-reason" id="zm-rectify-reason" name="reason" placeholder="Motivo" maxlength="255" required>
                        <button type="submit" class="btn btn-default">Rectificar el albarán</button>
                    </form>
                {/if}
                {if $zementOp.delivery.canResend}
                    <form method="post" action="{$zementOp.formUrl}" onsubmit="return confirm('¿Reenviar a Satine? El enlace anterior dejará de funcionar.');">
                        <input type="hidden" name="zmAction" value="sendFactory">
                        <button type="submit" class="btn btn-default">Reenviar a Satine</button>
                    </form>
                {/if}
            </div>
            <p class="zm-ops-hint">Para rectificar, corrige antes el pedido en PrestaShop si cambian productos, cantidades o dirección: el albarán nuevo sale con el pedido tal y como esté.</p>
            <p class="zm-ops-hint">Si la carga coincide con el pedido, la salida se valida sola cuando Satine sube el albarán firmado: el pedido pasa a «Enviado» y el cliente recibe el correo con el albarán firmado y el seguimiento.</p>
        {/if}
    {/if}

    {if $zementOp.delivery.voided}
        <h4>Albaranes anulados</h4>
        <ul>
            {foreach $zementOp.delivery.voided as $old}
                <li><a href="{$old.pdfUrl}" target="_blank" rel="noopener">{$old.number}</a> · {$old.date} · {$old.employee}: {$old.reason}</li>
            {/foreach}
        </ul>
    {/if}
</div>
