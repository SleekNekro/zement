# Catálogo de la tienda

El catálogo de PrestaShop se genera a partir de las **fichas técnicas PDF** de Zement (42 fichas × 8 idiomas: ES, EN, DE, FR, IT, PL, NO, FI; edición del 09/12/2026). Cada producto lleva también sus **hojas de seguridad** en PDF. Los PDF no se guardan en Git (≈ 200 MB de fichas y otro tanto de hojas): se pasan como carpetas al importar.

```
catalog/
├── catalog.json          Familias y subfamilias (8 idiomas), tarifa por formato, variantes, descuentos e IVA
├── products/<clave>.json Contenido de cada ficha en los 8 idiomas (generado, no editar a mano)
├── descriptions.json     Descripción comercial de cada producto (titular y párrafo, 8 idiomas)
├── images/<clave>.jpg    Muestra del «efecto acabado» sacada de la ficha (19 productos)
└── scripts/
    ├── extract_sheets.py      PDF → products/*.json + images/
    ├── install-languages.php  Instala los 8 idiomas con sus paquetes oficiales
    ├── stage_pdfs.py          Da a cada PDF (ficha y hoja de seguridad) su nombre estable
    ├── import-catalog.php     Crea o actualiza familias, productos, imagen y PDF por idioma
    ├── import-descriptions.php Actualiza solo los textos de los productos (pnpm tienda:descriptions)
    ├── ZementSheetHtml.php    JSON de la ficha → HTML de la página de producto
    └── import.sh              Prepara los ficheros y lo ejecuta todo en el contenedor
```

## Actualizar el catálogo

1. **Fichas nuevas o corregidas** → regenerar los JSON (necesita PyMuPDF en un entorno virtual):

   ```sh
   python3 -m venv .venv-catalog && .venv-catalog/bin/pip install -r apps/tienda/catalog/scripts/requirements.txt
   .venv-catalog/bin/python -I apps/tienda/catalog/scripts/extract_sheets.py "<carpeta de fichas>" apps/tienda/catalog
   ```

   Los PDF se llaman `<PRODUCTO> <IDIOMA>.pdf` (p. ej. `ZEMENT PRIME ESPAÑOL.pdf`), sueltos o en una subcarpeta por producto. Un producto nuevo hay que añadirlo también a `catalog.json` con su familia. Solo se venden los productos de `catalog.json`: los Protect Solvent (2K, Grip 2K y Metallic 2K) no se comercializan y la extracción se salta sus PDF (`NOT_SOLD`). Si una ficha cambia de nombre, `RENAMED` la guarda con la clave de siempre (la URL de la tienda): `ZEMENT SEAL 2K` → `zement-seal`, `ZEMENT DUNE 2K` → `zement-dune`. Fein y Mittel Direkt Level 2K pasaron a llamarse **Fein y Mittel Direkt Pro 2K** el 09/12/2026 (misma ficha, nombre nuevo): sus claves son ahora `fein-direkt-pro-2k` y `mittel-direkt-pro-2k`; la subfamilia mantiene la clave `direkt-level-2k` para no romper el enlace `z/c/direkt-level-2k`.

   Para revisar una extracción nueva: los 8 idiomas de cada producto deben tener las mismas secciones, bloques y filas. Con las fichas del 09/12/2026 solo difieren, como antes, los envases de Zement Dune 2K y 3K y Zement Level Floor (en algunos idiomas la ficha parte un envase en dos líneas) y un párrafo de Zement Dune 2K. Las fichas nuevas de Zement Seal 2K y Zement Metallic tienen los títulos con las letras espaciadas y más interlineado; la extracción ya los reconoce.

2. **Importar en la tienda local** (idempotente: se puede repetir):

   ```sh
   pnpm tienda:catalog "<carpeta de fichas>" --safety "<carpeta de hojas de seguridad>"
   ```

   Sin `--safety` se importan solo las fichas técnicas y el producto se queda sin hojas de seguridad.

   La carpeta de fichas tiene que llevar todas las fichas vigentes, como carpetas o PDF de verdad: la preparación (`stage_pdfs.py`) no entra en carpetas enlazadas (enlaces simbólicos) y un producto sin su PDF se queda sin ficha técnica en la tienda. Con la tanda del 09/12/2026 son la carpeta `ZEMENT FT` y, sustituyendo o añadiendo a las suyas, las carpetas sueltas `ZEMENT PRIME PU 2K`, `FEIN DIREKT PRO 2K` y `MITTEL DIREKT PRO 2K`. Al terminar, la importación debe avisar solo de que falta Zement Dune Fix.

   **Hojas de seguridad**: se llaman `HOJA DE SEGURIDAD <PRODUCTO> [<COLOR>] <IDIOMA>.pdf`. El producto se reconoce por el nombre de su ficha técnica; lo que sobra es el color (Color Lab y Zement Metallic traen una por color). Se adjuntan como `<clave>-sds-<idioma>.pdf` o `<clave>-sds--<color>-<idioma>.pdf`. En la ficha del producto salen bajo la ficha técnica: «Hoja de seguridad · PDF» con los demás idiomas, o «Hoja de seguridad:» y un enlace por color (en el idioma de la página, si no en inglés). Los colores de Color Lab vienen en español y se traducen en `import-catalog.php` (`SAFETY_COLORS`). El ZIP y el correo de la calculadora (`sheets`) las incluyen solas.

   Con la tanda del 09/12/2026 tienen hoja 38 productos; no la tienen los tres Kork, Protect Repel, Zement Dune Fix ni Metallic Direkt.

   El producto se reconoce por su URL en español (= clave del JSON) y la familia, por su clave (configuración `ZEMENT_CATEGORIES`, clave → id de categoría), así que se pueden renombrar. Al repetir se actualizan textos, familias, imagen, PDF, formatos, variantes, descuentos e IVA; la referencia solo cambia si `catalog.json` trae un valor. Los **precios** no se pisan (ver «Tarifa, formatos, descuentos e IVA»).

3. **Descripciones comerciales** (`descriptions.json`): `{ "<clave>": { "title": {idioma: texto}, "text": {idioma: texto} } }`, texto plano (la importación lo escapa). En `text`, una línea en blanco (`\n\n`) separa párrafos y las líneas que empiezan por `- ` forman una lista. Sustituyen al resumen de la ficha junto al botón de compra; el párrafo «Producto» de la ficha pasa entonces a la pestaña «Descripción». Un producto sin entrada conserva el resumen de la ficha, y uno sin ficha técnica (Metallic Direkt) enseña solo su descripción. Para cargar un cambio de textos sin las carpetas de fichas:

   ```sh
   pnpm tienda:descriptions
   ```

   Textos del 15/12/2026: versión revisada que mandó Zement (PDF «Descripciones de producto revisadas», solo en español; los otros 7 idiomas se tradujeron desde el español). Se aplicaron tal cual salvo:
   - Se quitaron las frases sobre piscinas que remitían a otra empresa (Basis 0,4, Mittel 0,2 y Fein 0,02/0,06 Aqua Mix y Protect Aqua 2K).
   - Mandan las cifras de la ficha técnica donde el PDF no coincidía: Basis Grob 0,6 Aqua Mix (> 70 N/mm², capas de 0,6–1 mm), capas de 0,4–0,8 mm en Basis 0,4 Aqua Mix, Basis Direkt 1K y Basis Direkt 2K, Basis Direkt 2K (> 80 / > 4,5 N/mm²), Mittel Direkt 2K (> 75 N/mm²), Fein Direkt 2K (> 65 / > 5,5 N/mm²), capas de 0,1–0,3 mm en Fein Direkt 1K y 2K, Zement Dune 2K (resina al 5–7 %) y Protect Aqua 2K (acrílico alifático, no poliuretano).
   - Zement Prime: «pistola» → «pulverizador» (como la ficha). Zement Prime Grip: la ficha no dice que se aplique pura, sino que se puede diluir según el soporte. Zement Seal Pore: se rehízo la última frase, que no se entendía.
   - Zement Seal 2K conserva la frase prudente del PDF sobre la inmersión, aunque la ficha la declara apta (decisión del 15/12/2026).
   - 17/12/2026: Basis Grob 0,6 Aqua Mix añade la mezcla con Zement Latex PRO (un cubo por un bote) sobre soportes fisurados o inestables y la consolidación con Zement Prime diluida 1:4 a regadera en soportes muy porosos o arenosos (texto de Zement).
   - La descripción corta puede pasar de los 800 caracteres que permite PrestaShop de serie: la importación sube `PS_PRODUCT_SHORT_DESC_LIMIT` a 2000.
   - «Fein Direkt Level 2K» del PDF es Fein Direkt Pro 2K. Sin texto en el PDF (conservan el resumen de la ficha): Basis Grob Direkt 1K, Protect Sanitary 2K, Protect Diluent, Zement Latex, Mittel Direkt Pro 2K y Zement Dune Fix.

## Familias

Árbol del 01/12/2026 (lista de productos de Zement). Las claves de familia no cambian: los enlaces estables `z/c/<clave>` de la web siguen valiendo.

| Familia (clave)                           | Subfamilias (clave): productos                                                                                                                                                                                                                                                         |
| ----------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Reparadores (`morteros`)                  | Correctores (`correctores`): Repair 10, 20 y 40, Flex Sanitary, Latex Flex, Malla 160G, Malla 80G · Niveladores de soporte (`niveladores`): Zement Level Floor                                                                                                                         |
| Imprimaciones (`imprimaciones`)           | Acrílicas (`imprimaciones-acrilicas`): Prime, Prime Tack, Prime Grip · Epoxídicas (`imprimaciones-epoxidicas`): Seal 2K, Prime 2K, Quartz Sand · Poliuretánicas (`imprimaciones-poliuretanicas`): Prime PU 2K                                                                          |
| Microcemento (`microcemento`)             | En polvo (`aqua-mix`): Basis Grob 0,6, Basis 0,4, Mittel 0,2 y Fein 0,02/0,06 Aqua Mix · Listo al uso (`direkt-1k`): Basis Grob, Basis, Mittel y Fein Direkt 1K · Listo al uso 2K (`direkt-2k`): Basis, Mittel y Fein Direkt 2K · 2K Pro floor (`direkt-level-2k`): Fein Direkt Pro 2K |
| Barnices y tapaporos (`proteccion`)       | Sin subfamilias: Seal Pore, Protect Aqua 2K (acabado mate, satinado o brillo), Protect Repel                                                                                                                                                                                           |
| Metálicos (`metalicos`)                   | Veladuras (`veladuras`): Metallic Lasur (Gold, Silver, Copper, Bronze) · Metal puro (`metal-puro`): Zement Metallic (Brass, Bronze, Copper, Aluminium, Oxide) · Metal sintético (`metal-sintetico`): oculta, sin producto                                                              |
| Aislamiento térmico y acústico (`corcho`) | Corcho para revestimientos y pavimentos (`corcho-pavimentos`): Fein 0,02/0,06 y Mittel 0,2 Kork · Revestimiento térmico y acústico (`corcho-termico`): Grob 3/4 mm Kork                                                                                                                |
| Playa de arena (`piscinas`)               | Sin subfamilias: Zement Dune 2K, Zement Dune 3K                                                                                                                                                                                                                                        |
| Pigmentos (`complementos`)                | Sin subfamilias: Color Lab                                                                                                                                                                                                                                                             |

- **Subfamilias sin página propia** (módulo `zementcommerce`, `ZementSubfamilies.php`): se ven en la página de su familia con el filtro «Gama» aplicado (`/<id>-<familia>?sub=<clave>`). Las URL antiguas de subfamilia redirigen (301) ahí, y el menú «Compra por familia», las migas de pan, «Volver a…» de la ficha y `z/c/<subfamilia>` llevan a la familia filtrada.
- `parent`: la subfamilia cuelga de esa familia. El producto va a su subfamilia (categoría por defecto) y también a la familia, para que la familia liste todos sus productos. El orden de `catalog.json` es el de la tienda (familias, subfamilias y productos dentro de cada una).
- `hidden`: subfamilia creada pero desactivada, a la espera de producto.
- `description`: texto corto de la familia o subfamilia en los 8 idiomas, en tono de tienda y sacado de las fichas: `{ "lead": {idioma: texto}, "points": [ {idioma: texto}, … ] }`. `lead` es una o dos frases (máx. ~200 caracteres); `points` (opcional, 2–3) ayuda a elegir dentro de la familia. La importación lo convierte en `<p>` y `<ul><li>` con el texto escapado (el JSON nunca lleva HTML). Sigue admitiendo el formato antiguo (texto plano por idioma → `<p>`). En la página de familia, la descripción de la gama activa sale bajo el filtro «Gama».
- `name` en un producto con ficha: nombre comercial que sustituye al de la ficha en los 8 idiomas (Zement Seal → **Zement Seal 2K**; Zement Dune → **Zement Dune 2K**). La clave y la URL no cambian.
- `variants`: color (`color`) o acabado (`finish`) del producto, con los nombres de grupo de `variantGroups`. Se crea una combinación por formato y valor, con el precio del formato. Los grupos de atributos se guardan en `ZEMENT_ATTRIBUTE_GROUPS` (la instalación trae un «Color» de demostración que no se usa).
- `photo`: en un producto sin `formats` (sin precio todavía), el envase cuya foto se enseña (`{ "container": "cubo", "size": "20 kg" }` → `images/envases/<clave>--cubo-20-kg.png`).
- `active: false`: producto que no se vende de momento. Se importa desactivado y sin visibilidad (no sale en listados, búsqueda, sistemas ni enlaces estables); no se borra. Ahora: Protect Sanitary 2K, Protect Diluent, Zement Latex, Mittel Direkt Pro 2K y Zement Dune Fix.
- La portada de la tienda enseña las 4 primeras familias (`zementhome`).

## Cómo se ve en la tienda

- **Menú principal**: las 8 familias en el orden de `catalog.json`, con sus subfamilias activas como desplegable (la importación ajusta `MOD_BLOCKTOPMENU_ITEMS` de `ps_mainmenu` y la posición de cada categoría).

- **Resumen** (junto al botón de compra): titular y párrafo de `descriptions.json`; sin descripción comercial, subtítulo de la ficha + párrafo «Producto».
- **Descripción**: cifras destacadas, todas las secciones (tablas, listas, envases, carta de colores NCS) y el aviso legal de la ficha.
- **Ficha técnica**: el PDF del idioma de la página y enlaces a los otros 7 (plantilla `theme/zement/templates/catalog/product.tpl`).
- La extracción se valida comparando la estructura de los 8 idiomas de cada producto (mismas secciones, filas y envases): 0 diferencias el 25/11/2026.

## Pendiente (TODO: contenido real)

- **Productos PRO y kit (17/12/2026)**, sin ficha técnica y con **precio provisional** (no está en la tarifa), ya a la venta:
  - Basis Grob PRO y Mittel Grob PRO, «Kit de 20+8 kg»: 184,52 € con IVA (dado por Zement). Se guarda 152,495868 € sin IVA para que con el 21 % salga 184,52 € justo.
  - Zement Latex PRO, «Bote de 8 kg»: 60,65 € sin IVA (73,39 € con IVA). Calculado como el kit PRO menos el cubo de Basis Grob 0,6 Aqua Mix (152,50 − 91,85).
  - Kit Repair 10 + Latex Flex, «Kit de 20 kg + 5 L»: 94,70 € sin IVA (114,59 € con IVA). Suma del cubo de Repair 10 (54,85) y la garrafa de Latex Flex (39,85).
  - Al tener precio, el panel manda: si se cambia en el back office, la importación lo conserva.

  Textos sacados del «Manual técnico y comercial» de Zement. Fotos montadas con las de los envases:
  - El bote de Zement Latex PRO, con `packaging-photos.mjs --png zement-latex-pro` (pegatina sobre el cubo chato de los botes; sin ficha, el subtítulo sale de `LABEL_SUBTITLES`). Se copia la PNG de `envases-png/` a `envases/` y se borra la JPG.
  - Los dos PRO (cubo + bote de Latex PRO) y el kit (cubo de Repair 10 + garrafa de Latex Flex), con `swift apps/tienda/catalog/scripts/compose-kits.swift`, y después `frame-envases.swift`. Cambiarlas por fotos reales cuando las haya.
  - **Basis Grob PRO** (`basis-grob-pro`, En polvo): un cubo de Basis Grob 0,6 Aqua Mix + un bote de Zement Latex PRO, sin agua (manual: 20 kg + 8 kg, 1,2 kg de polvo y 0,48 kg de resina por m² y capa).
  - **Mittel Grob PRO** (`mittel-grob-pro`, En polvo): lo mismo con Mittel 0,2 Aqua Mix (textura media). El manual no lo trae: sin consumos.
  - **Zement Latex PRO** (`zement-latex-pro`, Correctores): producto nuevo, bote de 8 kg listo al uso (manual). No es el Zement Latex desactivado (resina de Direkt 2K, garrafa de 5 L).
  - **Kit Repair 10 + Latex Flex** (`kit-repair-10-latex-flex`, Correctores): amasada del manual 25 kg + 5 kg + 5 kg de agua, 16 m² por capa. El formato «20 kg + 5 L» sigue la tarifa (cubo de Repair 10 y garrafa de Latex Flex); la ficha de Repair 10 dice saco de 25 kg: confirmar con Zement.

- **Muestras de acabado** (`images/<clave>.jpg`): ampliadas a 1440 × 1440 (la mayor imagen de la tienda, `product_main_2x`) el 17/12/2026, recortadas al centro las que no eran cuadradas. PrestaShop no amplía: una imagen menor sale centrada sobre fondo blanco. Si se vuelven a extraer de las fichas, repetir la ampliación.
- **Productos sin precio** (no están en la tarifa del 27/11/2026): Repair 10, 20 y 40, Flex Sanitary, Dune 2K, Latex Flex, Color Lab, Quartz Sand, Level Floor, Dune 3K, las mallas de 80 y 160 g y Basis Grob Direkt 1K (09/12/2026). Se ven con «Solicitar presupuesto».
- **Zement Prime 2K y Prime PU 2K**: tienen ficha técnica desde el 09/12/2026.
- **Zement Prime PU 2K**: ficha corregida el 09/12/2026 por la tarde (carpeta aparte, `ZEMENT PRIME PU 2K`). El kit pasa de 3 + 1 kg a **14 + 1 kg** (catalizador al 7 %, ≈ 45 L de imprimación por kit) y se vende al mismo precio que el anterior (139,85 €, decisión del 09/12/2026). Al importar, usar esta carpeta en lugar de la de la tanda de la mañana. No tiene foto del kit nuevo todavía: la del de 3 + 1 kg se quitó porque su etiqueta dice «3 kg».
- **Basis Grob Direkt 1K**: producto nuevo de las fichas del 09/12/2026 (cubo de 20 kg, 36 por palé). No está en la tarifa: se ve con «Solicitar presupuesto» hasta tener precio. Su foto de cubo (09/12/2026) se compuso con la etiqueta de Basis Grob 0,6 Aqua Mix y el «DIREKT 1K» de la de Basis Direkt 1K; cambiarla por una foto real cuando la haya.
- **Zement Dune Fix** (desactivado): la tanda del 09/12/2026 no trae su ficha, así que se queda sin PDF.
- **Variantes**: los colores y acabados tienen el precio de su formato; sin referencia propia (SKU) ni foto de cada color. La ficha de Metallic Lasur cita también los colores Black y Pearl, que no están en la lista.
- **Referencias (SKU)**: `null` en todos los formatos.
- **Metallic Direkt**: está en la tarifa, pero aún no tiene ficha técnica. Se vende con nombre, formatos y colores (Gold, Silver, Copper, Bronze); tiene descripción comercial (`descriptions.json`), pero falta el PDF.
- **Formatos de la tarifa que no coinciden con la ficha** (manda la tarifa; revisar las fichas):
  - Mittel Direkt Pro 2K: kit de 14+1 kg en la tarifa; 19 + 1 kg en la ficha.
  - Protect Sanitary 2K: kit de 3+1 kg en la tarifa; 4 + 1 kg en la ficha.
  - Prime: garrafa de 5 kg y bote de 1 kg en la tarifa; garrafas de 5 L y 25 L en la ficha. Prime Tack: garrafa de 5 kg; 5 L y 25 L en la ficha. Prime Grip: solo cubo de 5 kg; también 10 kg en la ficha.
  - Metallic Lasur: botes de 5 y 2 kg en la tarifa; envases de 5 L en la ficha (la de Zement Metallic ya dice botes de 5 y 2 kg).
  - Zement Seal 2K: garrafa de 5 L en la tarifa; envases metálicos (A + B) en la ficha.
  - Formatos nuevos de la tarifa, sin dato en la ficha: cubos de 5 kg de Fein y Mittel (Aqua Mix y Direkt 1K) y kits de 5 kg de Fein y Mittel Direkt 2K.
  - Protectores: la tarifa calcula el €/kg con el diluyente o el agua que se añade en destino («+ 1 L agua», «+ 1 en destino»); el formato que se vende es el kit de 3+1 kg.
- **Palé**: solo el formato principal tiene las unidades por palé (de la ficha). Faltan las de los formatos pequeños y las de los productos cuya ficha no las da.
- **Fotos de producto**: 22 productos no traen imagen en la ficha (imprimaciones, barnices, morteros, aditivos, mallas).
  - Los que se venden en cubo, garrafa o bote llevan una foto de su envase: `node apps/tienda/catalog/scripts/generate-packaging.mjs` (necesita Google Chrome y macOS) la compone sobre fotos reales de los envases, con el logotipo de Zement, la etiqueta de imprenta y un círculo con el acabado del producto. Las fotos base van en `images/envases-base/` (`cubo.webp`, `garrafa.webp`, `tarrina.webp`): es una carpeta local que no se sube a Git. Genera `images/envases/`; después hay que repetir `pnpm tienda:catalog`.
  - Cada formato enseña su envase; la foto del formato principal es la portada.
  - **Desde el 03/12/2026, las fotos son las corregidas a mano** (PNG de 1200 × 1200, una carpeta por familia): `node apps/tienda/catalog/scripts/import-envases.mjs "<carpeta>"` las copia a `images/envases/` (PNG transparentes, sin recuadro en la tienda) con el nombre que busca la importación; `swift apps/tienda/catalog/scripts/frame-envases.swift` les da un encuadre común (desde el 16/12/2026: el envase mayor de cada producto llena la misma caja, los demás envases del producto conservan su tamaño relativo y todos apoyan en el mismo suelo; los de `maxHeight`, como el bote de Zement Latex PRO, no pasan de esa fracción del alto para no verse mayores que un cubo de 20 kg; los productos de `sameTallest`, como Dune 2K y Dune 3K, que comparten el saco de 20 kg, lo enseñan a la misma altura), y después `pnpm tienda:catalog`; la importación las guarda en PNG para conservar la transparencia. Zement Metallic, Metallic Lasur, Metallic Direkt y Protect Aqua 2K llevan una foto por color o acabado (`<clave>--<envase>-<tamaño>--<valor>.png`), y cada combinación enseña la suya. No volver a ejecutar `packaging-photos.mjs` ni `generate-packaging.mjs`, que las pisarían.
  - Faltan los kits (2K y protectores) y los productos sin formato de venta.
- **Nombres de las familias y subfamilias** en EN, DE, FR, IT, PL, NO y FI: traducción propuesta, revisar con Zement.

## Datos comerciales

- [`commerce.json`](commerce.json): consumos y envases (la calculadora de la ficha se quitó el 04/12/2026; los datos se guardan para la calculadora por proyecto pendiente), sistemas en orden de aplicación, productos relacionados y proyectos del asesor de la portada. Cada cifra lleva la frase de la ficha (`source`).
- Tras cambiarlo, o tras volver a extraer las fichas: `pnpm tienda:commerce`. Genera los datos del módulo `zementcommerce` y los aplica en la tienda.

## Tarifa, formatos, descuentos e IVA

Tarifa online de Zement del 27/11/2026: PVP web en euros por envase, **sin IVA**, franco fábrica Castellón; el porte va aparte.

- `formats` (en `catalog.json`): formatos de venta de cada producto, en el orden de la tarifa.
  - `container` (cubo, kit, bote, garrafa) + `size` («20 kg», «14+1 kg») dan el nombre en cada idioma con `formatNames`.
  - `price` es el PVP web sin IVA y `reference`, el SKU (TODO).
  - El primero es el formato principal: da el precio del producto. Con varios, se crean como combinaciones del atributo «Formato».
  - Sin `formats`, el producto no tiene precio: se ve la ficha con «Solicitar presupuesto».
  - **Manda el panel (16/12/2026):** `price` es solo el precio inicial. Un producto que ya tiene precio lo conserva, y cada formato o variante que ya existía conserva su precio final (se reconoce por sus atributos), aunque las combinaciones se rehagan. Solo los productos, formatos y variantes nuevos toman el precio de `catalog.json`. Para volver a poner todos los de la tarifa (pisa los del panel): `pnpm tienda:catalog "<fichas>" --prices-from-catalog`.
  - También dan el formato que se ve en las tarjetas (`build_commerce.py`).
- `pallet`: unidades del formato principal en un palé, según la ficha (17/12/2026: añadidos Zement Level Floor, 48 sacos, y Protect Repel, 72 garrafas; el de Zement Flex Sanitary no vale porque la ficha lo da para el saco de 20 kg).
- `discounts`: sin descuentos por tipo de cliente (16/12/2026): todos pagan el PVP web. Palé sin descuento en la tienda (`pallet`: null; el precio de palé lo envían los comerciales desde el 15/12/2026, la tarifa daba −22 %).
  - Si `discounts.pallet` tuviera valor, se crea un precio específico para todos desde el palé del formato principal. Los cupones no se suman a él (`ZementBestDiscount`).
- `tax`: «IVA 21 % (UE)», el 21 % en los 27 países de la UE; fuera de la UE, sin IVA (exportación).
  - Empresas de otro país de la UE con NIF-IVA válido: 0 % (inversión del sujeto pasivo; decisión del 17/12/2026). Lo aplica el módulo `zementvat` comprobando el NIF-IVA en VIES (`pnpm tienda:vat`; ver config/README.md → IVA intracomunitario).
  - Particulares de otros países de la UE: 21 % mientras sus ventas no pasen de 10.000 € al año (27/11/2026); después, IVA de cada país (OSS). TODO: confirmar también la exportación sin IVA fuera de la UE.
- Tras cambiar la tarifa: `pnpm tienda:catalog "<carpeta de fichas>"` y después `pnpm tienda:commerce`.
