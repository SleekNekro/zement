/**
 * Ficha de producto: «+ 1 palé» (gancho displayProductActions) sube la cantidad al siguiente
 * palé completo. El botón se vuelve a pintar al cambiar de envase, así que se escucha en el
 * documento.
 */
document.addEventListener('click', (event) => {
  const button = event.target instanceof Element ? event.target.closest('[data-zm-pallet]') : null;
  if (!button) {
    return;
  }
  const pallet = Number(button.getAttribute('data-zm-pallet'));
  const input = document.querySelector('#quantity_wanted');
  if (!input || !pallet) {
    return;
  }
  const current = Number.parseInt(input.value, 10) || 0;
  input.value = String((Math.floor(current / pallet) + 1) * pallet);
  input.dispatchEvent(new Event('input', { bubbles: true }));
  input.dispatchEvent(new Event('change', { bubbles: true }));
});
