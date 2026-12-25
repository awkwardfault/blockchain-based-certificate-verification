<?php
/**
 * Verification from the certificate string alone.
 *
 * The rules:
 *  - The string is hashed exactly as received, and the certificate ID is read OUT of it.
 *  - The blockchain is asked about that ID. It decides: registered? same hash? revoked?
 *  - The database is not consulted here at all. (A page may use it to FETCH the string when a
 *    visitor types only an ID; the database can then break a verification, but it can never
 *    make a fake certificate verify, because no string it returns will hash to the
 *    registered value unless it is the genuine one.)
 *  - Fail closed: anything unreadable, unregistered, altered or revoked is never "verified".
 *
 * If blockchain checks are switched off in the config, it falls back to the old database-only
 * check (status + stored hash) and says so, so nobody mistakes it for a blockchain check.
 */

require_once __DIR__ . '/cert-hash.php';
require_once __DIR__ . '/cert-string.php';
require_once __DIR__ . '/blockchain-chain.php';
require_once __DIR__ . '/verifier-client.php';

/**
 * @param string     $s     the certificate string
 * @param array|null $dbRow only used when blockchain checks are switched off: the certificates row
 *
 * @return array [
 *   'state'       => 'verified' | 'failed' | 'unavailable'
 *   'reason'      => string   one sentence for the public page ('' when verified)
 *   'fields'      => ?array   parsed fields (well-formed does NOT mean genuine - see 'dataMatches')
 *   'hash'        => ?string  SHA-256 of the string
 *   'dataMatches' => ?bool    true if the string hashes to what the chain registered; null if unknown
 *   'chain'       => ?array   result of chainGetCertificate()
 *   'mode'        => 'blockchain' | 'database'
 *   'engine'      => 'python' | 'php'   which verifier produced the answer
 * ]
 */
function certVerifyString(string $s, ?array $dbRow = null): array
{
    $out = [
        'state' => 'failed', 'reason' => '', 'fields' => null, 'hash' => null,
        'dataMatches' => null, 'chain' => null,
        'mode' => BLOCKCHAIN_ENABLED ? 'blockchain' : 'database',
        'engine' => 'php',
    ];

    $fields = certStringParse($s);
    if ($fields === null) {
        $out['reason'] = 'The certificate data could not be read. It may be damaged, edited, or from an older format.';
        return $out;
    }
    $out['fields'] = $fields;
    $out['hash'] = computeCertHash($s);

    // ---- Blockchain switched off: old database-only check, clearly labelled ----------------
    if (!BLOCKCHAIN_ENABLED) {
        if ($dbRow === null) {
            $out['reason'] = 'Blockchain checks are switched off, and this link cannot be checked against the university records.';
        } elseif (($dbRow['status'] ?? '') === 'revoked') {
            $out['reason'] = 'This certificate has been revoked by the university.';
        } elseif (($dbRow['status'] ?? '') !== 'issued') {
            $out['reason'] = 'This certificate record is not yet finalized.';
        } elseif (empty($dbRow['cert_hash']) || !hash_equals((string) $dbRow['cert_hash'], $out['hash'])) {
            $out['dataMatches'] = false;
            $out['reason'] = 'This certificate\'s data does not match its recorded hash. It may have been altered and should not be trusted.';
        } else {
            $out['dataMatches'] = true;
            $out['state'] = 'verified';
        }
        return $out;
    }

    // ---- Blockchain check ------------------------------------------------------------------
    // The Python verifier service (verifier/ folder) does this same check when it is running.
    // PHP has already read the string above; verifierVerify() only accepts the service's answer
    // if the service read it identically.
    $engineMode = verifierMode();
    if ($engineMode !== 'php') {
        $py = verifierVerify($s);
        if ($py['ok']) {
            return $py['result'];
        }
        error_log('[verifier] ' . $py['error'] . ($engineMode === 'auto' ? ' - using the PHP check instead' : ''));
        if ($engineMode === 'python') {
            $out['state'] = 'unavailable';
            $out['engine'] = 'none';
            $out['reason'] = 'The verification service is not responding, so this certificate could not be confirmed right now. Please try again in a few minutes.';
            return $out;
        }
        // 'auto': carry on with the built-in PHP check below.
    }

    $chain = chainGetCertificate($fields['cert_id']);
    $out['chain'] = $chain;

    if (!$chain['available']) {
        // We could not get a trustworthy answer. That is NOT the same as "invalid".
        $out['state'] = 'unavailable';
        $out['reason'] = 'The blockchain network could not be reached, so this certificate could not be confirmed right now. Please try again in a few minutes.';
        error_log('[blockchain] could not confirm ' . $fields['cert_id'] . ': ' . $chain['error']);
        return $out;
    }

    if (!$chain['exists']) {
        $out['reason'] = 'No blockchain record was found for this certificate ID. It may never have been registered, or it may not be genuine.';
        return $out;
    }

    $out['dataMatches'] = hash_equals($chain['hash'], $out['hash']);
    if (!$out['dataMatches']) {
        $out['reason'] = 'The data in this certificate does not match what was registered on the blockchain. It may have been altered and should not be trusted.';
        return $out;
    }

    if ($chain['revoked']) {
        $out['reason'] = 'This certificate has been revoked on the blockchain.';
        return $out;
    }

    $out['state'] = 'verified';
    return $out;
}
