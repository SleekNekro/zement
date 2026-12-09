/**
 * Chat del asistente dentro de la burbuja (lo carga assistantBubble.ts al abrirla). Manda la
 * conversación entera a la tienda en cada mensaje (canal «web») y la guarda en sessionStorage para
 * seguirla al cambiar de página. Debajo de cada respuesta enlaza los productos que nombra; debajo
 * del chat, la tienda y la calculadora. Si el asistente pasa la consulta al equipo (handoff), ofrece
 * escribir o llamar: por este chat el equipo no contesta.
 */
import type { AssistantStrings } from '../data/assistant';

export interface AssistantConfig {
  url: string;
  /** URL de producto de la tienda con «{key}» en lugar de la clave. */
  productUrl: string;
  shopUrl: string;
  plannerUrl: string;
  page: 'system' | 'page';
  privacyUrl: string;
  email: string;
  phone: string;
  maxMessages: number;
  maxChars: number;
  strings: AssistantStrings & { external: string };
}

export interface AssistantChat {
  focus: () => void;
}

interface Product {
  key: string;
  name: string;
}

interface Item {
  role: 'user' | 'assistant' | 'error';
  text: string;
  /** Resumen para el correo ('' si no lo hay); ausente si no se pasa al equipo. */
  handoff?: string;
  products?: Product[];
}

const STORAGE_KEY = 'zm-assistant-chat-v1';

const SEND_ICON =
  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg>';
const ARROW_ICON =
  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 16L16 8M9 8h7v7"/></svg>';

const read = (): Item[] => {
  try {
    const saved: unknown = JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? '[]');
    return Array.isArray(saved) ? (saved as Item[]) : [];
  } catch {
    return [];
  }
};

const save = (items: Item[]): void => {
  try {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(items));
  } catch {
    // Sin almacenamiento (modo privado estricto): la conversación dura lo que la página.
  }
};

const element = <K extends keyof HTMLElementTagNameMap>(
  tag: K,
  className = '',
  text?: string,
): HTMLElementTagNameMap[K] => {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined) node.textContent = text;
  return node;
};

/** Enlace a la tienda: se abre en otra pestaña y lo dice a los lectores de pantalla. */
const shopLink = (
  href: string,
  text: string,
  className: string,
  external: string,
): HTMLAnchorElement => {
  const link = element('a', className, text);
  link.href = href;
  link.target = '_blank';
  link.rel = 'noopener';
  link.insertAdjacentHTML('beforeend', ARROW_ICON);
  link.append(element('span', 'sr-only', ` ${external}`));
  return link;
};

export function mount(container: HTMLElement, config: AssistantConfig): AssistantChat {
  const t = config.strings;
  let items = read();

  const log = element('ol', 'zm-chat__log');
  log.setAttribute('aria-live', 'polite');
  log.setAttribute('aria-relevant', 'additions');
  const intro = element('li', 'zm-chat__message zm-chat__message--assistant', t.intro);
  log.append(intro);

  const actions = element('div', 'zm-chat__shop');
  actions.append(
    shopLink(config.shopUrl, t.shop, 'zm-chat__shop-link', t.external),
    shopLink(config.plannerUrl, t.planner, 'zm-chat__shop-link', t.external),
  );

  const form = element('form', 'zm-chat__form');
  const label = element('label', 'sr-only', t.label);
  label.htmlFor = 'zm-chat-text';
  const text = element('textarea', 'zm-chat__text');
  text.id = 'zm-chat-text';
  text.rows = 2;
  text.maxLength = config.maxChars;
  text.placeholder = t.placeholder;
  text.required = true;
  const send = element('button', 'zm-chat__send');
  send.type = 'submit';
  send.setAttribute('aria-label', t.send);
  send.title = t.send;
  send.innerHTML = SEND_ICON;
  form.append(label, text, send);

  const footer = element('footer', 'zm-chat__footer');
  const note = element('p', 'zm-chat__note', `${t.note} `);
  const privacy = element('a', '', t.privacy);
  privacy.href = config.privacyUrl;
  note.append(privacy);
  const reset = element('button', 'zm-chat__reset', t.reset);
  reset.type = 'button';
  footer.append(note, reset);

  container.replaceChildren(log, actions, form, footer);

  // El modelo a veces marca negritas con **…**: se pintan como <strong>, sin interpretar HTML.
  const rich = (node: HTMLElement, body: string): void => {
    body.split(/\*\*(.+?)\*\*/s).forEach((part, index) => {
      if (part) {
        node.append(index % 2 ? element('strong', '', part) : document.createTextNode(part));
      }
    });
  };

  const contact = (summary: string): HTMLElement => {
    const box = element('div', 'zm-chat__extra');
    box.append(element('p', '', t.handoff));
    const links = element('p', 'zm-chat__chips');
    const mail = element('a', 'zm-chat__chip', t.email);
    const body = summary ? `\n\n${summary}` : '';
    mail.href = `mailto:${config.email}?subject=${encodeURIComponent(t.mailSubject)}&body=${encodeURIComponent(body)}`;
    const phone = element('a', 'zm-chat__chip', `${t.phone} · ${config.phone}`);
    phone.href = `tel:${config.phone.replace(/\s+/g, '')}`;
    links.append(mail, phone);
    box.append(links);
    return box;
  };

  const productLinks = (products: Product[]): HTMLElement => {
    const box = element('div', 'zm-chat__extra');
    box.append(element('p', 'zm-chat__extra-label', t.products));
    const links = element('p', 'zm-chat__chips');
    for (const product of products) {
      links.append(
        shopLink(
          config.productUrl.replace('{key}', encodeURIComponent(product.key)),
          product.name,
          'zm-chat__chip',
          t.external,
        ),
      );
    }
    box.append(links);
    return box;
  };

  const render = (item: Item): void => {
    const node = element('li', `zm-chat__message zm-chat__message--${item.role}`);
    rich(node, item.text);
    if (item.products?.length) node.append(productLinks(item.products));
    if (typeof item.handoff === 'string') node.append(contact(item.handoff));
    log.append(node);
    node.scrollIntoView({ block: 'nearest' });
  };

  items.forEach(render);

  const conversation = (): { role: string; text: string }[] =>
    items
      .filter((item) => item.role === 'user' || item.role === 'assistant')
      .map(({ role, text: body }) => ({ role, text: body }))
      .slice(-config.maxMessages);

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = text.value.trim();
    if (!message || send.disabled) return;
    const question: Item = { role: 'user', text: message };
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
    typing.append(element('span', 'sr-only', t.typing), dots);
    log.append(typing);
    typing.scrollIntoView({ block: 'nearest' });

    try {
      // text/plain: petición simple a otro origen, sin consulta previa (CORS).
      const response = await fetch(config.url, {
        method: 'POST',
        headers: { 'Content-Type': 'text/plain' },
        body: JSON.stringify({ channel: 'web', page: config.page, messages: conversation() }),
      });
      const data = (await response.json().catch(() => ({}))) as {
        reply?: unknown;
        error?: unknown;
        handoff?: { summary?: unknown } | null;
        products?: unknown;
      };
      typing.remove();
      if (!response.ok || typeof data.reply !== 'string') {
        // Sin respuesta: el mensaje se quita para que la conversación siga alternando.
        items.pop();
        render({ role: 'error', text: typeof data.error === 'string' ? data.error : t.error });
        return;
      }
      const products = Array.isArray(data.products)
        ? (data.products as Product[]).filter(
            (product) => typeof product?.key === 'string' && typeof product?.name === 'string',
          )
        : [];
      const answer: Item = { role: 'assistant', text: data.reply, products };
      if (data.handoff) answer.handoff = String(data.handoff.summary ?? '');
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
}
