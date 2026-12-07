{**
 * Ficha de producto: «Completa tu sistema», los productos del sistema al que pertenece, con su
 * formato. Sistemas: data/commerce.json.
 *}
<div class="zm-tools">
    <section class="zm-system" aria-labelledby="zm-system-title">
        <h2 class="zm-tools__title" id="zm-system-title">{$zementStrings.system}</h2>
        <p class="zm-system__name">{$zementSystem.name}</p>
        <ol class="zm-system__steps">
            {foreach from=$zementSystem.steps item=step}
                <li class="zm-system__step{if $step.current} zm-system__step--current{/if}">
                    <span class="zm-system__media{if !$step.image} zm-system__media--empty{/if}">
                        {if $step.image}<img src="{$step.image}" alt="" loading="lazy" width="98" height="98">{/if}
                    </span>
                    <span class="zm-system__text">
                        <span class="zm-system__code">{$step.code}{if $step.current} · {$zementStrings.current}{/if}</span>
                        {if $step.current}
                            <span class="zm-system__product">{$step.name}</span>
                        {else}
                            <a class="zm-system__product" href="{$step.url}">{$step.name}</a>
                        {/if}
                        <span class="zm-system__subtitle">{$step.subtitle}</span>
                    </span>
                    <span class="zm-system__qty">{$step.format}</span>
                </li>
            {/foreach}
        </ol>
    </section>
</div>
