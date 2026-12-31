"""Get the official schema of the SEPA direct debit file for tests/Schema.

Usage: python tools/fetch-sepa-schema.py <target file>

The German Banking Industry Committee publishes the schema on ebics.de and reserves all rights, therefore
it is not part of this repository. The links on the page expire, so the current one is read from the page.
"""

import hashlib
import io
import re
import sys
import urllib.request
import zipfile
from pathlib import Path

SITE = "https://www.ebics.de"
PAGE = SITE + "/de/datenformate/ergaenzende-dokumente"
ARCHIVE = "DK-TVS_SEPA_GBIC_5zzglISO_Originale.zip"
SCHEMA = "pain.008.001.08_GBIC_5.xsd"
SHA256 = "f0d9429a114f496d78644a0b734452aa0e33ad4ae082fcbf806923fe138ad754"
NEWER = f"Check on {PAGE} whether there is a newer version, then adjust this file and repeat the tests."


def read(url):
    with urllib.request.urlopen(url, timeout=60) as response:
        return response.read()


if len(sys.argv) != 2:
    raise SystemExit(__doc__)

link = re.search(r'href="(/securedl/[^"]+/' + re.escape(ARCHIVE) + ')"', read(PAGE).decode("utf-8", "replace"))
if link is None:
    raise SystemExit(f"{ARCHIVE} not found. {NEWER}")
schema = zipfile.ZipFile(io.BytesIO(read(SITE + link.group(1)))).read(SCHEMA)
if hashlib.sha256(schema).hexdigest() != SHA256:
    raise SystemExit(f"{SCHEMA} has changed. {NEWER}")
Path(sys.argv[1]).write_bytes(schema)
print(f"{SCHEMA} saved, checksum correct")
