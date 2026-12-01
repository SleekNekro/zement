/**
 * «Tu espacio»: al pasar el ratón por una superficie de la foto (paredes y suelo), la enciende en
 * color y la amplía un poco. Qué superficie hay bajo el ratón lo dice un mapa pequeño (data-zone-map:
 * ancho, alto, ids de zona y celdas en RLE «valor×cantidad»), así solo responde sobre la superficie y
 * no sobre lo que tiene delante. Solo con ratón: en táctil no hay hover y la foto se queda como está.
 */
interface ZoneMap {
  width: number;
  height: number;
  zones: string[];
  rle: string;
}

const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

if (canHover) document.querySelectorAll<HTMLElement>('[data-room]').forEach(setupRoom);

function setupRoom(room: HTMLElement): void {
  const zoom = room.querySelector<HTMLElement>('[data-room-zoom]');
  const map = parseMap(room.dataset.zoneMap);
  if (!zoom || !map) return;

  const cells = decode(map);
  const layers = new Map(
    [...room.querySelectorAll<HTMLElement>('[data-zone]')].map((layer) => [
      layer.dataset.zone,
      layer,
    ]),
  );
  let active: string | undefined;
  let frame = 0;

  const show = (zone: string | undefined): void => {
    if (zone === active) return;
    if (active) layers.get(active)?.removeAttribute('data-active');
    active = zone;
    if (zone) layers.get(zone)?.setAttribute('data-active', '');
  };

  room.addEventListener(
    'pointermove',
    (event) => {
      if (event.pointerType !== 'mouse' || frame) return;
      frame = requestAnimationFrame(() => {
        frame = 0;
        // Medir sobre la foto (la base, que no se amplía): el mapa está en sus coordenadas.
        const box = zoom.getBoundingClientRect();
        const x = Math.floor(((event.clientX - box.left) / box.width) * map.width);
        const y = Math.floor(((event.clientY - box.top) / box.height) * map.height);
        const inside = x >= 0 && y >= 0 && x < map.width && y < map.height;
        const value = inside ? (cells[y * map.width + x] ?? 0) : 0;
        show(value > 0 ? map.zones[value - 1] : undefined);
      });
    },
    { passive: true },
  );
  room.addEventListener('pointerleave', () => show(undefined), { passive: true });
}

function parseMap(raw: string | undefined): ZoneMap | undefined {
  if (!raw) return undefined;
  try {
    return JSON.parse(raw) as ZoneMap;
  } catch {
    return undefined;
  }
}

function decode(map: ZoneMap): Uint8Array {
  const cells = new Uint8Array(map.width * map.height);
  let offset = 0;
  for (const run of map.rle.split(',')) {
    const [value = '0', count = '0'] = run.split('x');
    const length = Number(count);
    cells.fill(Number(value), offset, offset + length);
    offset += length;
  }
  return cells;
}
