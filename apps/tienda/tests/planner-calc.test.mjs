/**
 * Pruebas del cálculo de «Calcula tu proyecto» (views/js/planner-calc.js) con las reglas reales
 * de data/commerce.json → planner. Los envases y precios son de prueba: solo importan sus
 * tamaños. Se ejecutan con `pnpm test` (y en verify).
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const MODULE = new URL('../modules/zementcommerce/', import.meta.url);
// El script del navegador se carga con su propio `window` (en este mismo contexto, para que
// las listas que devuelve se comparen bien con deepEqual).
const browser = {};
new Function('window', readFileSync(new URL('views/js/planner-calc.js', MODULE), 'utf8'))(browser);
const calc = browser.ZementPlannerCalc;
const rules = JSON.parse(readFileSync(new URL('data/commerce.json', MODULE), 'utf8')).planner;

const pack = (id, size, price, extra = {}) => ({ id, size, price, unit: 'kg', ...extra });
const products = {
  'basis-grob-0-6-aqua-mix': { packs: [pack(1, 20, 111.14)] },
  'basis-0-4-aqua-mix': { packs: [pack(2, 20, 111.14)] },
  'mittel-direkt-1k': { packs: [pack(3, 5, 46.83), pack(4, 20, 138.67)] },
  'fein-direkt-1k': { packs: [pack(5, 5, 62.5), pack(6, 15, 138.67)] },
  'mittel-0-2-aqua-mix': { packs: [pack(7, 5, 37.45), pack(8, 20, 111.14)] },
  'zement-prime': { packs: [pack(9, 5, 54.27), pack(10, 1, 14.94)] },
  'zement-prime-2k': { packs: [pack(11, 25, 200)] },
  'zement-quartz-sand': { packs: [pack(12, 25, 20)] },
  'malla-160g': { packs: [pack(13, 50, 90, { unit: 'm²' })] },
  'zement-color-lab': { packs: [pack(30, 250, 9.85, { unit: 'ml' })] },
  'protect-aqua-2k': {
    packs: ['Matt', 'Satin', 'Gloss'].map((variant, i) => pack(20 + i, 4, 178.9, { variant })),
  },
};

const zone = (overrides = {}) => ({
  type: 'floor',
  area: 20,
  support: 'tile',
  finish: 'mittel-direkt-1k',
  method: 'squeegee',
  gloss: 'Matt',
  decor: 'none',
  mesh: '160',
  reinforce: '',
  extraLayer: false,
  facadeProtection: 'repel',
  poolSystem: 'h1',
  ...overrides,
});

const list = (zones, margin = 10) =>
  calc.shoppingList(
    rules,
    products,
    zones.map((z) => calc.zonePlan(rules, zone(z))),
    margin,
  );

const row = (rows, key) => rows.find((r) => r.key === key);
const close = (actual, expected) => assert.ok(Math.abs(actual - expected) < 1e-9, `${actual}`);

test('suelo sobre azulejo: capas del manual con el 10 % de margen', () => {
  const rows = list([{}]);
  assert.deepEqual(
    rows.map((r) => r.key),
    ['basis-grob-0-6-aqua-mix', 'mittel-direkt-1k', 'zement-color-lab', 'protect-aqua-2k'],
  );
  close(row(rows, 'basis-grob-0-6-aqua-mix').target, 20 * 2 * 1.2 * 1.1);
  close(row(rows, 'mittel-direkt-1k').target, 20 * 2 * 0.6 * 1.1);
});

test('manual: 60 m², 2 Xtreme + 2 Medium Verde, 10 % → 158,4 + 79,2 kg y sin Base', () => {
  const rows = list([{ area: 60 }]);
  close(row(rows, 'basis-grob-0-6-aqua-mix').target, 158.4);
  close(row(rows, 'mittel-direkt-1k').target, 79.2);
  assert.equal(row(rows, 'basis-0-4-aqua-mix'), undefined);
});

test('la base fina solo va antes de un acabado Fein', () => {
  const rows = list([{ finish: 'fein-direkt-1k' }]);
  close(row(rows, 'basis-0-4-aqua-mix').target, 20 * 1 * 0.9 * 1.1);
  // En pared lisa la base es la fina (no sigue a la gruesa) y se queda con cualquier acabado.
  const wall = calc.zonePlan(
    rules,
    zone({ type: 'wall', support: 'mineral', finish: 'mittel-direkt-1k' }),
  );
  assert.ok(wall.lines.some((l) => l.key === 'basis-0-4-aqua-mix' && l.coats === 2));
});

test('barniz con consumo en rango: se compra para el consumo medio', () => {
  const aqua = row(list([{}]), 'protect-aqua-2k');
  close(aqua.need[0], 20 * 3 * 0.05 * 1.1);
  close(aqua.need[1], 20 * 3 * 0.07 * 1.1);
  close(aqua.target, 20 * 3 * 0.06 * 1.1);
  assert.equal(aqua.variant, 'Matt');
  assert.equal(aqua.purchase.supplied, 4);
  close(aqua.waterQty[0], aqua.waterQty[1]);
});

test('soporte mineral: imprimación diluida', () => {
  const prime = row(list([{ support: 'mineral' }]), 'zement-prime');
  close(prime.target, 20 * 0.05 * 1.1);
  assert.equal(prime.dilution, true);
});

test('malla: un 10 % más por el solape y sin margen de obra', () => {
  const rows = list([{ support: 'weak', reinforce: 'prime2k' }], 20);
  const mesh = row(rows, 'malla-160g');
  close(mesh.target, 20 * 1.1);
  assert.equal(mesh.overlap, 0.1);
  const crossed = row(
    list([{ support: 'weak', reinforce: 'prime2k', mesh: '160x2' }]),
    'malla-160g',
  );
  close(crossed.target, 20 * 2 * 1.1);
});

test('Prime 2K: un saco de sílice por cada 25 kg de resina', () => {
  const rows = list([{ area: 30, support: 'weak', reinforce: 'prime2k' }]);
  const resin = row(rows, 'zement-prime-2k');
  close(resin.target, 30 * 1 * 1.1);
  assert.equal(row(rows, 'zement-quartz-sand').target, 2 * 25);
});

test('zonas con el mismo producto se suman en una línea', () => {
  const rows = list([{}, { area: 10 }]);
  close(row(rows, 'mittel-direkt-1k').target, 30 * 2 * 0.6 * 1.1);
});

test('piscina H1: Xtreme y Medium de polvo y una mano ligera de barniz', () => {
  const plan = calc.zonePlan(rules, zone({ type: 'pool' }));
  assert.deepEqual(
    plan.lines.map((l) => l.key),
    ['basis-grob-0-6-aqua-mix', 'mittel-0-2-aqua-mix', 'protect-aqua-2k'],
  );
  assert.deepEqual(plan.pending, []);
});

test('manual: barniz de piscina, 40 m², 50 g de A sin margen → 2 kg A, 0,667 B, 2,667 agua', () => {
  const aqua = row(list([{ type: 'pool', area: 40 }], 0), 'protect-aqua-2k');
  const [a, b] = aqua.split;
  close(aqua.target, 8 / 3);
  close((aqua.target * a) / (a + b), 2);
  close((aqua.target * b) / (a + b), 2 / 3);
  close(aqua.waterQty[1], 8 / 3);
  // Con un suelo, la mezcla de piscina va en su propia línea.
  const rows = list([{}, { type: 'pool' }]).filter((r) => r.key === 'protect-aqua-2k');
  assert.deepEqual(
    rows.map((r) => r.mix ?? null),
    [null, 'pool'],
  );
});

test('manual: piscina H2 de 40 m², 4 + 4 mm → 528 kg; con 5 mm la primera → 594 kg', () => {
  const h2 = (overrides) =>
    row(list([{ type: 'pool', poolSystem: 'h2', area: 40, ...overrides }]), 'zement-repair-10');
  close(h2({}).target, 528);
  close(h2({ h2Mm: 5 }).target, 594);
  // Fuera del margen del manual (4-5 mm) se usa la de referencia.
  close(h2({ h2Mm: 6 }).target, 528);
});

test('manual: fachada de 120 m² con tapaporos, dos manos, 10 % → 13,2 kg', () => {
  const seal = row(
    list([{ type: 'facade', area: 120, facadeProtection: 'seal' }]),
    'zement-seal-pore',
  );
  close(seal.target, 13.2);
});

test('envases: los formatos que mejor se ajustan (a igualdad, los más baratos)', () => {
  const packs = products['mittel-direkt-1k'].packs;
  const counts = (result) => result.items.map((item) => `${item.count}x${item.pack.size}`);
  assert.deepEqual(counts(calc.choosePacks(33, packs)), ['1x20', '3x5']);
  assert.deepEqual(counts(calc.choosePacks(12, packs)), ['3x5']);
  assert.deepEqual(counts(calc.choosePacks(18, packs)), ['1x20']);
  assert.deepEqual(counts(calc.choosePacks(0, packs)), []);
});

test('envases sin precio: siempre lo que menos sobra', () => {
  const packs = [pack(1, 20, 0), pack(2, 5, 0)];
  const result = calc.choosePacks(33, packs);
  assert.equal(result.supplied, 35);
});

test('producto que la tienda no vende: sin envases', () => {
  const rows = calc.shoppingList(rules, {}, [calc.zonePlan(rules, zone())], 10);
  assert.ok(rows.every((r) => r.purchase.items.length === 0 && r.product === undefined));
});

const timing = (overrides) => calc.zoneTiming(rules, calc.zonePlan(rules, zone(overrides)));

test('duración: Aqua Mix seguido, 24 h al pasar a pasta, entre manos y antes del barniz', () => {
  // Día 1: Basis Grob ×2 (2 h). Días 2-3: Mittel Direkt 1K ×2. Días 4-6: barniz ×3.
  // Pisar el día 7, mojar el 9 (3 días) y muebles el 13 (7 días).
  const result = timing({ finish: 'mittel-direkt-1k' });
  assert.equal(result.workDays, 6);
  assert.equal(result.readyDay, 7);
  assert.equal(result.waterDay, 9);
  assert.equal(result.furnitureDay, 13);
  assert.equal(result.steps.find((step) => step.key === 'basis-grob-0-6-aqua-mix').coat, 2);
  assert.equal(result.steps.find((step) => step.key === 'mittel-direkt-1k').coat, 24);
});

test('duración: Aqua Mix fresco sobre fresco, salvo Fein sobre Fein', () => {
  // Día 1: Basis Grob ×2, Basis y la 1.ª de Fein. Día 2: 2.ª de Fein. Día 3: tapaporos.
  // Días 4-6: barniz ×3.
  const result = timing({ finish: 'fein-0-02-0-06-aqua-mix' });
  assert.equal(result.steps.find((step) => step.key === 'fein-0-02-0-06-aqua-mix').coat, 24);
  assert.equal(result.workDays, 6);
});

test('duración: la malla y la resina van con su paso y no suman tiempo', () => {
  const result = timing({ support: 'weak', reinforce: 'prime2k' });
  assert.ok(!result.steps.some((step) => step.key === 'malla-160g'));
  assert.equal(result.steps[0].key, 'zement-prime');
});

test('duración: el hidrorrepelente de fachada espera 30 días', () => {
  const result = timing({ type: 'facade' });
  assert.equal(result.steps.at(-1).before, 720);
  assert.ok(result.workDays > 30);
});

test('duración: sin superficie no hay estimación; en piscina, llenado a los 21-28 días', () => {
  assert.equal(timing({ area: 0 }), null);
  // Día 1: todo Aqua Mix seguido. Día 2: barniz. Llenar desde el día 22 (mejor el 29).
  const pool = timing({ type: 'pool' });
  assert.equal(pool.readyDay, null);
  assert.equal(pool.waterDay, null);
  assert.equal(pool.workDays, 2);
  assert.equal(pool.fillDay, 22);
  assert.equal(pool.fillBestDay, 29);
});

test('pigmento: un bote por envase de la última base y del acabado, por tipo', () => {
  // 20 m², suelo sobre azulejo con Mittel: Basis Grob ×2 (última base, Aqua Mix): 52,8 kg en
  // 3 cubos de 20 kg, la última mano es la mitad → 2 botes; Mittel Direkt 1K ×2: 26,4 kg →
  // 20 + 5 + 5 → 3.
  const rows = list([{ finish: 'mittel-direkt-1k' }]);
  const pigment = row(rows, 'zement-color-lab');
  assert.deepEqual(pigment.pigments, { pots: 5, types: { mix: 2, direkt: 3 } });
  assert.equal(pigment.purchase.items[0].count, 5);
  close(pigment.purchase.cost, 5 * 9.85);
  // Va justo después del acabado.
  const keys = rows.map((r) => r.key);
  assert.equal(keys.indexOf('zement-color-lab'), keys.indexOf('mittel-direkt-1k') + 1);
});

test('pigmento: la base que no es la última no se pigmenta', () => {
  const rows = list([{ finish: 'fein-direkt-1k' }]);
  assert.equal(row(rows, 'basis-grob-0-6-aqua-mix').pigmentQty, 0);
  assert.ok(row(rows, 'basis-0-4-aqua-mix').pigmentQty > 0);
});

test('pigmento: sin microcemento (piscina H2, mortero) no hay botes', () => {
  const rows = list([{ type: 'pool', poolSystem: 'h2' }]);
  assert.equal(row(rows, 'zement-color-lab'), undefined);
});

test('MAX (Direkt Pro 2K): una mano de 0,5-1 kg/m² directo sobre la base gruesa', () => {
  const plan = calc.zonePlan(rules, zone({ finish: 'mittel-direkt-pro-2k' }));
  const max = plan.lines.find((l) => l.key === 'mittel-direkt-pro-2k');
  assert.equal(max.coats, 1);
  assert.deepEqual(max.qty, [20 * 0.5, 20 * 1]);
  assert.equal(max.pigment, 1);
  assert.ok(!plan.lines.some((l) => l.key === 'basis-0-4-aqua-mix'));
  // Solo en suelo interior.
  const bath = calc.zonePlan(rules, zone({ type: 'bath-floor', finish: 'mittel-direkt-pro-2k' }));
  assert.ok(!bath.lines.some((l) => l.key === 'mittel-direkt-pro-2k'));
});

test('mano de aguas: Fein Direkt 1K sobre un acabado A+B, si la zona la admite', () => {
  const plan = calc.zonePlan(rules, zone({ finish: 'mittel-direkt-2k', waterLayer: true }));
  const water = plan.lines.find((l) => l.key === 'fein-direkt-1k');
  assert.equal(water.step, 'finish');
  assert.equal(water.coats, 1);
  close(water.qty[1], 20 * 0.3);
  assert.equal(water.pigment, 1);
  // Sobre pasta no va; en exterior (sin Fein Direkt 1K) tampoco.
  const paste = calc.zonePlan(rules, zone({ finish: 'mittel-direkt-1k', waterLayer: true }));
  assert.ok(!paste.lines.some((l) => l.key === 'fein-direkt-1k'));
  const out = calc.zonePlan(
    rules,
    zone({ type: 'floor-out', finish: 'mittel-direkt-2k', waterLayer: true }),
  );
  assert.ok(!out.lines.some((l) => l.key === 'fein-direkt-1k'));
});

test('zonas nuevas: escalera, encimera y garaje con su sistema y sus avisos', () => {
  const garage = calc.zonePlan(rules, zone({ type: 'garage', finish: null }));
  assert.ok(garage.lines.some((l) => l.key === 'mittel-direkt-2k'));
  assert.ok(garage.notes.includes('noteGarage'));
  assert.equal(garage.lines.at(-1).coats, 3);
  const worktop = calc.zonePlan(
    rules,
    zone({ type: 'worktop', support: 'mineral', finish: null, method: 'roller' }),
  );
  assert.ok(worktop.lines.some((l) => l.key === 'basis-0-4-aqua-mix' && l.coats === 2));
  assert.ok(worktop.notes.includes('noteWorktop'));
  const stairs = calc.zonePlan(rules, zone({ type: 'stairs', finish: null }));
  assert.ok(stairs.notes.includes('noteStairs'));
  const shower = calc.zonePlan(rules, zone({ type: 'bath-floor', finish: 'fein-direkt-1k' }));
  assert.ok(shower.notes.includes('noteShower'));
});

test('las reglas llevan su versión (fecha del manual)', () => {
  assert.match(rules.version, /^\d{4}-\d{2}-\d{2}$/);
});
