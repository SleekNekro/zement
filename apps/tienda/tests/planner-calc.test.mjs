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
    [
      'basis-grob-0-6-aqua-mix',
      'basis-0-4-aqua-mix',
      'mittel-direkt-1k',
      'zement-color-lab',
      'protect-aqua-2k',
    ],
  );
  close(row(rows, 'basis-grob-0-6-aqua-mix').target, 20 * 2 * 1.2 * 1.1);
  close(row(rows, 'basis-0-4-aqua-mix').target, 20 * 1 * 0.9 * 1.1);
  close(row(rows, 'mittel-direkt-1k').target, 20 * 2 * 0.6 * 1.1);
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

test('piscina H1: capas de polvo y barniz pendiente', () => {
  const plan = calc.zonePlan(rules, zone({ type: 'pool' }));
  assert.deepEqual(
    plan.lines.map((l) => l.key),
    ['basis-grob-0-6-aqua-mix', 'basis-0-4-aqua-mix', 'mittel-0-2-aqua-mix'],
  );
  assert.deepEqual(
    plan.pending.map((p) => p.id),
    ['poolVarnish'],
  );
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

test('duración: Aqua Mix seguido, 24 h en pasta y barniz listo a las 24 h', () => {
  // Día 1: Basis Grob ×2 y Basis (2 h); Mittel Direkt 1K, 1.ª mano. Día 2: 2.ª mano.
  // Día 3: barniz ×2 (6 h). Día 4: 3.ª mano. Se usa el día 5 (24 h tras la última).
  const result = timing({ finish: 'mittel-direkt-1k' });
  assert.equal(result.workDays, 4);
  assert.equal(result.readyDay, 5);
  assert.equal(result.steps.find((step) => step.key === 'basis-grob-0-6-aqua-mix').coat, 2);
  assert.equal(result.steps.find((step) => step.key === 'mittel-direkt-1k').coat, 24);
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

test('duración: sin superficie no hay estimación; en piscina, sin día de uso', () => {
  assert.equal(timing({ area: 0 }), null);
  const pool = timing({ type: 'pool' });
  assert.equal(pool.readyDay, null);
  assert.equal(pool.workDays, 2);
});

test('pigmento: un bote por envase de la última base y del acabado, por tipo', () => {
  // 20 m², suelo sobre azulejo: Basis Grob ×2 (sin color), Basis 0,4 ×1 (última base, Aqua
  // Mix): 19,8 kg → 1 cubo de 20 kg → 1 bote; Mittel Direkt 1K ×2: 26,4 kg → 20 + 5 + 5 → 3.
  const rows = list([{ finish: 'mittel-direkt-1k' }]);
  const pigment = row(rows, 'zement-color-lab');
  assert.deepEqual(pigment.pigments, { pots: 4, types: { mix: 1, direkt: 3 } });
  assert.equal(pigment.purchase.items[0].count, 4);
  close(pigment.purchase.cost, 4 * 9.85);
  // Va justo después del acabado.
  const keys = rows.map((r) => r.key);
  assert.equal(keys.indexOf('zement-color-lab'), keys.indexOf('mittel-direkt-1k') + 1);
});

test('pigmento: la base que no es la última no se pigmenta', () => {
  const rows = list([{ finish: 'mittel-direkt-1k' }]);
  assert.equal(row(rows, 'basis-grob-0-6-aqua-mix').pigmentQty, 0);
});

test('pigmento: sin microcemento (piscina H2, mortero) no hay botes', () => {
  const rows = list([{ type: 'pool', poolSystem: 'h2' }]);
  assert.equal(row(rows, 'zement-color-lab'), undefined);
});
