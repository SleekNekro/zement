# Fotos de banco de imágenes

Fotos de [Pexels](https://www.pexels.com/license/) (uso comercial gratuito, sin atribución
obligatoria), elegidas por mostrar superficies continuas de microcemento. Se guardan reducidas a
2400 px por el lado mayor; Astro genera las versiones optimizadas al compilar.

| Archivo                      | Dónde se usa                                                 | Original de Pexels                            |
| ---------------------------- | ------------------------------------------------------------ | --------------------------------------------- |
| `pared-microcemento-luz.jpg` | Muestra del sistema: base; referencia de la textura generada | `pexels-nugroho-indro-679382540-17885652.jpg` |
| `arco-microcemento.jpg`      | Muestra del sistema: fondo del acabado                       | `pexels-thisispav-30059657.jpg`               |
| `encimera-microcemento.jpg`  | Muestra del sistema: protección                              | `pexels-isabeu-18556925.jpg`                  |

`fase-reparacion.jpg` es propia: fotograma del segundo 0,8 (grietas y mortero recién extendido, nítido) de
`video reparacion.MOV` (Descargas, vertical 2160 × 3840): franja central en 2:1, 2160 × 1080.
Fondo de la reparación en la muestra del sistema.

`fase-preparacion.jpg` es propia: `malla.jpg` (Descargas, 1206 × 2128) girada 90° a horizontal y
recortada a 2:1 (2128 × 1064): la malla marcada bajo la capa. Fondo de la preparación.

Las fotos de `acabados/` son propias (no de banco), recortadas y optimizadas para la portada:

| Archivo                      | Uso                                                                                  | Original                    |
| ---------------------------- | ------------------------------------------------------------------------------------ | --------------------------- |
| `fondo-aluminio-relieve.jpg` | Portada: fondo (pared metálica con relieve, tono aluminio)                           | `IMG_7797.HEIC` (Descargas) |
| `sala-sin-crucifijo.jpg`     | Portada: «Tu espacio», a la derecha del titular (sala con árbol, piedra y escultura) | `IMG_1189.HEIC` (Descargas) |

`fondo-aluminio-relieve.jpg` es el 60 % izquierdo de la foto (solo la pared metálica, sin la piedra
ni la lámpara), en 16:10, sin color, con más contraste y un tinte frío para que parezca
aluminio.

`sala-sin-crucifijo.jpg` va con la orientación ya aplicada y reducida a 2400 px desde el original de
5712 × 4284. Va entera (4:3, sin recortar) en las columnas 6-12, hasta el borde derecho; el titular, al lado.
Se ha quitado el crucifijo de la pared de piedra (tapado con piedra de la misma pared). En la web
se muestra casi en blanco y negro (75 % de gris, color tenue), con un filtro de gasa encima (velo claro translúcido).

Al pasar el ratón, cada superficie (paredes de microcemento, pared de piedra y suelo) se ve sin
efectos. Sus máscaras y el mapa de zonas están en `acabados/zonas/` y se generan con
`apps/web/tools/tu-espacio-zonas/` (ver su README); si cambia la foto, hay que regenerarlos.

Se sustituyen por fotografía propia de obras Zement cuando exista.
