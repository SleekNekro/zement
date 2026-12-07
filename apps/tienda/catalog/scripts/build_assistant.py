"""Prepara lo que sabe el asistente de la tienda (ZementAssistant, módulo zementcommerce).

Junta en un solo texto, en español, lo que el asistente puede contar al cliente:
- el sistema de microcemento (apps/web/src/content/systems.json);
- de cada producto del catálogo, su familia, formatos y la ficha técnica completa
  (products/*.json → es), sin precios: el asistente no da precios;
- las reglas de la calculadora de proyecto (planner.json), que citan el manual técnico.

Uso: python3 apps/tienda/catalog/scripts/build_assistant.py
Salida: apps/tienda/modules/zementcommerce/data/assistant.md
"""

from __future__ import annotations

import json
from pathlib import Path

CATALOG = Path(__file__).resolve().parent.parent
ROOT = CATALOG.parent.parent.parent
OUTPUT = CATALOG.parent / "modules" / "zementcommerce" / "data" / "assistant.md"
SYSTEMS = ROOT / "apps" / "web" / "src" / "content" / "systems.json"


def es(value: object) -> str:
    """Texto en español de un campo traducido ({"es": …}) o el propio texto."""
    if isinstance(value, dict):
        return str(value.get("es", ""))
    return "" if value is None else str(value)


def without_comments(value: object) -> object:
    """Quita las claves «$…» (comentarios para el equipo) de un JSON."""
    if isinstance(value, dict):
        return {k: without_comments(v) for k, v in value.items() if not k.startswith("$")}
    if isinstance(value, list):
        return [without_comments(v) for v in value]
    return value


def spanish_only(value: object) -> object:
    """Deja solo el español de los campos traducidos a los 8 idiomas."""
    if isinstance(value, dict):
        if "es" in value and "en" in value and all(isinstance(v, str) for v in value.values()):
            return value["es"]
        return {k: spanish_only(v) for k, v in value.items()}
    if isinstance(value, list):
        return [spanish_only(v) for v in value]
    return value


def block_lines(block: dict) -> list[str]:
    kind = block.get("type")
    if kind in ("lead", "p"):
        return [block["text"]]
    if kind in ("list", "packs"):
        return [f"- {item}" for item in block["items"]]
    if kind == "table":
        lines = []
        for group in block["groups"]:
            if group.get("title"):
                lines.append(f"{group['title']}:")
            lines.extend(f"- {row['key']}: {row['value']}" for row in group["rows"])
        return lines
    return []


def sheet(content: dict) -> list[str]:
    lines = []
    if content.get("subtitle"):
        lines.append(content["subtitle"].capitalize())
    if content.get("stats"):
        lines.append("Datos clave: " + "; ".join(f"{s['value']} {s['label']}" for s in content["stats"]))
    for section in content["sections"]:
        body = [line for block in section["blocks"] for line in block_lines(block)]
        if body:
            lines.append(f"\n#### {section['title'].capitalize()}")
            lines.extend(body)
    return lines


def main() -> None:
    catalog = json.loads((CATALOG / "catalog.json").read_text(encoding="utf-8"))
    names = catalog["formatNames"]
    categories = {c["key"]: c for c in catalog["categories"]}
    systems = json.loads(SYSTEMS.read_text(encoding="utf-8"))
    planner = json.loads((CATALOG / "planner.json").read_text(encoding="utf-8"))

    out = [
        "# Conocimiento de Zement para el asistente",
        "",
        "Fuente: fichas técnicas, web y manual técnico de Zement. Generado por "
        "apps/tienda/catalog/scripts/build_assistant.py: no editar a mano.",
        "",
        "## El sistema de microcemento",
        "",
        "```json",
        json.dumps(spanish_only(without_comments(systems)), ensure_ascii=False, indent=1),
        "```",
        "",
        "## Productos",
    ]

    missing = []
    for category_key, category in categories.items():
        products = [p for p in catalog["products"] if p["category"] == category_key]
        if not products:
            continue
        out += ["", f"### Familia: {es(category['name'])}"]
        lead = es(category.get("description", {}).get("lead"))
        if lead:
            out.append(lead)
        for product in products:
            path = CATALOG / "products" / f"{product['key']}.json"
            content = None
            if path.exists():
                content = json.loads(path.read_text(encoding="utf-8"))["languages"].get("es")
            name = content["name"] if content else product["key"]
            formats = ", ".join(
                names[f["container"]]["es"].replace("{size}", f["size"])
                for f in product.get("formats", [])
            )
            sale = (
                f"Formatos a la venta: {formats}."
                if product.get("active", True) and formats
                else "No está a la venta en la tienda ahora mismo."
            )
            out += ["", f"### {name} (clave: {product['key']})", sale]
            if content:
                out += sheet(content)
            else:
                missing.append(product["key"])
                out.append("Sin ficha técnica publicada: para detalles, el equipo de Zement.")

    out += [
        "",
        "## Reglas de la calculadora de proyecto (manual técnico)",
        "",
        "Consumos en kg por m² y capa salvo que se diga otra cosa; «source» cita el apartado del manual.",
        "",
        "```json",
        json.dumps(without_comments(planner), ensure_ascii=False, indent=1),
        "```",
        "",
    ]

    OUTPUT.write_text("\n".join(out), encoding="utf-8")
    print(f"{OUTPUT.relative_to(ROOT)}: {len(catalog['products'])} productos, {len(OUTPUT.read_text(encoding='utf-8'))} caracteres")
    if missing:
        print(f"Sin ficha: {', '.join(missing)}")


if __name__ == "__main__":
    main()
