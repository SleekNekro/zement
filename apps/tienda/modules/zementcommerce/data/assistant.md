# Conocimiento de Zement para el asistente

Fuente: respuestas del equipo técnico, web, catálogo y manual técnico de Zement. Generado por apps/tienda/catalog/scripts/build_assistant.py: no editar a mano.

Las fichas técnicas no están en este conocimiento. Si el cliente pide un dato que solo da la ficha (resistencias, normas, tiempos concretos de un producto), dile que puede descargar la ficha técnica y la hoja de seguridad en la página del producto en la tienda, o pasa la consulta al equipo.

## El sistema de microcemento

```json
[
 {
  "id": "microcemento",
  "slug": "microcemento",
  "name": "Sistema de microcemento Zement",
  "audience": "Para aplicadores profesionales y para proyectos de suelos, paredes, baños y cocinas que buscan una superficie continua.",
  "summary": "Cuatro capas sobre el soporte existente: preparación, base, acabado y protección. La base y el acabado se hacen con microcemento Zement, en cuatro familias —Aqua Mix, Direkt 1K, Direkt 2K y Direkt Pro 2K— que eliges según la zona y cómo prefieras trabajar. Cada producto se compra por separado en la tienda.",
  "shopQuery": "microcemento",
  "products": [
   {
    "code": "Z.01",
    "layer": "Preparación",
    "name": "Zement Prime",
    "benefit": "Imprimación selladora y consolidante al agua: regula la absorción del soporte y mejora el anclaje.",
    "sku": "TODO",
    "formats": "Garrafa de 5 L · 25 L",
    "shopPath": "z/p/zement-prime"
   },
   {
    "code": "Z.02",
    "layer": "Base",
    "name": "Basis 0,4 Aqua Mix",
    "benefit": "Microcemento de base con cuarzos micronizados: da cuerpo al sistema y no precisa lijado.",
    "sku": "TODO",
    "formats": "Cubo de 20 kg",
    "shopPath": "z/p/basis-0-4-aqua-mix"
   },
   {
    "code": "Z.03",
    "layer": "Acabado",
    "name": "Fein 0,02/0,06 Aqua Mix",
    "benefit": "Acabado fino con efecto aguas, en dos manos sobre la base.",
    "sku": "TODO",
    "formats": "Cubo de 15 kg",
    "shopPath": "z/p/fein-0-02-0-06-aqua-mix"
   },
   {
    "code": "Z.04",
    "layer": "Protección",
    "name": "Protect Aqua 2K",
    "benefit": "Barniz acrílico alifático al agua, bicomponente: no amarillea y resiste el tránsito; mate, satinado o brillo.",
    "sku": "TODO",
    "formats": "Componente A 3 kg + B 1 kg",
    "shopPath": "z/p/protect-aqua-2k"
   }
  ],
  "specs": [
   {
    "label": "Rendimiento por capa (kg/m²)",
    "values": [
     "0,05 (20 m²/kg)",
     "0,9",
     "0,3",
     "0,08–0,12 (8–12 m²/kg)"
    ],
    "highlight": true
   },
   {
    "label": "Número de capas",
    "values": [
     "1",
     "1–2",
     "2",
     "2–5"
    ],
    "highlight": false
   },
   {
    "label": "Secado entre capas",
    "values": [
     "4 h mín.",
     "≈ 2 h (fresco sobre fresco)",
     "6 h mín. (24 h por capa)",
     "6 h mín. (24 h por capa)"
    ],
    "highlight": true
   },
   {
    "label": "Envases",
    "values": [
     "5 L · 25 L",
     "20 kg",
     "15 kg",
     "3 kg + 1 kg"
    ],
    "highlight": false
   }
  ],
  "steps": [
   {
    "title": "Preparación del soporte",
    "text": "El soporte debe estar sano, seco y limpio, sin polvo, pintura, grasa, cal ni lechadas, y con desviaciones de planeidad de 3 mm como máximo con regla de 2 m. Grietas y desperfectos se reparan con Zement Repair, con malla de fibra de vidrio de 80 g entre capas si el soporte está muy deteriorado.",
    "time": "Mortero: 4 h entre capas; > 6 días hasta revestir",
    "code": ""
   },
   {
    "title": "Imprimación",
    "text": "Remover y aplicar Zement Prime a brocha, rodillo o pulverizador en una capa uniforme, sin encharcar: unos 50 g de producto por m², diluido en 3 a 5 partes de agua según la porosidad del soporte.",
    "time": "Mín. 4 h antes de la siguiente capa",
    "code": "Z.01"
   },
   {
    "title": "Capas de base",
    "text": "Mezclar Basis con agua hasta formar una pasta y extenderla a llana. Espesor máximo por capa de 0,5 a 1 mm; consumo aproximado de 0,9 kg/m² por capa. En suelos y sobre azulejo, antes dos manos de Basis Grob 0,6 (1,2 kg/m² por capa); entre manos de base, unas 2 h.",
    "time": "Vida de la mezcla: 2 h",
    "code": "Z.02"
   },
   {
    "title": "Capas de acabado",
    "text": "Mezclar Fein con agua hasta obtener una pasta homogénea y aplicarlo en 2 manos, con efecto aguas. Espesor de 0,1 a 0,5 mm por capa; consumo aproximado de 0,3 kg/m² por capa.",
    "time": "Vida de la mezcla: 2 h",
    "code": "Z.03"
   },
   {
    "title": "Sellado y protección",
    "text": "Si la última capa es en polvo, antes una mano de Zement Seal Pore. Mezclar los dos componentes de Protect Aqua 2K a bajas revoluciones, sin espumar, y aplicar en capa uniforme. Antes de cada mano, comprobar que la anterior esté completamente seca. Con rasqueta, de 3 a 5 manos; con rodillo o pistola, 2 o 3.",
    "time": "Tacto: 1 h · repintado: desde 6 h",
    "code": "Z.04"
   }
  ],
  "colors": "Disponible en una amplia gama de colores.",
  "documents": [
   {
    "kind": "technical",
    "label": "Ficha técnica del sistema",
    "href": ""
   },
   {
    "kind": "safety",
    "label": "Hojas de seguridad",
    "href": ""
   }
  ],
  "faqs": [
   {
    "question": "¿Sobre qué superficies se puede aplicar el sistema?",
    "answer": "Sobre soportes firmes y con mordiente: hormigón, morteros, revocos, yeso y cerámica, en suelos y paredes, en interior y exterior. El soporte debe estar sano, seco y limpio; las grietas se reparan antes con Zement Repair."
   },
   {
    "question": "¿Qué diferencia hay entre Aqua Mix, Direkt 1K, Direkt 2K y Direkt Pro 2K?",
    "answer": "Cómo se trabajan. Aqua Mix es en polvo y se mezcla con agua en obra; con él se hace la base. Direkt 1K es listo al uso: abres el cubo y aplicas. Direkt 2K lleva endurecedor y da más dureza, para suelos de mucho uso y escaleras. Direkt Pro 2K es autonivelante, solo para suelos de interior. Sobre una base en polvo, antes de Direkt 2K o Pro 2K va una mano de Zement Latex Flex diluido 1:1."
   },
   {
    "question": "¿Se puede aplicar en baños y duchas?",
    "answer": "Sí: las fichas técnicas recogen su uso sobre el alicatado de baños y cocinas. En zonas húmedas, la protección final es imprescindible: en baños y duchas se usa Protect Aqua 2K."
   },
   {
    "question": "¿Cuánto material necesito para mi superficie?",
    "answer": "Consumo aproximado por capa y m²: Basis 0,9 kg y Fein 0,3 kg. Zement Prime rinde unos 20 m²/kg y Protect Aqua 2K, de 8 a 12 m²/kg. Por ejemplo, 20 m² con dos manos de Fein necesitan unos 12 kg de acabado. El consumo real depende del soporte."
   }
  ],
  "shopPath": "z/c/microcemento"
 }
]
```

## Productos

### Familia: Correctores
Morteros, ligantes y mallas para reparar, nivelar, impermeabilizar y reforzar el soporte.

### Zement Repair 10 (clave: zement-repair-10)
Qué es: Mortero de reparación y nivelación resistente a compresión.
Formatos a la venta: Cubo de 20 kg.

### Zement Repair 20 (clave: zement-repair-20)
Qué es: Mortero de reparación y nivelación de gran espesor.
Formatos a la venta: Cubo de 20 kg.

### Zement Repair 40 (clave: zement-repair-40)
Qué es: Mortero de reparación y nivelación de muy gran espesor.
Formatos a la venta: Cubo de 20 kg.

### Zement Flex Sanitary (clave: zement-flex-sanitary)
Qué es: Mortero cementoso flexible e impermeable bicomponente.
Formatos a la venta: Cubo de 5 kg.

### Zement Latex Flex (clave: zement-latex-flex)
Qué es: Ligante en dispersión acuosa para consolidar y anclar soportes.
Formatos a la venta: Garrafa de 5 L.

### zement-latex-pro (clave: zement-latex-pro)
Formatos a la venta: Bote de 8 kg.

### kit-repair-10-latex-flex (clave: kit-repair-10-latex-flex)
Formatos a la venta: Kit de 20 kg + 5 L.

### Malla 160G (clave: malla-160g)
Qué es: Malla de fibra de vidrio para reforzar sistemas de microcemento.
Formatos a la venta: Rollo de 50 m².

### Malla 80G (clave: malla-80g)
Qué es: Malla de fibra de vidrio para reforzar sistemas de microcemento.
Formatos a la venta: Rollo de 50 m².

### Zement Latex (clave: zement-latex)
Qué es: Resina acrílica en dispersión para microcementos bicomponentes.
No está a la venta en la tienda ahora mismo.

### Familia: Niveladores de soporte

### Zement Level Floor (clave: zement-level-floor)
Qué es: Mortero autonivelante decorativo coloreado para interior.
Formatos a la venta: Saco de 25 kg.

### Familia: Imprimaciones acrílicas
Al agua: Zement Prime sella y consolida el soporte; Prime Tack y Prime Grip, además, dan elasticidad y adherencia a los morteros.

### Zement Prime (clave: zement-prime)
Qué es: Imprimación selladora y consolidante al agua.
Formatos a la venta: Garrafa de 5 kg, Bote de 1 kg.

### Zement Prime Tack (clave: zement-prime-tack)
Qué es: Dispersión acrílica al agua para imprimación y morteros.
Formatos a la venta: Garrafa de 5 kg.

### Zement Prime Grip (clave: zement-prime-grip)
Qué es: Dispersión acrílica al agua para imprimación y morteros.
Formatos a la venta: Cubo de 5 kg.

### Familia: Imprimaciones epoxídicas
Para soportes húmedos o en inmersión: Zement Seal 2K hace de barrera de vapor, y la arena de cuarzo Zement Quartz Sand refuerza el anclaje.

### Zement Seal 2K (clave: zement-seal)
Qué es: Imprimación epoxi bicomponente 100 % sólidos, barrera de vapor.
Formatos a la venta: Garrafa de 5 L.

### Zement Prime 2K (clave: zement-prime-2k)
Qué es: Recubrimiento epoxi bicomponente al agua, autonivelante.
Formatos a la venta: Kit de 5 kg.

### Zement Quartz Sand (clave: zement-quartz-sand)
Qué es: Arena de cuarzo pura y seca, granulometría 0,6 mm.
Formatos a la venta: Saco de 25 kg.

### Familia: Imprimaciones poliuretánicas
Zement Prime PU 2K: imprimación de poliuretano, bicomponente y al agua, para soportes porosos y muy absorbentes. Se diluye con dos partes de agua y no amarillea.

### Zement Prime PU 2K (clave: zement-prime-pu-2k)
Qué es: Imprimación bicomponente al agua para soportes porosos.
Formatos a la venta: Kit de 14+1 kg.

### Familia: En polvo (Aqua Mix)
Lo mezclas con agua: base (Basis y Basis Grob) y acabados medio (Mittel) y fino (Fein).

### Basis Grob 0,6 Aqua Mix (clave: basis-grob-0-6-aqua-mix)
Qué es: Microcemento monocomponente.
Formatos a la venta: Cubo de 20 kg.

### Basis 0,4 Aqua Mix (clave: basis-0-4-aqua-mix)
Qué es: Microcemento monocomponente.
Formatos a la venta: Cubo de 20 kg.

### Mittel 0,2 Aqua Mix (clave: mittel-0-2-aqua-mix)
Qué es: Microcemento monocomponente.
Formatos a la venta: Cubo de 20 kg, Cubo de 5 kg.

### Fein 0,02/0,06 Aqua Mix (clave: fein-0-02-0-06-aqua-mix)
Qué es: Microcemento monocomponente.
Formatos a la venta: Cubo de 15 kg, Cubo de 5 kg.

### basis-grob-pro (clave: basis-grob-pro)
Formatos a la venta: Kit de 20+8 kg.

### mittel-grob-pro (clave: mittel-grob-pro)
Formatos a la venta: Kit de 20+8 kg.

### Familia: Listo al uso 1K (Direkt 1K)
Listo al uso: abres el cubo y aplicas, en base (Basis) o en acabado medio (Mittel) y fino (Fein).

### Basis Grob Direkt 1K (clave: basis-grob-direkt-1k)
Qué es: Microcemento monocomponente listo al uso.
Formatos a la venta: Cubo de 20 kg.

### Basis Direkt 1K (clave: basis-direkt-1k)
Qué es: Microcemento monocomponente listo al uso.
Formatos a la venta: Cubo de 20 kg.

### Mittel Direkt 1K (clave: mittel-direkt-1k)
Qué es: Microcemento monocomponente listo al uso.
Formatos a la venta: Cubo de 20 kg, Cubo de 5 kg.

### Fein Direkt 1K (clave: fein-direkt-1k)
Qué es: Microcemento monocomponente listo al uso.
Formatos a la venta: Cubo de 15 kg, Cubo de 5 kg.

### Familia: Listo al uso 2K (Direkt 2K)
Bicomponente, con endurecedor: gran dureza y resistencia para suelos y paredes, en base y acabados medio y fino.

### Basis Direkt 2K (clave: basis-direkt-2k)
Qué es: Microcemento bicomponente.
Formatos a la venta: Kit de 20 kg.

### Mittel Direkt 2K (clave: mittel-direkt-2k)
Qué es: Microcemento bicomponente.
Formatos a la venta: Kit de 20 kg, Kit de 5 kg.

### Fein Direkt 2K (clave: fein-direkt-2k)
Qué es: Microcemento bicomponente.
Formatos a la venta: Kit de 14+1 kg, Kit de 5 kg.

### Familia: 2K Pro floor (Direkt Pro 2K)
Autonivelante para suelos: se extiende solo y deja una superficie continua y uniforme, de 1 a 3 mm por capa.

### Fein Direkt Pro 2K (clave: fein-direkt-pro-2k)
Qué es: Microcemento autonivelante bicomponente.
Formatos a la venta: Kit de 14+1 kg.

### Mittel Direkt Pro 2K (clave: mittel-direkt-pro-2k)
Qué es: Microcemento autonivelante bicomponente.
No está a la venta en la tienda ahora mismo.

### Familia: Barnices y tapaporos
La última capa: protegen el microcemento y otros pavimentos del agua, las manchas y el tránsito.

### Zement Seal Pore (clave: zement-seal-pore)
Qué es: Sellador acrílico alifático al agua para pavimentos.
Formatos a la venta: Garrafa de 5 L.

### Protect Aqua 2K (clave: protect-aqua-2k)
Qué es: Barniz acrílico alifático bicomponente al agua.
Formatos a la venta: Kit de 3+1 kg.

### Protect Repel (clave: protect-repel)
Qué es: Hidro-oleofugante de base agua para piedra y mortero.
Formatos a la venta: Garrafa de 5 kg.

### Protect Sanitary 2K (clave: protect-sanitary-2k)
Qué es: Revestimiento epoxi bicomponente sin disolvente.
No está a la venta en la tienda ahora mismo.

### Protect Diluent (clave: protect-diluent)
Qué es: Disolvente de evaporación media-lenta para poliuretanos.
No está a la venta en la tienda ahora mismo.

### Familia: Veladuras
Metallic Lasur: veladura en Gold, Silver, Copper o Bronze que sella la superficie frente al agua.

### Metallic Lasur (clave: metallic-lasur)
Qué es: Veladura metálica sellante al agua.
Formatos a la venta: Bote de 5 kg, Bote de 2 kg.

### Familia: Metal puro
Zement Metallic: efecto de metal en latón, bronce, cobre, aluminio u óxido.

### Zement Metallic (clave: zement-metallic)
Qué es: Revestimiento de metal puro listo al uso.
Formatos a la venta: Bote de 5 kg, Bote de 2 kg.

### Familia: Metal sintético
Metallic Direkt, acabado de metal sintético. Su ficha técnica está en preparación: pregúntanos si la necesitas.

### metallic-direkt (clave: metallic-direkt)
Formatos a la venta: Bote de 5 kg, Bote de 2 kg.

### Familia: Corcho para revestimientos y pavimentos
Fein y Mittel Kork: acabado liso tipo microcemento, cálido al tacto, para suelos y paredes de interior.

### Fein 0,02/0,06 Kork (clave: fein-0-02-0-06-kork)
Qué es: Revestimiento acrílico con corcho, listo al uso.
Formatos a la venta: Cubo de 12 kg.

### Mittel 0,2 Kork (clave: mittel-0-2-kork)
Qué es: Revestimiento acrílico con corcho, listo al uso.
Formatos a la venta: Cubo de 12 kg.

### Familia: Revestimiento térmico y acústico
Grob 3/4 mm Kork: acabado rugoso para paredes, con la máxima protección térmica y acústica.

### Grob 3/4 mm Kork (clave: grob-3-4-mm-kork)
Qué es: Revestimiento acrílico con corcho, listo al uso.
Formatos a la venta: Cubo de 12 kg.

### Familia: Playa de arena
Revestimiento de arena para piscinas tipo playa: aspecto de arena natural, antideslizante en seco y en mojado, y sin mantenimiento.

### Zement Dune 2K (clave: zement-dune)
Qué es: Poliuretano alifático para aglomerar áridos naturales.
Formatos a la venta: Kit de 20 kg.

### Zement Dune 3K (clave: zement-dune-3k)
Qué es: Poliuretano alifático bicomponente para aglomerar piedra decorativa.
Formatos a la venta: Kit de 20 kg.

### Zement Dune Fix (clave: zement-dune-fix)
Qué es: Resina aglutinante para el revestimiento de arena zement dune.
No está a la venta en la tienda ahora mismo.

### Familia: Pigmentos
Zement Color Lab: pigmentos para dar color a tu microcemento y morteros Zement, con carta NCS y colores que puedes mezclar entre sí.

### Zement Color Lab (clave: zement-color-lab)
Qué es: Pastas pigmentarias para morteros y microcementos.
Formatos a la venta: Bote de 250 ml.

## Reglas de la calculadora de proyecto (manual técnico)

Consumos en kg por m² y capa salvo que se diga otra cosa; «source» cita el apartado del manual.

```json
{
 "version": "2026-12-21",
 "margin": {
  "default": 10,
  "max": 30,
  "source": "Manual, «Cómo leer las cantidades»: un margen del 10 % es una hipótesis de planificación, no un consumo oficial"
 },
 "layers": {
  "basis-grob-pro": {
   "rate": 1.68,
   "basis": "resin",
   "source": "Texto de Zement (17/12/2026), descripción de Basis Grob PRO: Basis Grob 0,6 Aqua Mix amasado solo con Zement Latex PRO, sin agua; 1,2 kg de polvo y 0,48 kg de resina por m² y capa (1,68 kg del kit de 20 + 8 kg); no necesita tapaporos de Latex Flex antes de Direkt 2K o Direkt Pro 2K"
  },
  "basis-grob-0-6-aqua-mix": {
   "rate": 1.2,
   "basis": "powder",
   "water": [
    0.25,
    0.25
   ],
   "source": "Apdo. 2: Base Xtreme (polvo) 1,200 kg/m²/capa; agua ≈25 %"
  },
  "basis-0-4-aqua-mix": {
   "rate": 0.9,
   "basis": "powder",
   "water": [
    0.3,
    0.3
   ],
   "source": "Apdo. 2: Base (polvo) 0,900 kg/m²/capa; agua ≈30 %"
  },
  "mittel-0-2-aqua-mix": {
   "rate": 0.6,
   "basis": "powder",
   "water": [
    0.35,
    0.35
   ],
   "source": "Apdo. 2: Medium (polvo) 0,600 kg/m²/capa; agua ≈35 %"
  },
  "fein-0-02-0-06-aqua-mix": {
   "rate": 0.3,
   "basis": "powder",
   "water": [
    0.4,
    0.5
   ],
   "source": "Apdo. 2: Fino (polvo) 0,300 kg/m²/capa; agua ≈40-50 %"
  },
  "basis-direkt-1k": {
   "rate": 0.9,
   "basis": "paste",
   "source": "Apdo. 2: Base (pasta lista al uso) 0,900 kg/m²/capa"
  },
  "mittel-direkt-1k": {
   "rate": 0.6,
   "basis": "paste",
   "source": "Apdo. 2: Medium (pasta lista al uso) 0,600 kg/m²/capa"
  },
  "fein-direkt-1k": {
   "rate": 0.3,
   "basis": "paste",
   "source": "Apdo. 2: Fino (pasta lista al uso) 0,300 kg/m²/capa"
  },
  "basis-direkt-2k": {
   "rate": 0.9,
   "basis": "ab",
   "split": [
    19,
    1
   ],
   "source": "Apdo. 2: Base (A+B) 0,900 kg/m²/capa; kit 19 kg A + 1 kg B"
  },
  "mittel-direkt-2k": {
   "rate": 0.6,
   "basis": "ab",
   "split": [
    19,
    1
   ],
   "source": "Apdo. 2: Medium (A+B) 0,600 kg/m²/capa; kit 19 kg A + 1 kg B"
  },
  "fein-direkt-2k": {
   "rate": 0.5,
   "basis": "ab",
   "split": [
    14,
    1
   ],
   "source": "Apdo. 2: Fino (A+B) 0,500 kg/m²/capa, árido 0,08-0,125 mm; kit 14 kg A + 1 kg B"
  },
  "mittel-direkt-pro-2k": {
   "rate": [
    0.5,
    1
   ],
   "basis": "ab",
   "split": [
    14,
    1
   ],
   "coats": 1,
   "source": "Manual (14/12/2026), cap. 6 y 11: Mittel o Fein Direkt Pro 2K, 0,5-1 kg A+B/m²/mano según espesor y planimetría; 1 o 2 manos según aspecto y regularización (la calculadora cuenta 1, decisión del 21/12/2026); kit 14+1 = 15 kg; no se usa el consumo de la ficha (1,5 kg/mm), sino el del manual"
  },
  "fein-direkt-pro-2k": {
   "rate": [
    0.5,
    1
   ],
   "basis": "ab",
   "split": [
    14,
    1
   ],
   "coats": 1,
   "source": "Manual (14/12/2026), cap. 6 y 11: como Mittel Direkt Pro 2K, 0,5-1 kg A+B/m²/mano, 1 o 2 manos según aspecto; kit 14+1 = 15 kg"
  }
 },
 "prep": {
  "prime": {
   "product": "zement-prime",
   "rate": 0.05,
   "dilution": [
    3,
    5
   ],
   "source": "Apdo. 4 (P1): 50 g de concentrado por m²; 1 parte de producto por 3 a 5 de agua, según porosidad"
  },
  "prime2k": {
   "product": "zement-prime-2k",
   "rate": 1,
   "coats": 1,
   "sand": {
    "product": "zement-quartz-sand",
    "resinKgPerSack": 25,
    "source": "Apdo. 4 (P2): sílice 0,6, un saco por cada cubo de resina de 25 kg A+B"
   },
   "source": "Apdo. 4 (P2): ≈1 kg/m² por capa de A+B, malla de 160 g/m²"
  },
  "repair": {
   "product": "zement-repair-10",
   "rate": 1.5625,
   "coats": 2,
   "water": [
    0.24,
    0.2
   ],
   "resin": {
    "product": "zement-latex-flex",
    "rate": 0.3125,
    "density": 1.03,
    "source": "Apdo. 4 (P3): resina 0,3125 kg/m²/capa (5 kg por kit de 25 kg de polvo); densidad 1,03-1,06 g/cm³ (ficha)"
   },
   "source": "Apdo. 4 (P3): polvo 1,5625 kg/m²/capa (kit de 25 + 5 kg cubre ≈16 m²); agua 6 kg por kit en la primera mano y 5 kg en la segunda; dos manos"
  },
  "mesh": {
   "products": {
    "160": "malla-160g",
    "80": "malla-80g"
   },
   "overlap": 0.1,
   "source": "Apdo. 4: malla preferente de 160 g/m², 80 g/m² con exigencia mínima, doble malla cruzada si el diagnóstico lo justifica; solape ≈10 cm y un 10 % como orientación inicial"
  },
  "coverMesh": {
   "product": "basis-0-4-aqua-mix",
   "source": "Apdo. 4: la malla de 160 g/m² puede exigir una capa adicional de preparación antes del Medium o Fino"
  },
  "crack": {
   "product": "basis-grob-pro",
   "coats": 2,
   "replaces": "basis-grob-0-6-aqua-mix",
   "mesh": "160",
   "source": "Texto de Zement (17/12/2026): sobre soportes fisurados o inestables, Basis Grob PRO; se extiende la malla y se da una primera capa y, seca, una segunda que termina de tapar la malla. La calculadora lo pone sola cuando el soporte tiene fisuras (decisión del 21/12/2026): sustituye a la capa de Basis Grob 0,6 Aqua Mix de la zona o va antes de su base si no la lleva"
  },
  "rustic": {
   "product": "basis-grob-0-6-aqua-mix",
   "source": "Ficha de Basis Grob 0,6 Aqua Mix, «Efecto acabado»: con menos agua (amasado compacto) da un acabado homogéneo, sin aguas, rústico y muy resistente, y sirve como acabado visto. Como acabado, las dos capas de base gruesa del sistema quedan vistas y no lleva otra base (decisión del 21/12/2026); sobre fisuras sigue debajo la reparación (crack)"
  },
  "fineBase": {
   "product": "basis-0-4-aqua-mix",
   "after": [
    "basis-grob-0-6-aqua-mix",
    "basis-grob-pro"
   ],
   "finishes": [
    "fein-direkt-1k",
    "fein-direkt-2k",
    "fein-0-02-0-06-aqua-mix"
   ],
   "source": "Manual (10/12/2026), cap. 6 y 15: Medium va directo sobre Xtreme, sin Base normal; la Base normal se recomienda entre Xtreme y Fino para cubrir el árido grueso"
  },
  "sealer": {
   "product": "zement-latex-flex",
   "rate": 0.05,
   "water": 1,
   "density": 1.03,
   "coats": 1,
   "source": "Manual (14/12/2026), cap. 4 y 6: sobre cualquier preparación Aqua Mix se aplica siempre una mano de Zement Latex Flex diluido 1:1 como tapaporos antes de Direkt 2K o Direkt Pro 2K (50 g de látex + 50 g de agua por m², 24 h antes del acabado); sin él, el aire sale por el acabado y aparecen burbujas. No va bajo Direkt 1K ni Aqua Mix"
  },
  "waterLayer": {
   "product": "fein-direkt-1k",
   "rate": 0.3,
   "coats": 1,
   "over": [
    "mittel-direkt-2k",
    "fein-direkt-2k",
    "mittel-direkt-pro-2k",
    "fein-direkt-pro-2k"
   ],
   "source": "Manual (10/12/2026), cap. 6: para dar aguas sobre Negra o MAX, una última mano de Fino Verde compatible (0,300 kg/m²); lijado a mano con grano 220-240"
  }
 },
 "protection": {
  "sealPore": {
   "product": "zement-seal-pore",
   "rate": 0.05,
   "density": 1.03,
   "source": "Manual (10/12/2026), cap. 8 y anexos: tapaporos puro, 50 g de concentrado por m², solo cuando la última capa es de polvo (Aqua Mix); en fachada, dos manos de 50 g con 6 h entre ellas; peso específico 1,03 g/cm³ (ficha)",
   "facadeCoats": 2
  },
  "aqua": {
   "product": "protect-aqua-2k",
   "split": [
    3,
    1
   ],
   "water": 0.25,
   "methods": {
    "squeegee": {
     "rate": [
      0.05,
      0.07
     ],
     "coats": [
      3,
      4,
      5
     ],
     "default": 3
    },
    "roller": {
     "rate": [
      0.07,
      0.09
     ],
     "coats": [
      2,
      3
     ],
     "default": 3
    },
    "spray": {
     "rate": [
      0.09,
      0.12
     ],
     "coats": [
      2,
      3
     ],
     "default": 3
    }
   },
   "source": "Apdo. 8: A+B sin agua por m² y mano: quitaguas 50-70 g (mínimo 3 manos), rodillo 70-90 g (2 o 3), pistola 90-120 g; mezcla 3 A + 1 B + 1 de agua. El pedido toma el consumo medio (el margen cubre la variación)"
  },
  "repel": {
   "product": "protect-repel",
   "rate": 0.05,
   "coats": [
    1,
    2
   ],
   "source": "Apdo. 7: hidrorrepelente de fachada puro ≈50 g/m² por mano; una mano puede bastar, dos si el acabado lo requiere"
  },
  "pool": {
   "product": "protect-aqua-2k",
   "rateA": 0.05,
   "split": [
    3,
    1
   ],
   "water": 1,
   "coats": 1,
   "source": "Manual (10/12/2026), cap. 7: una mano ligera, hasta 50 g de componente A por m²; mezcla 3 A + 1 B + 4 de agua (B = A/3; agua = A + B)"
  }
 },
 "decor": {
  "metallic-direkt": {
   "rate": 1,
   "coats": 2,
   "over": [
    "mittel-0-2-aqua-mix",
    "fein-0-02-0-06-aqua-mix",
    "mittel-direkt-1k",
    "fein-direkt-1k"
   ],
   "source": "Apdo. 9: metálico decorativo, dos manos de 1 kg/m²; fondo Medium o Fino de polvo o pasta, preferentemente oscuro"
  },
  "zement-metallic": {
   "rate": 0.05,
   "unit": "L",
   "density": 1,
   "coats": 1,
   "source": "Ficha: 50 ml/m² de producto, según soporte; densidad (ISO 8962) aprox. 1 g/cm³"
  },
  "metallic-lasur": {
   "rate": 0.05,
   "unit": "L",
   "density": 1,
   "coats": 1,
   "source": "Ficha: 50 ml/m² de producto, según soporte; densidad (ISO 8962) aprox. 1 g/cm³"
  }
 },
 "pigment": {
  "product": "zement-color-lab",
  "perPack": 1,
  "types": {
   "powder": "mix",
   "paste": "direkt",
   "ab": "direkt2k"
  },
  "source": "Manual, nota del 10/12/2026: un bote de pigmento por cubo; se pigmenta la última mano de base (Extreme o normal) y siempre el acabado. El monocomponente (Aqua Mix), el listo al uso (Direkt 1K) y el listo al uso con catalizador (Direkt 2K) llevan pigmentos distintos. Pendiente: si los envases pequeños (5 kg, 1 kg) llevan también un bote entero, y los nombres de los tres pigmentos (en la tienda hay uno)."
 },
 "pool": {
  "h1": {
   "layers": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "mittel-0-2-aqua-mix",
     2
    ]
   ],
   "source": "Manual (10/12/2026), cap. 7: Tapa Roja, Xtreme → Medium (o Xtreme → Base → Fino), todo de polvo; sin imprimación ni tapaporos"
  },
  "h2": {
   "product": "zement-repair-10",
   "ratePerMm": 1.5,
   "thickness": [
    4,
    4
   ],
   "water": 0.24,
   "source": "Manual (10/12/2026), cap. 7: 1,5 kg de polvo por mm y m²; primera capa de 4-5 mm y segunda de unos 4 mm (8-9 mm); agua 6 kg por saco de 25 kg (0,24); malla en la primera capa",
   "firstMm": [
    4,
    5
   ]
  },
  "fill": {
   "min": 21,
   "best": 28,
   "source": "Manual (10/12/2026), cap. 10: llenar a los 28 días de la última capa cementicia (21 aceptable); 15 días en verano no se ofrece como plazo"
  }
 },
 "timing": {
  "workday": 8,
  "products": {
   "zement-prime": {
    "coat": 4,
    "source": "Ficha: dejar secar al menos 4 horas antes de aplicar el acabado"
   },
   "zement-prime-2k": {
    "coat": 24,
    "source": "Ficha: transitable en 24-48 horas"
   },
   "basis-grob-pro": {
    "coat": 24,
    "source": "Texto de Zement (17/12/2026): la segunda capa, con la primera seca, normalmente al día siguiente; bien seca antes del acabado"
   },
   "zement-repair-10": {
    "coat": 4,
    "next": 144,
    "source": "Ficha: espera entre capas 4 h; sistema: más de 6 días hasta revestir"
   },
   "basis-grob-0-6-aqua-mix": {
    "coat": 2,
    "next": 24,
    "group": "aqua-mix",
    "source": "Manual (10/12/2026), cap. 10: Aqua Mix admite fresco sobre fresco (unas 2 h, en cuanto se puede pisar), salvo Fino sobre Fino fresco; antes de Direkt o del barniz, 24 h"
   },
   "basis-0-4-aqua-mix": {
    "coat": 2,
    "next": 24,
    "group": "aqua-mix",
    "source": "Manual (10/12/2026), cap. 10: Aqua Mix admite fresco sobre fresco (unas 2 h, en cuanto se puede pisar), salvo Fino sobre Fino fresco; antes de Direkt o del barniz, 24 h"
   },
   "mittel-0-2-aqua-mix": {
    "coat": 2,
    "next": 24,
    "group": "aqua-mix",
    "source": "Manual (10/12/2026), cap. 10: Aqua Mix admite fresco sobre fresco (unas 2 h, en cuanto se puede pisar), salvo Fino sobre Fino fresco; antes de Direkt o del barniz, 24 h"
   },
   "fein-0-02-0-06-aqua-mix": {
    "coat": 24,
    "next": 24,
    "group": "aqua-mix",
    "source": "Manual (10/12/2026), cap. 10: Aqua Mix admite fresco sobre fresco (unas 2 h, en cuanto se puede pisar), salvo Fino sobre Fino fresco; antes de Direkt o del barniz, 24 h"
   },
   "basis-direkt-1k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 10: microcementos de un día al otro; 24 h antes de barnizar"
   },
   "mittel-direkt-1k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 10: microcementos de un día al otro; 24 h antes de barnizar"
   },
   "fein-direkt-1k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 10: microcementos de un día al otro; 24 h antes de barnizar"
   },
   "basis-direkt-2k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 10: microcementos de un día al otro; 24 h antes de barnizar"
   },
   "mittel-direkt-2k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 10: microcementos de un día al otro; 24 h antes de barnizar"
   },
   "fein-direkt-2k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 10: microcementos de un día al otro; 24 h antes de barnizar"
   },
   "metallic-direkt": {
    "coat": 24,
    "source": "Equipo técnico (09/12/2026): 24 h entre capas"
   },
   "zement-metallic": {
    "coat": 24,
    "source": "Ficha: secado entre capas antes de lijar ± 24 h"
   },
   "metallic-lasur": {
    "coat": 24,
    "source": "Ficha: la superficie tratada debe quedar sin alteraciones al menos 24 horas"
   },
   "zement-seal-pore": {
    "coat": 6,
    "next": 24,
    "source": "Manual (10/12/2026), cap. 10: tapaporos de fachada, 6 h entre manos; ficha: cada capa seca en unas 24 horas"
   },
   "protect-aqua-2k": {
    "coat": 24,
    "ready": 24,
    "water": 72,
    "furniture": 168,
    "source": "Manual (10/12/2026), cap. 10: 24 h entre manos (6 h solo si las condiciones lo permiten); tras la última: pisar a las 24 h, mojar a los 3 días y muebles a los 7"
   },
   "protect-repel": {
    "coat": 8,
    "before": 720,
    "ready": 8,
    "source": "Ficha: en superficies recién trabajadas, esperar al menos 30 días antes del tratamiento; pulir pasadas 8 horas como mínimo"
   },
   "mittel-direkt-pro-2k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 6 y 10: acabado MAX seco unas 24 h antes de la mano siguiente o del barniz"
   },
   "fein-direkt-pro-2k": {
    "coat": 24,
    "source": "Manual (10/12/2026), cap. 6 y 10: acabado MAX seco unas 24 h antes de la mano siguiente o del barniz"
   }
  }
 },
 "zones": {
  "floor": {
   "base": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "mittel-direkt-1k",
    "fein-direkt-1k",
    "mittel-direkt-2k",
    "fein-direkt-2k",
    "mittel-0-2-aqua-mix",
    "fein-0-02-0-06-aqua-mix",
    "mittel-direkt-pro-2k",
    "fein-direkt-pro-2k",
    "basis-grob-0-6-aqua-mix"
   ],
   "finish": "mittel-direkt-1k",
   "method": "squeegee",
   "decor": true,
   "source": "Apdos. 3 y 6 (A, B): preparación de polvo (Xtreme 2 + Base 1); acabado de pasta, A+B o polvo, 2 capas; MAX (Direkt Pro 2K) solo en suelo interior (Manual (10/12/2026), cap. 6)"
  },
  "wall": {
   "base": [
    [
     "basis-0-4-aqua-mix",
     2
    ]
   ],
   "baseTile": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "fein-direkt-1k",
    "mittel-direkt-1k",
    "fein-0-02-0-06-aqua-mix",
    "mittel-0-2-aqua-mix",
    "basis-grob-0-6-aqua-mix"
   ],
   "finish": "fein-direkt-1k",
   "method": "spray",
   "decor": true,
   "source": "Apdos. 3 y 6 (C, D): Base 2 + acabado 2; sobre azulejo, Xtreme 2 + Base 1 + acabado 2"
  },
  "bath-wall": {
   "base": [
    [
     "basis-0-4-aqua-mix",
     2
    ]
   ],
   "baseTile": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "fein-direkt-1k",
    "mittel-direkt-1k",
    "fein-0-02-0-06-aqua-mix",
    "mittel-0-2-aqua-mix",
    "basis-grob-0-6-aqua-mix"
   ],
   "finish": "fein-direkt-1k",
   "method": "spray",
   "decor": true,
   "source": "Apdo. 6 (D): baño, acabado de pasta preferente; paredes, suelo y ducha se calculan por separado"
  },
  "bath-floor": {
   "base": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "fein-direkt-1k",
    "mittel-direkt-1k",
    "mittel-direkt-2k",
    "fein-direkt-2k"
   ],
   "finish": "fein-direkt-1k",
   "method": "squeegee",
   "decor": false,
   "source": "Apdos. 3 y 6 (D): baño y ducha, acabado de pasta preferente (pasta o A+B en suelos); validar deslizamiento",
   "shower": true
  },
  "floor-out": {
   "base": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "mittel-0-2-aqua-mix",
    "mittel-direkt-2k",
    "basis-grob-0-6-aqua-mix"
   ],
   "finish": "mittel-0-2-aqua-mix",
   "method": "squeegee",
   "decor": false,
   "source": "Apdo. 6 (E, F): todo de polvo, o preparación de polvo con acabado A+B"
  },
  "facade": {
   "base": [
    [
     "basis-grob-0-6-aqua-mix",
     1
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "mittel-0-2-aqua-mix",
    "fein-0-02-0-06-aqua-mix",
    "basis-grob-0-6-aqua-mix"
   ],
   "finish": "mittel-0-2-aqua-mix",
   "facade": true,
   "decor": false,
   "source": "Apdo. 6 (G): Xtreme 1 + Base 1 + Medium 2 de polvo; hidrorrepelente o tapaporos según el protocolo de fachada"
  },
  "stairs": {
   "base": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "mittel-direkt-2k",
    "fein-direkt-2k",
    "mittel-direkt-1k",
    "fein-direkt-1k"
   ],
   "finish": "mittel-direkt-2k",
   "method": "squeegee",
   "decor": false,
   "source": "Manual (10/12/2026), cap. 6: escaleras con base Xtreme y acabado Negra (continuidad de color en huellas y tabicas, descuelga menos) o Verde; MAX no en tabicas"
  },
  "worktop": {
   "base": [
    [
     "basis-0-4-aqua-mix",
     2
    ]
   ],
   "baseTile": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "fein-direkt-1k",
    "mittel-direkt-1k",
    "fein-0-02-0-06-aqua-mix",
    "mittel-0-2-aqua-mix"
   ],
   "finish": "fein-direkt-1k",
   "method": "roller",
   "decor": false,
   "source": "Manual (10/12/2026), cap. 6: encimeras, lavabos y mobiliario en Roja o Verde, con dos o tres manos de Aqua Varnish; base rígida"
  },
  "garage": {
   "base": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ]
   ],
   "finishes": [
    "mittel-direkt-2k",
    "mittel-direkt-1k",
    "fein-direkt-2k",
    "fein-direkt-1k"
   ],
   "finish": "mittel-direkt-2k",
   "method": "squeegee",
   "decor": false,
   "source": "Manual (10/12/2026), cap. 6: garajes con la preparación habitual, acabado Verde o Negra y tres manos de barniz"
  },
  "pool": {
   "pool": true,
   "source": "Apdo. 6 (H1, H2)"
  }
 }
}
```
