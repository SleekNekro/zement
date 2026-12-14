/**
 * Botón «Volver arriba»: aparece al bajar más de una pantalla y sube al principio de la página.
 * Va encima de la burbuja del asistente y cambia de color según el fondo que tiene detrás: marino
 * sobre fondos claros y papel sobre fondos oscuros (clase `is-on-dark`).
 * Con «reducir movimiento» el salto es inmediato; sin JavaScript no aparece. El texto del botón sigue el idioma de la página.
 */
(() => {
  const labels = {
    es: 'Volver arriba',
    en: 'Back to top',
    de: 'Nach oben',
    fr: 'Haut de page',
    it: 'Torna su',
    pl: 'Do góry',
    no: 'Til toppen',
    nb: 'Til toppen',
    fi: 'Takaisin ylös',
  };
  const lang = (document.documentElement.lang || 'es').slice(0, 2).toLowerCase();
  const label = labels[lang] ?? labels.es;

  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'zm-totop';
  button.setAttribute('aria-label', label);
  button.title = label;
  button.innerHTML =
    '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">' +
    '<path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="1.75" ' +
    'stroke-linecap="square"/></svg>';
  document.body.append(button);

  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  // Luminancia (0–1) de un color calculado: rgb()/rgba() u oklch(); null si es transparente.
  const lightness = (color) => {
    const n = (color.match(/[\d.]+%?/g) || []).map(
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
    const x = box.left + box.width / 2;
    const y = box.top + box.height / 2;
    for (const el of document.elementsFromPoint(x, y)) {
      if (el === button || button.contains(el) || el.closest('.zm-bubble')) {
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

  window.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update, { passive: true });

  button.addEventListener('click', (event) => {
    window.scrollTo({ top: 0, behavior: reduced.matches ? 'auto' : 'smooth' });
    // Con teclado (detail 0) el foco va al principio de la página; con ratón solo se suelta.
    if (event.detail === 0) {
      document.querySelector('a[href], button')?.focus({ preventScroll: true });
    } else {
      button.blur();
    }
  });

  update();
})();
