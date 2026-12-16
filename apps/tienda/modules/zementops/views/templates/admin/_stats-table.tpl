{**
 * Tabla sencilla de estadísticas: rows (filas), columns (clave => título), numeric (alineadas a la derecha).
 *}
{if $rows}
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    {foreach $columns as $key => $title}
                        <th scope="col"{if in_array($key, $numeric)} class="text-right"{/if}>{$title}</th>
                    {/foreach}
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                    <tr>
                        {foreach $columns as $key => $title}
                            <td{if in_array($key, $numeric)} class="text-right"{/if}>{$row[$key]}</td>
                        {/foreach}
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{else}
    <p>Sin ventas en el periodo.</p>
{/if}
