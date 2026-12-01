/**
 * Alta profesional (registro e «Información»): los datos de empresa y el tipo solo se ven con
 * «Soy profesional» marcado, con el plazo de revisión debajo. Sin JavaScript se ven siempre.
 *
 * Según el tipo se muestran sus bloques (data-zm-pro-for en customer-form.tpl) y sus campos pasan
 * a ser obligatorios: el distribuidor, tienda o almacén y contacto; quien quiere ser distribuidor,
 * contacto y su solicitud (sin documento y con otra ayuda: no activa ninguna tarifa). «¿Qué tipo
 * de negocio?» solo con «Otro». El país de la tienda se propone a partir del prefijo del NIF-IVA.
 *
 * Al salir del campo CIF / NIF-IVA se consulta VIES (controlador vat del módulo) y se dice qué
 * pasará: verificado en VIES; NIF español que VIES no encuentra (se muestra el documento opcional,
 * que ayuda a aprobar antes); número de otro país no válido; o VIES sin respuesta (revisión a
 * mano). Solo informa: la comprobación que manda es la del servidor al enviar.
 */
(() => {
  const pro = document.querySelector('input[name="zm_pro"]');
  if (!pro) return;

  const config = window.zementPro ?? {};
  const strings = config.strings ?? {};
  const form = pro.closest('form');
  const groupOf = (name) => form.querySelector(`[name="${name}"]`)?.closest('.mb-3, .form-group');
  const groups = ['zm_pro_type', 'company', 'siret', 'zm_pro_web'].map(groupOf).filter(Boolean);
  const documentGroup = groupOf('zm_pro_document');
  const typeBlocks = [...form.querySelectorAll('[data-zm-pro-for]')];
  const businessOther = groupOf('zm_pro_business_other');

  // Campos obligatorios de cada tipo (además del tipo, la razón social y el número fiscal).
  const required = {
    distributor: [
      'zm_pro_business',
      'zm_pro_street',
      'zm_pro_postcode',
      'zm_pro_city',
      'zm_pro_country',
      'zm_pro_contact',
      'zm_pro_phone',
    ],
    candidate: ['zm_pro_contact', 'zm_pro_phone', 'zm_pro_area', 'zm_pro_reason'],
  };
  const extraNames = [...new Set(Object.values(required).flat()), 'zm_pro_business_other'];

  const help = document.createElement('p');
  help.className = 'zm-pro-help';
  (documentGroup ?? groups.at(-1))?.after(help);

  // Resultado de VIES bajo el CIF / NIF-IVA, anunciado a los lectores de pantalla.
  const vat = form.querySelector('input[name="siret"]');
  const vatStatus = document.createElement('p');
  vatStatus.className = 'zm-pro-vat';
  vatStatus.setAttribute('aria-live', 'polite');
  vatStatus.hidden = true;
  vat?.closest('.mb-3, .form-group')?.append(vatStatus);

  // El documento solo se enseña si sirve (NIF español fuera de VIES) o si el servidor dio un error.
  let showDocument = Boolean(documentGroup?.classList.contains('has-error'));

  // Con la casilla marcada, tipo, razón social y número fiscal pasan a ser obligatorios (lo valida
  // también el servidor): se marcan como tales y se quita el «Opcional» del núcleo.
  const radios = [...form.querySelectorAll('input[name="zm_pro_type"]')];
  // El núcleo etiqueta el grupo con un «for» que no apunta a ningún campo: se nombra como grupo.
  radios[0]?.parentElement?.parentElement?.setAttribute('role', 'radiogroup');
  form.querySelector('#field-zm_pro_type-label')?.removeAttribute('for');
  const fields = ['company', 'siret'].map((name) => form.querySelector(`input[name="${name}"]`));
  const field = (name) => form.querySelector(`[name="${name}"]`);

  const currentType = () => radios.find((radio) => radio.checked)?.value ?? '';

  const setRequired = (input, isRequired) => {
    if (!input) return;
    input.required = isRequired;
    input
      .closest('.mb-3, .form-group')
      ?.querySelector('.form-label')
      ?.classList.toggle('required', isRequired);
  };

  const sync = () => {
    const type = currentType();
    const isCandidate = type === 'candidate';
    for (const group of [...groups, help]) group.hidden = !pro.checked;
    if (documentGroup) documentGroup.hidden = !pro.checked || !showDocument || isCandidate;
    vatStatus.hidden = !pro.checked || vatStatus.textContent === '';
    help.textContent = (isCandidate ? config.helpCandidate : config.help) ?? '';

    for (const input of [...fields, radios[0]].filter(Boolean)) {
      input.required = pro.checked;
      const group = input.closest('.mb-3, .form-group');
      group?.querySelector('.form-label')?.classList.toggle('required', pro.checked);
      const optional = group?.querySelector('.form-text');
      if (optional && input.type !== 'radio') optional.hidden = pro.checked;
    }

    for (const block of typeBlocks) {
      block.hidden = !pro.checked || !block.dataset.zmProFor.split(' ').includes(type);
    }
    const needed = pro.checked ? (required[type] ?? []) : [];
    for (const name of extraNames) setRequired(field(name), needed.includes(name));

    const isOther = field('zm_pro_business')?.value === 'other';
    if (businessOther) businessOther.hidden = !isOther;
    setRequired(field('zm_pro_business_other'), pro.checked && type === 'distributor' && isOther);
  };

  // País de la tienda: el del prefijo del NIF-IVA (sin prefijo, España), mientras no se elija a mano.
  const country = field('zm_pro_country');
  let countryTouched = Boolean(country?.value);
  country?.addEventListener('change', () => {
    countryTouched = true;
  });
  const suggestCountry = () => {
    if (!country || countryTouched) return;
    const value = (vat?.value ?? '').trim().toUpperCase();
    if (value === '') return;
    const prefix = /^[A-Z]{2}/.test(value) ? value.slice(0, 2) : 'ES';
    const iso = prefix === 'EL' ? 'GR' : prefix;
    if ([...country.options].some((option) => option.value === iso)) country.value = iso;
  };

  const say = (text, state) => {
    vatStatus.textContent = text;
    vatStatus.dataset.state = state;
    sync();
  };

  let lastChecked = '';
  const checkVat = async () => {
    const value = vat.value.trim();
    if (!pro.checked || !config.vatUrl || value.length < 4 || value === lastChecked) return;
    lastChecked = value;
    say(strings.viesChecking ?? '', 'checking');

    try {
      const response = await fetch(config.vatUrl, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: new URLSearchParams({ token: config.token ?? '', vat: value }),
      });
      const result = await response.json();
      // Si mientras tanto se ha cambiado el número, esta respuesta ya no vale.
      if (value !== lastChecked) return;
      if (!response.ok) {
        say(result.message ?? '', 'warning');
        return;
      }
      showDocument =
        result.needsDocument === true || documentGroup?.classList.contains('has-error');
      // Quien quiere ser distribuidor no necesita documento y VIES no le bloquea: solo informa.
      const isCandidate = currentType() === 'candidate';
      const state = { valid: 'valid', invalid: isCandidate ? 'warning' : 'error' }[result.status];
      say(result.message ?? '', result.needsDocument ? 'warning' : (state ?? 'warning'));
    } catch {
      // Sin respuesta: no se dice nada; el servidor decide al enviar.
      if (value !== lastChecked) return;
      lastChecked = '';
      say('', 'warning');
    }
  };

  vat?.addEventListener('change', () => {
    suggestCountry();
    checkVat();
  });
  vat?.addEventListener('blur', checkVat);
  pro.addEventListener('change', () => {
    sync();
    checkVat();
  });
  for (const radio of radios) radio.addEventListener('change', sync);
  field('zm_pro_business')?.addEventListener('change', sync);
  suggestCountry();
  sync();
})();
