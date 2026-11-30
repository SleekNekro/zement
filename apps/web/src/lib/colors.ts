/**
 * Orden de la carta NCS (sin interfaz): de claro a oscuro, del blanco al negro, según la claridad
 * que se ve en pantalla (del hex aproximado de cada color).
 */

interface Swatch {
  code: string;
  /** Aproximación en pantalla `#rrggbb`. */
  hex: string;
}

/**
 * Ventaja de los neutros («S 0500-N»…) cuando la claridad casi empata: el hex es una aproximación y
 * un crema puede salir una centésima más claro que el blanco, que debe ir primero.
 */
const NEUTRAL_LEAD = 0.01;

/** Claridad percibida (CIE L*, de 0 a 1) de un color `#rrggbb`. */
export function lightness(hex: string): number {
  const [red = 0, green = 0, blue = 0] = [1, 3, 5].map((start) => {
    const value = Number.parseInt(hex.slice(start, start + 2), 16) / 255;
    return value <= 0.039_28 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
  });
  const luminance = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
  return (116 * Math.cbrt(luminance) - 16) / 100;
}

/** Copia ordenada de claro a oscuro: el blanco primero y el negro al final. */
export function sortLightToDark<T extends Swatch>(colors: readonly T[]): T[] {
  const keyed = colors.map((color) => ({
    color,
    key: lightness(color.hex) + (color.code.endsWith('-N') ? NEUTRAL_LEAD : 0),
  }));
  keyed.sort((a, b) => b.key - a.key);
  return keyed.map(({ color }) => color);
}
