{**
 * Página de Satine para un pedido (controllers/front/satine.php). Página propia, sin el tema de la
 * tienda ni JavaScript: datos de carga sin precios y el paso que toca.
 *}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{if $zm.isMissing}Enlace no válido{else}Pedido {$zm.orderReference|escape:'html':'UTF-8'} · {$shopName|escape:'html':'UTF-8'}{/if}</title>
    <link rel="stylesheet" href="{$cssUrl|escape:'html':'UTF-8'}">
</head>
<body>
<header class="zs-header">
    <span class="zs-brand">{$shopName|escape:'html':'UTF-8'}</span>
    <span class="zs-header__note">Fabricación</span>
</header>
<main class="zs-main">
{if $zm.isMissing}
    <h1>Este enlace no es válido</h1>
    <p>Puede que se haya enviado uno nuevo para este pedido. Busca el último correo o escríbenos.</p>
{else}
    <h1>Pedido {$zm.orderReference|escape:'html':'UTF-8'}</h1>
    <p class="zs-lead">Albarán de carga <strong>{$zm.number|escape:'html':'UTF-8'}</strong> · <a href="{$zm.pdfUrl|escape:'html':'UTF-8'}">Ver el albarán en PDF</a></p>

    {if $zm.isVoided && !$zm.isCancelled}
        <div class="zs-alert zs-alert--danger" role="alert"><strong>Este albarán está anulado.</strong> {if $zm.replacement}Lo sustituye el {$zm.replacement|escape:'html':'UTF-8'}: usad el enlace del último correo.{else}Esperad el correo con el albarán rectificado.{/if}</div>
    {/if}
    {if $zm.isCancelled}
        <div class="zs-alert zs-alert--danger" role="alert"><strong>Pedido cancelado.</strong> No lo preparéis ni lo carguéis.</div>
    {/if}
    {if $zm.error}
        <div class="zs-alert zs-alert--danger" role="alert">{$zm.error|escape:'html':'UTF-8'}</div>
    {elseif $zm.done == 'recibido'}
        <div class="zs-alert" role="status">Hecho: hemos apuntado que tenéis el pedido.</div>
    {elseif $zm.done == 'carga'}
        <div class="zs-alert" role="status">Hecho: carga apuntada.{if $zm.difference} Como no coincide con el pedido, hemos avisado a administración.{/if}</div>
    {elseif $zm.done == 'salida'}
        <div class="zs-alert" role="status">Hecho: salida registrada. Gracias.</div>
    {/if}

    <ol class="zs-steps">
        {foreach $zm.steps as $step}
            <li class="{if $step.date}is-done{/if}">
                <span class="zs-steps__title">{$step.title|escape:'html':'UTF-8'}</span>
                <span class="zs-steps__date">{if $step.date}{$step.date}{else}Pendiente{/if}</span>
            </li>
        {/foreach}
    </ol>

    <section class="zs-card">
        <h2>Entregar a</h2>
        <p>{foreach $zm.deliverTo as $line}{$line|escape:'html':'UTF-8'}{if !$line@last}<br>{/if}{/foreach}
            {if $zm.phone}<br>Tel. <a href="tel:{$zm.phone|escape:'html':'UTF-8'}">{$zm.phone|escape:'html':'UTF-8'}</a>{/if}</p>
        {if $zm.carrier}<p class="zs-muted">Transporte: {$zm.carrier|escape:'html':'UTF-8'}</p>{/if}
    </section>

    {if $zm.next == 'load'}
        <form method="post" action="{$zm.formUrl|escape:'html':'UTF-8'}" class="zs-card">
            <h2>2. Carga preparada</h2>
            <p class="zs-muted">Las cantidades vienen escritas como en el pedido: cambia solo las que no cuadren.</p>
            <input type="hidden" name="step" value="load">
            <table class="zs-table">
                <thead><tr><th scope="col">Producto</th><th scope="col" class="zs-num">Pedido</th><th scope="col" class="zs-num">Preparado</th></tr></thead>
                <tbody>
                {foreach $zm.lines as $line}
                    <tr>
                        <td>{$line.name|escape:'html':'UTF-8'}{if $line.reference}<br><span class="zs-muted">{$line.reference|escape:'html':'UTF-8'}</span>{/if}</td>
                        <td class="zs-num">{$line.ordered}</td>
                        <td class="zs-num">
                            <label class="zs-sr" for="zs-qty-{$line.id}">Preparado de {$line.name|escape:'html':'UTF-8'}</label>
                            <input id="zs-qty-{$line.id}" name="qty[{$line.id}]" value="{$line.ordered}" inputmode="numeric" pattern="[0-9]*" required class="zs-input zs-input--qty">
                        </td>
                    </tr>
                {/foreach}
                </tbody>
            </table>
            <div class="zs-fields">
                <div>
                    <label for="zs-packages">Bultos</label>
                    <input id="zs-packages" name="packages" inputmode="numeric" pattern="[0-9]*" required class="zs-input">
                </div>
                <div>
                    <label for="zs-weight">Peso total (kg)</label>
                    <input id="zs-weight" name="weight" inputmode="decimal" placeholder="Estimado: {$zm.estimatedWeight|escape:'html':'UTF-8'}" required class="zs-input">
                </div>
            </div>
            <button type="submit" class="zs-button">Confirmar la carga</button>
        </form>
    {else}
        <section class="zs-card">
            <h2>Productos</h2>
            <table class="zs-table">
                <thead><tr><th scope="col">Producto</th><th scope="col" class="zs-num">Pedido</th>{if $zm.hasPrepared}<th scope="col" class="zs-num">Preparado</th>{/if}</tr></thead>
                <tbody>
                {foreach $zm.lines as $line}
                    <tr>
                        <td>{$line.name|escape:'html':'UTF-8'}{if $line.reference}<br><span class="zs-muted">{$line.reference|escape:'html':'UTF-8'}</span>{/if}</td>
                        <td class="zs-num">{$line.ordered}</td>
                        {if $zm.hasPrepared}<td class="zs-num">{$line.prepared}</td>{/if}
                    </tr>
                {/foreach}
                </tbody>
            </table>
            {if $zm.packages}<p class="zs-muted">{$zm.packages} bultos · {$zm.weight} kg</p>{/if}
        </section>
    {/if}

    {if $zm.next == 'received'}
        <form method="post" action="{$zm.formUrl|escape:'html':'UTF-8'}" class="zs-card">
            <h2>1. ¿Tenéis el pedido?</h2>
            <p class="zs-muted">Confirmadlo para que sepamos que está en fabricación.</p>
            <input type="hidden" name="step" value="received">
            <button type="submit" class="zs-button">Sí, lo tenemos</button>
        </form>
    {elseif $zm.next == 'ship'}
        <form method="post" action="{$zm.formUrl|escape:'html':'UTF-8'}" enctype="multipart/form-data" class="zs-card">
            <h2>3. Salida</h2>
            <p class="zs-muted">Haz una foto del albarán firmado por el transportista (o súbelo en PDF) cuando salga la mercancía.</p>
            <input type="hidden" name="step" value="ship">
            <div class="zs-fields">
                <div>
                    <label for="zs-signed">Albarán firmado (foto o PDF, hasta {$zm.maxUpload|escape:'html':'UTF-8'})</label>
                    <input id="zs-signed" name="signed" type="file" accept="image/jpeg,image/png,application/pdf" required class="zs-input">
                </div>
                <div>
                    <label for="zs-shipped-on">Fecha de salida</label>
                    <input id="zs-shipped-on" name="shipped_on" type="date" value="{$zm.today}" max="{$zm.today}" required class="zs-input">
                </div>
                <div>
                    <label for="zs-tracking">Número de seguimiento (si lo hay)</label>
                    <input id="zs-tracking" name="tracking" maxlength="64" class="zs-input">
                </div>
            </div>
            <button type="submit" class="zs-button">Confirmar la salida</button>
        </form>
    {elseif !$zm.next && !$zm.isCancelled && !$zm.isVoided}
        <section class="zs-card">
            <h2>Salida registrada</h2>
            <p>Salió el {$zm.shippedOn}.{if !$zm.isValidated} Administración está revisando la diferencia con el pedido.{/if}</p>
        </section>
    {/if}
{/if}
</main>
</body>
</html>
