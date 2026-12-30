"""Check bilingual release metadata / Zweisprachige Release-Metadaten prüfen."""

import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
version = json.loads((ROOT / "plugin.json").read_text(encoding="utf-8"))["version"]
read = lambda file: (ROOT / file).read_text(encoding="utf-8")

for filename in ("README.md", "README.de.md"):
    matches = re.findall(r"\bVersion " + re.escape(version) + r"(?![\w.+-])", read(filename))
    if len(matches) != 1:
        raise SystemExit(f"{filename}: version mismatch / Abweichende Version")

def headings(filename):
    return re.findall(r"^## (\S+)(?: |$)", read(filename), re.MULTILINE)

en, de = headings("CHANGELOG.md"), headings("CHANGELOG.de.md")
if not en or en != de or en[0] != version or len(en) != len(set(en)):
    raise SystemExit("Changelog versions differ or repeat / Changelog-Versionen weichen ab oder wiederholen sich")

print(f"Version {version}; {len(en)} matching changelog entries / übereinstimmende Changelog-Einträge")
