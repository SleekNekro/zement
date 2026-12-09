/**
 * Burbuja del asistente (ZementAssistantBubble): abre y cierra el panel y, la primera vez que se
 * abre, carga el chat (assistant-chat.js), que se monta con window.zmAssistantChat. Esc cierra y
 * devuelve el foco al botón.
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
