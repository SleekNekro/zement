/**
 * Burbuja del asistente (ZementAssistantBubble): abre y cierra el panel y, la primera vez que se
 * abre, carga el chat (assistant-chat.js), que se monta con window.zmAssistantChat. Esc cierra y
 * devuelve el foco al botón. Sobre fondos oscuros el botón se vuelve papel (.is-on-dark), como
 * «Volver arriba» (theme/zement/assets/js/zement-totop.js).
 */
(() => {
  // El hook displayBeforeBodyClosingTag va detrás de los scripts del final: se espera al documento.
  const setup = () => {
    const root = document.querySelector('[data-zm-bubble]');
    if (!root) {
      return;
    }

    const config = JSON.parse(root.getAttribute('data-zm-bubble'));
    const toggle = root.querySelector('[data-zm-bubble-toggle]');
    const panel = root.querySelector('[data-zm-bubble-panel]');
    const body = root.querySelector('[data-zm-bubble-body]');
    let chat = null;
    let loading = null;

    const loadChat = () => {
      if (window.zmAssistantChat) {
        return Promise.resolve(window.zmAssistantChat);
      }
      loading ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = config.chatScript;
        script.async = true;
        script.onload = () => resolve(window.zmAssistantChat);
        script.onerror = () => {
          loading = null;
          script.remove();
          reject(new Error('assistant-chat'));
        };
        document.body.append(script);
      });

      return loading;
    };

    const showError = () => {
      const message = document.createElement('p');
      message.className = 'zm-bubble__fallback';
      message.textContent = config.strings.error;
      body.replaceChildren(message);
    };

    const open = async () => {
      panel.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      root.classList.add('is-open');
      document.documentElement.classList.add('zm-bubble-open');
      try {
        const api = await loadChat();
        chat ??= api.mount(body, config);
        chat.focus();
      } catch {
        showError();
      }
    };

    const close = () => {
      panel.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      root.classList.remove('is-open');
      document.documentElement.classList.remove('zm-bubble-open');
      toggle.focus();
    };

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

    // El fondo es el primer color opaco bajo el centro del botón (sin contar la burbuja ni
    // «Volver arriba»); se mira una vez por fotograma al hacer scroll.
    let frame = 0;
    const updateTone = () => {
      frame = 0;
      const box = toggle.getBoundingClientRect();
      let dark = false;
      for (const el of document.elementsFromPoint(
        box.left + box.width / 2,
        box.top + box.height / 2,
      )) {
        if (root.contains(el) || el.closest('.zm-totop')) {
          continue;
        }
        const l = lightness(getComputedStyle(el).backgroundColor);
        if (l !== null) {
          dark = l < 0.5;
          break;
        }
      }
      toggle.classList.toggle('is-on-dark', dark);
    };
    const scheduleTone = () => {
      frame ||= requestAnimationFrame(updateTone);
    };
    window.addEventListener('scroll', scheduleTone, { passive: true });
    window.addEventListener('resize', scheduleTone, { passive: true });
    updateTone();

    toggle.addEventListener('click', () => (panel.hidden ? open() : close()));
    root.querySelector('[data-zm-bubble-close]').addEventListener('click', close);
    panel.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        event.stopPropagation();
        close();
      }
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setup, { once: true });
  } else {
    setup();
  }
})();
