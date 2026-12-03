/**
 * Tarjeta de producto: ventana de cantidad antes de añadir al carrito (card-buy.tpl).
 * El botón «Añadir al carrito» de una tarjeta con datos (`data-zm-buy-dialog`) abre un <dialog>
 * para elegir envase y cantidad, con el precio por unidad (según los descuentos por cantidad de
 * la ficha) y el total. Al confirmar, se rellena el formulario de la tarjeta y se añade por el
 * flujo normal de PrestaShop (aviso y carrito lateral). Sin JavaScript, la tarjeta añade 1 envase.
 * Si el envase tiene tramo de palé, «+ 1 palé» sube la cantidad al siguiente palé completo.
 */
(() => {
  const CARD_FORM = '[data-zm-buy-dialog]';
  const lang = document.documentElement.lang || 'es';
  const currency = window.prestashop?.currency?.iso_code ?? 'EUR';
  const money = new Intl.NumberFormat(lang, { style: 'currency', currency, useGrouping: 'always' });
  const fill = (template, ...values) =>
    values.reduce((text, value, index) => text.replace(`%${index + 1}$s`, value), template);

  const dialog = document.createElement('dialog');
  dialog.className = 'zm-qty';
  dialog.setAttribute('aria-labelledby', 'zm-qty-title');
  dialog.innerHTML = `
    <form class="zm-qty__inner" data-zm-qty-form>
      <div class="zm-qty__head">
        <h2 class="zm-qty__title" id="zm-qty-title" data-zm-qty-title></h2>
        <button type="button" class="zm-qty__close" data-zm-qty-close>
          <i class="material-icons" aria-hidden="true">&#xE5CD;</i>
          <span class="visually-hidden" data-zm-qty-text="close"></span>
        </button>
      </div>
      <fieldset class="zm-qty__formats" data-zm-qty-formats-wrap>
        <legend class="zm-qty__label" data-zm-qty-text="formats"></legend>
        <div class="zm-qty__chips" data-zm-qty-formats></div>
      </fieldset>
      <div class="zm-qty__row">
        <label class="zm-qty__label" for="zm-qty-input" data-zm-qty-text="qty"></label>
        <div class="zm-qty__stepper">
          <button type="button" class="zm-qty__step" data-zm-qty-step="-1">
            <i class="material-icons" aria-hidden="true">&#xE15B;</i>
            <span class="visually-hidden" data-zm-qty-text="less"></span>
          </button>
          <input class="zm-qty__input" id="zm-qty-input" type="number" inputmode="numeric" step="1" data-zm-qty-input>
          <button type="button" class="zm-qty__step" data-zm-qty-step="1">
            <i class="material-icons" aria-hidden="true">&#xE145;</i>
            <span class="visually-hidden" data-zm-qty-text="more"></span>
          </button>
        </div>
      </div>
      <button type="button" class="zm-qty__pallet" data-zm-qty-pallet hidden></button>
      <div class="zm-qty__tiers" data-zm-qty-tiers-wrap hidden>
        <p class="zm-qty__label" data-zm-qty-text="tiers"></p>
        <ul class="zm-qty__tier-list" data-zm-qty-tiers></ul>
      </div>
      <dl class="zm-qty__sum" aria-live="polite">
        <div class="zm-qty__line">
          <dt data-zm-qty-text="unit"></dt>
          <dd data-zm-qty-unit></dd>
        </div>
        <div class="zm-qty__line zm-qty__line--total">
          <dt data-zm-qty-text="total"></dt>
          <dd><span data-zm-qty-total></span> <span class="zm-qty__tax" data-zm-qty-tax></span></dd>
        </div>
      </dl>
      <a class="zm-qty__calc" data-zm-qty-calc hidden></a>
      <button type="submit" class="btn btn-primary zm-qty__add" data-zm-qty-add></button>
    </form>`;
  document.body.append(dialog);

  const $ = (selector) => dialog.querySelector(selector);
  const input = $('[data-zm-qty-input]');
  const formatList = $('[data-zm-qty-formats]');
  let state = null;
  let isConfirmed = false;

  const unitPrice = (format, quantity) =>
    format.tiers.reduce(
      (price, tier) => (quantity >= tier.qty ? tier.price : price),
      format.tiers[0].price,
    );

  // Unidades de un palé: el último tramo de descuento por cantidad (el único que da la tarifa).
  const palletSize = (format) => (format.tiers.length > 1 ? format.tiers.at(-1).qty : 0);

  const currentQuantity = () => {
    const value = Number.parseInt(input.value, 10);
    return Number.isFinite(value) && value >= state.data.min ? value : state.data.min;
  };

  const render = () => {
    const format = state.data.formats[state.formatIndex];
    const quantity = currentQuantity();
    const unit = unitPrice(format, quantity);
    $('[data-zm-qty-unit]').textContent = money.format(unit);
    $('[data-zm-qty-total]').textContent = money.format(Math.round(unit * quantity * 100) / 100);

    const pallet = palletSize(format);
    const palletButton = $('[data-zm-qty-pallet]');
    palletButton.hidden = pallet === 0;
    palletButton.textContent = fill(state.data.strings.pallet ?? '', String(pallet));

    const tiers = format.tiers.slice(1);
    $('[data-zm-qty-tiers-wrap]').hidden = tiers.length === 0;
    $('[data-zm-qty-tiers]').replaceChildren(
      ...tiers.map((tier) => {
        const item = document.createElement('li');
        item.textContent = fill(
          state.data.strings.tier,
          String(tier.qty),
          money.format(tier.price),
        );
        item.toggleAttribute('data-active', quantity >= tier.qty);
        return item;
      }),
    );

    for (const [index, chip] of [...formatList.children].entries()) {
      chip.setAttribute('aria-pressed', String(index === state.formatIndex));
    }
  };

  const open = (form, button) => {
    const data = JSON.parse(form.getAttribute('data-zm-buy-dialog') ?? 'null');
    if (!data) {
      return;
    }
    const selected = Number(form.querySelector('[data-zm-buy-attribute]')?.value ?? 0);
    const formatIndex = Math.max(
      0,
      data.formats.findIndex((format) => format.id === selected),
    );
    state = { form, button, data, formatIndex };

    for (const element of dialog.querySelectorAll('[data-zm-qty-text]')) {
      element.textContent = data.strings[element.getAttribute('data-zm-qty-text')] ?? '';
    }
    $('[data-zm-qty-title]').textContent = data.name;
    $('[data-zm-qty-tax]').textContent = form.getAttribute('data-zm-buy-tax') ?? '';
    // El texto del botón de la tarjeta, sin el icono (su carácter de la fuente de iconos).
    const label = button.cloneNode(true);
    label.querySelector('.material-icons')?.remove();
    $('[data-zm-qty-add]').textContent = label.textContent.trim();

    const calculator = $('[data-zm-qty-calc]');
    calculator.hidden = !data.calculator;
    calculator.href = data.calculator ?? '#';
    calculator.textContent = data.strings.calculator;

    $('[data-zm-qty-formats-wrap]').hidden = data.formats.length < 2;
    formatList.replaceChildren(
      ...data.formats.map((format, index) => {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'zm-buy__format';
        chip.textContent = format.label;
        chip.addEventListener('click', () => {
          state.formatIndex = index;
          render();
        });
        return chip;
      }),
    );

    input.min = String(data.min);
    input.value = String(data.min);
    render();
    // Tono contrario al fondo del centro de la pantalla (zement-cart.js; estilos en zement.css).
    const dark = window.zementDarkBehind?.(window.innerWidth / 2, window.innerHeight / 2, dialog);
    dialog.dataset.tone = dark ? 'light' : 'dark';
    dialog.showModal();
    input.focus();
  };

  // Antes que PrestaShop (que escucha el clic en el documento): con datos, abre la ventana.
  document.addEventListener(
    'click',
    (event) => {
      const button =
        event.target instanceof Element
          ? event.target.closest('[data-button-action="add-to-cart"]')
          : null;
      const form = button?.closest(CARD_FORM);
      if (!form || isConfirmed) {
        return;
      }
      event.preventDefault();
      event.stopImmediatePropagation();
      open(form, button);
    },
    true,
  );

  for (const step of dialog.querySelectorAll('[data-zm-qty-step]')) {
    step.addEventListener('click', () => {
      const next = currentQuantity() + Number(step.getAttribute('data-zm-qty-step'));
      input.value = String(Math.max(state.data.min, next));
      render();
    });
  }

  $('[data-zm-qty-pallet]').addEventListener('click', () => {
    const pallet = palletSize(state.data.formats[state.formatIndex]);
    input.value = String((Math.floor(currentQuantity() / pallet) + 1) * pallet);
    render();
  });

  input.addEventListener('input', render);
  input.addEventListener('change', () => {
    input.value = String(currentQuantity());
    render();
  });

  $('[data-zm-qty-close]').addEventListener('click', () => dialog.close());
  // Clic en el fondo (fuera de la ventana): cerrar.
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
  dialog.addEventListener('close', () => state?.button.focus());

  $('[data-zm-qty-form]').addEventListener('submit', (event) => {
    event.preventDefault();
    const { form, button, data, formatIndex } = state;
    const format = data.formats[formatIndex];

    // El envase elegido también se marca en la tarjeta (precio y combinación del formulario).
    form.closest('[data-zm-buy]')?.querySelector(`[data-zm-buy-format="${format.id}"]`)?.click();
    const attribute = form.querySelector('[data-zm-buy-attribute]');
    if (attribute && format.id) {
      attribute.value = String(format.id);
    }
    form.querySelector('[data-zm-buy-qty]').value = String(currentQuantity());

    dialog.close();
    isConfirmed = true;
    button.click();
    isConfirmed = false;
  });
})();
