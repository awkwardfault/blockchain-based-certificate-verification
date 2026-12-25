"""
Settings for the verifier.

There is deliberately NO second copy of the blockchain settings: this reads the PHP file
includes/blockchain-config.php (the same one the website uses), so changing the contract address
there changes it here too.  The file is re-read whenever it changes, so a new address needs no
restart.  Environment variables (CERT_*) override, which the tests use.
"""
import os
import re
from pathlib import Path

DEFAULT_PHP_CONFIG = Path(__file__).resolve().parent.parent / "includes" / "blockchain-config.php"

_DEFINE = re.compile(r"define\(\s*'([A-Z_]+)'\s*,\s*(.+?)\s*\)\s*;", re.S)

_cache = {"path": None, "mtime": None, "values": {}}


def _literal(text: str):
    text = text.strip()
    if text in ("true", "TRUE"):
        return True
    if text in ("false", "FALSE"):
        return False
    if len(text) >= 2 and text[0] == text[-1] and text[0] in "'\"":
        return text[1:-1]
    try:
        return int(text)
    except ValueError:
        try:
            return float(text)
        except ValueError:
            return text


def _read_php(path: Path) -> dict:
    code = path.read_text(encoding="utf-8-sig")
    code = re.sub(r"/\*.*?\*/", "", code, flags=re.S)          # block comments
    code = re.sub(r"^\s*//.*$", "", code, flags=re.M)           # whole-line comments
    return {name: _literal(value) for name, value in _DEFINE.findall(code)}


def load() -> dict:
    """Current settings: enabled, rpc_url, chain_id, contract, timeout, network_name."""
    path = Path(os.environ.get("CERT_CONFIG_PHP", DEFAULT_PHP_CONFIG))
    values = {}
    if path.exists():
        mtime = path.stat().st_mtime
        if _cache["path"] != str(path) or _cache["mtime"] != mtime:
            _cache.update(path=str(path), mtime=mtime, values=_read_php(path))
        values = _cache["values"]

    def pick(env, php_name, default):
        if env in os.environ:
            return os.environ[env]
        return values.get(php_name, default)

    return {
        "config_file": str(path),
        "config_found": path.exists(),
        "rpc_url": str(pick("CERT_RPC_URL", "BLOCKCHAIN_RPC_URL", "http://127.0.0.1:7545")),
        "chain_id": int(pick("CERT_CHAIN_ID", "BLOCKCHAIN_CHAIN_ID", 1337)),
        "contract": str(pick("CERT_CONTRACT", "BLOCKCHAIN_CONTRACT_ADDRESS", "")),
        "timeout": float(pick("CERT_RPC_TIMEOUT", "BLOCKCHAIN_RPC_TIMEOUT", 8)),
        "network_name": str(pick("CERT_NETWORK_NAME", "BLOCKCHAIN_NETWORK_NAME", "")),
    }
