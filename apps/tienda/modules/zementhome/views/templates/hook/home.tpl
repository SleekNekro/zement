{**
 * Portada al estilo de una tienda clásica:
 * 1. bloque principal: titular de la marca (el <h1>), acceso profesional y el sistema en la web;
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
                <a class="btn zm-btn-light" href="{$zementHero.pro.url}">{$zementHero.pro.label}</a>
                {if $zementHero.system.url}
                    <a class="btn zm-btn-outline-light" href="{$zementHero.system.url}">{$zementHero.system.label}</a>
                {/if}
            </div>
        </div>
    </section>
{/if}

{if $zementFamilies}
    <div class="zm-home-band zm-home-band--paper">
        <section class="zm-home-row zm-home-catalog container" aria-labelledby="zm-home-catalog-title" data-zm-catalog>
            <div class="zm-home-row__head">
                <h2 class="zm-home-row__title" id="zm-home-catalog-title">{$zementCatalog.title}</h2>
                <a class="zm-home-row__all" href="" data-zm-catalog-all data-zm-off>
                    {l s='All products' d='Shop.Theme.Catalog'} (<span data-zm-catalog-count></span>)
                    <span class="visually-hidden">· <span data-zm-catalog-name></span></span>
                </a>
            </div>

            {* Sin JavaScript el filtro no se muestra (lo enseña el script de abajo). *}
            <div class="zm-filter" role="group" aria-label="{$zementCatalog.filter}" data-zm-catalog-filters hidden>
                <button class="zm-filter__chip" type="button" aria-pressed="true" data-zm-filter="">
                    {$zementCatalog.all} <span class="zm-filter__count">{$zementCatalog.count}</span>
                </button>
                {foreach from=$zementFilters item=family}
                    <button class="zm-filter__chip" type="button" aria-pressed="false" data-zm-filter="{$family.slug}"
                        data-zm-url="{$family.url}" data-zm-count="{$family.count}" data-zm-name="{$family.name}">
                        {$family.name} <span class="zm-filter__count">{$family.count}</span>
                    </button>
                {/foreach}
            </div>

            <div class="zm-home-catalog__grid">
                {foreach from=$zementFamilies item=family}
                    <div class="zm-home-catalog__family" data-zm-family="{$family.slug}">
                        {include file='catalog/_partials/productlist.tpl' products=$family.products}
                    </div>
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
         * página. La familia va en la dirección (#microcemento) con replaceState, para que al volver
         * de un producto siga elegida. Los productos que quedan a la vista entran en cascada con la
         * misma transición que al desplazarse (clase `motion`, motion.js); sin ella, cambian sin más.
         *}
        (function () {
            var catalog = document.querySelector('[data-zm-catalog]');
            if (!catalog) return;
            var filters = catalog.querySelector('[data-zm-catalog-filters]');
            var chips = [].slice.call(filters.querySelectorAll('[data-zm-filter]'));
            var groups = [].slice.call(catalog.querySelectorAll('[data-zm-family]'));
            var all = catalog.querySelector('[data-zm-catalog-all]');
            var slugs = chips.map(function (chip) { return chip.getAttribute('data-zm-filter'); });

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
                var chip = chips[slugs.indexOf(slug)];
                all.toggleAttribute('data-zm-off', slug === '');
                if (slug !== '') {
                    all.href = chip.getAttribute('data-zm-url');
                    all.querySelector('[data-zm-catalog-count]').textContent = chip.getAttribute('data-zm-count');
                    all.querySelector('[data-zm-catalog-name]').textContent = chip.getAttribute('data-zm-name');
                }
                if (animate) cascade();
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
