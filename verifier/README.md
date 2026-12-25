# Certificate verifier (Python)

A small read-only service that answers "is this certificate genuine?" for the website.
It reads the nine-field certificate string, hashes it, asks the blockchain (web3.py) and
returns verified / failed / unavailable. It never sends a transaction and holds no private key.

**Needs:** Python 3.11 or newer.

**Start it:** run `start-all.bat` in the project folder (it also starts Apache and MySQL and
checks Ganache). The first run creates `verifier\.venv` and installs `requirements.txt`.
To stop only the verifier run `stop-all.bat`. Log: `verifier\verifier.log`.

**By hand:**
```
cd verifier
py -m venv .venv
.venv\Scripts\pip install -r requirements.txt
.venv\Scripts\python -m uvicorn app:app --host 127.0.0.1 --port 8000
```

**Settings:** it reads `includes/blockchain-config.php` (the same file the site uses), so there
is nothing to configure twice. Which engine the site uses is `VERIFIER_MODE` in that file:
`auto` (Python, falling back to PHP), `python`, or `php`.

**Check it:** open http://127.0.0.1:8000/health and http://127.0.0.1:8000/status, or the admin
"Blockchain Status" page. `py tests\test_parity.py` re-checks that Python reads strings exactly
like the PHP code.

| File | What it does |
|---|---|
| `app.py` | the web service (`/health`, `/status`, `/verify`) |
| `certstring.py` | parse the string, SHA-256, check code (port of `cert-string.php`) |
| `chain.py` | read the contract with web3.py |
| `config.py` | reads `includes/blockchain-config.php` |
