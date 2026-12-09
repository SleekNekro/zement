/**
 * Volver al catálogo de la portada desde la ficha y desde el carrito, sin perder el sitio. No hay
 * páginas de familia: el catálogo de la portada se filtra por familia (#microcemento en la
 * dirección, zementhome/home.tpl).
 *
 * - En la portada se guarda su dirección (con el filtro que lleve) y la posición de la página.
 * - Ficha de producto, «Volver a productos» ([data-zm-back]): si se llegó a la ficha desde la
 *   portada, vuelve a ella con el mismo filtro y a la misma altura; si no (búsqueda, otra ficha o
 *   de fuera), al catálogo filtrado por la familia del producto, que es lo que trae el botón.
 *   No usa el historial: elegir envase o color añade pasos al historial de la ficha.
 * - Carrito, [data-zm-last-listing] («Continuar comprando», «Ir a la portada»): a la portada tal
 *   como se dejó (filtro y altura).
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

  if (document.body.id === 'index') {
    // Vuelta desde la ficha o el carrito: a la altura a la que se dejó el catálogo.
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

    // El filtro cambia la dirección sin recargar: se lee al salir o al pulsar un enlace.
    const remember = () =>
      storage.setItem(LISTING, JSON.stringify({ url: location.href, y: window.scrollY }));
    window.addEventListener('pagehide', remember);
    document.addEventListener('click', remember, true);
    return;
  }

  const listing = read(LISTING);
  if (!listing?.url) {
    return;
  }

  const home = new URL(listing.url, location.href);
  const isHome = (url) => url.host === home.host && url.pathname === home.pathname;
  const restoreOnClick = (link) =>
    link.addEventListener('click', () => storage.setItem(RESTORE, JSON.stringify(listing)));

  for (const link of document.querySelectorAll('[data-zm-last-listing]')) {
    link.href = listing.url;
    restoreOnClick(link);
  }

  const back = document.querySelector('[data-zm-back]');
  if (!back) {
    return;
  }
  // Solo si se llegó a la ficha desde la portada: una visita anterior no cuenta.
  try {
    if (!isHome(new URL(document.referrer || 'about:blank'))) {
      return;
    }
  } catch {
    return;
  }

  back.href = listing.url;
  restoreOnClick(back);
})();
