{**
 * Panel general del circuito: contadores que filtran la lista (otra pulsación quita el filtro).
 *}
<div class="row zm-ops-counters">
    {foreach $zementOpsCounters as $counter}
        <div class="col-xs-6 col-sm-4 col-lg-2">
            <a class="zm-ops-counter{if $counter.isActive} zm-ops-counter--active{/if}" href="{$counter.url}"{if $counter.isActive} aria-current="true"{/if}>
                <span class="zm-ops-counter__count">{$counter.count}</span>
                <span class="zm-ops-counter__title">{$counter.title}</span>
            </a>
        </div>
    {/foreach}
</div>
