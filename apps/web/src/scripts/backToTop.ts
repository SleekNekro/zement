/**
 * «Volver arriba» (components/layout/BackToTop.astro): se ve al bajar más de una pantalla y sube al
 * principio de la página. Sobre fondos oscuros se vuelve papel (.is-on-dark). Con «reducir
 * movimiento» el salto es inmediato. Con teclado el foco vuelve
 * al principio de la página; con ratón solo se suelta.
 */
const button = document.querySelector<HTMLButtonElement>('[data-back-to-top]');

if (button) {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  // Luminancia (0–1) de un color calculado: rgb()/rgba() u oklch(); null si es transparente.
  const lightness = (color: string): number | null => {
    const n = (color.match(/[\d.]+%?/g) ?? []).map(
      (v) => parseFloat(v) / (v.endsWith('%') ? 100 : 1),
    );
    if (color.startsWith('oklch')) {
      return n.length > 3 && n[3] < 0.5 ? null : n[0];
    }
    if (n.length < 3 || (n.length > 3 && n[3] < 0.5)) {
      return null;
    }
    return (0.2126 * n[0] + 0.7152 * n[1] + 0.0722 * n[2]) / 255;
  };

  // El fondo es el primer color opaco bajo el centro del botón (las fotos no cuentan: se mira el
  // bloque que las contiene).
  const onDark = () => {
    const box = button.getBoundingClientRect();
    for (const el of document.elementsFromPoint(
      box.left + box.width / 2,
      box.top + box.height / 2,
    )) {
      if (button.contains(el) || el.closest('.zm-bubble')) {
        continue;
      }
      const l = lightness(getComputedStyle(el).backgroundColor);
      if (l !== null) {
        return l < 0.5;
      }
    }
    return false;
  };

  const update = () => {
    button.classList.toggle('is-visible', window.scrollY > window.innerHeight);
    button.classList.toggle('is-on-dark', onDark());
  };

  button.hidden = false;
  window.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update, { passive: true });

  button.addEventListener('click', (event) => {
    window.scrollTo({ top: 0, behavior: reduced.matches ? 'auto' : 'smooth' });
    if (event.detail === 0) {
      document.querySelector<HTMLElement>('a[href], button')?.focus({ preventScroll: true });
    } else {
      button.blur();
    }
  });

  update();
}
