/**
 * Cálculo de «Calcula tu proyecto», sin interfaz (la monta planner.js).
 *
 * Por zona: la secuencia del sistema (preparación, regularización, acabado, decorativo y
 * protección) con la cantidad teórica de cada producto: m² × capas × consumo por capa. Las manos
 * las fija el manual (no las elige el cliente): barniz, las de su forma de aplicar; hidrorrepelente,
 * la primera de su lista; piscina H2, las capas del sistema.
 * La malla se cuenta con el solape del manual (≈10 cm, un 10 % más) y sin margen de obra.
 * Lista de compra: se suman las referencias idénticas (producto y color o acabado), se aplica
 * el margen, Q = teórico × (1 + margen/100), y se redondea a envases completos con los
 * formatos que mejor se ajustan (lo que menos sobra; a igualdad, lo más barato). Si el consumo
 * es un rango (barniz según cómo se aplique), se compra para el consumo medio: el margen ya
 * cubre la variación, y pedir el extremo alto más el margen sobraba material. El agua de obra se calcula sobre Q y se informa aparte. Reglas y consumos:
 * data/commerce.json → planner (apps/tienda/catalog/planner.json).
 */
(() => {
  const REVIEW_SUPPORTS = new Set(['board', 'unknown']);

  /** Línea de producto: cantidad teórica [mín, máx] por m² y capa × capas × m². */
  const line = (step, key, area, rate, coats, extra = {}) => {
    const [min, max] = Array.isArray(rate) ? rate : [rate, rate];

    return {
      step,
      key,
      coats,
      unit: 'kg',
      variant: null,
      water: null,
      qty: [area * coats * min, area * coats * max],
      ...extra,
    };
  };

  const layerLine = (rules, step, key, coats, area) => {
    const layer = rules.layers[key] ?? {};

    return line(step, key, area, layer.rate ?? 0, coats, { water: layer.water ?? null });
  };

  /**
   * Pigmento (planner → pigment): se colorea la última mano de base y todas las del acabado. Cada
   * línea guarda la parte de su cantidad que va pigmentada (la última base, solo su última mano).
   */
  const markPigment = (rules, lines) => {
    if (!rules.pigment) {
      return;
    }
    const microcement = (row) => Boolean(rules.layers[row.key]?.basis);
    const base = lines.filter((row) => row.step === 'base' && microcement(row)).at(-1);
    for (const finish of lines.filter((row) => row.step === 'finish' && microcement(row))) {
      finish.pigment = 1;
    }
    if (base) {
      base.pigment = 1 / base.coats;
    }
  };

  /** Malla de 160 o 80 g (`weight`) en `layers` capas. */
  const meshLines = (rules, weight, area, layers) => {
    if (layers <= 0) {
      return [];
    }
    const mesh = rules.prep.mesh;
    const key = mesh.products[weight === '80' ? '80' : '160'];
    // Paños solapados (≈10 cm): un 10 % más de malla por m². El solape ya es la reserva de la
    // malla, así que no lleva además el margen de obra.
    const overlap = mesh.overlap ?? 0;

    return [
      line('reinforce', key, area, 1 + overlap, layers, {
        unit: 'm2',
        overlap,
        noMargin: true,
      }),
    ];
  };

  const aquaLine = (rules, zone, area) => {
    const aqua = rules.protection.aqua;
    const method = aqua.methods[zone.method] ?? aqua.methods.squeegee;

    return line('protect', aqua.product, area, method.rate, method.default, {
      variant: zone.gloss,
      water: [aqua.water, aqua.water],
      split: aqua.split,
      method: zone.method,
    });
  };

  /** Primera capa del mortero de piscina, en mm: la elegida si está en el margen del manual. */
  const h2FirstMm = (rules, value) => {
    const h2 = rules.pool.h2;
    const [min, max] = h2.firstMm ?? [h2.thickness[0], h2.thickness[0]];
    const mm = Number(value);

    return mm >= min && mm <= max ? mm : h2.thickness[0];
  };

  /**
   * Barniz de piscina: una mano ligera. El manual da el consumo en componente A; la línea va en
   * A+B (A × (A+B)/A) y el agua es la de la receta por kg de A+B.
   */
  const poolVarnishLine = (rules, zone, area) => {
    const pool = rules.protection.pool;
    const [a, b] = pool.split;

    return line('protect', pool.product, area, (pool.rateA * (a + b)) / a, pool.coats ?? 1, {
      variant: zone.gloss,
      water: [pool.water, pool.water],
      split: pool.split,
      // Otra mezcla que la del suelo: va en su propia línea de la lista.
      mix: 'pool',
    });
  };

  const poolLines = (rules, zone, area) => {
    const lines = [];
    const notes = ['notePool'];
    const pending = [];

    if (zone.poolSystem === 'h2') {
      const h2 = rules.pool.h2;
      const thickness = [h2FirstMm(rules, zone.h2Mm), ...h2.thickness.slice(1)];
      const total = thickness.reduce((sum, mm) => sum + mm, 0);
      lines.push(
        line(
          'finish',
          h2.product,
          area,
          (h2.ratePerMm * total) / thickness.length,
          thickness.length,
          {
            water: [h2.water, h2.water],
            thickness,
          },
        ),
      );
      const meshLayers = { first: 1, second: 1, both: 2 }[zone.h2Mesh] ?? 0;
      lines.push(...meshLines(rules, zone.mesh, area, meshLayers));
      notes.push('noteH2');
      if (zone.poolVarnish) {
        lines.push(poolVarnishLine(rules, zone, area));
      }
    } else {
      const h1 = rules.pool.h1.layers;
      const layers = baseLayers(rules, h1.slice(0, -1), h1.at(-1)[0]).concat([h1.at(-1)]);
      layers.forEach(([key, coats], i) => {
        lines.push(layerLine(rules, i === layers.length - 1 ? 'finish' : 'base', key, coats, area));
      });
      markPigment(rules, lines);
      lines.push(poolVarnishLine(rules, zone, area));
    }

    return { lines, notes, pending, review: false, fill: rules.pool.fill ?? null };
  };

  const prepLines = (rules, zone, area) => {
    const lines = [];
    const notes = [];

    if (zone.support === 'tile') {
      notes.push('noteTile');
    }
    if (zone.support === 'mineral' || zone.support === 'weak') {
      const prime = rules.prep.prime;
      lines.push(
        line('prep', prime.product, area, prime.rate, 1, { water: prime.dilution, dilution: true }),
      );
    }
    // Fisuras: la malla de la reparación (planner → prep → crack); la capa reforzada que la tapa
    // va en la base (crackBase).
    if (zone.support === 'weak') {
      notes.push('noteWeak');
      lines.push(...meshLines(rules, rules.prep.crack.mesh, area, 1));
    }
    if (REVIEW_SUPPORTS.has(zone.support)) {
      notes.push('noteReview');
    }

    return { lines, notes };
  };

  /**
   * Base de la zona según el soporte: sobre azulejo, la suya si la tiene; con fisuras, la
   * reparación reforzada (planner → prep → crack) en lugar de la capa gruesa o, si la base no la
   * lleva, antes de la base de azulejo o de la normal.
   */
  const supportBase = (rules, zone, config) => {
    const tileBase = config.baseTile ?? config.base;
    if (zone.support === 'tile') {
      return tileBase;
    }
    const crack = rules.prep.crack;
    if (zone.support !== 'weak' || !crack) {
      return config.base;
    }
    const base = config.base.some(([key]) => key === crack.replaces) ? config.base : tileBase;
    const repaired = base.map(([key, coats]) =>
      key === crack.replaces ? [crack.product, crack.coats] : [key, coats],
    );

    return repaired.some(([key]) => key === crack.product)
      ? repaired
      : [[crack.product, crack.coats], ...repaired];
  };

  /**
   * Capas de base para el acabado elegido: la base fina que sigue a la gruesa (planner → prep →
   * fineBase) solo va antes de un acabado fino; con los demás, el acabado va directo sobre la gruesa.
   */
  const baseLayers = (rules, layers, finish) => {
    const fine = rules.prep.fineBase;
    if (!fine || fine.finishes.includes(finish)) {
      return layers;
    }

    const after = [fine.after].flat();

    return layers.filter(
      ([key], i) =>
        key !== fine.product || !layers.slice(0, i).some(([prev]) => after.includes(prev)),
    );
  };

  /** Secuencia y cantidades teóricas de una zona (sin margen). */
  const zonePlan = (rules, zone) => {
    const area = zone.area > 0 ? zone.area : 0;
    const config = rules.zones[zone.type] ?? rules.zones.floor;

    if (config.pool) {
      return poolLines(rules, zone, area);
    }

    const { lines, notes } = prepLines(rules, zone, area);
    const pending = [];
    const finish = config.finishes.includes(zone.finish) ? zone.finish : config.finish;
    // Acabado rústico (planner → prep → rustic): la base gruesa queda vista como acabado, sin otra
    // base encima; sobre fisuras sigue debajo la reparación.
    const isRustic = finish === rules.prep.rustic?.product;
    const base = isRustic
      ? supportBase(rules, zone, config).filter(([key]) => key === rules.prep.crack?.product)
      : baseLayers(rules, supportBase(rules, zone, config), finish);
    const finishLayer = rules.layers[finish] ?? {};

    for (const [key, coats] of base) {
      lines.push(layerLine(rules, 'base', key, coats, area));
    }
    // Tapaporos de látex 1:1 entre una base de polvo (Aqua Mix) y un acabado A+B (planner → prep →
    // sealer): sin él, el aire del poro sale por el acabado fluido y deja burbujas.
    const sealer = rules.prep.sealer;
    const lastBase = base.at(-1);
    if (
      sealer &&
      finishLayer.basis === 'ab' &&
      lastBase &&
      rules.layers[lastBase[0]]?.basis === 'powder'
    ) {
      lines.push(
        line('seal', sealer.product, area, sealer.rate, sealer.coats, {
          density: sealer.density,
          water: [sealer.water, sealer.water],
        }),
      );
    }
    lines.push(layerLine(rules, 'finish', finish, finishLayer.coats ?? 2, area));
    // Mano de aguas: una de pasta fina sobre un acabado A+B (planner → prep → waterLayer).
    const water = rules.prep.waterLayer;
    if (
      zone.waterLayer &&
      water?.over.includes(finish) &&
      config.finishes.includes(water.product)
    ) {
      lines.push(line('finish', water.product, area, water.rate, water.coats));
    }
    markPigment(rules, lines);

    const decor = config.decor ? rules.decor[zone.decor] : null;
    const isDirekt = decor && zone.decor === 'metallic-direkt';
    if (decor && (!isDirekt || decor.over.includes(finish))) {
      lines.push(
        line('decor', zone.decor, area, decor.rate, decor.coats, {
          variant: zone.decorColor,
          unit: decor.unit === 'L' ? 'L' : 'kg',
          density: decor.density,
        }),
      );
      notes.push(isDirekt ? 'noteMetallicDirekt' : 'noteLasur');
    }

    if (config.facade) {
      notes.push('noteFacade');
      if (zone.facadeProtection === 'seal') {
        const seal = rules.protection.sealPore;
        lines.push(
          line('seal', seal.product, area, seal.rate, seal.facadeCoats ?? 1, {
            density: seal.density,
          }),
        );
      } else {
        const repel = rules.protection.repel;
        lines.push(line('protect', repel.product, area, repel.rate, repel.coats[0]));
      }
    } else if (isDirekt && decor.over.includes(finish)) {
      pending.push({ id: 'metallicProtection', key: null });
    } else {
      if (finishLayer.basis === 'powder') {
        const seal = rules.protection.sealPore;
        lines.push(line('seal', seal.product, area, seal.rate, 1, { density: seal.density }));
      }
      lines.push(aquaLine(rules, zone, area));
    }

    if (isRustic) {
      notes.push('noteRustic');
    }
    if (zone.type === 'bath-floor') {
      notes.push('noteSlip');
    }
    if (zone.type === 'bath-wall' || zone.type === 'bath-floor') {
      notes.push('noteBath');
    }
    if (zone.type === 'floor-out') {
      notes.push('noteExterior');
    }
    if (config.shower) {
      notes.push('noteShower');
    }
    const typeNote = { stairs: 'noteStairs', worktop: 'noteWorktop', garage: 'noteGarage' }[
      zone.type
    ];
    if (typeNote) {
      notes.push(typeNote);
    }

    return { lines, notes, pending, review: REVIEW_SUPPORTS.has(zone.support) };
  };

  const STEP_ORDER = ['prep', 'reinforce', 'base', 'finish', 'pigment', 'decor', 'seal', 'protect'];
  const order = (step) => STEP_ORDER.indexOf(step);

  /** Pasa una cantidad a la unidad del envase (kg ↔ L con la densidad de la línea). */
  const toPackUnit = (amount, unit, packUnit, density = 1) => {
    if (unit === 'kg' && packUnit === 'L') {
      return amount / density;
    }
    if (unit === 'L' && packUnit === 'kg') {
      return amount * density;
    }

    return amount;
  };

  /** Comparación por orden: el primer criterio distinto decide (redondeo a céntimos). */
  const isBetter = (score, current) => {
    for (let i = 0; i < score.length; i += 1) {
      const a = Math.round(score[i] * 100);
      const b = Math.round(current[i] * 100);
      if (a !== b) {
        return a < b;
      }
    }

    return false;
  };

  /**
   * Envases completos para cubrir `need`: la combinación de formatos que mejor se ajusta (la que
   * menos sobra); a igualdad, la más barata y con menos envases.
   */
  const choosePacks = (need, packs) => {
    const sorted = [...packs].sort((a, b) => b.size - a.size);
    const priced = sorted.every((pack) => pack.price > 0);
    let best = null;

    const visit = (index, counts, supplied, cost) => {
      if (index === sorted.length) {
        if (supplied + 1e-9 < need) {
          return;
        }
        const total = counts.reduce((sum, count) => sum + count, 0);
        const score = [supplied, priced ? cost : 0, total];
        if (best === null || isBetter(score, best.score)) {
          best = { score, counts: [...counts], supplied, cost };
        }
        return;
      }
      const pack = sorted[index];
      const missing = Math.max(0, need - supplied);
      const max =
        index === sorted.length - 1
          ? Math.ceil(missing / pack.size - 1e-9)
          : Math.ceil(need / pack.size - 1e-9);
      const min = index === sorted.length - 1 ? max : 0;
      for (let count = min; count <= max; count += 1) {
        counts[index] = count;
        visit(index + 1, counts, supplied + count * pack.size, cost + count * pack.price);
      }
    };

    if (sorted.length === 0 || need <= 0) {
      return { items: [], supplied: 0, cost: 0 };
    }
    visit(0, [], 0, 0);

    return {
      items: sorted
        .map((pack, i) => ({ pack, count: best.counts[i] }))
        .filter((item) => item.count > 0),
      supplied: best.supplied,
      cost: best.cost,
    };
  };

  /** Envases del producto para el color o acabado pedido (o el primero que tenga). */
  const packsFor = (product, variant) => {
    const packs = product?.packs ?? [];
    const variants = [...new Set(packs.map((pack) => pack.variant).filter(Boolean))];
    if (variants.length === 0) {
      return { packs, variant: null };
    }
    const chosen = variants.includes(variant) ? variant : variants[0];

    return { packs: packs.filter((pack) => pack.variant === chosen), variant: chosen };
  };

  /**
   * Lista de compra de todas las zonas: referencias idénticas sumadas, margen, envases, agua y
   * sobrante. Quartz Sand: un saco por cada 25 kg de Zement Prime 2K previstos.
   */
  const shoppingList = (rules, products, plans, margin) => {
    const factor = 1 + Math.max(0, margin) / 100;
    const rows = new Map();

    for (const plan of plans) {
      for (const item of plan.lines) {
        const id = `${item.key}|${item.variant ?? ''}|${item.mix ?? ''}`;
        const row = rows.get(id) ?? { ...item, qty: [0, 0], waterQty: [0, 0] };
        // El margen de obra (recortes, pérdidas al mezclar y extender) no se aplica a lo que ya
        // lleva su propia reserva (la malla, con el solape).
        const f = item.noMargin ? 1 : factor;
        row.qty = [row.qty[0] + item.qty[0] * f, row.qty[1] + item.qty[1] * f];
        row.pigmentQty = (row.pigmentQty ?? 0) + item.qty[1] * f * (item.pigment ?? 0);
        if (item.water) {
          row.waterQty = [
            row.waterQty[0] + item.qty[0] * f * item.water[0],
            row.waterQty[1] + item.qty[1] * f * item.water[1],
          ];
        }
        rows.set(id, row);
      }
    }

    const sand = rules.prep.prime2k.sand;
    const resin = [...rows.values()].find((row) => row.key === rules.prep.prime2k.product);
    if (resin) {
      const sacks = Math.ceil(resin.qty[1] / sand.resinKgPerSack - 1e-9);
      const sackSize = products[sand.product]?.packs[0]?.size ?? sand.resinKgPerSack;
      rows.set(`${sand.product}|`, {
        step: 'reinforce',
        key: sand.product,
        unit: 'kg',
        variant: null,
        qty: [sacks * sackSize, sacks * sackSize],
        waterQty: [0, 0],
        derived: 'sand',
      });
    }

    const list = [...rows.values()]
      .sort((a, b) => order(a.step) - order(b.step))
      .map((row) => {
        const product = products[row.key];
        const { packs, variant } = packsFor(product, row.variant);
        const packUnit = packs[0]?.unit ?? (row.unit === 'm2' ? 'm²' : row.unit);
        const need = toPackUnit(row.qty[1], row.unit, packUnit, row.density);
        const needMin = toPackUnit(row.qty[0], row.unit, packUnit, row.density);
        const target = (needMin + need) / 2;
        // Con consumo en rango, el agua también se da para el consumo medio que se compra.
        const waterQty =
          need - needMin > 1e-9
            ? Array(2).fill((row.waterQty[0] + row.waterQty[1]) / 2)
            : row.waterQty;
        const purchase = product ? choosePacks(target, packs) : { items: [], supplied: 0, cost: 0 };

        return {
          ...row,
          variant,
          product,
          packUnit,
          need: [needMin, need],
          target,
          packs: [...packs].sort((a, b) => b.size - a.size),
          waterQty,
          purchase,
          leftover: Math.max(0, purchase.supplied - target),
        };
      });

    return withPigment(rules, products, list);
  };

  /**
   * Botes de pigmento: uno por envase de lo que va pigmentado. Si un producto solo va pigmentado
   * en parte (una base que también se da sin color), cuenta la parte proporcional de sus
   * envases, redondeada hacia arriba. Se separan por tipo (Aqua Mix, Direkt 1K, Direkt 2K): cada
   * uno lleva un pigmento distinto.
   */
  const withPigment = (rules, products, list) => {
    const rule = rules.pigment;
    if (!rule) {
      return list;
    }
    const types = {};
    for (const row of list) {
      if (!(row.pigmentQty > 0) || row.qty[1] <= 0) {
        continue;
      }
      const packs = row.purchase.items.reduce((sum, item) => sum + item.count, 0);
      const pots = Math.ceil(
        packs * Math.min(1, row.pigmentQty / row.qty[1]) * rule.perPack - 1e-9,
      );
      const type = rule.types[rules.layers[row.key]?.basis] ?? 'mix';
      types[type] = (types[type] ?? 0) + pots;
    }
    const pots = Object.values(types).reduce((sum, count) => sum + count, 0);
    if (pots === 0) {
      return list;
    }
    const product = products[rule.product];
    const packs = product?.packs ?? [];
    const size = packs[0]?.size ?? 1;
    const purchase = product
      ? {
          items: [{ pack: packs[0], count: pots }],
          supplied: pots * size,
          cost: pots * (packs[0]?.price ?? 0),
        }
      : { items: [], supplied: 0, cost: 0 };
    const row = {
      step: 'pigment',
      key: rule.product,
      coats: 1,
      unit: packs[0]?.unit ?? 'u',
      variant: null,
      water: null,
      qty: [pots * size, pots * size],
      waterQty: [0, 0],
      derived: 'pigment',
      pigments: { pots, types },
      product,
      packUnit: packs[0]?.unit ?? 'u',
      need: [pots * size, pots * size],
      target: pots * size,
      packs: packs.slice(0, 1),
      purchase,
      leftover: 0,
    };
    const at = list.findIndex((item) => order(item.step) > order('pigment'));

    return at === -1 ? [...list, row] : [...list.slice(0, at), row, ...list.slice(at)];
  };

  window.ZementPlannerCalc = { zonePlan, supportBase, shoppingList, choosePacks };
})();
