{**
 * PDF del albarán de carga (ZementOpsDeliveryPdf::render). Sin precios. TCPDF solo entiende HTML
 * sencillo: tablas con anchos en %, estilos en línea y colores en hexadecimal (los de los tokens:
 * azul noche #172b3b, piedra #ebe7df, gris #6b7075).
 *}
<table cellpadding="0" cellspacing="0" width="100%">
    <tr>
        <td width="55%">{if $logo}<img src="{$logo}" height="36">{else}<span style="font-size:15pt;color:#172b3b;font-weight:bold;">{$issuer[0]|escape:'html':'UTF-8'}</span>{/if}</td>
        <td width="45%" align="right">
            <span style="font-size:20pt;color:#172b3b;">{$s.title|escape:'html':'UTF-8'}</span><br>
            <span style="font-size:8.5pt;color:#6b7075;">{$s.number|escape:'html':'UTF-8'}</span>
            <span style="font-size:8.5pt;color:#172b3b;font-weight:bold;">{$delivery.number|escape:'html':'UTF-8'}</span><br>
            <span style="font-size:8.5pt;color:#6b7075;">{$s.date|escape:'html':'UTF-8'} {$date} · {$s.order|escape:'html':'UTF-8'} {$orderReference|escape:'html':'UTF-8'}</span>{if $replaces}<br>
            <span style="font-size:8.5pt;color:#a8231a;">{$replaces|escape:'html':'UTF-8'}</span>{/if}
        </td>
    </tr>
</table>

<p style="font-size:4pt;">&nbsp;</p>

<table cellpadding="7" cellspacing="0" width="100%" style="background-color:#ebe7df;">
    <tr>
        <td width="50%" style="font-size:8.5pt;color:#1b2329;line-height:1.45;"><span style="font-size:7pt;color:#6b7075;letter-spacing:1px;">{$s.from|upper|escape:'html':'UTF-8'}</span><br>{foreach $issuer as $line}{$line|escape:'html':'UTF-8'}{if !$line@last}<br>{/if}{/foreach}
        </td>
        <td width="50%" style="font-size:8.5pt;color:#1b2329;line-height:1.45;"><span style="font-size:7pt;color:#6b7075;letter-spacing:1px;">{$s.deliverTo|upper|escape:'html':'UTF-8'}</span><br>{foreach $deliverTo as $line}{$line|escape:'html':'UTF-8'}{if !$line@last}<br>{/if}{/foreach}
        </td>
    </tr>
</table>

{if $carrier}
    <p style="font-size:8.5pt;color:#1b2329;"><span style="color:#6b7075;">{$s.carrier|escape:'html':'UTF-8'}:</span> {$carrier|escape:'html':'UTF-8'}{if $tracking} · <span style="color:#6b7075;">{$s.tracking|escape:'html':'UTF-8'}:</span> {$tracking|escape:'html':'UTF-8'}{/if}</p>
{/if}

<table cellpadding="5" cellspacing="0" width="100%" style="font-size:8.5pt;">
    <tr style="color:#6b7075;font-size:7.5pt;">
        <td width="54%" style="border-bottom:1px solid #172b3b;">{$s.product|escape:'html':'UTF-8'}</td>
        <td width="20%" style="border-bottom:1px solid #172b3b;">{$s.reference|escape:'html':'UTF-8'}</td>
        <td width="13%" align="right" style="border-bottom:1px solid #172b3b;">{$s.ordered|escape:'html':'UTF-8'}</td>
        <td width="13%" align="right" style="border-bottom:1px solid #172b3b;">{$s.prepared|escape:'html':'UTF-8'}</td>
    </tr>
    {foreach $lines as $line}
        <tr nobr="true">
            <td width="54%" style="border-bottom:1px solid #d9d6cf;color:#172b3b;">{$line.name|escape:'html':'UTF-8'}</td>
            <td width="20%" style="border-bottom:1px solid #d9d6cf;">{$line.reference|escape:'html':'UTF-8'}</td>
            <td width="13%" align="right" style="border-bottom:1px solid #d9d6cf;">{$line.ordered}</td>
            <td width="13%" align="right" style="border-bottom:1px solid #d9d6cf;">{$line.prepared|escape:'html':'UTF-8'}</td>
        </tr>
    {/foreach}
</table>

<p style="font-size:4pt;">&nbsp;</p>

<table cellpadding="5" cellspacing="0" width="100%" style="font-size:8.5pt;">
    <tr>
        <td width="25%"><span style="color:#6b7075;">{$s.packages|escape:'html':'UTF-8'}</span><br>{$packages|escape:'html':'UTF-8'}</td>
        <td width="25%"><span style="color:#6b7075;">{if $isPrepared}{$s.weight|escape:'html':'UTF-8'}{else}{$s.estimatedWeight|escape:'html':'UTF-8'}{/if}</span><br>{if $isPrepared}{$weight}{else}{$estimatedWeight}{/if}</td>
        <td width="50%"><span style="color:#6b7075;">{$s.shippedOn|escape:'html':'UTF-8'}</span><br>{$shippedOn}</td>
    </tr>
</table>

<p style="font-size:10pt;">&nbsp;</p>

<table cellpadding="6" cellspacing="0" width="100%" style="font-size:7.5pt;color:#6b7075;" nobr="true">
    <tr>
        <td width="48%" height="70" style="border:1px solid #172b3b;">{$s.signatureLoad|escape:'html':'UTF-8'}</td>
        <td width="4%"></td>
        <td width="48%" height="70" style="border:1px solid #172b3b;">{$s.signatureCarrier|escape:'html':'UTF-8'}<br>{$s.signatureNote|escape:'html':'UTF-8'}</td>
    </tr>
</table>
