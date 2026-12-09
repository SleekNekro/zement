{**
 * «Calcula tu proyecto»: zonas a la izquierda y lista de compra a la derecha (en móvil, una
 * debajo de otra). La interfaz la monta views/js/planner.js con los datos de
 * #zm-planner-data; sin JavaScript se ve el aviso de <noscript>.
 *}
{extends file='page.tpl'}

{block name='page_title'}{$zementPlannerStrings.title}{/block}

{block name='page_content'}
    <div class="zm-planner" data-zm-planner>
        <p class="zm-planner__lead">{$zementPlannerStrings.lead}</p>
        <noscript><p class="zm-planner__noscript">{$zementPlannerStrings.noscript}</p></noscript>
        <div class="zm-planner__layout">
            <div class="zm-planner__zones">
                <ol class="zm-planner__zone-list" data-zm-zones></ol>
                <button type="button" class="btn btn-outline-primary zm-planner__add" data-zm-add hidden>{$zementPlannerStrings.addZone}</button>
                <button type="button" class="btn btn-link zm-planner__clear" data-zm-clear hidden>{$zementPlannerStrings.clearProject}</button>
            </div>
            <section class="zm-planner__result" aria-labelledby="zm-planner-result-title" aria-live="polite" data-zm-result hidden>
                <h2 class="zm-planner__result-title" id="zm-planner-result-title">{$zementPlannerStrings.shoppingList}</h2>
                <div data-zm-result-body></div>
            </section>
        </div>
        <p class="zm-planner__disclaimer">{$zementPlannerStrings.disclaimer}</p>
    </div>
    <script type="application/json" id="zm-planner-data">{$zementPlannerJson nofilter}</script>
{/block}
