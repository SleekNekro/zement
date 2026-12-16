{**
 * Ficha de una operación del circuito: pedido, estados, cobros, acciones e historial.
 * Los permisos y los motivos de bloqueo vienen calculados del controlador.
 *}
<div class="zm-ops">
    <p>
        <a href="{$zementOp.listUrl}">&larr; Volver al circuito</a>
        &nbsp;·&nbsp;
        <a href="{$zementOp.orderUrl}">Abrir el pedido en PrestaShop</a>
    </p>

    {if $zementOp.isBlocked}
        <div class="alert alert-danger" role="alert"><strong>Pedido bloqueado:</strong> {$zementOp.blockReason}</div>
    {/if}

    <div class="panel">
        <h3 class="panel-heading">Pedido {$zementOp.reference} · {$zementOp.date}</h3>
        <dl class="zm-ops-statuses">
            {foreach $zementOp.statuses as $status}
                <div>
                    <dt>{$status.type}</dt>
                    <dd><span class="zm-ops-tag zm-ops-tag--{$status.tone}">{$status.label}</span></dd>
                </div>
            {/foreach}
        </dl>

        <div class="row">
            <div class="col-md-6">
                <h4>Cliente</h4>
                <p>
                    <a href="{$zementOp.customer.url}">{$zementOp.customer.name}</a>
                    {if $zementOp.customer.company}<br>{$zementOp.customer.company}{/if}
                    {if $zementOp.customer.taxId}<br>NIF / CIF: {$zementOp.customer.taxId}{/if}
                    <br>{$zementOp.customer.email}
                    {if $zementOp.customer.phone}<br>{$zementOp.customer.phone}{/if}
                </p>
            </div>
            <div class="col-md-6">
                <h4>Direcciones</h4>
                <p><strong>Facturación:</strong> {$zementOp.customer.invoiceAddress}</p>
                <p><strong>Entrega:</strong> {$zementOp.customer.deliveryAddress}</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Artículo</th>
                        <th scope="col">Referencia</th>
                        <th scope="col" class="text-right">Cantidad</th>
                        <th scope="col" class="text-right">Precio</th>
                        <th scope="col" class="text-right">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $zementOp.lines as $line}
                        <tr>
                            <td>{$line.name}</td>
                            <td>{$line.reference}</td>
                            <td class="text-right">{$line.quantity}</td>
                            <td class="text-right">{$line.unit}</td>
                            <td class="text-right">{$line.total}</td>
                        </tr>
                    {/foreach}
                </tbody>
                <tfoot>
                    <tr><th scope="row" colspan="4" class="text-right">Productos</th><td class="text-right">{$zementOp.totals.products}</td></tr>
                    {if $zementOp.totals.discounts}
                        <tr><th scope="row" colspan="4" class="text-right">Descuentos</th><td class="text-right">{$zementOp.totals.discounts}</td></tr>
                    {/if}
                    <tr><th scope="row" colspan="4" class="text-right">Portes (aparte)</th><td class="text-right">{$zementOp.totals.shipping}</td></tr>
                    <tr><th scope="row" colspan="4" class="text-right">IVA incluido</th><td class="text-right">{$zementOp.totals.tax}</td></tr>
                    <tr><th scope="row" colspan="4" class="text-right">Total</th><td class="text-right"><strong>{$zementOp.totals.total}</strong></td></tr>
                </tfoot>
            </table>
        </div>
        <p class="zm-ops-hint">Tarifa aplicada (unidad, palé combinado, completo o ≥10 palés): TODO, falta la tabla de tramos de Zement.</p>
    </div>

    <div class="panel">
        <h3 class="panel-heading">Cobro</h3>
        <dl class="zm-ops-statuses">
            <div><dt>Forma de pago</dt><dd>{$zementOp.paymentMethod|default:'—'}</dd></div>
            <div><dt>Esperado</dt><dd>{$zementOp.expected}</dd></div>
            <div><dt>Recibido</dt><dd>{$zementOp.received}</dd></div>
            <div><dt>Pendiente</dt><dd>{$zementOp.outstanding}</dd></div>
            {if $zementOp.validated}<div><dt>Validado</dt><dd>{$zementOp.validated}</dd></div>{/if}
            {if $zementOp.authorized}<div><dt>Autorizado</dt><dd>{$zementOp.authorized}</dd></div>{/if}
        </dl>

        {if $zementOp.payments}
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col" class="text-right">Importe</th>
                            <th scope="col">Forma</th>
                            <th scope="col">Referencia bancaria</th>
                            <th scope="col">Vencimiento</th>
                            <th scope="col">Justificante</th>
                            <th scope="col">Apuntado por</th>
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $zementOp.payments as $payment}
                            <tr{if $payment.isVoid} class="zm-ops-void"{/if}>
                                <td>{$payment.receivedOn}</td>
                                <td class="text-right">{$payment.amount}</td>
                                <td>{$payment.method}</td>
                                <td>{$payment.reference}</td>
                                <td>{$payment.dueOn}</td>
                                <td>{if $payment.receiptUrl}<a href="{$payment.receiptUrl}">{$payment.receiptName}</a>{/if}</td>
                                <td>{$payment.employee}{if $payment.note}<br><small>{$payment.note}</small>{/if}{if $payment.isVoid}<br><small>Anulado: {$payment.voidReason}</small>{/if}</td>
                                <td>
                                    {if !$payment.isVoid && $zementOp.can.payment && $zementOp.isPaymentOpen}
                                        <form method="post" action="{$zementOp.formUrl}" class="form-inline">
                                            <input type="hidden" name="zmAction" value="voidPayment">
                                            <input type="hidden" name="id_payment" value="{$payment.id}">
                                            <label class="sr-only" for="zm-void-{$payment.id}">Motivo de la anulación</label>
                                            <input class="form-control input-sm" id="zm-void-{$payment.id}" name="reason" placeholder="Motivo" required>
                                            <button type="submit" class="btn btn-default btn-sm">Anular</button>
                                        </form>
                                    {/if}
                                </td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}
            <p>Aún no hay cobros apuntados.</p>
        {/if}

        {if $zementOp.can.payment && $zementOp.isPaymentOpen && !$zementOp.isCancelled}
            <h4>Apuntar un cobro</h4>
            <form method="post" action="{$zementOp.formUrl}" enctype="multipart/form-data" class="zm-ops-form">
                <input type="hidden" name="zmAction" value="addPayment">
                <input type="hidden" name="nonce" value="{$zementOp.nonce}">
                <div>
                    <label for="zm-amount">Importe (€)</label>
                    <input class="form-control" id="zm-amount" name="amount" inputmode="decimal" value="{$zementOp.outstandingRaw}" required>
                </div>
                <div>
                    <label for="zm-received-on">Fecha del cobro</label>
                    <input class="form-control" id="zm-received-on" name="received_on" type="date" value="{$zementOp.today}" required>
                </div>
                <div>
                    <label for="zm-method">Forma</label>
                    <input class="form-control" id="zm-method" name="method" value="Transferencia">
                </div>
                <div>
                    <label for="zm-reference">Referencia bancaria</label>
                    <input class="form-control" id="zm-reference" name="bank_reference">
                </div>
                <div>
                    <label for="zm-due-on">Vencimiento (si procede)</label>
                    <input class="form-control" id="zm-due-on" name="due_on" type="date">
                </div>
                <div>
                    <label for="zm-receipt">Justificante (PDF, JPG o PNG)</label>
                    <input class="form-control" id="zm-receipt" name="receipt" type="file" accept="application/pdf,image/jpeg,image/png">
                </div>
                <div>
                    <label for="zm-payment-note">Nota</label>
                    <input class="form-control" id="zm-payment-note" name="note">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Apuntar cobro</button>
                </div>
            </form>
        {/if}
    </div>

    <div class="panel">
        <h3 class="panel-heading">Validar y autorizar</h3>
        <div class="zm-ops-actions">
            {if $zementOp.can.payment}
                <form method="post" action="{$zementOp.formUrl}">
                    <input type="hidden" name="zmAction" value="validatePayment">
                    <button type="submit" class="btn btn-primary"{if $zementOp.validationBlocker} disabled aria-describedby="zm-validate-why"{/if}>1. Validar el cobro</button>
                </form>
            {/if}
            {if $zementOp.can.authorize}
                <form method="post" action="{$zementOp.formUrl}">
                    <input type="hidden" name="zmAction" value="authorize">
                    <button type="submit" class="btn btn-success"{if $zementOp.authorizationBlocker} disabled aria-describedby="zm-authorize-why"{/if}>2. Autorizar el pedido</button>
                </form>
            {/if}
        </div>
        {if $zementOp.validationBlocker && $zementOp.can.payment}
            <p class="zm-ops-hint" id="zm-validate-why">Validar: {$zementOp.validationBlocker}</p>
        {/if}
        {if $zementOp.authorizationBlocker && $zementOp.can.authorize}
            <p class="zm-ops-hint" id="zm-authorize-why">Autorizar: {$zementOp.authorizationBlocker}</p>
        {/if}
        <p class="zm-ops-hint">Al autorizar, el pedido de PrestaShop pasa a «Pago aceptado» (con su correo al cliente), se genera el albarán de carga y se envía a Satine. Los pagos con tarjeta que cuadran se autorizan solos. La factura no la hace la tienda: se emite en Gespymes.</p>

        {if !$zementOp.isCancelled && ($zementOp.can.block || $zementOp.can.cancel)}
            <hr>
            <div class="zm-ops-actions">
                {if $zementOp.can.block}
                    {if $zementOp.isBlocked}
                        <form method="post" action="{$zementOp.formUrl}">
                            <input type="hidden" name="zmAction" value="unblock">
                            <button type="submit" class="btn btn-default">Desbloquear</button>
                        </form>
                    {else}
                        <form method="post" action="{$zementOp.formUrl}" class="form-inline">
                            <input type="hidden" name="zmAction" value="block">
                            <label class="sr-only" for="zm-block-reason">Motivo del bloqueo</label>
                            <input class="form-control" id="zm-block-reason" name="reason" placeholder="Motivo del bloqueo" required>
                            <button type="submit" class="btn btn-default">Bloquear</button>
                        </form>
                    {/if}
                {/if}
                {if $zementOp.can.cancel}
                    <form method="post" action="{$zementOp.formUrl}" class="form-inline" onsubmit="return confirm('¿Cancelar el pedido? También se cancela en PrestaShop y se avisa al cliente.');">
                        <input type="hidden" name="zmAction" value="cancel">
                        <label class="sr-only" for="zm-cancel-reason">Motivo de la cancelación</label>
                        <input class="form-control" id="zm-cancel-reason" name="reason" placeholder="Motivo de la cancelación" required>
                        <button type="submit" class="btn btn-danger">Cancelar pedido</button>
                    </form>
                {/if}
            </div>
        {/if}
    </div>

    {include file='module:zementops/views/templates/admin/_delivery.tpl'}

    <div class="panel">
        <h3 class="panel-heading">Historial</h3>
        {if $zementOp.can.note}
            <form method="post" action="{$zementOp.formUrl}" class="form-inline">
                <input type="hidden" name="zmAction" value="note">
                <label class="sr-only" for="zm-note">Nota</label>
                <input class="form-control" id="zm-note" name="note" placeholder="Añadir una nota al historial" maxlength="2000" required>
                <button type="submit" class="btn btn-default">Añadir nota</button>
            </form>
        {/if}
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Qué</th>
                        <th scope="col">Cambio</th>
                        <th scope="col">Detalle</th>
                        <th scope="col">Quién</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $zementOp.log as $line}
                        <tr>
                            <td>{$line.date}</td>
                            <td>{$line.type}</td>
                            <td>{$line.change}</td>
                            <td>{$line.message}</td>
                            <td>{$line.employee}</td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </div>
</div>
