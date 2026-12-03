/**
 * Carrito lateral (templates/_partials/zement-cart-drawer.tpl).
 *
 * - El icono del carrito lo abre con prestashop.blockcart.showModal: el panel es el «modal» del
 *   carrito de Hummingbird, que lo abre y lo cierra.
 * - Al añadir un producto no se abre el panel: el «modal» que llega (modules/ps_shoppingcart/
 *   modal.tpl) se cancela antes de abrirse y se muestra como aviso pequeño en una esquina, que
 *   se cierra solo a los 5 s (no mientras el ratón o el foco están encima).
 * - «Eliminar» quita la línea sin salir de la página y redibuja el panel abierto cuando
 *   ps_shoppingcart.js trae el carrito nuevo (sustituye .blockcart, con su <template> al día).
 */
/**
 * ¿Es oscuro lo que hay detrás del punto (x, y), sin contar `skip` (la propia ventana o aviso)?
 * Sube por los elementos hasta el primero con color de fondo; una foto o una textura sin color
 * cuenta como oscura. La usan el aviso de «añadido» (aquí) y la ventana de cantidad
 * (zementcommerce, card-dialog.js) para salir en el tono contrario al fondo.
 */
window.zementDarkBehind = (x, y, skip) => {
  const luminance = (color) => {
    const [r, g, b, a = 1] = (color.match(/[\d.]+/g) ?? []).map(Number);
    if (b === undefined || a < 0.5) {
      return null;
    }
    const channel = (value) => {
      const c = value / 255;
      return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    };
    return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
  };
  let element = document.elementsFromPoint(x, y).find((el) => !skip?.contains(el));
  while (element) {
    const style = getComputedStyle(element);
    const value = luminance(style.backgroundColor);
    if (value !== null) {
      return value < 0.2;
    }
    if (style.backgroundImage !== 'none' || element instanceof HTMLImageElement) {
      return true;
    }
    element = element.parentElement;
  }
  return false;
};

(() => {
  const template = () => document.querySelector('.blockcart [data-zm-cart-template]');
  const openDrawer = () => document.querySelector('.zm-cart.show');
  let removing = false;

  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-zm-cart-open]');
    if (opener) {
      const tpl = template();
      if (!tpl || !window.prestashop?.blockcart?.showModal || openDrawer()) {
        return;
      }
      event.preventDefault();
      window.prestashop.blockcart.showModal(tpl.innerHTML);
      return;
    }

    const remove = event.target.closest('[data-zm-cart-remove]');
    if (remove && window.prestashop) {
      event.preventDefault();
      removing = true;
      remove.closest('.zm-cart__item')?.classList.add('zm-cart__item--removing');
      const url = new URL(remove.href);
      url.searchParams.set('ajax', '1');
      url.searchParams.set('action', 'update');
      fetch(url, { method: 'POST', headers: { Accept: 'application/json' } })
        .then((response) => response.json())
        .then((resp) => {
          window.prestashop.emit('updateCart', {
            reason: { linkAction: 'delete-from-cart' },
            resp,
          });
        })
        .catch(() => {
          removing = false;
          window.location.href = remove.href;
        });
    }
  });

  // Aviso de producto añadido.
  const ADDED_MS = 5000;
  let toast = null;
  let timer = null;

  const closeToast = () => {
    clearTimeout(timer);
    if (!toast) {
      return;
    }
    const leaving = toast;
    toast = null;
    leaving.classList.remove('is-shown');
    setTimeout(() => leaving.remove(), 300);
  };

  const armTimer = () => {
    clearTimeout(timer);
    timer = setTimeout(closeToast, ADDED_MS);
  };

  document.addEventListener('show.bs.modal', (event) => {
    const carrier = event.target.closest?.('[data-zm-added]');
    if (!carrier) {
      return;
    }
    event.preventDefault();
    const content = carrier.querySelector('.zm-added');
    carrier.remove();
    if (!content) {
      return;
    }
    if (toast) {
      toast.remove();
    }
    toast = content;
    document.body.appendChild(toast);
    // Tono contrario al fondo de la esquina donde aparece (estilos al final de zement.css).
    const box = toast.getBoundingClientRect();
    const dark = window.zementDarkBehind(box.left + box.width / 2, box.top + box.height / 2, toast);
    toast.dataset.tone = dark ? 'light' : 'dark';
    requestAnimationFrame(() => toast?.classList.add('is-shown'));
    toast.addEventListener('mouseenter', () => clearTimeout(timer));
    toast.addEventListener('mouseleave', armTimer);
    toast.addEventListener('focusin', () => clearTimeout(timer));
    toast.addEventListener('focusout', armTimer);
    armTimer();
  });

  document.addEventListener('click', (event) => {
    if (
      event.target.closest('[data-zm-added-close]') ||
      event.target.closest('.zm-added [data-zm-cart-open]')
    ) {
      closeToast();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeToast();
    }
  });

  // Tras «Eliminar», cuando llega el carrito nuevo, el panel abierto toma el <template> nuevo.
  // Solo entonces: al añadir, el panel ya viene al día (y con el aviso «Añadido»).
  new MutationObserver(() => {
    const drawer = openDrawer();
    const tpl = template();
    if (!removing || !drawer || !tpl) {
      return;
    }
    const fresh = tpl.content.querySelector('.modal-content');
    const current = drawer.querySelector('.modal-content');
    if (fresh && current && fresh.innerHTML !== current.innerHTML) {
      current.replaceWith(fresh.cloneNode(true));
      removing = false;
    }
  }).observe(document.body, { childList: true, subtree: true });
})();
