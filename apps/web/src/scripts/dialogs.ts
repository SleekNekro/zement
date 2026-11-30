/**
 * Ventanas del menú (acceso profesional, contacto): cada enlace con `data-dialog-open="<id>"` abre el
 * <dialog data-dialog> con ese id en lugar de navegar. Se cierran con Esc, con el aspa o pulsando fuera.
 * Sin JavaScript, los enlaces siguen llevando a su sección.
 */
document.querySelectorAll<HTMLAnchorElement>('[data-dialog-open]').forEach((link) => {
  const dialog = document.getElementById(link.dataset.dialogOpen ?? '');
  if (!(dialog instanceof HTMLDialogElement)) return;
  link.addEventListener('click', (event) => {
    // Ctrl/Cmd + clic o clic central: dejar que el navegador abra el enlace como siempre.
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    event.preventDefault();
    // En móvil, cerrar antes el panel del menú para que no quede debajo.
    link.closest<HTMLDetailsElement>('details[data-mobile-menu]')?.removeAttribute('open');
    dialog.showModal();
  });
});

document.querySelectorAll<HTMLDialogElement>('dialog[data-dialog]').forEach((dialog) => {
  // Clic en el fondo (fuera del contenido): el destino es el propio <dialog>.
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
});
