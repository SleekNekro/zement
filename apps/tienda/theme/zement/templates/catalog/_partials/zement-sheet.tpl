{**
 * Ficha técnica y hoja de seguridad en PDF del producto: la del idioma de la página y, si se pide
 * (withLanguages), enlaces a las de los demás idiomas. Adjuntos de import-catalog.php:
 *   <clave>-<iso>.pdf               ficha técnica
 *   <clave>-sds-<iso>.pdf           hoja de seguridad (nombre «Hoja de seguridad (ES)»)
 *   <clave>-sds--<color>-<iso>.pdf  hoja de seguridad de cada color (nombre: el color en el idioma
 *                                   de la página); se enseña la del idioma, o la inglesa o la española
 * La descripción de las hojas de seguridad es «Hoja de seguridad» en el idioma de la página.
 *
 * Cada idioma lleva su bandera (decorativa: el código va al lado en texto), las mismas del
 * selector de idioma (assets/img/flags).
 *
 * Los dos documentos son el mismo botón (buttonClass): nombre y, debajo en móvil, «PDF (tamaño)».
 * «Enviar por correo» va debajo de los dos y deja elegir cuáles enviar (displayZementSheetShare).
 *
 * Parámetros: product, withLanguages (bool), buttonClass, variant ('link': enlace discreto bajo
 * la compra, en vez de botón).
 *}
{if $product.attachments}
    {assign var='sheetCurrent' value=null}
    {assign var='sheetFirst' value=null}
    {assign var='sheetOthers' value=[]}
    {assign var='safetyCurrent' value=null}
    {assign var='safetyOthers' value=[]}
    {assign var='safetyColors' value=[]}
    {foreach from=$product.attachments item=attachment}
        {assign var='sheetIso' value=$attachment.file_name|regex_replace:'/^.*-([a-z]{2})\.pdf$/':'$1'}
        {if $attachment.file_name|regex_replace:'/^.*-sds(--[a-z0-9-]+)?-[a-z]{2}\.pdf$/':'sds' == 'sds'}
            {assign var='safetyColor' value=$attachment.file_name|regex_replace:'/^.*-sds(--([a-z0-9-]+))?-[a-z]{2}\.pdf$/':'$2'}
            {if $safetyColor}
                {$safetyColors[$safetyColor][$sheetIso] = $attachment}
            {elseif $sheetIso == $language.iso_code}
                {assign var='safetyCurrent' value=$attachment}
            {else}
                {append var='safetyOthers' value=['iso' => $sheetIso, 'attachment' => $attachment]}
            {/if}
        {else}
            {if !$sheetFirst}{assign var='sheetFirst' value=$attachment}{/if}
            {if $sheetIso == $language.iso_code}
                {assign var='sheetCurrent' value=$attachment}
            {else}
                {append var='sheetOthers' value=['iso' => $sheetIso, 'attachment' => $attachment]}
            {/if}
        {/if}
    {/foreach}
    {if !$sheetCurrent}
        {assign var='sheetCurrent' value=$sheetFirst}
    {/if}
    {if !$safetyCurrent && $safetyOthers}
        {assign var='safetyCurrent' value=$safetyOthers[0].attachment}
    {/if}

    {if $sheetCurrent}
        {assign var='sheetTitle' value=$sheetCurrent.name|regex_replace:'/\s*\([A-Z]{2}\)$/':''}
        <div class="zm-sheet-download">
            <a class="{if $variant|default:'' == 'link'}zm-sheet-download__link{else}btn {$buttonClass|default:'btn-primary'} zm-sheet-download__main{/if}"
                href="{url entity='attachment' params=['id_attachment' => $sheetCurrent.id_attachment]}"
                aria-label="{l s='Download %attachment_name%' sprintf=['%attachment_name%' => $sheetCurrent.name] d='Shop.Theme.Actions'}"
            >
                <i class="material-icons" aria-hidden="true">&#xE2C4;</i>
                <span class="zm-sheet-download__label">{$sheetTitle}</span>
                <span class="zm-sheet-download__meta"><span class="zm-sheet-download__sep" aria-hidden="true">·</span> PDF ({$sheetCurrent.file_size_formatted})</span>
            </a>

            {if $withLanguages|default:false && $sheetOthers}
                <ul class="zm-sheet-download__languages">
                    {foreach from=$sheetOthers item=other}
                        <li>
                            <a href="{url entity='attachment' params=['id_attachment' => $other.attachment.id_attachment]}"
                                hreflang="{$other.iso}"
                                lang="{$other.iso}"
                                title="{$other.attachment.name}"
                                aria-label="{l s='Download %attachment_name%' sprintf=['%attachment_name%' => $other.attachment.name] d='Shop.Theme.Actions'}"
                            >
                                <img class="zm-flag" src="{$urls.child_img_url}flags/{$other.iso|escape:'html':'UTF-8'}.svg" alt="" width="18" height="12">
                                {$other.iso|upper}
                            </a>
                        </li>
                    {/foreach}
                </ul>
            {/if}
        </div>
    {/if}

    {if $safetyCurrent}
        <div class="zm-sheet-download zm-sheet-download--safety">
            <a class="{if $variant|default:'' == 'link'}zm-sheet-download__link{else}btn {$buttonClass|default:'btn-primary'} zm-sheet-download__main{/if}"
                href="{url entity='attachment' params=['id_attachment' => $safetyCurrent.id_attachment]}"
                aria-label="{l s='Download %attachment_name%' sprintf=['%attachment_name%' => $safetyCurrent.name] d='Shop.Theme.Actions'}"
            >
                <i class="material-icons" aria-hidden="true">&#xE2C4;</i>
                <span class="zm-sheet-download__label">{$safetyCurrent.description}</span>
                <span class="zm-sheet-download__meta"><span class="zm-sheet-download__sep" aria-hidden="true">·</span> PDF ({$safetyCurrent.file_size_formatted})</span>
            </a>

            {if $withLanguages|default:false && $safetyOthers}
                <ul class="zm-sheet-download__languages">
                    {foreach from=$safetyOthers item=other}
                        {if $other.attachment.id_attachment != $safetyCurrent.id_attachment}
                            <li>
                                <a href="{url entity='attachment' params=['id_attachment' => $other.attachment.id_attachment]}"
                                    hreflang="{$other.iso}"
                                    lang="{$other.iso}"
                                    title="{$other.attachment.name}"
                                    aria-label="{l s='Download %attachment_name%' sprintf=['%attachment_name%' => $other.attachment.name] d='Shop.Theme.Actions'}"
                                >
                                    <img class="zm-flag" src="{$urls.child_img_url}flags/{$other.iso|escape:'html':'UTF-8'}.svg" alt="" width="18" height="12">
                                    {$other.iso|upper}
                                </a>
                            </li>
                        {/if}
                    {/foreach}
                </ul>
            {/if}
        </div>
    {/if}

    {if $safetyColors}
        {assign var='safetyLabel' value=null}
        <div class="zm-sheet-download zm-sheet-download--safety">
            <ul class="zm-sheet-download__colors">
                {foreach from=$safetyColors item=colorSheets}
                    {if isset($colorSheets[$language.iso_code])}
                        {assign var='colorSheet' value=$colorSheets[$language.iso_code]}
                    {elseif isset($colorSheets.en)}
                        {assign var='colorSheet' value=$colorSheets.en}
                    {else}
                        {foreach from=$colorSheets item=anySheet name=anySheet}
                            {if $smarty.foreach.anySheet.first}{assign var='colorSheet' value=$anySheet}{/if}
                        {/foreach}
                    {/if}
                    {assign var='colorAria' value="`$colorSheet.description` · `$colorSheet.name`"}
                    {if !$safetyLabel}
                        {assign var='safetyLabel' value=$colorSheet.description}
                        <li class="zm-sheet-download__colors-label">
                            <i class="material-icons" aria-hidden="true">&#xE2C4;</i>
                            {$safetyLabel}:
                        </li>
                    {/if}
                    <li>
                        <a class="zm-sheet-download__link"
                            href="{url entity='attachment' params=['id_attachment' => $colorSheet.id_attachment]}"
                            aria-label="{l s='Download %attachment_name%' sprintf=['%attachment_name%' => $colorAria] d='Shop.Theme.Actions'}"
                        >{$colorSheet.name}</a>
                    </li>
                {/foreach}
            </ul>
        </div>
    {/if}

    {if $withLanguages|default:false && ($sheetCurrent || $safetyCurrent)}
        {if $sheetCurrent}
            {assign var='shareAttachment' value=$sheetCurrent.id_attachment}
        {else}
            {assign var='shareAttachment' value=$safetyCurrent.id_attachment}
        {/if}
        {hook h='displayZementSheetShare' product=$product id_attachment=$shareAttachment}
    {/if}
{/if}
