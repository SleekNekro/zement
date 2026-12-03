/**
 * Ventanas del menú (acceso profesional, contacto): cada enlace con `data-dialog-open="<id>"` abre el
 * <dialog data-dialog> con ese id en lugar de navegar. Se cierran con Esc, con el aspa o pulsando fuera.
 * Sin JavaScript, los enlaces siguen llevando a su sección.
 */
/** Luminancia relativa (WCAG) de un color CSS calculado, o null si es transparente o no se entiende. */
function luminance(color: string): number | null {
  const [r, g, b, a = 1] = (color.match(/[\d.]+/g) ?? []).map(Number);
  if (b === undefined || a < 0.5) return null;
  const channel = (value: number) => {
    const c = value / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  };
  return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
}

/**
 * ¿Es oscuro lo que queda detrás de la ventana? Mira el centro de la pantalla (donde se abre) y sube
 * por los elementos hasta el primero con fondo de color. Una foto o un degradado sin color de fondo
 * cuentan como oscuros: las secciones con imagen del sitio lo son.
 */
function isDarkBehind(): boolean {
  let element = document.elementFromPoint(window.innerWidth / 2, window.innerHeight / 2);
  while (element) {
    const style = getComputedStyle(element);
    const value = luminance(style.backgroundColor);
    if (value !== null) return value < 0.2;
    if (style.backgroundImage !== 'none' || element instanceof HTMLImageElement) return true;
    element = element.parentElement;
  }
  return false;
}

document.querySelectorAll<HTMLAnchorElement>('[data-dialog-open]').forEach((link) => {
  const dialog = document.getElementById(link.dataset.dialogOpen ?? '');
  if (!(dialog instanceof HTMLDialogElement)) return;
  link.addEventListener('click', (event) => {
    // Ctrl/Cmd + clic o clic central: dejar que el navegador abra el enlace como siempre.
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    event.preventDefault();
    // En móvil, cerrar antes el panel del menú para que no quede debajo.
    link.closest<HTMLDetailsElement>('details[data-mobile-menu]')?.removeAttribute('open');
    // Sobre fondo oscuro, la ventana sale en claro para distinguirse (estilos en global.css).
    dialog.dataset.tone = isDarkBehind() ? 'light' : 'dark';
    dialog.showModal();
  });
});

document.querySelectorAll<HTMLDialogElement>('dialog[data-dialog]').forEach((dialog) => {
  // Clic en el fondo (fuera del contenido): el destino es el propio <dialog>.
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
});
