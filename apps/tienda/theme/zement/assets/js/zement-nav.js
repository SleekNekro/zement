/**
 * Volver a la familia desde la ficha y desde el carrito, sin perder el sitio.
 *
 * - Al pasar por una familia se guarda su dirección (con el filtro que lleve: listing.js lo
 *   pone en la dirección) y la posición de la página.
 * - Ficha de producto, «Volver a <familia>» ([data-zm-back]): si se llegó a la ficha desde la
 *   familia del botón, lleva a ella con su filtro y a la misma altura; si no (desde otra
 *   familia, la portada, la búsqueda o de fuera), a la familia que nombra el botón.
 *   No usa el historial: elegir envase o color añade pasos al historial de la ficha.
 * - Carrito, [data-zm-last-listing] («Continuar comprando», «Volver a la tienda»): a la última
 *   familia vista en vez de a la portada.
 */
(() => {
  const LISTING = 'zm-last-listing';
  const RESTORE = 'zm-restore-scroll';

  const storage = (() => {
    try {
      return window.sessionStorage;
    } catch {
      return null;
    }
  })();
  if (!storage) {
    return;
  }

  const read = (key) => {
    try {
      return JSON.parse(storage.getItem(key) ?? 'null');
    } catch {
      return null;
    }
  };

  if (document.body.id === 'category') {
    // Vuelta desde la ficha: a la altura a la que se dejó la familia.
    const restore = read(RESTORE);
    storage.removeItem(RESTORE);
    if (restore && restore.url === location.href) {
      if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
      }
      // Sin animación (la página tiene scroll-behavior: smooth) y con las fotos ya colocadas.
      const go = () => window.scrollTo({ top: restore.y, behavior: 'instant' });
      if (document.readyState === 'complete') {
        go();
      } else {
        window.addEventListener('load', go);
      }
    }

    const remember = () =>
      storage.setItem(LISTING, JSON.stringify({ url: location.href, y: window.scrollY }));
    remember();
    window.addEventListener('pagehide', remember);
    document.addEventListener('click', remember, true);
  }

  const listing = read(LISTING);
  if (!listing?.url) {
    return;
  }

  for (const link of document.querySelectorAll('[data-zm-last-listing]')) {
    link.href = listing.url;
  }

  const back = document.querySelector('[data-zm-back]');
  if (!back) {
    return;
  }
  try {
    const family = new URL(back.href, location.href);
    const last = new URL(listing.url, location.href);
    // Solo si se llegó a la ficha desde esa familia: una visita anterior no cuenta.
    const from = new URL(document.referrer || 'about:blank');
    const isSame = (a, b) => a.host === b.host && a.pathname === b.pathname;
    if (!isSame(last, family) || !isSame(from, last)) {
      return;
    }
  } catch {
    return;
  }

  back.href = listing.url;
  back.addEventListener('click', () => storage.setItem(RESTORE, JSON.stringify(listing)));
})();
