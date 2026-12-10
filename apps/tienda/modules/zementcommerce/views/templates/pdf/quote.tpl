{**
 * PDF del presupuesto (ZementQuote::pdf). TCPDF solo entiende HTML sencillo: tablas con anchos
 * en %, estilos en línea y colores en hexadecimal (los de los tokens del tema: azul noche
 * #172b3b, piedra #ebe7df, gris #6b7075).
 *}
<table cellpadding="0" cellspacing="0" width="100%">
    <tr>
        <td width="55%">{if $logo}<img src="{$logo}" height="36">{else}<span style="font-size:15pt;color:#172b3b;font-weight:bold;">{$issuer[0]|escape:'html':'UTF-8'}</span>{/if}</td>
        <td width="45%" align="right">
            <span style="font-size:20pt;color:#172b3b;">{$s.pdfTitle|escape:'html':'UTF-8'}</span><br>
            <span style="font-size:8.5pt;color:#6b7075;">{$s.pdfNumber|escape:'html':'UTF-8'}</span>
            <span style="font-size:8.5pt;color:#172b3b;font-weight:bold;">{$quote.reference|escape:'html':'UTF-8'}</span><br>
            <span style="font-size:8.5pt;color:#6b7075;">{$s.pdfDate|escape:'html':'UTF-8'} {$date}{if !$isPro} · {$s.pdfValid|escape:'html':'UTF-8'} {$validUntil}{/if}</span>
        </td>
    </tr>
</table>

<p style="font-size:4pt;">&nbsp;</p>

<table cellpadding="7" cellspacing="0" width="100%" style="background-color:#ebe7df;">
    <tr>
        <td width="50%" style="font-size:8.5pt;color:#1b2329;line-height:1.45;"><span style="font-size:7pt;color:#6b7075;letter-spacing:1px;">{$s.pdfFrom|upper|escape:'html':'UTF-8'}</span><br>{foreach $issuer as $line}{$line|escape:'html':'UTF-8'}{if !$line@last}<br>{/if}{/foreach}
        </td>
        <td width="50%" style="font-size:8.5pt;color:#1b2329;line-height:1.45;">{if $client}<span style="font-size:7pt;color:#6b7075;letter-spacing:1px;">{$s.pdfFor|upper|escape:'html':'UTF-8'}</span><br>{foreach $client as $line}{$line|escape:'html':'UTF-8'}{if !$line@last}<br>{/if}{/foreach}
            {/if}
        </td>
    </tr>
</table>

{if $zones}
    <p style="font-size:8.5pt;color:#1b2329;"><span style="color:#6b7075;">{$s.pdfZones|escape:'html':'UTF-8'}:</span> {$zones|escape:'html':'UTF-8'}</p>
{/if}
{if $rules}
    <p style="font-size:7.5pt;color:#6b7075;">{$rules|escape:'html':'UTF-8'}</p>
{/if}
{if $zoneTimes}
    <p style="font-size:8.5pt;color:#6b7075;">{$s.pdfTime|escape:'html':'UTF-8'}:</p>
    {foreach $zoneTimes as $item}
        <p style="font-size:8pt;color:#1b2329;">· {$item|escape:'html':'UTF-8'}</p>
    {/foreach}
{/if}
{if $zoneNotes}
    <p style="font-size:8.5pt;color:#6b7075;">{$s.pdfNotes|escape:'html':'UTF-8'}:</p>
    {foreach $zoneNotes as $item}
        <p style="font-size:8pt;color:#1b2329;">· {$item|escape:'html':'UTF-8'}</p>
    {/foreach}
{/if}

<p style="font-size:11pt;color:#172b3b;">{$s.pdfMaterials|escape:'html':'UTF-8'}</p>
<table cellpadding="5" cellspacing="0" width="100%" style="font-size:8.5pt;">
    <tr style="color:#6b7075;font-size:7.5pt;">
        <td width="58%" style="border-bottom:1px solid #172b3b;">{$s.pdfProduct|escape:'html':'UTF-8'}</td>
        <td width="10%" align="right" style="border-bottom:1px solid #172b3b;">{$s.pdfQty|escape:'html':'UTF-8'}</td>
        <td width="15%" align="right" style="border-bottom:1px solid #172b3b;">{$s.pdfUnit|escape:'html':'UTF-8'}</td>
        <td width="17%" align="right" style="border-bottom:1px solid #172b3b;">{$s.pdfAmount|escape:'html':'UTF-8'}</td>
    </tr>
    {foreach $lines as $line}
        <tr nobr="true">
            <td width="58%" style="border-bottom:1px solid #d9d6cf;color:#172b3b;">{$line.name|escape:'html':'UTF-8'}{if $line.format}<br><span style="color:#6b7075;font-size:7.5pt;">{$line.format|escape:'html':'UTF-8'}</span>{/if}</td>
            <td width="10%" align="right" style="border-bottom:1px solid #d9d6cf;">{$line.qty}</td>
            <td width="15%" align="right" style="border-bottom:1px solid #d9d6cf;">{$line.unit|escape:'html':'UTF-8'}</td>
            <td width="17%" align="right" style="border-bottom:1px solid #d9d6cf;">{$line.amount|escape:'html':'UTF-8'}</td>
        </tr>
    {/foreach}
    {if $isPro}
        <tr>
            <td width="83%" colspan="3" align="right" style="color:#6b7075;">{$s.pdfMaterials|escape:'html':'UTF-8'}</td>
            <td width="17%" align="right" style="color:#172b3b;">{$materialsTotal|escape:'html':'UTF-8'}</td>
        </tr>
    {/if}
</table>

{if $labour}
    <p style="font-size:11pt;color:#172b3b;">{$s.pdfLabour|escape:'html':'UTF-8'}</p>
    <table cellpadding="5" cellspacing="0" width="100%" style="font-size:8.5pt;">
        {foreach $labour as $item}
            <tr nobr="true">
                <td width="58%" style="border-bottom:1px solid #d9d6cf;color:#172b3b;">{$item.name|escape:'html':'UTF-8'}</td>
                <td width="25%" align="right" style="border-bottom:1px solid #d9d6cf;color:#6b7075;">{$item.detail|escape:'html':'UTF-8'}</td>
                <td width="17%" align="right" style="border-bottom:1px solid #d9d6cf;">{$item.amount|escape:'html':'UTF-8'}</td>
            </tr>
        {/foreach}
        <tr>
            <td width="83%" align="right" style="color:#6b7075;">{$s.pdfLabour|escape:'html':'UTF-8'}</td>
            <td width="17%" align="right" style="color:#172b3b;">{$labourTotal|escape:'html':'UTF-8'}</td>
        </tr>
    </table>
{/if}

<p style="font-size:4pt;">&nbsp;</p>

<table cellpadding="0" cellspacing="0" width="100%" nobr="true">
    <tr>
        <td width="50%"></td>
        <td width="50%">
            <table cellpadding="5" cellspacing="0" width="100%" style="font-size:9pt;">
                <tr>
                    <td width="60%" style="color:#6b7075;">{$s.pdfBase|escape:'html':'UTF-8'}</td>
                    <td width="40%" align="right">{$base|escape:'html':'UTF-8'}</td>
                </tr>
                <tr>
                    <td width="60%" style="color:#6b7075;border-bottom:1px solid #172b3b;">{$vatLabel|escape:'html':'UTF-8'}</td>
                    <td width="40%" align="right" style="border-bottom:1px solid #172b3b;">{$vat|escape:'html':'UTF-8'}</td>
                </tr>
                <tr style="background-color:#172b3b;color:#f6f5f1;">
                    <td width="60%" style="font-size:10pt;">{$s.pdfTotal|escape:'html':'UTF-8'}</td>
                    <td width="40%" align="right" style="font-size:13pt;font-weight:bold;">{$total|escape:'html':'UTF-8'}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{if $pending}
    <p style="font-size:10pt;color:#172b3b;">{$s.pdfPending|escape:'html':'UTF-8'}</p>
    {foreach $pending as $item}
        <p style="font-size:8pt;color:#1b2329;">· {$item|escape:'html':'UTF-8'}</p>
    {/foreach}
{/if}

<p style="font-size:7.5pt;color:#6b7075;line-height:1.4;">{$note|escape:'html':'UTF-8'}</p>
{if $orderUrl}
    <p style="font-size:7.5pt;color:#6b7075;">{$s.pdfOrder|replace:'%s':''|escape:'html':'UTF-8'}<a href="{$orderUrl|escape:'html':'UTF-8'}" style="color:#172b3b;">{$orderUrl|escape:'html':'UTF-8'}</a></p>
{/if}
