/**
 * Fondo que hay detrás de un elemento fijo (botones flotantes: «Volver arriba», asistente), para
 * pasarlo a su versión clara sobre fondos oscuros.
 */

// Luminancia (0–1) de un color calculado: rgb()/rgba() u oklch(); null si es transparente.
const lightness = (color: string): number | null => {
  const n = (color.match(/[\d.]+%?/g) ?? []).map(
    (v) => parseFloat(v) / (v.endsWith('%') ? 100 : 1),
  );
  if (color.startsWith('oklch')) {
    return n.length > 3 && n[3] < 0.5 ? null : n[0];
  }
  if (n.length < 3 || (n.length > 3 && n[3] < 0.5)) {
    return null;
  }
  return (0.2126 * n[0] + 0.7152 * n[1] + 0.0722 * n[2]) / 255;
};

/**
 * ¿Es oscuro el primer color opaco bajo el centro de `target`? Las fotos no cuentan: se mira el
 * bloque que las contiene. `isSkipped` descarta los elementos propios (el botón y sus vecinos).
 */
export const isOnDark = (target: Element, isSkipped: (el: Element) => boolean): boolean => {
  const box = target.getBoundingClientRect();
  for (const el of document.elementsFromPoint(box.left + box.width / 2, box.top + box.height / 2)) {
    if (isSkipped(el)) {
      continue;
    }
    const l = lightness(getComputedStyle(el).backgroundColor);
    if (l !== null) {
      return l < 0.5;
    }
  }
  return false;
};
