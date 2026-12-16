{**
 * Panel general del circuito: contadores que filtran la lista (otra pulsación quita el filtro).
 * Los que aún no se pueden calcular se muestran apagados con el motivo.
 *}
<div class="zm-ops-counters">
    {foreach $zementOpsCounters as $counter}
        {if $counter.url}
            <a class="zm-ops-counter{if $counter.isActive} zm-ops-counter--active{/if}" href="{$counter.url}"{if $counter.isActive} aria-current="true"{/if}>
                <span class="zm-ops-counter__count">{$counter.count}</span>
                <span class="zm-ops-counter__title">{$counter.title}</span>
            </a>
        {else}
            <div class="zm-ops-counter zm-ops-counter--off">
                <span class="zm-ops-counter__count">{$counter.count}</span>
                <span class="zm-ops-counter__title">{$counter.title}</span>
                <span class="zm-ops-counter__note">{$counter.note}</span>
            </div>
        {/if}
    {/foreach}
</div>
