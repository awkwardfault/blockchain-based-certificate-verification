"""
The certificate string: reading it back, hashing it, and the short check code.

This is a line-for-line port of includes/cert-string.php (certStringParse, certCheckCode)
plus the SHA-256 of includes/cert-hash.php.  It must give EXACTLY the same answers as the PHP
code; verifier/tests/ compares the two on many strings.  Building a string (issuing) stays in
PHP on purpose, so there is only one place that defines how a certificate is written.

The string is untrusted input (it comes from a link anyone can edit).  A successful parse only
means "well-formed", never "genuine" - that is the blockchain's job.
"""
import hashlib
import re
from datetime import date

FIELD_COUNT = 9
MAX_BYTES = 1500          # same limit as CERT_STRING_MAX_BYTES in PHP

_KEYS = ("cert_id", "name", "department", "program", "batch",
         "student_id", "cgpa", "grad_year", "issue_date")

# [0-9] and ASCII only: Python's \d would also accept other scripts' digits, PHP's does not.
_CGPA = re.compile(r"[0-4]\.[0-9]{2}", re.ASCII)
_YEAR = re.compile(r"[0-9]{4}", re.ASCII)
_DATE = re.compile(r"([0-9]{4})-([0-9]{2})-([0-9]{2})", re.ASCII)


def sha256_hex(raw: bytes) -> str:
    return hashlib.sha256(raw).hexdigest()


def check_code(raw: bytes) -> str:
    """First 12 hex characters of the SHA-256, upper case, grouped XXXX-XXXX-XXXX."""
    h = sha256_hex(raw)[:12].upper()
    return "-".join(h[i:i + 4] for i in range(0, 12, 4))


def _has_control_chars(text: str) -> bool:
    return any(ord(c) <= 0x1F or ord(c) == 0x7F for c in text)


def _real_date(y: int, m: int, d: int) -> bool:
    # PHP checkdate(): year 1..32767
    if not (1 <= y <= 32767):
        return False
    try:
        date(y, m, d)
        return True
    except ValueError:
        return False


def parse(raw: bytes):
    """Return the nine fields as a dict, or None if this is not a well-formed certificate string."""
    if not raw or len(raw) > MAX_BYTES:
        return None
    try:
        s = raw.decode("utf-8", errors="strict")
    except UnicodeDecodeError:
        return None
    if _has_control_chars(s):
        return None

    # Split on every "|" that is not escaped; a backslash may only escape "\" or "|".
    fields, current, i, n = [], [], 0, len(s)
    while i < n:
        ch = s[i]
        if ch == "\\":
            if i + 1 >= n or s[i + 1] not in ("\\", "|"):
                return None
            current.append(s[i + 1])
            i += 2
            continue
        if ch == "|":
            fields.append("".join(current))
            current = []
        else:
            current.append(ch)
        i += 1
    fields.append("".join(current))

    if len(fields) != FIELD_COUNT:
        return None
    cert_id, name, department, program, batch, student_id, cgpa, year, issue = fields

    if cert_id == "" or name == "" or program == "" or student_id == "":
        return None
    if len(cert_id.encode("utf-8")) > 40:          # PHP strlen() counts bytes
        return None
    if not _CGPA.fullmatch(cgpa) or float(cgpa) > 4:
        return None
    if not _YEAR.fullmatch(year):
        return None
    m = _DATE.fullmatch(issue)
    if not m or not _real_date(int(m[1]), int(m[2]), int(m[3])):
        return None

    return dict(zip(_KEYS, fields))
