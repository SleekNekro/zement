/**
 * Interfaz de «Calcula tu proyecto»: zonas (formulario por zona con su secuencia de sistema y
 * «¿Por qué este sistema?», con las manos que fija el manual) y
 * lista de compra con envases, agua de obra, importe, partidas pendientes y «Añadir todo al
 * carrito» (o «Añadir y seguir comprando», sin salir de la página). Las cantidades de envases se
 * pueden cambiar a mano (si el cliente ya tiene parte del material); el cambio vale mientras el
 * cálculo de ese envase no cambie. El cálculo está en planner-calc.js; datos y textos en #zm-planner-data. El
 * proyecto se guarda en este navegador (localStorage) para no perderlo al recargar.
 *
 * Foto del soporte (si la tienda tiene clave de API: config.photo): el navegador reduce la foto
 * (y le quita los metadatos), la tienda la pasa a Claude y devuelve el soporte que propone; se
 * marca en la lista y el cliente lo confirma o lo deshace. La foto no se guarda.
 */
(() => {
  const root = document.querySelector('[data-zm-planner]');
  const source = document.getElementById('zm-planner-data');
  const calc = window.ZementPlannerCalc;

  if (!root || !source || !calc) {
    return;
  }

  const config = JSON.parse(source.textContent);
  const { rules, products, strings: S } = config;
  const STORAGE = 'zm-planner-v1';
  const ZONE_TYPES = [
    'floor',
    'wall',
    'bath-wall',
    'bath-floor',
    'floor-out',
    'facade',
    'stairs',
    'worktop',
    'garage',
    'pool',
  ];
  // La foto solo se ofrece en zonas con soporte: no propone pasar a piscina.
  const PHOTO_ZONES = ZONE_TYPES.filter((type) => type !== 'pool');
  const SUPPORTS = ['tile', 'mineral', 'weak', 'board', 'unknown'];
  const DECORS = ['none', 'metallic-direkt', 'zement-metallic', 'metallic-lasur'];
  const number = new Intl.NumberFormat(config.locale, { maximumFractionDigits: 2 });
  const money = new Intl.NumberFormat(config.locale, {
    style: 'currency',
    currency: config.currency,
  });
  const list = root.querySelector('[data-zm-zones]');
  const addButton = root.querySelector('[data-zm-add]');
  const result = root.querySelector('[data-zm-result]');
  const resultBody = root.querySelector('[data-zm-result-body]');

  const esc = (value) =>
    String(value ?? '').replace(
      /[&<>"']/g,
      (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
    );
  const fmt = (value) => number.format(value);
  const unitLabel = (unit) => (unit === 'm2' ? 'm²' : unit);
  // Texto con espacios entre piezas: el minificador de la tienda (CCC) quita el espacio entre
  // dos expresiones de una plantilla anidada, así que se une con join.
  const words = (...parts) => parts.filter((part) => part !== '').join(' ');
  const nameOf = (key) => products[key]?.name ?? key;
  // Colores y acabados: la calculadora guarda la clave del catálogo («Matt», «Brass») y enseña
  // el nombre en el idioma de la página («Mate», «Latón»), los dos de los envases del producto.
  const packOf = (key, test) => (products[key]?.packs ?? []).find(test);
  const variantName = (key, variant) =>
    packOf(key, (pack) => pack.variant === variant)?.variantName ?? variant;
  /** Clave de un color o acabado guardado antes con su nombre en español («Latón» → «Brass»). */
  const variantKey = (key, value) =>
    packOf(key, (pack) => pack.legacy !== undefined && pack.legacy === value)?.variant ?? value;
  const t = (key, ...values) =>
    values.reduce((text, value) => text.replace('%s', value), S[key] ?? key);
  const coatsText = (count) => (Number(count) === 1 ? S.coatsOne : t('coatsN', count));

  // Largo máximo de «Describe tu acabado».
  const FINISH_WISH_MAX = 300;

  let nextId = 1;
  const newZone = (type = 'floor') => ({
    id: nextId++,
    type,
    area: '',
    support: 'mineral',
    mesh: '160',
    finish: null,
    finishMore: false,
    // Cómo elige el acabado: «auto» (lo describe y elige Claude) o «manual» (tarjetas).
    finishMode: 'auto',
    finishWish: '',
    decor: 'none',
    decorColor: null,
    gloss: 'Matt',
    facadeProtection: 'repel',
    poolSystem: 'h1',
    h2Mm: rules.pool.h2.thickness[0],
    h2Mesh: 'none',
    poolVarnish: true,
    waterLayer: false,
    // Paso del formulario en que está la zona (0: dónde; el último: medidas).
    step: 0,
    seqOpen: false,
    whyOpen: false,
    notes: '',
    folded: false,
  });

  /** Proyecto guardado o compartido → estado (o null si no sirve). */
  const project = (saved) => {
    if (saved && Array.isArray(saved.zones) && saved.zones.length > 0) {
      // Proyectos guardados antes de fijar las manos: se descartan las que eligió el cliente.
      // Un enlace compartido puede traer cualquier cosa: se acotan zonas, m², margen y textos.
      const zones = saved.zones.slice(0, 20).map((zone) => {
        const fresh = {
          ...newZone(),
          ...(zone && typeof zone === 'object' ? zone : {}),
          id: nextId++,
        };
        // Ajustes que ya no elige el cliente (los fija la zona o el soporte).
        delete fresh.coats;
        delete fresh.repelCoats;
        delete fresh.h2Layers;
        delete fresh.reinforce;
        delete fresh.extraLayer;
        delete fresh.method;
        delete fresh.finishCoats;
        const area = Number(fresh.area);
        fresh.area = area > 0 ? Math.min(area, 100000) : '';
        // Zonas guardadas antes de los pasos: con m², en el último; si no, en el primero.
        fresh.step = Number.isInteger(zone?.step) && zone.step >= 0 ? zone.step : area > 0 ? 99 : 0;
        fresh.notes = typeof fresh.notes === 'string' ? fresh.notes.slice(0, 500) : '';
        fresh.finishWish =
          typeof fresh.finishWish === 'string' ? fresh.finishWish.slice(0, FINISH_WISH_MAX) : '';
        fresh.finishMode = fresh.finishMode === 'manual' ? 'manual' : 'auto';
        fresh.decorColor = variantKey(fresh.decor, fresh.decorColor);
        fresh.gloss = variantKey(rules.protection.aqua.product, fresh.gloss);
        return fresh;
      });
      const margin = Number(saved.margin);
      return {
        zones,
        margin: Number.isFinite(margin)
          ? Math.min(Math.max(margin, 0), rules.margin.max)
          : rules.margin.default,
        removed: Array.isArray(saved.removed)
          ? saved.removed.map((id) => {
              const [key, variant, ...rest] = String(id).split('|');
              return [key, variant === undefined ? undefined : variantKey(key, variant), ...rest]
                .filter((part) => part !== undefined)
                .join('|');
            })
          : [],
        adjust: saved.adjust && typeof saved.adjust === 'object' ? saved.adjust : {},
      };
    }

    return null;
  };

  const emptyProject = () => ({
    zones: [newZone()],
    margin: rules.margin.default,
    adjust: {},
    removed: [],
  });

  const load = () => {
    try {
      return project(JSON.parse(localStorage.getItem(STORAGE) ?? 'null')) ?? emptyProject();
    } catch {
      // Proyecto guardado ilegible: se empieza de cero.
      return emptyProject();
    }
  };

  // Proyecto compartido: va en el fragmento del enlace (#proyecto=…), que no llega al servidor.
  // Lleva zonas, margen, cantidades a mano y productos quitados; nada del cliente ni del
  // presupuesto. Se quitan los valores por defecto de cada zona para acortar el enlace.
  const SHARE_PREFIX = '#proyecto=';
  const toBase64 = (text) =>
    btoa(String.fromCharCode(...new TextEncoder().encode(text)))
      .replace(/\+/gu, '-')
      .replace(/\//gu, '_')
      .replace(/=+$/u, '');
  const fromBase64 = (code) =>
    new TextDecoder().decode(
      Uint8Array.from(atob(code.replace(/-/gu, '+').replace(/_/gu, '/')), (c) => c.charCodeAt(0)),
    );
  const VIEW_ONLY = new Set(['id', 'seqOpen', 'whyOpen', 'folded']);

  const shareData = () => {
    const defaults = newZone();
    const zones = state.zones.map((zone) =>
      Object.fromEntries(
        Object.entries(zone).filter(
          ([key, value]) =>
            !VIEW_ONLY.has(key) && JSON.stringify(value) !== JSON.stringify(defaults[key]),
        ),
      ),
    );
    return { zones, margin: state.margin, adjust: state.adjust, removed: state.removed };
  };

  const shareLink = () =>
    `${location.origin}${location.pathname}${SHARE_PREFIX}${toBase64(JSON.stringify(shareData()))}`;

  const sharedFromUrl = () => {
    if (!location.hash.startsWith(SHARE_PREFIX)) {
      return null;
    }
    try {
      return project(JSON.parse(fromBase64(location.hash.slice(SHARE_PREFIX.length))));
    } catch {
      return null;
    }
  };

  const hasWork = (candidate) => candidate.zones.some((zone) => Number(zone.area) > 0);
  let shared = sharedFromUrl();
  const own = load();
  // Sin proyecto propio, el compartido se abre directamente; si no, se pregunta.
  const state = shared && !hasWork(own) ? shared : own;
  if (state === shared) {
    shared = null;
  }
  if (location.hash.startsWith(SHARE_PREFIX)) {
    history.replaceState(null, '', location.pathname + location.search);
  }

  const save = () => {
    try {
      localStorage.setItem(
        STORAGE,
        JSON.stringify({
          zones: state.zones,
          margin: state.margin,
          adjust: state.adjust,
          removed: state.removed,
        }),
      );
    } catch {
      // Sin almacenamiento (modo privado): el cálculo funciona igual.
    }
  };

  // Creador de presupuestos: tipo, datos del cliente o del profesional y mano de obra por zona
  // (por posición). Se guarda aparte para reutilizar los datos del profesional en otro proyecto.
  const QUOTE_STORAGE = 'zm-planner-quote-v1';
  const quoteDefaults = () => {
    const customer = config.quote?.customer;
    return {
      open: false,
      mode: 'shop',
      name: customer?.name ?? '',
      email: customer?.email ?? '',
      company: customer?.company ?? '',
      taxId: customer?.taxId ?? '',
      contact: customer?.email ?? '',
      client: '',
      site: '',
      markup: 0,
      vat: 21,
      labour: [],
    };
  };
  const quote = (() => {
    try {
      return { ...quoteDefaults(), ...JSON.parse(localStorage.getItem(QUOTE_STORAGE) ?? '{}') };
    } catch {
      return quoteDefaults();
    }
  })();
  const saveQuote = () => {
    try {
      localStorage.setItem(QUOTE_STORAGE, JSON.stringify(quote));
    } catch {
      // Sin almacenamiento: el formulario funciona igual.
    }
  };

  /** Zona con los valores de su tipo (acabado por defecto y forma de aplicar el barniz). */
  const resolved = (zone) => {
    const type = rules.zones[zone.type] ?? rules.zones.floor;
    if (type.pool) {
      return { ...zone, area: Number(zone.area) || 0 };
    }
    const available = type.finishes.filter((key) => products[key]);
    const finish = available.includes(zone.finish)
      ? zone.finish
      : available.includes(type.finish)
        ? type.finish
        : (available[0] ?? type.finish);
    // El barniz se aplica como dice la zona (suelo, quitaguas; pared, pistola…): no se pregunta.
    const method = rules.protection.aqua.methods[type.method] ? type.method : 'squeegee';

    return {
      ...zone,
      area: Number(zone.area) || 0,
      finish,
      method,
      h2Mm: h2FirstMm(zone.h2Mm),
    };
  };

  /** Primera capa del mortero de piscina: dentro del margen del manual; si no, la de referencia. */
  const h2FirstMm = (value) => {
    const h2 = rules.pool.h2;
    const [min, max] = h2.firstMm ?? [h2.thickness[0], h2.thickness[0]];
    const mm = Number(value);

    return mm >= min && mm <= max ? mm : h2.thickness[0];
  };

  const variantsOf = (key) => [
    ...new Set((products[key]?.packs ?? []).map((pack) => pack.variant).filter(Boolean)),
  ];

  const WIDE = new Set(['support', 'poolSystem']);

  const select = (name, label, options, value, hint = '') => `
    <label class="zm-pz__field${WIDE.has(name) ? ' zm-pz__field--wide' : ''}">
      <span class="zm-pz__label">${esc(label)}</span>
      <select class="form-select" name="${name}">
        ${options.map(([v, text]) => `<option value="${esc(v)}"${String(v) === String(value) ? ' selected' : ''}>${esc(text)}</option>`).join('')}
      </select>
      ${hint ? `<span class="zm-pz__hint">${esc(hint)}</span>` : ''}
    </label>`;

  const numberField = (name, label, value, attrs) => `
    <label class="zm-pz__field zm-pz__field--${name}">
      <span class="zm-pz__label">${esc(label)}</span>
      <input class="form-control" type="number" inputmode="decimal" name="${name}" value="${esc(value)}" ${attrs}>
    </label>`;

  const checkbox = (name, label, checked) => `
    <label class="zm-pz__check">
      <input class="form-check-input" type="checkbox" name="${name}"${checked ? ' checked' : ''}>
      <span>${esc(label)}</span>
    </label>`;

  const finishLabel = (key) => {
    const basis = rules.layers[key]?.basis;
    return words(nameOf(key), '·', S[`basis_${basis}`] ?? '');
  };

  /** Aspecto de un acabado por su clave: Fino, Medio o Rústico (la base gruesa vista). */
  const textureOf = (key) =>
    key?.startsWith('fein-')
      ? 'fein'
      : key?.startsWith('mittel-')
        ? 'mittel'
        : key?.startsWith('basis-grob-')
          ? 'grob'
          : null;

  /**
   * Cómo se explica un acabado al cliente: su textura (lo que se ve: Fino o Medio) y su familia
   * (cómo se mezcla y para qué sirve), sacadas de la clave del producto. Sin textos para alguna
   * de las dos, null: se enseña solo el nombre del producto.
   */
  const finishParts = (key) => {
    const texture = textureOf(key);
    const family = key.includes('-pro-2k')
      ? 'pro'
      : key.includes('-direkt-2k')
        ? '2k'
        : key.includes('-direkt-1k')
          ? '1k'
          : key.includes('-aqua-mix')
            ? 'aqua'
            : null;
    return texture && family && S[`finishTexture_${texture}`] && S[`finishFamily_${family}`]
      ? { texture, family }
      : null;
  };

  /** Productos de un aspecto en tarjetas: familia en palabras y el que se recomienda para la zona. */
  const finishPicker = (zone, type, options) => `<fieldset class="zm-pz__finishes">
      <legend class="zm-pz__label">${esc(S.finishProduct)}</legend>
      <div class="zm-pz__finish-list">
        ${options
          .map((key) => {
            const parts = finishParts(key);
            const title = parts
              ? words(S[`finishTexture_${parts.texture}`], '·', S[`finishFamily_${parts.family}`])
              : nameOf(key);
            return `<label class="zm-pz__finish-option">
            <input type="radio" class="visually-hidden" name="zone-finish-${zone.id}" value="${esc(key)}" data-field="finish"${key === zone.finish ? ' checked' : ''}>
            ${key === type.finish ? `<span class="zm-pz__finish-badge">${esc(S.finishRecommended)}</span>` : ''}
            <span class="zm-pz__finish-title">${esc(title)}</span>
            ${
              parts
                ? `<span class="zm-pz__finish-text">${esc(S[`finishTextureHint_${parts.texture}`])}</span>
            <span class="zm-pz__finish-text">${esc(S[`finishFamilyHint_${parts.family}`])}</span>
            <span class="zm-pz__finish-name">${esc(nameOf(key))}</span>`
                : ''
            }
          </label>`;
          })
          .join('')}
      </div>
    </fieldset>`;

  /**
   * Producto que pone la calculadora para un aspecto (Fino o Medio) en la zona: el recomendado si
   * es de ese aspecto; si no, el de su misma familia; si no, el primero que ofrece la zona.
   */
  const lookFinish = (type, options, texture) => {
    const same = options.filter((key) => textureOf(key) === texture);
    const family = finishParts(type.finish)?.family;

    return (
      same.find((key) => key === type.finish) ??
      same.find((key) => family && finishParts(key)?.family === family) ??
      same[0] ??
      null
    );
  };

  /**
   * El acabado: el cliente elige el aspecto (Fino o Medio) y la zona pone el producto. Cambiar de
   * producto dentro del mismo aspecto queda en «Otras opciones» (abierto si ya se cambió).
   */
  const lookPicker = (zone, type, options) => {
    const looks = ['fein', 'mittel', 'grob'].filter((texture) =>
      options.some((key) => textureOf(key) === texture),
    );
    const current = textureOf(zone.finish) ?? looks[0];
    const others = options.filter((key) => textureOf(key) === current);
    const isDefault = zone.finish === lookFinish(type, options, current);
    return `<fieldset class="zm-pz__finishes">
      <legend class="zm-pz__label">${esc(S.finish)}</legend>
      <div class="zm-pz__finish-list">
        ${looks
          .map((texture) => {
            const key = texture === current ? zone.finish : lookFinish(type, options, texture);
            return `<label class="zm-pz__finish-option">
            <input type="radio" class="visually-hidden" name="zone-look-${zone.id}" value="${texture}" data-field="look"${texture === current ? ' checked' : ''}>
            ${textureOf(type.finish) === texture ? `<span class="zm-pz__finish-badge">${esc(S.finishRecommended)}</span>` : ''}
            <span class="zm-pz__finish-title">${esc(S[`finishTexture_${texture}`])}</span>
            <span class="zm-pz__finish-text">${esc(S[`finishTextureHint_${texture}`])}</span>
            <span class="zm-pz__finish-name">${esc(nameOf(key))}</span>
          </label>`;
          })
          .join('')}
      </div>
    </fieldset>
    ${
      others.length > 1
        ? `<details class="zm-pz__finish-more" data-zm-finish-more${zone.finishMore || !isDefault ? ' open' : ''}>
      <summary class="zm-pz__finish-more-toggle">${esc(S.finishMore)}</summary>
      ${finishPicker(zone, type, others)}
    </details>`
        : ''
    }`;
  };

  // Iconos de cada tipo de zona (24 px, trazo de 1,5 como el resto de iconos de la calculadora).
  const ZONE_ICONS = {
    floor: '<path d="M5 9h14l3 10H2z"/><path d="M9.7 9 8.5 19M14.3 9l1.2 10M3.2 14h17.6"/>',
    wall: '<path d="M3 3h18v18H3zM3 9h18M3 15h18M9 3v6M15 9v6M9 15v6"/>',
    'bath-wall':
      '<path d="M2 21h20M4 21V4h9v3"/><path d="M10 7h6l-1 2h-4zM11 12v1.5M13 12v1.5M15 12v1.5M12 16v1.5M14 16v1.5"/>',
    'bath-floor':
      '<path d="M3 15h18v3.5H3z"/><circle cx="12" cy="16.75" r=".75"/><path d="M8 5v2M12 3v2M16 5v2M10 9v2M14 9v2"/>',
    'floor-out':
      '<circle cx="17" cy="5.5" r="2.25"/><path d="M17 1.5v.75M21 5.5h-.75M13.75 5.5H13M5 13h14l3 8H2zM2.8 17h18.4"/>',
    facade:
      '<path d="M3 21V9l9-5.5L21 9v12zM7 11h3v2.5H7zM14 11h3v2.5h-3zM14 16h3v2.5h-3zM7 21v-4.5h3V21"/>',
    stairs: '<path d="M3 21h18M3 21v-4.5h4.5V12H12V7.5h4.5V3H21v18"/>',
    worktop:
      '<path d="M2 9.5h20v3H2zM4 12.5V21M20 12.5V21M4 16.5h16M13.5 9.5V6a2 2 0 0 1 4 0v.5"/>',
    garage:
      '<path d="M3 21V9.5L12 4l9 5.5V21"/><path d="M6.5 21v-8.5h11V21M6.5 15.5h11M6.5 18.5h11"/>',
    pool: '<path d="M9 14V4M15 14V4M9 7h6M9 10.5h6M2 17c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M2 21c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5"/>',
  };
  const zoneIcon = (type) =>
    `<svg class="zm-pz__type-icon" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round">${ZONE_ICONS[type] ?? ''}</svg>`;

  /** «¿Dónde?» con un botón con dibujo por tipo de zona (radios: teclado con flechas). */
  const typePicker = (zone) => `<fieldset class="zm-pz__types">
      <legend class="zm-pz__label">${esc(S.zoneType)}</legend>
      <div class="zm-pz__type-list">
        ${ZONE_TYPES.map(
          (type) => `<label class="zm-pz__type">
            <input type="radio" class="visually-hidden" name="zone-type-${zone.id}" value="${type}" data-field="type"${type === zone.type ? ' checked' : ''}>
            ${zoneIcon(type)}<span class="zm-pz__type-name">${esc(S[`zone_${type}`])}</span>
          </label>`,
        ).join('')}
      </div>
    </fieldset>`;

  const sectionHtml = (title) => `<h3 class="zm-pz__section">${esc(title)}</h3>`;

  // Foto del soporte: estado por zona solo en esta visita (no va al proyecto guardado).
  const photos = new Map();
  // Revisión de las observaciones: igual, solo en esta visita.
  const reviews = new Map();
  // Acabado descrito por el cliente: lo que eligió Claude, igual, solo en esta visita.
  const picks = new Map();
  /** Lo que puede cambiar «Elegir por mí», para deshacerlo. */
  const PICKED = ['finish', 'finishMore', 'gloss', 'decor', 'decorColor'];

  /** Los ajustes que puede cambiar Claude, para deshacerlos (el resto no se toca). */
  const PROPOSED = [
    'type',
    'support',
    'finish',
    'gloss',
    'decor',
    'decorColor',
    'facadeProtection',
    'poolSystem',
  ];
  const snapshot = (zone) => Object.fromEntries(PROPOSED.map((key) => [key, zone[key]]));
  const undo = (zone, previous) => {
    if (previous) {
      Object.assign(zone, previous);
    }
  };
  /** Otro tipo de zona: el acabado y el decorativo vuelven a los de ese tipo. */
  const setType = (zone, type) => {
    Object.assign(zone, { type, finish: null, finishMore: false, decor: 'none' });
  };

  /** Mientras Claude trabaja: barra que avanza sin fin (quieta si se reduce el movimiento). */
  const workingHtml = (text, image = '') => `<div class="zm-pz__working">
      ${image ? `<span class="zm-pz__scan" aria-hidden="true"><img src="${esc(image)}" alt=""></span>` : ''}
      <span class="zm-pz__working-text">${esc(text)}<span class="zm-pz__progress" aria-hidden="true"></span></span>
    </div>`;
  const TRASH =
    '<svg class="zm-trash" width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false"><path d="M3 4.75h12M7.25 4.75V3h3.5v1.75M4.5 4.75l.75 10.25h7.5l.75-10.25M7.5 7.75v4.5M10.5 7.75v4.5" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" stroke-linecap="round"/></svg>';

  const CAMERA =
    '<svg class="zm-pz__photo-icon" width="20" height="18" viewBox="0 0 20 18" aria-hidden="true" focusable="false"><path d="M2 5.25h3.5L7 2.75h6l1.5 2.5H18v10.5H2z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="10" cy="10.25" r="3.25" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';

  /** Lo que devuelve la foto (analizando, propuesta o error), debajo del soporte. */
  const photoStatusHtml = (zone) => {
    const photo = photos.get(zone.id);
    const working = photo?.status === 'working';
    const note = photo?.note ? `<p class="zm-pz__photo-note">${esc(photo.note)}</p>` : '';
    let status = '';
    if (working) {
      status = workingHtml(S.photoWorking, photo.preview);
    } else if (photo?.status === 'proposed') {
      const flags = [photo.damp ? S.photoDamp : '', photo.cracks ? S.photoCracks : ''].filter(
        Boolean,
      );
      status = `<div class="zm-pz__photo-result">
          ${photo.suggestion ? `<p class="zm-pz__photo-message">${esc(t('photoProposed', S[`support_${photo.suggestion}`]))}</p>` : ''}
          ${photo.zone ? `<p class="zm-pz__photo-message">${esc(t('photoZone', S[`zone_${photo.zone}`]))}</p>` : ''}
          ${note}
          ${flags.map((flag) => `<p class="zm-pz__photo-flag">${esc(flag)}</p>`).join('')}
          <div class="zm-pz__photo-actions">
            <button type="button" class="btn btn-primary btn-sm" data-zm-photo-ok>${esc(S.photoConfirm)}</button>
            <button type="button" class="btn btn-link btn-sm" data-zm-photo-undo>${esc(S.photoUndo)}</button>
          </div>
        </div>`;
    } else if (photo) {
      status = `<p class="zm-pz__photo-message">${esc(photo.message)}</p>${note}`;
    }

    return `<div class="zm-pz__photo-status" role="status">${status}</div>`;
  };

  /** Tarjeta «Haz o sube una foto»: lo primero del soporte, para quien no sabe qué tiene. */
  const photoHtml = (zone) => {
    if (!config.photo) {
      return '';
    }
    const working = photos.get(zone.id)?.status === 'working';

    return `<label class="zm-pz__photo-cta${working ? ' is-busy' : ''}">
        <span class="zm-pz__photo-cta-icon">${CAMERA}</span>
        <span class="zm-pz__photo-cta-text">
          <span class="zm-pz__photo-cta-title">${esc(S.photoButton)}</span>
          <span class="zm-pz__photo-cta-hint">${esc(S.photoHint)}</span>
        </span>
        <input type="file" accept="image/*" class="visually-hidden" data-zm-photo${working ? ' disabled' : ''}>
      </label>`;
  };

  /** Soporte con nombres cortos (el nombre completo, en el título); el consejo va debajo. */
  const supportPicker = (zone) => `<fieldset class="zm-pz__supports">
      <legend class="zm-pz__label">${esc(config.photo ? S.supportOr : S.support)}</legend>
      <div class="zm-pz__support-list">
        ${SUPPORTS.map(
          (
            support,
          ) => `<label class="zm-pz__support-option" title="${esc(S[`support_${support}`])}">
            <input type="radio" class="visually-hidden" name="zone-support-${zone.id}" value="${support}" data-field="support"${support === zone.support ? ' checked' : ''}>
            <span>${esc(S[`supportShort_${support}`])}</span>
          </label>`,
        ).join('')}
      </div>
    </fieldset>`;

  /** La foto, reducida a config.photo.maxSide px en JPEG (sin metadatos), en base64. */
  const photoData = async (file) => {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, config.photo.maxSide / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();
    const url = canvas.toDataURL('image/jpeg', 0.85);

    return url.slice(url.indexOf(',') + 1);
  };

  const sendPhoto = async (zone, file) => {
    const preview = URL.createObjectURL(file);
    photos.set(zone.id, { status: 'working', preview });
    render();
    let photo;
    try {
      const image = await photoData(file);
      try {
        const response = await fetch(config.photo.url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            token: window.prestashop?.static_token ?? '',
            zone: zone.type,
            image,
          }),
        });
        const data = await response.json();
        if (!response.ok) {
          photo = { status: 'message', message: data.error ?? S.photoError };
        } else if (SUPPORTS.includes(data.suggestion) || PHOTO_ZONES.includes(data.zone)) {
          const zoneType = PHOTO_ZONES.includes(data.zone) ? data.zone : null;
          const suggestion = SUPPORTS.includes(data.suggestion) ? data.suggestion : null;
          photo = {
            ...data,
            zone: zoneType,
            suggestion,
            status: 'proposed',
            previous: snapshot(zone),
          };
          if (zoneType) {
            setType(zone, zoneType);
          }
          if (suggestion) {
            zone.support = suggestion;
          }
        } else {
          photo = { status: 'message', message: S.photoUnclear, note: data.note };
        }
      } catch {
        photo = { status: 'message', message: S.photoError };
      }
    } catch {
      photo = { status: 'message', message: S.photoInvalid };
    }
    URL.revokeObjectURL(preview);
    if (!state.zones.includes(zone)) {
      return;
    }
    photos.set(zone.id, photo);
    render();
    const item = list.querySelector(`[data-zone="${zone.id}"]`);
    (item?.querySelector('[data-zm-photo-ok]') ?? item?.querySelector('[data-zm-photo]'))?.focus();
  };

  const changeText = (change) => {
    const labels = {
      type: () => S[`zone_${change.value}`],
      support: () => S[`support_${change.value}`],
      finish: () => finishLabel(change.value),
      gloss: () => variantName(rules.protection.aqua.product, change.value),
      decor: () => (change.value === 'none' ? S.decorNone : nameOf(change.value)),
      facadeProtection: () =>
        nameOf(
          change.value === 'seal'
            ? rules.protection.sealPore.product
            : rules.protection.repel.product,
        ),
      poolSystem: () =>
        change.value === 'h2' ? t('pool_h2', nameOf(rules.pool.h2.product)) : S.pool_h1,
    };
    return t(`reviewChange_${change.field}`, labels[change.field]?.() ?? change.value);
  };

  const reviewHtml = (zone) => {
    const review = reviews.get(zone.id);
    if (!review) {
      return '';
    }
    if (review.status === 'working') {
      return workingHtml(S.reviewWorking);
    }
    if (review.status === 'message') {
      return `<p class="zm-pz__photo-message">${esc(review.message)}</p>`;
    }
    const pending = review.previous && review.changes.length > 0;
    const quiet = review.changes.length === 0 && review.warnings.length === 0;
    return `<div class="zm-pz__photo-result">
        ${
          pending
            ? `<p class="zm-pz__photo-message">${esc(S.reviewChanged)}</p>
          <ul class="zm-pz__review-list">${review.changes
            .map(
              (change) =>
                `<li><span class="zm-pz__review-change">${esc(changeText(change))}</span>${change.reason ? `<span class="zm-pz__photo-note">${esc(change.reason)}</span>` : ''}</li>`,
            )
            .join('')}</ul>`
            : ''
        }
        ${quiet ? `<p class="zm-pz__photo-message">${esc(S.reviewNothing)}</p>` : ''}
        ${
          review.warnings.length > 0
            ? `<p class="zm-pz__photo-message">${esc(S.reviewWarnings)}</p>
          <ul class="zm-pz__review-list">${review.warnings.map((warning) => `<li class="zm-pz__photo-flag">${esc(warning)}</li>`).join('')}</ul>`
            : ''
        }
        ${review.note ? `<p class="zm-pz__photo-note">${esc(review.note)}</p>` : ''}
        ${
          pending
            ? `<div class="zm-pz__photo-actions">
            <button type="button" class="btn btn-primary btn-sm" data-zm-review-ok>${esc(S.photoConfirm)}</button>
            <button type="button" class="btn btn-link btn-sm" data-zm-review-undo>${esc(S.photoUndo)}</button>
          </div>`
            : ''
        }
      </div>`;
  };

  /** Observaciones de la zona: van al presupuesto y, con clave, Claude las revisa. */
  const remarksHtml = (zone) => {
    const working = reviews.get(zone.id)?.status === 'working';
    const id = `zm-notes-${zone.id}`;
    return `<div class="zm-pz__remarks">
        <label class="zm-pz__section" for="${id}">${esc(S.notesLabel)}</label>
        <textarea class="form-control zm-pz__textarea" id="${id}" name="notes" rows="3" maxlength="${config.notesMax ?? 500}" aria-describedby="${id}-hint">${esc(zone.notes)}</textarea>
        <span class="zm-pz__hint" id="${id}-hint">${esc(S.notesHint)}${config.review ? ` ${esc(S.reviewHint)}` : ''}</span>
        ${
          config.review
            ? `<button type="button" class="btn btn-outline-primary btn-sm zm-pz__review-button" data-zm-review${working ? ' disabled' : ''}>${esc(S.reviewButton)}</button>
        <div class="zm-pz__photo-status" role="status" data-zm-review-status>${reviewHtml(zone)}</div>`
            : ''
        }
      </div>`;
  };

  const sendReview = async (zone) => {
    if (zone.notes.trim().length < 3) {
      reviews.set(zone.id, { status: 'message', message: S.reviewEmpty });
      render();
      list.querySelector(`[data-zone="${zone.id}"] [name="notes"]`)?.focus();
      return;
    }
    reviews.set(zone.id, { status: 'working' });
    render();
    let review;
    try {
      const response = await fetch(config.review.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          token: window.prestashop?.static_token ?? '',
          notes: zone.notes,
          zone: {
            type: zone.type,
            area: Number(zone.area) || 0,
            support: zone.support,
            finish: resolved(zone).finish ?? '',
            decor: zone.decor,
            method: resolved(zone).method ?? '',
            gloss: zone.gloss,
            facadeProtection: zone.facadeProtection,
            poolSystem: zone.poolSystem,
          },
        }),
      });
      const data = await response.json();
      if (!response.ok) {
        review = { status: 'message', message: data.error ?? S.reviewError };
      } else {
        const changes = (data.changes ?? []).filter(
          (change) => change.field !== 'type' || ZONE_TYPES.includes(change.value),
        );
        review = {
          status: 'done',
          warnings: data.warnings ?? [],
          note: data.note ?? '',
          changes,
          previous: changes.length > 0 ? snapshot(zone) : null,
        };
        const type = changes.find((change) => change.field === 'type');
        if (type) {
          setType(zone, type.value);
        }
        changes.forEach((change) => {
          if (change.field !== 'type') {
            zone[change.field] = change.value;
          }
          if (change.field === 'decor') {
            zone.decorColor = null;
          }
        });
      }
    } catch {
      review = { status: 'message', message: S.reviewError };
    }
    if (!state.zones.includes(zone)) {
      return;
    }
    reviews.set(zone.id, review);
    render();
    const item = list.querySelector(`[data-zone="${zone.id}"]`);
    (
      item?.querySelector('[data-zm-review-ok]') ?? item?.querySelector('[data-zm-review]')
    )?.focus();
  };

  const pickHtml = (zone) => {
    const pick = picks.get(zone.id);
    if (!pick) {
      return '';
    }
    if (pick.status === 'working') {
      return workingHtml(S.finishPickWorking);
    }
    if (pick.status === 'message') {
      return `<p class="zm-pz__photo-message">${esc(pick.message)}</p>`;
    }
    return `<div class="zm-pz__photo-result">
        ${
          pick.changes.length > 0
            ? `<ul class="zm-pz__review-list">${pick.changes
                .map(
                  (change) =>
                    `<li><span class="zm-pz__review-change">${esc(changeText(change))}</span>${change.reason ? `<span class="zm-pz__photo-note">${esc(change.reason)}</span>` : ''}</li>`,
                )
                .join('')}</ul>`
            : `<p class="zm-pz__photo-message">${esc(S.finishPickSame)}</p>`
        }
        ${pick.warnings.map((warning) => `<p class="zm-pz__photo-flag">${esc(warning)}</p>`).join('')}
        ${pick.note ? `<p class="zm-pz__photo-note">${esc(pick.note)}</p>` : ''}
        ${
          pick.previous
            ? `<div class="zm-pz__photo-actions">
            <button type="button" class="btn btn-link btn-sm" data-zm-pick-undo>${esc(S.photoUndo)}</button>
          </div>`
            : ''
        }
      </div>`;
  };

  /**
   * «Describe tu acabado»: el cliente lo cuenta con sus palabras y, con «Elegir por mí», Claude
   * elige el aspecto y el producto de la zona (y el brillo o el decorativo si los pide). Se ve en
   * el modo «Automático» (que también decide el decorativo y el brillo); en «Manual», las tarjetas. Sin clave de API no se ofrece.
   */
  const finishWishHtml = (zone) => {
    if (!config.review) {
      return '';
    }
    const working = picks.get(zone.id)?.status === 'working';
    const id = `zm-finish-wish-${zone.id}`;
    return `<div class="zm-pz__wish">
        <label class="zm-pz__label" for="${id}">${esc(S.finishWish)}</label>
        <textarea class="form-control zm-pz__textarea" id="${id}" name="finishWish" rows="5" maxlength="${FINISH_WISH_MAX}" placeholder="${esc(S.finishWishExample)}" aria-describedby="${id}-hint">${esc(zone.finishWish)}</textarea>
        <span class="zm-pz__hint" id="${id}-hint">${esc(S.finishWishHint)}</span>
        <button type="button" class="btn btn-primary btn-sm zm-pz__review-button" data-zm-finish-pick${working ? ' disabled' : ''}>${esc(S.finishPick)}</button>
        <div class="zm-pz__photo-status" role="status" data-zm-pick-status>${pickHtml(zone)}</div>
      </div>`;
  };

  /** Modo automático: acabado, decorativo y brillo los elige Claude a partir de la descripción. */
  const isAutoFinish = (zone) => Boolean(config.review) && zone.finishMode === 'auto';

  /** Automático o manual: solo se ve una de las dos formas de elegir el acabado. */
  const finishModeHtml = (zone) => {
    if (!config.review) {
      return '';
    }
    return `<fieldset class="zm-pz__finishes">
      <legend class="zm-pz__label">${esc(S.finishMode)}</legend>
      <div class="zm-pz__finish-list zm-pz__mode-list">
        ${['auto', 'manual']
          .map(
            (mode) => `<label class="zm-pz__finish-option">
            <input type="radio" class="visually-hidden" name="zone-finish-mode-${zone.id}" value="${mode}" data-field="finishMode"${mode === zone.finishMode ? ' checked' : ''}>
            <span class="zm-pz__finish-title">${esc(S[`finishMode_${mode}`])}</span>
            <span class="zm-pz__finish-text">${esc(S[`finishModeHint_${mode}`])}</span>
          </label>`,
          )
          .join('')}
      </div>
    </fieldset>`;
  };

  const sendPick = async (zone) => {
    if (zone.finishWish.trim().length < 3) {
      picks.set(zone.id, { status: 'message', message: S.finishPickEmpty });
      render();
      list.querySelector(`[data-zone="${zone.id}"] [name="finishWish"]`)?.focus();
      return;
    }
    picks.set(zone.id, { status: 'working' });
    render();
    let pick;
    try {
      const current = resolved(zone);
      const response = await fetch(config.review.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          token: window.prestashop?.static_token ?? '',
          mode: 'finish',
          notes: zone.finishWish,
          zone: {
            type: zone.type,
            area: current.area,
            support: zone.support,
            finish: current.finish ?? '',
            decor: zone.decor,
            method: current.method ?? '',
            gloss: zone.gloss,
            facadeProtection: zone.facadeProtection,
            poolSystem: zone.poolSystem,
          },
        }),
      });
      const data = await response.json();
      if (!response.ok) {
        pick = { status: 'message', message: data.error ?? S.reviewError };
      } else {
        const changes = (data.changes ?? []).filter((change) => PICKED.includes(change.field));
        pick = {
          status: 'done',
          warnings: data.warnings ?? [],
          note: data.note ?? '',
          changes,
          previous:
            changes.length > 0 ? Object.fromEntries(PICKED.map((key) => [key, zone[key]])) : null,
        };
        changes.forEach((change) => {
          zone[change.field] = change.value;
          if (change.field === 'decor') {
            zone.decorColor = null;
          }
          if (change.field === 'finish') {
            zone.finishMore = false;
          }
        });
      }
    } catch {
      pick = { status: 'message', message: S.reviewError };
    }
    if (!state.zones.includes(zone)) {
      return;
    }
    picks.set(zone.id, pick);
    render();
    list.querySelector(`[data-zone="${zone.id}"] [data-zm-finish-pick]`)?.focus();
  };

  /** Metallic Direkt sobre un acabado admitido: lleva su propia protección (pendiente). */
  const isMetallicDirekt = (zone) =>
    zone.decor === 'metallic-direkt' && rules.decor['metallic-direkt'].over.includes(zone.finish);

  const surfaceFields = (zone, type) => {
    const fields = [
      sectionHtml(S.sectionSupport),
      `<div class="zm-pz__support">
        ${photoHtml(zone)}
        ${config.photo ? photoStatusHtml(zone) : ''}
        ${supportPicker(zone)}
        <span class="zm-pz__hint">${esc(S[`supportHint_${zone.support}`])}</span>
      </div>`,
    ];

    const support = fields.join('');
    fields.length = 0;
    fields.push(
      sectionHtml(S.sectionFinish),
      finishModeHtml(zone),
      isAutoFinish(zone)
        ? finishWishHtml(zone)
        : lookPicker(
            zone,
            type,
            type.finishes.filter((key) => products[key]),
          ),
    );
    const water = rules.prep.waterLayer;
    if (
      water?.over.includes(zone.finish) &&
      type.finishes.includes(water.product) &&
      products[water.product]
    ) {
      fields.push(checkbox('waterLayer', t('waterLayer', nameOf(water.product)), zone.waterLayer));
    }

    if (type.decor) {
      const allowed = DECORS.filter(
        (key) =>
          key === 'none' ||
          (products[key] &&
            (key !== 'metallic-direkt' || rules.decor[key].over.includes(zone.finish))),
      );
      const decor = allowed.includes(zone.decor) ? zone.decor : 'none';
      // En automático, el decorativo también sale de la descripción; solo queda elegir el color.
      if (!isAutoFinish(zone)) {
        fields.push(
          select(
            'decor',
            S.decor,
            allowed.map((key) => [key, key === 'none' ? S.decorNone : nameOf(key)]),
            decor,
            decor === 'none' ? '' : S[`decorHint_${decor}`],
          ),
        );
      }
      if (decor !== 'none') {
        const colors = variantsOf(decor);
        if (colors.length > 0) {
          fields.push(
            select(
              'decorColor',
              S.color,
              colors.map((c) => [c, variantName(decor, c)]),
              zone.decorColor ?? colors[0],
            ),
          );
        }
      }
    }

    if (type.facade) {
      fields.push(
        select(
          'facadeProtection',
          S.protection,
          [
            ['repel', nameOf(rules.protection.repel.product)],
            ['seal', nameOf(rules.protection.sealPore.product)],
          ],
          zone.facadeProtection,
        ),
      );
    } else if (!isMetallicDirekt(zone) && !isAutoFinish(zone)) {
      // En automático, el brillo también sale de la descripción.
      const aquaVariants = variantsOf(rules.protection.aqua.product);
      if (aquaVariants.length > 0) {
        fields.push(
          select(
            'gloss',
            S.gloss,
            aquaVariants.map((g) => [g, variantName(rules.protection.aqua.product, g)]),
            zone.gloss,
          ),
        );
      }
    }

    return { support, finish: fields.join('') };
  };

  const poolFields = (zone) => {
    const fields = [
      sectionHtml(S.sectionPool),
      select(
        'poolSystem',
        S.poolSystem,
        [
          ['h1', S.pool_h1],
          ['h2', t('pool_h2', nameOf(rules.pool.h2.product))],
        ],
        zone.poolSystem,
      ),
    ];

    if (zone.poolSystem === 'h2') {
      fields.push(
        numberField(
          'h2Mm',
          S.h2Mm,
          zone.h2Mm,
          `min="${rules.pool.h2.firstMm[0]}" max="${rules.pool.h2.firstMm[1]}" step="0.5"`,
        ),
        select(
          'h2Mesh',
          S.h2Mesh,
          ['none', 'first', 'second', 'both'].map((m) => [m, S[`h2Mesh_${m}`]]),
          zone.h2Mesh,
        ),
      );
      if (zone.h2Mesh !== 'none') {
        fields.push(
          select(
            'mesh',
            S.mesh,
            [
              ['160', t('mesh160', nameOf(rules.prep.mesh.products['160']))],
              ['80', t('mesh80', nameOf(rules.prep.mesh.products['80']))],
            ],
            zone.mesh === '80' ? '80' : '160',
          ),
        );
      }
      fields.push(
        checkbox(
          'poolVarnish',
          t('poolVarnish', nameOf(rules.protection.pool.product)),
          zone.poolVarnish,
        ),
      );
    }
    const glosses = variantsOf(rules.protection.pool.product);
    if ((zone.poolSystem !== 'h2' || zone.poolVarnish) && glosses.length > 0) {
      fields.push(
        select(
          'gloss',
          S.gloss,
          glosses.map((g) => [g, variantName(rules.protection.pool.product, g)]),
          zone.gloss,
        ),
      );
    }

    return fields.join('');
  };

  const stepsHtml = (plan) => {
    const rows = plan.lines.map((item) => {
      const qty =
        item.qty[0] === item.qty[1] ? fmt(item.qty[1]) : `${fmt(item.qty[0])}–${fmt(item.qty[1])}`;
      const coats = item.unit === 'm2' ? '' : coatsText(item.coats);
      const variant = item.variant ? ' ' + variantName(item.key, item.variant) : '';

      return `<li class="zm-pz__step"><span class="zm-pz__step-text"><span class="zm-pz__step-code">${esc(S[`step_${item.step}`])}</span>
        <span class="zm-pz__step-name">${esc(nameOf(item.key) + variant)}</span>
        ${coats ? `<span class="zm-pz__step-coats">${esc(coats)}</span>` : ''}</span>
        <span class="zm-pz__step-qty">${esc(words(qty, unitLabel(item.unit)))}</span></li>`;
    });
    const pending = plan.pending.map(
      (
        item,
      ) => `<li class="zm-pz__step zm-pz__step--pending"><span class="zm-pz__step-text"><span class="zm-pz__step-code">${esc(S.step_protect)}</span>
      <span class="zm-pz__step-name">${esc(S[`pending_${item.id}`])}</span></span><span class="zm-pz__step-qty">${esc(S.pendingShort)}</span></li>`,
    );

    return `<ol class="zm-pz__steps">${rows.concat(pending).join('')}</ol>`;
  };

  const notesHtml = (plan) =>
    plan.notes.length === 0
      ? ''
      : `<ul class="zm-pz__notes">${plan.notes.map((note) => `<li class="zm-pz__note${note === 'noteReview' ? ' zm-pz__note--warn' : ''}">${esc(S[note])}</li>`).join('')}</ul>`;

  // «¿Por qué este sistema?»: una razón por decisión (zona, soporte, acabado y protección), al pie
  // del manual y con las manos que fija.
  /** Quita el «Suelo interior: » del principio: la elección ya va en la etiqueta. */
  const body = (text) => (text ?? '').replace(/^[^.:]{1,60}\s?:\s+/u, '');
  const capital = (text) => text.charAt(0).toLocaleUpperCase(config.locale) + text.slice(1);

  /**
   * Recomendaciones de la zona: una por cada elección del cliente (zona, soporte, acabado,
   * protección) y, si el asistente revisó sus observaciones, sus avisos.
   *
   * @return {{label: string, value: string, texts: string[]}[]}
   */
  /**
   * Base fina entre la gruesa y el acabado (planner → prep → fineBase): por qué va con Fein y por
   * qué no con los demás; nada si el sistema no tiene las dos bases.
   */
  const fineBaseText = (layers, finish) => {
    const fine = rules.prep.fineBase;
    const keys = layers.map(([key]) => key);
    const after = [fine?.after].flat();
    if (!fine || !keys.some((key) => after.includes(key)) || !keys.includes(fine.product)) {
      return '';
    }

    return fine.finishes.includes(finish)
      ? t('whyFineBase', nameOf(fine.product))
      : t('whyNoFineBase', nameOf(fine.product));
  };

  const whyReasons = (zone) => {
    const type = rules.zones[zone.type] ?? rules.zones.floor;
    // En soporte y acabado el principio de la frase dice algo propio («no hace falta
    // imprimación»): se deja entero.
    const keep = new Set(['whyYour_support', 'whyYour_finish']);
    const item = (label, value, ...texts) => ({
      label: S[label],
      value,
      texts: texts.filter(Boolean).map((text) => (keep.has(label) ? text : capital(body(text)))),
    });
    const reasons = [];
    const plan = calc.zonePlan(rules, zone);
    if (type.pool) {
      reasons.push(
        item(
          'whyYour_system',
          zone.poolSystem === 'h2' ? t('pool_h2', nameOf(rules.pool.h2.product)) : S.pool_h1,
          zone.poolSystem === 'h2'
            ? t('why_pool_h2', fmt(zone.h2Mm), fmt(rules.pool.h2.thickness.at(-1)))
            : S.why_pool_h1,
        ),
      );
      if (zone.poolSystem !== 'h2' || zone.poolVarnish) {
        reasons.push(
          item('whyYour_protection', nameOf(rules.protection.pool.product), S.whyPoolVarnish),
        );
      }
    } else {
      const tile = zone.support === 'tile' && type.baseTile;
      const support = ['board', 'unknown'].includes(zone.support) ? 'review' : zone.support;
      reasons.push(
        item('whyYour_zone', S[`zone_${zone.type}`], S[`why_${zone.type}${tile ? '_tile' : ''}`]),
        item('whyYour_support', S[`support_${zone.support}`], S[`whySupport_${support}`]),
        item(
          'whyYour_finish',
          nameOf(zone.finish),
          // El Pro va en 1 o 2 manos: su texto propio sustituye al de las dos capas finas.
          zone.finish.includes('-pro-')
            ? S.whyMax
            : zone.finish === rules.prep.rustic?.product
              ? S.whyRustic
              : S.whyFinish,
          zone.waterLayer && rules.prep.waterLayer?.over.includes(zone.finish)
            ? t('whyWaterLayer', nameOf(rules.prep.waterLayer.product))
            : '',
          fineBaseText(calc.supportBase(rules, zone, type), zone.finish),
          plan.lines.some((l) => l.step === 'seal' && l.key === rules.prep.sealer?.product)
            ? t('whySealer', nameOf(rules.prep.sealer.product))
            : '',
          !type.facade && !isMetallicDirekt(zone) && rules.layers[zone.finish]?.basis === 'powder'
            ? S.whySeal
            : '',
        ),
      );
      if (type.facade) {
        const seal = zone.facadeProtection === 'seal';
        reasons.push(
          item(
            'whyYour_protection',
            nameOf(seal ? rules.protection.sealPore.product : rules.protection.repel.product),
            seal ? S.whyFacadeSeal : S.whyRepel,
          ),
        );
      } else if (isMetallicDirekt(zone)) {
        reasons.push(item('whyYour_protection', nameOf(zone.decor), S.whyMetallicDirekt));
      } else {
        const method = rules.protection.aqua.methods[zone.method];
        reasons.push(
          item(
            'whyYour_protection',
            words(nameOf(rules.protection.aqua.product), '·', S[`method_${zone.method}`] ?? ''),
            t(`whyAqua_${zone.method}`, method.default),
          ),
        );
      }
    }
    const warnings = reviews.get(zone.id)?.warnings ?? [];
    if (warnings.length > 0) {
      reasons.push({ label: S.whyYour_notes, value: '', texts: warnings });
    }

    return reasons.filter((reason) => reason.texts.length > 0);
  };

  const INFO =
    '<svg class="zm-pz__why-icon" width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false"><circle cx="9" cy="9" r="7.75" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M9 8v5" stroke="currentColor" stroke-width="1.5"/><circle cx="9" cy="5.5" r="1" fill="currentColor"/></svg>';

  // «Y por qué no otros productos»: solo lo que dice el manual. Los acabados que no se ofrecen
  // salen de las reglas de la zona (rules.zones[tipo].finishes).
  const FINISHES = [...new Set(Object.values(rules.zones).flatMap((z) => z.finishes ?? []))];
  const listFormat = new Intl.ListFormat(config.locale, { type: 'conjunction' });
  const dateFormat = new Intl.DateTimeFormat(config.locale, { dateStyle: 'long' });

  const whyNotReasons = (zone) => {
    const type = rules.zones[zone.type] ?? rules.zones.floor;
    if (type.pool) {
      // Piscina: el sistema ya dice lo que no lleva (sin imprimación ni tapaporos).
      return [];
    }
    const reasons = [];
    const excluded = FINISHES.filter((key) => products[key] && !type.finishes.includes(key));
    const finishKey = `whyNotFinish_${zone.type === 'bath-wall' ? 'wall' : zone.type}`;
    if (excluded.length > 0 && S[finishKey]) {
      reasons.push(t(finishKey, listFormat.format(excluded.map(nameOf))));
    }
    if (type.facade) {
      reasons.push(t('whyNot_facadeVarnish', nameOf(rules.protection.aqua.product)));
    } else if (!isMetallicDirekt(zone) && rules.layers[zone.finish]?.basis !== 'powder') {
      reasons.push(S.whyNot_seal);
    }
    if (products['basis-direkt-1k'] || products['basis-direkt-2k']) {
      reasons.push(S.whyNot_pasteBase);
    }

    return reasons.filter(Boolean);
  };

  const reasonList = (reasons) =>
    `<ul class="zm-pz__why-list">${reasons.map((reason) => `<li>${esc(reason)}</li>`).join('')}</ul>`;

  const whyHtml = (zone) => {
    const not = whyNotReasons(zone);
    const reasons = whyReasons(zone);

    return `<div class="zm-pz__why">
      <button type="button" class="zm-pz__why-toggle" data-zm-why aria-expanded="${zone.whyOpen ? 'true' : 'false'}" aria-controls="zm-why-${zone.id}">${INFO}<span class="zm-pz__why-text"><span class="zm-pz__why-name">${esc(S.whyButton)}</span><span class="zm-pz__why-count">${esc(t('whyCount', reasons.length))}</span></span></button>
      <div class="zm-pz__why-panel" id="zm-why-${zone.id}"${zone.whyOpen ? '' : ' hidden'}>
        <p class="zm-pz__why-lead">${esc(S.whyLead)}</p>
        <ol class="zm-pz__why-picks">${reasons
          .map(
            (reason) => `<li class="zm-pz__why-pick">
            <p class="zm-pz__why-choice"><span class="zm-pz__why-label">${esc(reason.label)}</span>${reason.value ? `<span class="zm-pz__why-value">${esc(reason.value)}</span>` : ''}</p>
            ${reason.texts.map((text) => `<p class="zm-pz__why-reason">${esc(text)}</p>`).join('')}
          </li>`,
          )
          .join('')}</ol>
        ${not.length > 0 ? `<p class="zm-pz__why-title">${esc(S.whyNotTitle)}</p>${reasonList(not)}` : ''}
      </div>
    </div>`;
  };

  const areaText = (zone) => (zone.area > 0 ? words(fmt(zone.area), 'm²') : '');

  // Secuencia plegable (cerrada de entrada): el estado se guarda en la zona para que no se cierre
  // al recalcular mientras se escribe.
  const CHEVRON =
    '<svg class="zm-pz__chevron" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3.5 6 8 10.5 12.5 6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';

  const seqHtml = (zone, plan) => {
    const count = plan.lines.length + plan.pending.length;

    return `<details class="zm-pz__details" data-zm-seq${zone.seqOpen ? ' open' : ''}>
      <summary class="zm-pz__summary"><span class="zm-pz__seq-title">${esc(S.sequence)}</span>
        <span class="zm-pz__seq-count">${esc(t('stepsCount', count))}</span>${CHEVRON}</summary>
      ${stepsHtml(plan)}
    </details>`;
  };

  // Con una sola zona, la papelera la vacía; si ya está vacía, no hay nada que quitar.
  const isRemovable = (zone) =>
    state.zones.length > 1 || zone.area > 0 || zone.notes.trim() !== '' || photos.has(zone.id);

  const removeHtml = (zone, index) =>
    `<button type="button" class="zm-pz__remove" data-zm-remove aria-label="${esc(words(S.removeZone, String(index + 1), '·', S[`zone_${zone.type}`]))}" title="${esc(S.removeZone)}">${TRASH}</button>`;

  /** Plegar o desplegar la zona (con varias zonas, la que no se edita se queda en una línea). */
  const foldHtml = (zone, index, folded) =>
    `<button type="button" class="zm-pz__fold" data-zm-fold aria-expanded="${!folded}" aria-label="${esc(words(folded ? S.editZone : S.foldZone, String(index + 1), '·', S[`zone_${zone.type}`]))}" title="${esc(folded ? S.editZone : S.foldZone)}">${CHEVRON}</button>`;

  /** Zona plegada: soporte y acabado en una línea; al pulsarla se despliega. */
  const foldedHtml = (zone) => {
    const r = resolved(zone);
    const config = rules.zones[r.type] ?? rules.zones.floor;
    const parts = config.pool
      ? [S[`zone_${r.type}`]]
      : [S[`supportShort_${r.support}`], nameOf(r.finish ?? config.finish)];

    return `<button type="button" class="zm-pz__folded" data-zm-fold>
        <span class="zm-pz__folded-text">${esc(parts.filter(Boolean).join(' · '))}</span>
        <span class="zm-pz__folded-edit">${esc(S.editZone)}</span>
      </button>`;
  };

  /** Pasos del formulario de la zona: dónde → soporte → acabado → medidas (piscina: su sistema). */
  const zoneSteps = (type) => (type.pool ? ['where', 'pool'] : ['where', 'support', 'finish']);

  const stepTabs = (steps, current) => `<ol class="zm-pz__wizard">
      ${steps
        .map(
          (
            id,
            i,
          ) => `<li><button type="button" class="zm-pz__step-tab${i < current ? ' is-done' : ''}" data-zm-step="${i}"${i === current ? ' aria-current="step"' : ''}>
            <span class="zm-pz__step-num" aria-hidden="true">${i + 1}</span><span>${esc(S[`stepName_${id}`])}</span></button></li>`,
        )
        .join('')}
    </ol>`;

  const stepButtons = (steps, current) => `<div class="zm-pz__nav">
      ${current > 0 ? `<button type="button" class="btn btn-outline-primary" data-zm-step="${current - 1}">${esc(S.stepBack)}</button>` : ''}
      ${current < steps.length - 1 ? `<button type="button" class="btn btn-primary" data-zm-step="${current + 1}">${esc(t('stepNext', S[`stepName_${steps[current + 1]}`]))}</button>` : ''}
    </div>`;

  /**
   * Firma del sistema de una zona: lo que se aplica por m² (productos, manos, consumos), avisos y
   * pendientes. Dos zonas del mismo tipo con la misma firma se pueden unir en una.
   */
  const systemSignature = (zone) => {
    const r = resolved(zone);
    if (!(r.area > 0)) {
      return null;
    }
    const plan = calc.zonePlan(rules, { ...r, area: 1 });

    return JSON.stringify([
      r.type,
      plan.lines.map((l) => [l.step, l.key, l.coats, l.variant, l.mix, l.qty, l.pigment]),
      plan.notes,
      plan.pending.map((item) => item.id),
    ]);
  };

  /** «Mismo sistema que la zona N»: la primera zona anterior con el mismo sistema. */
  const sameHtml = (zone, index) => {
    const own = systemSignature(zone);
    const first = own
      ? state.zones.slice(0, index).findIndex((other) => systemSignature(other) === own)
      : -1;

    return `<div class="zm-pz__same" data-zm-same>${
      first >= 0
        ? `<p class="zm-pz__same-text">${esc(t('sameSystem', first + 1))}</p>
        <button type="button" class="btn btn-outline-primary btn-sm" data-zm-merge="${state.zones[first].id}">${esc(t('mergeWith', first + 1))}</button>`
        : ''
    }</div>`;
  };

  /** Enlace al formulario de contacto con la zona y el enlace al proyecto, para revisión técnica. */
  const reviewUrl = (zones) => {
    const lines = [
      S.reviewMessage,
      ...zones.map((zone) =>
        words(zoneLabel(zone), '·', S[`support_${zone.support}`] ?? '', zone.notes.trim()),
      ),
      shareLink(),
    ];

    return `${config.contactUrl}${config.contactUrl.includes('?') ? '&' : '?'}message=${encodeURIComponent(lines.join(' | '))}`;
  };

  const zoneHtml = (zone, index) => {
    const type = rules.zones[zone.type] ?? rules.zones.floor;
    const plan = calc.zonePlan(rules, zone);
    const removable = isRemovable(zone);
    const foldable = state.zones.length > 1;
    const folded = foldable && zone.folded;
    const classes = [
      'zm-pz',
      removable ? 'zm-pz--removable' : '',
      foldable ? 'zm-pz--foldable' : '',
      folded ? 'is-folded' : '',
    ].filter(Boolean);
    const steps = zoneSteps(type);
    const step = Math.min(Math.max(0, zone.step ?? 0), steps.length - 1);
    const surface = type.pool ? null : surfaceFields(zone, type);
    // Dónde y m² van juntos; las observaciones, al final, cuando ya se ve el sistema.
    const panels = {
      where: () =>
        typePicker(zone) +
        numberField('area', S.area, zone.area || '', 'min="0" step="0.5" required'),
      support: () => surface.support,
      finish: () => surface.finish + remarksHtml(zone),
      pool: () => poolFields(zone) + remarksHtml(zone),
    };

    return `<li class="${classes.join(' ')}" data-zone="${zone.id}">
      <fieldset class="zm-pz__box">
        <legend class="zm-pz__legend">
          <span class="visually-hidden">${esc(t('zoneN', index + 1))}</span>
          <span class="zm-pz__num" aria-hidden="true">${index + 1}</span>
          <span class="zm-pz__kind">${esc(S[`zone_${zone.type}`])}</span>
          <span class="zm-pz__area" data-zm-area>${esc(areaText(zone))}</span>
        </legend>
        ${foldable ? foldHtml(zone, index, folded) : ''}
        ${removable ? removeHtml(zone, index) : ''}
        ${folded ? foldedHtml(zone) : ''}
        ${sameHtml(zone, index)}
        <div class="zm-pz__grid"${folded ? ' hidden' : ''}>
          ${stepTabs(steps, step)}
          ${steps
            .map(
              (
                id,
                i,
              ) => `<div class="zm-pz__panel" data-zm-panel="${i}"${i === step ? '' : ' hidden'}>
              ${panels[id]()}
              ${stepButtons(steps, i)}
            </div>`,
            )
            .join('')}
        </div>
        <div class="zm-pz__seq"${folded ? ' hidden' : ''}>
          ${zone.area > 0 ? seqHtml(zone, plan) + whyHtml(zone) : `<p class="zm-pz__empty">${esc(S.areaFirst)}</p>`}
          ${notesHtml(plan)}
          ${plan.review && zone.area > 0 ? `<a class="btn btn-outline-primary zm-pz__review-link" href="${esc(reviewUrl([zone]))}">${esc(S.reviewAsk)}</a>` : ''}
        </div>
      </fieldset>
    </li>`;
  };

  const packText = (row) =>
    row.purchase.items
      .filter((item) => item.count > 0)
      .map((item) => words(String(item.count), '×', item.pack.label))
      .join(' + ');

  const QTY_MAX = 999;
  const qtyKey = (row, item) => `${row.product.id}:${item.pack.id}${row.mix ? `:${row.mix}` : ''}`;

  /**
   * Cantidades cambiadas a mano (state.adjust: envase → { base: lo calculado, qty }). Si el
   * cálculo de ese producto cambia (otra superficie, otra zona), el cambio se descarta. Se
   * ofrecen todos los formatos del producto (también los que el cálculo no usa), para que el
   * cliente elija, p. ej., cubos de 5 kg en lugar de uno de 20 kg. Rehace el importe, lo que se
   * compra y lo que sobra o falta con las cantidades finales.
   */
  const applyAdjust = (rows) => {
    const used = new Set();
    const result = rows.map((row) => {
      if (!row.product || row.purchase.items.length === 0 || row.packs.length === 0) {
        return row;
      }
      const calcOf = (pack) =>
        row.purchase.items.find((item) => item.pack.id === pack.id)?.count ?? 0;
      // Firma del cálculo del producto: si cambia cualquier formato, se descartan los cambios.
      const base = row.packs.map(calcOf).join(',');
      const items = row.packs.map((pack) => {
        const calc = calcOf(pack);
        const key = qtyKey(row, { pack });
        const saved = state.adjust[key];
        if (saved && saved.base === base && saved.qty !== calc) {
          used.add(key);
          return { pack, calc, count: saved.qty, base };
        }
        return { pack, calc, count: calc, base };
      });
      const supplied = items.reduce((sum, item) => sum + item.count * item.pack.size, 0);
      const cost = items.reduce((sum, item) => sum + item.count * (item.pack.price || 0), 0);

      return {
        ...row,
        purchase: { ...row.purchase, items, supplied, cost },
        leftover: Math.max(0, supplied - row.target),
        shortfall: Math.max(0, row.target - supplied),
        changed: items.some((item) => item.count !== item.calc),
      };
    });
    state.adjust = Object.fromEntries(
      Object.entries(state.adjust).filter(([key]) => used.has(key)),
    );

    return result;
  };

  const packsHtml = (row) =>
    `<ul class="zm-pr__qtys">${row.purchase.items
      .map((item) => {
        const key = qtyKey(row, item);
        const label = t('qtyOf', item.pack.label);
        return `<li class="zm-pr__qty${item.count !== item.calc ? ' is-changed' : ''}">
          <span class="zm-pr__pack">${esc(item.pack.label)}</span>
          <span class="zm-pr__stepper">
            <button type="button" class="zm-pr__step" data-zm-qty-step="-1" data-key="${esc(key)}" aria-label="${esc(words(S.less, '·', label))}"${item.count <= 0 ? ' disabled' : ''}>−</button>
            <input class="zm-pr__input" type="number" inputmode="numeric" min="0" max="${QTY_MAX}" step="1" value="${item.count}" data-zm-qty data-key="${esc(key)}" data-base="${esc(item.base)}" data-calc="${item.calc}" aria-label="${esc(label)}">
            <button type="button" class="zm-pr__step" data-zm-qty-step="1" data-key="${esc(key)}" aria-label="${esc(words(S.more, '·', label))}"${item.count >= QTY_MAX ? ' disabled' : ''}>+</button>
          </span>
          ${
            item.count !== item.calc
              ? `<span class="zm-pr__calc">${esc(t('calculated', item.calc))} · <button type="button" class="zm-pr__reset" data-zm-qty-reset data-key="${esc(key)}">${esc(S.resetQty)}</button></span>`
              : ''
          }
        </li>`;
      })
      .join('')}</ul>`;

  const waterText = (row) => {
    const [min, max] = row.waterQty;
    if (max <= 0) {
      return '';
    }
    const range = Math.abs(max - min) < 0.005 ? fmt(max) : `${fmt(min)}–${fmt(max)}`;
    if (row.dilution) {
      return t('waterDilution', range);
    }
    if (row.split) {
      return t(row.mix === 'pool' ? 'waterAquaPool' : 'waterAqua', range);
    }

    return t('waterMix', range);
  };

  const rowId = (row) => `${row.key}|${row.variant ?? ''}${row.mix ? `|${row.mix}` : ''}`;

  // Información del producto en una ventana emergente (Popover API: se cierra al pulsar fuera o
  // con Escape). Sin ella (navegadores antiguos), el texto se abre debajo del producto.
  const POPOVER = typeof HTMLElement !== 'undefined' && 'popover' in HTMLElement.prototype;

  /** Botón «i» y su ventana: qué es el producto (subtítulo y resumen de la ficha) y enlace. */
  const aboutHtml = (row) => {
    const about = row.product?.about;
    if (!about) {
      return { button: '', panel: '' };
    }
    const id = `zm-about-${rowId(row).replace(/[^a-z0-9]+/giu, '-')}`;
    const label = t('aboutProduct', row.product.name);
    const target = POPOVER
      ? `popovertarget="${id}"`
      : `aria-expanded="false" aria-controls="${id}" data-zm-info`;

    return {
      button: `<button type="button" class="zm-pr__info" ${target} aria-label="${esc(label)}" title="${esc(label)}">${INFO}</button>`,
      panel: `<div class="zm-pr__about" id="${id}" ${POPOVER ? 'popover' : 'hidden'} role="dialog" aria-label="${esc(row.product.name)}">
          <div class="zm-pr__about-head">
            <p class="zm-pr__about-name">${esc(row.product.name)}</p>
            ${POPOVER ? `<button type="button" class="zm-pr__about-close" popovertarget="${id}" popovertargetaction="hide" aria-label="${esc(S.close)}">×</button>` : ''}
          </div>
          ${about.title ? `<p class="zm-pr__about-title">${esc(about.title)}</p>` : ''}
          ${about.text ? `<p>${esc(about.text)}</p>` : ''}
          <a class="zm-pr__about-link" href="${esc(row.product.url)}">${esc(S.aboutSheet)}</a>
        </div>`,
    };
  };

  /** En pantallas anchas, la ventana se coloca junto a su botón (en móvil, hoja inferior por CSS). */
  const WIDE_SCREEN = window.matchMedia('(min-width: 48rem)');
  let aboutOpen = null;

  const placeAbout = () => {
    if (!aboutOpen?.isConnected || !WIDE_SCREEN.matches) {
      aboutOpen?.style.removeProperty('top');
      aboutOpen?.style.removeProperty('left');
      return;
    }
    const button = resultBody.querySelector(`[popovertarget="${aboutOpen.id}"].zm-pr__info`);
    if (!button) {
      return;
    }
    const gap = 8;
    const at = button.getBoundingClientRect();
    const box = aboutOpen.getBoundingClientRect();
    const left = Math.max(gap, Math.min(at.right - box.width, window.innerWidth - box.width - gap));
    const below = at.bottom + gap;
    const top =
      below + box.height <= window.innerHeight - gap
        ? below
        : Math.max(gap, at.top - box.height - gap);
    aboutOpen.style.left = `${left}px`;
    aboutOpen.style.top = `${top}px`;
  };

  /** Productos quitados: se pueden volver a añadir; aviso de que el sistema queda incompleto. */
  const removedHtml = (rows) =>
    rows.length === 0
      ? ''
      : `<div class="zm-planner__removed">
      <p class="zm-pz__note zm-pz__note--warn">${esc(S.removedNote)}</p>
      <ul class="zm-planner__removed-list">${rows
        .map(
          (row) => `<li>
          <span>${esc(row.product?.name ?? nameOf(row.key))}${row.variant ? ` · ${esc(variantName(row.key, row.variant))}` : ''}${row.mix ? ` · ${esc(S[`mix_${row.mix}`])}` : ''}</span>
          <button type="button" class="btn btn-link zm-planner__restore" data-zm-restore="${esc(rowId(row))}">${esc(S.restoreProduct)}</button>
        </li>`,
        )
        .join('')}</ul>
    </div>`;

  const resultRowHtml = (row) => {
    const product = row.product;
    const unit = unitLabel(row.packUnit);
    const need = row.pigments
      ? t(row.pigments.pots === 1 ? 'pigmentOne' : 'pigmentPots', row.pigments.pots)
      : Math.abs(row.need[1] - row.need[0]) < 0.005
        ? words(fmt(row.target), unit)
        : t(
            'needRange',
            words(fmt(row.target), unit),
            words(`${fmt(row.need[0])}–${fmt(row.need[1])}`, unit),
          );
    const variant =
      (row.variant ? ' · ' + variantName(row.key, row.variant) : '') +
      (row.mix ? ' · ' + S[`mix_${row.mix}`] : '');
    const image = product?.image
      ? `<img src="${esc(product.image)}" alt="" width="64" height="64" loading="lazy">`
      : '';
    const details = [];

    if (!product) {
      details.push(`<span class="zm-pr__warn">${esc(S.unavailable)}</span>`);
    } else if (row.purchase.items.length > 0) {
      details.push(`<span>${esc(t('supply', words(fmt(row.purchase.supplied), unit)))}</span>`);
      if (row.changed && row.shortfall >= 0.01) {
        details.push(
          `<span class="zm-pr__warn">${esc(t('shortfall', words(fmt(row.shortfall), unit)))}</span>`,
        );
      } else if (row.leftover >= 0.01) {
        const text = row.changed ? 'leftoverChanged' : 'leftover';
        details.push(`<span>${esc(t(text, words(fmt(row.leftover), unit)))}</span>`);
      }
    }
    const water = waterText(row);
    if (water) {
      details.push(`<span>${esc(water)}</span>`);
    }
    if (row.split && row.target > 0) {
      details.push(
        `<span>${esc(t('aquaSplit', fmt(row.target * 0.75), fmt(row.target * 0.25)))}</span>`,
      );
    }
    if (row.derived === 'sand') {
      details.push(`<span>${esc(S.sandRule)}</span>`);
    }
    if (row.pigments) {
      details.push(`<span>${esc(S.pigmentRule)}</span>`);
      // Un pigmento distinto por gama: de momento, en la tienda hay uno solo (pendiente).
      const types = Object.entries(row.pigments.types).map(([type, count]) =>
        t('pigmentFor', count, S[`pigmentType_${type}`]),
      );
      details.push(`<span>${esc(types.join(' · '))}</span>`);
    }
    if (row.overlap > 0) {
      details.push(`<span>${esc(t('meshOverlap', fmt(row.overlap * 100)))}</span>`);
    }
    const price =
      product?.orderable && row.purchase.cost > 0
        ? money.format(row.purchase.cost)
        : product
          ? S.quoteOnly
          : '';

    const about = aboutHtml(row);

    return `<li class="zm-pr">
      <span class="zm-pr__media">${image}</span>
      <span class="zm-pr__text">
        <span class="zm-pr__head">
          ${product ? `<a class="zm-pr__name" href="${esc(product.url)}">${esc(product.name + variant)}</a>` : `<span class="zm-pr__name">${esc(nameOf(row.key) + variant)}</span>`}
          ${about.button}
        </span>
        <span class="zm-pr__need">${esc(t('need', need))}</span>
        ${details.map((d) => `<span class="zm-pr__detail">${d}</span>`).join('')}
        ${product && row.purchase.items.length > 0 ? packsHtml(row) : ''}
      </span>
      <span class="zm-pr__side">
        <span class="zm-pr__price">${esc(price)}</span>
        <button type="button" class="zm-pr__remove" data-zm-drop="${esc(rowId(row))}" aria-label="${esc(t('removeProduct', product?.name ?? nameOf(row.key)))}" title="${esc(t('removeProduct', product?.name ?? nameOf(row.key)))}">${TRASH}</button>
      </span>
      ${about.panel}
    </li>`;
  };

  const quoteUrl = (rows) => {
    const notes = state.zones
      .filter((zone) => zone.notes.trim() !== '')
      .map((zone) => `${zoneLabel(resolved(zone))}: ${zone.notes.trim().replace(/\s+/g, ' ')}`);
    const lines = [
      S.quoteTitle,
      ...rows.map(
        (row) =>
          `${words(nameOf(row.key), row.variant ? variantName(row.key, row.variant) : '')}: ${packText(row) || words(fmt(row.target), unitLabel(row.packUnit))}`,
      ),
      ...(notes.length > 0 ? [`${S.pdfNotes}: ${notes.join(' / ')}`] : []),
    ];
    return `${config.contactUrl}${config.contactUrl.includes('?') ? '&' : '?'}message=${encodeURIComponent(lines.join(' | '))}`;
  };

  const quoteField = (name, label, value, attrs = 'type="text"', hint = '') => `
    <label class="zm-pz__field">
      <span class="zm-pz__label">${esc(label)}</span>
      <input class="form-control" name="${name}" value="${esc(value)}" ${attrs} data-zm-q>
      ${hint ? `<span class="zm-pz__hint">${esc(hint)}</span>` : ''}
    </label>`;

  const zoneLabel = (zone) => {
    const type = rules.zones[zone.type] ?? rules.zones.floor;
    return type.pool
      ? S[`zone_${zone.type}`]
      : words(S[`zone_${zone.type}`], '·', nameOf(zone.finish));
  };

  const quoteHtml = () => {
    if (!config.quote) {
      return '';
    }
    const isPro = quote.mode === 'pro';
    const zones = state.zones.map(resolved);
    const modes = ['shop', 'pro']
      .map(
        (mode) => `<label class="zm-quote__mode">
          <input class="form-check-input" type="radio" name="mode" value="${mode}"${quote.mode === mode ? ' checked' : ''} data-zm-q>
          <span><strong>${esc(S[`quoteMode_${mode}`])}</strong>
          <span class="zm-pz__hint">${esc(mode === 'shop' ? t('quoteModeHint_shop', config.quote.validDays) : S.quoteModeHint_pro)}</span></span>
        </label>`,
      )
      .join('');
    const fields = isPro
      ? [
          quoteField(
            'company',
            S.proCompany,
            quote.company,
            'type="text" maxlength="120" autocomplete="organization"',
          ),
          quoteField('taxId', S.proTaxId, quote.taxId, 'type="text" maxlength="40"'),
          quoteField('contact', S.proContact, quote.contact, 'type="text" maxlength="120"'),
          quoteField('client', S.proClient, quote.client, 'type="text" maxlength="120"'),
          quoteField('site', S.proSite, quote.site, 'type="text" maxlength="200"'),
          quoteField(
            'markup',
            S.proMarkup,
            quote.markup,
            'type="number" inputmode="decimal" min="0" max="500" step="1"',
          ),
          quoteField(
            'vat',
            S.proVat,
            quote.vat,
            'type="number" inputmode="decimal" min="0" max="50" step="1"',
          ),
          `<fieldset class="zm-quote__labour"><legend class="zm-pz__label">${esc(S.proLabour)}</legend>
            ${zones
              .map((zone, i) =>
                zone.area > 0
                  ? quoteField(
                      `labour-${i}`,
                      t('proLabourZone', i + 1, zoneLabel(zone), fmt(zone.area)),
                      quote.labour[i] ?? '',
                      'type="number" inputmode="decimal" min="0" step="0.5"',
                    )
                  : '',
              )
              .join('')}
          </fieldset>`,
          quoteField(
            'email',
            S.quoteEmail,
            quote.email,
            'type="email" maxlength="255" autocomplete="email"',
            S.quoteEmailHint,
          ),
        ]
      : [
          quoteField(
            'name',
            S.quoteName,
            quote.name,
            'type="text" maxlength="120" autocomplete="name"',
          ),
          quoteField(
            'email',
            S.quoteEmail,
            quote.email,
            'type="email" maxlength="255" autocomplete="email"',
            S.quoteEmailHint,
          ),
        ];

    return `<details class="zm-quote" data-zm-quote${quote.open ? ' open' : ''}>
      <summary class="btn btn-outline-primary zm-quote__toggle">${esc(S.quoteBuild)}</summary>
      <div class="zm-quote__body">
        <fieldset class="zm-quote__modes"><legend class="zm-pz__label">${esc(S.quoteMode)}</legend>${modes}</fieldset>
        <div class="zm-quote__fields">${fields.join('')}</div>
        <div class="zm-quote__actions">
          <button type="button" class="btn btn-primary" data-zm-quote-go="download">${esc(S.quoteDownload)}</button>
          <button type="button" class="btn btn-outline-primary" data-zm-quote-go="send">${esc(S.quoteSend)}</button>
        </div>
        <p class="zm-quote__status" role="status" data-zm-quote-status></p>
      </div>
    </details>`;
  };

  let current = [];

  // Fichas de la lista: descarga en ZIP o envío por correo (estado que sobrevive al repintado).
  const sheets = { open: false, email: '', message: '', busy: false };
  const LINK =
    '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="1.5"><path d="M10 14a4.5 4.5 0 0 0 6.4 0l3.2-3.2a4.5 4.5 0 0 0-6.4-6.4L12 5.6"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3.2 3.2a4.5 4.5 0 0 0 6.4 6.4l1.2-1.2"/></g></svg>';
  // En móvil (pantalla táctil con menú de compartir), el del sistema; si no, se copia el enlace.
  const NATIVE_SHARE =
    typeof navigator.share === 'function' && window.matchMedia('(pointer: coarse)').matches;

  /** Compartir el proyecto: enlace con zonas y lista, sin datos del cliente. */
  const shareHtml = () => `<section class="zm-sheets zm-share" aria-labelledby="zm-share-title">
      <h3 class="zm-planner__subtitle" id="zm-share-title">${esc(S.shareTitle)}</h3>
      <p class="zm-pz__hint">${esc(S.shareText)}</p>
      <div class="zm-sheets__actions">
        <button type="button" class="btn btn-outline-primary zm-sheets__button" data-zm-share>${LINK}<span>${esc(NATIVE_SHARE ? S.shareButton : S.shareCopy)}</span></button>
      </div>
      <p class="zm-planner__status" role="status" data-zm-share-status></p>
    </section>`;

  const shareProject = async (button) => {
    const status = resultBody.querySelector('[data-zm-share-status]');
    const url = shareLink();
    if (NATIVE_SHARE) {
      try {
        await navigator.share({ title: S.title, url });
        return;
      } catch (error) {
        if (error?.name === 'AbortError') {
          return;
        }
      }
    }
    try {
      await navigator.clipboard.writeText(url);
      status.textContent = S.shareCopied;
    } catch {
      // Sin portapapeles moderno (http o permiso denegado): el enlace en un campo seleccionado;
      // se intenta la copia clásica y, si tampoco va, se copia a mano.
      const field = document.createElement('input');
      field.className = 'form-control zm-share__field';
      field.readOnly = true;
      field.value = url;
      field.setAttribute('aria-label', S.shareTitle);
      status.after(field);
      field.select();
      const copied = (() => {
        try {
          return document.execCommand('copy');
        } catch {
          return false;
        }
      })();
      status.textContent = copied ? S.shareCopied : S.shareManual;
    }
    button.focus();
  };

  // «Guardar en tu cuenta» (módulo zementaccount): el proyecto en el formato del enlace de
  // compartir; se abre después desde Mi cuenta → Mis cálculos y presupuestos.
  const account = config.account ?? null;
  const saving = { name: '', busy: false, message: '', isDone: false };

  const savedStatus = () =>
    `${esc(saving.message)}${saving.isDone ? `<a class="zm-save__mine" href="${esc(account.mineUrl)}">${esc(account.strings.saveMine)}</a>` : ''}`;

  const saveHtml = () => {
    if (!account) {
      return '';
    }
    const A = account.strings;
    if (!account.isLogged) {
      return `<section class="zm-sheets zm-save" aria-labelledby="zm-save-title">
      <h3 class="zm-planner__subtitle" id="zm-save-title">${esc(A.saveTitle)}</h3>
      <p class="zm-pz__hint">${esc(A.saveLogin)}</p>
      <div class="zm-sheets__actions">
        <a class="btn btn-outline-primary zm-sheets__button" href="${esc(account.loginUrl)}">${esc(A.saveLoginCta)}</a>
      </div>
    </section>`;
    }
    return `<section class="zm-sheets zm-save" aria-labelledby="zm-save-title">
      <h3 class="zm-planner__subtitle" id="zm-save-title">${esc(A.saveTitle)}</h3>
      <p class="zm-pz__hint">${esc(A.saveText)}</p>
      <div class="zm-save__form">
        <label class="zm-pz__field">
          <span class="zm-pz__label">${esc(A.saveName)}</span>
          <input class="form-control" type="text" maxlength="${Number(account.maxName)}" placeholder="${esc(A.saveNamePlaceholder)}" value="${esc(saving.name)}" data-zm-save-name>
        </label>
        <button type="button" class="btn btn-outline-primary zm-sheets__button" data-zm-save${saving.busy ? ' disabled' : ''}>${esc(A.saveButton)}</button>
      </div>
      <p class="zm-planner__status" role="status" data-zm-save-status>${savedStatus()}</p>
    </section>`;
  };

  const saveProject = async () => {
    const A = account.strings;
    const status = resultBody.querySelector('[data-zm-save-status]');
    const button = resultBody.querySelector('[data-zm-save]');
    saving.busy = true;
    button.disabled = true;
    try {
      const response = await fetch(account.saveUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ name: saving.name, project: shareData(), token: account.token }),
      });
      const errors = { 401: A.saveLogin, 409: A.saveFull };
      saving.isDone = response.ok;
      saving.message = response.ok ? A.saveDone : (errors[response.status] ?? A.saveError);
    } catch {
      saving.isDone = false;
      saving.message = A.saveError;
    }
    saving.busy = false;
    button.disabled = false;
    status.innerHTML = savedStatus();
  };

  const DOWNLOAD =
    '<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 2.5v9M5 7.5l4 4 4-4M2.75 12v3.25h12.5V12"/></svg>';
  const MAIL =
    '<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><path d="M2 4h14v10H2z"/><path d="m2 4 7 6 7-6"/></svg>';

  const sheetIds = (rows) => [
    ...new Set(rows.filter((row) => row.product?.id).map((row) => row.product.id)),
  ];

  const sheetsHtml = (rows) => {
    const ids = sheetIds(rows);
    if (!config.sheets || ids.length === 0) {
      return '';
    }
    const url = `${config.sheets}${config.sheets.includes('?') ? '&' : '?'}products=${ids.join(',')}`;
    return `<section class="zm-sheets" aria-labelledby="zm-sheets-title">
        <h3 class="zm-planner__subtitle" id="zm-sheets-title">${esc(S.sheetsTitle)}</h3>
        <p class="zm-pz__hint">${esc(S.sheetsLead)}</p>
        <div class="zm-sheets__actions">
          <a class="btn btn-outline-primary zm-sheets__button" href="${esc(url)}" download>${DOWNLOAD}<span>${esc(S.sheetsDownload)}</span></a>
          <button type="button" class="btn btn-link zm-sheets__button" data-zm-sheets-toggle aria-expanded="${sheets.open}" aria-controls="zm-sheets-mail">${MAIL}<span>${esc(S.sheetsMail)}</span></button>
        </div>
        <div class="zm-sheets__mail" id="zm-sheets-mail"${sheets.open ? '' : ' hidden'}>
          <label class="zm-pz__field">
            <span class="zm-pz__label">${esc(S.sheetsEmail)}</span>
            <input class="form-control" type="email" autocomplete="email" value="${esc(sheets.email)}" data-zm-sheets-email>
          </label>
          <button type="button" class="btn btn-primary" data-zm-sheets-send${sheets.busy ? ' disabled' : ''}>${esc(sheets.busy ? S.sheetsSending : S.sheetsSend)}</button>
        </div>
        <p class="zm-planner__status" role="status" data-zm-sheets-status>${esc(sheets.message)}</p>
      </section>`;
  };

  const sendSheets = async () => {
    const email = sheets.email.trim();
    const box = resultBody.querySelector('.zm-sheets');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      sheets.message = S.sheetsInvalid;
      box.querySelector('[data-zm-sheets-status]').textContent = sheets.message;
      box.querySelector('[data-zm-sheets-email]')?.focus();
      return;
    }
    sheets.busy = true;
    sheets.message = '';
    const button = box.querySelector('[data-zm-sheets-send]');
    button.disabled = true;
    button.textContent = S.sheetsSending;
    try {
      const response = await fetch(config.sheets, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          token: window.prestashop?.static_token ?? '',
          products: sheetIds(current),
          email,
        }),
      });
      const data = await response.json();
      sheets.message = data.message ?? S.sheetsError;
    } catch {
      sheets.message = S.sheetsError;
    }
    sheets.busy = false;
    const fresh = resultBody.querySelector('.zm-sheets');
    if (fresh) {
      const send = fresh.querySelector('[data-zm-sheets-send]');
      send.disabled = false;
      send.textContent = S.sheetsSend;
      fresh.querySelector('[data-zm-sheets-status]').textContent = sheets.message;
    }
  };

  const renderResult = (plans) => {
    const zones = state.zones.map(resolved);
    const total = zones.reduce((sum, zone) => sum + zone.area, 0);
    result.hidden = false;

    if (total <= 0) {
      resultBody.innerHTML = `<p class="zm-pz__empty">${esc(S.areaFirst)}</p>`;
      current = [];
      return;
    }

    const all = applyAdjust(calc.shoppingList(rules, products, plans, state.margin));
    // Productos que el cliente quita de la lista: no se compran ni van al presupuesto ni a las
    // fichas. Se olvidan si el producto deja de salir en el cálculo.
    state.removed = state.removed.filter((id) => all.some((row) => rowId(row) === id));
    const rows = all.filter((row) => !state.removed.includes(rowId(row)));
    const removedRows = all.filter((row) => state.removed.includes(rowId(row)));
    current = rows;
    const changed = rows.some((row) => row.changed);
    const cost = rows.reduce(
      (sum, row) => sum + (row.product?.orderable ? row.purchase.cost : 0),
      0,
    );
    const orderable = rows.some((row) => row.product?.orderable && row.purchase.items.length > 0);
    const toAdd = rows.some(
      (row) => row.product?.orderable && row.purchase.items.some((item) => item.count > 0),
    );
    const hasQuote = rows.some((row) => !row.product || !row.product.orderable);
    const pending = [
      ...new Map(plans.flatMap((plan) => plan.pending).map((item) => [item.id, item])).values(),
    ];
    const review = plans.some((plan) => plan.review);

    resultBody.innerHTML = `
      <label class="zm-pz__field zm-planner__margin">
        <span class="zm-pz__label">${esc(S.margin)}</span>
        <input class="form-control" type="number" inputmode="decimal" name="margin" min="0" max="${rules.margin.max}" step="1" value="${esc(state.margin)}" data-zm-margin>
        <span class="zm-pz__hint">${esc(S.marginHint)}</span>
      </label>
      <p class="zm-planner__summary">${esc(t('summary', fmt(total), state.zones.length))}</p>
      ${rules.version ? `<p class="zm-pz__hint zm-planner__rules">${esc(t('rulesVersion', dateFormat.format(new Date(`${rules.version}T12:00:00`))))}</p>` : ''}
      <ul class="zm-planner__rows">${rows.map(resultRowHtml).join('')}</ul>
      ${removedHtml(removedRows)}
      ${
        cost > 0
          ? `<p class="zm-planner__total"><span>${esc(S.total)}</span> <strong>${esc(money.format(cost))}</strong></p>
        <p class="zm-pz__hint">${esc(words(config.taxLabel === 'incl' ? S.taxIncl : S.taxExcl, S.discountsInCart))}</p>`
          : ''
      }
      ${changed ? `<p class="zm-pz__note">${esc(S.adjusted)}</p>` : ''}
      ${
        review
          ? `<p class="zm-pz__note zm-pz__note--warn">${esc(S.reviewResult)}</p>
        <a class="btn btn-outline-primary zm-pz__review-link" href="${esc(reviewUrl(zones.filter((zone, i) => plans[i].review && zone.area > 0)))}">${esc(S.reviewAsk)}</a>`
          : ''
      }
      ${
        pending.length > 0 || config.colorUrl || rows.some((row) => row.pigments)
          ? `<h3 class="zm-planner__subtitle">${esc(S.pendingTitle)}</h3><ul class="zm-pz__notes">
        ${pending.map((item) => `<li class="zm-pz__note">${esc(S[`pendingText_${item.id}`])}</li>`).join('')}
        ${rows.some((row) => row.pigments) ? `<li class="zm-pz__note">${esc(S.pendingText_pigment)}</li>` : ''}
        ${config.colorUrl ? `<li class="zm-pz__note">${esc(S.colorNote)}&nbsp;<a href="${esc(config.colorUrl)}">${esc(nameOf('zement-color-lab'))}</a></li>` : ''}
      </ul>`
          : ''
      }
      <div class="zm-planner__actions">
        ${
          orderable
            ? `<button type="button" class="btn btn-primary" data-zm-cart${toAdd ? '' : ' disabled'}>${esc(S.addAll)}</button>
        <button type="button" class="btn btn-outline-primary" data-zm-cart="stay"${toAdd ? '' : ' disabled'}>${esc(S.addContinue)}</button>`
            : ''
        }
        ${quoteHtml()}
        ${hasQuote || review || pending.length > 0 ? `<a class="btn btn-link zm-planner__print" href="${esc(quoteUrl(rows))}">${esc(S.quoteContact)}</a>` : ''}
        <button type="button" class="btn btn-link zm-planner__print" data-zm-print>${esc(S.print)}</button>
      </div>
      <p class="zm-planner__status" role="status" data-zm-status></p>
      ${sheetsHtml(rows)}
      ${saveHtml()}
      ${shareHtml()}`;
  };

  const render = () => {
    const plans = state.zones.map((zone) => calc.zonePlan(rules, resolved(zone)));
    list.innerHTML = state.zones.map((zone, i) => zoneHtml(resolved(zone), i)).join('');
    addButton.hidden = false;
    renderResult(plans);
    save();
  };

  /** Solo números (m², margen): se recalcula sin rehacer el campo, para no perder el foco. */
  const refresh = () => {
    const plans = state.zones.map((zone) => calc.zonePlan(rules, resolved(zone)));
    state.zones.forEach((zone, i) => {
      const item = list.querySelector(`[data-zone="${zone.id}"]`);
      const box = item?.querySelector('.zm-pz__box');
      if (!box) {
        return;
      }
      const fresh = document.createElement('div');
      fresh.innerHTML = zoneHtml(resolved(zone), i);
      box.querySelector(':scope > .zm-pz__seq')?.replaceWith(fresh.querySelector('.zm-pz__seq'));
      box
        .querySelector(':scope > [data-zm-same]')
        ?.replaceWith(fresh.querySelector('[data-zm-same]'));
      box.querySelector('[data-zm-area]').textContent = areaText(resolved(zone));
      // La papelera aparece (o se va) al escribir los m² de la única zona.
      const button = box.querySelector(':scope > [data-zm-remove]');
      if (isRemovable(zone) !== Boolean(button)) {
        item.classList.toggle('zm-pz--removable', !button);
        if (button) {
          button.remove();
        } else {
          box.querySelector(':scope > legend').insertAdjacentHTML('afterend', removeHtml(zone, i));
        }
      }
    });
    // Rehacer la lista no debe quitar el foco del campo que se está usando.
    const active = document.activeElement;
    const keep = active?.matches('[data-zm-margin]')
      ? '[data-zm-margin]'
      : active?.matches('[data-zm-qty], [data-zm-qty-step]')
        ? `[${active.matches('[data-zm-qty]') ? 'data-zm-qty' : `data-zm-qty-step="${active.dataset.zmQtyStep}"`}][data-key="${active.dataset.key}"]`
        : null;
    renderResult(plans);
    if (keep) {
      const target = resultBody.querySelector(keep);
      const fallback = resultBody.querySelector(`[data-zm-qty][data-key="${active.dataset.key}"]`);
      const field = target && !target.disabled ? target : fallback;
      field?.focus();
      if (field?.matches('input')) {
        field.setSelectionRange?.(field.value.length, field.value.length);
      }
    }
    save();
  };

  const zoneOf = (target) =>
    state.zones.find((zone) => String(zone.id) === target.closest('[data-zone]')?.dataset.zone);

  const valueOf = (input) => {
    if (input.type === 'checkbox') {
      return input.checked;
    }
    return input.value;
  };

  list.addEventListener('input', (event) => {
    const zone = zoneOf(event.target);
    if (zone && event.target.name === 'notes') {
      // Sin repintar: se sigue escribiendo. Una revisión ya hecha deja de valer.
      zone.notes = event.target.value;
      save();
      const review = reviews.get(zone.id);
      if (review && review.status !== 'working' && !review.previous) {
        reviews.delete(zone.id);
        const status = event.target.closest('[data-zone]').querySelector('[data-zm-review-status]');
        if (status) {
          status.textContent = '';
        }
      }
      return;
    }
    if (zone && event.target.name === 'finishWish') {
      // Igual que las observaciones: sin repintar, y lo ya elegido sin deshacer deja de mostrarse.
      zone.finishWish = event.target.value;
      save();
      const pick = picks.get(zone.id);
      if (pick && pick.status !== 'working' && !pick.previous) {
        picks.delete(zone.id);
        const status = event.target.closest('[data-zone]').querySelector('[data-zm-pick-status]');
        if (status) {
          status.textContent = '';
        }
      }
      return;
    }
    if (zone && event.target.type === 'number') {
      zone[event.target.name] = event.target.value;
      refresh();
    }
  });

  list.addEventListener('change', (event) => {
    const zone = zoneOf(event.target);
    if (
      !zone ||
      event.target.type === 'number' ||
      event.target.name === 'notes' ||
      event.target.name === 'finishWish'
    ) {
      return;
    }
    if (event.target.matches('[data-zm-photo]')) {
      const file = event.target.files?.[0];
      if (file) {
        sendPhoto(zone, file);
      }
      return;
    }
    const name = event.target.dataset.field ?? event.target.name;
    zone[name] = valueOf(event.target);
    if (name === 'type' || name === 'support') {
      photos.delete(zone.id);
      // Un cambio a mano deja la revisión como está (ya no se puede deshacer).
      const review = reviews.get(zone.id);
      if (review?.previous) {
        review.previous = null;
      }
    }
    if (name === 'type') {
      setType(zone, zone.type);
    }
    if (name === 'decor') {
      zone.decorColor = null;
    }
    if (name === 'look') {
      // Fino o Medio: el producto de ese aspecto que corresponde a la zona.
      const type = rules.zones[zone.type] ?? rules.zones.floor;
      const options = type.finishes.filter((key) => products[key]);
      zone.finish = lookFinish(type, options, zone.look) ?? zone.finish;
      delete zone.look;
    }
    render();
    list
      .querySelector(
        ['type', 'support', 'finish', 'look', 'finishMode'].includes(name)
          ? `[data-zone="${zone.id}"] [data-field="${name}"]:checked`
          : `[data-zone="${zone.id}"] [name="${name}"]`,
      )
      ?.focus();
  });

  // «toggle» no burbujea: se escucha en captura.
  list.addEventListener(
    'toggle',
    (event) => {
      const zone = event.target.matches?.('[data-zm-seq], [data-zm-finish-more]')
        ? zoneOf(event.target)
        : null;
      if (zone) {
        zone[event.target.matches('[data-zm-seq]') ? 'seqOpen' : 'finishMore'] = event.target.open;
        save();
      }
    },
    true,
  );

  list.addEventListener('click', (event) => {
    const stepButton = event.target.closest('[data-zm-step]');
    if (stepButton) {
      const zone = zoneOf(stepButton);
      zone.step = Number(stepButton.dataset.zmStep);
      render();
      const panel = list.querySelector(`[data-zone="${zone.id}"] [data-zm-panel="${zone.step}"]`);
      panel?.querySelector('input:checked, input:not([type="radio"]), select, textarea')?.focus();
      return;
    }
    const merge = event.target.closest('[data-zm-merge]');
    if (merge) {
      // Unir: los m² y las observaciones pasan a la primera zona con el mismo sistema.
      const zone = zoneOf(merge);
      const target = state.zones.find((other) => String(other.id) === merge.dataset.zmMerge);
      if (zone && target) {
        target.area = (Number(target.area) || 0) + (Number(zone.area) || 0);
        target.notes = [target.notes.trim(), zone.notes.trim()]
          .filter(Boolean)
          .join('\n')
          .slice(0, 500);
        state.zones = state.zones.filter((other) => other !== zone);
        photos.delete(zone.id);
        reviews.delete(zone.id);
        reviews.delete(target.id);
        render();
        list.querySelector(`[data-zone="${target.id}"]`)?.scrollIntoView({ block: 'nearest' });
        list
          .querySelector(
            `[data-zone="${target.id}"] .zm-pz__fold, [data-zone="${target.id}"] [data-zm-step]`,
          )
          ?.focus();
      }
      return;
    }
    const fold = event.target.closest('[data-zm-fold]');
    if (fold) {
      const zone = zoneOf(fold);
      zone.folded = !zone.folded;
      render();
      list.querySelector(`[data-zone="${zone.id}"] .zm-pz__fold`)?.focus();
      return;
    }
    const photoAnswer = event.target.closest('[data-zm-photo-ok], [data-zm-photo-undo]');
    if (photoAnswer) {
      const zone = zoneOf(photoAnswer);
      if (photoAnswer.matches('[data-zm-photo-undo]')) {
        undo(zone, photos.get(zone.id)?.previous);
      }
      photos.delete(zone.id);
      render();
      list.querySelector(`[data-zone="${zone.id}"] [data-field="support"]:checked`)?.focus();
      return;
    }
    if (event.target.closest('[data-zm-review]')) {
      sendReview(zoneOf(event.target));
      return;
    }
    if (event.target.closest('[data-zm-finish-pick]')) {
      sendPick(zoneOf(event.target));
      return;
    }
    const pickUndo = event.target.closest('[data-zm-pick-undo]');
    if (pickUndo) {
      const zone = zoneOf(pickUndo);
      Object.assign(zone, picks.get(zone.id)?.previous ?? {});
      picks.delete(zone.id);
      render();
      list.querySelector(`[data-zone="${zone.id}"] [name="finishWish"]`)?.focus();
      return;
    }
    const reviewAnswer = event.target.closest('[data-zm-review-ok], [data-zm-review-undo]');
    if (reviewAnswer) {
      const zone = zoneOf(reviewAnswer);
      const review = reviews.get(zone.id);
      if (reviewAnswer.matches('[data-zm-review-undo]')) {
        undo(zone, review.previous);
        review.changes = [];
      }
      review.previous = null;
      if (review.changes.length === 0 && review.warnings.length === 0) {
        reviews.delete(zone.id);
      }
      render();
      list.querySelector(`[data-zone="${zone.id}"] [name="notes"]`)?.focus();
      return;
    }
    const why = event.target.closest('[data-zm-why]');
    if (why) {
      const zone = zoneOf(why);
      zone.whyOpen = !zone.whyOpen;
      why.setAttribute('aria-expanded', String(zone.whyOpen));
      document.getElementById(why.getAttribute('aria-controls')).hidden = !zone.whyOpen;
      save();
      return;
    }
    if (!event.target.closest('[data-zm-remove]')) {
      return;
    }
    // Quitar la zona (la lista de compra se rehace sola); si era la única, queda una vacía.
    const zone = zoneOf(event.target);
    state.zones = state.zones.filter((z) => z !== zone);
    photos.delete(zone.id);
    reviews.delete(zone.id);
    if (state.zones.length === 0) {
      state.zones = [newZone()];
      render();
      list.querySelector('[data-field="type"]:checked')?.focus();
      return;
    }
    render();
    addButton.focus();
  });

  addButton.addEventListener('click', () => {
    const zone = newZone(state.zones.at(-1)?.type === 'bath-wall' ? 'bath-floor' : 'wall');
    // Las zonas ya hechas se pliegan para dejar sitio a la nueva.
    state.zones.forEach((other) => {
      other.folded = true;
    });
    state.zones.push(zone);
    render();
    list.querySelector(`[data-zone="${zone.id}"] [data-field="type"]:checked`)?.focus();
  });

  resultBody.addEventListener('input', (event) => {
    if (event.target.matches('[data-zm-margin]')) {
      const value = Number(event.target.value);
      state.margin = Number.isFinite(value) ? Math.min(rules.margin.max, Math.max(0, value)) : 0;
      refresh();
    }
    if (event.target.matches('[data-zm-qty]') && event.target.value !== '') {
      setQty(event.target, event.target.value);
    }
  });

  // Campo de cantidad vacío al salir: vuelve a la cantidad que tenía.
  // «toggle» de las ventanas no burbujea: se escucha en captura.
  resultBody.addEventListener(
    'toggle',
    (event) => {
      if (!event.target.matches?.('.zm-pr__about')) {
        return;
      }
      aboutOpen = event.newState === 'open' ? event.target : null;
      placeAbout();
    },
    true,
  );
  window.addEventListener('resize', placeAbout, { passive: true });
  document.addEventListener('scroll', () => requestAnimationFrame(placeAbout), {
    passive: true,
    capture: true,
  });

  resultBody.addEventListener('focusout', (event) => {
    if (event.target.matches('[data-zm-qty]') && event.target.value === '') {
      refresh();
    }
  });

  /** Cantidad de un formato (input: su campo, con la firma del cálculo y lo calculado). */
  const setQty = (input, value) => {
    const { key, base } = input.dataset;
    const qty = Math.min(QTY_MAX, Math.max(0, Math.round(Number(value) || 0)));
    state.adjust = Object.fromEntries(
      Object.entries(state.adjust).filter(([other]) => other !== key),
    );
    if (qty !== Number(input.dataset.calc)) {
      state.adjust[key] = { base, qty };
    }
    refresh();
  };

  /** Todo al carrito; con stay, sin salir de la calculadora (se actualiza el carrito de la cabecera). */
  const addAllToCart = async (button, stay) => {
    const status = resultBody.querySelector('[data-zm-status]');
    const token = window.prestashop?.static_token ?? '';
    const items = current.flatMap((row) =>
      row.product?.orderable
        ? row.purchase.items
            .filter((item) => item.count > 0)
            .map((item) => ({ product: row.product, item }))
        : [],
    );
    if (items.length === 0) {
      status.textContent = S.nothingToAdd;
      return;
    }
    const buttons = [...resultBody.querySelectorAll('[data-zm-cart]')];
    buttons.forEach((each) => {
      each.disabled = true;
    });
    status.textContent = S.adding;
    let last = null;

    try {
      for (const { product, item } of items) {
        const body = new URLSearchParams({
          token,
          id_product: String(product.id),
          id_product_attribute: String(item.pack.id),
          qty: String(Math.max(item.count, product.minimal)),
          add: '1',
          action: 'update',
          ajax: '1',
        });
        const response = await fetch(config.cartUrl, {
          method: 'POST',
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body,
        });
        const data = await response.json();
        if (!response.ok || data.hasError) {
          throw new Error((data.errors ?? []).join(' ') || response.statusText);
        }
        last = data;
      }
      if (!stay) {
        window.location.href = config.cartShowUrl;
        return;
      }
      // Sin linkAction: el módulo del carrito solo refresca la cabecera, sin abrir su ventana.
      window.prestashop?.emit?.('updateCart', { reason: {}, resp: last });
      status.innerHTML = `${esc(S.added)} <a href="${esc(config.cartShowUrl)}">${esc(S.viewCart)}</a>`;
    } catch (error) {
      status.textContent = words(S.cartError, error.message);
    }
    buttons.forEach((each) => {
      each.disabled = false;
    });
    button.focus();
  };

  const quotePayload = (send) => {
    const zones = state.zones.map(resolved);
    const plans = zones.map((zone) => calc.zonePlan(rules, zone));
    const pending = [...new Set(plans.flatMap((plan) => plan.pending).map((item) => item.id))];

    return {
      token: window.prestashop?.static_token ?? '',
      mode: quote.mode,
      name: quote.name,
      email: quote.email.trim(),
      send,
      margin: state.margin,
      lines: current.flatMap((row) =>
        row.product
          ? row.purchase.items
              .filter((item) => item.count > 0)
              .map((item) => ({
                product: row.product.id,
                attribute: item.pack.id,
                qty: Math.max(item.count, row.product.minimal),
              }))
          : [],
      ),
      zones: zones
        .filter((zone) => zone.area > 0)
        .map((zone) => ({
          label: zoneLabel(zone),
          area: zone.area,
          notes: zone.notes.trim(),
        })),
      pending: [
        ...pending.map((id) => S[`pendingText_${id}`]),
        ...(current.some((row) => row.pigments) ? [S.pendingText_pigment] : []),
        ...(plans.some((plan) => plan.review) ? [S.reviewResult] : []),
        ...zones.flatMap((zone) =>
          (reviews.get(zone.id)?.warnings ?? []).map((warning) => `${zoneLabel(zone)}: ${warning}`),
        ),
      ].slice(0, 10),
      pro:
        quote.mode === 'pro'
          ? {
              company: quote.company,
              taxId: quote.taxId,
              contact: quote.contact,
              client: quote.client,
              site: quote.site,
              markup: Number(quote.markup) || 0,
              vat: Number(quote.vat) || 0,
              labour: zones.map((zone, i) => ({
                label: zoneLabel(zone),
                area: zone.area,
                rate: Number(quote.labour[i]) || 0,
              })),
            }
          : null,
    };
  };

  const createQuote = async (kind) => {
    const box = resultBody.querySelector('[data-zm-quote]');
    const status = box.querySelector('[data-zm-quote-status]');
    const buttons = box.querySelectorAll('[data-zm-quote-go]');
    const send = kind === 'send';
    if (send && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(quote.email.trim())) {
      status.textContent = S.quoteEmailInvalid;
      box.querySelector('[name="email"]')?.focus();
      return;
    }

    buttons.forEach((button) => (button.disabled = true));
    status.textContent = S.quoteWorking;
    try {
      const response = await fetch(config.quote.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(quotePayload(send)),
      });
      const data = await response.json();
      if (!response.ok) {
        throw new Error(data.error || S.quoteError);
      }
      const link = document.createElement('a');
      link.href = data.downloadUrl;
      link.download = `${data.reference}.pdf`;
      document.body.append(link);
      link.click();
      link.remove();
      const sent = send ? (data.emailed ? t('quoteSent', data.email) : S.quoteNotSent) : '';
      status.innerHTML = `${esc(words(t('quoteReady', data.reference), sent))} <a href="${esc(data.pdfUrl)}" target="_blank" rel="noopener">${esc(S.quoteOpen)}</a>`;
    } catch (error) {
      status.textContent = error.message || S.quoteError;
    } finally {
      buttons.forEach((button) => (button.disabled = false));
    }
  };

  resultBody.addEventListener('input', (event) => {
    const input = event.target;
    if (!input.matches('[data-zm-q]') || input.type === 'radio') {
      return;
    }
    if (input.name.startsWith('labour-')) {
      quote.labour[Number(input.name.slice(7))] = input.value;
    } else {
      quote[input.name] = input.value;
    }
    saveQuote();
  });

  resultBody.addEventListener('change', (event) => {
    if (event.target.matches('[data-zm-q][name="mode"]')) {
      quote.mode = event.target.value;
      saveQuote();
      const box = resultBody.querySelector('[data-zm-quote]');
      box.outerHTML = quoteHtml();
      resultBody.querySelector(`[data-zm-q][name="mode"][value="${quote.mode}"]`)?.focus();
    }
  });

  resultBody.addEventListener(
    'toggle',
    (event) => {
      if (event.target.matches?.('[data-zm-quote]')) {
        quote.open = event.target.open;
        saveQuote();
      }
    },
    true,
  );

  resultBody.addEventListener('click', (event) => {
    const cart = event.target.closest('[data-zm-cart]');
    if (cart) {
      addAllToCart(cart, cart.dataset.zmCart === 'stay');
    }
    const step = event.target.closest('[data-zm-qty-step]');
    if (step) {
      const input = resultBody.querySelector(`[data-zm-qty][data-key="${step.dataset.key}"]`);
      setQty(input, Number(input.value) + Number(step.dataset.zmQtyStep));
    }
    // Sin Popover API: el texto se abre y se cierra debajo del producto.
    const info = event.target.closest('[data-zm-info]');
    if (info) {
      const open = info.getAttribute('aria-expanded') !== 'true';
      info.setAttribute('aria-expanded', String(open));
      document.getElementById(info.getAttribute('aria-controls')).hidden = !open;
    }
    const drop = event.target.closest('[data-zm-drop]');
    if (drop) {
      state.removed = [...new Set([...state.removed, drop.dataset.zmDrop])];
      refresh();
      resultBody.querySelector(`[data-zm-restore="${CSS.escape(drop.dataset.zmDrop)}"]`)?.focus();
    }
    const restore = event.target.closest('[data-zm-restore]');
    if (restore) {
      state.removed = state.removed.filter((id) => id !== restore.dataset.zmRestore);
      refresh();
      resultBody
        .querySelector(`[data-zm-drop="${CSS.escape(restore.dataset.zmRestore)}"]`)
        ?.focus();
    }
    const reset = event.target.closest('[data-zm-qty-reset]');
    if (reset) {
      const input = resultBody.querySelector(`[data-zm-qty][data-key="${reset.dataset.key}"]`);
      setQty(input, input.dataset.calc);
      resultBody.querySelector(`[data-zm-qty][data-key="${reset.dataset.key}"]`)?.focus();
    }
    const go = event.target.closest('[data-zm-quote-go]');
    if (go) {
      createQuote(go.dataset.zmQuoteGo);
    }
    if (event.target.closest('[data-zm-print]')) {
      window.print();
    }
    if (event.target.closest('[data-zm-save]')) {
      saveProject();
    }
    const share = event.target.closest('[data-zm-share]');
    if (share) {
      resultBody.querySelector('.zm-share__field')?.remove();
      shareProject(share);
    }
    const toggle = event.target.closest('[data-zm-sheets-toggle]');
    if (toggle) {
      sheets.open = !sheets.open;
      toggle.setAttribute('aria-expanded', String(sheets.open));
      resultBody.querySelector('#zm-sheets-mail').hidden = !sheets.open;
      if (sheets.open) {
        resultBody.querySelector('[data-zm-sheets-email]')?.focus();
      }
    }
    if (event.target.closest('[data-zm-sheets-send]')) {
      sendSheets();
    }
  });

  resultBody.addEventListener('input', (event) => {
    if (event.target.matches('[data-zm-sheets-email]')) {
      sheets.email = event.target.value;
    }
    if (event.target.matches('[data-zm-save-name]')) {
      saving.name = event.target.value;
      saving.isDone = false;
    }
  });

  resultBody.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && event.target.matches('[data-zm-sheets-email]')) {
      event.preventDefault();
      sendSheets();
    }
    if (event.key === 'Enter' && event.target.matches('[data-zm-save-name]') && !saving.busy) {
      event.preventDefault();
      saveProject();
    }
  });

  // Enlace compartido con un proyecto propio ya empezado: se pregunta antes de sustituirlo.
  if (shared) {
    const count = shared.zones.filter((zone) => Number(zone.area) > 0).length;
    const notice = document.createElement('div');
    notice.className = 'zm-planner__shared';
    notice.setAttribute('role', 'region');
    notice.setAttribute('aria-label', S.shareTitle);
    notice.innerHTML = `<p><strong>${esc(count === 1 ? S.sharedOne : t('sharedOpen', count))}</strong>
        <span class="zm-pz__hint">${esc(S.sharedHint)}</span></p>
      <div class="zm-planner__shared-actions">
        <button type="button" class="btn btn-primary" data-zm-shared="use">${esc(S.sharedUse)}</button>
        <button type="button" class="btn btn-link" data-zm-shared="keep">${esc(S.sharedKeep)}</button>
      </div>`;
    list.before(notice);
    notice.addEventListener('click', (event) => {
      const answer = event.target.closest('[data-zm-shared]')?.dataset.zmShared;
      if (!answer) {
        return;
      }
      if (answer === 'use') {
        Object.assign(state, shared);
        render();
      }
      notice.remove();
      shared = null;
      list.querySelector('input, button')?.focus();
    });
  }

  // Un enlace compartido pegado en esta misma página no la recarga: se recarga a mano.
  window.addEventListener('hashchange', () => {
    if (location.hash.startsWith(SHARE_PREFIX)) {
      location.reload();
    }
  });

  render();
})();
