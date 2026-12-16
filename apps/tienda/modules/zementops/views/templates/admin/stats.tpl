{**
 * Control y estadísticas del circuito: periodo, cifras clave y tablas exportables.
 *}
<div class="zm-ops">
    <form method="get" action="{$zementStats.formUrl}" class="panel zm-ops-period">
        {foreach $zementStats.form as $name => $value}
            <input type="hidden" name="{$name}" value="{$value}">
        {/foreach}
        <div>
            <label for="zm-preset">Periodo</label>
            <select class="form-control" id="zm-preset" name="preset">
                {foreach $zementStats.presets as $key => $title}
                    <option value="{$key}"{if $key == $zementStats.period->preset} selected{/if}>{$title}</option>
                {/foreach}
            </select>
        </div>
        <div>
            <label for="zm-from">Desde</label>
            <input class="form-control" id="zm-from" name="from" type="date" value="{$zementStats.period->from}">
        </div>
        <div>
            <label for="zm-to">Hasta</label>
            <input class="form-control" id="zm-to" name="to" type="date" value="{$zementStats.period->to}">
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Ver</button>
        </div>
        <p class="zm-ops-hint">Las fechas solo cuentan con «Fechas a mano». Mostrando: {$zementStats.label}.</p>
    </form>

    <div class="zm-ops-counters">
        {foreach $zementStats.kpis as $kpi}
            <div class="zm-ops-counter zm-ops-counter--static">
                <span class="zm-ops-counter__count">{$kpi[1]}</span>
                <span class="zm-ops-counter__title">{$kpi[0]}</span>
                <span class="zm-ops-counter__note">{$kpi[2]}</span>
            </div>
        {/foreach}
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="panel">
                <h3 class="panel-heading">Ventas por país <a class="pull-right" href="{$zementStats.exportUrls.countries}">Exportar CSV</a></h3>
                {include file='module:zementops/views/templates/admin/_stats-table.tpl' rows=$zementStats.countries columns=['country' => 'País', 'orders' => 'Pedidos', 'net' => 'Venta neta'] numeric=['orders', 'net']}
            </div>
            <div class="panel">
                <h3 class="panel-heading">Ventas por tarifa</h3>
                <p class="zm-ops-hint">TODO: unidad, palé combinado, completo o ≥10 palés. Falta la tabla de tramos de Zement.</p>
            </div>
            <div class="panel">
                <h3 class="panel-heading">Costes y margen</h3>
                <p class="zm-ops-hint">Coste previsto y facturado por proveedor, margen estimado y real, desviaciones y alertas por tramo (WEB01–04): llegan con las compras (fase 3c).</p>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="panel">
                <h3 class="panel-heading">Mejores clientes <a class="pull-right" href="{$zementStats.exportUrls.customers}">Exportar CSV (todos)</a></h3>
                {include file='module:zementops/views/templates/admin/_stats-table.tpl' rows=$zementStats.customers columns=['customer' => 'Cliente', 'orders' => 'Pedidos', 'net' => 'Venta neta'] numeric=['orders', 'net']}
            </div>
        </div>
    </div>

    <div class="panel">
        <h3 class="panel-heading">Artículos más vendidos <a class="pull-right" href="{$zementStats.exportUrls.products}">Exportar CSV (todos)</a></h3>
        {include file='module:zementops/views/templates/admin/_stats-table.tpl' rows=$zementStats.products columns=['product' => 'Artículo', 'reference' => 'Referencia', 'units' => 'Unidades', 'net' => 'Venta neta'] numeric=['units', 'net']}
        <p class="zm-ops-hint">Importe de las líneas sin IVA, antes de los descuentos del pedido.</p>
    </div>

    <div class="panel">
        <h3 class="panel-heading">Cobros pendientes (hoy) <a class="pull-right" href="{$zementStats.exportUrls.receivables}">Exportar CSV</a></h3>
        {if $zementStats.receivables}
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Pedido</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Cobro</th>
                            <th scope="col" class="text-right">Esperado</th>
                            <th scope="col" class="text-right">Recibido</th>
                            <th scope="col" class="text-right">Pendiente</th>
                            <th scope="col" class="text-right">Días</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $zementStats.receivables as $row}
                            <tr>
                                <td><a href="{$row.url}">{$row.reference}</a></td>
                                <td>{$row.customer}</td>
                                <td><span class="zm-ops-tag zm-ops-tag--{$row.tone}">{$row.label}</span></td>
                                <td class="text-right">{$row.expectedText}</td>
                                <td class="text-right">{$row.receivedText}</td>
                                <td class="text-right"><strong>{$row.outstandingText}</strong></td>
                                <td class="text-right">{$row.days}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {else}
            <p>No hay cobros pendientes.</p>
        {/if}
    </div>

    <div class="panel">
        <h3 class="panel-heading">Incidencias</h3>
        {if $zementStats.incidents}
            <ul class="zm-ops-incidents">
                {foreach $zementStats.incidents as $row}
                    <li><a href="{$row.url}">{$row.reference}</a> · {$row.date|date_format:'%d/%m/%Y %H:%M'} · {$row.what}</li>
                {/foreach}
            </ul>
        {else}
            <p>Sin bloqueos ni avisos en el periodo.</p>
        {/if}
        <p class="zm-ops-hint">Pedidos bloqueados ahora y avisos a administración del periodo (p. ej., cancelado después de autorizar).</p>
    </div>
</div>
