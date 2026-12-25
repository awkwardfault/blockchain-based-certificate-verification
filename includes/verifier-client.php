<?php
/**
 * Talks to the Python verification service (verifier/ folder) over http://127.0.0.1.
 *
 * The service only READS the blockchain and applies the same rules as certVerifyString().
 * Nothing it says is taken on trust blindly: before PHP accepts an answer it checks that the
 * service read the string the same way PHP does (same fields, same SHA-256). If anything is
 * off, the answer is thrown away and - in 'auto' mode - PHP's own check is used instead.
 */

require_once __DIR__ . '/blockchain-config.php';
require_once __DIR__ . '/cert-hash.php';
require_once __DIR__ . '/cert-string.php';

/** 'auto' | 'python' | 'php' (anything else counts as 'php': the safe, old behaviour). */
function verifierMode(): string
{
    $m = defined('VERIFIER_MODE') ? (string) VERIFIER_MODE : 'php';
    return in_array($m, ['auto', 'python', 'php'], true) ? $m : 'php';
}

/**
 * One request to the service.
 * @return array ['ok' => bool, 'json' => ?array, 'error' => ?string]
 */
function verifierRequest(string $method, string $path, ?array $body = null, ?int $timeout = null): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'json' => null, 'error' => 'PHP cURL extension is not available'];
    }
    $timeout = $timeout ?? ((int) BLOCKCHAIN_RPC_TIMEOUT + 4);   // the service itself waits up to the RPC timeout

    $ch = curl_init(rtrim((string) VERIFIER_URL, '/') . $path);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($body ?? new stdClass());
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'json' => null, 'error' => 'could not reach the verifier service (' . $err . ')'];
    }
    $json = json_decode((string) $raw, true);
    if ($code !== 200 || !is_array($json)) {
        return ['ok' => false, 'json' => null, 'error' => 'the verifier service sent an unusable answer (HTTP ' . $code . ')'];
    }
    return ['ok' => true, 'json' => $json, 'error' => null];
}

/**
 * Ask the Python service to verify a certificate string.
 *
 * @return array ['ok' => true, 'result' => array]   an answer PHP agrees is sound
 *            or ['ok' => false, 'error' => string]  no usable answer (service down, or it disagreed with PHP)
 */
function verifierVerify(string $s): array
{
    // The exact bytes go across as base64, so nothing (encoding, escapes) can change on the way.
    $res = verifierRequest('POST', '/verify', ['s_b64' => base64_encode($s)]);
    if (!$res['ok']) {
        return ['ok' => false, 'error' => $res['error']];
    }
    $r = $res['json'];

    // Shape.
    if (!isset($r['state'], $r['hash'], $r['chain']) || !in_array($r['state'], ['verified', 'failed', 'unavailable'], true)
        || !is_array($r['chain']) || !is_string($r['hash'])) {
        return ['ok' => false, 'error' => 'the verifier service answer had the wrong shape'];
    }
    // It must have read the string exactly as PHP does.
    $fields = certStringParse($s);
    if ($fields === null || ($r['fields'] ?? null) !== $fields) {
        return ['ok' => false, 'error' => 'the verifier service read the certificate differently from PHP'];
    }
    if (!hash_equals(computeCertHash($s), $r['hash'])) {
        return ['ok' => false, 'error' => 'the verifier service computed a different hash from PHP'];
    }
    // A "verified" answer must be backed by the chain data it reports.
    if ($r['state'] === 'verified') {
        $c = $r['chain'];
        if (empty($c['available']) || empty($c['exists']) || !empty($c['revoked'])
            || !is_string($c['hash'] ?? null) || !hash_equals($c['hash'], $r['hash'])) {
            return ['ok' => false, 'error' => 'the verifier service said verified without matching chain data'];
        }
    }

    return ['ok' => true, 'result' => [
        'state'       => $r['state'],
        'reason'      => (string) ($r['reason'] ?? ''),
        'fields'      => $fields,
        'hash'        => $r['hash'],
        'dataMatches' => isset($r['dataMatches']) ? (bool) $r['dataMatches'] : null,
        'chain'       => $r['chain'],
        'mode'        => 'blockchain',
        'engine'      => 'python',
    ]];
}

/** For the admin status page: is the service running? (never throws) */
function verifierStatus(): array
{
    $s = ['mode' => verifierMode(), 'url' => (string) VERIFIER_URL, 'reachable' => false, 'version' => null, 'error' => null];
    if ($s['mode'] === 'php') {
        return $s;
    }
    $res = verifierRequest('GET', '/health', null, 3);
    if ($res['ok'] && ($res['json']['ok'] ?? false) === true) {
        $s['reachable'] = true;
        $s['version'] = (string) ($res['json']['version'] ?? '');
    } else {
        $s['error'] = $res['error'] ?? 'unexpected answer';
    }
    return $s;
}
