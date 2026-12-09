{**
 * «Ofertas especiales» en la portada. Al profesional no se le muestra: su tarifa cuenta como
 * descuento en cada producto, así que repetiría el catálogo entero.
 *}
{if empty($modules.zementcommerce.isPro)}
  {include file='parent:modules/ps_specials/views/templates/hook/ps_specials.tpl'}
{/if}
