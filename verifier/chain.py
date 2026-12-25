"""
Read-only access to the CertificateRegistry contract, using web3.py.

It only ASKS the chain questions (eth_call).  It never sends a transaction and never holds a
private key; registering and revoking happen in the admin's browser through MetaMask.

Unlike the PHP code, which builds the raw call data by hand, this uses the contract's ABI, so it
is an independent second implementation of "how to ask the contract".
"""
import re
import threading

from web3 import Web3

import config

ABI = [
    {"type": "function", "name": "owner", "stateMutability": "view", "inputs": [],
     "outputs": [{"name": "", "type": "address"}]},
    {"type": "function", "name": "getCertificate", "stateMutability": "view",
     "inputs": [{"name": "certificateId", "type": "string"}],
     "outputs": [
         {"name": "exists", "type": "bool"},
         {"name": "certificateHash", "type": "bytes32"},
         {"name": "revoked", "type": "bool"},
         {"name": "issueTimestamp", "type": "uint256"},
         {"name": "revokeTimestamp", "type": "uint256"},
         {"name": "issuer", "type": "address"}]},
]

_ADDRESS = re.compile(r"0x[0-9a-fA-F]{40}")
_lock = threading.Lock()
_w3 = {}


def _web3(cfg) -> Web3:
    key = (cfg["rpc_url"], cfg["timeout"])
    with _lock:
        if key not in _w3:
            _w3[key] = Web3(Web3.HTTPProvider(cfg["rpc_url"], request_kwargs={"timeout": cfg["timeout"]}))
        return _w3[key]


def get_certificate(cert_id: str) -> dict:
    """
    Same shape the PHP chainGetCertificate() returns:
      available, exists, hash (64 lowercase hex or None), revoked, issuedAt, revokedAt, issuer, error
    'available' is False whenever we could not get a trustworthy answer - that is NOT "not found".
    """
    out = {"available": False, "exists": False, "hash": None, "revoked": False,
           "issuedAt": None, "revokedAt": None, "issuer": None, "error": None}
    cfg = config.load()
    if not _ADDRESS.fullmatch(cfg["contract"]):
        out["error"] = "The contract address in includes/blockchain-config.php is missing or malformed."
        return out
    try:
        w3 = _web3(cfg)
        contract = w3.eth.contract(address=Web3.to_checksum_address(cfg["contract"]), abi=ABI)
        exists, cert_hash, revoked, issued, revoked_at, issuer = contract.functions.getCertificate(cert_id).call()
    except Exception as exc:        # connection refused, timeout, no contract at the address, bad data...
        out["error"] = f"{type(exc).__name__}: {exc}"[:300]
        return out

    # A node with no contract at the address answers "0x", which web3 reports as an error above,
    # so reaching here means the contract really answered.
    out["available"] = True
    out["exists"] = bool(exists)
    if exists:
        out["hash"] = bytes(cert_hash).hex()
        out["revoked"] = bool(revoked)
        out["issuedAt"] = int(issued) or None
        out["revokedAt"] = int(revoked_at) or None
        out["issuer"] = str(issuer).lower()
    return out


def status() -> dict:
    """Is the node reachable, is it the right network, is the contract there, who owns it?"""
    cfg = config.load()
    s = {"rpc_url": cfg["rpc_url"], "network_name": cfg["network_name"], "reachable": False,
         "chain_id": None, "expected_chain_id": cfg["chain_id"], "chain_id_ok": False,
         "contract_address": cfg["contract"], "contract_ok": False, "owner": None, "errors": []}
    try:
        w3 = _web3(cfg)
        s["chain_id"] = int(w3.eth.chain_id)
    except Exception as exc:
        s["errors"].append(f"Could not reach the blockchain node ({type(exc).__name__})")
        return s
    s["reachable"] = True
    s["chain_id_ok"] = s["chain_id"] == cfg["chain_id"]
    if not s["chain_id_ok"]:
        s["errors"].append(f"The node is on chain {s['chain_id']} but the config expects {cfg['chain_id']}.")
    if not _ADDRESS.fullmatch(cfg["contract"]):
        s["errors"].append("The contract address in includes/blockchain-config.php is missing or malformed.")
        return s
    try:
        address = Web3.to_checksum_address(cfg["contract"])
        if len(w3.eth.get_code(address)) == 0:
            s["errors"].append("No contract was found at that address on this network.")
            return s
        s["contract_ok"] = True
        s["owner"] = str(w3.eth.contract(address=address, abi=ABI).functions.owner().call()).lower()
    except Exception as exc:
        s["errors"].append(f"Contract check failed ({type(exc).__name__})")
    return s
