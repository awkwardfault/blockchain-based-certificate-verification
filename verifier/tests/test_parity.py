"""
Proves the Python code gives the SAME answers as the PHP code.

vectors.json holds ~2,500 certificate strings (valid, hand-made nasty ones, and random
mutations) together with what the PHP functions certStringParse(), computeCertHash() and
certCheckCode() returned for each.  Run from the verifier folder:

    py tests/test_parity.py
"""
import base64
import json
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent))
import certstring  # noqa: E402

vectors = json.loads((HERE / "vectors.json").read_text(encoding="utf-8"))
bad = 0
for v in vectors:
    raw = base64.b64decode(v["s_b64"])
    got = (certstring.parse(raw), certstring.sha256_hex(raw), certstring.check_code(raw))
    want = (v["parsed"], v["sha256"], v["check_code"])
    if got != want:
        bad += 1
        if bad <= 5:
            print("MISMATCH", raw[:120], "\n  python:", got[0], "\n  php:   ", want[0])

parsed = sum(1 for v in vectors if v["parsed"])
print(f"{len(vectors)} strings checked ({parsed} well-formed, {len(vectors) - parsed} rejected): "
      + ("ALL MATCH PHP" if bad == 0 else f"{bad} DIFFER"))
sys.exit(1 if bad else 0)
