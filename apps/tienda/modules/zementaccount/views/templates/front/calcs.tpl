{**
 * Mi cuenta → Mis cálculos y presupuestos.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}
    {$zementAccountStrings.calcsLink}
{/block}

{block name='page_content'}
    <p class="zm-account__intro">{$zementAccountStrings.calcsIntro}</p>

    <section class="zm-account__section" aria-labelledby="zm-calcs-title">
        <h2 class="zm-account__title" id="zm-calcs-title">{$zementAccountStrings.calcsTitle}</h2>
        {if $zementCalcs}
            <ul class="zm-account__list">
                {foreach $zementCalcs as $calc}
                    <li class="zm-account__row">
                        <div class="zm-account__main">
                            <a class="zm-account__name" href="{$calc.openUrl}">{$calc.name}</a>
                            <span class="zm-account__meta">{$calc.date} · {$calc.zones}</span>
                        </div>
                        <div class="zm-account__actions">
                            <a class="btn btn-outline-primary btn-sm" href="{$calc.openUrl}">{$zementAccountStrings.calcOpen}</a>
                            <form method="post" action="{$zementCalcsUrl}">
                                <input type="hidden" name="token" value="{$zementToken}">
                                <button
                                    type="submit"
                                    class="btn btn-link btn-sm"
                                    name="delete"
                                    value="{$calc.id}"
                                    aria-label="{$zementAccountStrings.calcDeleteLabel|sprintf:$calc.name}"
                                >{$zementAccountStrings.calcDelete}</button>
                            </form>
                        </div>
                    </li>
                {/foreach}
            </ul>
        {else}
            <p class="zm-account__empty">{$zementAccountStrings.calcsEmpty}</p>
            <a class="btn btn-primary" href="{$zementPlannerUrl}">{$zementAccountStrings.calcsEmptyCta}</a>
        {/if}
    </section>

    <section class="zm-account__section" aria-labelledby="zm-quotes-title">
        <h2 class="zm-account__title" id="zm-quotes-title">{$zementAccountStrings.quotesTitle}</h2>
        {if $zementQuotes}
            <ul class="zm-account__list">
                {foreach $zementQuotes as $quote}
                    <li class="zm-account__row">
                        <div class="zm-account__main">
                            <a class="zm-account__name" href="{$quote.pdfUrl}">{$quote.reference}</a>
                            <span class="zm-account__meta">{$quote.date} · {$quote.total}</span>
                            <span class="zm-account__meta{if $quote.isExpired} zm-account__meta--expired{/if}">{$quote.valid}</span>
                        </div>
                        <div class="zm-account__actions">
                            <a class="btn btn-outline-primary btn-sm" href="{$quote.pdfUrl}">{$zementAccountStrings.quotePdf}</a>
                        </div>
                    </li>
                {/foreach}
            </ul>
        {else}
            <p class="zm-account__empty">{$zementAccountStrings.quotesEmpty}</p>
        {/if}
    </section>
{/block}
