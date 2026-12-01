{**
 * Cabecera de todas las páginas: «☰ Compra por familia» (sustituye al menú lateral de
 * ps_mainmenu). Un <details>: funciona sin JavaScript; con él, se cierra con Escape (vuelve el
 * foco al botón) y al pulsar fuera. Dentro, las familias en el orden del catálogo con sus
 * subfamilias (enlaces a la familia filtrada, ?sub=<clave>) y su número de productos.
 *
 * En móvil, debajo, lo que antes llevaba el menú lateral: idioma, moneda, contacto y los enlaces
 * «Profesionales» y «Volver a la web». El tema pasa ahí los bloques `_desktop_*` de la barra
 * superior (que en móvil no se ve) a sus `_mobile_*`.
 *}
<nav class="zm-shop-menu zm-shop-menu--header col-auto" aria-label="{$zementFamilyMenu.title}">
    <details class="zm-shop-menu__details" data-zm-shop-menu>
        <summary class="zm-shop-menu__toggle">
            <i class="material-icons" aria-hidden="true">&#xE5D2;</i>
            <span class="zm-shop-menu__title">{$zementFamilyMenu.title}</span>
        </summary>
        <div class="zm-shop-menu__panel">
            <div class="container-md">
                <ul class="zm-shop-menu__list">
                    {foreach from=$zementFamilyMenu.items item=family}
                        <li>
                            {* Familia: nombre en una línea y, debajo, su número de productos. *}
                            <a class="zm-shop-menu__family" href="{$family.url}">
                                <span class="zm-shop-menu__name">{$family.name}</span>
                                <span class="zm-shop-menu__count">{$family.countLabel}</span>
                            </a>
                            {if $family.subfamilies}
                                <ul class="zm-shop-menu__subs">
                                    {foreach from=$family.subfamilies item=subfamily}
                                        <li>
                                            <a class="zm-shop-menu__sub" href="{$subfamily.url}">
                                                <span>{$subfamily.name}</span>
                                                <span class="zm-shop-menu__count">{$subfamily.countLabel}</span>
                                            </a>
                                        </li>
                                    {/foreach}
                                </ul>
                            {/if}
                        </li>
                    {/foreach}
                </ul>
            </div>

            <div class="zm-shop-menu__extra d-md-none">
                <div class="zm-shop-menu__selects">
                    <div id="_mobile_ps_languageselector"></div>
                    <div id="_mobile_ps_currencyselector"></div>
                </div>
                <div id="_mobile_ps_contactinfo"></div>
                <div class="zm-nav-mobile">
                    <div id="_mobile_zement_pro"></div>
                    <div id="_mobile_zement_web"></div>
                </div>
            </div>
        </div>
    </details>
</nav>

<script>
    document.querySelectorAll('[data-zm-shop-menu]').forEach(function (menu) {
        var toggle = menu.querySelector('summary');
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.open) {
                menu.open = false;
                toggle.focus();
            }
        });
        document.addEventListener('click', function (event) {
            // «Compra por familia» fuera de la cabecera (p. ej. el carrito vacío): abre este menú.
            var opener = event.target instanceof Element && event.target.closest('[data-zm-open-shop-menu]');
            if (opener) {
                event.preventDefault();
                menu.open = true;
                window.scrollTo({ top: 0 });
                toggle.focus();
                return;
            }
            if (menu.open && !menu.contains(event.target)) {
                menu.open = false;
            }
        });
    });
</script>
