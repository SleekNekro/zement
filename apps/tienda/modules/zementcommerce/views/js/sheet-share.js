/*
 * «Enviar por correo» de la ficha técnica y la hoja de seguridad (hook displayZementSheetShare): envía el formulario
 * sin salir de la página y muestra el resultado. Sin JavaScript funciona igual, volviendo a la
 * ficha (controllers/front/sheet.php).
 *
 * El formulario (#zm-sheet-share-form) está fuera del de compra y los campos apuntan a él con
 * form="…". El panel se vuelve a pintar al cambiar de envase, así que todo se busca al usarlo.
 */
(() => {
  const panel = () => document.querySelector('[data-zm-sheet-share]');

  document.addEventListener(
    'toggle',
    (event) => {
      if (event.target.matches?.('[data-zm-sheet-share]') && event.target.open) {
        event.target.querySelector('input[type="email"]')?.focus();
      }
    },
    true,
  );

  document.addEventListener('submit', async (event) => {
    const form = event.target;
    const root = panel();
    if (form.id !== 'zm-sheet-share-form' || !root) {
      return;
    }
    event.preventDefault();

    const input = root.querySelector('input[type="email"]');
    const button = root.querySelector('button[type="submit"]');
    const status = root.querySelector('[data-zm-sheet-status]');
    const label = button.textContent;
    const show = (message, error) => {
      status.textContent = message;
      status.classList.toggle('zm-sheet-share__status--error', error);
    };

    button.disabled = true;
    button.textContent = root.dataset.zmSending || label;
    show('', false);
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(form),
        credentials: 'same-origin',
      });
      const data = await response.json();
      const ok = data.result === 'sent' || data.result === 'sentMany';
      show(data.message, !ok);
      if (ok) {
        input.value = '';
      }
    } catch {
      show(root.dataset.zmError || '', true);
    } finally {
      button.disabled = false;
      button.textContent = label;
    }
  });
})();
