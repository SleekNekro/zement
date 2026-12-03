/**
 * Orden de la carta NCS (sin interfaz): una sola tira del blanco al negro en la que cada color va
 * junto a los que más se le parecen, para que el paso de uno a otro sea gradual (sortGradient). Las
 * distancias se miden en CIELAB, a partir del hex aproximado de cada color.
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

/** Color `#rrggbb` en CIELAB (L*, a*, b*; iluminante D65). */
export function toLab(hex: string): [number, number, number] {
  const [red = 0, green = 0, blue = 0] = [1, 3, 5].map((start) => {
    const value = Number.parseInt(hex.slice(start, start + 2), 16) / 255;
    return value <= 0.040_45 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
  });
  const x = (0.4124 * red + 0.3576 * green + 0.1805 * blue) / 0.950_47;
  const y = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
  const z = (0.0193 * red + 0.1192 * green + 0.9505 * blue) / 1.088_83;
  const f = (t: number): number => (t > 0.008_856 ? Math.cbrt(t) : 7.787 * t + 16 / 116);
  return [116 * f(y) - 16, 500 * (f(x) - f(y)), 200 * (f(y) - f(z))];
}

/**
 * Copia en degradado: empieza en el blanco (`first`) y acaba en el negro (`last`), y en medio cada
 * color va al lado de los más parecidos. Es el camino más corto aproximado por la carta en CIELAB:
 * primero, ir siempre al color más cercano que quede; luego, mejorarlo invirtiendo tramos (2-opt) y
 * moviendo grupos de 1 a 3 colores a su mejor hueco (or-opt) mientras el camino se acorte. Sale
 * siempre el mismo orden para los mismos colores.
 */
export function sortGradient<T extends Swatch>(
  colors: readonly T[],
  first = 'S 0500-N',
  last = 'S 8500-N',
): T[] {
  const count = colors.length;
  if (count < 3) return sortLightToDark(colors);
  const lab = colors.map((color) => toLab(color.hex));
  const distance = (a: number, b: number): number => {
    const [la = 0, aa = 0, ba = 0] = lab[a] ?? [];
    const [lb = 0, ab = 0, bb = 0] = lab[b] ?? [];
    return Math.hypot(la - lb, aa - ab, ba - bb);
  };

  // Extremos: el blanco y el negro de la carta (o, si faltan, el más claro y el más oscuro).
  const byLight = sortLightToDark(colors);
  const startColor = colors.find((color) => color.code === first) ?? byLight[0];
  const endColor = colors.find((color) => color.code === last) ?? byLight.at(-1);
  const start = startColor ? colors.indexOf(startColor) : 0;
  const end = endColor ? colors.indexOf(endColor) : count - 1;

  // 1. Vecino más cercano desde el blanco; el negro, al final.
  const path = [start];
  const left = new Set(colors.map((_, index) => index).filter((i) => i !== start && i !== end));
  while (left.size > 0) {
    const current = path.at(-1) ?? start;
    let best = -1;
    let bestDistance = Number.POSITIVE_INFINITY;
    for (const candidate of left) {
      const value = distance(current, candidate);
      if (value < bestDistance) {
        bestDistance = value;
        best = candidate;
      }
    }
    path.push(best);
    left.delete(best);
  }
  path.push(end);

  const at = (index: number): number => path[index] ?? start;

  // 2. Mejoras con los extremos fijos, hasta que ninguna acorte el camino.
  const EPSILON = 1e-9;
  let improved = true;
  while (improved) {
    improved = false;

    // 2-opt: invertir el tramo i…k si así los empalmes son más cortos.
    for (let i = 1; i < count - 2; i += 1) {
      for (let k = i + 1; k < count - 1; k += 1) {
        const before = distance(at(i - 1), at(i)) + distance(at(k), at(k + 1));
        const after = distance(at(i - 1), at(k)) + distance(at(i), at(k + 1));
        if (after < before - EPSILON) {
          path.splice(i, k - i + 1, ...path.slice(i, k + 1).reverse());
          improved = true;
        }
      }
    }

    // or-opt: sacar un grupo de 1 a 3 colores y ponerlo (al derecho o al revés) donde ahorre más.
    for (let size = 1; size <= 3; size += 1) {
      for (let i = 1; i + size < count; i += 1) {
        const segment = path.slice(i, i + size);
        const head = segment[0] ?? start;
        const tail = segment.at(-1) ?? start;
        const prev = at(i - 1);
        const next = at(i + size);
        const removed = distance(prev, head) + distance(tail, next) - distance(prev, next);
        const rest = [...path.slice(0, i), ...path.slice(i + size)];
        let bestGain = EPSILON;
        let bestMove: { gap: number; reversed: boolean } | undefined;
        for (let gap = 1; gap < rest.length; gap += 1) {
          const a = rest[gap - 1] ?? start;
          const b = rest[gap] ?? end;
          const base = distance(a, b);
          const forward = distance(a, head) + distance(tail, b) - base;
          const backward = distance(a, tail) + distance(head, b) - base;
          if (removed - forward > bestGain) {
            bestGain = removed - forward;
            bestMove = { gap, reversed: false };
          }
          if (removed - backward > bestGain) {
            bestGain = removed - backward;
            bestMove = { gap, reversed: true };
          }
        }
        if (bestMove) {
          const moved = bestMove.reversed ? [...segment].reverse() : segment;
          rest.splice(bestMove.gap, 0, ...moved);
          path.splice(0, path.length, ...rest);
          improved = true;
        }
      }
    }
  }

  return path.map((index) => colors[index]).filter((color): color is T => color !== undefined);
}
