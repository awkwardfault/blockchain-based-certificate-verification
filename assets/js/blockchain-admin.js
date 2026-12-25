/**
 * blockchain-admin.js
 *
 * Runs in the admin's browser. Registers or revokes a certificate on the
 * blockchain by asking MetaMask to sign the transaction, then tells the server
 * which transaction it was. The server double-checks everything against the
 * chain itself, so it never has to take the browser's word for it.
 *
 * The private key never leaves MetaMask, and this file needs no external
 * libraries: it talks to MetaMask directly through window.ethereum.
 */
(function (root) {
  'use strict';

  // First 4 bytes of keccak256 of each function signature in the contract.
  var REGISTER_SELECTOR = '0x2fb82a33';   // registerCertificate(string,bytes32)
  var REVOKE_SELECTOR = '0x142e1542';     // revokeCertificate(string)
  var OWNER_SELECTOR = '0x8da5cb5b';      // owner()

  function word(n) {
    return n.toString(16).padStart(64, '0');
  }

  /** A string as the contract wants it: its length in bytes, and its bytes padded to a multiple of 32. */
  function stringTail(text) {
    var bytes = new TextEncoder().encode(String(text));
    var hex = Array.prototype.map.call(bytes, function (b) {
      return b.toString(16).padStart(2, '0');
    }).join('');
    return { length: bytes.length, padded: hex.padEnd(Math.ceil(hex.length / 64) * 64, '0') };
  }

  /**
   * Call data for registerCertificate(string certificateId, bytes32 certificateHash).
   *   selector | offset to the string (0x40) | the hash | string length | string bytes (padded)
   */
  function encodeRegisterCall(certId, hashHex) {
    hashHex = String(hashHex).toLowerCase().replace(/^0x/, '');
    if (!/^[0-9a-f]{64}$/.test(hashHex)) {
      throw new Error('The certificate hash is not a valid SHA-256 value.');
    }
    var s = stringTail(certId);
    return REGISTER_SELECTOR + word(64) + hashHex + word(s.length) + s.padded;
  }

  /**
   * Call data for revokeCertificate(string certificateId).
   *   selector | offset to the string (0x20) | string length | string bytes (padded)
   */
  function encodeRevokeCall(certId) {
    var s = stringTail(certId);
    return REVOKE_SELECTOR + word(32) + word(s.length) + s.padded;
  }

  /** Turn a MetaMask / network error into a sentence a person can act on. */
  function friendlyError(err) {
    if (!err) return 'Something went wrong.';
    if (err.code === 4001 || err.code === 'ACTION_REJECTED') {
      return 'You rejected the request in MetaMask.';
    }
    if (err.code === -32002) {
      return 'MetaMask already has a request waiting. Open the MetaMask window and finish or cancel it first.';
    }
    return err.message || String(err);
  }

  /**
   * The blockchain says a transaction would fail. Explain why in plain words, and tag the
   * error with a `kind` so callers can react (for example, "already revoked" is not a failure
   * when we are only trying to bring the database in line with the chain).
   */
  function revertError(err) {
    var raw = String((err && (err.message || (err.data && err.data.message))) || '');
    var kind = 'other';
    var msg;
    if (/already exists/i.test(raw)) {
      kind = 'already_registered';
      msg = 'This certificate ID is already registered on the blockchain.';
    } else if (/already revoked/i.test(raw)) {
      kind = 'already_revoked';
      msg = 'This certificate is already revoked on the blockchain.';
    } else if (/certificate not found/i.test(raw)) {
      kind = 'not_registered';
      msg = 'This certificate is not registered on the blockchain, so there is nothing to revoke there.';
    } else if (/only admin|not authorized/i.test(raw)) {
      kind = 'not_owner';
      msg = 'MetaMask is not using the contract owner account, so the contract refuses this.';
    } else if (/empty certificate/i.test(raw)) {
      kind = 'empty';
      msg = 'The certificate ID or its hash is empty.';
    } else {
      msg = 'The blockchain says this would fail: ' + (raw || 'unknown reason');
    }
    var e = new Error(msg);
    e.kind = kind;
    return e;
  }

  function sleep(ms) {
    return new Promise(function (resolve) { setTimeout(resolve, ms); });
  }

  /** Make sure MetaMask is on the right network; offer to add it if it is missing. */
  async function ensureChain(eth, cfg) {
    var current = await eth.request({ method: 'eth_chainId' });
    if (parseInt(current, 16) === cfg.chainId) return;

    try {
      await eth.request({ method: 'wallet_switchEthereumChain', params: [{ chainId: cfg.chainIdHex }] });
    } catch (e) {
      // 4902 = "this network is not in MetaMask yet" (some versions report it as -32603).
      if (e && (e.code === 4902 || e.code === -32603)) {
        await eth.request({
          method: 'wallet_addEthereumChain',
          params: [{
            chainId: cfg.chainIdHex,
            chainName: cfg.networkName,
            rpcUrls: [cfg.rpcUrl],
            nativeCurrency: { name: cfg.currencySymbol, symbol: cfg.currencySymbol, decimals: 18 }
          }]
        });
      } else {
        throw e;
      }
    }

    current = await eth.request({ method: 'eth_chainId' });
    if (parseInt(current, 16) !== cfg.chainId) {
      throw new Error('MetaMask is on the wrong network. Please switch it to "' + cfg.networkName + '" (chain ' + cfg.chainId + ').');
    }
  }

  /** Ask the contract who its owner is (only that wallet is allowed to register or revoke). */
  async function getOwner(eth, cfg) {
    var res = await eth.request({ method: 'eth_call', params: [{ to: cfg.contract, data: OWNER_SELECTOR }, 'latest'] });
    if (typeof res !== 'string' || res.length !== 66) {
      throw new Error('No certificate contract was found at that address on this network. Is Ganache running, and is the contract address in includes/blockchain-config.php correct?');
    }
    return ('0x' + res.slice(26)).toLowerCase();
  }

  async function waitForReceipt(eth, txHash, timeoutMs) {
    var deadline = Date.now() + timeoutMs;
    while (Date.now() < deadline) {
      var receipt = await eth.request({ method: 'eth_getTransactionReceipt', params: [txHash] });
      if (receipt) return receipt;
      await sleep(800);
    }
    throw new Error('The blockchain has not confirmed the transaction yet. Wait a minute, then check the list and try again if needed. (Transaction: ' + txHash + ')');
  }

  /**
   * Shared by register and revoke: connect, check network and account, ask the node whether the
   * call would succeed, let MetaMask sign it, and wait for it to be mined. Returns the tx hash.
   */
  async function sendOwnerTransaction(cfg, data, say) {
    var eth = cfg.provider || root.ethereum;
    if (!eth) {
      throw new Error('MetaMask was not found in this browser. Install the MetaMask extension, then reload this page.');
    }

    say('Connecting to MetaMask…');
    var accounts = await eth.request({ method: 'eth_requestAccounts' });
    var account = String((accounts && accounts[0]) || '').toLowerCase();
    if (!account) throw new Error('No MetaMask account is connected.');

    await ensureChain(eth, cfg);

    var owner = await getOwner(eth, cfg);
    if (account !== owner) {
      throw new Error('Please switch MetaMask to the contract owner account (' + owner + '). You are connected as ' + account + '.');
    }

    var tx = { from: account, to: cfg.contract, data: data };

    // Pre-flight: ask the node to estimate the gas. If the contract would refuse this call
    // the estimate fails, and we can say why in plain words before MetaMask ever opens.
    // A successful estimate also gives the transaction a gas limit high enough to succeed.
    try {
      var estimate = await eth.request({ method: 'eth_estimateGas', params: [tx] });
      tx.gas = '0x' + Math.ceil(parseInt(estimate, 16) * 1.2).toString(16);
    } catch (e) {
      throw revertError(e);
    }

    say('Waiting for you to approve the transaction in MetaMask…');
    var txHash = await eth.request({ method: 'eth_sendTransaction', params: [tx] });

    say('Transaction sent. Waiting for the blockchain to confirm it…');
    var receipt = await waitForReceipt(eth, txHash, 120000);
    if (receipt.status !== '0x1') {
      throw new Error('The blockchain rejected the transaction. (Transaction: ' + txHash + ')');
    }
    return txHash;
  }

  /** Register a certificate on the blockchain. Returns the transaction hash. */
  function registerOnChain(cfg, certId, hashHex, onStatus) {
    return sendOwnerTransaction(cfg, encodeRegisterCall(certId, hashHex), onStatus || function () { });
  }

  /** Revoke a certificate on the blockchain. Returns the transaction hash. */
  function revokeOnChain(cfg, certId, onStatus) {
    return sendOwnerTransaction(cfg, encodeRevokeCall(certId), onStatus || function () { });
  }

  /** POST to one of our own PHP endpoints and return its JSON answer (or throw a readable error). */
  async function postToServer(cfg, url, fields, txHash) {
    var body = new URLSearchParams();
    Object.keys(fields).forEach(function (k) { body.set(k, String(fields[k])); });

    var doFetch = cfg.fetch || root.fetch.bind(root);
    var res = await doFetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
      credentials: 'same-origin'
    });
    var text = await res.text();
    var json;
    try {
      json = JSON.parse(text);
    } catch (e) {
      throw new Error('The server did not answer properly. Your login may have expired: reload the page and log in again.' +
        (txHash ? ' (The blockchain transaction itself succeeded: ' + txHash + ')' : ''));
    }
    if (!json.ok) {
      throw new Error(json.error + (txHash ? ' (Transaction: ' + txHash + ')' : ''));
    }
    return json;
  }

  /**
   * Register on the blockchain, then tell the server so it can mark the
   * certificate as issued (after checking the chain itself).
   */
  async function anchorCertificate(cfg, dbId, certId, hashHex, onStatus) {
    var say = onStatus || function () { };
    var txHash = await registerOnChain(cfg, certId, hashHex, say);

    say('Confirmed on the blockchain. Saving to the database…');
    var json = await postToServer(cfg, cfg.anchorUrl, { id: dbId, tx_hash: txHash }, txHash);
    return { txHash: txHash, response: json };
  }

  /**
   * Revoke on the blockchain, then tell the server so it can mark the certificate as
   * revoked (after checking the chain itself). If the chain ALREADY lists it as revoked
   * (for example an earlier attempt succeeded on the chain but the database save failed),
   * skip the transaction and just bring the database in line.
   */
  async function revokeCertificate(cfg, dbId, certId, onStatus) {
    var say = onStatus || function () { };
    var txHash = null;
    try {
      txHash = await revokeOnChain(cfg, certId, say);
    } catch (e) {
      if (e && e.kind === 'already_revoked') {
        say('The blockchain already lists this certificate as revoked. Updating the database…');
      } else {
        throw e;
      }
    }

    if (txHash) say('Revoked on the blockchain. Saving to the database…');
    var fields = txHash ? { id: dbId, tx_hash: txHash } : { id: dbId, sync: '1' };
    var json = await postToServer(cfg, cfg.revokeUrl, fields, txHash);
    return { txHash: txHash, response: json };
  }

  var api = {
    encodeRegisterCall: encodeRegisterCall,
    encodeRevokeCall: encodeRevokeCall,
    registerOnChain: registerOnChain,
    revokeOnChain: revokeOnChain,
    anchorCertificate: anchorCertificate,
    revokeCertificate: revokeCertificate,
    friendlyError: friendlyError
  };

  root.BlockchainAdmin = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis);