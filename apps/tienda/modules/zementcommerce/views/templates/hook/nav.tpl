{**
 * Barra superior: «Volver a la web» (portada de la web de marca) a la izquierda de todo,
 * «Profesionales» (tarifa y alta) y «Calcula tu proyecto» (/calculadora). Los contenedores `_desktop_*` pasan en móvil a sus `_mobile_*`
 * del panel «Compra por familia» (zementhome: family-menu.tpl).
 *}
{if $zementWebUrl}
  <div id="_desktop_zement_web" class="zm-nav-web-wrap">
    <a class="zm-nav-web" href="{$zementWebUrl}"><span aria-hidden="true">←</span> {$zementStrings.backToWeb}</a>
  </div>
{/if}
{if $zementProfessionalsUrl}
  <div id="_desktop_zement_pro">
    <a class="zm-nav-pro" href="{$zementProfessionalsUrl}">{$zementStrings.professionals}</a>
  </div>
{/if}
<div id="_desktop_zement_planner">
  <a class="zm-nav-pro zm-nav-planner" href="{$zementPlannerUrl}"{if $page.page_name == 'module-zementcommerce-planner'} aria-current="page"{/if}>{$zementPlannerLabel}</a>
</div>
