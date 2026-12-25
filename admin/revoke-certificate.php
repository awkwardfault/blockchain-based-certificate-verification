<?php
/**
 * revoke-certificate.php
 *
 * Called by the admin page after MetaMask has revoked a certificate on the
 * blockchain. Like anchor-certificate.php, it does NOT trust the browser: it asks
 * the blockchain itself, and only then marks the certificate as revoked.
 *
 * POST: id (certificates.id), and either
 *         tx_hash (0x + 64 hex)  - the revoke transaction just sent, or
 *         sync=1                 - the chain ALREADY lists it as revoked (an earlier attempt
 *                                  worked on the chain but not in the database); just catch up.
 * Answers JSON: {"ok":true,...} or {"ok":false,"error":"..."}
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/cert-hash.php';
require_once __DIR__ . '/../includes/blockchain-chain.php';
require_once __DIR__ . '/../includes/audit.php';

header('Content-Type: application/json');

function revokeFail(int $httpCode, string $message): void
{
    http_response_code($httpCode);
    echo json_encode(['ok' => false, 'error' => $message]);
    exit;
}

// Same admin guard the other admin endpoints use.
authRedirect(SITE_URL . '/admin/login.php');
if (!isAdmin()) {
    revokeFail(403, 'Admin access is required.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    revokeFail(405, 'This endpoint only accepts POST.');
}
if (!BLOCKCHAIN_ENABLED) {
    revokeFail(400, 'Blockchain features are switched off in includes/blockchain-config.php.');
}

$id = (int) ($_POST['id'] ?? 0);
$sync = ($_POST['sync'] ?? '') === '1';
$txHash = strtolower(trim($_POST['tx_hash'] ?? ''));
if (!$id || (!$sync && !preg_match('/^0x[0-9a-f]{64}$/', $txHash))) {
    revokeFail(400, 'Missing or invalid certificate ID or transaction hash.');
}

$cert = db_one("SELECT * FROM certificates WHERE id = ?", [$id]);
if (!$cert) {
    revokeFail(404, 'Certificate not found.');
}
if ($cert['status'] === 'revoked') {
    // Already done (for example the admin double-clicked). Nothing more to do.
    echo json_encode(['ok' => true, 'already' => true, 'cert_id' => $cert['cert_id']]);
    exit;
}
if (empty($cert['tx_hash'])) {
    revokeFail(409, 'This certificate was never registered on the blockchain, so it has no blockchain record to revoke.');
}

if (!$sync) {
    // Check 1: that transaction really exists, succeeded, and was sent to OUR contract...
    $receipt = chainRpc('eth_getTransactionReceipt', [$txHash]);
    if (!$receipt['ok']) {
        error_log('[blockchain] revoke: ' . $receipt['error']);
        revokeFail(503, 'Could not reach the blockchain to confirm the transaction. Please try again.');
    }
    $r = $receipt['result'];
    if (!is_array($r)) {
        revokeFail(409, 'That transaction was not found on the blockchain (yet). Please wait a moment and try again.');
    }
    if (($r['status'] ?? '') !== '0x1') {
        revokeFail(409, 'That transaction failed on the blockchain.');
    }
    if (strtolower((string) ($r['to'] ?? '')) !== strtolower(BLOCKCHAIN_CONTRACT_ADDRESS)) {
        revokeFail(409, 'That transaction was not sent to the certificate contract.');
    }

    // ...and it must be the revocation of THIS certificate, not some other call.
    $txInfo = chainRpc('eth_getTransactionByHash', [$txHash]);
    if (!$txInfo['ok']) {
        error_log('[blockchain] revoke: ' . $txInfo['error']);
        revokeFail(503, 'Could not reach the blockchain to confirm the transaction. Please try again.');
    }
    $txInput = is_array($txInfo['result']) ? strtolower((string) ($txInfo['result']['input'] ?? '')) : '';
    if ($txInput !== strtolower(chainEncodeCall(CHAIN_SELECTOR_REVOKE, $cert['cert_id']))) {
        revokeFail(409, 'That transaction is not the revocation of this certificate.');
    }
}

// Check 2: the chain itself must now list this certificate as revoked. (Whether its hash
// still matches does not matter here: a revoked certificate is revoked either way.)
$hash = computeCertHash((string) ($cert['verify_code'] ?? ''));
$chain = chainVerifyCertificate($cert['cert_id'], $hash);
if (!$chain['available']) {
    error_log('[blockchain] revoke: ' . $chain['error']);
    revokeFail(503, 'Could not reach the blockchain to confirm the revocation. Please try again.');
}
if (!$chain['exists']) {
    revokeFail(409, 'The blockchain has no record of this certificate.');
}
if (!$chain['revoked']) {
    revokeFail(409, 'The blockchain does not list this certificate as revoked.');
}

$saved = db_exec(
    "UPDATE certificates SET status = 'revoked', revoked_at = NOW(), revoke_tx_hash = ? WHERE id = ?",
    [$sync ? null : $txHash, $id]
);
if ($saved === false) {
    revokeFail(500, 'The certificate is revoked on the blockchain, but saving that to the database failed. Reload the page and use "Revoke" again.');
}

auditLog('revoked_chain', $cert['cert_id'], $sync ? 'Revocation was already on the blockchain; database updated to match.' : 'Revoked on the blockchain.', $sync ? null : $txHash);

echo json_encode(['ok' => true, 'cert_id' => $cert['cert_id'], 'tx_hash' => $sync ? null : $txHash]);