{**
 * Bloques de enlaces del pie (ps_linklist, config/scripts/setup-footer.php).
 *
 * - displayFooter («Zement», enlaces a la web): desplegable como «Tu cuenta» (zementhome), un
 *   <details> que flota sobre el pie (assets/js/zement-footer.js lo cierra al pulsar fuera).
 * - displayFooterAfter (textos legales): en línea en la barra final, con el título oculto.
 *}
{if !empty($linkBlocks)}
    {foreach $linkBlocks as $linkBlock}
        {if $linkBlock.hook === 'displayFooter'}
            <details class="zm-foot__col">
                <summary class="zm-foot__col-title">{$linkBlock.title}<span class="zm-foot__col-icon" aria-hidden="true"></span></summary>
                <ul class="zm-foot__list zm-foot__list--web">
                    {foreach $linkBlock.links as $link}
                        <li>
                            <a href="{$link.url}"{if !empty($link.target)} target="{$link.target}"{/if}>{$link.title}</a>
                        </li>
                    {/foreach}
                </ul>
            </details>
        {else}
            <nav class="zm-foot__legal" aria-labelledby="footer_title_{$linkBlock.id}">
                <p class="visually-hidden" id="footer_title_{$linkBlock.id}">{$linkBlock.title}</p>
                <ul class="zm-foot__legal-list">
                    {foreach $linkBlock.links as $link}
                        <li>
                            <a href="{$link.url}"{if !empty($link.target)} target="{$link.target}"{/if}>{$link.title}</a>
                        </li>
                    {/foreach}
                </ul>
            </nav>
        {/if}
    {/foreach}
{/if}
