/**
 * Carrito (lateral y página): cambiar el envase o el color de una línea desde su desplegable
 * (views/templates/hook/cart-swap.tpl). Añade la combinación nueva con la misma cantidad y
 * después quita la vieja; si la nueva ya estaba en el carrito, se suman. Al terminar avisa al
 * tema (updateCart), que redibuja el carrito lateral (assets/js/zement-cart.js) y la página.
 * Si algo falla, recarga la página para enseñar el carrito tal como ha quedado.
 */
(() => {
  const post = (params) => {
    const ps = window.prestashop;
    const body = new URLSearchParams({
      token: ps.static_token,
      ajax: '1',
      action: 'update',
      ...params,
    });
    return fetch(ps.urls.pages.cart, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
      body,
    })
      .then((response) => response.json())
      .then((resp) => {
        if (resp.hasError) {
          throw new Error(resp.errors?.join(' ') || 'cart');
        }
        return resp;
      });
  };

  document.addEventListener('change', (event) => {
    const select = event.target.closest?.('[data-zm-cart-swap]');
    if (!select || !window.prestashop?.urls?.pages?.cart) {
      return;
    }
    const { idProduct, current, qty } = select.dataset;
    const next = select.value;
    if (next === current) {
      return;
    }
    const line = select.closest('.zm-cart__item, .cart__item, .zm-line');
    line?.classList.add('is-busy');
    select.disabled = true;

    post({ add: '1', id_product: idProduct, id_product_attribute: next, qty })
      .then(() => post({ delete: '1', id_product: idProduct, id_product_attribute: current }))
      .then((resp) => {
        window.prestashop.emit('updateCart', { reason: { linkAction: 'delete-from-cart' }, resp });
      })
      .catch(() => {
        window.location.reload();
      });
  });
})();
