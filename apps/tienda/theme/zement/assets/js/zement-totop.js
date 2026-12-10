/**
 * Botón «Volver arriba»: aparece al bajar más de una pantalla y sube al principio de la página.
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
  const update = () => {
    button.classList.toggle('is-visible', window.scrollY > window.innerHeight);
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
