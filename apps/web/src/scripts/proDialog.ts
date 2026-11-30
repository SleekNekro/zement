/**
 * Ventana de acceso profesional: los enlaces «Profesionales» del menú (data-pro-dialog-open) la abren
 * en lugar de bajar a la sección. Se cierra con Esc, con el aspa o pulsando fuera del panel.
 */
const dialog = document.querySelector<HTMLDialogElement>('[data-pro-dialog]');

if (dialog) setupProDialog(dialog);

function setupProDialog(panel: HTMLDialogElement): void {
  for (const link of document.querySelectorAll<HTMLAnchorElement>('[data-pro-dialog-open]')) {
    link.addEventListener('click', (event) => {
      // Ctrl/Cmd + clic o clic central: dejar que el navegador abra el enlace como siempre.
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
      event.preventDefault();
      // En móvil, cerrar antes el panel del menú para que no quede debajo.
      link.closest<HTMLDetailsElement>('details[data-mobile-menu]')?.removeAttribute('open');
      panel.showModal();
    });
  }

  // Clic en el fondo (fuera del contenido): el destino es el propio <dialog>.
  panel.addEventListener('click', (event) => {
    if (event.target === panel) panel.close();
  });
}
