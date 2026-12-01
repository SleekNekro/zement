/**
 * Tarjeta de producto: elegir el envase en la propia tarjeta (card-buy.tpl).
 * Sin JavaScript, los envases son etiquetas y el botón añade el marcado. Aquí pasan a ser
 * botones de alternar: el elegido cambia el precio y la combinación que añade el botón.
 * Las tarjetas que llegan después (filtros de búsqueda, carrusel) se preparan al aparecer.
 */
(() => {
  const setup = (list) => {
    if (list.hasAttribute('data-zm-buy-ready')) {
      return;
    }
    list.setAttribute('data-zm-buy-ready', '');

    const card = list.closest('[data-zm-buy]');
    const amount = card?.querySelector('[data-zm-buy-amount]');
    const from = card?.querySelector('[data-zm-buy-from]');
    const attribute = card?.querySelector('[data-zm-buy-attribute]');
    const buttons = [];

    for (const chip of list.querySelectorAll('[data-zm-buy-format]')) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = chip.className;
      button.textContent = chip.textContent;
      button.setAttribute('aria-pressed', chip.getAttribute('data-zm-buy-selected') ?? 'false');
      button.dataset.zmBuyFormat = chip.getAttribute('data-zm-buy-format') ?? '';
      button.dataset.zmBuyPrice = chip.getAttribute('data-zm-buy-price') ?? '';
      chip.replaceWith(button);
      buttons.push(button);
    }

    for (const button of buttons) {
      button.addEventListener('click', () => {
        for (const other of buttons) {
          other.setAttribute('aria-pressed', String(other === button));
        }
        if (attribute) {
          attribute.value = button.dataset.zmBuyFormat;
        }
        if (amount) {
          amount.textContent = button.dataset.zmBuyPrice;
        }
        // Con un envase elegido, el precio ya es el suyo: sin «desde».
        if (from) {
          from.hidden = true;
        }
      });
    }
  };

  const setupAll = (root = document) => {
    for (const list of root.querySelectorAll('[data-zm-buy-formats]')) {
      setup(list);
    }
  };

  setupAll();

  new MutationObserver((records) => {
    for (const record of records) {
      for (const node of record.addedNodes) {
        if (node instanceof Element) {
          setupAll(node);
        }
      }
    }
  }).observe(document.body, { childList: true, subtree: true });
})();
