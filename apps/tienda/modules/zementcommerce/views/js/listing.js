/**
 * Listado de una familia (módulo zementcommerce, plantilla listing.tpl): una sola barra con los
 * filtros rápidos por capa y tipo, el contador («11 productos» / «4 de 11 productos», en el
 * elemento data-zm-count del tema), el orden y el cambio entre tarjetas y tabla, sin recargar.
 * En móvil los filtros se pliegan en «Filtrar (n)» (un <details>, abierto en escritorio).
 * La gama (subfamilia) es otro filtro: sus enlaces (`data-zm-sub`, plantilla subcategories.tpl del
 * tema) llevan a `?sub=<clave>`, que el servidor ya pinta filtrado; aquí se filtra sin recargar y
 * se actualizan la dirección (para compartirla) y el título.
 * Las tarjetas del tema se reconocen por data-id-product; la tabla, por data-zm-row.
 * La vista elegida se recuerda en la sesión del navegador.
 */
(() => {
  const root = document.querySelector('[data-zm-listing]');

  if (!root) {
    return;
  }

  let index = [];
  try {
    index = JSON.parse(root.querySelector('[data-zm-listing-index]')?.textContent ?? '[]');
  } catch {
    return;
  }

  const VIEW_KEY = 'zm-listing-view';
  const filters = {};
  const status = root.querySelector('[data-zm-status]');
  const empty = root.querySelector('[data-zm-empty]');
  const table = root.querySelector('[data-zm-table]');
  const filterButtons = [...root.querySelectorAll('[data-zm-filter]')];
  const viewButtons = [...root.querySelectorAll('[data-zm-view]')];
  const subs = document.querySelector('[data-zm-subs]');
  const subLinks = subs ? [...subs.querySelectorAll('[data-zm-sub]')] : [];
  const cardList = () => document.getElementById('js-product-list');
  const filtersBox = root.querySelector('[data-zm-filters]');
  const filtersCount = root.querySelector('[data-zm-filters-count]');
  const mobile = window.matchMedia('(width < 768px)');

  /** Entrada escalonada de lo que vuelve a verse (estilo .zm-enter del tema, solo con movimiento). */
  const enter = (elements) => {
    elements.forEach((element, position) => {
      element.classList.remove('zm-enter');
      element.style.setProperty('--zm-enter-index', String(Math.min(position, 11)));
    });
    // Forzar el cálculo para que la animación vuelva a empezar.
    void root.offsetWidth;
    for (const element of elements) {
      element.classList.add('zm-enter');
    }
  };

  const matches = (product) =>
    Object.entries(filters).every(([field, value]) => !value || product[field] === value);

  const apply = (animate = false) => {
    const visible = new Set(index.filter(matches).map((product) => String(product.id)));
    const active = Object.values(filters).some(Boolean);

    const shown = [];
    for (const card of document.querySelectorAll('#js-product-list [data-id-product]')) {
      // La tarjeta va dentro de una columna de la rejilla: se oculta la columna entera.
      const cell = card.closest('.products > *') ?? card;
      cell.hidden = !visible.has(card.getAttribute('data-id-product'));
      if (!cell.hidden) {
        shown.push(cell);
      }
    }
    for (const row of root.querySelectorAll('[data-zm-row]')) {
      row.hidden = !visible.has(row.getAttribute('data-zm-row'));
      if (!row.hidden) {
        shown.push(row);
      }
    }
    if (animate) {
      enter(shown);
    }

    status.textContent = active
      ? root
          .getAttribute('data-zm-shown')
          .replace('%1$s', String(visible.size))
          .replace('%2$s', String(index.length))
      : '';
    empty.hidden = visible.size > 0;

    // Un solo contador: el del tema (se vuelve a pintar al ordenar, por eso se busca cada vez).
    const count = document.querySelector('[data-zm-count]');
    if (count) {
      count.textContent = active ? status.textContent : count.getAttribute('data-zm-total');
    }

    // «Filtrar (n)»: filtros de la barra activos (la gama va aparte, en la cabecera).
    if (filtersCount) {
      const used = Object.entries(filters).filter(([field, value]) => field !== 'sub' && value);
      filtersCount.textContent = used.length ? `(${used.length})` : '';
      filtersCount.hidden = used.length === 0;
    }
  };

  const setView = (view, animate = false) => {
    const isTable = view === 'table';
    table.hidden = !isTable;
    const list = cardList();
    if (list) {
      list.hidden = isTable;
    }
    if (animate) {
      enter(
        isTable
          ? [...root.querySelectorAll('[data-zm-row]:not([hidden])')]
          : [...document.querySelectorAll('#js-product-list .products > :not([hidden])')],
      );
    }
    for (const button of viewButtons) {
      button.setAttribute('aria-pressed', String(button.getAttribute('data-zm-view') === view));
    }
    try {
      sessionStorage.setItem(VIEW_KEY, view);
    } catch {
      // Sin almacenamiento (modo privado): la vista no se recuerda.
    }
  };

  /** Gama elegida: enlace marcado, dirección (sin recargar) y título «Familia · Gama». */
  const showSub = (value) => {
    const current = subLinks.find((link) => link.getAttribute('data-zm-sub') === value);
    for (const link of subLinks) {
      if (link === current) {
        link.setAttribute('aria-current', 'true');
      } else {
        link.removeAttribute('aria-current');
      }
    }
    // Descripción de la gama: solo la activa (con «Todos», ninguna).
    for (const description of subs.querySelectorAll('[data-zm-sub-desc]')) {
      description.hidden = description.getAttribute('data-zm-sub-desc') !== value;
    }
    if (current) {
      history.replaceState(history.state, '', current.href);
      const family = subs.getAttribute('data-zm-family');
      const name = current.getAttribute('data-zm-sub-name');
      document.title = name ? `${family} · ${name}` : family;
    }
  };

  const setFilter = (field, value) => {
    filters[field] = value;
    if (field === 'sub') {
      showSub(value);
    }
    for (const button of filterButtons) {
      if (button.getAttribute('data-zm-filter') === field) {
        button.setAttribute('aria-pressed', String(button.getAttribute('data-zm-value') === value));
      }
    }
    apply(true);
  };

  for (const button of filterButtons) {
    button.addEventListener('click', () =>
      setFilter(button.getAttribute('data-zm-filter'), button.getAttribute('data-zm-value')),
    );
  }
  for (const button of viewButtons) {
    button.addEventListener('click', () => setView(button.getAttribute('data-zm-view'), true));
  }
  root.querySelector('[data-zm-clear]')?.addEventListener('click', () => {
    for (const field of Object.keys(filters)) {
      setFilter(field, '');
    }
  });

  for (const link of subLinks) {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
        return;
      }
      event.preventDefault();
      setFilter('sub', link.getAttribute('data-zm-sub'));
    });
  }

  // La página llega ya filtrada por el servidor (sin JavaScript): a partir de aquí filtra este script.
  if (subs) {
    filters.sub = subs.getAttribute('data-zm-active') ?? '';
    subs.querySelector('[data-zm-sub-style]')?.remove();
    apply();
  }

  for (const element of root.querySelectorAll('[data-zm-js]')) {
    element.hidden = false;
  }

  // Filtros plegados en móvil, siempre abiertos en escritorio; Escape los pliega.
  if (filtersBox) {
    const syncFilters = () => {
      filtersBox.open = !mobile.matches;
    };
    syncFilters();
    mobile.addEventListener('change', syncFilters);
    filtersBox.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && mobile.matches && filtersBox.open) {
        filtersBox.open = false;
        filtersBox.querySelector('summary')?.focus();
      }
    });
  }

  let saved = 'cards';
  try {
    saved = sessionStorage.getItem(VIEW_KEY) ?? 'cards';
  } catch {
    // Sin almacenamiento: tarjetas.
  }
  setView(saved === 'table' ? 'table' : 'cards');

  // Al ordenar, el tema vuelve a pintar las tarjetas: se aplican de nuevo filtros y vista.
  window.prestashop?.on?.('updateProductList', () =>
    setTimeout(() => {
      apply();
      setView(table.hidden ? 'cards' : 'table');
    }),
  );
})();
