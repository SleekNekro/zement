/**
 * Chat del asistente dentro de la burbuja (lo carga assistant-bubble.js al abrirla). Manda la
 * conversación entera al controlador assistant en cada mensaje, con el producto de la ficha si lo
 * hay, y la guarda en sessionStorage para seguirla al cambiar de página. Si el asistente pasa la
 * consulta al equipo (handoff), ofrece escribir o llamar: por este chat el equipo no contesta.
 */
(() => {
  const STORAGE_KEY = 'zm-assistant-chat-v1';

  const read = () => {
    try {
      const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? '[]');

      return Array.isArray(saved) ? saved : [];
    } catch {
      return [];
    }
  };

  const save = (items) => {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    } catch {
      // Sin almacenamiento (modo privado estricto): la conversación dura lo que la página.
    }
  };

  const element = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) {
      node.className = className;
    }
    if (text !== undefined) {
      node.textContent = text;
    }

    return node;
  };

  const mount = (container, config) => {
    const t = config.strings;
    let items = read();

    const intro = element(
      'li',
      'zm-chat__message zm-chat__message--assistant zm-chat__intro',
      t.intro,
    );
    const log = element('ol', 'zm-chat__log');
    log.setAttribute('aria-live', 'polite');
    log.setAttribute('aria-relevant', 'additions');

    const form = element('form', 'zm-chat__form');
    const label = element('label', 'visually-hidden', t.label);
    label.htmlFor = 'zm-chat-text';
    const text = element('textarea', 'form-control zm-chat__text');
    text.id = 'zm-chat-text';
    text.rows = 2;
    text.maxLength = config.maxChars;
    text.placeholder = t.placeholder;
    text.required = true;
    const send = element('button', 'btn btn-primary zm-chat__send');
    send.type = 'submit';
    send.setAttribute('aria-label', t.send);
    send.title = t.send;
    const sendIcon = element('i', 'material-icons', 'send');
    sendIcon.setAttribute('aria-hidden', 'true');
    send.append(sendIcon);
    form.append(label, text, send);

    const footer = element('footer', 'zm-chat__footer');
    const note = element('p', 'zm-chat__note', `${t.note} `);
    if (config.privacyUrl) {
      const privacy = element('a', '', t.privacy);
      privacy.href = config.privacyUrl;
      privacy.target = '_blank';
      privacy.rel = 'noopener';
      note.append(privacy);
    }
    const reset = element('button', 'zm-chat__reset', t.reset);
    reset.type = 'button';
    footer.append(note, reset);

    log.append(intro);
    container.replaceChildren(log, form, footer);

    const contact = (summary) => {
      const box = element('div', 'zm-chat__handoff');
      box.append(element('p', '', t.handoff));
      const links = element('p', 'zm-chat__handoff-links');
      const mail = element('a', 'btn btn-outline-primary btn-sm', t.email);
      const body = summary ? `\n\n${summary}` : '';
      mail.href = `mailto:${config.email}?subject=${encodeURIComponent(t.mailSubject)}&body=${encodeURIComponent(body)}`;
      const phone = element('a', 'btn btn-outline-primary btn-sm', `${t.phone} · ${config.phone}`);
      phone.href = `tel:${config.phone.replace(/\s+/g, '')}`;
      links.append(mail, phone);
      box.append(links);

      return box;
    };

    // El modelo a veces marca negritas con **…**: se pintan como <strong>, sin interpretar HTML.
    const rich = (node, body) => {
      body.split(/\*\*(.+?)\*\*/s).forEach((part, index) => {
        if (part) {
          node.append(index % 2 ? element('strong', '', part) : document.createTextNode(part));
        }
      });
    };

    const render = (item) => {
      const node = element('li', `zm-chat__message zm-chat__message--${item.role}`);
      rich(node, item.text);
      if (typeof item.handoff === 'string') {
        node.append(contact(item.handoff));
      }
      log.append(node);
      node.scrollIntoView({ block: 'nearest' });

      return node;
    };

    items.forEach(render);

    const conversation = () =>
      items
        .filter((item) => item.role === 'user' || item.role === 'assistant')
        .map(({ role, text: body }) => ({ role, text: body }))
        .slice(-config.maxMessages);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const message = text.value.trim();
      if (!message || send.disabled) {
        return;
      }
      const question = { role: 'user', text: message };
      items.push(question);
      render(question);
      text.value = '';
      send.disabled = true;
      // Tres puntos animados; el texto queda para los lectores de pantalla.
      const typing = element(
        'li',
        'zm-chat__message zm-chat__message--assistant zm-chat__message--typing',
      );
      const dots = element('span', 'zm-chat__dots');
      dots.setAttribute('aria-hidden', 'true');
      dots.append(element('span'), element('span'), element('span'));
      typing.append(element('span', 'visually-hidden', t.typing), dots);
      log.append(typing);
      typing.scrollIntoView({ block: 'nearest' });

      try {
        const response = await fetch(config.url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            token: config.token,
            messages: conversation(),
            product: config.product?.id ?? null,
          }),
        });
        const data = await response.json().catch(() => ({}));
        typing.remove();
        if (!response.ok || typeof data.reply !== 'string') {
          // Sin respuesta: el mensaje se quita para que la conversación siga alternando.
          items.pop();
          render({ role: 'error', text: data.error ?? t.error });
          return;
        }
        // handoff: resumen para el correo ('' si no lo hay); null si no se pasa al equipo.
        const answer = {
          role: 'assistant',
          text: data.reply,
          handoff: data.handoff ? String(data.handoff.summary ?? '') : null,
        };
        items.push(answer);
        render(answer);
      } catch {
        typing.remove();
        items.pop();
        render({ role: 'error', text: t.error });
      } finally {
        save(items);
        send.disabled = false;
        text.focus();
      }
    });

    // Intro envía, Mayúsculas + Intro hace salto de línea.
    text.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        form.requestSubmit();
      }
    });

    reset.addEventListener('click', () => {
      items = [];
      save(items);
      log.replaceChildren(intro);
      text.focus();
    });

    return { focus: () => text.focus() };
  };

  window.zmAssistantChat = { mount };
})();
