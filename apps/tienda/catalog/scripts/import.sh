#!/usr/bin/env bash
# Importa el catálogo en la tienda local (Docker).
#
# Uso: pnpm tienda:catalog "<carpeta de fichas técnicas PDF>" [--safety "<carpeta de hojas de seguridad PDF>"] [--deactivate-others]
#
# 1. Copia catalog.json, descriptions.json, products/, images/ y los scripts PHP al contenedor.
# 2. Copia cada PDF con un nombre estable (stage_pdfs.py): ficha técnica <clave>-<idioma>.pdf;
#    hoja de seguridad <clave>-sds-<idioma>.pdf, o <clave>-sds--<color>-<idioma>.pdf.
# 3. Instala los idiomas que falten e importa familias, productos, imágenes y fichas.
#
# Sin --safety se importan solo las fichas técnicas y se quitan las hojas de seguridad que hubiera.
set -euo pipefail

SHEETS_DIR="${1:?Indica la carpeta de las fichas técnicas PDF}"
shift
SAFETY_DIR=""
ARGS=()
while (($#)); do
  case "$1" in
    --safety)
      SAFETY_DIR="${2:?Indica la carpeta de las hojas de seguridad PDF}"
      shift 2
      ;;
    *)
      ARGS+=("$1")
      shift
      ;;
  esac
done

CONTAINER="${ZEMENT_PS_CONTAINER:-zement-prestashop-1}"
CATALOG_DIR="$(cd "$(dirname "$0")/.." && pwd)"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

cp -R "$CATALOG_DIR/catalog.json" "$CATALOG_DIR/descriptions.json" "$CATALOG_DIR/products" "$CATALOG_DIR/images" "$STAGE/"
mkdir -p "$STAGE/scripts" "$STAGE/pdfs"
cp "$CATALOG_DIR"/scripts/*.php "$STAGE/scripts/"

python3 -I "$CATALOG_DIR/scripts/stage_pdfs.py" "$CATALOG_DIR/products" "$SHEETS_DIR" "$STAGE/pdfs" "$SAFETY_DIR"

docker exec "$CONTAINER" rm -rf /tmp/zement-catalog
docker cp "$STAGE" "$CONTAINER:/tmp/zement-catalog"
docker exec "$CONTAINER" php /tmp/zement-catalog/scripts/install-languages.php
docker exec "$CONTAINER" php /tmp/zement-catalog/scripts/import-catalog.php ${ARGS[@]+"${ARGS[@]}"}
docker exec "$CONTAINER" sh -c 'chown -R www-data:www-data img/p download var && rm -rf /tmp/zement-catalog'
