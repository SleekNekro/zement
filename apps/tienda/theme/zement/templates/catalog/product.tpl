{**
 * Ficha de producto de Zement: igual que Hummingbird salvo la compra y las descargas.
 *
 * - Bloque de compra (Zement): título, subtítulo y normas, precio (product-prices.tpl), envase
 *   (product-variants.tpl), aviso de palé con «+ 1 palé» (product-discounts.tpl), cantidad y compra;
 *   debajo, la ficha técnica en PDF del idioma de la página y enlaces a los demás idiomas. En móvil,
 *   barra fija de compra (zementcommerce, views/js/product-bar.js).
 * - Mientras el producto no se vende (sin precio: TODO en el catálogo) no hay cantidad ni
 *   «Añadir al carrito» desactivado: en su lugar, «Solicitar presupuesto» (zementcommerce), que
 *   abre el formulario de contacto con el producto y el envase elegido ya escritos.
 * - Módulo zementcommerce: normas de la ficha bajo el resumen (displayZementProductBadges) y,
 *   tras la compra, «Completa tu sistema» (displayZementProductTools).
 * - Encima de la ficha, «Volver a productos»: no hay páginas de familia, así que lleva al catálogo
 *   de la portada filtrado por la familia del producto. Si se llegó desde la portada, vuelve con
 *   el filtro que hubiera y a la misma altura (assets/js/zement-nav.js).
 * - «Sobre el producto»: desplegable cerrado con la descripción larga (apartados de la ficha
 *   técnica): cifras destacadas y lo que se lee (descripción, usos, ventajas, aplicación,
 *   consumo…) en dos columnas; lo que se consulta (características, normas, precauciones, envase,
 *   conservación) va al final en desplegables. Qué apartado es cada cosa lo marca la importación
 *   del catálogo (catalog/scripts/ZementSheetHtml.php).
 *}
{extends file='parent:catalog/product.tpl'}

{block name='content' prepend}
    {* Al catálogo de la portada con la familia del producto (sin ella, al catálogo entero). *}
    <a class="zm-back" href="{$modules.zementcommerce.homeUrls[$product.id_category_default]|default:"`$urls.pages.index`#zm-home-catalog"}" data-zm-back>
        <i class="material-icons rtl-flip" aria-hidden="true">&#xE5C4;</i>
        <span>{l s='Back to products' d='Shop.Theme.Catalog'}</span>
    </a>
{/block}

{* Familia del producto sobre su nombre, como en las tarjetas. *}
{block name='product_header' prepend}
    {if isset($modules.zementcommerce.familyNames[$product.id_category_default])}
        <p class="zm-product-family">{$modules.zementcommerce.familyNames[$product.id_category_default]}</p>
    {/if}
{/block}

{block name='product_description'}
    {if $product.description}
        {* Plegado: la ficha completa es larga; se abre al pedirla. *}
        <details class="zm-info" id="product_description">
            <summary class="zm-info__summary">
                <h2 class="zm-info__title">{l s='About this product' d='Shop.Theme.Catalog'}</h2>
            </summary>
            <div class="product__description rich-text" data-zm-sections>
                {$product.description nofilter}
            </div>
        </details>
        <script>
            {* Los apartados de consulta (zm-sheet__section--detail) pasan a desplegables cerrados; sin JavaScript, a la vista. *}
            (function () {
                var root = document.querySelector('[data-zm-sections]');
                if (!root) return;
                Array.prototype.slice.call(root.querySelectorAll('.zm-sheet__section--detail')).forEach(function (section) {
                    var heading = section.querySelector('h3');
                    if (!heading) return;
                    var details = document.createElement('details');
                    var summary = document.createElement('summary');
                    details.className = 'zm-sheet__section zm-sheet__section--detail zm-section';
                    summary.className = 'zm-section__title';
                    summary.textContent = heading.textContent;
                    details.appendChild(summary);
                    heading.remove();
                    while (section.firstChild) details.appendChild(section.firstChild);
                    section.parentNode.replaceChild(details, section);
                });
            })();
        </script>
    {/if}
{/block}

{* Sin foto: casilla con la capa y el envase (zementcommerce), baja en móvil, en vez de la imagen vacía. *}
{block name='product_cover_thumbnails'}
    {if $product.images|@count > 0}
        {$smarty.block.parent}
    {else}
        {hook h='displayZementNoPhoto' product=$product variant='product'}
    {/if}
{/block}

{block name='product_description_short' append}
    {hook h='displayZementProductBadges' product=$product}
{/block}

{block name='product_add_to_cart'}
    {if $product.available_for_order}
        {$smarty.block.parent}
    {else}
        {* Sin precio todavía: «Solicitar presupuesto» con el pedido escrito (módulo zementcommerce). *}
        {hook h='displayZementQuote' product=$product}
    {/if}
    {* Ficha técnica justo bajo la compra: el PDF del idioma de la página y los demás idiomas. *}
    {include file='catalog/_partials/zement-sheet.tpl' withLanguages=true buttonClass='btn-outline-primary'}
    {hook h='displayZementProductTools' product=$product}
{/block}

{* La ficha técnica ya está bajo la compra: sin bloque «Ficha técnica» al final. Aquí, fuera del
   formulario de compra, va el formulario de «Enviar por correo» (zementcommerce). *}
{block name='product_attachments'}
    {if $product.attachments}{hook h='displayZementSheetShare' product=$product part='form'}{/if}
{/block}
