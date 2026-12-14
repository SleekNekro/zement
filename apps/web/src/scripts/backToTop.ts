/**
 * «Volver arriba» (components/layout/BackToTop.astro): se ve al bajar más de una pantalla y sube al
 * principio de la página. Sobre fondos oscuros se vuelve papel (.is-on-dark). Con «reducir
 * movimiento» el salto es inmediato. Con teclado el foco vuelve
 * al principio de la página; con ratón solo se suelta.
 */
import { isOnDark } from '../lib/backdrop';

const button = document.querySelector<HTMLButtonElement>('[data-back-to-top]');

if (button) {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const update = () => {
    button.classList.toggle('is-visible', window.scrollY > window.innerHeight);
    button.classList.toggle(
      'is-on-dark',
      isOnDark(button, (el) => button.contains(el) || el.closest('.zm-bubble') !== null),
    );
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
