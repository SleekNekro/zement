/**
 * Chat de prueba del asistente (controlador assistant, solo en modo desarrollo): guarda la
 * conversación en la página y la manda entera en cada mensaje, como hará el canal de WhatsApp.
 */
(() => {
  const box = document.querySelector('[data-zm-assistant]');
  if (!box) {
    return;
  }

  const config = JSON.parse(box.getAttribute('data-zm-assistant'));
  const log = box.querySelector('[data-zm-log]');
  const form = box.querySelector('[data-zm-form]');
  const text = box.querySelector('[data-zm-text]');
  const send = box.querySelector('[data-zm-send]');
  let messages = [];

  text.maxLength = config.maxChars;

  const add = (role, body, extra = '') => {
    const item = document.createElement('li');
    item.className = `zm-assistant__message zm-assistant__message--${role}`;
    item.textContent = body;
    if (extra) {
      const note = document.createElement('small');
      note.className = 'zm-assistant__handoff';
      note.textContent = extra;
      item.append(note);
    }
    log.append(item);
    item.scrollIntoView({ block: 'nearest' });
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = text.value.trim();
    if (!message) {
      return;
    }
    messages.push({ role: 'user', text: message });
    messages = messages.slice(-config.maxMessages);
    add('user', message);
    text.value = '';
    send.disabled = true;

    try {
      const response = await fetch(config.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ token: config.token, messages }),
      });
      const data = await response.json();
      if (!response.ok) {
        // El mensaje no se contestó: se quita para que la conversación siga alternando.
        messages.pop();
        add('error', data.error ?? config.error);
        return;
      }
      messages.push({ role: 'assistant', text: data.reply });
      const handoff = data.handoff
        ? `Pasa al equipo (${data.handoff.reason}): ${data.handoff.summary}`
        : '';
      add('assistant', data.reply, handoff);
    } catch {
      messages.pop();
      add('error', config.error);
    } finally {
      send.disabled = false;
      text.focus();
    }
  });

  box.querySelector('[data-zm-reset]').addEventListener('click', () => {
    messages = [];
    log.replaceChildren();
    text.focus();
  });
})();
