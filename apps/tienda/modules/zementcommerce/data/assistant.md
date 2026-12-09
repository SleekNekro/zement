# Conocimiento de Zement para el asistente

Fuente: fichas técnicas, web y manual técnico de Zement. Generado por apps/tienda/catalog/scripts/build_assistant.py: no editar a mano.

## El sistema de microcemento

```json
[
 {
  "id": "microcemento",
  "slug": "microcemento",
  "name": "Sistema de microcemento Zement",
  "audience": "Para aplicadores profesionales y para proyectos de suelos, paredes, baños y cocinas que buscan una superficie continua.",
  "summary": "Cuatro productos que se aplican en orden sobre el soporte existente: Zement Prime, Basis, Fein y Protect Aqua 2K. Cada capa cumple una función y cada producto se compra por separado en la tienda.",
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
     "TODO",
     "2",
     "1–2"
    ],
    "highlight": false
   },
   {
    "label": "Secado entre capas",
    "values": [
     "4 h mín.",
     "TODO",
     "TODO",
     "6 h mín. (24 h por capa)"
    ],
    "highlight": true
   },
   {
    "label": "Norma de ensayo",
    "values": [
     "TODO",
     "EN 13813 · CT-C50-F15-B2,0",
     "EN 13813 · CT-C50-F15-B2,0",
     "TODO"
    ],
    "highlight": false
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
    "text": "Remover y aplicar Zement Prime a brocha, rodillo o pulverizador en una capa uniforme, sin encharcar; puro o diluido 1/1 a 1/3 con agua según la porosidad del soporte.",
    "time": "Mín. 4 h antes de la siguiente capa",
    "code": "Z.01"
   },
   {
    "title": "Capas de base",
    "text": "Mezclar Basis con agua hasta formar una pasta y extenderla a llana. Espesor máximo por capa de 0,5 a 1 mm; consumo aproximado de 0,9 kg/m² por capa.",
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
    "text": "Mezclar los dos componentes de Protect Aqua 2K a bajas revoluciones, sin espumar, y aplicar en capa uniforme. Si se da una segunda capa, comprobar antes que la anterior esté completamente seca.",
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
    "question": "¿Se puede aplicar en baños y duchas?",
    "answer": "Sí: las fichas técnicas recogen su uso sobre el alicatado de baños y cocinas. En zonas húmedas, la protección final es imprescindible. TODO: confirmar el barniz recomendado para duchas."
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
Formatos a la venta: Cubo de 20 kg.
Mortero de reparación y nivelación resistente a compresión
Datos clave: > 40 MPa Compresión a 28 días; > 5 MPa Flexotracción a 28 días; 1-5 mm Espesor máximo por capa; 1 h Vida de la masa

#### Producto
Mortero resistente a la compresión, para reparar y corregir la planimetría o unir otros soportes. Se aplica en dos capas; en soportes muy deteriorados, con malla de fibra de 80 g entre capas.
- Cemento especial, áridos seleccionados, resinas específicas y aditivos de fraguado rápido.
- Repara e impermeabiliza fisuras; apto en soportes con pequeños movimientos.
- Resistente a aguas agresivas y al agua de mar; apto para recibir pintura o revestimiento.

#### Usos
- Reparación de soportes deteriorados y corrección de la planimetría.
- Rehabilitación de terrazas, balconeras, azoteas y cornisas en exteriores o expuestas a cambios térmicos importantes.
- Impermeabilización en exteriores. Con resina de adición es deformable.
- No incorporar ningún aditivo; si se requiere mayor impermeabilidad, añadir la resina de adición.
- En suelos transitados, el mortero debe quedar siempre protegido.

#### Soportes y preparación
Hormigón, prefabricados de hormigón, revocos, cerámica. Soportes sanos, secos y limpios, sin polvo, pintura, grasa, cal, cera ni lechadas.
Planeidad con desviaciones máximas de 3 mm con regla de 2 m; si no, nivelar con mortero autonivelante.
Soportes que se desmoronan: consolidar con Zement Prime Tack. Muy secos o porosos: humedecer ligeramente o, en casos extremos, imprimar con Zement Prime.

#### Mezcla y aplicación
Amasar el polvo con agua limpia (25-30 % por saco de 25 kg) con agitador eléctrico de bajas revoluciones (aprox. 500 r.p.m.) hasta lograr una masa homogénea.
Aplicar en dos capas de 1-5 mm máx., con malla de fibra de vidrio entre la primera y la segunda capa en terrazas y muros fisurados. Espesor final de 3-4 mm en todos los puntos.
Para mayor elasticidad o plasticidad, añadir resina de adición: 4,5 l de resina + 4,5 l de agua.

#### Recomendaciones
- Temperatura del soporte y de aplicación de 5 a 30 °C. No aplicar con riesgo de lluvia o hielo, ni a pleno sol en época calurosa.
- Las condiciones meteorológicas pueden variar mucho el tiempo abierto de la mezcla.

#### Precauciones especiales
- Contiene cemento: evitar el contacto con ojos y piel y no inhalar el polvo. Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños. Eliminar los envases vacíos conforme a la normativa vigente.

#### Características
Mortero (polvo):
- Composición: Cemento, áridos, resinas y aditivos de fraguado rápido
- Rendimiento: 1,4 kg/mm/m² aprox.
Aplicación:
- Agua de amasado: 25-30 % por saco de 25 kg
- Reposo / vida de la masa: 5 min / 1 h aprox.
- Espesor por capa: 1-5 mm máx.; final 3-4 mm
- Fraguado / entre capas: Inicio 4 h; espera entre capas 4 h
- Repintado o revestido: > 6 días
- Temperatura de aplicación: 5 a 30 °C
Prestaciones:
- Adherencia: > 1 N/mm²
- Retracción restringida: > 1 N/mm²
- Flexotracción / compresión (28 d): > 5 / > 40 N/mm²
- Adherencia tras tiempo abierto: > 0,5 N/mm²
- Deslizamiento: < 0,5 mm
- Formato: Saco de papel de 25 kg; palé de 48 sacos

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Saco de papel de 25 kg
- 48 sacos por palé

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y de la humedad.

#### Mezcla
- Agua: 25-30 % por saco de 25 kg.
- Mezclado: Agitador de bajas revoluciones, aprox. 500 r.p.m.
- Reposo: 5 min tras el amasado.
- Con resina: 4,5 l de resina + 4,5 l de agua.
Los valores pueden variar considerablemente con la temperatura ambiente.

### Zement Repair 20 (clave: zement-repair-20)
Formatos a la venta: Cubo de 20 kg.
Mortero de reparación y nivelación de gran espesor
Datos clave: > 50 MPa Compresión a 28 días; > 6,5 MPa Flexotracción a 28 días; 1-30 mm Espesor máximo por capa; 1 h Vida de la masa

#### Producto
Mortero resistente a la compresión, para reparar y corregir la planimetría o unir cambios de soporte. Se aplica en dos capas; en soportes en mal estado, con malla de fibra de 80 g entre capas.
- Cemento especial, áridos seleccionados, resinas específicas y aditivos de fraguado rápido.
- Repara e impermeabiliza fisuras; apto en soportes con pequeños movimientos.
- Resistente a aguas agresivas y al agua de mar; apto para recibir pintura o revestimiento.

#### Usos
- Reparación de soportes deteriorados y corrección de la planimetría.
- Rehabilitación de terrazas, balconeras, azoteas y cornisas en exteriores o expuestas a cambios térmicos importantes.
- Impermeabilización en exteriores. Con resina de adición es deformable.
- No incorporar ningún aditivo; si se requiere mayor impermeabilidad, añadir la resina de adición.
- En suelos transitados, el mortero debe quedar siempre protegido.

#### Soportes y preparación
Hormigón, prefabricados de hormigón, revocos, cerámica. Soportes sanos, secos y limpios, sin polvo, pintura, grasa, cal, cera ni lechadas.
Planeidad con desviaciones máximas de 3 mm con regla de 2 m; si no, nivelar con mortero autonivelante.
Soportes que se desmoronan: consolidar con Zement Prime Tack. Muy secos o porosos: humedecer ligeramente o, en casos extremos, imprimar con Zement Prime.

#### Mezcla y aplicación
Amasar el polvo con agua limpia (25-30 % por saco de 25 kg) con agitador eléctrico de bajas revoluciones (aprox. 500 r.p.m.) hasta lograr una masa homogénea.
Aplicar en dos capas de 1-30 mm máx., con malla de fibra de vidrio entre la primera y la segunda capa en terrazas y muros fisurados. Espesor final mínimo de 3-4 mm en todos los puntos.
Para mayor elasticidad o plasticidad, añadir resina de adición: 4,5 l de resina + 4,5 l de agua.

#### Recomendaciones
- Temperatura del soporte y de aplicación de 5 a 30 °C. No aplicar con riesgo de lluvia o hielo, ni a pleno sol en época calurosa.
- Las condiciones meteorológicas pueden variar mucho el tiempo abierto de la mezcla.

#### Precauciones especiales
- Contiene cemento: evitar el contacto con ojos y piel y no inhalar el polvo. Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños. Eliminar los envases vacíos conforme a la normativa vigente.

#### Características
Mortero (polvo):
- Composición: Cemento, áridos, resinas y aditivos de fraguado rápido
- Rendimiento: 1,4 kg/mm/m² aprox.
Aplicación:
- Agua de amasado: 25-30 % por saco de 25 kg
- Reposo / vida de la masa: 5 min / 1 h aprox.
- Espesor por capa: 1-30 mm máx.; final mínimo 3-4 mm
- Fraguado / entre capas: Inicio 4 h; espera entre capas 4 h
- Repintado o revestido: > 6 días
- Temperatura de aplicación: 5 a 30 °C
Prestaciones:
- Adherencia: > 2 N/mm²
- Retracción restringida: > 1,5 N/mm²
- Flexotracción / compresión (28 d): > 6,5 / > 50 N/mm²
- Adherencia tras tiempo abierto: > 0,5 N/mm²
- Deslizamiento: < 0,5 mm
- Formato: Saco de papel de 25 kg; palé de 48 sacos

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Saco de papel de 25 kg
- 48 sacos por palé

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y de la humedad.

#### Mezcla
- Agua: 25-30 % por saco de 25 kg.
- Mezclado: Agitador de bajas revoluciones, aprox. 500 r.p.m.
- Reposo: 5 min tras el amasado.
- Con resina: 4,5 l de resina + 4,5 l de agua.
Los valores pueden variar considerablemente con la temperatura ambiente.

### Zement Repair 40 (clave: zement-repair-40)
Formatos a la venta: Cubo de 20 kg.
Mortero de reparación y nivelación de muy gran espesor
Datos clave: > 60 MPa Compresión a 28 días; > 8,5 MPa Flexotracción a 28 días; 2-70 mm Espesor máximo por capa; 1 h Vida de la masa

#### Producto
Mortero resistente a la compresión, para reparar y corregir la planimetría o unir cambios de soporte. Se aplica en dos capas; en soportes en mal estado, con malla de fibra de 80 g entre capas.
- Cemento especial, áridos seleccionados, resinas específicas y aditivos de fraguado rápido.
- Repara e impermeabiliza fisuras; apto en soportes con pequeños movimientos.
- Resistente a aguas agresivas y al agua de mar; apto para recibir pintura o revestimiento.

#### Usos
- Reparación de soportes deteriorados y corrección de la planimetría.
- Rehabilitación de terrazas, balconeras, azoteas y cornisas en exteriores o expuestas a cambios térmicos importantes.
- Impermeabilización en exteriores. Con resina de adición es deformable.
- No incorporar ningún aditivo: el mortero ya incluye su resina correspondiente.
- En suelos transitados, el mortero debe quedar siempre protegido.

#### Soportes y preparación
Hormigón, prefabricados de hormigón, revocos, cerámica. Soportes sanos, secos y limpios, sin polvo, pintura, grasa, cal, cera ni lechadas.
Planeidad con desviaciones máximas de 3 mm con regla de 2 m; si no, nivelar con mortero autonivelante.
Soportes que se desmoronan: consolidar con Zement Prime Tack. Muy secos o porosos: humedecer ligeramente o, en casos extremos, imprimar con Zement Prime.

#### Mezcla y aplicación
Amasar el polvo con agua limpia (25-30 % por saco de 25 kg) con agitador eléctrico de bajas revoluciones (aprox. 500 r.p.m.) hasta lograr una masa homogénea.
Aplicar en dos capas de 2-70 mm, con malla de fibra de vidrio entre la primera y la segunda capa en terrazas y muros fisurados. Espesor final mínimo de 3-4 mm en todos los puntos.
Para mayor elasticidad o plasticidad, añadir resina de adición: 4 l de resina + 4 l de agua.

#### Recomendaciones
- Temperatura del soporte y de aplicación de 5 a 30 °C. No aplicar con riesgo de lluvia o hielo, ni a pleno sol en época calurosa.
- Las condiciones meteorológicas pueden variar mucho el tiempo abierto de la mezcla.

#### Precauciones especiales
- Contiene cemento: evitar el contacto con ojos y piel y no inhalar el polvo. Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños. Eliminar los envases vacíos conforme a la normativa vigente.

#### Características
Mortero (polvo):
- Composición: Cemento, áridos, resinas y aditivos de fraguado rápido
- Rendimiento: 1,7 kg/mm/m² aprox.
Aplicación:
- Agua de amasado: 25-30 % por saco de 25 kg
- Reposo / vida de la masa: 5 min / 1 h aprox.
- Espesor por capa: 2-70 mm; final mínimo 3-4 mm
- Fraguado / entre capas: Inicio 4 h; espera entre capas 4 h
- Repintado o revestido: > 6 días
- Temperatura de aplicación: 5 a 30 °C
Prestaciones:
- Adherencia: > 2,5 N/mm²
- Retracción restringida: > 1,5 N/mm²
- Flexotracción / compresión (28 d): > 8,5 / > 60 N/mm²
- Adherencia tras tiempo abierto: > 0,5 N/mm²
- Deslizamiento: < 0,5 mm
- Formato: Saco de papel de 25 kg; palé de 48 sacos

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Saco de papel de 25 kg
- 48 sacos por palé

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y de la humedad.

#### Mezcla
- Agua: 25-30 % por saco de 25 kg.
- Mezclado: Agitador de bajas revoluciones, aprox. 500 r.p.m.
- Reposo: 5 min tras el amasado.
- Con resina: 4 l de resina + 4 l de agua.
Los valores pueden variar considerablemente con la temperatura ambiente.

### Zement Flex Sanitary (clave: zement-flex-sanitary)
Formatos a la venta: Cubo de 5 kg.
Mortero cementoso flexible e impermeable bicomponente
Datos clave: 60 min Vida de la mezcla; > 20 MPa Resistencia a compresión; 65 % Alargamiento; 2 mm Espesor por capa

#### Producto
Mortero flexible e impermeable de dos componentes, para corregir soportes con fisuras de retracción y para impermeabilizar. Resiste la presión positiva y soporta incluso presiones negativas elevadas.
- Repara e impermeabiliza fisuras; apto en soportes con pequeños movimientos.
- Resistente a aguas agresivas y al agua de mar.
- Proyectable a máquina; apto para recibir pintura o revestimiento.

#### Composición
Componente A: cemento especial, áridos seleccionados, resinas, componentes activos y aditivos. Componente B: resina elástica.
No incorporar ningún aditivo al mortero: ya dispone de su resina.

#### Usos
- Impermeabilización de duchas, baños y piscinas, previa a la colocación del revestimiento cerámico.
- Impermeabilización de muros y estructuras de hormigón sujetos a fisuración, y de depósitos de hormigón para agua.
- Rehabilitación de terrazas, balconeras, voladizos, azoteas y cornisas expuestas a cambios térmicos importantes.
- Revestimiento protector frente al agua y a la agresión química de sales de deshielo, sulfatos y cloruros.

#### Soportes y preparación
Hormigón, prefabricados de hormigón, revocos, cerámica; también mortero, madera, parquet, tarima, yeso o autonivelante.
Soportes sanos, limpios, sin lechadas ni desencofrantes, planos y sin hendiduras. Si hace falta, lavar con agua a presión o chorro de arena.
Reparar huecos y coqueras con mortero reparador, tratar los puntos singulares con malla y humedecer el soporte antes de aplicar.

#### Mezcla y aplicación
Verter en un recipiente limpio el componente B (5 L de resina) con la misma cantidad de agua, y añadir poco a poco el componente A (20 kg). Mezclar unos 3 minutos con agitador mecánico de 300-500 r.p.m.
Aplicar con llana o brocha, máximo 2 mm por capa, con malla de fibra de vidrio de 80 g entre la primera y la segunda capa (2 manos). Solapar la malla al menos 15 cm en los laterales.

#### Recomendaciones
- Espesor final mínimo de 3-4 mm en todos los puntos.
- Temperatura de aplicación de 10 a 30 °C. No aplicar con riesgo de lluvia, hielo o fuerte viento, ni a pleno sol en época calurosa.
- En suelos transitados, el mortero debe quedar siempre protegido.

#### Precauciones especiales
- Contiene cemento: evitar el contacto con ojos y piel y no inhalar el polvo. Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños. Eliminar los envases vacíos conforme a la normativa vigente.

#### Características
Componente A (mortero):
- Densidad aparente / en pasta: 1,3 / 1,6 g/cm³
- Resistencia a compresión: > 20 N/mm²
- Adherencia por tracción: > 1,5 MPa
- Tracción / alargamiento: 1,6 MPa / 65 %
Aplicación:
- Vida de la mezcla: 60 min (reposo tras amasado: 5 min)
- Espesor de aplicación: 2 mm por capa; final 3-4 mm mínimo
- Fraguado / entre capas: Inicio 4 h; espera entre capas 4-5 h
- Espera para llenado del depósito: > 28 días
- Revestido o pintura: > 6 días
- Temperatura de aplicación: 10 a 30 °C
Componente B (resina):
- Densidad a 25 °C / pH: 1,09 kg/l / 8,4
- Viscosidad (25 °C): 1500-2000 mPa·s
- Punto de inflamación: No
- Formato: A: saco de 20 kg (palé de 48 sacos); B: bidón de 5 L

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Componente A: saco de 20 kg
- Componente B: bidón de 5 L

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y de la humedad.

#### Mezcla
- A + B + agua: 20 kg + 5 L + 5 L.
- Mezclado: Unos 3 min, agitador de 300-500 r.p.m.
- Reposo: 5 min tras el amasado.
- Vida de la mezcla: 60 min aprox.
Los tiempos pueden variar considerablemente con la temperatura ambiente.

### Zement Latex Flex (clave: zement-latex-flex)
Formatos a la venta: Garrafa de 5 L.
Ligante en dispersión acuosa para consolidar y anclar soportes
Datos clave: 1:1 Dilución máx. con agua; 21 % Contenido en sólidos; pH 4,0 Reacción ácida; 5 L Garrafa

#### Producto
Ligante en dispersión acuosa, exento de disolventes orgánicos y de productos bituminosos, para la preparación de superficies.
- Líquido lechoso, listo al uso.
- Puro o diluido 1:1 con agua según el soporte.

#### Usos
- Consolidar los soportes que lo requieran.
- Optimizar el anclaje y la compactación de los soportes.
- Aumentar considerablemente la flexotracción del producto al que se añade.

#### Características
Producto:
- Color: Lechoso
- Naturaleza: Ligante en dispersión acuosa, sin disolventes orgánicos ni productos bituminosos
- Peso específico a 20 °C: 1,03-1,06 g/cm³
- pH: 4,0
- Contenido en sólidos: 21 %

#### Presentación
- Zement Latex Flex
- Garrafa de 5 L
- Palé de 144 uds. (1,15 × 1,15 m)

#### Conservación
Entre 5 y 40 °C, en su envase original. No almacenar más de 12 meses.

#### Seguridad e higiene
- No es tóxico, peligroso ni inflamable en condiciones normales de manipulación.
- Se recomienda su uso sin medidas especiales de seguridad, solo con las normas legales de salud laboral.

#### Dilución y uso
- Al uso: Puro o diluido 1:1 con agua corriente.
- Según: Porosidad y naturaleza del soporte y producto de acabado.
- Con Zement Repair: 1 parte de resina por 1 de agua.
Ajustar según el soporte y el producto de acabado.

### Malla 160G (clave: malla-160g)
Formatos a la venta: Rollo de 50 m².
Malla de fibra de vidrio para reforzar sistemas de microcemento
Datos clave: 3,5 × 3,8 mm Luz de malla; 160 g/m² Peso; > 2200 N Resistencia urdimbre (50 mm); 50 m × 1 m Rollo

#### Producto
Malla de fibra de vidrio blanca, de 3,5 × 3,8 mm y 160 g/m², empleada como refuerzo del sistema de aplicación de microcemento.
- Se coloca sobre microcementos, planchas de poliestireno, pavimentos continuos, mármol y otros materiales.
- Suministro en rollos de 50 m × 1 m.

#### Prestaciones
- Gran resistencia mecánica y alargamiento a la rotura.
- Inalterable a los álcalis.
- Ligera y flexible.

#### Características
Malla:
- Material: Fibra de vidrio
- Luz de malla: 3,5 × 3,8 mm
- Peso: 160 g/m²
- Color: Blanco
- Resistencia urdimbre: > 2200 N/50 mm
- Resistencia trama: > 2200 N/50 mm

#### Presentación
- Malla 160G
- Rollo de 50 m × 1 m de ancho

#### Usos
- Refuerzo especial para todo tipo de trabajos con yeso; es la más utilizada en paredes interiores, superficies y puntos singulares.
- Reduce considerablemente el riesgo de fisuración.

#### Modo de empleo
Las mallas de fibra de vidrio refuerzan los puntos singulares de la construcción que acumulan tensiones y pueden provocar fisuras en el revestimiento.
Colocarlas en juntas estructurales, uniones entre distintos materiales, dinteles, forjados…
Situar la malla en el centro del espesor del revestimiento: ni demasiado cerca del soporte ni de la superficie exterior.

#### Colocación
- Posición: Centro del espesor del revestimiento.
- Uniones: Cubrir mín. 20 cm de cada material.
- Solapes: 5-10 cm entre mallas.
Aplicar en juntas, dinteles y forjados.

### Malla 80G (clave: malla-80g)
Formatos a la venta: Rollo de 50 m².
Malla de fibra de vidrio para reforzar sistemas de microcemento
Datos clave: 5 × 5 mm Luz de malla; 80 g/m² Peso; > 750 N Resistencia urdimbre (50 mm); 50 m × 1 m Rollo

#### Producto
Malla de fibra de vidrio blanca, de 5 × 5 mm y 80 g/m², empleada como refuerzo del sistema de aplicación de microcemento.
- Se coloca sobre microcementos, planchas de poliestireno, pavimentos continuos, mármol y otros materiales.
- Suministro en rollos de 50 m × 1 m.

#### Prestaciones
- Gran resistencia mecánica y alargamiento a la rotura.
- Inalterable a los álcalis.
- Ligera y flexible.

#### Características
Malla:
- Material: Fibra de vidrio
- Luz de malla: 5 × 5 mm
- Peso: 80 g/m²
- Color: Blanco
- Resistencia urdimbre: > 750 N/50 mm
- Resistencia trama: > 850 N/50 mm

#### Presentación
- Malla 80G
- Rollo de 50 m × 1 m de ancho

#### Usos
- Refuerzo especial para todo tipo de trabajos con yeso; es la más utilizada en paredes interiores, superficies y puntos singulares.
- Reduce considerablemente el riesgo de fisuración.

#### Modo de empleo
Las mallas de fibra de vidrio refuerzan los puntos singulares de la construcción que acumulan tensiones y pueden provocar fisuras en el revestimiento.
Colocarlas en juntas estructurales, uniones entre distintos materiales, dinteles, forjados…
Situar la malla en el centro del espesor del revestimiento: ni demasiado cerca del soporte ni de la superficie exterior.

#### Colocación
- Posición: Centro del espesor del revestimiento.
- Uniones: Cubrir mín. 20 cm de cada material.
- Solapes: 5-10 cm entre mallas.
Aplicar en juntas, dinteles y forjados.

### Zement Latex (clave: zement-latex)
No está a la venta en la tienda ahora mismo.
Resina acrílica en dispersión para microcementos bicomponentes
Datos clave: 3-5 h Vida de la mezcla; 1,01 kg/l Peso específico; 27 % Sólidos en peso; 5 L Garrafa

#### Producto
Resina polimérica acrílica en dispersión acuosa, a base de polímeros orgánicos. Aporta adherencia, dureza y trabajabilidad a los microcementos bicomponentes Zement Direkt 2K.
- Líquido blanco, de base agua.
- Se mezcla sin problemas con los pigmentos Zement.

#### Usos
- Preparación y mezcla de toda la gama de microcementos bicomponentes (componente líquido B).

#### Prestaciones
- Mayor dureza del microcemento.
- Muy buena trabajabilidad y aplicabilidad.
- Comportamiento perfecto en la mezcla con pigmentos.
- Base agua.

#### Relación de mezcla
Según el producto utilizado. Según la temperatura, la humedad, el sistema de trabajo o las costumbres, pueden adaptarse el secado, la dureza, la trabajabilidad y la granulometría al gusto del cliente.
- Microcemento fino: 1 kg de polvo por 0,25-0,35 l de resina aprox.
- Microcemento grueso: 1 kg de polvo por 0,25-0,35 l de resina aprox.

#### Preparación de la mezcla
En un recipiente de plástico limpio, añadir poco a poco el componente A (sólido: microcemento, en la relación según su granulometría) al componente B (líquido: Zement Latex), con agitador mecánico de bajas revoluciones (300-500 r.p.m.) durante más de 3 minutos.
Dejar reposar unos 10 minutos.
Agitar de nuevo durante más de 2 minutos, hasta lograr una pasta homogénea y sin grumos.

#### Seguridad e higiene
- No es tóxica, peligrosa ni inflamable en condiciones normales de manipulación.
- Se recomienda su uso sin medidas especiales de seguridad, solo con las normas legales de salud laboral.

#### Características
Producto:
- Aspecto: Líquido blanco
- Naturaleza: Dispersión acrílica acuosa de polímeros orgánicos
- Peso específico: 1,01 ± 0,05 kg/l
- Viscosidad: 4 ± 3 P (poise)
- Sólidos en volumen: 24 ± 1 %
- Sólidos en peso: 27 ± 1 %
- Vida de la mezcla: 3-5 h
Presentación y almacenaje:
- Formato: Garrafa de 5 L; palé de 1,15 × 1,15 m con 144 uds.
- Almacenaje: 5 a 40 °C; máx. 12 meses

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Zement Latex
- Garrafa de 5 L

#### Conservación
Entre 5 y 40 °C, en su envase original. No almacenar más de 12 meses.

#### Mezcla con microcemento
- Relación: 1 kg de polvo por 0,25-0,35 l de resina.
- Mezclado: 300-500 r.p.m., más de 3 min.
- Reposo: Unos 10 min.
- Reagitado: Más de 2 min, pasta sin grumos.
Valores aproximados; ajustables según temperatura, humedad y sistema de trabajo.

### Familia: Niveladores de soporte

### Zement Level Floor (clave: zement-level-floor)
Formatos a la venta: Saco de 25 kg.
Mortero autonivelante decorativo coloreado para interior
Datos clave: > 45 MPa Compresión a 28 días; > 12 MPa Flexotracción a 28 días; 5-15 mm Espesor recomendado; 1,2 kg Por m² y mm de espesor

#### Producto
Mortero autonivelante porcelánico, sin retracción y fluido, coloreado en masa según la carta de colores de zement y pensado para acabado visto decorativo.
- Cemento especial, áridos seleccionados, resinas, componentes activos y aditivos.
- Alta planimetría; apto para tráfico ligero y pesado moderado.
- Idóneo para recubrir con microcemento zement, epoxi, poliuretano u otros revestimientos.

#### Usos
- Reparación, nivelación y decoración de suelos en obra nueva o rehabilitación.
- Suelos que requieren una alta planimetría.

#### Soportes y preparación
Autonivelante recrecido, con puente de unión Zement Prime Tack (curado > 48 h), u hormigón o mortero de anhidrita con resistencia a compresión > 25 N/mm²; hormigón nuevo o recrecido, totalmente fraguado (≥ 28 días).
Soporte sólido, duro, seco y exento de polvo, zonas disgregadas, pinturas y aceites. No aplicar sobre hormigones fisurados, degradados o con posibilidad de movimientos.
Hormigón con compresión > 25 N/mm²: fresar hasta que aparezca el árido. Bases débiles: fresar, aspirar y reforzar con endurecedor de silicato. Recrecido curado > 7 días: lijar, abrir poro y aspirar.
Antes del vertido, aplicar 1-2 pasadas de Zement Prime.

#### Mezcla y aplicación
A mano: mezclar un saco de 25 kg con 4,5-5 litros de agua limpia hasta lograr una masa homogénea y sin grumos. Con máquina de proyección: aprox. 18-20 % de agua.
Amasar 2-3 minutos y dejar reposar 2 minutos. Si es necesario, pasar el rodillo de púas para eliminar el aire ocluido y nivelar mejor.
Tras el secado y si se requiere, lijar y aspirar toda la superficie para eliminar lechadas y garantizar la adherencia del acabado. Como protección final, aplicar un barniz al agua.

#### Recomendaciones
- Aplicar de 10 a 30 °C; con el mismo porcentaje de agua en todos los amasados y sin aditivos.
- Respetar los espesores mínimos según el soporte, la junta perimetral (mín. 5 mm) y las juntas de dilatación.
- Contiene cemento: evitar el contacto con ojos y piel y la inhalación del polvo; usar guantes y gafas. Mantener fuera del alcance de los niños.
- Eliminar los envases vacíos conforme a la normativa vigente.

#### Características
Mortero (polvo):
- Composición: Cemento especial, áridos, resinas y aditivos; color según carta de colores
- Rendimiento: 1,2 kg/m² y mm de espesor
Aplicación:
- Agua de amasado: 20 % en laboratorio (4,5-5 l por saco de 25 kg)
- Amasado / reposo / vida: 2-3 min / 2 min / 25-30 min
- Inicio de fraguado: 45 min
- Espesor recomendado: 5-15 mm
- Temperatura de aplicación: 10 a 30 °C (mínimo 5 °C)
- Secado / transitable: Al tacto 4-5 h (20 °C); peatonal > 8 h
Prestaciones:
- Flexotracción / compresión (28 d): > 12,0 / > 45,0 N/mm²
- Desgaste Böhme / UNE-EN 13748-1: < 17,9 cm³/50 cm² / < 20,0 mm
- Adherencia (hormigón y cerámica): > 1,0 N/mm²
- Resistencia al impacto: Altura de caída > 1.500 mm; IR > 14,7 N·m
- Comportamiento al fuego: Euroclase A1fl
- Designación EN 13813: CT-C40-F10-A22

#### Normas de ensayo de referencia
- Desgaste Böhme: UNE-EN 13892-3. Impacto: UNE-EN ISO 6272-1. Designación: UNE-EN 13813. Parámetros de control de calidad en la hoja de especificaciones.

#### Presentación
- Saco de papel antihumedad de 25 kg
- 48 sacos por palé

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y de la humedad.

#### Tiempos de espera
- Sellar con Zement Prime: 24 h.
- Laca al agua: > 12 h y humedad < 4 %.
- Alicatado, moqueta, parquet: Humedad < 4 %.
- Resinas con disolvente: A partir de 7 días, con humedad < 4 %.
Los tiempos pueden variar considerablemente con la temperatura ambiente.

### Familia: Imprimaciones acrílicas
Al agua: Zement Prime sella y consolida el soporte; Prime Tack y Prime Grip, además, dan elasticidad y adherencia a los morteros.

### Zement Prime (clave: zement-prime)
Formatos a la venta: Garrafa de 5 kg, Bote de 1 kg.
Imprimación selladora y consolidante al agua
Datos clave: 1 h Secado al tacto (20 °C); 20 m²/kg Rendimiento aproximado; hasta 1:3 Dilución con agua; < 5 g/L COV: sin disolvente orgánico

#### Producto
Imprimación selladora y consolidante al agua, en solución acuosa de emulsiones acrílicas, sin disolventes orgánicos y exenta de productos bituminosos. Regula la absorción del soporte, lo consolida y mejora el anclaje de los revestimientos posteriores.
- Baja absorción de agua: forma una película superficial.
- Alifática y resistente a los rayos UV.
- No tóxica, peligrosa ni inflamable en condiciones normales de manipulación.

#### Descripción
Líquido listo al uso, diluible en agua según la porosidad del soporte, para la preparación de superficies antes de aplicar microcementos y otros revestimientos.

#### Aplicación
Aplicar sobre un soporte limpio, firme y libre de polvo, grasa y partes sueltas.
Remover antes de usar. Aplicar a brocha, rodillo o pulverizador en una capa uniforme, sin encharcar.
Según la porosidad, la naturaleza y las características del soporte, así como los requisitos del producto de acabado, se puede usar puro o diluido 1/1, 1/2 o 1/3 con agua corriente.
Dejar secar al menos 4 horas antes de aplicar el acabado.

#### Consumo
Rendimiento aproximado: 20 m² por kg para un espesor de película de 50 µm, según la superficie y la dilución.

#### Usos
- Sellado y consolidación de soportes cementosos, morteros, hormigón y yeso que lo requieran.
- Imprimación previa a microcementos, revestimientos y pinturas.
- Optimización del anclaje y la compactación de soportes.
- Apto para interior y exterior.

#### Ventajas
- Fácil de aplicar y de diluir con agua corriente.
- Buen anclaje en soportes absorbentes.
- Buena resistencia a la saponificación y a las heladas.
- Producto al uso: no requiere mezcla con otros componentes.

#### Precauciones especiales
- Uso sin medidas especiales de seguridad, salvo las normas legales de salud laboral.
- Mantener fuera del alcance de los niños.
- No aplicar a temperaturas inferiores a 5 °C ni superiores a 35 °C.
- Proteger de las heladas durante el transporte y el almacenamiento.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Imprimación selladora y consolidante al agua
- Base: Emulsiones acrílicas en solución acuosa, sin disolvente ni betunes
- Densidad: ca. 1,02 g/cm³
- pH: 7,5 a 9,0
- Contenido en sólidos: > 20 %
Aplicación:
- Espesor de película recomendado: 50 µm
- Rendimiento: ca. 20 m²/kg, según la superficie
- Secado al tacto (20 °C): 1 h
- Repintado: 4 a 12 h
- Temperatura de aplicación: 5 a 35 °C
Prestaciones:
- Adherencia (EN 1542), soporte cementoso: > 2,0 N/mm²
- Resistencia a la saponificación: Buena
- Resistencia a la intemperie: Alifático, resistente a los rayos UV
- Acabado: Brillo según el rendimiento
- COV (2004/42/CE): < 5 g/L
- Formato: Garrafa de 5 L y 25 L

#### Normas de ensayo de referencia
- Adherencia por tracción directa: UNE-EN 1542.
- Contenido en compuestos orgánicos volátiles: Directiva 2004/42/CE.

#### Presentación
- Garrafa de 5 L
- Garrafa de 25 L

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado. Almacenar entre 5 y 40 °C. Proteger de las heladas.

#### Dilución
- Puro: Soportes poco absorbentes y sellado de superficie.
- 1/1: Soportes de absorción media.
- 1/2: Soportes muy absorbentes.
- 1/3: Soportes muy porosos o pulverulentos que requieren consolidación.
Con agua corriente. Elegir la dilución según la porosidad y la naturaleza del soporte y los requisitos del producto de acabado.

### Zement Prime Tack (clave: zement-prime-tack)
Formatos a la venta: Garrafa de 5 kg.
Dispersión acrílica al agua para imprimación y morteros
Datos clave: 60 % Contenido en sólidos; pH 8 Estabilizada con tensoactivos no iónicos; < -65 °C Temperatura de transición vítrea (Tg); 12 meses Conservación en envase cerrado

#### Producto
Dispersión acrílica al agua, estabilizada con tensoactivos no iónicos, que actúa como imprimación selladora y consolidante y como ligante para modificar mezclas de base cemento. Seca formando una película altamente elástica, muy pegajosa y resistente a la alcalinidad.
- Baja absorción de agua: forma una película superficial.
- Aporta elasticidad y mejora la adherencia sobre los más diversos fondos.
- Resistente a los álcalis y a los rayos UV.

#### Descripción
Dispersión diluible con agua según la porosidad del soporte. Con buenas propiedades de pigmentación, admite mezclarse con las cargas más variadas.

#### Aplicación
Remover antes de usar. Si se han formado pieles o grumos durante el almacenamiento, filtrar o tamizar la dispersión antes de aplicarla.
Según la porosidad, la naturaleza y las características del soporte, así como los requisitos del producto de acabado, diluir con agua corriente hasta 2/1. No aplicar nunca puro.
Al mezclar con ligantes hidráulicos o cargas, verificar su compatibilidad en cada caso.

#### Usos
- Ligante para sellantes acrílicos elásticos en pasta.
- Ligante para morteros flexibles y slurries sellantes minerales.
- Formulación de sistemas de sellado de grietas y de compuestos barrera antihumedad.
- Impermeabilización y otras aplicaciones con mezclas de base cemento.

#### Ventajas
- Confiere elasticidad y adherencia a las mezclas.
- Resistencia a los álcalis y a los rayos UV.
- Buena pigmentación y gran versatilidad de cargas.
- Se adapta a la porosidad del soporte mediante la dilución con agua.

#### Precauciones especiales
- No es un producto peligroso según las directivas de la UE. Ficha de datos de seguridad disponible bajo petición.
- Uso sin medidas especiales de seguridad, salvo las normas legales de salud laboral.
- Mantener los envases abiertos perfectamente cerrados.
- Proteger de las heladas durante el transporte y el almacenamiento.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
Especificación:
- Contenido en sólidos (DIN ISO 1625; 1 h; 105 °C): 60 ± 1 %
- Viscosidad (DIN EN ISO 2555; husillo 3; 20 min⁻¹; 23 °C): 3.000 ± 1.000 mPa·s
- Valor pH (DIN ISO 976): 8 ± 1
Otros datos (orientativos):
- Estabilización: Tensoactivos no iónicos
- Tamaño de partícula: Aprox. 0,5 µm
- Temperatura mínima de formación de película, TMFP (DIN ISO 2115): Aprox. 0 °C
- Densidad (ISO 8962): Aprox. 1 g/cm³
- Temperatura de transición vítrea Tg (DIN 53 765; DSC): < -65 °C
- Película (23 °C, 50 % HR): Casi clara, muy elástica y muy pegajosa
- Formato: Garrafas de 5 L y 25 L

#### Notas
- Los datos orientativos sirven para caracterizar mejor el producto; no se determinan regularmente ni forman parte de la especificación.
- Película secada en clima normalizado de 23 °C y 50 % de humedad relativa (DIN EN 23270).

#### Presentación
- Garrafa de 5 L
- Garrafa de 25 L

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, a una temperatura lo más uniforme posible entre 5 y 25 °C y protegido de las heladas. La dispersión contiene conservante; en bidones abiertos o tanques de almacenamiento pueden añadirse los conservantes habituales de las dispersiones, comprobando su compatibilidad, y mantener limpios tanques y líneas.

#### Dilución
- 2/1: Dilución máxima con agua corriente, según la porosidad.
- Puro: No aplicar nunca puro.
Diluir siempre con agua corriente. Elegir la dilución según la porosidad y la naturaleza del soporte y los requisitos del producto de acabado.

### Zement Prime Grip (clave: zement-prime-grip)
Formatos a la venta: Cubo de 5 kg.
Dispersión acrílica al agua para imprimación y morteros
Datos clave: 60 % Contenido en sólidos; pH 8 Estabilizada con tensoactivos no iónicos; < -65 °C Temperatura de transición vítrea (Tg); 12 meses Conservación en envase cerrado

#### Producto
Dispersión acrílica al agua, estabilizada con tensoactivos no iónicos, que actúa como imprimación selladora y consolidante y como ligante para modificar mezclas de base cemento. Seca formando una película altamente elástica, muy pegajosa y resistente a la alcalinidad.
- Baja absorción de agua: forma una película superficial.
- Aporta elasticidad y mejora la adherencia sobre los más diversos fondos.
- Resistente a los álcalis y a los rayos UV.

#### Descripción
Dispersión lista al uso, diluible con agua según la porosidad del soporte. Con buenas propiedades de pigmentación, admite mezclarse con las cargas más variadas.

#### Aplicación
Remover antes de usar. Si se han formado pieles o grumos durante el almacenamiento, filtrar o tamizar la dispersión antes de aplicarla.
Según la porosidad, la naturaleza y las características del soporte, así como los requisitos del producto de acabado, se puede diluir con agua corriente hasta 2/1.
Al mezclar con ligantes hidráulicos o cargas, verificar su compatibilidad en cada caso.

#### Usos
- Ligante para sellantes acrílicos elásticos en pasta.
- Ligante para morteros flexibles y slurries sellantes minerales.
- Formulación de sistemas de sellado de grietas y de compuestos barrera antihumedad.
- Impermeabilización y otras aplicaciones con mezclas de base cemento.

#### Ventajas
- Confiere elasticidad y adherencia a las mezclas.
- Resistencia a los álcalis y a los rayos UV.
- Buena pigmentación y gran versatilidad de cargas.
- Producto al uso, listo para diluir.

#### Precauciones especiales
- No es un producto peligroso según las directivas de la UE. Ficha de datos de seguridad disponible bajo petición.
- Uso sin medidas especiales de seguridad, salvo las normas legales de salud laboral.
- Mantener los envases abiertos perfectamente cerrados.
- Proteger de las heladas durante el transporte y el almacenamiento.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
Especificación:
- Contenido en sólidos (DIN ISO 1625; 1 h; 105 °C): 60 ± 1 %
- Viscosidad (DIN EN ISO 2555; husillo 3; 20 min⁻¹; 23 °C): 3.000 ± 1.000 mPa·s
- Valor pH (DIN ISO 976): 8 ± 1
Otros datos (orientativos):
- Estabilización: Tensoactivos no iónicos
- Tamaño de partícula: Aprox. 0,5 µm
- Temperatura mínima de formación de película, TMFP (DIN ISO 2115): Aprox. 0 °C
- Densidad (ISO 8962): Aprox. 1 g/cm³
- Temperatura de transición vítrea Tg (DIN 53 765; DSC): < -65 °C
- Película (23 °C, 50 % HR): Casi clara, muy elástica y muy pegajosa
- Formato: Cubos de 5 kg y 10 kg

#### Notas
- Los datos orientativos sirven para caracterizar mejor el producto; no se determinan regularmente ni forman parte de la especificación.
- Película secada en clima normalizado de 23 °C y 50 % de humedad relativa (DIN EN 23270).

#### Presentación
- Cubo de 5 kg
- Cubo de 10 kg

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, a una temperatura lo más uniforme posible entre 5 y 25 °C y protegido de las heladas. La dispersión contiene conservante; en bidones abiertos o tanques de almacenamiento pueden añadirse los conservantes habituales de las dispersiones, comprobando su compatibilidad, y mantener limpios tanques y líneas.

#### Dilución
- Puro: Producto al uso, según el soporte.
- 2/1: Dilución máxima con agua corriente, según la porosidad.
Elegir la dilución según la porosidad y la naturaleza del soporte y los requisitos del producto de acabado.

### Familia: Imprimaciones epoxídicas
Para soportes húmedos o en inmersión: Zement Seal 2K hace de barrera de vapor, y la arena de cuarzo Zement Quartz Sand refuerza el anclaje.

### Zement Seal 2K (clave: zement-seal)
Formatos a la venta: Garrafa de 5 L.
Imprimación epoxi bicomponente 100 % sólidos, barrera de vapor
Datos clave: 100 % Sólidos en peso, sin disolventes; 1 h Pot-life a 20 °C; > 2,5 N/mm² de adherencia al hormigón; 0,4 kg/m² Consumo aproximado por mano

#### Producto
Imprimación bicomponente a base de resinas epoxi, de baja viscosidad, libre de disolventes y con 100 % de sólidos. Crea una barrera de vapor sobre cualquier superficie seca o húmeda y protege el soporte de la humedad. Actúa también bajo el agua.
- Barrera de vapor frente a la humedad del hormigón.
- Aplicable sobre soportes húmedos, pero no encharcados.
- Apta para inmersión permanente.

#### Descripción
Sistema de dos componentes: base (A) y reactor (B), en proporción 100:60 en peso, que se suministran en envases metálicos listos para mezclar.

#### Aplicación
Soporte: el hormigón endurecido debe estar sólido y limpio. Puede estar húmedo, pero no encharcado. Eliminar previamente aceites, grasas, restos de mortero y cualquier materia extraña.
Mezcla: verter el componente B sobre el A y homogeneizar durante 2-3 minutos hasta lograr un aspecto uniforme.
Aplicación: con rodillo de pintura plástica. En la primera mano puede diluirse un máximo del 10 % con disolvente BV para asegurar el agarre; segunda mano pura.
No aplicar ningún material encima si la imprimación no está bien seca. Como adhesivo de hormigón nuevo sobre viejo, verter el hormigón nuevo antes de que finalice el tiempo abierto de adherencia.

#### Consumo
Consumo recomendado: 0,4 kg/m² por mano (4 kg cada 10 m²), según la porosidad del soporte.

#### Usos
- Barrera de vapor en sótanos y lugares donde persiste la humedad en el hormigón.
- Imprimación sobre hormigón, morteros y soportes porosos húmedos en aplicaciones con inmersión permanente: depósitos, fuentes, canales, etc.
- Imprimación universal previa a pinturas y revestimientos epoxi o de poliuretano.
- Pasivador de armaduras antes del recrecido con morteros hidráulicos en reparación de estructuras de hormigón armado.
- En casos excepcionales, unión de hormigones ya endurecidos.

#### Ventajas
- 100 % sólidos y sin disolventes.
- Funciona sobre superficies secas o mojadas, incluso bajo el agua.
- Baja viscosidad: buena penetración y anclaje.
- Compatible con acabados epoxi y de poliuretano.

#### Precauciones especiales
- Evitar el contacto con ojos y piel. Usar guantes de goma y gafas de protección durante la mezcla y la aplicación.
- Salpicaduras en los ojos: enjuagar de inmediato con abundante agua limpia, sin restregar, y acudir al médico.
- Contacto con la piel: limpiar con agua tibia y jabón.
- Mantener fuera del alcance de los niños.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
Datos del producto:
- Presentación: Dos componentes (A + B)
- Peso específico: 1 g/cm³
- Viscosidad de la mezcla: 600-800 mPa·s a 20 °C
- Sólidos en peso: 100 %
Aplicación:
- Proporción de mezcla (base / reactor): 100:60 partes en peso
- Consumo recomendado: 0,4 kg/m² por mano, según la porosidad
- Pot-life: 1 hora a 20 °C
- Tiempo de adherencia: 3 horas a 20 °C
Prestaciones:
- Adherencia al hormigón (EN 1542): > 2,5 N/mm² (> 25 kg/cm²)
- Estabilidad de almacenaje: 12 meses en envases originales cerrados y a cubierto
- Formato: Envases metálicos (A+B) de 2,5 + 1,5 kg

#### Normas de ensayo de referencia
- Adherencia por tracción directa: UNE-EN 1542.

#### Presentación
- Envases metálicos (A+B)
- 2,5 + 1,5 kg

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado y a cubierto. Almacenar entre 5 y 40 °C.

#### Mezcla
- A : B: 100:60 en peso (2,5 + 1,5 kg).
- Mezclado: 2-3 minutos, hasta aspecto uniforme.
- Primera mano: Dilución máxima del 10 % con disolvente BV.
- Segunda mano: Pura.
Verter el componente B sobre el A. Aplicar con rodillo de pintura plástica.

### Zement Prime 2K (clave: zement-prime-2k)
Formatos a la venta: Kit de 5 kg.
Recubrimiento epoxi bicomponente al agua, autonivelante
Datos clave: 100 : 12 Mezcla A : B en peso; 60 min Pot life a 20 °C; 65 D Dureza Shore; 3-4 kg/m² Consumo para 2 mm secos

#### Producto
Recubrimiento epoxídico de dos componentes en base agua para proteger superficies y pavimentos de hormigón. Autonivelante y de fácil aplicación, se puede aplicar sin cargas sobre soportes ligeramente húmedos o con humedad residual.
- Impermeable al agua y permeable al vapor: el soporte transpira y se evitan las ampollas.
- Estable hasta 80 °C.

#### Usos
- Recubrimiento autonivelante y protector de suelos de hormigón en interior.
- Locales industriales, zonas poco ventiladas, parkings y almacenes.

#### Soportes
- Nivelados, cohesivos y compactos (tracción mínima de 1,5 N/mm², pull-off), de aspecto regular y fino.
- Sin fisuras ni grietas (tratarlas antes), limpios y secos, sin polvo, partículas sueltas, lechadas, grasas, aceites ni musgos.
- Preparar el hormigón mecánicamente (chorro abrasivo o escarificado) hasta abrir el poro; eliminar las irregularidades con pulidora y quitar el polvo con brocha, escoba o aspirador.

#### Condiciones ambientales
- Soporte 3 °C por encima del punto de rocío; aire entre 15 y 40 °C; humedad relativa inferior al 80 %.
- Mantener estas condiciones durante el secado.
- Aplicar con abundante aporte de aire o con ventilación/extracción adecuada.

#### Aplicación
Verter el componente B sobre el A previamente homogeneizado (A = 100, B = 12 en peso) y mezclar mecánicamente hasta obtener color uniforme y consistencia de emulsión fluida. Si hace falta, añadir hasta un 10 % de agua.
Aplicar con llana dentada de 5 mm para lograr un espesor seco final de 2 mm, con un consumo de 3 a 4 kg/m².
Limpiar las herramientas con agua antes del endurecimiento.

#### Recomendaciones
- El componente B tiene potencial sensibilizante y el A sin reaccionar es irritante: seguir la hoja de seguridad y proteger piel y ojos.
- Solo para uso industrial y profesional; no apto para bricolaje.
- Tratar los envases vacíos como llenos y entregarlos a un gestor autorizado; no mezclar los restos con otros productos.
- Los restos de A y B pueden mezclarse para obtener un sólido inerte, nunca más de 5 litros a la vez (generación de calor).

#### Características
Antes de la aplicación:
- Composición: A: endurecedor de poliamina en base agua, pigmentado; B: resina epoxi modificada, incolora o ligeramente amarilla; ambos líquidos
- Contenido en sólidos: A 80 %; B 100 %
- Punto de inflamación: A y B > 120 °C
- Densidad (25 °C): A 1,10 g/cm³; B 1,14 g/cm³
- Viscosidad (25 °C): A 1.500 mPa·s; B 170 mPa·s
- COV: A < 25 g/L; B < 2 g/L
Mezcla A+B:
- Relación A/B: A = 100, B = 12 (en peso)
- Colores: RAL 1001, 3009, 5015, 6021, 7001, 7011, 9003, 9004, 6002 y 8001; otros bajo pedido
- Sólidos y pot life: 82 % en peso; 60 min a 20 °C
Producto final:
- Estado final: Film rígido y uniforme, pigmentado; dureza Shore 65 D (ISO 868)
- Elongación / tracción: Máx. 4 % / máx. 27 MPa
- Resistencia UV: Ligero amarilleamiento al sol, sin pérdida de propiedades mecánicas
- Adhesión (MPa): Con imprimación de humedad > 4,9; con imprimación epoxi > 5; sin imprimación 2,6

#### Normas de ensayo de referencia
- Dureza Shore: ISO 868. Parámetros de control de calidad en la hoja de especificaciones.

#### Presentación
- Kit A + B de 25 kg
- A 22,3 kg (envase plástico) + B 2,7 kg
- (envase metálico)

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado. Almacenar entre 10 y 30 °C; sensible a las heladas. Si el componente B cristaliza, calentar a 70-80 °C y homogeneizar por completo.

#### Tiempo de secado
- 20 °C: 70 % HR: 10 h; 50 % HR: 6 h; 20 % HR: 5 h
- 35 °C: 20 % HR: 2 h; 40 % HR: 2 h
- 7 °C: 50 % HR: 20 h; 80 % HR: 50 h
Secado al tacto con 4 kg/m². Transitable en 24-48 horas (salvo a baja temperatura); dureza final a los 7 días.

### Zement Quartz Sand (clave: zement-quartz-sand)
Formatos a la venta: Saco de 25 kg.
Arena de cuarzo pura y seca, granulometría 0,6 mm
Datos clave: 0,6 mm Granulometría nominal; > 99 % Contenido en sílice (SiO₂); < 0,1 % Humedad; 7 Dureza Mohs

#### Producto
Arena de cuarzo (sílice) pura, lavada y seca, de granulometría nominal 0,6 mm. Árido inerte, de grano duro y limpio.
- Exenta de arcillas, sales y materia orgánica.
- Seca: lista para mezclar o espolvorear sin aportar humedad.

#### Prestaciones
- Alta dureza y resistencia al desgaste.
- Químicamente inerte y estable.
- Granulometría regular, para acabados uniformes.

#### Características
Producto:
- Naturaleza: Arena de cuarzo lavada y seca
- Contenido en SiO₂: > 99 %
- Granulometría: 0,6 mm nominal (0,4-0,8 mm)
- Finos < 0,063 mm: < 0,5 %
- Humedad: < 0,1 %
- Pérdida al fuego: < 0,5 %
- Impurezas: Sin arcillas, sales ni materia orgánica

#### Presentación
- Zement Quartz Sand
- Granulometría 0,6 mm

#### Conservación
Almacenar en seco, en su envase original cerrado y protegido de la humedad.

#### Usos
- Carga o árido para morteros, microcementos y sistemas de resina.
- Espolvoreo sobre resinas y barnices para acabados antideslizantes o rugosos.
- Refuerzo de anclaje mecánico en imprimaciones.

#### Manipulación y seguridad
- Evitar la formación de polvo: la sílice cristalina respirable es nociva por inhalación.
- Usar protección respiratoria, guantes y gafas protectoras.

#### Propiedades físicas
- Densidad real: 2,65 g/cm³
- Dens. aparente: Aprox. 1,5 kg/l
- Dureza Mohs: 7
- Grano: Redondeado a subangular
Valores objetivo de producción.

### Familia: Imprimaciones poliuretánicas
Zement Prime PU 2K, imprimación de poliuretano bicomponente. Su ficha técnica está en preparación: pregúntanos si la necesitas.

### Zement Prime PU 2K (clave: zement-prime-pu-2k)
Formatos a la venta: Kit de 3+1 kg.
Imprimación bicomponente al agua para soportes porosos
Datos clave: 1 : 2 Mezcla A+B : agua; 1 h Secado al tacto; 24-36 m²/kg Rendimiento por kg de A+B; 12 L Listo por kit (aprox.)

#### Producto
Imprimación de base acuosa y dos componentes para soportes porosos y muy absorbentes. Se obtiene diluyendo la mezcla A + B de Protect Aqua 2K con dos partes de agua, lo que la convierte en un producto distinto.
- Dilución 1 : 2: una parte de A + B por dos de agua.
- Base alifática: no amarillea.
- Buena estabilidad a las heladas y alta al tránsito.

#### Usos
- Imprimación previa en soportes muy absorbentes, antes de los acabados (hormigón fratasado, autonivelantes, microcementos, hormigón impreso).
- Interior y exterior.

#### Preparación del soporte
La superficie debe estar regularizada, limpia y libre de polvo, grasa y sustancias extrañas, y perfectamente cohesionada (mínimo 1 N/mm²).
Adherencia sobre superficies porosas limpias y secas.

#### Aplicación
Mezclar el componente B con el A (catalizador 25-30 %) y agitar hasta su perfecta homogeneización, a mano o con mezclador mecánico a bajas revoluciones para no espumar el material.
Diluir con agua en proporción 1 : 2 (una parte de A + B por dos de agua) y agitar de nuevo.
Aplicar en capa uniforme sobre el soporte. Si se aplica una segunda mano, comprobar antes que la anterior esté completamente seca.

#### Secado
Secado al tacto: 1 hora. Cada capa seca en unas 24 horas, según la temperatura y la humedad relativa. Repintable a partir de las 6 horas.
No mojar ni abrir al uso la zona tratada durante el secado.

#### Precauciones especiales
- No aplicar con frío ni lluvia. Aplicación y curado entre 6 y 35 °C.
- No tóxico ni inflamable en condiciones normales de manipulación. Seguir la etiqueta y la Ficha de Datos de Seguridad.

#### Características
Componente A (base):
- Peso específico: 1,03 g/cm³
- Naturaleza: Alifática; no amarillea
- Estabilidad a heladas y tránsito: Buena / alta
Componente B (catalizador):
- Aspecto: Transparente
- Densidad: ≈ 1,145 g/cm³
- Proporción: 25-30 %
Dilución:
- Mezcla A+B : agua: 1 : 2 (33 % de producto, 67 % de agua)
- Producto listo por kit: ≈ 12 L (kit de 4 kg + 8 L de agua)
Aplicación:
- Secado al tacto: 1 h
- Repintado: A partir de 6 h (secado por capa: 24 h aprox.)
- Rendimiento: 24-36 m²/kg de A+B (8-12 m²/kg de producto diluido)
- Temperatura de aplicación: 6 a 35 °C
- Soportes: Porosos y muy absorbentes

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Componente A: 3 kg
- Componente B (catalizador): 1 kg

#### Conservación
Entre 5 y 40 °C en su envase original. No almacenar más de 12 meses.

#### Mezcla y dilución
- A + B: 3 kg + 1 kg (catalizador 25-30 %).
- Dilución: 1 parte de A + B por 2 de agua: kit de 4 kg + 8 L de agua.
- Producto listo: ≈ 12 L por kit.
- Rendimiento: 24-36 m²/kg de A+B, según la porosidad del soporte.
Agitar siempre antes de usar.

### Familia: En polvo (Aqua Mix)
Lo mezclas con agua: base (Basis y Basis Grob) y acabados medio (Mittel) y fino (Fein).

### Basis Grob 0,6 Aqua Mix (clave: basis-grob-0-6-aqua-mix)
Formatos a la venta: Cubo de 20 kg.
Microcemento monocomponente
Datos clave: 2 h Vida de la mezcla; 2 h Tiempo abierto; > 70 N/mm² a compresión, 28 días; > 2,2 N/mm² de adherencia al hormigón

#### Producto
Base con cuarzos micronizados, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama.
- Se aplica antes de cualquier material micronizado.
- No precisa lijado gracias a su espectacular calibrado.

#### Descripción
Producto de base cementosa que, mezclado con agua, forma una pasta para revestir suelos y paredes.

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Buena fluidez y trabajabilidad.
- Espesor mínimo por capa de 0,6 a 1 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Consumo
Consumo aproximado:
- Basis Grob: 1,2 kg por capa y m² (según soporte)
- Basis: 0,9 kg por capa y m² (según soporte)
- Mittel: 0,6 kg por capa y m² (según soporte)
- Fein: 0,3 kg por capa y m² (según soporte)

#### Suelo radiante
Sobre suelo radiante se puede aplicar microcemento, siempre que antes de la aplicación se haya realizado el protocolo de encendido gradual de la calefacción.

#### Aplicación
Según la proporción de agua: con menos líquido (amasado compacto) se obtiene un acabado más homogéneo, sin aguas, rústico y muy resistente. Sirve como acabado visto o como preparación previa para aplicar después 2 manos de microcemento porcelánico fino, 1 o 2 de medium o 1 de rústico, con un efecto algo estriado, más rústico y, a la vez, resistente.
Según la temperatura, la humedad, el sistema de trabajo o las costumbres del aplicador, el producto puede ajustarse en secado, dureza, trabajabilidad y granulometría al gusto del cliente.

#### Campo de aplicación
Ideal para revestir y decorar paramentos verticales y horizontales en espacios comerciales y residenciales: tiendas, oficinas, restaurantes, vestíbulos, zonas de exposición, viviendas, parques temáticos y similares.
También en muebles, estanterías y encimeras, y en revestimientos cerámicos de baños y cocinas.
Apto para piscinas con el sistema de barnizado para piscinas (consultar su ficha técnica).
El sistema es apto para suelo radiante, siempre que la instalación cuente con sus protecciones homologadas y con morteros autonivelantes de base adecuados, que eviten trasladar problemas de fisuración a las capas exteriores y, por tanto, al sistema.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Polvo porcelánico
- Aspecto: Polvo blanco
- Densidad aparente en polvo: 1.500 kg/m³
- Densidad aparente endurecido: 2.100 kg/m³ (sistema)
- Vida de la mezcla: Aprox. 2 horas
- Tiempo abierto: 2 horas
- Tamaño máximo del árido: 0,6 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 70 N/mm²
- Flexión a 28 días: > 13 N/mm²
- Adherencia al hormigón: 28 días: > 2,2 N/mm²
- Espesor máximo de aplicación por capa: 0,6 a 1 mm
- Clasificación (EN 13813): CT-C70-F10-B2,0
- Reacción al fuego (EN 13501-1): Bfl-s1
- Temperatura máxima que soporta el suelo radiante: Pruebas realizadas a 90 °C
- Presentación: 20 kg monocomponente (para mezclar con agua corriente)
- Mezcla líquida: Hasta conseguir una pasta homogénea ± 22 %

#### Presentación
- Cubo de 20 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado y protegido de la intemperie y la humedad.

### Basis 0,4 Aqua Mix (clave: basis-0-4-aqua-mix)
Formatos a la venta: Cubo de 20 kg.
Microcemento monocomponente
Datos clave: 2 h Vida de la mezcla; 2 h Tiempo abierto; > 65 N/mm² a compresión, 28 días; > 2,4 N/mm² de adherencia al hormigón

#### Producto
Base con cuarzos micronizados, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama.
- Se aplica antes de cualquier material micronizado.
- No precisa lijado gracias a su espectacular calibrado.

#### Descripción
Producto de base cementosa que, mezclado con agua, forma una pasta para revestir suelos y paredes.

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Buena fluidez y trabajabilidad.
- Espesor mínimo por capa de 0,4 a 0,8 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Consumo
Consumo aproximado:
- Basis Grob: 1,2 kg por capa y m² (según soporte)
- Basis: 0,9 kg por capa y m² (según soporte)
- Mittel: 0,6 kg por capa y m² (según soporte)
- Fein: 0,3 kg por capa y m² (según soporte)

#### Suelo radiante
Sobre suelo radiante se puede aplicar microcemento, siempre que antes de la aplicación se haya realizado el protocolo de encendido gradual de la calefacción.

#### Aplicación
Según la proporción de agua: con menos líquido (amasado compacto) se obtiene un acabado más homogéneo, sin aguas, rústico y muy resistente. Sirve como acabado visto o como preparación previa para aplicar después 2 manos de microcemento porcelánico fino, 1 o 2 de medium o 1 de rústico, con un efecto algo estriado, más rústico y, a la vez, resistente.
Según la temperatura, la humedad, el sistema de trabajo o las costumbres del aplicador, el producto puede ajustarse en secado, dureza, trabajabilidad y granulometría al gusto del cliente.

#### Campo de aplicación
Ideal para revestir y decorar paramentos verticales y horizontales en espacios comerciales y residenciales: tiendas, oficinas, restaurantes, vestíbulos, zonas de exposición, viviendas, parques temáticos y similares.
También en muebles, estanterías y encimeras, y en revestimientos cerámicos de baños y cocinas.
Apto para piscinas con el sistema de barnizado para piscinas (consultar su ficha técnica).
El sistema es apto para suelo radiante, siempre que la instalación cuente con sus protecciones homologadas y con morteros autonivelantes de base adecuados, que eviten trasladar problemas de fisuración a las capas exteriores y, por tanto, al sistema.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Polvo porcelánico
- Aspecto: Polvo blanco
- Densidad aparente en polvo: 1.450 kg/m³
- Densidad aparente endurecido: 2.050 kg/m³ (sistema)
- Vida de la mezcla: Aprox. 2 horas
- Tiempo abierto: 2 horas
- Tamaño máximo del árido: 0,4 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 65 N/mm²
- Flexión a 28 días: > 14 N/mm²
- Adherencia al hormigón: 28 días: > 2,4 N/mm²
- Espesor máximo de aplicación por capa: 0,4 a 0,8 mm
- Clasificación (EN 13813): CT-C60-F10-B2,0
- Reacción al fuego (EN 13501-1): Bfl-s1
- Temperatura máxima que soporta el suelo radiante: Pruebas realizadas a 90 °C
- Presentación: 20 kg monocomponente (para mezclar con agua corriente)
- Mezcla líquida: Hasta conseguir una pasta homogénea ± 25 %

#### Presentación
- Cubo de 20 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado y protegido de la intemperie y la humedad.

### Mittel 0,2 Aqua Mix (clave: mittel-0-2-aqua-mix)
Formatos a la venta: Cubo de 20 kg, Cubo de 5 kg.
Microcemento monocomponente
Datos clave: 2 h Vida de la mezcla; 2 h Tiempo abierto; > 58 N/mm² a compresión, 28 días; > 2,6 N/mm² de adherencia al hormigón

#### Producto
Base cementosa de cuarzo de granulometría controlada y alta resistencia, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama.
- Acabado a una mano, sin aguas, estucado al estilo francés.
- Adherencia extrema.

#### Descripción
Producto de base cementosa que, mezclado con agua, forma una pasta para revestir suelos y paredes.

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Gran resistencia a la abrasión.
- Impermeable al agua, a la grasa y a los aceites.
- Elevada resistencia mecánica.
- Estable frente a los rayos ultravioleta.
- Espesor por capa de 0,2 a 0,5 mm.

#### Consumo
Consumo aproximado:
- Basis Grob: 1,2 kg por capa y m² (según soporte)
- Basis: 0,9 kg por capa y m² (según soporte)
- Mittel: 0,6 kg por capa y m² (según soporte)
- Fein: 0,3 kg por capa y m² (según soporte)

#### Suelo radiante
Sobre suelo radiante se puede aplicar microcemento, siempre que antes de la aplicación se haya realizado el protocolo de encendido gradual de la calefacción.

#### Aplicación
Según la proporción de agua: con menos líquido (amasado compacto) se obtiene un acabado más liso y extrafino tras el lacado, sin aguas y muy resistente; con una mezcla más líquida se logra un efecto algo estriado, más rústico y, a la vez, resistente.
Según la temperatura, la humedad, el sistema de trabajo o las costumbres del aplicador, el producto puede ajustarse en secado, dureza, trabajabilidad y granulometría al gusto del cliente.

#### Campo de aplicación
Ideal para revestir y decorar paramentos verticales y horizontales en espacios comerciales y residenciales: tiendas, oficinas, restaurantes, vestíbulos, zonas de exposición, viviendas, parques temáticos y similares.
También en muebles, estanterías y encimeras, y en revestimientos cerámicos de baños y cocinas.
Apto para piscinas con el sistema de barnizado para piscinas (consultar su ficha técnica).
El sistema es apto para suelo radiante, siempre que la instalación cuente con sus protecciones homologadas y con morteros autonivelantes de base adecuados, que eviten trasladar problemas de fisuración a las capas exteriores y, por tanto, al sistema.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Polvo porcelánico
- Aspecto: Polvo blanco
- Densidad aparente en polvo: 1.400 kg/m³
- Densidad aparente endurecido: 2.000 kg/m³ (sistema)
- Vida de la mezcla: Aprox. 2 horas
- Tiempo abierto: 2 horas
- Tamaño máximo del árido: 0,2 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 58 N/mm²
- Flexión a 28 días: > 15 N/mm²
- Adherencia al hormigón: 28 días: > 2,6 N/mm²
- Espesor máximo de aplicación por capa: 0,2 a 0,5 mm
- Clasificación (EN 13813): CT-C55-F15-B2,0
- Reacción al fuego (EN 13501-1): Bfl-s1
- Temperatura máxima que soporta el suelo radiante: Pruebas realizadas a 90 °C
- Presentación: 20 kg monocomponente (para mezclar con agua corriente)
- Mezcla líquida: Hasta conseguir una pasta homogénea ± 30 %

#### Presentación
- Cubo de 20 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado y protegido de la intemperie y la humedad.

### Fein 0,02/0,06 Aqua Mix (clave: fein-0-02-0-06-aqua-mix)
Formatos a la venta: Cubo de 15 kg, Cubo de 5 kg.
Microcemento monocomponente
Datos clave: 2 h Vida de la mezcla; 2 h Tiempo abierto; > 50 N/mm² a compresión, 28 días; > 2,8 N/mm² de adherencia al hormigón

#### Producto
Acabado fino con cuarzos micronizados, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama.
- Capa final de acabado fino, con efecto aguas.
- Se aplica en 2 manos sobre la base y se termina con lacado al agua o al solvente.

#### Descripción
Producto de base cementosa que, mezclado con agua, forma una pasta para revestir suelos y paredes.

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Buena fluidez y trabajabilidad.
- Espesor por capa de 0,1 a 0,3 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Consumo
Consumo aproximado:
- Basis Grob: 1,2 kg por capa y m² (según soporte)
- Basis: 0,9 kg por capa y m² (según soporte)
- Mittel: 0,6 kg por capa y m² (según soporte)
- Fein: 0,3 kg por capa y m² (según soporte)

#### Suelo radiante
Sobre suelo radiante se puede aplicar microcemento, siempre que antes de la aplicación se haya realizado el protocolo de encendido gradual de la calefacción.

#### Aplicación
Mezclar con agua hasta obtener una pasta homogénea. Capa de acabado fino con efecto aguas, que se aplica en 2 manos y se termina con lacado al agua o al solvente, previa aplicación de la imprimación correspondiente (consultar su ficha técnica).
Según la temperatura, la humedad, el sistema de trabajo o las costumbres del aplicador, el producto puede ajustarse en secado, dureza, trabajabilidad y granulometría al gusto del cliente.

#### Campo de aplicación
Ideal para revestir y decorar paramentos verticales y horizontales en espacios comerciales y residenciales: tiendas, oficinas, restaurantes, vestíbulos, zonas de exposición, viviendas, parques temáticos y similares.
También en muebles, estanterías y encimeras, y en revestimientos cerámicos de baños y cocinas.
Apto para piscinas con el sistema de barnizado para piscinas (consultar su ficha técnica).
El sistema es apto para suelo radiante, siempre que la instalación cuente con sus protecciones homologadas y con morteros autonivelantes de base adecuados, que eviten trasladar problemas de fisuración a las capas exteriores y, por tanto, al sistema.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas protectoras.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Polvo porcelánico
- Aspecto: Polvo blanco
- Densidad aparente en polvo: 1.300 kg/m³
- Densidad aparente endurecido: 1.800 kg/m³ (sistema)
- Vida de la mezcla: Aprox. 2 horas
- Tiempo abierto: 2 horas
- Tamaño del árido: 0,02 a 0,06 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 50 N/mm²
- Flexión a 28 días: > 16 N/mm²
- Adherencia al hormigón: 28 días: > 2,8 N/mm²
- Espesor máximo de aplicación por capa: 0,1 a 0,3 mm
- Clasificación (EN 13813): CT-C50-F15-B2,0
- Reacción al fuego (EN 13501-1): Bfl-s1
- Temperatura máxima que soporta el suelo radiante: Pruebas realizadas a 90 °C
- Presentación: 15 kg monocomponente (para mezclar con agua corriente)
- Mezcla líquida: Hasta conseguir una pasta homogénea ± 36 %

#### Presentación
- Cubo de 15 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado y protegido de la intemperie y la humedad.

### Familia: Listo al uso 1K (Direkt 1K)
Listo al uso: abres el cubo y aplicas, en base (Basis) o en acabado medio (Mittel) y fino (Fein).

### Basis Grob Direkt 1K (clave: basis-grob-direkt-1k)
No está a la venta en la tienda ahora mismo.
Microcemento monocomponente listo al uso
Datos clave: A1 Reacción al fuego (EN 13501-1); > 60 N/mm² a compresión, 28 días; > 2,0 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento listo al uso, con base cementosa de cuarzo de granulometría controlada y alta resistencia, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Acabado a una mano, sin aguas, estucado al estilo francés.
- Bajo contenido en sales solubles.
- Elevada permeabilidad al vapor de agua.

#### Descripción
Pasta a base de cemento, lista para usar, para el revestimiento de suelos y paredes.

#### Aplicación
Abrir el cubo y remover con una batidora mecánica hasta lograr una mezcla completamente homogénea. No requiere añadir agua ni endurecedor.
Aplicar 2 capas, según el espesor requerido, con llana de acero inclinada unos 45° y ejerciendo cierta presión sobre el material.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 1,2 kg por capa y m² (según soporte).

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Gran resistencia a la abrasión.
- Impermeable al agua, a la grasa y a los aceites.
- Elevada resistencia mecánica.
- Estable frente a los rayos ultravioleta.
- Espesor por capa de 0,6 a 1 mm.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta lista al uso
- Aspecto: Pasta blanca
- Densidad aparente: 1.600 kg/m³
- Densidad aparente endurecido: 2.100 kg/m³ (sistema)
- Tiempo abierto: Aprox. 2 horas
- Tamaño máximo del árido: 0,6 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 60 N/mm²
- Flexión a 28 días: > 12 N/mm²
- Adherencia al hormigón: 28 días: > 2,0 N/mm²
- Espesor máximo por capa: 0,6 a 1 mm
- Clasificación (EN 13813): CT-C60-F10-B2,0
- Reacción al fuego (EN 13501-1): A1
- Formato: 20 kg, monocomponente
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia a compresión y flexión, UNE-EN 13892-2:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 20 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Basis Direkt 1K (clave: basis-direkt-1k)
Formatos a la venta: Cubo de 20 kg.
Microcemento monocomponente listo al uso
Datos clave: A1 Reacción al fuego (EN 13501-1); > 55 N/mm² a compresión, 28 días; > 2,2 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento listo al uso, con base cementosa de cuarzo de granulometría controlada y alta resistencia, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Acabado a una mano, sin aguas, estucado al estilo francés.
- Bajo contenido en sales solubles.
- Elevada permeabilidad al vapor de agua.

#### Descripción
Pasta a base de cemento, lista para usar, para el revestimiento de suelos y paredes.

#### Aplicación
Abrir el cubo y remover con una batidora mecánica hasta lograr una mezcla completamente homogénea. No requiere añadir agua ni endurecedor.
Aplicar 2 capas, según el espesor requerido, con llana de acero inclinada unos 45° y ejerciendo cierta presión sobre el material.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 0,9 kg por capa y m² (según soporte).

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Gran resistencia a la abrasión.
- Impermeable al agua, a la grasa y a los aceites.
- Elevada resistencia mecánica.
- Estable frente a los rayos ultravioleta.
- Espesor por capa de 0,4 a 0,8 mm.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta lista al uso
- Aspecto: Pasta blanca
- Densidad aparente: 1.500 kg/m³
- Densidad aparente endurecido: 2.050 kg/m³ (sistema)
- Tiempo abierto: Aprox. 2 horas
- Tamaño máximo del árido: 0,4 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 55 N/mm²
- Flexión a 28 días: > 13 N/mm²
- Adherencia al hormigón: 28 días: > 2,2 N/mm²
- Espesor máximo por capa: 0,4 a 0,8 mm
- Clasificación (EN 13813): CT-C55-F10-B2,0
- Reacción al fuego (EN 13501-1): A1
- Formato: 20 kg, monocomponente
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia a compresión y flexión, UNE-EN 13892-2:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 20 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Mittel Direkt 1K (clave: mittel-direkt-1k)
Formatos a la venta: Cubo de 20 kg, Cubo de 5 kg.
Microcemento monocomponente listo al uso
Datos clave: A1 Reacción al fuego (EN 13501-1); > 50 N/mm² a compresión, 28 días; > 2,4 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento listo al uso de acabado medio, con base cementosa de cuarzo de granulometría controlada y alta resistencia, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Acabado a una mano, sin aguas, estucado al estilo francés.
- Bajo contenido en sales solubles.
- Elevada permeabilidad al vapor de agua.

#### Descripción
Pasta a base de cemento, lista para usar, para el revestimiento de suelos y paredes.

#### Aplicación
Abrir el cubo y remover con una batidora mecánica hasta lograr una mezcla completamente homogénea. No requiere añadir agua ni endurecedor.
Aplicar 2 capas, según el espesor requerido, con llana de acero inclinada unos 45° y ejerciendo cierta presión sobre el material.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 0,6 kg por capa y m² (según soporte).

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Gran resistencia a la abrasión.
- Impermeable al agua, a la grasa y a los aceites.
- Elevada resistencia mecánica.
- Estable frente a los rayos ultravioleta.
- Espesor por capa de 0,2 a 0,5 mm.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta lista al uso
- Aspecto: Pasta blanca
- Densidad aparente: 1.400 kg/m³
- Densidad aparente endurecido: 2.000 kg/m³ (sistema)
- Tiempo abierto: Aprox. 2 horas
- Tamaño máximo del árido: 0,2 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 50 N/mm²
- Flexión a 28 días: > 14 N/mm²
- Adherencia al hormigón: 28 días: > 2,4 N/mm²
- Espesor máximo por capa: 0,2 a 0,5 mm
- Clasificación (EN 13813): CT-C50-F10-B2,0
- Reacción al fuego (EN 13501-1): A1
- Formato: 20 kg, monocomponente
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia a compresión y flexión, UNE-EN 13892-2:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 20 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Fein Direkt 1K (clave: fein-direkt-1k)
Formatos a la venta: Cubo de 15 kg, Cubo de 5 kg.
Microcemento monocomponente listo al uso
Datos clave: A1 Reacción al fuego (EN 13501-1); > 45 N/mm² a compresión, 28 días; > 2,6 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento listo al uso de acabado fino, con base cementosa de cuarzo micronizado de granulometría controlada y alta resistencia, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Acabado sin aguas, liso y estucado al estilo francés.
- Bajo contenido en sales solubles.
- Elevada permeabilidad al vapor de agua.

#### Descripción
Pasta a base de cemento, lista para usar, para el revestimiento de suelos y paredes.

#### Aplicación
Abrir el cubo y remover con una batidora mecánica hasta lograr una mezcla completamente homogénea. No requiere añadir agua ni endurecedor.
Aplicar 2 capas finas, según el espesor requerido, con llana de acero inclinada unos 45° y ejerciendo cierta presión sobre el material.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 0,3 kg por capa y m² (según soporte).

#### Usos
- Renueva suelos existentes o sustituye moquetas.
- Se aplica tanto en suelos como en paredes gracias a su gran adherencia.
- Se adhiere a soportes firmes con mordiente.
- Apto para interior y exterior.
- Disponible en una amplia gama de colores.

#### Ventajas
- Gran resistencia a la abrasión.
- Impermeable al agua, a la grasa y a los aceites.
- Elevada resistencia mecánica.
- Estable frente a los rayos ultravioleta.
- Espesor por capa de 0,1 a 0,3 mm.

#### Precauciones especiales
- Contiene cemento. Evitar el contacto con los ojos y la piel y no inhalar el polvo.
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta lista al uso
- Aspecto: Pasta blanca
- Densidad aparente: 1.300 kg/m³
- Densidad aparente endurecido: 1.900 kg/m³ (sistema)
- Tiempo abierto: Aprox. 2 horas
- Tamaño máximo del árido: 0,02 a 0,06 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 45 N/mm²
- Flexión a 28 días: > 15 N/mm²
- Adherencia al hormigón: 28 días: > 2,6 N/mm²
- Espesor máximo por capa: 0,1 a 0,3 mm
- Clasificación (EN 13813): CT-C45-F15-B2,0
- Reacción al fuego (EN 13501-1): A1
- Formato: 15 kg, monocomponente
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia a compresión y flexión, UNE-EN 13892-2:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 15 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Familia: Listo al uso 2K (Direkt 2K)
Bicomponente, con endurecedor: gran dureza y resistencia para suelos y paredes, en base y acabados medio y fino.

### Basis Direkt 2K (clave: basis-direkt-2k)
Formatos a la venta: Kit de 20 kg.
Microcemento bicomponente
Datos clave: A1 Reacción al fuego (EN 13501-1); > 80 N/mm² a compresión, 28 días; > 4,5 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento catalizado con cuarzos micronizados, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Revestimiento micronizado apto para suelos y paredes.
- Bajo contenido en sales solubles.
- Permeable al vapor de agua.

#### Descripción
Pasta a base de resinas y áridos con endurecedor, para el revestimiento de suelos y paredes.

#### Aplicación
Se abre el cubo y se añade el endurecedor a la pasta lista para usar; se remueve con una batidora mecánica hasta obtener una mezcla completamente homogénea.
Se aplican 1 o 2 capas, según el espesor requerido, con llana de acero inclinada unos 45° y ejerciendo cierta presión sobre el material.
El tiempo abierto, antes de que el material empiece a endurecer y fraguar, es de 40 a 60 minutos aproximadamente.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 0,9 kg por capa y m² (según soporte).

#### Propiedades
- Revestimiento decorativo continuo, sin juntas, con múltiples opciones de color.
- Excelente adherencia sobre múltiples superficies.
- No fisura.
- Retracción compensada.
- Estable en inmersión y en contacto con el agua.

#### Ventajas
- Buena fluidez y trabajabilidad.
- Espesor mínimo por capa de 0,4 a 0,8 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Precauciones especiales
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta
- Aspecto: Pasta blanca
- Densidad aparente: 1.600 kg/m³
- Vida de la mezcla: 40 a 60 min
- Tamaño máximo del árido: 0,4 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 80 N/mm²
- Flexión a 28 días: > 15 N/mm²
- Adherencia al hormigón: 28 días: > 4,5 N/mm²
- Espesor máximo por capa: 0,4 a 0,8 mm
- Reacción al fuego (EN 13501-1): A1
- Formato: 19 kg comp. A + 1 kg comp. B
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia al impacto, UNE-EN ISO 6272-1:2012.
- Resistencia al desgaste, UNE-EN 13892-4:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 19 kg + botella de 1 kg
- Palé de 44 unidades

#### Conservación
6 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Mittel Direkt 2K (clave: mittel-direkt-2k)
Formatos a la venta: Kit de 20 kg, Kit de 5 kg.
Microcemento bicomponente
Datos clave: A1 Reacción al fuego (EN 13501-1); > 75 N/mm² a compresión, 28 días; > 5,0 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento catalizado con cuarzos micronizados, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Revestimiento micronizado apto para suelos y paredes.
- Bajo contenido en sales solubles.
- Permeable al vapor de agua.

#### Descripción
Pasta a base de resinas y áridos con endurecedor, para el revestimiento de suelos y paredes.

#### Aplicación
Se abre el cubo y se añade el endurecedor a la pasta lista para usar; se remueve con una batidora mecánica hasta obtener una mezcla completamente homogénea.
Se aplican 1 o 2 capas, según el espesor requerido, con llana de acero inclinada unos 45° y ejerciendo cierta presión sobre el material.
El tiempo abierto, antes de que el material empiece a endurecer y fraguar, es de 40 a 60 minutos aproximadamente.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 0,6 kg por capa y m² (según soporte).

#### Propiedades
- Revestimiento decorativo continuo, sin juntas, con múltiples opciones de color.
- Excelente adherencia sobre múltiples superficies.
- No fisura.
- Retracción compensada.
- Estable en inmersión y en contacto con el agua.

#### Ventajas
- Buena fluidez y trabajabilidad.
- Espesor mínimo por capa de 0,2 a 0,5 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Precauciones especiales
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta
- Aspecto: Pasta blanca
- Densidad aparente: 1.550 kg/m³
- Vida de la mezcla: 40 a 60 min
- Tamaño máximo del árido: 0,2 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 75 N/mm²
- Flexión a 28 días: > 17 N/mm²
- Adherencia al hormigón: 28 días: > 5,0 N/mm²
- Espesor máximo por capa: 0,2 a 0,5 mm
- Reacción al fuego (EN 13501-1): A1
- Formato: 19 kg comp. A + 1 kg comp. B
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia al impacto, UNE-EN ISO 6272-1:2012.
- Resistencia al desgaste, UNE-EN 13892-4:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 19 kg + botella de 1 kg
- Palé de 44 unidades

#### Conservación
6 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Fein Direkt 2K (clave: fein-direkt-2k)
Formatos a la venta: Kit de 14+1 kg, Kit de 5 kg.
Microcemento bicomponente
Datos clave: A1 Reacción al fuego (EN 13501-1); > 65 N/mm² a compresión, 28 días; > 5,5 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento catalizado con cuarzos micronizados, de excelente trabajabilidad y dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Revestimiento micronizado apto para suelos y paredes.
- Bajo contenido en sales solubles.
- Permeable al vapor de agua.

#### Descripción
Pasta a base de resinas y áridos con endurecedor, para el revestimiento de suelos y paredes.

#### Aplicación
Se abre el cubo y se añade el endurecedor a la pasta lista para usar; se remueve con una batidora mecánica hasta obtener una mezcla completamente homogénea.
Se aplican 1 o 2 capas, según el espesor requerido, con llana de acero inclinada unos 45° y ejerciendo cierta presión sobre el material.
El tiempo abierto, antes de que el material empiece a endurecer y fraguar, es de 40 a 60 minutos aproximadamente.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 0,3 kg por capa y m² (según soporte).

#### Propiedades
- Revestimiento decorativo continuo, sin juntas, con múltiples opciones de color.
- Excelente adherencia sobre múltiples superficies.
- No fisura.
- Retracción compensada.
- Estable en inmersión y en contacto con el agua.

#### Ventajas
- Buena fluidez y trabajabilidad.
- Espesor mínimo por capa de 0,1 a 0,3 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Precauciones especiales
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta
- Aspecto: Pasta blanca
- Densidad aparente: 1.500 kg/m³
- Vida de la mezcla: 40 a 60 min
- Tamaño máximo del árido: 0,08 a 0,125 mm
Resistencias mecánicas (EN 13892-2 / -8):
- Compresión a 28 días: > 65 N/mm²
- Flexión a 28 días: > 19 N/mm²
- Adherencia al hormigón: 28 días: > 5,5 N/mm²
- Espesor máximo por capa: 0,1 a 0,3 mm
- Reacción al fuego (EN 13501-1): A1
- Formato: 14 kg comp. A + 1 kg comp. B
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia al impacto, UNE-EN ISO 6272-1:2012.
- Resistencia al desgaste, UNE-EN 13892-4:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 14 kg + botella de 1 kg
- Palé de 44 unidades

#### Conservación
6 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Familia: 2K Level floor (Direkt Level 2K)
Autonivelante para suelos: se extiende solo y deja una superficie continua y uniforme, de 1 a 3 mm por capa.

### Fein Direkt Level 2K (clave: fein-direkt-level-2k)
Formatos a la venta: Kit de 14+1 kg.
Microcemento autonivelante bicomponente
Datos clave: A1 Reacción al fuego (EN 13501-1); > 60 N/mm² a compresión, 28 días; > 5 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento autonivelante catalizado, formulado con cuarzos micronizados para lograr una fluidez excelente y una gran dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Revestimiento continuo micronizado para suelos.
- Se extiende por sí solo y deja una superficie continua y uniforme.
- Bajo contenido en sales solubles.
- Permeable al vapor de agua.

#### Descripción
Pasta autonivelante a base de resinas y áridos con endurecedor, para el revestimiento de suelos.

#### Aplicación
Se abre el cubo y se añade el endurecedor a la pasta lista para usar; se remueve con una batidora mecánica hasta obtener una mezcla completamente homogénea.
Se vierte el material sobre el soporte, previamente preparado e imprimado, y se extiende con llana o rastrillo hasta alcanzar el espesor requerido. Después se pasa el rodillo de púas para eliminar el aire ocluido y favorecer la autonivelación.
El tiempo abierto, antes de que el material empiece a endurecer y fraguar, es de 40 a 60 minutos aproximadamente.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 1,5 kg/m² por mm de espesor.

#### Propiedades
- Revestimiento decorativo continuo, sin juntas, con múltiples opciones de color.
- Excelente adherencia sobre múltiples superficies.
- No fisura.
- Retracción compensada.
- Estable en inmersión y en contacto con el agua.

#### Ventajas
- Excelente fluidez y autonivelación.
- Espesor por capa de 1 a 3 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Precauciones especiales
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta autonivelante
- Aspecto: Pasta blanca
- Densidad aparente: 1.500 kg/m³
- Vida de la mezcla: 40 a 60 min
- Tamaño máximo del árido: 0,08 mm
Resistencias mecánicas (EN 13892-2):
- Compresión a 28 días: > 60 N/mm²
- Flexión a 28 días: > 15 N/mm²
- Adherencia al hormigón: 28 días: > 5 N/mm²
- Espesor por capa: 1 a 3 mm
- Consumo: 1,5 kg/m² por mm de espesor
- Reacción al fuego (EN 13501-1): A1
- Formato: 14 kg comp. A + 1 kg comp. B
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia al impacto, UNE-EN ISO 6272-1:2012.
- Resistencia al desgaste, UNE-EN 13892-4:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 14 kg + botella de 1 kg
- Palé de 44 unidades

#### Conservación
6 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Mittel Direkt Level 2K (clave: mittel-direkt-level-2k)
No está a la venta en la tienda ahora mismo.
Microcemento autonivelante bicomponente
Datos clave: A1 Reacción al fuego (EN 13501-1); > 65 N/mm² a compresión, 28 días; > 5 N/mm² de adherencia al hormigón; 0 COV: sin compuestos orgánicos volátiles

#### Producto
Microcemento autonivelante catalizado, formulado con cuarzos micronizados para lograr una fluidez excelente y una gran dureza, gracias a una combinación de resinas de última generación desarrolladas en exclusiva para nuestra gama. Revestimiento continuo micronizado para suelos.
- Se extiende por sí solo y deja una superficie continua y uniforme.
- Bajo contenido en sales solubles.
- Permeable al vapor de agua.

#### Descripción
Pasta autonivelante a base de resinas y áridos con endurecedor, para el revestimiento de suelos.

#### Aplicación
Se abre el cubo y se añade el endurecedor a la pasta lista para usar; se remueve con una batidora mecánica hasta obtener una mezcla completamente homogénea.
Se vierte el material sobre el soporte, previamente preparado e imprimado, y se extiende con llana o rastrillo hasta alcanzar el espesor requerido. Después se pasa el rodillo de púas para eliminar el aire ocluido y favorecer la autonivelación.
El tiempo abierto, antes de que el material empiece a endurecer y fraguar, es de 40 a 60 minutos aproximadamente.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza, trabajabilidad y granulometría a la petición del cliente.

#### Consumo
Consumo aproximado: 1,5 kg/m² por mm de espesor.

#### Propiedades
- Revestimiento decorativo continuo, sin juntas, con múltiples opciones de color.
- Excelente adherencia sobre múltiples superficies.
- No fisura.
- Retracción compensada.
- Estable en inmersión y en contacto con el agua.

#### Ventajas
- Excelente fluidez y autonivelación.
- Espesor por capa de 2 a 5 mm.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Aporta gran dureza y resistencia al soporte.

#### Precauciones especiales
- Usar guantes de goma y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta autonivelante
- Aspecto: Pasta blanca
- Densidad aparente: 1.500 kg/m³
- Vida de la mezcla: 40 a 60 min
- Tamaño máximo del árido: 0,2 mm
Resistencias mecánicas (EN 13892-2):
- Compresión a 28 días: > 65 N/mm²
- Flexión a 28 días: > 15 N/mm²
- Adherencia al hormigón: 28 días: > 5 N/mm²
- Espesor por capa: 2 a 5 mm
- Consumo: 1,5 kg/m² por mm de espesor
- Reacción al fuego (EN 13501-1): A1
- Formato: 19 kg comp. A + 1 kg comp. B
- COV: No contiene compuestos orgánicos volátiles (COV)

#### Certificados
- Marca CE – UNE-EN 13813:2003.
- Resistencia a la adherencia, UNE-EN 13892-8:2003.
- Resistencia al impacto, UNE-EN ISO 6272-1:2012.
- Resistencia al desgaste, UNE-EN 13892-4:2003.
- Clasificación de reacción al fuego de revestimientos de suelos, UNE-EN 13501-1:2007 + A1:2010.

#### Presentación
- Cubo de 19 kg + botella de 1 kg
- Palé de 44 unidades

#### Conservación
6 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la humedad y de la intemperie. Almacenar entre 5 y 35 °C.

### Familia: Barnices y tapaporos
La última capa: protegen el microcemento y otros pavimentos del agua, las manchas y el tránsito.

### Zement Seal Pore (clave: zement-seal-pore)
Formatos a la venta: Garrafa de 5 L.
Sellador acrílico alifático al agua para pavimentos
Datos clave: 1 h Secado al tacto; 12-15 m²/kg Rendimiento según soporte; 1:2 a 1:5 Dilución con agua; 5 L Garrafa

#### Producto
Sellador de pavimentos de alta calidad: resina acrílica alifática de base acuosa, extrafina, desarrollada para penetrar bien y no dejar película plástica en superficie. Protege de la humedad, la condensación y las manchas de agua.
- Especialmente indicado antes del lacado en baños, cocinas y exteriores.
- Acabado mate sedoso; no amarillea.
- No apto para piscinas.

#### Usos
- Sellado y consolidación de cualquier superficie absorbente, natural o artificial, en interior y exterior.
- Dota de cierto lustre o efecto mojado, que varía según el rendimiento en cada soporte.
- Donde se requiera una superficie continua, se adapta al soporte y unifica la superficie.

#### Preparación del soporte
La superficie base debe estar regularizada, limpia y libre de polvo, grasa y sustancias extrañas.
Adherencia sobre superficies porosas limpias y secas.

#### Aplicación
Agitar hasta su perfecta homogeneización, a mano o con mezclador mecánico.
Producto listo al uso. Según la porosidad y las características del soporte y los requisitos del producto de acabado, se puede diluir con agua: producto : agua = 1:2, 1:3, 1:4 o 1:5.
Si se aplica una segunda capa, comprobar antes que la anterior esté completamente seca.

#### Secado
Secado al tacto: 1 hora. Cada capa seca en unas 24 horas, según la temperatura y la humedad relativa.
No mojar ni abrir al uso la zona tratada durante el secado.

#### Precauciones especiales
- No aplicar con frío ni lluvia. Aplicación y curado entre 6 y 35 °C.
- No tóxico, peligroso ni inflamable en condiciones normales de manipulación. Seguir la etiqueta y la Ficha de Datos de Seguridad.

#### Características
Producto:
- Peso específico: 1,03 g/cm³
- Acabado: Mate sedoso
- Exterior y amarilleo: Alifático; no amarillea
- Estabilidad a heladas y tránsito: Buena / alta
- Resistencia a la saponificación: Muy buena
- Adherencia: Superficies porosas limpias y secas
Aplicación:
- Secado al tacto: 1 h
- Secado por capa: 24 h aprox.
- Espesor de capa: Impregnante
- Rendimiento: 12-15 m²/kg aprox., según soporte
- Dilución con agua (producto : agua): 1:2, 1:3, 1:4 o 1:5
- Temperatura de aplicación: 6 a 35 °C
- Formato: Garrafa de 5 L; palé de 120 uds. (1,15 × 1,15 m)

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Garrafa de 5 L
- Palé de 120 uds.

#### Conservación
Entre 5 y 40 °C en su envase original. No almacenar más de 12 meses.

#### Dilución
- Producto : agua: 1:2, 1:3, 1:4 o 1:5.
- Criterio: Porosidad, naturaleza y características del soporte y requisitos del acabado.
- Estado: Listo al uso.
- Rendimiento: 12-15 m²/kg aprox., según soporte.
Agitar siempre antes de usar.

### Protect Aqua 2K (clave: protect-aqua-2k)
Formatos a la venta: Kit de 3+1 kg.
Barniz acrílico alifático bicomponente al agua
Datos clave: 1 h Secado al tacto; 8-12 m²/kg Rendimiento según soporte; 120 µm Espesor mínimo de capa; 15-30 % Dilución con agua

#### Producto
Barniz de base acuosa, de naturaleza acrílica alifática y dos componentes, desarrollado para barnizar pavimentos y revestimientos en interior y exterior. Acabado decorativo de pavimentos transitables, de alta resistencia y alto tráfico.
- Acabado mate, satinado o brillo.
- Alifático: no amarillea y es estable en exterior.
- Buena estabilidad a las heladas y alta al tránsito.

#### Usos
- Acabado de pavimentos nuevos o rehabilitación de hormigón fratasado, autonivelantes, microcementos y hormigón impreso.
- En soportes muy absorbentes, sellar antes con la imprimación tapaporos.

#### Preparación del soporte
La superficie debe estar regularizada, limpia y libre de polvo, grasa y sustancias extrañas, y perfectamente cohesionada (mínimo 1 N/mm²).
Adherencia sobre superficies porosas limpias y secas.

#### Aplicación
Agitar hasta su perfecta homogeneización, a mano o con mezclador mecánico a bajas revoluciones para no espumar el material.
Se adapta a la fisonomía del soporte y unifica la superficie con un acabado mate.
Si se aplica una segunda capa, comprobar antes que la anterior esté completamente seca.

#### Secado
Secado al tacto: 1 hora. Cada capa seca en unas 24 horas, según la temperatura y la humedad relativa. Repintable a partir de las 6 horas.
No mojar ni abrir al uso la zona tratada durante el secado. Resistencia a la saponificación muy buena tras 15 días de secado.

#### Precauciones especiales
- No aplicar con frío ni lluvia. Aplicación y curado entre 6 y 35 °C.
- No tóxico ni inflamable en condiciones normales de manipulación. Seguir la etiqueta y la Ficha de Datos de Seguridad.

#### Características
Componente A (barniz):
- Peso específico: 1,03 g/cm³
- Acabado: Mate, satinado y brillo
- Exterior y amarilleo: Alifático; no amarillea
- Estabilidad a heladas y tránsito: Buena / alta
- Resistencia a la saponificación: Muy buena (15 días de secado)
Aplicación:
- Secado al tacto: 1 h
- Repintado: A partir de 6 h (secado por capa: 24 h aprox.)
- Espesor mínimo de capa: 120 µm
- Rendimiento: 8-12 m²/kg, según soporte
- Temperatura de aplicación: 6 a 35 °C
Componente B (catalizador):
- Aspecto: Transparente
- Densidad: ≈ 1,145 g/cm³
- Proporción: 25-30 %
- Formato: Componente A 3 kg + componente B 1 kg

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Componente A: 3 kg
- Componente B (catalizador): 1 kg

#### Conservación
Entre 5 y 40 °C en su envase original. No almacenar más de 12 meses.

#### Mezcla y dilución
- A + B: 3 kg + 1 kg.
- Catalizador: 25-30 %.
- Dilución: 15 a 30 % con agua, según el soporte y el resultado requerido.
- Rendimiento: 8-12 m²/kg, según soporte.
Agitar siempre antes de usar.

### Protect Repel (clave: protect-repel)
Formatos a la venta: Garrafa de 5 kg.
Hidro-oleofugante de base agua para piedra y mortero
Datos clave: 1:14 Dilución en agua (partes); 45 % Materia activa; 5-25 m²/kg Cobertura por capa (listo al uso); 5 kg Garrafa

#### Producto
Hidro-oleofugante de base agua: compuesto fluorado de silano-siloxano en solución acuosa para tratar materiales de construcción, que les da un acabado repelente al agua y a los aceites.
- Blanco lechoso; no modifica el color existente.
- Excelente penetración en el soporte.

#### Prestaciones
- Efecto repelente al agua y a los aceites.
- Evita la aparición de manchas y de eflorescencias.
- Transpirable: permeable al vapor de agua.

#### Usos
- Tratamiento hidro-oleofugante de morteros, autonivelantes, mármol, piedra natural, granito, ladrillo y cara vista.

#### Preparación del soporte
El soporte debe estar seco, sano, limpio y exento de polvo.
En superficies recién trabajadas, esperar al menos 30 días antes del tratamiento.

#### Aplicación
Hacer siempre pruebas antes de utilizar el producto.
Diluir con agua: 1 parte de producto por 14 partes de agua.
Aplicar 1-2 pasadas con mopa, airless, pistola convencional, etc. Pasadas 8 horas (mínimo), pasar la máquina de abrillantar ultrarrápida hasta conseguir el acabado más uniforme.
Por lo general, una capa basta en superficies porosas. Si hace falta una segunda, aplicarla cuando desaparezca el brillo de la primera.
Evitar la insolación directa.

#### Precauciones especiales
- Usar gafas protectoras y guantes. Evitar salpicaduras en ojos y mucosas y el contacto con la piel.
- Proteger las superficies que no vayan a tratarse y los soportes no cementosos.
- Los datos proceden de ensayos estándar y pueden variar según las condiciones de obra y la absorción del soporte.

#### Características
Producto:
- Color: Blanco lechoso
- Materia activa: 45 %
- Punto de inflamación: > 100 °C
- Viscosidad a 25 °C: < 50 mPa·s (cP)
- Densidad a 25 °C: Aprox. 1,1 g/cm³
- Diluyente: Agua
Presentación y almacenaje:
- Formato: Garrafa de 5 kg; palés de 72 uds.
- Almacenaje: 5 a 25 °C; máx. 6 meses desde fabricación

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Protect Repel
- Garrafa de 5 kg

#### Conservación
Entre 5 y 25 °C. No almacenar más de 6 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y la humedad.

#### Dilución y consumo
- Dilución: 1 parte de producto por 14 partes de agua.
- Consumo: 1 kg (listo al uso) cubre 5 a 25 m² por capa, según el soporte.
- Entre pasadas: Mín. 8 h antes de pulir.
- Superficies nuevas: Esperar 30 días antes de tratar.
Valores aproximados; según el soporte.

### Protect Sanitary 2K (clave: protect-sanitary-2k)
No está a la venta en la tienda ahora mismo.
Revestimiento epoxi bicomponente sin disolvente
Datos clave: 4:1 Proporción de mezcla en peso (A:B); 15-20 min Tiempo de aplicación tras la mezcla; 100 % Sólidos en volumen (aprox.); 200 µm Espesor recomendado por capa

#### Producto
Revestimiento epoxi de dos componentes, sin disolvente y curado con amina, para el acabado continuo de hormigón previamente imprimado y sellado. Deja un pavimento liso, estético y lavable, con elevadas prestaciones fisicoquímicas.
- Para industria alimentaria, almacenes y naves industriales.
- Apto para depósitos y silos; sin juntas.
- Elevada resistencia química, mecánica y a la abrasión.

#### Composición
Componente A: resina epoxi pigmentada. Componente B: endurecedor de amina. Proporción de mezcla 4:1 en peso (20 + 5 partes).
Sólidos en volumen: 100 % aprox. Colores: gris, rojo y verde (otros, consultar).

#### Prestaciones
- Recubrimiento antipolvo para pavimentos de hormigón; fácilmente limpiable.
- Buenas propiedades de aplicación y sin tiempo de inducción.
- Excelente resistencia al agua durante el curado; de lo contrario, pueden aparecer defectos superficiales y de anclaje.

#### Preparación del soporte
El hormigón debe estar imprimado o sellado hasta la saturación total de los poros, sin haber superado el tiempo máximo de repintado de la capa anterior.
Si la solera tiene irregularidades pronunciadas, repararlas antes con un mortero con la misma imprimación.

#### Aplicación
Verter el componente B sobre el A y mezclar con batidor lento hasta obtener una mezcla homogénea. Solo se dispone de 15-20 minutos para aplicar.
Airless, brocha o rodillo: hasta formar una capa continua. Con rodillo de pelo medio y dilución del 5-8 % (producto autonivelante). La pistola de aire convencional no es adecuada.
Aplicar 600-800 g/m² entre las dos capas (400-600 µm de película). Si se supera el tiempo máximo entre capas, lijar la superficie para asegurar la adherencia.

#### Sistema de pintado
Tras el sellado, dos manos cruzadas. No necesita capa adicional; no se recomienda como acabado en exterior.
Antideslizante: sembrar arena de sílice de 0,2-0,6 mm hasta saturación sobre la primera capa recién aplicada; barrer el exceso antes de la segunda capa.

#### Precauciones especiales
- No aplicar con frío ni lluvia. Evitar humedad relativa elevada durante el secado y curado: pueden aparecer velos amínicos (matizado superficial). En ese caso, lavar con agua dulce acidulada y dar una capa general.
- Producto para operarios profesionales. No tóxico ni inflamable en condiciones normales de manipulación. Seguir la etiqueta y la Ficha de Datos de Seguridad.
- Limpiar los equipos de inmediato con un disolvente compatible, antes de que el producto polimerice.

#### Características
Producto:
- Color y aspecto: Gris, rojo y verde (otros, consultar); brillante
- Peso específico: 1,30 g/cm³
Aplicación:
- Tiempo de aplicación: 15-20 min tras la mezcla
- Rendimiento práctico: 3,8 m²/kg para 200 µm secas
- Presión airless (boquilla): 15-19 milésimas; aprox. 140 bar
- Temperatura y humedad: 10 a 35 °C; humedad relativa < 70 %
Secado y curado:
- Secado al tacto / sin pegajosidad (25 °C): < 2 h / < 6 h
- Tiempo entre capas: 12-24 h (25 °C); 24 h a 2 días (20 °C)
- Transitable (20 °C): 2 días
- Curado completo: > 7 días (25 °C); > 12 días (15 °C)
- Formato: Componente A 4 kg + componente B 1 kg

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Componente A: 4 kg
- Componente B (endurecedor): 1 kg

#### Conservación
Mínimo 24 meses (componente A) y 12 meses (componente B) a 20 °C, en su envase original cerrado, aislado de fuentes de calor y eléctricas. Cerrar bien los envases abiertos y mantenerlos en vertical.

#### Resistencia química
- Amoniaco, sosa (3 %): Inalterado tras 1 año.
- Agua potable y de mar: Inalterado tras 6 años.
- Vino, cerveza, sidra: Inalterado tras 6 años.
- Aceite de oliva, azúcar (disolución): Inalterado tras 6 años.
Resultados de ensayos de inmersión.

### Protect Diluent (clave: protect-diluent)
No está a la venta en la tienda ahora mismo.
Disolvente de evaporación media-lenta para poliuretanos
Datos clave: 5 L Formato del envase; 0,87 g/cm³ Densidad a 20 °C; 5 °C Punto de inflamación; Media-lenta Velocidad de evaporación

#### Producto
Mezcla de disolventes especial para diluir los barnices de poliuretano de la gama Protect Solvent. De evaporación media-lenta, con efecto antivelo.
- Líquido incoloro, ligeramente soluble en agua.
- Adecuado para imprimaciones, pinturas acrílicas y sintéticas, barnices, esmaltes, aparejos y tapaporos.
- Antivelo: ayuda a evitar el velado de la película.

#### Usos
- Dilución de Protect Solvent 2K, Protect Solvent Grip 2K y Protect Solvent Metallic 2K.
- Ajuste de la viscosidad para aplicación a pistola o a rodillo, según el soporte y la temperatura.

#### Soporte y aplicación
La superficie base debe estar regularizada, limpia y libre de polvo, grasa y sustancias extrañas.
Al ser un producto al disolvente, aplicar con buena renovación de aire y con las medidas de protección necesarias.

#### Precauciones especiales
- Inflamable (punto de inflamación: 5 °C): eliminar todas las fuentes de ignición y mantener alejado de materiales oxidantes.
- No comer, beber ni fumar durante la aplicación.
- Tóxico por ingestión. Mantener fuera del alcance de los niños.
- En caso de contacto con los ojos, lavar con agua limpia y abundante.
- Proteger los envases de las altas temperaturas y de la exposición directa al sol.

#### Conservación y almacenaje
- Conservar según la normativa local, en un área separada y homologada.
- Almacenar en el envase original, en un lugar seco, fresco y bien ventilado, lejos de luz solar directa, materiales incompatibles, comida y bebida.
- Guardar bajo llave. Mantener el envase bien cerrado y en posición vertical. No almacenar en recipientes sin etiquetar.

#### Eliminación y medio ambiente
Reducir al máximo la producción de residuos y estudiar su revalorización o reciclado. No verter en desagües ni en el medio ambiente.
Eliminar el producto y los envases en un punto autorizado, según la legislación local y nacional (incineración controlada en plantas de residuos químicos).

#### Características
Producto:
- Aspecto: Líquido incoloro
- Densidad a 20 °C: 0,87 g/cm³
- Solubilidad: Ligeramente soluble en agua
- Punto de inflamación: 5 °C
- Evaporación: Media-lenta; antivelo
- Formato: Envase de 5 L

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Protect Diluent
- Envase de 5 L

#### Conservación
Conservar en el envase original bien cerrado y en posición vertical, en un área seca, fresca y bien ventilada, alejado de fuentes de ignición, del sol directo y de materiales oxidantes, y bajo llave.

#### Dilución recomendada
- Protect Solvent 2K: 10 a 20 %.
- Protect Solvent Grip 2K: 10 a 20 %.
- Protect Solvent Metallic 2K: 10 a 30 %.
Según el soporte, la temperatura y el método de aplicación (pistola o rodillo).

### Familia: Veladuras
Metallic Lasur: veladura en Gold, Silver, Copper o Bronze que sella la superficie frente al agua.

### Metallic Lasur (clave: metallic-lasur)
Formatos a la venta: Bote de 5 kg, Bote de 2 kg.
Veladura metálica sellante al agua
Datos clave: 50 ml/m² de producto (según soporte); > 12 h Secado al tacto (20 °C); 1 h Penetración mínima antes de pulir; 5 L Formato del envase

#### Composición
Las veladuras de efecto metálico (Gold, Silver, Copper y Bronze) y de color (Black y Pearl) funcionan como un sellador al agua: se aplican sobre superficies de materiales porosos y los protegen de la penetración de agua, sales disueltas y manchas de aceite.

#### Usos
Se adhieren perfectamente a cualquier paramento de construcción: morteros, hormigones, piedras naturales, cerámicas, fibrocementos, etc., y de forma especial a nuestra gama de morteros.

#### Propiedades
Reducen de forma notable la absorción de agua de los materiales tratados y, en consecuencia:
- Mantienen el color natural y el acabado de la superficie.
- Las superficies tratadas son completamente seguras para el contacto con alimentos.
- Mínima sensibilidad a los ciclos de hielo-deshielo.

#### Importante
Por su carácter alcalino, los materiales empleados para el almacenamiento y la manipulación deben ser adecuados para productos alcalinos; hay que evitar el aluminio y las aleaciones de metales ligeros. No aplicar sobre carpinterías de aluminio, madera ni herrajes de aleaciones ligeras.

#### Modo de empleo
- Cubrir generosamente toda la superficie (con llana, rodillo, esponja, etc.).
- Dejar que el producto penetre al menos 1 hora.
- Eliminar el exceso con un paño seco de pulir o con un disco de fieltro a máquina.
- Limpiar los utensilios con agua.

#### Recomendaciones generales
- La superficie debe estar limpia, sólida, libre de polvo y exenta de partes mal adheridas.
- Las superficies deben estar completamente secas antes de la aplicación.
- Sobre cemento reciente, esperar un curado mínimo de 3 días.
- La superficie tratada debe permanecer sin alteraciones (lluvias, hielo, condensación) durante un mínimo de 24 horas.
- Evitar el contacto con la humedad durante las 15 horas siguientes.
- Para limpiar las superficies selladas, usar detergentes de pH neutro disueltos en agua templada.

#### Características
- Color: Metálico: Gold, Silver, Copper, Bronze. De color: Black y Pearl. Posibilidad de otro color.
- Rendimiento: 50 ml/m² de producto (según soporte)
- Secado al tacto (20 °C): > 12 h
- Profundidad de penetración: Según la porosidad del material y la climatología
- Composición: Emulsión acuosa, base agua
- Densidad: ca. 0,78 g/cm³
- Apariencia: Concentrado
- Punto de inflamación: 100 °C
- Resistencia a la congelación: —

#### Presentación
- Envases de 5 L

#### Conservación
Almacenar en su envase original cerrado, a temperaturas entre -20 y +30 °C. Una vez abierto el envase, hay que utilizar todo el producto.

#### Características técnicas del ligante
- Contenido en sólidos (DIN ISO 1625; 1 h; 105 °C): 60 ± 1 %
- Viscosidad (DIN EN ISO 2555; husillo 3; 20 min⁻¹; 23 °C): 3000 ± 1000 mPa·s
- Valor pH (DIN ISO 976): 8 ± 1
- Tamaño de partícula (dispersión): Aprox. 0,5 µm
- Temp. mínima de formación de película, TMFP (DIN ISO 2115): Aprox. 0 °C
- Densidad (ISO 8962): Aprox. 1 g/cm³
- Película*: aspecto: Casi clara, muy pegajosa
- Temp. de transición vítrea Tg (DIN 53 765; DSC; velocidad de calentamiento 10 K/min): Por debajo de -65 °C
* Película secada en clima normalizado de 23 °C y 50 % de humedad relativa (DIN EN 23 270).
Otros datos: estos datos sirven para caracterizar mejor el producto. No se determinan con regularidad y no forman parte de la especificación.

#### Efecto acabado
Gold · Silver:

### Familia: Metal puro
Zement Metallic: efecto de metal en latón, bronce, cobre, aluminio u óxido.

### Zement Metallic (clave: zement-metallic)
Formatos a la venta: Bote de 5 kg, Bote de 2 kg.
Revestimiento de metal puro listo al uso
Datos clave: 300 g/m² Consumo aproximado por capa (según soporte); 2,3 kg/l Densidad en pasta; ± 24 h Secado entre capas antes de lijar; 5 / 2 kg Formatos de envase

#### Producto
Pasta lista para aplicar que combina cuarzos micronizados con polvo de metal real y resinas de última generación. Se trabaja a llana como un microcemento y, una vez lijada, deja una superficie de metal auténtico con un brillo que ningún acabado sintético consigue.
Disponible en cinco acabados: Brass (latón), Bronze (bronce), Copper (cobre), Aluminium (aluminio) y Oxide (óxido).
Brass, Bronze, Copper y Aluminium cumplen las especificaciones de la norma UNE-EN 15824 para revestimientos, dentro de los límites de uso prescritos.

#### Usos
- Renovación de suelos existentes o sustitución de moquetas.
- Paredes y suelos, gracias a su gran adherencia.
- Interior y exterior, sobre soportes firmes y con mordiente.
- Muebles, estanterías y encimeras.
- Revestimiento sobre cerámica en baños y cocinas.

#### Campo de aplicación
Pensado para decorar paramentos verticales y horizontales en espacios comerciales y residenciales: tiendas, oficinas, restaurantes, vestíbulos, zonas de exposición, viviendas o parques temáticos.
Apto para suelos con calefacción radiante, siempre que la instalación cuente con sus protecciones homologadas y con morteros autonivelantes adecuados que no transmitan fisuras a las capas superiores.

#### Prestaciones
Resistencia química:
- No le afectan los ambientes marinos ni la lluvia ácida (vapores sulfurosos).
- Resiste la polución carbónica.
- Soporta soluciones alcalinas y ácidas diluidas.
Comportamiento físico:
- Resistente a la radiación ultravioleta.
- Mantiene sus propiedades entre -30 y +60 °C.
- No inflamable en estado pastoso; en seco, combustión lenta sin llama a 250 °C.
- Seco y protegido con barniz, resiste el lavado y la lluvia.
- Sella porosidades y microfisuras capilares del soporte.

#### Ventajas
- Muy buena fluidez y trabajabilidad.
- Aporta gran dureza y resistencia al soporte.
- Se limpia fácilmente con un paño húmedo y detergente neutro.
- Totalmente inodoro una vez polimerizado.

#### Precauciones especiales
- Contiene cemento y partículas metálicas: evitar el contacto con ojos y piel y no inhalar el polvo del lijado.
- Trabajar con guantes de goma y gafas de protección.
- No aplicar con temperatura ambiente inferior a 5 °C ni superior a 30 °C.
- Mantener fuera del alcance de los niños.
- Eliminar los envases vacíos según la normativa vigente.

#### Características
Datos del producto:
- Composición: Cuarzos micronizados, polvo de metal y resinas
- Acabados: Brass, Bronze, Copper, Aluminium y Oxide
- Densidad en pasta: 2,3 kg/l
Aplicación:
- Consumo: 300 g/m² por capa, según soporte
- Tiempo de trabajo: 30 minutos, según viento, temperatura y humedad
- Secado entre capas: ± 24 horas
- Temperatura de aplicación: Entre +5 °C y +30 °C
Prestaciones:
- Temperatura de servicio: De -30 a +60 °C
- Reacción al fuego: No inflamable en pasta; combustión sin llama a 250 °C en seco
- Formato: Botes de 5 kg y de 2 kg

#### Soportes
Se adhiere a una gran variedad de superficies:
- Basis 0,4 Aqua Mix, en sustitución de la capa de Fein.
- Morteros de cemento y hormigón liso desencofrado, sin restos de desencofrante.
- Enlucidos de yeso de buena calidad (solo interior), imprimados con Zement Prime.
- Fibrocemento, madera maciza, aglomerados, tableros de fibras y paneles metálicos.
Rascar las superficies pintadas o barnizadas hasta dejar un fondo sólido y absorbente, y cepillar el soporte para retirar polvo e impurezas. Usar recipientes de plástico.

#### Presentación
- Botes de 5 kg y de 2 kg

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado y protegido de la intemperie y la humedad.

#### Modo de empleo
- 1. Imprimación: Zement Prime, para consolidar el soporte y regular su absorción (imprescindible sobre yeso).
- 2. Primera capa: Abrir el bote y aplicar a llana de acero inoxidable. Alisar durante los 30 minutos de trabajo.
- 3. Lijado: Con la capa seca (± 24 h), lijar con grano 400 y aplicar la segunda capa.
- 4. Pulido: A las 24 h, pulir con lijas progresivas (240, 400, 600, 800, 1500, 3000, 6000, 8000 hasta 10000) y lijadora no excéntrica.
- 5. Protección: Dos manos de Protect Aqua 2K para un efecto natural; en suelos con más exigencia, Protect Solvent Metallic 2K.
Después de cada lijado, retirar el polvo negro con un paño húmedo para que no oscurezca el metal. Trabajar la superficie de abajo hacia arriba. No aplicar con lluvia, viento cálido intenso ni temperaturas superiores a 30 °C.

### Familia: Metal sintético
Metallic Direkt, acabado de metal sintético. Su ficha técnica está en preparación: pregúntanos si la necesitas.

### metallic-direkt (clave: metallic-direkt)
Formatos a la venta: Bote de 5 kg, Bote de 2 kg.
Sin ficha técnica publicada: para detalles, el equipo de Zement.

### Familia: Corcho para revestimientos y pavimentos
Fein y Mittel Kork: acabado liso tipo microcemento, cálido al tacto, para suelos y paredes de interior.

### Fein 0,02/0,06 Kork (clave: fein-0-02-0-06-kork)
Formatos a la venta: Cubo de 12 kg.
Revestimiento acrílico con corcho, listo al uso
Datos clave: < 0,060 Conductividad térmica (W/m·K); Bfl-s1 Reacción al fuego; 0,9 Consumo por capa (kg/m²); 12 kg Cubo

#### Producto
Revestimiento acrílico en pasta, listo al uso, elaborado con corcho natural de granulometría fina (0,02 a 0,06 mm). Une la calidez y el tacto del corcho con un acabado continuo, sin juntas, impermeable y aislante. Se trabaja a llana como un microcemento y es pisable.
- Impermeable y permeable al vapor de agua.
- Aislante térmico y acústico.
- Tacto cálido y suave: ideal como suelo de interior.

#### Usos
- Suelos y paredes de interior con acabado liso tipo microcemento.
- Pisable: apto para el tránsito peatonal una vez curado.

#### Propiedades
- Impermeabilizante: protege el soporte frente al agua.
- Aislante térmico: reduce los puentes térmicos y mejora el confort.
- Aislante acústico: atenúa el ruido y mejora la acústica del espacio.
- Transpirable: deja pasar el vapor de agua.

#### Prestaciones técnicas
Prestaciones térmicas y acústicas:
- Conductividad térmica λ: < 0,060 W/m·K
- Ruido de impacto ΔLw: > 4 dB
- Absorción acústica αw: > 0,10
Protección frente al agua:
- Absorción capilar w: < 0,05 kg/(m²·h0,5)
- Permeabilidad al vapor de agua Sd: < 0,5 m (clase I)
- Adherencia al hormigón, 28 días: > 1,5 N/mm²

#### Aplicación
Remover en el envase hasta que la pasta quede homogénea. No añadir agua ni otros productos.
Aplicar sobre un soporte limpio, firme, seco y correctamente imprimado.
Extender con llana de acero en 2 capas finas, como un microcemento, dejando secar entre capas.
En suelos, proteger el acabado con un barniz adecuado.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza y trabajabilidad a la petición del cliente.

#### Consumo
Consumo aproximado (según soporte): 0,9 kg/m² por capa; 1,8 kg/m² en 2 capas.

#### Ventajas
- Muy buena trabajabilidad: se extiende con facilidad a llana.
- Gran adherencia sobre múltiples soportes.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Base agua, sin disolventes y con bajo contenido en COV.

#### Precauciones especiales
- Usar guantes y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar por debajo de 5 °C ni por encima de 35 °C.
- Proteger de las heladas durante el transporte y el almacenamiento.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta acrílica al agua, lista para usar
- Composición: Granulado de corcho natural en dispersión acrílica
- Aspecto: Pasta de color corcho natural
- Granulometría: 0,02 a 0,06 mm
- Densidad aparente de la pasta: Aprox. 1.050 kg/m³
- Contenido en sólidos: > 65 %
Aplicación:
- Espesor por capa: 0,5 a 1 mm
- Espesor total (2 capas): 1 a 2 mm
- Secado al tacto (20 °C): 1 h
- Tiempo entre capas (20 °C): 4 h
- Tránsito peatonal (20 °C): 24 h
- Temperatura de aplicación: 5 a 35 °C
- Reacción al fuego: Bfl-s1
- COV: < 10 g/L

#### Certificados
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Cubo de 12 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie, de las heladas y del sol directo. Almacenar entre 5 y 30 °C.

### Mittel 0,2 Kork (clave: mittel-0-2-kork)
Formatos a la venta: Cubo de 12 kg.
Revestimiento acrílico con corcho, listo al uso
Datos clave: < 0,055 Conductividad térmica (W/m·K); Bfl-s1 Reacción al fuego; 1,4 Consumo por capa (kg/m²); 12 kg Cubo

#### Producto
Revestimiento acrílico en pasta, listo al uso, elaborado con corcho natural de granulometría media (0,2 mm). Une la calidez y el tacto del corcho con un acabado continuo, sin juntas, impermeable y aislante. Se trabaja a llana como un microcemento y es pisable.
- Impermeable y permeable al vapor de agua.
- Aislante térmico y acústico.
- Tacto cálido y suave: ideal como suelo de interior.

#### Usos
- Suelos y paredes de interior con acabado liso tipo microcemento.
- Pisable: apto para el tránsito peatonal una vez curado.

#### Propiedades
- Impermeabilizante: protege el soporte frente al agua.
- Aislante térmico: reduce los puentes térmicos y mejora el confort.
- Aislante acústico: atenúa el ruido y mejora la acústica del espacio.
- Transpirable: deja pasar el vapor de agua.

#### Prestaciones técnicas
Prestaciones térmicas y acústicas:
- Conductividad térmica λ: < 0,055 W/m·K
- Ruido de impacto ΔLw: > 6 dB
- Absorción acústica αw: > 0,15
Protección frente al agua:
- Absorción capilar w: < 0,05 kg/(m²·h0,5)
- Permeabilidad al vapor de agua Sd: < 0,5 m (clase I)
- Adherencia al hormigón, 28 días: > 1,5 N/mm²

#### Aplicación
Remover en el envase hasta que la pasta quede homogénea. No añadir agua ni otros productos.
Aplicar sobre un soporte limpio, firme, seco y correctamente imprimado.
Extender con llana de acero en 2 capas finas, como un microcemento, dejando secar entre capas.
En suelos, proteger el acabado con un barniz adecuado.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza y trabajabilidad a la petición del cliente.

#### Consumo
Consumo aproximado (según soporte): 1,4 kg/m² por capa; 2,8 kg/m² en 2 capas.

#### Ventajas
- Muy buena trabajabilidad: se extiende con facilidad a llana.
- Gran adherencia sobre múltiples soportes.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Base agua, sin disolventes y con bajo contenido en COV.

#### Precauciones especiales
- Usar guantes y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar por debajo de 5 °C ni por encima de 35 °C.
- Proteger de las heladas durante el transporte y el almacenamiento.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta acrílica al agua, lista para usar
- Composición: Granulado de corcho natural en dispersión acrílica
- Aspecto: Pasta de color corcho natural
- Granulometría: 0,2 mm
- Densidad aparente de la pasta: Aprox. 950 kg/m³
- Contenido en sólidos: > 65 %
Aplicación:
- Espesor por capa: 1 a 1,5 mm
- Espesor total (2 capas): 2 a 3 mm
- Secado al tacto (20 °C): 2 h
- Tiempo entre capas (20 °C): 6 h
- Tránsito peatonal (20 °C): 48 h
- Temperatura de aplicación: 5 a 35 °C
- Reacción al fuego: Bfl-s1
- COV: < 10 g/L

#### Certificados
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Cubo de 12 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie, de las heladas y del sol directo. Almacenar entre 5 y 30 °C.

### Familia: Revestimiento térmico y acústico
Grob 3/4 mm Kork: acabado rugoso para paredes, con la máxima protección térmica y acústica.

### Grob 3/4 mm Kork (clave: grob-3-4-mm-kork)
Formatos a la venta: Cubo de 12 kg.
Revestimiento acrílico con corcho, listo al uso
Datos clave: < 0,050 Conductividad térmica (W/m·K); B-s1, d0 Reacción al fuego; 3,0 Consumo por capa (kg/m²); 12 kg Cubo

#### Producto
Revestimiento acrílico en pasta, listo al uso, elaborado con corcho natural de granulometría gruesa (3 a 4 mm). Une la calidez del corcho con un acabado continuo, sin juntas, impermeable y aislante. Pensado para fachadas interiores, ofrece la máxima protección térmica y acústica de la gama.
- Impermeable y permeable al vapor de agua.
- Máxima protección térmica y acústica: a mayor granulometría y mayor espesor de capa, mayor protección.
- Acabado rugoso y decorativo, de aspecto natural.

#### Usos
- Fachadas interiores y paramentos verticales.
- Zonas que requieren máximo aislamiento térmico y acústico.

#### Propiedades
- Impermeabilizante: protege el soporte frente al agua.
- Aislante térmico: reduce los puentes térmicos y mejora el confort.
- Aislante acústico: atenúa el ruido y mejora la acústica del espacio.
- Transpirable: deja pasar el vapor de agua.

#### Prestaciones técnicas
Prestaciones térmicas y acústicas:
- Conductividad térmica λ: < 0,050 W/m·K
- Absorción acústica αw: > 0,25
Protección frente al agua:
- Absorción capilar w: < 0,05 kg/(m²·h0,5)
- Permeabilidad al vapor de agua Sd: < 0,5 m (clase I)
- Adherencia al hormigón, 28 días: > 1,0 N/mm²

#### Aplicación
Remover en el envase hasta que la pasta quede homogénea. No añadir agua ni otros productos.
Aplicar sobre un soporte limpio, firme, seco y correctamente imprimado.
Extender con llana en 2 capas de 3 a 4 mm, dejando secar entre capas.
Uso no apto para tránsito peatonal.
Según la temperatura, la humedad y el método de trabajo, el producto puede adaptarse en secado, dureza y trabajabilidad a la petición del cliente.

#### Consumo
Consumo aproximado (según soporte): 3,0 kg/m² por capa; 6,0 kg/m² en 2 capas.

#### Ventajas
- Muy buena trabajabilidad: se extiende con facilidad a llana.
- Gran adherencia sobre múltiples soportes.
- Fácil de limpiar con un paño húmedo y detergente neutro.
- Base agua, sin disolventes y con bajo contenido en COV.

#### Precauciones especiales
- Usar guantes y gafas de seguridad.
- Mantener fuera del alcance de los niños.
- No aplicar por debajo de 5 °C ni por encima de 35 °C.
- Proteger de las heladas durante el transporte y el almacenamiento.
- Eliminar los envases vacíos conforme a la normativa legal vigente.

#### Características
- Tipo: Pasta acrílica al agua, lista para usar
- Composición: Granulado de corcho natural en dispersión acrílica
- Aspecto: Pasta de color corcho natural
- Granulometría: 3 a 4 mm
- Densidad aparente de la pasta: Aprox. 800 kg/m³
- Contenido en sólidos: > 65 %
Aplicación:
- Espesor por capa: 3 a 4 mm
- Espesor total (2 capas): 6 a 8 mm
- Secado al tacto (20 °C): 4 h
- Tiempo entre capas (20 °C): 12 h
- Temperatura de aplicación: 5 a 35 °C
- Reacción al fuego: B-s1, d0
- COV: < 10 g/L

#### Certificados
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Cubo de 12 kg
- Palé de 36 unidades

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie, de las heladas y del sol directo. Almacenar entre 5 y 30 °C.

### Familia: Playa de arena
Revestimiento de arena para piscinas tipo playa: aspecto de arena natural, antideslizante en seco y en mojado, y sin mantenimiento.

### Zement Dune 2K (clave: zement-dune)
Formatos a la venta: Kit de 20 kg.
Poliuretano alifático para aglomerar áridos naturales
Datos clave: 100 % Contenido en sólidos; 90-120 min Tiempo de trabajo a 20 °C; 55 D Dureza Shore; 24 MPa Resistencia a tracción

#### Producto
Resina de poliuretano alifático sin disolventes para aglomerar áridos naturales. Da un pavimento liso, atractivo y contemporáneo, duro y de bajo mantenimiento, con acabado poroso o semiporoso según el árido empleado.
- Revestimiento continuo sin juntas, flexible y resistente al agrietamiento.
- Se suministra incoloro; al ser un isocianato alifático, no cambia de color bajo la luz solar.

#### Usos
- Senderos, aceras, zonas peatonales y pasarelas.
- Aparcamientos, carriles bici y carreteras (para tráfico vehicular, consultar a nuestro departamento técnico).
- Alcorques, cercos, parques temáticos, locales comerciales y proyectos de diseño.

#### Soportes
- Planos, nivelados, compactos y cohesivos (tracción mínima de 1,5 N/mm²), de superficie uniforme.
- Sin grietas ni fisuras (repararlas antes), limpios y secos, sin polvo, partículas sueltas, aceites, residuos orgánicos ni lechada.
- Soportes asfálticos limpios y secos. Bordes rematables con ladrillo, piedra u hormigón.
- Puntos críticos: consultar a nuestro servicio técnico.

#### Condiciones ambientales
- Temperatura del soporte de 10 a 25 °C; ambiente de 10 a 30 °C y humedad relativa del 30 al 80 %.
- Humedad del soporte inferior al 4 %.
- Con temperaturas más altas, tomar precauciones específicas; con temperaturas más bajas, el curado es muy lento.
- El calor y la humedad elevados pueden provocar burbujas o espuma.

#### Aplicación
Homogeneizar el producto y añadirlo a los áridos, colocados antes en una mezcladora mecánica adecuada.
Mezclar áridos y resina 2 minutos y verter enseguida en una carretilla para llevarlo al lugar de aplicación, respetando el tiempo de trabajo. Impregnar cada lote por completo y durante el mismo tiempo para evitar diferencias de tonalidad.
Extender y compactar a la profundidad deseada con espátula lisa (sin dientes) o llana.
Se recomienda un sellado final con la misma resina diluida o con un sellador de poliuretano alifático, sin acumular producto: el exceso absorbido puede espumar y manchar.
Usar áridos limpios y con la distribución de tamaños adecuada: las partículas finas dificultan la adhesión.

#### Resistencia química
Contacto con la superficie durante 24 h a temperatura ambiente. Escala: 5 = sin alteración; 0 = no recomendado.
White spirit, gasolina, gasóleo, xileno, acetato de metoxipropilo, alcohol isopropílico, café, aceite
- 5: 
lubricante, Skydrol, lejía, ácido tricloroisocianúrico, formalina, hidróxido de sodio, amoniaco (3 %)
Etanol, peróxido de hidrógeno
- 4: 
Ácido acético (10 %)
- 2: 
Ácido sulfúrico (30 %)
- 1: 

#### Recomendaciones
- Contiene isocianatos: seguir la hoja de seguridad y proteger piel y ojos.
- Solo para uso industrial y profesional; no apto para bricolaje.
- Limpiar las herramientas con disolvente de poliuretano mientras el producto está fresco; endurecido, solo se elimina con decapantes especiales.
- Tratar los envases vacíos como llenos y entregarlos a un gestor de residuos autorizado.

#### Características
Antes de la aplicación:
- Composición: Poliisocianato alifático sin disolventes; líquido
- Contenido en sólidos: 100 %
- Punto de inflamación: 100 °C
- Color: Blanquecino (curado: incoloro)
- Densidad (20 °C): 1,12 g/cm³
- Viscosidad (20 °C): Aprox. 2.500 mPa·s
- Tiempo de trabajo: 90-120 min (20 °C, 40 % HR)
Producto final:
- Estado final: Sólido elastomérico; densidad del film 1,10-1,15 g/cm³
- Elongación máxima: 21 %
- Resistencia a tracción: 24 MPa
- Dureza Shore: 55 D
- Absorción de agua: Despreciable (6 días, 20 °C)
Curado:
- Secado al tacto / total: 5-7 h / 18-24 h (20 °C, 40 % HR; taco de 4 cm)
- Puesta en servicio: Tráfico ligero a las 24-48 h de curado

#### Normas de ensayo de referencia
- Resistencia al deslizamiento: clase 2 según UNE-EN 12633 (2003).
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Envase metálico de 5 kg
- Envases de 25 kg y 200 kg

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado. Conservar entre 10 y 30 °C.

#### Consumo y espesores
- Árido 2-6 mm: Resina 5-7 % (800 g/cm/m²); 1,25 kg por 25 kg de piedra.
- Árido 6-8 mm: Resina 4-6 % (640 g/cm/m²); 1 kg por 25 kg de piedra.
- Soporte duro: Tráfico peatonal: 10 mm (2-6 mm) o 24 mm (6-8 mm).
- Soporte blando: Tráfico peatonal: 30 mm.
Piedra: 17 kg/cm/m². Valores orientativos; porcentajes sobre el peso del árido.

### Zement Dune 3K (clave: zement-dune-3k)
Formatos a la venta: Kit de 20 kg.
Poliuretano alifático bicomponente para aglomerar piedra decorativa
Datos clave: 100 : 108 Mezcla A : B en peso; 20 min Tiempo de trabajo a 25 °C; 85 A Dureza Shore; 6,5 kg Kit A + B

#### Producto
Resina transparente de poliuretano alifático de dos componentes para aglomerar piedra decorativa. Da pavimentos lisos, modernos y resistentes, de bajo mantenimiento, porosos o semiporosos según el árido, con un acabado duro y resistente.
- Poliuretano alifático: no amarillea.
- Estable entre -15 y 80 °C.

#### Usos
- Pavimentos decorativos de piedra aglomerada, porosos o semiporosos.
- Tráfico peatonal; para tráfico vehicular, consultar a nuestro departamento técnico.

#### Soportes
- Nivelados, cohesivos y compactos (tracción mínima de 1,5 N/mm², pull-off), de aspecto regular.
- Sin fisuras ni grietas (tratarlas antes), limpios y secos, sin polvo, partículas sueltas, lechadas, grasas, aceites ni musgos.
- Soportes asfálticos limpios y secos. Bordes rematables con ladrillo, piedra u hormigón.
- Puntos críticos: consultar a nuestro servicio técnico.

#### Condiciones ambientales
- Soporte de 10 a 25 °C; aire de 10 a 30 °C; humedad relativa del 30 al 80 %.
- Humedad del soporte inferior al 4 %.
- Con más calor, precauciones adicionales (consultar al fabricante); con menos, el curado es muy lento.
- Calor y humedad elevados provocan burbujas y espuma.

#### Aplicación
Homogeneizar por separado los componentes A y B y mezclarlos (A = 100, B = 108 en peso).
Añadir la mezcla A+B al árido y mezclar 2 minutos con un aparato adecuado; extender enseguida. Mezclar cada lote durante el mismo tiempo para evitar diferencias de color.
Extender de forma uniforme al espesor deseado con llana plana y presionar suavemente para obtener una superficie lisa y compacta.
Se recomienda sellar con una capa fina de sellador de poliuretano monocomponente para evitar el desgaste superficial.
Usar áridos limpios y con buena distribución de tamaños: las partículas finas dificultan la adhesión.

#### Recomendaciones
- El componente B contiene isocianatos: seguir la hoja de seguridad, ventilar y evitar el contacto con la piel.
- Solo para uso industrial y profesional; no apto para bricolaje.
- No mezclar más de 7 litros por tanda (reacciones peligrosas).
- Tratar los envases vacíos como llenos y entregarlos a un gestor autorizado. Los restos de A y B pueden mezclarse, siempre en la proporción recomendada.

#### Características
Antes de la aplicación:
- Composición: A: mezcla de polioles; B: poliisocianato sin disolventes; ambos líquidos
- Contenido no volátil: A aprox. 100 %; B 100 %
- Punto de inflamación: A y B > 100 °C
- Color: A amarillo; B incoloro
- Densidad (25 °C): A 1,01 g/cm³; B 1,16 g/cm³
- Viscosidad (25 °C): A 4.300 mPa·s; B 2.500 mPa·s
- Relación de mezcla: A = 100, B = 108 (en peso)
Mezcla A+B:
- Aspecto: Amarillo claro; viscosidad 2.800 mPa·s (25 °C)
- Tiempo de trabajo: 20 min a 25 °C; pot life 55 min (22 °C, 40 % HR)
Producto final:
- Estado final: Poliuretano sólido, amarillo claro; alifático, no amarillea
- Dureza Shore: 85 A (ISO 868)
- Elongación máxima: 96 %
- Tracción máxima: 6 MPa (EN ISO 527-1/3)
- Temperatura de uso: Estable entre -15 y 80 °C

#### Normas de ensayo de referencia
- Dureza Shore: ISO 868. Propiedades mecánicas: EN ISO 527-1/3. Parámetros de control de calidad en la hoja de especificaciones.

#### Presentación
- Kit A + B de 6,5 kg
- A 3,12 kg + B 3,38 kg, envases metálicos

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado. Conservar entre 10 y 30 °C.

#### Consumo y espesores
- Árido 2-6 mm: Resina 5-7 % (800 g/cm/m²); 1,25 kg por 25 kg de piedra.
- Árido 6-8 mm: Resina 4-6 % (640 g/cm/m²); 1 kg por 25 kg de piedra.
- Soporte duro: Tráfico peatonal: 10 mm (2-6 mm) o 24 mm (6-8 mm).
- Soporte blando: Tráfico peatonal: 30 mm.
Piedra: 17 kg/cm/m². Valores orientativos; porcentajes sobre el peso del árido.

### Zement Dune Fix (clave: zement-dune-fix)
No está a la venta en la tienda ahora mismo.
Resina aglutinante para el revestimiento de arena zement dune
Datos clave: 7 % Sobre el peso del árido; 1,75 l Por saco de 25 kg de árido; > 20 días Antes de llenar la piscina; 5 kg Envase de resina

#### Producto
Resina aglutinante (componente B) del revestimiento de arena Zement Dune para piscinas tipo playa. Fija y une el árido de cuarzo, blanco o arena, y da un acabado altamente antideslizante en seco y en mojado.
- Fijador superficial y aglomerante en masa para unir áridos triturados.
- Colores del sistema: blanco y arena.
- No amarillea y no requiere mantenimiento.

#### Usos
- Resina del sistema de revestimiento de piscinas Zement Dune.
- Versión UV (Zement Dune Fix UV) para la mano final con rodillo.
- Revestimiento permeable al agua; evita el agua encharcada.

#### Resistencias del sistema
- Insensible a atmósferas marinas, lluvias ácidas y polución carbónica; soporta soluciones alcalinas y ácidas diluidas.
- Resistente a la radiación UV; conserva sus propiedades de -30 a +60 °C.
- Ininflamable en estado pastoso; seco, es impermeable al lavado y a la lluvia.
- Obtura porosidades y microfisuras capilares; inodoro una vez polimerizado.

#### Sistema de aplicación
1. Soporte en mal estado: corregir con Zement Repair 40 + Zement Latex Flex (25 kg + 4 l de resina + 4 l de agua), en el espesor que permita el árido.
2. Soporte en perfectas condiciones: imprimar con Zement Seal (sellador y barrera de vapor), dos manos puras con rodillo y al menos 24 h entre capas, hasta que cristalice. Sobre la segunda mano, espolvorear a mano Zement Quartz Sand como agarre.
3. Aplicar Zement Dune (árido blanco o arena, componente A, 25 kg) mezclado con Zement Dune Fix (componente B): 1,75 l, es decir, un 7 % sobre el peso del árido.
4. Con la superficie seca, lijar con grano 240.
5. Si se desea, dar con rodillo una mano generosa de Zement Dune Fix UV sobre toda la superficie.
No llenar la piscina hasta pasados 20 días como mínimo.

#### Recomendaciones
- No incorporar agua ni aditivos. Tratar las zonas singulares (fisuras) con la malla adecuada.
- Recipientes de plástico; llanas de plástico y acero inoxidable.
- No aplicar con riesgo de lluvia, heladas, cambios importantes de temperatura, insolación directa o viento fuerte; tener lonas a mano.
- Guantes y gafas protectoras. Mantener fuera del alcance de los niños; eliminar los envases conforme a la normativa vigente.

#### Características
Resina:
- Función: Aglutinante del árido Zement Dune (componente B)
- Dosificación: 7 % sobre el peso del árido (1,75 l por saco de 25 kg)
- Mano final: Zement Dune Fix UV con rodillo; una mano generosa
Aplicación:
- Espesor del revestimiento: 3-5 mm en una capa
- Temperatura de aplicación: 5 a 30 °C (sobre el pavimento)
- Secado al tacto / total: 6-7 h / 16-17 h
- Puesta en servicio: > 20 días
Rendimiento del sistema:
- Zement Seal: 1 l por 10-15 m² (dos manos)
- Zement Quartz Sand: 1 saco por 100 m² (máx. 1 por 50 m²)
- Zement Repair 40: 1,5 kg/m²/mm en una capa
- Zement Dune: Aprox. 1,5 kg/m²/mm; mín. 3 mm
Formato:
- Zement Dune Fix (B): Envase de 5 kg
- Zement Dune (A): Saco de 25 kg (blanco o arena)
- Zement Seal (A+B): 2,5 + 1,5 kg
- Zement Quartz Sand / Repair 40: Saco de 25 kg

#### Normas de ensayo de referencia
- Los parámetros de control de calidad se detallan en la hoja de especificaciones del producto.

#### Presentación
- Zement Dune Fix: envase de 5 kg
- Zement Dune (A): saco de 25 kg

#### Conservación
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y de la humedad.

### Familia: Pigmentos
Zement Color Lab: pigmentos para dar color a tu microcemento y morteros Zement, con carta NCS y colores que puedes mezclar entre sí.

### Zement Color Lab (clave: zement-color-lab)
Formatos a la venta: Bote de 250 ml.
Pastas pigmentarias para morteros y microcementos
Datos clave: 50 Colores NCS en carta; 1,23-2,90 Densidad (g/cm³); 1200 Viscosidad (mPa·s); 12 meses Conservación

#### Producto
Sistema de pigmentos formulado para cubrir las necesidades de rendimiento de los productos Zement, tanto en aplicaciones industriales como en alta decoración, con excelente resistencia a la intemperie en exteriores.
- Carta de colores referenciados con el sistema NCS, con la posibilidad de fabricar cualquier otro color de la carta.
- Totalmente compatibles entre sí: pueden mezclarse para crear un sistema completamente personalizado.

#### Usos
- Colorear morteros, microcementos y toda la gama Zement de base cemento.

#### Propiedades
- Fáciles de mezclar: se suministran preparados y prediluidos.
- Cada pigmento lleva un peso específico para conseguir el color referenciado en la carta NCS.

#### Características técnicas
- Aspecto: Líquido (pasta)
- Color: Carta de colores Zement (NCS)
- Olor: Ligero
- Punto de inflamación: 100 °C
- Densidad: Aprox. 1,23-2,90 g/cm³
- Viscosidad: Aprox. 1200 mPa·s
- Composición: Pastas pigmentarias de óxidos minerales de base acuosa

#### Aplicación
Se mezclan perfectamente con los productos de base cementosa y, sobre todo, con el microcemento. En microcemento, los pigmentos llevan la dosificación exacta para el formato del cubo.

#### Almacenaje
12 meses desde la fecha de fabricación, en su envase original cerrado, al abrigo de la intemperie y de la humedad.

#### Carta de colores ncs para bases cementicias
Además de los colores de la carta, bajo pedido se sirve cualquier otro color NCS. Al ser fabricantes, podemos servir cualquier color a su gusto: consulte con nuestro departamento comercial.
Por razones técnicas y de impresión, los colores una vez aplicados pueden presentar pequeñas diferencias respecto a la carta, debido al tipo de lacado, al tiempo de secado, al espesor aplicado, al aspecto superficial y al método de aplicación. Estas diferencias no serán motivo de reclamación.

## Reglas de la calculadora de proyecto (manual técnico)

Consumos en kg por m² y capa salvo que se diga otra cosa; «source» cita el apartado del manual.

```json
{
 "margin": {
  "default": 10,
  "max": 30,
  "source": "Manual, «Cómo leer las cantidades»: un margen del 10 % es una hipótesis de planificación, no un consumo oficial"
 },
 "layers": {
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
   "source": "Apdo. 4: malla preferente de 160 g/m², 80 g/m² con exigencia mínima, doble malla cruzada si el diagnóstico lo justifica; solape ≈10 cm y un 10 % como orientación inicial"
  },
  "coverMesh": {
   "product": "basis-0-4-aqua-mix",
   "source": "Apdo. 4: la malla de 160 g/m² puede exigir una capa adicional de preparación antes del Medium o Fino"
  }
 },
 "protection": {
  "sealPore": {
   "product": "zement-seal-pore",
   "rate": 0.05,
   "density": 1.03,
   "source": "Apdo. 7: tapaporos puro, 50 g de concentrado por m², solo cuando la última capa es de polvo (Aqua Mix); peso específico 1,03 g/cm³ (ficha)"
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
   "source": "Apdo. 8: A+B sin agua por m² y mano: quitaguas 50-70 g (mínimo 3 manos), rodillo 70-90 g (2 o 3), pistola 90-120 g; mezcla 3 A + 1 B + 1 de agua. El pedido toma el extremo alto"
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
   "source": "Apdos. 6 y 8: piscina, una mano a 3 A + 1 B + 4 de agua; consumo específico sin confirmar"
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
 "pool": {
  "h1": {
   "layers": [
    [
     "basis-grob-0-6-aqua-mix",
     2
    ],
    [
     "basis-0-4-aqua-mix",
     1
    ],
    [
     "mittel-0-2-aqua-mix",
     2
    ]
   ],
   "source": "Apdo. 6 (H1): Base Xtreme 2 + Base 1 + Medium 2, todo de polvo; sin tapaporos ni imprimación inicial"
  },
  "h2": {
   "product": "zement-repair-10",
   "ratePerMm": 1.5,
   "layers": 2,
   "thickness": 6,
   "water": 0.24,
   "source": "Apdo. 6 (H2): 1,5 kg de polvo por mm y m²; dos capas de unos 6 mm; agua 6 kg por saco de 25 kg (0,24); malla opcional"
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
    "fein-0-02-0-06-aqua-mix"
   ],
   "finish": "mittel-direkt-1k",
   "method": "squeegee",
   "reinforce": "prime2k",
   "decor": true,
   "source": "Apdos. 3 y 6 (A, B): preparación de polvo (Xtreme 2 + Base 1); acabado de pasta, A+B o polvo, 2 capas"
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
    "mittel-0-2-aqua-mix"
   ],
   "finish": "fein-direkt-1k",
   "method": "spray",
   "reinforce": "repair",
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
    "mittel-0-2-aqua-mix"
   ],
   "finish": "fein-direkt-1k",
   "method": "spray",
   "reinforce": "repair",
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
   "reinforce": "prime2k",
   "decor": false,
   "source": "Apdos. 3 y 6 (D): baño y ducha, acabado de pasta preferente (pasta o A+B en suelos); validar deslizamiento"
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
    "mittel-direkt-2k"
   ],
   "finish": "mittel-0-2-aqua-mix",
   "method": "squeegee",
   "reinforce": "prime2k",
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
    "fein-0-02-0-06-aqua-mix"
   ],
   "finish": "mittel-0-2-aqua-mix",
   "facade": true,
   "reinforce": "repair",
   "decor": false,
   "source": "Apdo. 6 (G): Xtreme 1 + Base 1 + Medium 2 de polvo; hidrorrepelente o tapaporos según el protocolo de fachada"
  },
  "pool": {
   "pool": true,
   "source": "Apdo. 6 (H1, H2)"
  }
 }
}
```
