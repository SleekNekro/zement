// Fotos de envase de la tienda (images/envases/<clave>--<envase>-<tamaño>.jpg) a partir de fotos
// reales de los envases de Zement con la pegatina de plantilla (images/envases-fotos/<n>.jpg). Solo
// cambian los textos de relleno de la pegatina y el fondo:
//   1. se quita el fondo con Vision de macOS (envase-mask.swift → images/envases-fotos/cut-<n>.png);
//   2. se endereza la pegatina de la foto (plana o curvada sobre el cilindro) y se localizan sus
//      textos de relleno: sección, nombre, subtítulo, descripción y «00 kg»;
//   3. se borran con el color y el grano del papel de la foto y se escriben los del producto en el
//      mismo sitio, con su altura, su tinta y la curva con la que la pegatina abraza el envase
//      (la descripción se deja en blanco: un texto largo no cabe en el recuadro);
//   4. se devuelve a la foto con su perspectiva y el envase se encuadra en 1200 × 1200 sobre blanco.
// El resto de la pegatina (logotipo, zona de seguridad, CE, código de barras) queda como en la foto.
// Los sacos y los rollos aún no tienen foto real y se saltan.
//
// Uso, desde la raíz:  node apps/tienda/catalog/scripts/packaging-photos.mjs [--png] [clave…]
//   --png  guarda además la versión con fondo transparente en images/envases-png/ (no se sube).
//   RAW=1  (variable de entorno) guarda la foto entera sin recortar, para compararla con la original.
// Después, `pnpm tienda:catalog "<carpeta de fichas>"` las sube como fotos de cada formato.
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const CATALOG = fileURLToPath(new URL('..', import.meta.url));
const THEME = fileURLToPath(new URL('../../theme/zement/assets', import.meta.url));
const PHOTOS = join(CATALOG, 'images', 'envases-fotos');
const OUTPUT = join(CATALOG, 'images', 'envases');
const OUTPUT_PNG = join(CATALOG, 'images', 'envases-png');
const MASK_TOOL = fileURLToPath(new URL('./envase-mask.swift', import.meta.url));
const CHROME = process.env.CHROME ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const SIZE = 1200;

// --- Geometría de cada foto ----------------------------------------------------------------------
// Pegatinas en píxeles de la foto original (1500 × 2000): esquinas q = [TL, TR, BR, BL];
// arc = grados de cilindro que abarca la pegatina (0 = plana); sag = cuánto baja el centro de sus
// líneas horizontales (curva del cilindro visto desde arriba); template = plantilla de textos;
// clipX = no pintar a la izquierda de esa x (lata de detrás, tapada por la de delante).
const BUCKET_L = {
  photo: 8,
  labels: [
    {
      q: [
        [520, 866],
        [932, 866],
        [930, 1152],
        [520, 1156],
      ],
      arc: 40,
      sag: 8,
      template: 'H',
    },
  ],
};
const BUCKET_M = {
  photo: 9,
  labels: [
    {
      q: [
        [423, 936],
        [1080, 940],
        [1078, 1432],
        [423, 1442],
      ],
      arc: 60,
      sag: 16,
      template: 'H',
    },
  ],
};
const JERRYCAN = {
  photo: 7,
  labels: [
    {
      q: [
        [436, 801],
        [914, 820],
        [905, 1500],
        [466, 1478],
      ],
      arc: 0,
      template: 'V',
    },
  ],
};
const BOTTLE = {
  photo: 5,
  labels: [
    {
      q: [
        [520, 1064],
        [832, 1050],
        [832, 1530],
        [520, 1534],
      ],
      arc: 110,
      sag: 18,
      template: 'S',
    },
  ],
};
const TIN = {
  photo: 6,
  labels: [
    {
      q: [
        [396, 1091],
        [1002, 1091],
        [1002, 1520],
        [396, 1520],
      ],
      arc: 0,
      template: 'H',
    },
  ],
};
const KIT_BUCKET = {
  photo: 4,
  labels: [
    {
      q: [
        [430, 866],
        [882, 868],
        [880, 1186],
        [430, 1182],
      ],
      arc: 40,
      sag: 8,
      part: 'A',
      template: 'H',
    },
    {
      q: [
        [945, 1134],
        [1256, 1150],
        [1252, 1640],
        [943, 1652],
      ],
      arc: 120,
      sag: 20,
      part: 'B',
      template: 'B',
    },
  ],
};
const KIT_TINS = {
  photo: 10,
  // El recorte automático se come las esquinas de abajo de las latas (metal claro sobre suelo claro):
  // se completa con el contorno de cada lata medido en la foto.
  keep: [
    [
      [133, 935],
      [978, 918],
      [992, 1000],
      [992, 1700],
      [976, 1745],
      [942, 1768],
      [840, 1766],
      [200, 1702],
      [182, 1672],
      [174, 1600],
      [138, 950],
    ],
    [
      [910, 838],
      [1365, 826],
      [1356, 1510],
      [1346, 1535],
      [1320, 1547],
      [990, 1528],
      [990, 900],
    ],
  ],
  labels: [
    {
      q: [
        [966, 940],
        [1314, 946],
        [1312, 1194],
        [966, 1190],
      ],
      arc: 0,
      part: 'B',
      clipX: 974,
      // La lata de delante tapa el principio de la pegatina: el texto empieza donde se ve (con el logotipo).
      left: 0.075,
      template: 'H',
    },
    {
      q: [
        [198, 1048],
        [838, 1053],
        [838, 1512],
        [198, 1504],
      ],
      arc: 0,
      part: 'A',
      template: 'H',
    },
  ],
};

/** Categorías cuyos kits van en dos latas (imprimaciones 2K y piscinas); el resto, cubo y botella. */
const TIN_KITS = new Set([
  'imprimaciones-epoxidicas',
  'imprimaciones-poliuretanicas',
  'piscinas',
  'proteccion',
]);

/** Foto de un formato, o null si su envase aún no tiene foto real. */
function photoOf(entry, format) {
  const amount = parseFloat(format.size.replace(',', '.'));
  switch (format.container) {
    case 'cubo':
      return amount >= 12 ? BUCKET_L : BUCKET_M;
    case 'garrafa':
      return JERRYCAN;
    case 'kit':
      return TIN_KITS.has(entry.category) ? KIT_TINS : KIT_BUCKET;
    case 'bote':
      // Botella: imprimación de 1 kg y pigmentos. Los botes de los metálicos, en el cubo chato.
      return /^(zement-prime|zement-color-lab)$/.test(entry.key) ? BOTTLE : BUCKET_M;
    case 'lata':
      return TIN;
    default:
      return null;
  }
}

// Dune 2K (lata de 5 kg) y Dune 3K (kit A + B de 6,5 kg): la foto sigue la ficha técnica, pero la
// tarifa los vende como «Kit de 20 kg». Hasta aclararlo, su pegatina no lleva tamaño.
const PHOTO_OVERRIDES = {
  'zement-dune': { photo: TIN, size: '' },
  'zement-dune-3k': { photo: KIT_TINS, size: '' },
};

/** Tamaño de cada componente: «14+1 kg» → A 14 kg, B 1 kg; «20 kg» → el kit entero en A. */
function sizesOf(format, part, override) {
  if (override) return { size: override, component: part ? `Componente ${part}` : '' };
  if (!part) return { size: format.size, component: '' };
  const [amount, unit = ''] = format.size.split(/\s+/);
  const parts = amount.split('+');
  if (parts.length === 2) {
    return { size: `${parts[part === 'A' ? 0 : 1]} ${unit}`, component: `Componente ${part}` };
  }
  return part === 'A'
    ? { size: format.size, component: 'Componente A' }
    : { size: '', component: 'Componente B' };
}

// --- Datos ---------------------------------------------------------------------------------------

const catalog = JSON.parse(readFileSync(join(CATALOG, 'catalog.json'), 'utf8'));
const commerce = JSON.parse(readFileSync(join(CATALOG, 'commerce.json'), 'utf8'));
const categories = Object.fromEntries(catalog.categories.map((c) => [c.key, c]));

/** Subtítulo de la pegatina de los productos que aún no tienen ficha técnica. */
const LABEL_SUBTITLES = {
  'zement-latex-pro': 'Resina lista al uso',
};

function productData(entry) {
  const file = join(CATALOG, 'products', `${entry.key}.json`);
  const sheet = existsSync(file) ? JSON.parse(readFileSync(file, 'utf8')).languages.es : {};
  const category = categories[entry.category];
  const parent = category.parent ? categories[category.parent] : null;
  const name = typeof entry.name === 'string' ? entry.name : (entry.name?.es ?? sheet.name);
  return {
    name: name ?? entry.key,
    // Sin ficha técnica, el subtítulo de la pegatina sale de LABEL_SUBTITLES.
    subtitle: sheet.subtitle ?? LABEL_SUBTITLES[entry.key] ?? '',
    family: (parent ?? category).name.es,
    range: parent ? category.name.es : '',
    // Dune 2K: su frase de venta habla de arena y su ficha de resina (pendiente de aclarar).
    pitch: entry.key === 'zement-dune' ? '' : (commerce.pitch?.[entry.key]?.es ?? ''),
  };
}

const packagingFile = (key, format) =>
  `${key}--${format.container}-${format.size
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')}`;

// --- Textos de la pegatina ------------------------------------------------------------------------
// La pegatina original se conserva entera (logotipo, pictogramas, CE, código de barras, franja azul):
// solo se cambian sus textos de relleno. Para cada uno, la plantilla da la zona (fracciones de la
// pegatina enderezada: u a lo ancho, v a lo alto) donde se busca la tinta del texto original; se
// borran solo esos píxeles con el color del papel y el texto nuevo se escribe en el mismo sitio, a la
// misma altura y con el mismo color de tinta.
//   section «SECCIÓN · COMPONENTE»   name «NOMBRE DEL PRODUCTO»   subtitle «SUBTÍTULO / TIPO…»
//   text «Breve descripción…»        size «00 kg» (alineado a la derecha)
const TEMPLATES = {
  // bands: zona [u0, u1, v0, v1] donde se buscan, de arriba abajo, las líneas de texto (logotipo,
  // sección, nombre, subtítulo y descripción), solo en su arranque por la izquierda para que las
  // líneas algo inclinadas no se junten; size: zona [u0, v0, u1, v1] del «00 kg»; curve: en
  // las botellas, el texto nuevo va recto sobre la pegatina y solo sigue la curva del envase.
  H: { bands: [0.03, 0.36, 0.02, 0.42], size: [0.7, 0.01, 0.99, 0.2] },
  V: { bands: [0.03, 0.36, 0.02, 0.3], size: [0.65, 0.01, 0.97, 0.12] },
  B: { bands: [0.03, 0.36, 0.02, 0.3], size: [0.75, 0.03, 1, 0.1], curve: true },
  S: { bands: [0.03, 0.36, 0.02, 0.36], size: null, curve: true },
};

/** Letra de cada texto (Archivo, como la plantilla): peso, anchura, espaciado y si va en mayúsculas. */
const STYLES = {
  section: { weight: 650, stretch: 'normal', spacing: 0.18, caps: true },
  name: { weight: 700, stretch: 'semi-expanded', spacing: 0.01, caps: true },
  subtitle: { weight: 600, stretch: 'normal', spacing: 0.12, caps: true },
  text: {
    weight: 400,
    stretch: 'normal',
    spacing: 0,
    caps: false,
    sample: 'Breve descripción del producto y de su uso.',
  },
  size: { weight: 300, stretch: 'normal', spacing: 0, caps: false },
};

const FONT = `file://${join(THEME, 'css', 'fonts', 'archivo-latin-wdth-normal.woff2')}`;

// --- Montaje en la foto (se ejecuta en Chrome) ---------------------------------------------------

function composePage(spec) {
  return `<!doctype html><html><head><meta charset="utf-8"><style>*{margin:0} html,body{width:${spec.raw ? 1500 : SIZE}px;height:${spec.raw ? 2000 : SIZE}px;overflow:hidden;background:transparent}
@font-face { font-family: Archivo; font-weight: 100 900; font-stretch: 62% 125%; src: url('${FONT}') format('woff2-variations'); }</style></head>
<body><canvas id="c" width="${SIZE}" height="${SIZE}"></canvas><script>
const spec = ${JSON.stringify(spec)};
(${compose.toString()})(spec);
</script></body></html>`;
}

async function compose(spec) {
  const load = (src) =>
    new Promise((resolve) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.src = src;
    });
  const lerp = (a, b, t) => [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t];

  const [photo, cut] = await Promise.all([load(spec.photo), load(spec.cut)]);
  const W = photo.width;
  const H = photo.height;
  const work = document.createElement('canvas');
  work.width = W;
  work.height = H;
  const w = work.getContext('2d', { willReadFrequently: true });
  w.drawImage(photo, 0, 0);
  const grain = () => (Math.random() + Math.random() + Math.random() - 1.5) * 2;

  await document.fonts.load('700 40px Archivo');
  const source = w.getImageData(0, 0, W, H).data;
  const photoAt = (x, y, ch) => {
    const x0 = Math.max(0, Math.min(W - 2, Math.floor(x)));
    const y0 = Math.max(0, Math.min(H - 2, Math.floor(y)));
    const fx = x - x0;
    const fy = y - y0;
    const i = (y0 * W + x0) * 4 + ch;
    const row = W * 4;
    return (
      (source[i] * (1 - fx) + source[i + 4] * fx) * (1 - fy) +
      (source[i + row] * (1 - fx) + source[i + row + 4] * fx) * fy
    );
  };

  for (const label of spec.labels) {
    // Hasta dos pasadas: si el nombre sale inclinado, se endereza la geometría y se repite.
    for (let attempt = 0; attempt < 3; attempt++) {
      const [TL, TR, BR, BL] = label.q;
      const arc = (label.arc * Math.PI) / 180;
      const half = Math.sin(arc / 2);
      const sag = arc ? (label.sag ?? 0) : 0;
      const depth = 1 - Math.cos(arc / 2);
      const pw =
        (Math.hypot(TR[0] - TL[0], TR[1] - TL[1]) + Math.hypot(BR[0] - BL[0], BR[1] - BL[1])) / 2;
      const ph =
        (Math.hypot(BL[0] - TL[0], BL[1] - TL[1]) + Math.hypot(BR[0] - TR[0], BR[1] - TR[1])) / 2;

      // Curva del cilindro visto un poco desde arriba: las líneas horizontales de la pegatina bajan
      // en el centro («sonrisa») sag píxeles respecto a los bordes.
      const bend = (su) => {
        if (!sag) return [0, 0];
        const q = (su - 0.5) * 2 * half;
        const root = Math.sqrt(Math.max(1e-6, 1 - q * q));
        return [(sag * (root - Math.cos(arc / 2))) / depth, (sag * (-q / root) * 2 * half) / depth];
      };
      // Pegatina enderezada (u, v) → punto de la foto, y su inversa (Newton).
      const screenU = (u) => (arc ? 0.5 + Math.sin((u - 0.5) * arc) / (2 * half) : u);
      const forward = (u, v) => {
        const su = screenU(u);
        const P = lerp(lerp(TL, TR, su), lerp(BL, BR, su), v);
        return [P[0], P[1] + bend(su)[0]];
      };
      const inverse = (px, py) => {
        let su = 0.5;
        let v = 0.5;
        for (let it = 0; it < 10; it++) {
          const top = lerp(TL, TR, su);
          const bottom = lerp(BL, BR, su);
          const P = lerp(top, bottom, v);
          const [drop, slope] = bend(su);
          const dS = [
            (TR[0] - TL[0]) * (1 - v) + (BR[0] - BL[0]) * v,
            (TR[1] - TL[1]) * (1 - v) + (BR[1] - BL[1]) * v + slope,
          ];
          const dV = [bottom[0] - top[0], bottom[1] - top[1]];
          const ex = px - P[0];
          const ey = py - P[1] - drop;
          const det = dS[0] * dV[1] - dS[1] * dV[0];
          su = Math.min(1.2, Math.max(-0.2, su + (ex * dV[1] - ey * dV[0]) / det));
          v += (dS[0] * ey - dS[1] * ex) / det;
        }
        const u = arc
          ? Math.asin(Math.max(-1, Math.min(1, (su - 0.5) * 2 * half))) / arc + 0.5
          : su;
        return [u, v];
      };

      // 1. Pegatina enderezada, a la resolución de la foto.
      const iw = Math.round(arc ? (pw * arc) / (2 * half) : pw);
      const ih = Math.round(ph);
      const flat = [0, 1, 2].map(() => new Float32Array(iw * ih));
      for (let y = 0; y < ih; y++) {
        for (let x = 0; x < iw; x++) {
          const [X, Y] = forward((x + 0.5) / iw, (y + 0.5) / ih);
          for (let ch = 0; ch < 3; ch++) flat[ch][y * iw + x] = photoAt(X - 0.5, Y - 0.5, ch);
        }
      }

      // 2. Papel bajo la tinta: filtro de máximo pequeño (el papel entre letras) y suavizado.
      const luma = new Float32Array(iw * ih);
      for (let i = 0; i < iw * ih; i++) {
        luma[i] = 0.3 * flat[0][i] + 0.59 * flat[1][i] + 0.11 * flat[2][i];
      }
      const pass = (input, horizontal, radius, op) => {
        const result = new Float32Array(iw * ih);
        const n = horizontal ? iw : ih;
        const lines = horizontal ? ih : iw;
        for (let line = 0; line < lines; line++) {
          const at = (k) => (horizontal ? line * iw + k : k * iw + line);
          if (op === 'max') {
            for (let k = 0; k < n; k++) {
              let m = 0;
              for (let j = Math.max(0, k - radius); j <= Math.min(n - 1, k + radius); j++) {
                m = Math.max(m, input[at(j)]);
              }
              result[at(k)] = m;
            }
          } else {
            const prefix = new Float32Array(n + 1);
            for (let k = 0; k < n; k++) prefix[k + 1] = prefix[k] + input[at(k)];
            for (let k = 0; k < n; k++) {
              const a = Math.max(0, k - radius);
              const b = Math.min(n, k + radius + 1);
              result[at(k)] = (prefix[b] - prefix[a]) / (b - a);
            }
          }
        }
        return result;
      };
      const paperRadius = Math.max(6, Math.round(ih * 0.035));
      const blur = (input, radius) => {
        let map = input;
        for (let k = 0; k < 2; k++) {
          map = pass(pass(map, true, radius, 'blur'), false, radius, 'blur');
        }
        return map;
      };
      // Envolvente clara (para saber qué es tinta) y, para el color del papel, la media de los
      // píxeles que no son tinta alrededor (sin el sesgo hacia arriba de un máximo).
      const paperLuma = blur(
        pass(pass(luma, true, paperRadius, 'max'), false, paperRadius, 'max'),
        paperRadius,
      );
      const clean = new Float32Array(iw * ih);
      for (let i = 0; i < iw * ih; i++) clean[i] = luma[i] > paperLuma[i] * 0.86 ? 1 : 0;
      const wide = Math.round(paperRadius * 1.6);
      const weight = blur(clean, wide);
      const paper = flat.map((channel) => {
        const masked = new Float32Array(iw * ih);
        for (let i = 0; i < iw * ih; i++) masked[i] = channel[i] * clean[i];
        const sum = blur(masked, wide);
        return sum.map((value, i) => (weight[i] > 1e-3 ? value / weight[i] : channel[i]));
      });
      const paperMean = new Float32Array(iw * ih);
      for (let i = 0; i < iw * ih; i++) {
        paperMean[i] = 0.3 * paper[0][i] + 0.59 * paper[1][i] + 0.11 * paper[2][i];
      }
      // Grano del papel en la foto (desviación de los píxeles limpios respecto a su media).
      let grainSum = 0;
      let grainCount = 0;
      for (let i = 0; i < iw * ih; i += 3) {
        if (clean[i]) {
          grainSum += (luma[i] - paperMean[i]) ** 2;
          grainCount++;
        }
      }
      const grainSigma = Math.min(6, Math.sqrt(grainSum / Math.max(1, grainCount)));

      // 3. Cada texto: tinta original (caja, color), se borra y se escribe el nuevo encima.
      const result = flat.map((channel) => Float32Array.from(channel));
      const changed = new Float32Array(iw * ih);
      const text = document.createElement('canvas');
      text.width = iw;
      text.height = ih;
      const tc = text.getContext('2d', { willReadFrequently: true });
      const template = spec.templates[label.template];
      const isInk = (i) => luma[i] < paperLuma[i] * 0.8;
      const boxes = {};
      let logoBox = null;
      // «00 kg»: la tinta de su zona.
      if (template.size) {
        const [u0, v0, u1, v1] = template.size;
        let x0 = iw,
          y0 = ih,
          x1 = -1,
          y1 = -1;
        for (let y = Math.floor(v0 * ih); y <= Math.min(ih - 1, v1 * ih); y++) {
          for (let x = Math.floor(u0 * iw); x <= Math.min(iw - 1, u1 * iw); x++) {
            if (isInk(y * iw + x)) {
              x0 = Math.min(x0, x);
              x1 = Math.max(x1, x);
              y0 = Math.min(y0, y);
              y1 = Math.max(y1, y);
            }
          }
        }
        if (x1 >= 0) boxes.size = [x0, y0, x1, y1];
      }
      // Líneas de texto: tramos de filas con tinta (las líneas finas del recuadro se descartan).
      {
        const [bandU0, u1, v0, v1] = template.bands;
        const u0 = label.left ? 0 : bandU0;
        const bx0 = Math.floor(u0 * iw);
        const bx1 = Math.min(iw - 1, Math.floor(u1 * iw));
        const counts = new Int32Array(ih);
        for (let y = Math.floor(v0 * ih); y <= Math.min(ih - 1, v1 * ih); y++) {
          for (let x = bx0; x <= bx1; x++) if (isInk(y * iw + x)) counts[y]++;
        }
        const runs = [];
        let start = -1;
        let gap = 0;
        for (let y = Math.floor(v0 * ih); y <= Math.min(ih - 1, v1 * ih); y++) {
          if (counts[y] >= 2) {
            if (start < 0) start = y;
            gap = 0;
          } else if (start >= 0 && ++gap > 1) {
            runs.push([start, y - gap]);
            start = -1;
            gap = 0;
          }
        }
        if (start >= 0) runs.push([start, Math.min(ih - 1, Math.floor(v1 * ih))]);
        // Líneas muy juntas (pegatinas pequeñas o algo inclinadas): se separan por el valle de tinta.
        const split = [];
        for (const [a, b] of runs) {
          let peak = 0;
          for (let y = a; y <= b; y++) peak = Math.max(peak, counts[y]);
          let from = a;
          for (let y = a + 3; y <= b - 3; y++) {
            const valley =
              counts[y] <= peak * 0.12 && counts[y] <= counts[y - 1] && counts[y] <= counts[y + 1];
            if (valley && y - from >= 3) {
              split.push([from, y - 1]);
              from = y + 1;
            }
          }
          split.push([from, b]);
        }
        runs.length = 0;
        runs.push(...split);
        const bands = runs.filter(([a, b]) => b - a >= 3);
        if (bands[0]) {
          let lx0 = iw;
          let lx1 = -1;
          for (let y = bands[0][0]; y <= bands[0][1]; y++) {
            for (let x = Math.floor(0.02 * iw); x < Math.floor(0.6 * iw); x++) {
              if (isInk(y * iw + x)) {
                lx0 = Math.min(lx0, x);
                lx1 = Math.max(lx1, x);
              }
            }
          }
          if (lx1 >= 0) {
            // Las últimas filas con poca tinta (tildes de la sección pegada) no son logotipo.
            const rowInk = (y) => {
              let c = 0;
              for (let x = lx0; x <= lx1; x++) if (isInk(y * iw + x)) c++;
              return c;
            };
            let peak = 0;
            for (let y = bands[0][0]; y <= bands[0][1]; y++) peak = Math.max(peak, rowInk(y));
            let bottom = bands[0][1];
            while (bottom > bands[0][0] && rowInk(bottom) < peak * 0.15) bottom--;
            logoBox = [lx0, bands[0][0], lx1, bottom];
          }
        }
        // La primera línea es el logotipo; el nombre, la más alta de las siguientes; la sección va
        // justo encima y el subtítulo y la descripción, debajo.
        const rest = bands.slice(1);
        let nameIndex = -1;
        rest.forEach((run, k) => {
          if (nameIndex < 0 || run[1] - run[0] > rest[nameIndex][1] - rest[nameIndex][0]) {
            nameIndex = k;
          }
        });
        const order =
          nameIndex < 0
            ? {}
            : {
                section: rest[nameIndex - 1],
                name: rest[nameIndex],
                subtitle: rest[nameIndex + 1],
              };
        if (order.subtitle) {
          const subtitleHeight = order.subtitle[1] - order.subtitle[0];
          order.text = rest
            .slice(nameIndex + 2)
            .find(([a, b]) => b - a >= Math.max(5, subtitleHeight * 0.85));
        }
        // Sin línea propia, la sección va pegada al logotipo: es la parte de abajo de esa línea.
        if (order.name && !order.section && order.subtitle) {
          const subtitleHeight = order.subtitle[1] - order.subtitle[0];
          order.section = [bands[0][1] - subtitleHeight, bands[0][1], true];
        }
        // Sección y subtítulo van con la misma letra: si la sección sale más alta, lleva pegado el
        // logotipo y se queda solo con su parte de abajo.
        if (order.section && order.subtitle) {
          const subtitleHeight = order.subtitle[1] - order.subtitle[0];
          if (order.section[1] - order.section[0] > subtitleHeight * 1.6) {
            order.section = [order.section[1] - subtitleHeight, order.section[1], true];
          }
        }
        // Si la sección iba pegada al logotipo, el logotipo acaba justo encima de ella.
        if (logoBox && order.section?.[2]) {
          logoBox[3] = Math.min(logoBox[3], order.section[0] - 2);
          logoBox[4] = 0;
        }
        const sizeBox = boxes.size;
        for (const [key, run] of Object.entries(order)) {
          if (!run) continue;
          // Columnas con tinta en esas filas, agrupadas; fuera los trazos sueltos de los extremos
          // (líneas del recuadro) y el «00 kg».
          const cols = [];
          for (let x = Math.floor(0.02 * iw); x < Math.floor(0.98 * iw); x++) {
            if (sizeBox && x >= sizeBox[0] - 4 && run[0] <= sizeBox[3]) continue;
            // La descripción puede bajar hacia los lados (curva): se mira también por debajo.
            const last = key === 'text' ? Math.min(ih - 1, run[1] + (run[1] - run[0]) * 2) : run[1];
            let count = 0;
            for (let y = run[0]; y <= last; y++) if (isInk(y * iw + x)) count++;
            if (count) cols.push(x);
          }
          if (!cols.length) continue;
          const groups = [[cols[0], cols[0]]];
          for (const x of cols.slice(1)) {
            const last = groups[groups.length - 1];
            if (x - last[1] <= Math.max(14, iw * 0.03)) last[1] = x;
            else groups.push([x, x]);
          }
          const kept = groups.filter(([a, b]) => b - a >= 4);
          if (!kept.length) continue;
          let y0 = run[0];
          const y1 = run[1];
          // Mayúsculas: sin tildes (filas de arriba con poca tinta) para medir la altura de la letra.
          if (key !== 'text') {
            const counts = [];
            for (let y = y0; y <= y1; y++) {
              let count = 0;
              for (let x = kept[0][0]; x <= kept[kept.length - 1][1]; x++) {
                if (isInk(y * iw + x)) count++;
              }
              counts.push(count);
            }
            const peak = Math.max(...counts);
            while (y0 < y1 && counts[y0 - run[0]] < peak * 0.18) y0++;
          }
          boxes[key] = [
            kept[0][0],
            y0,
            kept[kept.length - 1][1],
            y1,
            run[2] ? y0 - Math.round((y1 - y0) * 0.7) : run[0],
          ];
        }
      }

      // Inclinación del nombre (centro de la tinta por tramos a lo largo de la línea).
      if (boxes.name && attempt < 2 && !template.curve) {
        const [nx0, , , ny1, ny0] = boxes.name;
        const h = ny1 - ny0;
        const ya = Math.max(0, ny0 - Math.round(h * 0.6));
        const yb = Math.min(ih - 1, ny1 + Math.round(h * 0.6));
        const inkIn = (x) => {
          for (let y = ya; y <= yb; y++) if (isInk(y * iw + x)) return true;
          return false;
        };
        let xEnd = nx0;
        for (let x = nx0, miss = 0; x < Math.floor(0.97 * iw) && miss < 30; x++) {
          if (inkIn(x)) {
            xEnd = x;
            miss = 0;
          } else miss++;
        }
        const points = [];
        const chunks = 8;
        for (let k = 0; k < chunks; k++) {
          const c0 = Math.round(nx0 + ((xEnd - nx0) * k) / chunks);
          const c1 = Math.round(nx0 + ((xEnd - nx0) * (k + 1)) / chunks);
          let sy = 0;
          let n = 0;
          for (let x = c0; x < c1; x++) {
            for (let y = ya; y <= yb; y++) {
              if (isInk(y * iw + x)) {
                sy += y;
                n++;
              }
            }
          }
          if (n > 4) points.push([(c0 + c1) / 2, sy / n]);
        }
        if (points.length >= 4) {
          const mx = points.reduce((t, p) => t + p[0], 0) / points.length;
          const my = points.reduce((t, p) => t + p[1], 0) / points.length;
          const slope =
            points.reduce((t, p) => t + (p[0] - mx) * (p[1] - my), 0) /
            points.reduce((t, p) => t + (p[0] - mx) ** 2, 0);
          if (Math.abs(slope * (xEnd - nx0)) > 2.5) {
            const shift = slope * iw;
            label.q = [TL, [TR[0], TR[1] + shift], [BR[0], BR[1] + shift], BL];
            continue;
          }
        }
      }

      // Primero se borra todo y después se escribe, para que un borrado no corte un texto nuevo.
      for (const phase of ['erase', 'draw']) {
        for (const key of ['section', 'name', 'subtitle', 'text', 'size']) {
          const box = boxes[key];
          if (!box) continue;
          const value = label.values[key];
          const style = spec.styles[key];
          const [bx0, by0, bx1, by1] = box;
          const eraseTop = box[4] ?? by0;
          const overlapsSize = boxes.size && by0 <= boxes.size[3] + 2 && key !== 'size';
          const rx1 =
            key === 'size' ? bx1 : Math.floor(overlapsSize ? boxes.size[0] - iw * 0.03 : 0.93 * iw);

          // Color de la tinta: media de los píxeles más oscuros del texto original.
          const ink = [0, 0, 0];
          let inkCount = 0;
          for (let y = by0; y <= by1; y++) {
            for (let x = bx0; x <= bx1; x++) {
              const i = y * iw + x;
              if (luma[i] < paperLuma[i] * 0.6) {
                for (let ch = 0; ch < 3; ch++) ink[ch] += flat[ch][i];
                inkCount++;
              }
            }
          }
          if (inkCount) for (let ch = 0; ch < 3; ch++) ink[ch] /= inkCount;
          else {
            for (let ch = 0; ch < 3; ch++) {
              ink[ch] = flat[ch][Math.round((by0 + by1) / 2) * iw + bx0];
            }
          }

          // Borrar: toda la caja del texto (tinta y el halo claro que deja el enfoque de la cámara) pasa a
          // papel, con el grano de la foto y el borde fundido.
          const pad = 3;
          if (phase === 'erase') {
            const ex0 = Math.max(0, bx0 - pad);
            const ex1 = Math.min(iw - 1, bx1 + pad);
            const ey0 = Math.max(0, eraseTop - (key === 'text' || key === 'section' ? 1 : pad));
            const ey1 = Math.min(ih - 1, by1 + (template.curve && key === 'subtitle' ? 1 : pad));
            // El logotipo no se toca (la sección puede ir pegada a él), tampoco su borde suave.
            const isLogo = (x, y, i) =>
              logoBox &&
              x >= logoBox[0] - 2 &&
              x <= logoBox[2] + 2 &&
              y <= logoBox[3] + (logoBox[4] ?? 3) &&
              luma[i] < paperMean[i] * 0.97 &&
              nearLogoInk(x, y);
            // Borde suave del logotipo: solo los píxeles junto a su tinta (no los de la sección).
            function nearLogoInk(x, y) {
              for (let dy = -2; dy <= 2; dy++) {
                for (let dx = -2; dx <= 2; dx++) {
                  const yy = y + dy;
                  const xx = x + dx;
                  if (yy < logoBox[1] || yy > logoBox[3] || xx < 0 || xx >= iw) continue;
                  if (isInk(yy * iw + xx)) return true;
                }
              }
              return false;
            }
            const paint = (i, amount) => {
              const noise = grainSigma * (Math.random() + Math.random() + Math.random() - 1.5) * 2;
              for (let ch = 0; ch < 3; ch++) {
                result[ch][i] = result[ch][i] * (1 - amount) + (paper[ch][i] + noise) * amount;
              }
              changed[i] = Math.max(changed[i], amount);
            };
            // La caja del texto entera pasa a papel (tinta y halo del enfoque), con el borde fundido.
            for (let y = Math.max(0, ey0 - 2); y <= Math.min(ih - 1, ey1 + 2); y++) {
              for (let x = Math.max(0, ex0 - 2); x <= Math.min(iw - 1, ex1 + 2); x++) {
                const i = y * iw + x;
                if (isLogo(x, y, i)) continue;
                const inside = Math.min(x - ex0, ex1 - x, y - ey0, ey1 - y);
                const fade = Math.min(1, Math.max(0, (inside + 2) / 3));
                if (fade > 0) paint(i, fade);
              }
            }
            // Botellas: el texto original se curva fuera de su caja; por encima y por debajo se
            // borra solo la tinta, sin tocar las rayas largas (el recuadro de la descripción).
            if (template.curve) {
              const extra = Math.round((by1 - by0) * 1.8);
              // Raya del recuadro: fila con mucha tinta pero sin tinta 3 filas arriba ni abajo
              // (una línea de texto ocupa varias filas seguidas).
              const inkRow = (yy) => {
                if (yy < 0 || yy >= ih) return 0;
                let count = 0;
                for (let x = ex0; x <= ex1; x++) if (isInk(yy * iw + x)) count++;
                return count;
              };
              const isRule = (y) => {
                const count = inkRow(y);
                return (
                  count > (ex1 - ex0) * 0.35 &&
                  inkRow(y - 3) < count * 0.8 &&
                  inkRow(y + 3) < count * 0.8
                );
              };
              for (let y = Math.max(0, ey0 - extra); y <= Math.min(ih - 1, ey1 + extra); y++) {
                if (y >= ey0 && y <= ey1) continue;
                if (isRule(y) || (y > 0 && isRule(y - 1)) || (y < ih - 1 && isRule(y + 1))) {
                  continue;
                }
                for (let x = ex0; x <= ex1; x++) {
                  const i = y * iw + x;
                  if (isLogo(x, y, i)) continue;
                  const darkness = Math.min(
                    1,
                    Math.max(0, (paperMean[i] - 3 - luma[i]) / (paperMean[i] * 0.08)),
                  );
                  if (darkness > 0) paint(i, darkness);
                }
              }
            }
            continue;
          }
          if (!value) continue;

          // Escribir el texto nuevo con la altura de la caja original.
          tc.clearRect(0, 0, iw, ih);
          tc.fillStyle = '#fff';
          tc.textBaseline = 'alphabetic';
          tc.fontStretch = style.stretch;
          // Altura de la letra por tramos (mediana): una línea algo inclinada no la agranda. De paso,
          // la línea del texto original (pie de las letras, o su centro en minúsculas) en cada tramo.
          const capOf = (b, useCenter = false) => {
            const heights = [];
            const points = [];
            const step = Math.max(8, (b[2] - b[0]) / 8);
            for (let c = b[0]; c < b[2]; c += step) {
              let top = -1;
              let bottom = -1;
              for (let y = b[1]; y <= b[3]; y++) {
                for (let x = Math.floor(c); x < Math.min(b[2], c + step); x++) {
                  if (isInk(y * iw + x)) {
                    if (top < 0) top = y;
                    bottom = y;
                  }
                }
              }
              if (top >= 0) {
                heights.push(bottom - top + 1);
                points.push([c + step / 2, useCenter ? (top + bottom) / 2 : bottom + 0.5]);
              }
            }
            const sorted = [...heights].sort((a, b2) => a - b2);
            return {
              height: sorted.length ? sorted[Math.floor(sorted.length / 2)] : b[3] - b[1] + 1,
              points,
            };
          };
          // Curva (parábola) por esos puntos; fuera de ellos sigue recta con la última pendiente.
          const curveOf = (points, fallback, beyond = null) => {
            if (points.length < 2) return { y: () => fallback, slope: () => 0 };
            const n = points.length;
            const mx = points.reduce((t, p) => t + p[0], 0) / n;
            const xs = points.map((p) => p[0] - mx);
            const ys = points.map((p) => p[1]);
            const sums = [0, 0, 0, 0, 0];
            const rhs = [0, 0, 0];
            xs.forEach((x, k) => {
              for (let e = 0; e <= 4; e++) sums[e] += x ** e;
              for (let e = 0; e <= 2; e++) rhs[e] += ys[k] * x ** e;
            });
            let coef;
            if (n >= 4) {
              const m = [
                [sums[0], sums[1], sums[2]],
                [sums[1], sums[2], sums[3]],
                [sums[2], sums[3], sums[4]],
              ];
              const det = (a) =>
                a[0][0] * (a[1][1] * a[2][2] - a[1][2] * a[2][1]) -
                a[0][1] * (a[1][0] * a[2][2] - a[1][2] * a[2][0]) +
                a[0][2] * (a[1][0] * a[2][1] - a[1][1] * a[2][0]);
              const d = det(m);
              coef = [0, 1, 2].map(
                (col) => det(m.map((row, r) => row.map((v, c2) => (c2 === col ? rhs[r] : v)))) / d,
              );
            } else {
              const slope = (n * rhs[1] - sums[1] * rhs[0]) / (n * sums[2] - sums[1] ** 2);
              coef = [(rhs[0] - slope * sums[1]) / n, slope, 0];
            }
            const lo = Math.min(...xs);
            const hi = Math.max(...xs);
            const f = (x) => coef[0] + coef[1] * x + coef[2] * x * x;
            const df = (x) => coef[1] + 2 * coef[2] * x;
            // Fuera de los puntos medidos sigue la forma de otra curva (la del nombre) o, si no la
            // hay, recta con la última pendiente.
            return {
              y: (X) => {
                const x = X - mx;
                const c = Math.min(hi, Math.max(lo, x));
                if (beyond && c !== x) return f(c) + beyond.y(X) - beyond.y(c + mx);
                return f(c) + df(c) * (x - c);
              },
              slope: (X) => {
                const x = X - mx;
                const c = Math.min(hi, Math.max(lo, x));
                return beyond && c !== x ? beyond.slope(X) : df(c);
              },
            };
          };
          const cap = capOf(box, !style.caps);
          // Sección y subtítulo llevan la misma letra en la plantilla.
          // Sección y subtítulo: misma letra, y en la plantilla no pasan de un 40 % de la del nombre.
          const nameCap = boxes.name ? capOf(boxes.name).height : Infinity;
          const boxHeight =
            key === 'section' || key === 'subtitle'
              ? Math.min(
                  cap.height,
                  key === 'section' && boxes.subtitle ? capOf(boxes.subtitle).height : Infinity,
                  nameCap * 0.36,
                )
              : cap.height;
          const setFont = (px, weight = style.weight) => {
            tc.font = `${weight} ${px}px Archivo`;
            tc.letterSpacing = `${style.spacing * px}px`;
          };
          setFont(100);
          const textX0 = label.left && key !== 'size' ? Math.max(bx0, label.left * iw) : bx0;
          const maxWidth = rx1 - textX0;
          if (key === 'size') {
            const digit = tc.measureText('0').actualBoundingBoxAscent / 100;
            // El «00» de la plantilla es más alto que su caja medida (letra fina y algo inclinada).
            let px = ((by1 - by0 + 1) * 1.2) / digit;
            const [amount, unit] = value;
            const measure = () => {
              setFont(px);
              const a = tc.measureText(amount).width;
              setFont(px * 0.36, 560);
              return a + tc.measureText(unit).width + px * 0.05;
            };
            while (measure() > bx1 - template.size[0] * iw && px > 6) px -= 0.5;
            setFont(px * 0.36, 560);
            const unitWidth = tc.measureText(unit).width;
            tc.fillText(unit, bx1 - unitWidth, by1);
            setFont(px);
            tc.fillText(amount, bx1 - unitWidth - px * 0.05 - tc.measureText(amount).width, by1);
          } else {
            const content = style.caps ? value.toUpperCase() : value;
            let px;
            let offset = 0;
            if (style.caps) {
              px = boxHeight / (tc.measureText('H').actualBoundingBoxAscent / 100);
            } else {
              const m = tc.measureText(style.sample);
              const ratio = (m.actualBoundingBoxAscent + m.actualBoundingBoxDescent) / 100;
              px = Math.min(by1 - by0 + 1, boxHeight * 1.15) / ratio;
              offset = ((m.actualBoundingBoxAscent - m.actualBoundingBoxDescent) / 200) * px;
            }
            setFont(px);
            const width = tc.measureText(content).width;
            if (width > maxWidth) {
              px = (px * maxWidth) / width;
              offset = (offset * maxWidth) / width;
              setFont(px);
            }
            // Letra a letra sobre la línea del texto original (su inclinación y su curva).
            // En las botellas todas las líneas siguen la misma curva (paralelas, como en la pegatina).
            // Botellas: la curva del envase hace subir las líneas hacia la derecha cada vez más.
            // Cada línea sigue la curva con la que la pegatina abraza el envase a su altura: la
            // del nombre original y la de la descripción original (las dos líneas largas),
            // interpoladas según dónde cae la línea entre ambas.
            let line = curveOf(cap.points, style.caps ? by1 + 0.5 : (by0 + by1) / 2);
            if (boxes.name) {
              const nameCurve = curveOf(capOf(boxes.name).points, 0);
              const textCurve = boxes.text
                ? curveOf(capOf(boxes.text, true).points, 0, nameCurve)
                : nameCurve;
              const nameY = boxes.name[3];
              const textY = boxes.text ? (boxes.text[1] + boxes.text[3]) / 2 : nameY;
              const t =
                textY === nameY ? 0 : Math.min(1, Math.max(0, (by1 - nameY) / (textY - nameY)));
              const starts = cap.points
                .slice(0, 3)
                .map(([, y]) => y)
                .sort((a, b2) => a - b2);
              const start = starts.length
                ? starts[key === 'section' ? starts.length - 1 : Math.floor(starts.length / 2)]
                : by1 + 0.5;
              const shape = (x) =>
                (1 - t) * (nameCurve.y(x) - nameCurve.y(bx0)) +
                t * (textCurve.y(x) - textCurve.y(bx0));
              line = {
                y: (x) => start + shape(x),
                slope: (x) => (1 - t) * nameCurve.slope(x) + t * textCurve.slope(x),
              };
              // Botellas: la pegatina original está algo girada en la foto; el texto nuevo se
              // escribe compensando ese giro para que salga recto y solo lo doble la curva del
              // envase (la de la proyección, simétrica: centro más bajo, los dos lados suben igual).
              if (template.curve) {
                const v = start / ih;
                const p0 = forward(0.2, v);
                const p1 = forward(0.8, v);
                const tilt = (p1[1] - p0[1]) / (p1[0] - p0[0]);
                const level = -tilt * (iw / pw);
                line = {
                  y: (x) => start + level * (x - bx0),
                  slope: () => level,
                };
              }
            }
            for (let k = 0; k < content.length; k++) {
              const ch = content[k];
              if (ch === ' ') continue;
              const before = tc.measureText(content.slice(0, k)).width;
              const own = tc.measureText(ch).width - style.spacing * px;
              const mid = textX0 + before + own / 2;
              tc.save();
              tc.translate(mid, line.y(mid) + offset);
              tc.rotate(Math.atan(line.slope(mid)));
              tc.fillText(ch, -own / 2, 0);
              tc.restore();
            }
          }
          const drawn = tc.getImageData(0, 0, iw, ih).data;
          for (let i = 0; i < iw * ih; i++) {
            const a = drawn[i * 4 + 3] / 255;
            if (!a) continue;
            for (let ch = 0; ch < 3; ch++) result[ch][i] = result[ch][i] * (1 - a) + ink[ch] * a;
            changed[i] = Math.max(changed[i], a);
          }
        }
      }

      // 4. Devolver a la foto solo los píxeles cambiados, con la perspectiva y la curva del envase.
      const xs = [TL, TR, BR, BL].map((p) => p[0]);
      const ys = [TL, TR, BR, BL].map((p) => p[1]);
      const ox0 = Math.max(0, Math.floor(Math.min(...xs)) - 2, label.clipX ?? 0);
      const ox1 = Math.min(W - 1, Math.ceil(Math.max(...xs)) + 2);
      const oy0 = Math.max(0, Math.floor(Math.min(...ys)) - 2);
      const oy1 = Math.min(H - 1, Math.ceil(Math.max(...ys)) + 2 + Math.ceil(sag));
      const ow = ox1 - ox0 + 1;
      const out = w.getImageData(ox0, oy0, ow, oy1 - oy0 + 1);
      const O = out.data;
      const flatAt = (array, x, y) => {
        const x0 = Math.max(0, Math.min(iw - 2, Math.floor(x)));
        const y0 = Math.max(0, Math.min(ih - 2, Math.floor(y)));
        const fx = Math.min(1, Math.max(0, x - x0));
        const fy = Math.min(1, Math.max(0, y - y0));
        const i = y0 * iw + x0;
        return (
          (array[i] * (1 - fx) + array[i + 1] * fx) * (1 - fy) +
          (array[i + iw] * (1 - fx) + array[i + iw + 1] * fx) * fy
        );
      };
      for (let py = oy0; py <= oy1; py++) {
        for (let px = ox0; px <= ox1; px++) {
          const [u, v] = inverse(px + 0.5, py + 0.5);
          if (u < 0 || u > 1 || v < 0 || v > 1) continue;
          const fx = u * iw - 0.5;
          const fy = v * ih - 0.5;
          const m = flatAt(changed, fx, fy);
          if (m < 0.01) continue;
          const o = ((py - oy0) * ow + (px - ox0)) * 4;
          for (let ch = 0; ch < 3; ch++) {
            O[o + ch] = O[o + ch] * (1 - m) + flatAt(result[ch], fx, fy) * m;
          }
        }
      }
      w.putImageData(out, ox0, oy0);
      break;
    }
  }

  // Depuración: la foto con las pegatinas cambiadas, sin recortar ni encuadrar.
  if (spec.raw) {
    const view = document.getElementById('c');
    view.width = W;
    view.height = H;
    view.getContext('2d').drawImage(work, 0, 0);
    return;
  }

  // Fondo fuera con la máscara de Vision, con el borde un poco más suave.
  const soft = document.createElement('canvas');
  soft.width = W;
  soft.height = H;
  const sc = soft.getContext('2d');
  sc.filter = 'blur(0.8px)';
  sc.drawImage(cut, 0, 0);
  sc.fillStyle = '#000';
  for (const polygon of spec.keep ?? []) {
    sc.beginPath();
    polygon.forEach(([x, y], k) => (k ? sc.lineTo(x, y) : sc.moveTo(x, y)));
    sc.closePath();
    sc.fill();
  }
  w.globalCompositeOperation = 'destination-in';
  w.drawImage(soft, 0, 0);
  w.globalCompositeOperation = 'source-over';

  // Exposición: el blanco del envase al blanco de estudio (sin que se vea gris sobre el fondo).
  const all = w.getImageData(0, 0, W, H);
  const D = all.data;
  const lums = [];
  for (let i = 0; i < W * H; i += 7) {
    if (D[i * 4 + 3] > 250) lums.push(0.3 * D[i * 4] + 0.59 * D[i * 4 + 1] + 0.11 * D[i * 4 + 2]);
  }
  lums.sort((a, b) => a - b);
  const gain = Math.min(1.3, 240 / lums[Math.floor(lums.length * 0.97)]);
  for (let i = 0; i < W * H; i++) {
    for (let ch = 0; ch < 3; ch++) D[i * 4 + ch] = Math.min(255, D[i * 4 + ch] * gain);
  }
  w.putImageData(all, 0, 0);

  // Caja del envase y contorno de su base (lo más bajo de cada columna), para la sombra.
  let x0 = W;
  let y0 = H;
  let x1 = 0;
  let y1 = 0;
  const base = new Int32Array(W).fill(-1);
  for (let x = 0; x < W; x++) {
    for (let y = H - 1; y >= 0; y--) {
      if (D[(y * W + x) * 4 + 3] > 128) {
        base[x] = y;
        break;
      }
    }
  }
  for (let y = 0; y < H; y += 2) {
    for (let x = 0; x < W; x += 2) {
      if (D[(y * W + x) * 4 + 3] > 40) {
        x0 = Math.min(x0, x);
        x1 = Math.max(x1, x);
        y0 = Math.min(y0, y);
        y1 = Math.max(y1, y);
      }
    }
  }

  const S = spec.size;
  const c = document.getElementById('c').getContext('2d');
  const scale = Math.min((S * 0.8) / (y1 - y0), (S * 0.84) / (x1 - x0));
  const dw = (x1 - x0) * scale;
  const dh = (y1 - y0) * scale;
  const dx = (S - dw) / 2;
  const dy = S * 0.88 - dh;
  const toX = (x) => dx + (x - x0) * scale;
  const toY = (y) => dy + (y - y0) * scale;

  if (spec.mode === 'white') {
    // Fondo de estudio: blanco con un suelo apenas más cálido bajo el envase.
    c.fillStyle = '#ffffff';
    c.fillRect(0, 0, S, S);
    const floor = c.createRadialGradient(S / 2, toY(y1), 0, S / 2, toY(y1), dw * 0.9);
    floor.addColorStop(0, 'rgba(236, 232, 226, .55)');
    floor.addColorStop(1, 'rgba(236, 232, 226, 0)');
    c.fillStyle = floor;
    c.fillRect(0, 0, S, S);
  }

  // Sombra en el suelo siguiendo la base real del envase (su elipse en perspectiva): una
  // sombra ambiental amplia y una de contacto estrecha y más oscura justo bajo el borde.
  const shadow = (blur, depth, below, alpha) => {
    const layer = document.createElement('canvas');
    layer.width = S;
    layer.height = S;
    const lc = layer.getContext('2d');
    lc.filter = `blur(${blur}px)`;
    lc.fillStyle = `rgba(40, 38, 36, ${alpha})`;
    lc.beginPath();
    let started = false;
    for (let x = x0; x <= x1; x += 2) {
      if (base[x] < 0 || base[x] < y1 - (y1 - y0) * 0.25) continue;
      const X = toX(x);
      const Y = toY(base[x]);
      if (!started) {
        lc.moveTo(X, Y - depth);
        started = true;
      }
      lc.lineTo(X, Y + below);
    }
    for (let x = x1; x >= x0; x -= 2) {
      if (base[x] < 0 || base[x] < y1 - (y1 - y0) * 0.25) continue;
      lc.lineTo(toX(x), toY(base[x]) - depth);
    }
    lc.closePath();
    lc.fill();
    c.drawImage(layer, 0, 0);
  };
  shadow(S * 0.03, S * 0.03, S * 0.03, 0.16);
  shadow(S * 0.008, S * 0.006, S * 0.004, 0.42);

  c.imageSmoothingQuality = 'high';
  c.drawImage(work, x0, y0, x1 - x0, y1 - y0, dx, dy, dw, dh);

  // Grano común a toda la imagen (fondo incluido), como en una foto de estudio.
  if (spec.mode === 'white') {
    const final = c.getImageData(0, 0, S, S);
    const F = final.data;
    for (let i = 0; i < S * S; i++) {
      const n = grain() * 0.8;
      for (let ch = 0; ch < 3; ch++) F[i * 4 + ch] = Math.max(0, Math.min(255, F[i * 4 + ch] + n));
    }
    c.putImageData(final, 0, 0);
  }
}

// --- Ejecución -----------------------------------------------------------------------------------

function shoot(html, png, width, height, tries = 3) {
  try {
    execFileSync(
      CHROME,
      [
        '--headless=new',
        '--disable-gpu',
        '--hide-scrollbars',
        '--allow-file-access-from-files',
        '--default-background-color=00000000',
        '--force-device-scale-factor=1',
        '--virtual-time-budget=6000',
        `--window-size=${width},${height}`,
        `--screenshot=${png}`,
        `file://${html}`,
      ],
      { stdio: 'ignore', timeout: 90000 },
    );
  } catch (error) {
    if (tries <= 1) throw error;
    shoot(html, png, width, height, tries - 1);
  }
}

const dataUrl = (file) =>
  `data:image/${file.endsWith('.png') ? 'png' : 'jpeg'};base64,${readFileSync(file).toString('base64')}`;

function ensureMasks(work) {
  const missing = [4, 5, 6, 7, 8, 9, 10].filter((n) => !existsSync(join(PHOTOS, `cut-${n}.png`)));
  if (!missing.length) return;
  const tool = join(work, 'mask');
  execFileSync('swiftc', ['-O', MASK_TOOL, '-o', tool], { stdio: 'ignore' });
  for (const n of missing) {
    execFileSync(tool, [join(PHOTOS, `${n}.jpg`), join(PHOTOS, `cut-${n}.png`)], {
      stdio: 'ignore',
    });
  }
}

function renderFormat(entry, format, work, png) {
  const override = PHOTO_OVERRIDES[entry.key];
  const photo = override?.photo ?? photoOf(entry, format);
  if (!photo) return false;
  const product = productData(entry);
  const name = packagingFile(entry.key, format);

  const labels = photo.labels.map((geometry) => {
    const sizes = sizesOf(format, geometry.part, override ? override.size || ' ' : null);
    // «SECCIÓN · COMPONENTE»: familia y gama, o familia y componente en los kits.
    const second = sizes.component || product.range;
    const [amount = '', unit = ''] = sizes.size.trim().split(/\s+/);
    return {
      ...geometry,
      values: {
        section: second ? `${product.family} · ${second}` : product.family,
        name: product.name,
        subtitle: product.subtitle,
        // La descripción de relleno se borra y el recuadro queda vacío (un texto largo no cabe).
        text: '',
        size: amount ? [amount, unit] : null,
      },
    };
  });

  const spec = {
    labels,
    templates: TEMPLATES,
    styles: STYLES,
    size: SIZE,
    raw: !!process.env.RAW,
    photo: dataUrl(join(PHOTOS, `${photo.photo}.jpg`)),
    cut: dataUrl(join(PHOTOS, `cut-${photo.photo}.png`)),
    keep: photo.keep ?? [],
  };
  for (const mode of png ? ['white', 'alpha'] : ['white']) {
    const html = join(work, `${name}-${mode}.html`);
    const shot = join(work, `${name}-${mode}.png`);
    writeFileSync(html, composePage({ ...spec, mode }));
    shoot(html, shot, process.env.RAW ? 1500 : SIZE, process.env.RAW ? 2000 : SIZE);
    if (mode === 'white') {
      execFileSync(
        'sips',
        [
          '-s',
          'format',
          'jpeg',
          '-s',
          'formatOptions',
          '88',
          shot,
          '--out',
          join(OUTPUT, `${name}.jpg`),
        ],
        { stdio: 'ignore' },
      );
    } else {
      execFileSync('cp', [shot, join(OUTPUT_PNG, `${name}.png`)]);
    }
  }
  return true;
}

const args = process.argv.slice(2);
const png = args.includes('--png');
const only = args.filter((arg) => !arg.startsWith('--'));
const work = mkdtempSync(join(tmpdir(), 'zement-envases-'));
mkdirSync(OUTPUT, { recursive: true });
if (png) mkdirSync(OUTPUT_PNG, { recursive: true });

try {
  ensureMasks(work);
  for (const entry of catalog.products) {
    // Sin formatos de venta (sin precio todavía), «photo» dice qué envase enseñar, como en la
    // importación.
    const formats = entry.formats ?? (entry.photo ? [entry.photo] : null);
    if (entry.active === false || !formats || (only.length && !only.includes(entry.key))) {
      continue;
    }
    for (const format of formats) {
      const done = renderFormat(entry, format, work, png);
      console.log(
        `${done ? '✓' : '·'} ${entry.key} · ${format.container} ${format.size}${done ? '' : ' (sin foto real)'}`,
      );
    }
  }
} finally {
  rmSync(work, { recursive: true, force: true });
}
