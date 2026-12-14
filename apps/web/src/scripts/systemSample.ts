/**
 * Muestra del sistema (portada): cada pista elige su fase y enseña su foto y su ficha. Algunas fases
 * llevan vídeo: se reproduce en bucle al elegirla y se pausa al cambiar de fase o salir de pantalla.
 * Con «reducir movimiento» no se reproduce solo: se ve el póster y su botón lo pone en marcha.
 */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

document.querySelectorAll<HTMLElement>('[data-sample]').forEach(setupSample);

interface PhaseVideo {
  phase: number;
  video: HTMLVideoElement;
  toggle: HTMLButtonElement | null;
  // El visitante decide: si pausa un vídeo, no vuelve a arrancar solo.
  isWanted: boolean;
}

function setupSample(figure: HTMLElement): void {
  const steps = [...figure.querySelectorAll<HTMLButtonElement>('[data-sample-step]')];
  const panels = [...figure.querySelectorAll<HTMLElement>('[data-sample-panel]')];
  const backdrops = [...figure.querySelectorAll<HTMLElement>('[data-sample-backdrop]')];
  const live = figure.querySelector<HTMLElement>('[data-sample-live]');
  const videos: PhaseVideo[] = [
    ...figure.querySelectorAll<HTMLVideoElement>('[data-sample-video]'),
  ].map((video) => {
    const phase = Number(video.dataset.sampleBackdrop);
    const toggle = figure.querySelector<HTMLButtonElement>(
      `[data-sample-video-toggle="${String(phase)}"]`,
    );
    return { phase, video, toggle, isWanted: !reducedMotion };
  });
  if (steps.length === 0) return;

  let current = 0;
  let isOnScreen = false;

  figure.dataset.ready = '';

  const updateToggle = ({ video, toggle }: PhaseVideo): void => {
    if (!toggle) return;
    const isPlaying = !video.paused;
    toggle.dataset.playing = String(isPlaying);
    toggle.setAttribute('aria-label', toggle.dataset[isPlaying ? 'labelPause' : 'labelPlay'] ?? '');
  };

  const syncVideos = (): void => {
    for (const item of videos) {
      const isShown = item.phase === current;
      if (item.toggle) item.toggle.toggleAttribute('data-shown', isShown);
      if (isShown && item.isWanted && isOnScreen) {
        // Sin sonido no lo bloquea el navegador; si aun así falla, queda el póster y el botón.
        item.video.play().catch(() => updateToggle(item));
      } else {
        item.video.pause();
      }
    }
  };

  const render = (index: number): void => {
    current = index;
    for (const step of steps) {
      step.setAttribute('aria-pressed', String(Number(step.dataset.sampleStep) === index));
    }
    for (const panel of panels) {
      panel.dataset.visible = String(Number(panel.dataset.samplePanel) === index);
    }
    for (const backdrop of backdrops) {
      backdrop.dataset.visible = String(Number(backdrop.dataset.sampleBackdrop) === index);
    }
    syncVideos();
  };

  for (const step of steps) {
    step.addEventListener('click', () => {
      // Se anuncia la ficha que elige el visitante.
      if (live) live.setAttribute('aria-live', 'polite');
      render(Number(step.dataset.sampleStep));
    });
  }

  for (const item of videos) {
    const { video, toggle } = item;
    video.addEventListener('play', () => updateToggle(item));
    video.addEventListener('pause', () => updateToggle(item));
    toggle?.addEventListener('click', () => {
      item.isWanted = video.paused;
      if (item.isWanted) video.play().catch(() => updateToggle(item));
      else video.pause();
    });
    updateToggle(item);
  }

  if (videos.length > 0) {
    // Fuera de pantalla, los vídeos se pausan (y no se descargan hasta que hacen falta).
    const observer = new IntersectionObserver((entries) => {
      isOnScreen = entries.some((entry) => entry.isIntersecting);
      syncVideos();
    });
    observer.observe(figure.querySelector('[data-sample-scene]') ?? figure);
  }

  render(0);
}

// Módulo propio: sus constantes no comparten ámbito con los demás scripts.
export {};
