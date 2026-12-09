"""Prepara los PDF de fichas técnicas y hojas de seguridad con un nombre estable (import.sh).

Uso: python3 -I stage_pdfs.py <products/> <carpeta de fichas> <destino> [<carpeta de hojas de seguridad>]

- Ficha técnica: el PDF que nombra el JSON de cada producto («file») → <clave>-<idioma>.pdf.
- Hoja de seguridad: «HOJA DE SEGURIDAD <PRODUCTO> [<COLOR>] <IDIOMA>.pdf» → <clave>-sds-<idioma>.pdf,
  o <clave>-sds--<color>-<idioma>.pdf cuando hay una por color (Color Lab, Zement Metallic). El
  producto se reconoce por el nombre de su ficha técnica («source» del JSON); lo que sobra es el color.
  Deja en <destino>/safety.json qué productos tienen hoja y con qué colores (para import-catalog.php).

Las carpetas pueden traer los PDF sueltos o en una subcarpeta por producto.
"""

from __future__ import annotations

import json
import re
import shutil
import sys
import unicodedata
from pathlib import Path

LANGUAGES = {
    "ESPAÑOL": "es",
    "INGLÉS": "en",
    "ALEMÁN": "de",
    "FRANCÉS": "fr",
    "ITALIANO": "it",
    "POLACO": "pl",
    "NORUEGO": "no",
    "FINLANDÉS": "fi",
}
SAFETY_PREFIX = "HOJA DE SEGURIDAD "


def nfc(value: str) -> str:
    return unicodedata.normalize("NFC", value)


def slugify(value: str) -> str:
    value = unicodedata.normalize("NFKD", value).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "-", value.lower()).strip("-")


def stage_sheets(entries: list[dict], sheets: Path, target: Path) -> None:
    files = {nfc(p.name): p for p in sheets.rglob("*.pdf")}
    missing = 0
    for entry in entries:
        for iso, content in entry["languages"].items():
            source = files.get(nfc(content["file"]))
            if source is None:
                print(f"  ! no encuentro {content['file']}")
                missing += 1
                continue
            shutil.copyfile(source, target / f"{entry['key']}-{iso}.pdf")
    print(f"Fichas técnicas preparadas ({missing} sin encontrar)")


def stage_safety(entries: list[dict], safety: Path, target: Path) -> dict[str, dict[str, str]]:
    sources = {slugify(entry["source"]): entry["key"] for entry in entries}
    manifest: dict[str, dict[str, str]] = {}
    copied = skipped = 0

    for pdf in sorted(safety.rglob("*.pdf")):
        rest, _, language = nfc(pdf.stem).rpartition(" ")
        if not rest.startswith(SAFETY_PREFIX) or language not in LANGUAGES:
            print(f"  ! nombre no reconocido: {pdf.name}")
            skipped += 1
            continue

        name = rest[len(SAFETY_PREFIX) :]
        slug = slugify(name)
        # El nombre más largo que encaje: «ZEMENT PRIME 2K» antes que «ZEMENT PRIME».
        match = max(
            (s for s in sources if slug == s or slug.startswith(s + "-")), key=len, default=None
        )
        if match is None:
            print(f"  ! sin producto: {pdf.name}")
            skipped += 1
            continue

        key = sources[match]
        variant = slug[len(match) + 1 :]
        # El color tal como viene («AMARILLO ÓXIDO»); import-catalog.php lo traduce.
        label = " ".join(name.split()[len(match.split("-")) :]) if variant else ""
        manifest.setdefault(key, {})[variant] = label
        suffix = f"-sds--{variant}" if variant else "-sds"
        shutil.copyfile(pdf, target / f"{key}{suffix}-{LANGUAGES[language]}.pdf")
        copied += 1

    print(f"Hojas de seguridad: {copied} PDF de {len(manifest)} productos ({skipped} sin usar)")
    return manifest


def main() -> None:
    products, sheets, target = (Path(p) for p in sys.argv[1:4])
    safety = Path(sys.argv[4]) if len(sys.argv) > 4 and sys.argv[4] else None
    entries = [
        json.loads(path.read_text(encoding="utf-8")) for path in sorted(products.glob("*.json"))
    ]

    stage_sheets(entries, sheets, target)
    manifest = stage_safety(entries, safety, target) if safety else {}
    (target / "safety.json").write_text(json.dumps(manifest, ensure_ascii=False), encoding="utf-8")


if __name__ == "__main__":
    main()
