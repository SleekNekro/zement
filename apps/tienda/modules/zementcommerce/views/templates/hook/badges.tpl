{**
 * Normas que cumple el producto según su ficha técnica (clasificación EN 13813, reacción al
 * fuego EN 13501-1): argumentos comprobables, sin adjetivos. En la tarjeta (compacto), solo el
 * nombre de la norma sobre la foto; en la ficha, con su valor.
 *}
<ul class="zm-norms{if $zementNormsCompact} zm-norms--card{/if}">
    {foreach from=$zementNorms item=norm}
        <li class="zm-norms__item">
            <span class="zm-norms__norm">{$norm.norm}</span>
            {if !$zementNormsCompact}<span class="zm-norms__value">{$norm.value}</span>{/if}
        </li>
    {/foreach}
</ul>
