// Fotos de envase hechas fuera (PNG de 1200 × 1200 con fondo transparente, una carpeta por familia)
// → images/envases/, con el nombre que busca import-catalog.php. Se copian tal cual y luego se
// reencuadran con frame-envases.swift: la tienda las enseña sin recuadro, sobre el fondo de la página.
//
// Uso: node apps/tienda/catalog/scripts/import-envases.mjs "<carpeta de las fotos>"
// Después: swift apps/tienda/catalog/scripts/frame-envases.swift (encuadre común: el envase mayor de
// cada producto llena la misma caja y todos apoyan en el mismo suelo) y
// pnpm tienda:catalog "<carpeta de fichas>" para cargarlas en la tienda.
//
// Nombres de salida:
//   <clave>--<envase>-<tamaño>.png            foto del formato
//   <clave>--<envase>-<tamaño>--<valor>.png   foto de un color o acabado (variants en catalog.json)
// Sustituyen a las JPG de packaging-photos.mjs (las borra): no volver a ejecutar aquel.
import { copyFileSync, existsSync, readdirSync, rmSync } from 'node:fs';
import { basename, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const OUTPUT = fileURLToPath(new URL('../images/envases/', import.meta.url));
const source = process.argv[2];
if (!source || !existsSync(source)) {
  console.error('Indica la carpeta de las fotos (una subcarpeta por familia, PNG).');
  process.exit(1);
}

// Nombre de la foto (sin «Zement-» ni «.png») → nombre en images/envases (sin «.jpg»).
const PHOTOS = {
  // Reparadores
  'Flex-Sanitary-5-kg': 'zement-flex-sanitary--cubo-5-kg',
  'Latex-Flex-5-L': 'zement-latex-flex--garrafa-5-l',
  'Level-Floor-25-kg': 'zement-level-floor--saco-25-kg',
  'Malla-160G-Semirrigida-50-m': 'malla-160g--rollo-50-m',
  'Malla-80G-Semiflexible-50-m': 'malla-80g--rollo-50-m',
  'Repair-10-20-kg': 'zement-repair-10--cubo-20-kg',
  'Repair-20-20-kg': 'zement-repair-20--cubo-20-kg',
  'Repair-40-20-kg': 'zement-repair-40--cubo-20-kg',
  // Imprimaciones
  'Prime-1-kg': 'zement-prime--bote-1-kg',
  'Prime-5-kg': 'zement-prime--garrafa-5-kg',
  'Prime-2K-5-kg': 'zement-prime-2k--kit-5-kg',
  'Prime-Grip-5-kg': 'zement-prime-grip--cubo-5-kg',
  // Prime PU 2K: el kit pasó a 14 + 1 kg (ficha del 09/12/2026) y aún no tiene foto.
  'Prime-Tack-5-kg': 'zement-prime-tack--garrafa-5-kg',
  'Quartz-Dune-Arena-silicea-0-6-25-kg': 'zement-quartz-sand--saco-25-kg',
  'Seal-5-L': 'zement-seal--garrafa-5-l',
  // Microcemento
  'Basis-0-4-Aqua-Mix-20-kg': 'basis-0-4-aqua-mix--cubo-20-kg',
  'Basis-Grob-0-6-Aqua-Mix-20-kg': 'basis-grob-0-6-aqua-mix--cubo-20-kg',
  'Basis-Direkt-1K-20-kg': 'basis-direkt-1k--cubo-20-kg',
  'Basis-Direkt-2K-20-kg': 'basis-direkt-2k--kit-20-kg',
  'Mittel-0-2-Aqua-Mix-20-kg': 'mittel-0-2-aqua-mix--cubo-20-kg',
  'Mittel-0-2-Aqua-Mix-5-kg': 'mittel-0-2-aqua-mix--cubo-5-kg',
  'Mittel-Direkt-1K-20-kg': 'mittel-direkt-1k--cubo-20-kg',
  'Mittel-Direkt-1K-5-kg': 'mittel-direkt-1k--cubo-5-kg',
  'Mittel-Direkt-2K-20-kg': 'mittel-direkt-2k--kit-20-kg',
  'Mittel-Direkt-2K-5-kg': 'mittel-direkt-2k--kit-5-kg',
  'Fein-0-02-0-06-Aqua-Mix-15-kg': 'fein-0-02-0-06-aqua-mix--cubo-15-kg',
  'Fein-0-02-0-06-Aqua-Mix-5-kg': 'fein-0-02-0-06-aqua-mix--cubo-5-kg',
  'Fein-Direkt-1K-15-kg': 'fein-direkt-1k--cubo-15-kg',
  'Fein-Direkt-1K-5-kg': 'fein-direkt-1k--cubo-5-kg',
  'Fein-Direkt-2K-14+1-kg': 'fein-direkt-2k--kit-14-1-kg',
  'Fein-Direkt-2K-5-kg': 'fein-direkt-2k--kit-5-kg',
  'Fein-Direkt-Level-2K-14+1-kg': 'fein-direkt-pro-2k--kit-14-1-kg',
  // Corcho
  'Fein-0-02-0-06-Kork-12-kg': 'fein-0-02-0-06-kork--cubo-12-kg',
  'Mittel-0-2-Kork-12-kg': 'mittel-0-2-kork--cubo-12-kg',
  'Grob-3-4-mm-Kork-12-kg': 'grob-3-4-mm-kork--cubo-12-kg',
  // Barnices
  'Protect-Repel-5-L-5-kg': 'protect-repel--garrafa-5-kg',
  'Seal-Pore-5-L': 'zement-seal-pore--garrafa-5-l',
  // Playa de arena y pigmentos
  'Dune-2K-20-kg': 'zement-dune--kit-20-kg',
  'Dune-3K-20-kg': 'zement-dune-3k--kit-20-kg',
  'Color-Lab-250-ml': 'zement-color-lab--bote-250-ml',
};

// Una foto por color o acabado.
for (const kg of ['2', '5']) {
  for (const color of ['Aluminium', 'Brass', 'Bronze', 'Copper', 'Oxide']) {
    PHOTOS[`Metallic-${color}-${kg}-kg`] = `zement-metallic--bote-${kg}-kg--${color.toLowerCase()}`;
  }
  for (const color of ['Bronze', 'Copper', 'Gold', 'Silver']) {
    PHOTOS[`Metallic-Lasur-${color}-${kg}-kg`] =
      `metallic-lasur--bote-${kg}-kg--${color.toLowerCase()}`;
  }
  for (const color of ['Bronze', 'Copper', 'Gold', 'Silver']) {
    PHOTOS[`Metallic-Direkt-${color}-${kg}-kg`] =
      `metallic-direkt--bote-${kg}-kg--${color.toLowerCase()}`;
  }
}
for (const finish of ['Gloss', 'Matt', 'Satin']) {
  PHOTOS[`Protect-Aqua-2K-${finish}-3+1-kg`] =
    `protect-aqua-2k--kit-3-1-kg--${finish.toLowerCase()}`;
}

// Con fotos por color, la del formato sin color sobra (import-catalog.php la usaría de portada).
const REPLACED_BY_VARIANTS = [
  'zement-metallic--bote-2-kg',
  'zement-metallic--bote-5-kg',
  'metallic-lasur--bote-2-kg',
  'metallic-lasur--bote-5-kg',
  'metallic-direkt--bote-2-kg',
  'metallic-direkt--bote-5-kg',
  'protect-aqua-2k--kit-3-1-kg',
];

// Las fotos llegan con nombres de dos estilos («Zement-Prime-1-kg», «Zement_Prime_1kg»,
// «Malla_80G_50m2», «Quartz-Dune-Arena-silicea-0-6-25-kg»…): se comparan normalizados.
function normalize(name) {
  return name
    .replace(/\.png$/i, '')
    .replace(/^zement[-_]/i, '')
    .toLowerCase()
    .replace(/[_,\s]+/g, '-')
    .replace(/(^|-)kit-/g, '$1')
    .replace(/(semirrigida|semiflexible|arena-silicea-0-6)-/g, '')
    .replace(/(\d)(kg|ml|mm|m2|l|m)(?=-|$)/g, '$1-$2')
    .replace(/-m2$/, '-m');
}
const BY_NORMALIZED = Object.fromEntries(
  Object.entries(PHOTOS).map(([name, target]) => [normalize(name), target]),
);

const files = readdirSync(source, { recursive: true })
  .map(String)
  .filter((file) => file.endsWith('.png'));
const ignored = [];
let written = 0;

for (const file of files) {
  const target = BY_NORMALIZED[normalize(basename(file))];
  if (!target) {
    ignored.push(file);
    continue;
  }
  copyFileSync(join(source, file), join(OUTPUT, `${target}.png`));
  // La JPG anterior (fondo blanco) sobra: import-catalog.php prefiere la PNG, pero no se guardan las dos.
  rmSync(join(OUTPUT, `${target}.jpg`), { force: true });
  written += 1;
}

for (const name of REPLACED_BY_VARIANTS) {
  for (const extension of ['jpg', 'png']) {
    rmSync(join(OUTPUT, `${name}.${extension}`), { force: true });
  }
}

const found = new Set(files.map((file) => normalize(basename(file))));
const missing = Object.keys(PHOTOS).filter((name) => !found.has(normalize(name)));
console.log(`${written} fotos en images/envases/`);
if (ignored.length) console.log(`Sin destino (no se usan): ${ignored.join(', ')}`);
if (missing.length) console.log(`No están en la carpeta: ${missing.join(', ')}`);
