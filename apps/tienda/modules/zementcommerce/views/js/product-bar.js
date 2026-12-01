/**
 * Ficha de producto en móvil (< 768 px): barra fija abajo con el nombre, el precio y la acción
 * principal, cuando el botón de compra del bloque de compra ya ha quedado por encima de la pantalla.
 *
 * - La acción es la del propio bloque: «Añadir al carrito» pulsa el botón de la ficha (con el envase,
 *   el color y la cantidad elegidos allí, y el aviso habitual de PrestaShop); sin precio, «Pídenos
 *   presupuesto» pulsa el de la ficha. Así no hay una segunda lógica de compra que mantener.
 * - Se esconde al volver al bloque de compra, con el aviso de cookies abierto y en escritorio.
 * - PrestaShop vuelve a pintar el bloque de compra al cambiar de envase o al añadir: se vuelve a
 *   enlazar con el botón nuevo.
 * - Sin JavaScript no hay barra (la compra sigue en su sitio). Con «reducir movimiento», sin
 *   animación (zement.css).
 */
(() => {
  const title = document.querySelector('.product__name');
  if (!title || !document.querySelector('.product__actions')) {
    return;
  }

  const mobile = window.matchMedia('(max-width: 767.98px)');
  const root = document.documentElement;
  const bar = document.createElement('div');
  bar.className = 'zm-buybar';
  bar.hidden = true;
  bar.innerHTML =
    '<div class="zm-buybar__info"><p class="zm-buybar__name"></p><p class="zm-buybar__price"></p></div>' +
    '<button type="button" class="btn btn-primary zm-buybar__action"></button>';
  document.body.append(bar);

  const name = bar.querySelector('.zm-buybar__name');
  const price = bar.querySelector('.zm-buybar__price');
  const action = bar.querySelector('.zm-buybar__action');
  name.textContent = title.textContent.trim();

  let target = null;
  let isPast = false;
  let observer = null;

  // Botón principal del bloque de compra de la ficha (no el de las tarjetas de recomendaciones):
  // añadir al carrito o, sin precio, pedir presupuesto.
  const findTarget = () =>
    document.querySelector('.product__actions .product__add-to-cart-button') ??
    document.querySelector('.product__actions .zm-quote__button');

  const consentOpen = () => {
    const consent = document.querySelector('.zm-consent');
    return Boolean(consent && !consent.hidden && consent.getClientRects().length > 0);
  };

  const update = () => {
    // PrestaShop vuelve a pintar el bloque de compra (al añadir o cambiar de envase): si el botón
    // vigilado ya no está en la página, se vigila el nuevo.
    if (target && !target.isConnected) {
      requestAnimationFrame(watch);
      return;
    }
    const isShown = mobile.matches && isPast && !consentOpen() && target !== null;
    // Solo si cambia: la barra también está en <body> y el observador vería su propio cambio.
    if (bar.hidden === isShown) {
      bar.hidden = !isShown;
      root.classList.toggle('zm-has-buybar', isShown);
    }
  };

  const fill = () => {
    target = findTarget();
    if (!target) {
      return;
    }
    const label = target.cloneNode(true);
    label.querySelector('.material-icons')?.remove();
    action.textContent = label.textContent.trim();
    action.disabled = target.disabled || target.getAttribute('aria-disabled') === 'true';
    // El importe sin el «Precio:» oculto para lectores de pantalla.
    const amount = document.querySelector('.zm-price__amount')?.cloneNode(true);
    amount?.querySelector('.visually-hidden')?.remove();
    const tax = document.querySelector('.zm-price__tax');
    const amountText = amount?.textContent.replace(/\s+/g, ' ').trim() ?? '';
    price.textContent = amountText ? `${amountText} ${tax?.textContent.trim() ?? ''}`.trim() : '';
    price.hidden = !amountText;
  };

  const watch = () => {
    observer?.disconnect();
    fill();
    if (!target) {
      update();
      return;
    }
    observer = new IntersectionObserver(([entry]) => {
      // Solo cuando el botón ha quedado por encima: al llegar a la ficha desde arriba no sale.
      isPast = !entry.isIntersecting && entry.boundingClientRect.top < 0;
      update();
    });
    observer.observe(target);
  };

  action.addEventListener('click', () => {
    if (target && !action.disabled) {
      target.click();
    }
  });

  mobile.addEventListener('change', update);
  // El aviso de cookies puede abrirse o cerrarse en cualquier momento.
  new MutationObserver(update).observe(document.body, {
    childList: true,
    attributes: true,
    attributeFilter: ['hidden'],
    subtree: true,
  });

  window.prestashop?.on?.('updatedProduct', () => requestAnimationFrame(watch));
  watch();
})();
