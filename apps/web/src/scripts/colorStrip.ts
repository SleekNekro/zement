/**
 * Tira de colores (página de sistema): un único control deslizante. Al pasar el ratón, tocar o
 * arrastrar el dedo, o con las flechas, se marca el color y se lee su código debajo.
 */
document.querySelectorAll<HTMLElement>('[data-color-strip]').forEach(setupStrip);

function setupStrip(strip: HTMLElement): void {
  const swatches = [...strip.querySelectorAll<HTMLElement>('[data-color-index]')];
  const readout = strip.parentElement?.querySelector<HTMLElement>('[data-color-readout]');
  const last = swatches.length - 1;
  let current = 0;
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

  strip.addEventListener('pointermove', pick, { passive: true });
  strip.addEventListener('pointerdown', pick, { passive: true });

  strip.addEventListener('keydown', (event) => {
    const steps: Record<string, number> = {
      ArrowRight: current + 1,
      ArrowUp: current + 1,
      ArrowLeft: current - 1,
      ArrowDown: current - 1,
      Home: 0,
      End: last,
    };
    const next = steps[event.key];
    if (next === undefined) return;
    event.preventDefault();
    select(next);
  });
}
