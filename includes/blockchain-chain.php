<?php
/**
 * Read-only access to the CertificateRegistry contract.
 *
 * This file only ASKS the blockchain questions (eth_call) - it never sends a
 * transaction and never needs a private key. It talks plain JSON-RPC over cURL,
 * so no extra PHP library is required.
 *
 * Requires the PHP cURL extension (enabled by default in XAMPP).
 */

require_once __DIR__ . '/blockchain-config.php';

// First 4 bytes of keccak256("verifyCertificate(string,bytes32)"). Only changes
// if the function's name or parameter types change in the contract.
if (!defined('CHAIN_SELECTOR_VERIFY')) define('CHAIN_SELECTOR_VERIFY', '07b86b73');
// First 4 bytes of keccak256("owner()")
if (!defined('CHAIN_SELECTOR_OWNER')) define('CHAIN_SELECTOR_OWNER', '8da5cb5b');
// ... of "registerCertificate(string,bytes32)" and "revokeCertificate(string)"
if (!defined('CHAIN_SELECTOR_REGISTER')) define('CHAIN_SELECTOR_REGISTER', '2fb82a33');
if (!defined('CHAIN_SELECTOR_REVOKE'))   define('CHAIN_SELECTOR_REVOKE', '142e1542');
// ... of "getCertificate(string)"
if (!defined('CHAIN_SELECTOR_GET'))      define('CHAIN_SELECTOR_GET', 'ed0f2e75');

/**
 * Send one JSON-RPC request to the blockchain node.
 *
 * @return array ['ok' => true, 'result' => mixed]  or  ['ok' => false, 'error' => string]
 */
function chainRpc(string $method, array $params = []): array
{
    $payload = json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params]);

    $ch = curl_init(BLOCKCHAIN_RPC_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => BLOCKCHAIN_RPC_TIMEOUT,
        CURLOPT_TIMEOUT        => BLOCKCHAIN_RPC_TIMEOUT,
    ]);
    $body = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'error' => 'Could not reach the blockchain node (' . $curlError . ')'];
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        return ['ok' => false, 'error' => 'The blockchain node returned an unreadable response (HTTP ' . $httpCode . ')'];
    }
    if (isset($json['error'])) {
        $msg = is_array($json['error']) ? ($json['error']['message'] ?? 'unknown error') : (string) $json['error'];
        return ['ok' => false, 'error' => 'Blockchain node error: ' . $msg];
    }

    return ['ok' => true, 'result' => $json['result'] ?? null];
}

/**
 * Accepts a SHA-256 hash with or without the 0x prefix and returns it as 64
 * lowercase hex characters, or null if it isn't a valid 32-byte hex value.
 */
function chainNormalizeHash(string $hash): ?string
{
    $hash = strtolower(trim($hash));
    if (strpos($hash, '0x') === 0) {
        $hash = substr($hash, 2);
    }
    return preg_match('/^[0-9a-f]{64}$/', $hash) ? $hash : null;
}

/**
 * Build raw call data for a contract function whose first argument is a string,
 * optionally followed by a bytes32:
 *   (string, bytes32)  ->  selector | 0x40 | the hash | string length | string bytes (padded to 32)
 *   (string)           ->  selector | 0x20 | string length | string bytes (padded to 32)
 * The "offset" is where the string's data starts, counted after the selector.
 *
 * Used for verifyCertificate, registerCertificate (string+hash) and revokeCertificate (string only).
 */
function chainEncodeCall(string $selectorHex, string $text, ?string $hashHex = null): string
{
    $textHex = bin2hex($text);                  // the string's raw (UTF-8) bytes as hex
    $length  = strlen($text);                   // length in BYTES, not characters
    $padded  = str_pad($textHex, (int) (ceil(strlen($textHex) / 64) * 64), '0');

    $head = $hashHex === null
        ? str_pad('20', 64, '0', STR_PAD_LEFT)
        : str_pad('40', 64, '0', STR_PAD_LEFT) . $hashHex;

    return '0x' . $selectorHex . $head . str_pad(dechex($length), 64, '0', STR_PAD_LEFT) . $padded;
}

/** Call data for verifyCertificate(string certificateId, bytes32 suppliedHash). */
function chainEncodeVerifyCall(string $certId, string $hashHex): string
{
    return chainEncodeCall(CHAIN_SELECTOR_VERIFY, $certId, $hashHex);
}

/** Turn one 64-character hex word into a PHP integer. */
function chainWordToInt(string $word): int
{
    $trimmed = ltrim($word, '0');
    return $trimmed === '' ? 0 : (int) hexdec($trimmed);
}

/**
 * Ask the blockchain about one certificate.
 *
 * @param string $certId e.g. "VU-2026-00006"
 * @param string $hash   the SHA-256 hash we computed (with or without 0x)
 *
 * @return array [
 *   'available'   => bool    false if we could not get a trustworthy answer from the chain
 *   'exists'      => bool    was this certificate ID ever registered?
 *   'hashMatches' => bool    does the registered hash equal the one we supplied?
 *   'revoked'     => bool    has it been revoked?
 *   'issuedAt'    => ?int    Unix time the chain recorded it
 *   'error'       => ?string why 'available' is false (for logs / admin; not for the public)
 * ]
 */
function chainVerifyCertificate(string $certId, string $hash): array
{
    $out = [
        'available'   => false,
        'exists'      => false,
        'hashMatches' => false,
        'revoked'     => false,
        'issuedAt'    => null,
        'error'       => null,
    ];

    $hashHex = chainNormalizeHash($hash);
    if ($hashHex === null) {
        $out['error'] = 'The hash is not a valid 32-byte hex value.';
        return $out;
    }

    $contract = BLOCKCHAIN_CONTRACT_ADDRESS;
    if (!preg_match('/^0x[0-9a-fA-F]{40}$/', $contract)) {
        $out['error'] = 'The contract address in includes/blockchain-config.php is missing or malformed.';
        return $out;
    }

    $res = chainRpc('eth_call', [
        ['to' => $contract, 'data' => chainEncodeVerifyCall($certId, $hashHex)],
        'latest',
    ]);
    if (!$res['ok']) {
        $out['error'] = $res['error'];
        return $out;
    }

    // A correct answer is exactly 4 words (4 x 32 bytes = 256 hex characters).
    // An empty "0x" means there is no contract at that address on this chain -
    // that must NOT be read as "certificate not found", so it counts as an error.
    $raw = strtolower((string) $res['result']);
    $hex = strpos($raw, '0x') === 0 ? substr($raw, 2) : $raw;
    if (strlen($hex) !== 256 || !ctype_xdigit($hex)) {
        $out['error'] = 'Unexpected answer from the blockchain. Is the contract deployed at the configured address on this network?';
        return $out;
    }

    $words = str_split($hex, 64);
    $out['available']   = true;
    $out['exists']      = chainWordToInt($words[0]) === 1;
    $out['hashMatches'] = chainWordToInt($words[1]) === 1;
    $out['revoked']     = chainWordToInt($words[2]) === 1;
    $out['issuedAt']    = chainWordToInt($words[3]) ?: null;

    return $out;
}

/**
 * Everything the chain knows about one certificate ID, so the caller can compare the hash itself.
 *
 * @return array [
 *   'available' => bool     false if we could not get a trustworthy answer from the chain
 *   'exists'    => bool     was this ID ever registered?
 *   'hash'      => ?string  the registered hash, 64 lowercase hex characters (null if not registered)
 *   'revoked'   => bool
 *   'issuedAt'  => ?int     Unix time of registration
 *   'revokedAt' => ?int     Unix time of revocation
 *   'issuer'    => ?string  wallet that registered it
 *   'error'     => ?string  why 'available' is false (for logs / admin; not for the public)
 * ]
 */
function chainGetCertificate(string $certId): array
{
    $out = [
        'available' => false, 'exists' => false, 'hash' => null, 'revoked' => false,
        'issuedAt' => null, 'revokedAt' => null, 'issuer' => null, 'error' => null,
    ];

    $contract = BLOCKCHAIN_CONTRACT_ADDRESS;
    if (!preg_match('/^0x[0-9a-fA-F]{40}$/', $contract)) {
        $out['error'] = 'The contract address in includes/blockchain-config.php is missing or malformed.';
        return $out;
    }

    $res = chainRpc('eth_call', [['to' => $contract, 'data' => chainEncodeCall(CHAIN_SELECTOR_GET, $certId)], 'latest']);
    if (!$res['ok']) {
        $out['error'] = $res['error'];
        return $out;
    }

    // A correct answer is exactly 6 words (6 x 32 bytes = 384 hex characters). An empty "0x"
    // means there is no contract at that address on this chain, which must NOT be read as
    // "certificate not found".
    $raw = strtolower((string) $res['result']);
    $hex = strpos($raw, '0x') === 0 ? substr($raw, 2) : $raw;
    if (strlen($hex) !== 384 || !ctype_xdigit($hex)) {
        $out['error'] = 'Unexpected answer from the blockchain. Is the contract deployed at the configured address on this network?';
        return $out;
    }

    $w = str_split($hex, 64);
    $out['available'] = true;
    $out['exists']    = chainWordToInt($w[0]) === 1;
    if ($out['exists']) {
        $out['hash']     = $w[1];
        $out['revoked']  = chainWordToInt($w[2]) === 1;
        $out['issuedAt'] = chainWordToInt($w[3]) ?: null;
        $out['revokedAt'] = chainWordToInt($w[4]) ?: null;
        $out['issuer']   = '0x' . substr($w[5], 24);
    }

    return $out;
}

/**
 * Health check for the admin "Blockchain Status" page: is the node reachable,
 * is it the right network, is the contract there, and who owns it?
 */
function chainStatus(): array
{
    $s = [
        'enabled'          => BLOCKCHAIN_ENABLED,
        'network_name'     => BLOCKCHAIN_NETWORK_NAME,
        'rpc_url'          => BLOCKCHAIN_RPC_URL,
        'reachable'        => false,
        'chain_id'         => null,
        'expected_chain_id' => BLOCKCHAIN_CHAIN_ID,
        'chain_id_ok'      => false,
        'contract_address' => BLOCKCHAIN_CONTRACT_ADDRESS,
        'contract_ok'      => false,
        'owner'            => null,
        'errors'           => [],
    ];

    $r = chainRpc('eth_chainId');
    if (!$r['ok']) {
        $s['errors'][] = $r['error'];
        return $s;
    }
    $s['reachable']   = true;
    $s['chain_id']    = (int) hexdec((string) $r['result']);
    $s['chain_id_ok'] = $s['chain_id'] === (int) BLOCKCHAIN_CHAIN_ID;
    if (!$s['chain_id_ok']) {
        $s['errors'][] = 'The node is on chain ' . $s['chain_id'] . ' but the config expects ' . BLOCKCHAIN_CHAIN_ID . '.';
    }

    if (!preg_match('/^0x[0-9a-fA-F]{40}$/', BLOCKCHAIN_CONTRACT_ADDRESS)) {
        $s['errors'][] = 'The contract address in includes/blockchain-config.php is missing or malformed.';
        return $s;
    }

    $code = chainRpc('eth_getCode', [BLOCKCHAIN_CONTRACT_ADDRESS, 'latest']);
    if ($code['ok'] && is_string($code['result']) && strlen($code['result']) > 2) {
        $s['contract_ok'] = true;
    } else {
        $s['errors'][] = 'No contract was found at that address on this network (it may have been deployed to a different chain, or the Ganache workspace was reset).';
        return $s;
    }

    $o = chainRpc('eth_call', [['to' => BLOCKCHAIN_CONTRACT_ADDRESS, 'data' => '0x' . CHAIN_SELECTOR_OWNER], 'latest']);
    if ($o['ok'] && is_string($o['result']) && strlen($o['result']) === 66) {
        $s['owner'] = '0x' . substr($o['result'], 26);
    }

    return $s;
}
