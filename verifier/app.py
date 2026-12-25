"""
Certificate verification service.

Run it next to XAMPP (it is not part of Apache):

    py -m uvicorn app:app --host 127.0.0.1 --port 8000

Endpoints (all read-only):
    GET  /health   is the service alive?
    GET  /status   blockchain node / contract health (for the admin status page)
    POST /verify   {"s_b64": "<base64 of the certificate string's exact bytes>"}  ->  the verdict

The website (PHP) calls this over http://127.0.0.1:8000.  It listens on 127.0.0.1 only, so nothing
else on the network can reach it.  Fail closed: anything unreadable, unregistered, altered or
revoked is never "verified", and "chain unreachable" is reported as "unavailable", not "invalid".
"""
import base64
import binascii
import hmac
import logging

from fastapi import FastAPI
from pydantic import BaseModel

import certstring
import chain
import config

VERSION = "1.0"
log = logging.getLogger("verifier")
app = FastAPI(title="Certificate verifier", version=VERSION, docs_url=None, redoc_url=None, openapi_url=None)


class VerifyRequest(BaseModel):
    s_b64: str


def verify_bytes(raw: bytes) -> dict:
    """Port of certVerifyString() in includes/cert-verify.php, blockchain mode."""
    out = {"state": "failed", "reason": "", "fields": None, "hash": None, "dataMatches": None,
           "chain": None, "mode": "blockchain", "check_code": None, "engine": "python"}

    fields = certstring.parse(raw)
    if fields is None:
        out["reason"] = "The certificate data could not be read. It may be damaged, edited, or from an older format."
        return out
    out["fields"] = fields
    out["hash"] = certstring.sha256_hex(raw)
    out["check_code"] = certstring.check_code(raw)

    found = chain.get_certificate(fields["cert_id"])
    out["chain"] = found

    if not found["available"]:
        out["state"] = "unavailable"
        out["reason"] = ("The blockchain network could not be reached, so this certificate could not be "
                         "confirmed right now. Please try again in a few minutes.")
        log.warning("could not confirm %s: %s", fields["cert_id"], found["error"])
        return out

    if not found["exists"]:
        out["reason"] = ("No blockchain record was found for this certificate ID. It may never have been "
                         "registered, or it may not be genuine.")
        return out

    out["dataMatches"] = hmac.compare_digest(found["hash"], out["hash"])
    if not out["dataMatches"]:
        out["reason"] = ("The data in this certificate does not match what was registered on the blockchain. "
                         "It may have been altered and should not be trusted.")
        return out

    if found["revoked"]:
        out["reason"] = "This certificate has been revoked on the blockchain."
        return out

    out["state"] = "verified"
    return out


@app.get("/health")
def health():
    cfg = config.load()
    return {"ok": True, "engine": "python", "version": VERSION, "config_found": cfg["config_found"]}


@app.get("/status")
def status():
    return chain.status()


@app.post("/verify")
def verify(req: VerifyRequest):
    try:
        raw = base64.b64decode(req.s_b64, validate=True)
    except (binascii.Error, ValueError):
        return {"error": "s_b64 is not valid base64"}
    return verify_bytes(raw)
