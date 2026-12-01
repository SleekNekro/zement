# Zonas de «Tu espacio»

Generan las máscaras y el mapa que usa `TuEspacioPhoto.astro` para encender cada superficie
(paredes y suelo) al pasar el ratón. Salida en `src/assets/fotos/acabados/zonas/`.

Cada zona es su contorno (`superficies.json`, en % del ancho y el alto de la foto) menos lo que
tiene delante, detectado con Vision de macOS (`foreground.swift`, exacto al píxel): el árbol y la
escultura en la foto entera, y la silla y la peana en recortes alrededor de cada una, que
`pegar.swift` coloca en su sitio (cerrando huecos). Solo la mesita, el taburete y la lámpara van a
mano en `superficies.json`.

Si cambia la foto, hay que retrazar `superficies.json` y regenerar (macOS, con Xcode instalado):

```sh
cd apps/web/tools/tu-espacio-zonas
FOTO=../../src/assets/fotos/acabados/sala-sin-crucifijo.jpg
SALIDA=../../src/assets/fotos/acabados/zonas
TMP=$(mktemp -d)
swiftc -O foreground.swift -o "$TMP/foreground" && "$TMP/foreground" "$FOTO" "$TMP"
# Silla y peana: Vision en un recorte y colocadas a tamaño completo (x, y del recorte desde arriba).
swiftc -O crop.swift -o "$TMP/crop" 2>/dev/null; swiftc -O pegar.swift -o "$TMP/pegar"
# (ver el historial de la PR para los recortes usados: silla 1100,1080 520×600; peana 1300,1300 900×500)
swiftc -O mascaras.swift -o "$TMP/mascaras" && "$TMP/mascaras" superficies.json "$TMP" "$SALIDA" 1200 240
# Fotos «limpias» de cada superficie (lo de fuera, rellenado con su color) para ampliarlas sin fantasmas:
swiftc -O limpias.swift -o "$TMP/limpias" && "$TMP/limpias" "$FOTO" "$SALIDA" 1600
# Comprobar a ojo cómo encajan (zonas en color sobre la foto):
swiftc -O vermascaras.swift -o "$TMP/vermascaras" && "$TMP/vermascaras" "$FOTO" "$SALIDA" "$TMP/vista.jpg" 1200 && open "$TMP/vista.jpg"
```

Después, `pnpm format` (el mapa JSON se formatea) y `pnpm verify`.
