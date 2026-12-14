/**
 * Burbuja del asistente (components/layout/AssistantBubble.astro): abre y cierra el panel y, la
 * primera vez que se abre, carga el chat (assistantChat.ts, en su propio fichero). Esc cierra y
 * devuelve el foco al botón. Sobre fondos oscuros el botón se vuelve papel (.is-on-dark), como
 * «Volver arriba».
 */
import { isOnDark } from '../lib/backdrop';
import type { AssistantConfig, AssistantChat } from './assistantChat';

const root = document.querySelector<HTMLElement>('[data-zm-bubble]');
const toggle = root?.querySelector<HTMLButtonElement>('[data-zm-bubble-toggle]');
const panel = root?.querySelector<HTMLElement>('[data-zm-bubble-panel]');
const body = root?.querySelector<HTMLElement>('[data-zm-bubble-body]');
const closeButton = root?.querySelector<HTMLButtonElement>('[data-zm-bubble-close]');

if (root && toggle && panel && body && closeButton) {
  const config = JSON.parse(root.dataset.zmBubble ?? '{}') as AssistantConfig;
  let chat: AssistantChat | null = null;
  root.hidden = false;

  const open = async (): Promise<void> => {
    panel.hidden = false;
    toggle.setAttribute('aria-expanded', 'true');
    root.classList.add('is-open');
    document.documentElement.classList.add('zm-bubble-open');
    try {
      const { mount } = await import('./assistantChat');
      chat ??= mount(body, config);
      chat.focus();
    } catch {
      const message = document.createElement('p');
      message.className = 'zm-bubble__fallback';
      message.textContent = config.strings.error;
      body.replaceChildren(message);
    }
  };

  const close = (): void => {
    panel.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    root.classList.remove('is-open');
    document.documentElement.classList.remove('zm-bubble-open');
    toggle.focus();
  };

  // Color según el fondo que tiene detrás, una vez por fotograma al hacer scroll.
  let frame = 0;
  const updateTone = (): void => {
    frame = 0;
    toggle.classList.toggle(
      'is-on-dark',
      isOnDark(toggle, (el) => root.contains(el) || el.closest('[data-back-to-top]') !== null),
    );
  };
  const scheduleTone = (): void => {
    frame ||= requestAnimationFrame(updateTone);
  };
  window.addEventListener('scroll', scheduleTone, { passive: true });
  window.addEventListener('resize', scheduleTone, { passive: true });
  updateTone();

  toggle.addEventListener('click', () => (panel.hidden ? void open() : close()));
  closeButton.addEventListener('click', close);
  panel.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      event.stopPropagation();
      close();
    }
  });
}
