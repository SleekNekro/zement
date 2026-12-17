import type { ImageMetadata } from 'astro';
import support from '../assets/provisional/fase-soporte.jpg';
import protection from '../assets/fotos/encimera-microcemento.jpg';

/**
 * Fondo de la muestra del sistema (portada): una foto real por fase. Orden: soporte, preparación,
 * base, acabado y protección. Preparación, base y acabado no llevan foto: llevan vídeo (`phaseVideos`).
 *
 * Protección: foto de banco de imágenes (assets/fotos/README.md). Soporte: mosaico provisional de
 * cuatro soportes de Unsplash (azulejo, terrazo, hormigón y revoco; assets/provisional/README.md),
 * para que se vea que vale casi cualquiera, hasta tener fotos de obra propias.
 */
export const sampleBackdrops: (ImageMetadata | undefined)[] = [
  support,
  undefined,
  undefined,
  undefined,
  protection,
];

/** Vídeo propio de una fase, en `public/videos/`; `phase` es su posición en `sampleBackdrops`. */
export interface PhaseVideo {
  phase: number;
  /** Opcional: si falta, solo se sirve el MP4. */
  webm?: string;
  mp4: string;
  poster: string;
}

/**
 * Vídeos propios de las fases, sin audio, H.264 (MP4) y VP9 (WebM), con su póster:
 * preparación (llana sobre la malla, 1280×720), base (llana sobre la malla, 1024×768) y acabado
 * (llana extendiendo la capa final, 1024×768, solo MP4).
 */
export const phaseVideos: PhaseVideo[] = [
  {
    phase: 1,
    webm: '/videos/fase-preparacion.webm',
    mp4: '/videos/fase-preparacion.mp4',
    poster: '/videos/fase-preparacion.jpg',
  },
  {
    phase: 2,
    webm: '/videos/fase-base.webm',
    mp4: '/videos/fase-base.mp4',
    poster: '/videos/fase-base.jpg',
  },
  {
    phase: 3,
    mp4: '/videos/fase-acabado.mp4',
    poster: '/videos/fase-acabado.jpg',
  },
];

/**
 * Fases sin datos técnicos en la muestra (posición en `sampleBackdrops`). La preparación depende del
 * soporte (Zement Prime, Prime PU 2K, Prime 2K o Seal 2K, según el manual), así que no muestra las
 * cifras de un solo producto; la página del sistema sí las da en la ficha de Zement Prime.
 */
export const phasesWithoutSpecs: number[] = [1];
