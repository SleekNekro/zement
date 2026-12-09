{**
 * Portada al estilo de una tienda clásica:
 * 1. bloque principal: titular de la marca (el <h1>), «Ver productos» (baja al catálogo) y el
 *    acceso profesional;
 * 2. el catálogo: todos los productos en una rejilla (4 columnas en escritorio, 3 en tableta y 2
 *    en móvil), agrupados por familia (Microcemento, Imprimaciones, Reparadores y Barnices
 *    primero, ZementHome::HOME_FIRST, y después las demás en el orden del catálogo). Encima, un
 *    filtro rápido «Todos · Familia · …», con los botones en su propio orden
 *    (ZementHome::FILTER_FIRST), que muestra solo una familia sin recargar ni cambiar de
 *    página (la dirección guarda la familia elegida en #<familia>, para volver atrás sin
 *    perderla); los productos entran en cascada y, con una familia elegida, «Todos los
 *    productos» lleva a su página. Sin JavaScript no hay filtro y se ven todos los productos;
 * 3. después, la banda azul marino «¿Eres profesional?» (o, para una cuenta profesional
 *    aprobada, el recordatorio de que ve sus precios sin IVA).
 *}
{if $zementHero}
    <section class="zm-home-hero" aria-labelledby="zm-home-hero-title">
        {if $zementHero.image}
            <img class="zm-home-hero__image" src="{$zementHero.image}" alt="" loading="eager" fetchpriority="high">
        {/if}
        <div class="zm-home-hero__content container">
            {* El titular es el <h1> de la portada (la cabecera ya no envuelve el logotipo en <h1>). *}
            <h1 class="zm-home-hero__title" id="zm-home-hero-title">
                {foreach from=$zementHero.title item=line}<span>{$line}</span>{if !$line@last} {/if}{/foreach}
            </h1>
            <div class="zm-home-hero__actions">
                <a class="btn zm-btn-light" href="#zm-home-catalog">{$zementHero.shop}</a>
                <a class="btn zm-btn-outline-light" href="{$zementHero.pro.url}">{$zementHero.pro.label}</a>
            </div>
        </div>
    </section>
{/if}

{if $zementFamilies}
    <div class="zm-home-band zm-home-band--paper">
        <section class="zm-home-row zm-home-catalog container" id="zm-home-catalog" aria-labelledby="zm-home-catalog-title" data-zm-catalog>
            <div class="zm-home-row__head">
                <h2 class="zm-home-row__title" id="zm-home-catalog-title">{$zementCatalog.title}</h2>
            </div>

            {* Sin JavaScript el filtro no se muestra (lo enseña el script de abajo). *}
            <div class="zm-filter" role="group" aria-label="{$zementCatalog.filter}" data-zm-catalog-filters hidden>
                <button class="zm-filter__chip" type="button" aria-pressed="true" data-zm-filter="">
                    {$zementCatalog.all} <span class="zm-filter__count">{$zementCatalog.count}</span>
                </button>
                {foreach from=$zementFilters item=family}
                    <button class="zm-filter__chip" type="button" aria-pressed="false" data-zm-filter="{$family.slug}"
                        data-zm-name="{$family.name}" data-zm-count="{$family.count}" data-zm-summary="{$family.summary}">
                        {$family.name} <span class="zm-filter__count">{$family.count}</span>
                    </button>
                {/foreach}
            </div>

            {*
             * Isla del filtro: con una familia elegida, flota abajo con su nombre, su número de
             * productos y su resumen en dos líneas; se recoge sola en una pastilla con el nombre y
             * se abre al pulsarla. Solo mientras el catálogo está a la vista (script de abajo).
             *}
            <div class="zm-island" data-zm-island hidden>
                <button class="zm-island__bar" type="button" aria-expanded="false" aria-controls="zm-island-body">
                    <span class="zm-island__name" data-zm-island-name></span>
                    <span class="zm-island__count" data-zm-island-count></span>
                    <i class="material-icons zm-island__chevron" aria-hidden="true">&#xE5CF;</i>
                </button>
                <div class="zm-island__body" id="zm-island-body">
                    <p class="zm-island__text" data-zm-island-text></p>
                </div>
            </div>

            <div class="zm-home-catalog__grid">
                {* Una sección por familia, con su título y su número de productos. *}
                {foreach from=$zementFamilies item=family}
                    <section class="zm-home-catalog__family" data-zm-family="{$family.slug}" aria-labelledby="zm-family-{$family.slug}">
                        <h3 class="zm-home-catalog__heading" id="zm-family-{$family.slug}">
                            {$family.name}
                            <span class="zm-home-catalog__count">{$family.count}</span>
                        </h3>
                        {include file='catalog/_partials/productlist.tpl' products=$family.products}
                    </section>
                {/foreach}
            </div>
        </section>
    </div>

    {if $zementProBand}
        <section class="zm-pro-band" aria-labelledby="zm-pro-band-title">
            <div class="zm-pro-band__inner container">
                <div class="zm-pro-band__copy">
                    <h2 class="zm-pro-band__title" id="zm-pro-band-title">{$zementProBand.title}</h2>
                    <p class="zm-pro-band__text">{$zementProBand.text}</p>
                </div>
                <a class="btn zm-btn-light zm-pro-band__cta" href="{$zementProBand.url}">
                    {$zementProBand.cta}
                    <i class="material-icons rtl-flip" aria-hidden="true">&#xE5C8;</i>
                </a>
            </div>
        </section>
    {/if}

    <script>
        {*
         * Filtro rápido del catálogo: muestra solo la familia elegida, sin recargar ni cambiar de
         * página (no hay páginas de familia: las suyas llevan aquí, zementcommerce). La familia va
         * en la dirección (#microcemento) con replaceState, para que al volver de un producto siga
         * elegida. Los productos que quedan a la vista entran en cascada con la
         * misma transición que al desplazarse (clase `motion`, motion.js); sin ella, cambian sin más.
         *}
        (function () {
            var catalog = document.querySelector('[data-zm-catalog]');
            if (!catalog) return;
            var filters = catalog.querySelector('[data-zm-catalog-filters]');
            var chips = [].slice.call(filters.querySelectorAll('[data-zm-filter]'));
            var groups = [].slice.call(catalog.querySelectorAll('[data-zm-family]'));
            var slugs = chips.map(function (chip) { return chip.getAttribute('data-zm-filter'); });

            {* Isla: abierta al elegir familia; se recoge a los 5 s o al desplazarse 160 px. *}
            var island = catalog.querySelector('[data-zm-island]');
            var islandBar = island.querySelector('.zm-island__bar');
            var islandTimer = null;
            var islandFrom = 0;
            var expand = function (open) {
                clearTimeout(islandTimer);
                island.classList.toggle('is-open', open);
                islandBar.setAttribute('aria-expanded', String(open));
                if (open) {
                    islandFrom = window.scrollY;
                    islandTimer = setTimeout(function () { expand(false); }, 5000);
                }
            };
            var showIsland = function (chip) {
                if (!chip) {
                    expand(false);
                    island.hidden = true;
                    return;
                }
                island.querySelector('[data-zm-island-name]').textContent = chip.getAttribute('data-zm-name');
                island.querySelector('[data-zm-island-count]').textContent = chip.getAttribute('data-zm-count');
                island.querySelector('[data-zm-island-text]').textContent = chip.getAttribute('data-zm-summary');
                island.hidden = false;
                expand(chip.getAttribute('data-zm-summary') !== '');
            };
            islandBar.addEventListener('click', function () {
                expand(!island.classList.contains('is-open'));
            });
            window.addEventListener('scroll', function () {
                if (island.classList.contains('is-open') && Math.abs(window.scrollY - islandFrom) > 160) expand(false);
            }, { passive: true });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && island.classList.contains('is-open')) expand(false);
            });
            {* Fuera de la vista del catálogo (portada arriba, banda profesional, pie), se esconde. *}
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (entries) {
                    island.classList.toggle('is-away', !entries[0].isIntersecting);
                }).observe(catalog.querySelector('.zm-home-catalog__grid'));
            }

            var cascade = function () {
                if (!document.documentElement.classList.contains('motion')) return;
                var cards = [].slice.call(catalog.querySelectorAll('[data-zm-family]:not([hidden]) .products > *'));
                cards.forEach(function (card, index) {
                    card.classList.remove('is-visible');
                    {* Escalonado por filas: como mucho tres filas de cuatro. *}
                    card.style.setProperty('--zm-reveal-index', String(Math.min(index, 11)));
                });
                void catalog.offsetWidth;
                requestAnimationFrame(function () {
                    cards.forEach(function (card) { card.classList.add('is-visible'); });
                });
            };

            var select = function (slug, animate) {
                chips.forEach(function (chip) {
                    chip.setAttribute('aria-pressed', String(chip.getAttribute('data-zm-filter') === slug));
                });
                groups.forEach(function (group) {
                    group.hidden = slug !== '' && group.getAttribute('data-zm-family') !== slug;
                });
                if (animate) cascade();
                showIsland(slug === '' ? null : chips[slugs.indexOf(slug)]);
            };

            chips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    var slug = chip.getAttribute('data-zm-filter');
                    if (chip.getAttribute('aria-pressed') === 'true') return;
                    select(slug, true);
                    {* En móvil los filtros se deslizan: el elegido se ve entero. *}
                    chip.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
                    history.replaceState(null, '', slug ? '#' + slug : location.pathname + location.search);
                });
            });

            filters.hidden = false;
            var initial = decodeURIComponent(location.hash.slice(1));
            select(slugs.indexOf(initial) > 0 ? initial : '', false);
        })();
    </script>
{/if}
