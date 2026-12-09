{**
 * Cabecera, solo en móvil: «☰ Menú» con lo que en escritorio va en la barra superior (que en
 * móvil no se ve): idioma, moneda, contacto y los enlaces «Calcula tu proyecto», «Profesionales» y
 * «Volver a la web». El tema pasa ahí los bloques `_desktop_*` de la barra a sus `_mobile_*`.
 * Las familias no van aquí: se eligen en la portada (filtro por familia) y, dentro de cada una,
 * con sus chips de gama.
 *
 * Un <details>: funciona sin JavaScript; con él, se cierra con Escape (vuelve el foco al botón)
 * y al pulsar fuera. Con movimiento (clase `motion` en <html>), el panel entra bajando, el icono
 * pasa de ☰ a ✕ y al cerrar sale antes de cerrarse (zement.css, «Menú: animación»).
 *}
<nav class="zm-shop-menu zm-shop-menu--header col-auto d-md-none" aria-label="{$zementMenu.title}">
    <details class="zm-shop-menu__details" data-zm-shop-menu>
        <summary class="zm-shop-menu__toggle">
            <span class="zm-burger" aria-hidden="true"><span></span><span></span><span></span></span>
            <span class="zm-shop-menu__title">{$zementMenu.title}</span>
        </summary>
        <div class="zm-shop-menu__panel">
            <div class="zm-shop-menu__extra">
                <div class="zm-shop-menu__selects">
                    <div id="_mobile_ps_languageselector"></div>
                    <div id="_mobile_ps_currencyselector"></div>
                </div>
                <div id="_mobile_ps_contactinfo"></div>
                <div class="zm-nav-mobile">
                    <div id="_mobile_zement_planner"></div>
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
        var panel = menu.querySelector('.zm-shop-menu__panel');
        // Cierre animado: el panel sale (clase is-closing) y después se cierra el <details>. Sin
        // movimiento (o si la animación no llega a terminar), se cierra en el acto.
        var close = function () {
            if (!menu.open || menu.classList.contains('is-closing')) {
                return;
            }
            if (!document.documentElement.classList.contains('motion')) {
                menu.open = false;
                return;
            }
            var done = function (event) {
                // Solo cuenta la animación del panel, no las de dentro.
                if (event && event.target !== panel) {
                    return;
                }
                panel.removeEventListener('animationend', done);
                clearTimeout(fallback);
                menu.classList.remove('is-closing');
                menu.open = false;
            };
            var fallback = setTimeout(done, 400);
            menu.classList.add('is-closing');
            panel.addEventListener('animationend', done);
        };
        toggle.addEventListener('click', function (event) {
            if (menu.open) {
                event.preventDefault();
                close();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.open) {
                close();
                toggle.focus();
            }
        });
        document.addEventListener('click', function (event) {
            if (menu.open && !menu.contains(event.target)) {
                close();
            }
        });
    });
</script>
