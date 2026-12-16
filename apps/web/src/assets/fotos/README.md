# Fotos de banco de imágenes

Fotos de [Pexels](https://www.pexels.com/license/) (uso comercial gratuito, sin atribución
obligatoria), elegidas por mostrar superficies continuas de microcemento. Se guardan reducidas a
2400 px por el lado mayor; Astro genera las versiones optimizadas al compilar.

| Archivo                      | Dónde se usa                                                 | Original de Pexels                            |
| ---------------------------- | ------------------------------------------------------------ | --------------------------------------------- |
| `pared-microcemento-luz.jpg` | Muestra del sistema: base; referencia de la textura generada | `pexels-nugroho-indro-679382540-17885652.jpg` |
| `arco-microcemento.jpg`      | Ya no se usa: el acabado lleva vídeo                         | `pexels-thisispav-30059657.jpg`               |
| `encimera-microcemento.jpg`  | Muestra del sistema: protección                              | `pexels-isabeu-18556925.jpg`                  |

`fase-reparacion.jpg` es propia: fotograma del segundo 0,8 (grietas y mortero recién extendido, nítido) de
`video reparacion.MOV` (Descargas, vertical 2160 × 3840): franja central en 2:1, 2160 × 1080.
Ya no se usa: la reparación es ahora una nota en la ficha del soporte.

`fase-preparacion.jpg` es propia: `malla.jpg` (Descargas, 1206 × 2128) girada 90° a horizontal y
recortada a 2:1 (2128 × 1064): la malla marcada bajo la capa. Ya no se usa: la preparación lleva
vídeo (`public/videos/fase-preparacion.*`, de `preparacion2.MOV`, 3840 × 2160 HEVC, 4 s, a 1280 × 720
sin audio: H.264 CRF 28 y VP9 CRF 40, póster del segundo 3,4). La base también lleva vídeo
(`public/videos/fase-base.*`, de `IMG_1384.MOV`, vertical 2160 × 3840 HEVC, 9,7 s, recortado a 4:3
por la zona de la llana y reducido a 1024 × 768 a 30 fps, sin audio: H.264 CRF 30 y VP9 CRF 45, póster
del primer fotograma); `pared-microcemento-luz.jpg` ya no se usa en la muestra. El acabado también
lleva vídeo (`public/videos/fase-acabado.*`, de `IMG_6430.mov`, 3840 × 2160 HEVC, 12,6 s, 60 fps:
recortado a 4:3 por la izquierda, donde trabaja la llana (2880 × 2160 desde x 0, y 0), y reducido a
1024 × 768 a 30 fps sin audio; solo H.264 a 1,5 Mb/s con AVFoundation, sin WebM; póster del primer
fotograma).

Las fotos de `acabados/` son propias (no de banco), recortadas y optimizadas para la portada:

| Archivo                      | Uso                                                                              | Original                    |
| ---------------------------- | -------------------------------------------------------------------------------- | --------------------------- |
| `fondo-aluminio-relieve.jpg` | Portada: fondo (pared metálica con relieve, tono aluminio)                       | `IMG_7797.HEIC` (Descargas) |
| `relieve-gris.jpg`           | Portada: «Tu espacio», a la derecha del titular (microcemento gris con relieves) | foto enviada por el chat    |

`fondo-aluminio-relieve.jpg` es el 60 % izquierdo de la foto (solo la pared metálica, sin la piedra
ni la lámpara), en 16:10, sin color, con más contraste y un tinte frío para que parezca
aluminio.

`relieve-gris.jpg` (03/12/2026) se pasó a gris en la propia foto (Core Image: saturación
0,05, exposición +1,2 EV y contraste 1,2) para que encaje con los grises de la web; 2000 × 1333
(3:2, sin recortar), en las columnas 6-12, hasta el borde derecho, con el titular al lado. En la
web va sin filtro; al pasar el ratón se amplía un poco. Sustituye a `sala-sin-crucifijo.jpg` (la
sala con el árbol), que tenía un efecto por superficie con máscaras (`acabados/zonas/`,
`tools/tu-espacio-zonas/`): se retiraron con ella y siguen en el historial de Git.

Se sustituyen por fotografía propia de obras Zement cuando exista.

### Sección «Acabados» de la página de sistema

Fotos propias de `fotos zementttt/acabadosss/` (Descargas, cámara 5472 × 3648), reducidas a
2400 × 1600 sin recortar ni retocar el color (calidad JPEG 82; los `.CR2` pasados a JPEG con sips).
Las usa `data/systemFinishes.ts` → `components/sections/system/SystemFinishes.astro`, entre
«Cómo se aplica» y «Colores». Las obras se ven en 3:2 y las texturas en un recorte vertical 4:5.

| Archivo                      | Pie (es)                   | Original       |
| ---------------------------- | -------------------------- | -------------- |
| `obra-escalera.jpg`          | Escalera: peldaños y pared | `LX2A0471.JPG` |
| `obra-suelo-puerta.jpg`      | Suelo continuo             | `LX2A0536.JPG` |
| `obra-suelo-mesa.jpg`        | Suelo de comedor           | `LX2A0524.JPG` |
| `textura-veladuras.jpg`      | Veladuras                  | `LX2A0608.JPG` |
| `textura-rugosa.jpg`         | Rugoso                     | `LX2A0606.JPG` |
| `textura-remaches.jpg`       | Relieve de remaches        | `LX2A0466.JPG` |
| `textura-relieve-floral.jpg` | Relieve floral             | `LX2A0480.CR2` |
| `textura-plantilla.jpg`      | Relieves con plantilla     | `LX2A0505.JPG` |
| `textura-cocodrilo.jpg`      | Piel de cocodrilo          | `LX2A0576.JPG` |
| `textura-oxido.jpg`          | Metálico óxido             | `LX2A0588.JPG` |
| `textura-metalico-oro.jpg`   | Metálico oro               | `LX2A0618.JPG` |

`textura-remaches.jpg` se encuadra a la izquierda (`position` en el dato) para que el recorte
vertical no deje fuera los remaches, que están en los bordes.
