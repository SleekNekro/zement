"""Prepara lo que sabe el asistente de la tienda (ZementAssistant, módulo zementcommerce).

Junta en un solo texto, en español, lo que el asistente puede contar al cliente:
- las respuestas del equipo técnico (assistant-faq.md), que mandan sobre todo lo demás;
- el sistema de microcemento (apps/web/src/content/systems.json);
- de cada producto del catálogo, su familia, qué es y sus formatos, sin precios: el asistente no
  da precios. El texto de las fichas técnicas NO entra (09/12/2026): son sobre todo comerciales y
  el criterio técnico lo da el equipo en assistant-faq.md;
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
FAQ = CATALOG / "assistant-faq.md"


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


def team_answers() -> list[str]:
    """Respuestas del equipo técnico (assistant-faq.md) sin el comentario de cabecera; [] si no hay."""
    if not FAQ.exists():
        return []
    text = FAQ.read_text(encoding="utf-8")
    if "-->" in text:
        text = text.split("-->", 1)[1]
    text = text.strip()
    return text.splitlines() if text else []


def main() -> None:
    catalog = json.loads((CATALOG / "catalog.json").read_text(encoding="utf-8"))
    names = catalog["formatNames"]
    categories = {c["key"]: c for c in catalog["categories"]}
    systems = json.loads(SYSTEMS.read_text(encoding="utf-8"))
    planner = json.loads((CATALOG / "planner.json").read_text(encoding="utf-8"))

    out = [
        "# Conocimiento de Zement para el asistente",
        "",
        "Fuente: respuestas del equipo técnico, web, catálogo y manual técnico de Zement. Generado por "
        "apps/tienda/catalog/scripts/build_assistant.py: no editar a mano.",
        "",
        "Las fichas técnicas no están en este conocimiento. Si el cliente pide un dato que solo da la "
        "ficha (resistencias, normas, tiempos concretos de un producto), dile que puede descargar la "
        "ficha técnica y la hoja de seguridad en la página del producto en la tienda, o pasa la consulta "
        "al equipo.",
    ]
    answers = team_answers()
    if answers:
        out += [
            "",
            "## Respuestas del equipo técnico de Zement",
            "",
            "Criterio del equipo técnico: si algo de aquí no coincide con el resto del conocimiento, "
            "manda esto.",
            "",
            *answers,
        ]
    out += [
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
            out += ["", f"### {name} (clave: {product['key']})"]
            if content and content.get("subtitle"):
                out.append(f"Qué es: {content['subtitle'].capitalize()}.")
            out.append(sale)
            if not content:
                missing.append(product["key"])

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
    print(
        f"{OUTPUT.relative_to(ROOT)}: {len(catalog['products'])} productos, "
        f"{len(answers)} líneas del equipo técnico, {len(OUTPUT.read_text(encoding='utf-8'))} caracteres"
    )
    if missing:
        print(f"Sin ficha: {', '.join(missing)}")


if __name__ == "__main__":
    main()
