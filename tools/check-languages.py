"""Check required XML language files / Pflichtsprachdateien prüfen."""

from collections import Counter
from pathlib import Path
from defusedxml import ElementTree as ET
from defusedxml.common import DefusedXmlException

ROOT = Path(__file__).resolve().parents[1] / "languages"
keys = {}
errors = []
for path in sorted(ROOT.glob("*.xml")):
    try:
        elements = list(ET.parse(path, forbid_dtd=True).getroot().iter("string"))
    except (ET.ParseError, DefusedXmlException, OSError) as exc:
        errors.append(f"{path.name}: {exc}")
        continue
    counts = Counter()
    for element in elements:
        name = element.get("name")
        if not name or not name.strip() or name != name.strip():
            errors.append(f"{path.name}: Invalid key / Ungültiger Schlüssel: {name!r}")
            continue
        counts[name] += 1
        if not "".join(element.itertext()).strip():
            errors.append(f"{path.name}: Empty value / Leerer Wert: {name}")
    if not counts:
        errors.append(f"{path.name}: No keys / Keine Schlüssel")
    for name, count in sorted(counts.items()):
        if count > 1:
            errors.append(f"{path.name}: Duplicate key / Doppelter Schlüssel: {name}")
    keys[path.stem] = set(counts)
    print(f"{path.name}: {len(counts)} keys / Schlüssel")
for required in ("en", "de", "de-DE"):
    if required not in keys:
        errors.append(f"{required}.xml: Missing or unreadable / Fehlt oder unlesbar")
if "en" in keys:
    for language, names in sorted(keys.items()):
        for name in sorted(keys["en"] - names):
            errors.append(f"{language}.xml: Missing key / Fehlender Schlüssel: {name}")
        for name in sorted(names - keys["en"]):
            errors.append(f"{language}.xml: Extra key / Zusätzlicher Schlüssel: {name}")
if errors:
    raise SystemExit("\n".join(errors))
print("Language parity verified / Sprachabgleich erfolgreich")
