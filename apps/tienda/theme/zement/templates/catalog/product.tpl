{**
 * Ficha de producto de Zement: igual que Hummingbird salvo la compra y las descargas.
 *
 * - Bloque de compra (Zement): título, subtítulo y normas, precio (product-prices.tpl), envase
 *   (product-variants.tpl), aviso de palé con «+ 1 palé» (product-discounts.tpl), cantidad y compra;
 *   debajo, enlace discreto a la ficha técnica en PDF del idioma de la página. En móvil, barra fija
 *   de compra (zementcommerce, views/js/product-bar.js).
 * - Mientras el producto no se vende (sin precio: TODO en el catálogo) no hay cantidad ni
 *   «Añadir al carrito» desactivado: en su lugar, «Solicitar presupuesto» (zementcommerce), que
 *   abre el formulario de contacto con el producto y las cantidades calculadas ya escritos.
 * - En «Detalles», la ficha en PDF y enlaces a los demás idiomas (adjuntos «<clave>-<iso>.pdf»).
 * - Módulo zementcommerce: normas de la ficha bajo el resumen (displayZementProductBadges) y,
 *   tras la compra, calculadora y «Complete su sistema» (displayZementProductTools).
 * - Encima de la ficha, «Volver a <familia>»: vuelve a la página anterior si era de la tienda
 *   (conserva filtros y posición) y, si no, abre la familia del producto (si es una subfamilia,
 *   su familia con el filtro aplicado).
 * - «Sobre el producto»: la descripción larga (apartados de la ficha técnica) a la vista, con las
 *   cifras destacadas y lo que se lee (descripción, usos, ventajas, aplicación, consumo…) en dos
 *   columnas; lo que se consulta (características, normas, precauciones, envase, conservación)
 *   va al final en desplegables. Qué apartado es cada cosa lo marca la importación del catálogo
 *   (catalog/scripts/ZementSheetHtml.php).
 *}
{extends file='parent:catalog/product.tpl'}

{block name='content' prepend}
    {if $product.id_category_default}
        {* Una subfamilia no tiene página propia: «Volver a…» lleva a su familia filtrada. *}
        {capture name='zm_back_url'}{url entity='category' id=$product.id_category_default}{/capture}
        <a class="zm-back" href="{$modules.zementcommerce.subfamilyUrls[$product.id_category_default]|default:($smarty.capture.zm_back_url|trim)}" data-zm-back>
            <i class="material-icons rtl-flip" aria-hidden="true">&#xE5C4;</i>
            <span>{l s='Back to %category%' sprintf=['%category%' => $product.category_name] d='Shop.Theme.Catalog'}</span>
        </a>
        <script>
            document.querySelector('[data-zm-back]').addEventListener('click', function (event) {
                var ref = document.referrer;
                if (ref && new URL(ref).host === location.host && history.length > 1) {
                    event.preventDefault();
                    history.back();
                }
            });
        </script>
    {/if}
{/block}

{block name='product_description'}
    {if $product.description}
        <section class="zm-info" id="product_description" aria-labelledby="product_description_heading">
            <h2 class="zm-info__title" id="product_description_heading">{l s='About this product' d='Shop.Theme.Catalog'}</h2>
            <div class="product__description rich-text" data-zm-sections>
                {$product.description nofilter}
            </div>
        </section>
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
    {* Una sola acción de descarga destacada: aquí, un enlace discreto; los 8 idiomas, en «Ficha técnica». *}
    {include file='catalog/_partials/zement-sheet.tpl' variant='link'}
    {hook h='displayZementProductTools' product=$product}
{/block}

{block name='product_attachments'}
    {if $product.attachments}
        {assign var='sheetHeading' value=$product.attachments[0].name|regex_replace:'/\s*\([A-Z]{2}\)$/':''}
        {foreach from=$product.attachments item=attachment}
            {if $attachment.file_name|regex_replace:'/^.*-([a-z]{2})\.pdf$/':'$1' == $language.iso_code}
                {assign var='sheetHeading' value=$attachment.name|regex_replace:'/\s*\([A-Z]{2}\)$/':''}
            {/if}
        {/foreach}

        <div class="info accordion-item" id="product_attachments">
            <h2 class="accordion-header" id="product_attachments_heading">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#product_attachments_collapse" aria-expanded="true" aria-controls="product_attachments_collapse">
                    {$sheetHeading}
                </button>
            </h2>

            <div id="product_attachments_collapse" class="accordion-collapse collapse show" aria-labelledby="product_attachments_heading">
                <div class="accordion-body">
                    {include file='catalog/_partials/zement-sheet.tpl' withLanguages=true}
                </div>
            </div>
        </div>
    {/if}
{/block}
