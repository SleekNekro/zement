/**
 * Tira de colores (página de sistema): un único control deslizante. Al pasar el ratón, tocar o
 * arrastrar el dedo, o con las flechas, se marca el color y se lee su código debajo. Al pinchar uno
 * (o Intro / Espacio con el teclado) se queda elegido y se ve más grande; otro clic en el mismo lo
 * suelta. Al sacar el ratón de la tira vuelve a marcarse el elegido.
 */
document.querySelectorAll<HTMLElement>('[data-color-strip]').forEach(setupStrip);

function setupStrip(strip: HTMLElement): void {
  const swatches = [...strip.querySelectorAll<HTMLElement>('[data-color-index]')];
  const readout = strip.parentElement?.querySelector<HTMLElement>('[data-color-readout]');
  const last = swatches.length - 1;
  let current = 0;
  let chosen: number | undefined;
  let frame = 0;

  const select = (index: number): void => {
    const next = Math.min(Math.max(index, 0), last);
    if (next === current) return;
    swatches[current]?.removeAttribute('data-active');
    current = next;
    const swatch = swatches[current];
    if (!swatch) return;
    swatch.setAttribute('data-active', '');
    const code = swatch.dataset.colorCode ?? '';
    strip.setAttribute('aria-valuenow', String(current + 1));
    strip.setAttribute('aria-valuetext', code);
    if (readout) readout.textContent = code;
  };

  // El color bajo el puntero; agrupado por fotograma para no recalcular en cada evento.
  const pick = (event: PointerEvent): void => {
    if (frame) return;
    frame = requestAnimationFrame(() => {
      frame = 0;
      const target = document.elementFromPoint(event.clientX, event.clientY);
      const index = target instanceof HTMLElement ? target.dataset.colorIndex : undefined;
      if (index !== undefined && strip.contains(target)) select(Number(index));
    });
  };

  // Elegir: el elegido crece (data-selected); pinchar el mismo otra vez lo suelta.
  const choose = (index: number): void => {
    if (chosen !== undefined) swatches[chosen]?.removeAttribute('data-selected');
    chosen = chosen === index ? undefined : index;
    if (chosen !== undefined) swatches[chosen]?.setAttribute('data-selected', '');
    select(index);
  };

  strip.addEventListener('pointermove', pick, { passive: true });
  strip.addEventListener('pointerdown', pick, { passive: true });
  strip.addEventListener('click', (event) => {
    const target = event.target;
    const index = target instanceof HTMLElement ? target.dataset.colorIndex : undefined;
    if (index !== undefined) choose(Number(index));
  });
  strip.addEventListener('pointerleave', () => {
    if (chosen !== undefined) select(chosen);
  });

  strip.addEventListener('keydown', (event) => {
    const steps: Record<string, number> = {
      ArrowRight: current + 1,
      ArrowUp: current + 1,
      ArrowLeft: current - 1,
      ArrowDown: current - 1,
      Home: 0,
      End: last,
    };
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      choose(current);
      return;
    }
    const next = steps[event.key];
    if (next === undefined) return;
    event.preventDefault();
    select(next);
  });
}
