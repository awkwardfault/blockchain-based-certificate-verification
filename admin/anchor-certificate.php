<?php
/**
 * anchor-certificate.php
 *
 * Called by the admin page after MetaMask has registered a certificate on the
 * blockchain. It does NOT trust the browser's word that this happened: it asks
 * the blockchain itself, and only then marks the certificate as issued.
 *
 * POST: id (certificates.id), tx_hash (0x + 64 hex)
 * Answers JSON: {"ok":true,...} or {"ok":false,"error":"..."}
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/cert-hash.php';
require_once __DIR__ . '/../includes/blockchain-chain.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/cert-string.php';

header('Content-Type: application/json');

function anchorFail(int $httpCode, string $message): void
{
    http_response_code($httpCode);
    echo json_encode(['ok' => false, 'error' => $message]);
    exit;
}

// Same admin guard the other admin endpoints use.
authRedirect(SITE_URL . '/admin/login.php');
if (!isAdmin()) {
    anchorFail(403, 'Admin access is required.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    anchorFail(405, 'This endpoint only accepts POST.');
}
if (!BLOCKCHAIN_ENABLED) {
    anchorFail(400, 'Blockchain features are switched off in includes/blockchain-config.php.');
}

$id = (int) ($_POST['id'] ?? 0);
$txHash = strtolower(trim($_POST['tx_hash'] ?? ''));
if (!$id || !preg_match('/^0x[0-9a-f]{64}$/', $txHash)) {
    anchorFail(400, 'Missing or invalid certificate ID or transaction hash.');
}

$cert = db_one("SELECT * FROM certificates WHERE id = ?", [$id]);
if (!$cert) {
    anchorFail(404, 'Certificate not found.');
}
if ($cert['status'] === 'revoked') {
    anchorFail(409, 'This certificate has been revoked, so it cannot be registered.');
}
if (!empty($cert['tx_hash'])) {
    // Already recorded (for example the admin double-clicked). Nothing more to do.
    echo json_encode(['ok' => true, 'already' => true, 'cert_id' => $cert['cert_id'], 'tx_hash' => $cert['tx_hash']]);
    exit;
}

// What goes on the chain is the hash of the certificate string, so the string must be readable
// and must belong to this certificate ID.
$parsed = certStringParse((string) ($cert['verify_code'] ?? ''));
if ($parsed === null) {
    anchorFail(409, 'This certificate has no readable certificate string (it was issued in an older format), so it cannot be registered. Delete it and issue it again.');
}
if ($parsed['cert_id'] !== $cert['cert_id']) {
    anchorFail(409, 'The certificate ID inside the stored string does not match this certificate\'s ID.');
}

// The hash we are about to vouch for must be consistent with the stored data.
$hash = computeCertHash((string) ($cert['verify_code'] ?? ''));
if (!empty($cert['cert_hash']) && !hash_equals($cert['cert_hash'], $hash)) {
    anchorFail(409, 'The stored hash no longer matches this certificate\'s verification code, so its data was changed after issuance. It was not marked as issued.');
}

// Check 1: that transaction really exists, succeeded, and was sent to OUR contract.
$receipt = chainRpc('eth_getTransactionReceipt', [$txHash]);
if (!$receipt['ok']) {
    error_log('[blockchain] anchor: ' . $receipt['error']);
    anchorFail(503, 'Could not reach the blockchain to confirm the transaction. Please try again.');
}
$r = $receipt['result'];
if (!is_array($r)) {
    anchorFail(409, 'That transaction was not found on the blockchain (yet). Please wait a moment and try again.');
}
if (($r['status'] ?? '') !== '0x1') {
    anchorFail(409, 'That transaction failed on the blockchain.');
}
if (strtolower((string) ($r['to'] ?? '')) !== strtolower(BLOCKCHAIN_CONTRACT_ADDRESS)) {
    anchorFail(409, 'That transaction was not sent to the certificate contract.');
}

// The transaction must also be the registration of THIS certificate with THIS hash, not some
// other call to the contract (otherwise we could save a transaction hash that proves nothing).
$txInfo = chainRpc('eth_getTransactionByHash', [$txHash]);
if (!$txInfo['ok']) {
    error_log('[blockchain] anchor: ' . $txInfo['error']);
    anchorFail(503, 'Could not reach the blockchain to confirm the transaction. Please try again.');
}
$txInput = is_array($txInfo['result']) ? strtolower((string) ($txInfo['result']['input'] ?? '')) : '';
if ($txInput !== strtolower(chainEncodeCall(CHAIN_SELECTOR_REGISTER, $cert['cert_id'], $hash))) {
    anchorFail(409, 'That transaction is not the registration of this certificate.');
}

// Check 2: the chain must now hold THIS certificate ID with THIS exact hash.
$chain = chainVerifyCertificate($cert['cert_id'], $hash);
if (!$chain['available']) {
    error_log('[blockchain] anchor: ' . $chain['error']);
    anchorFail(503, 'Could not reach the blockchain to confirm the registration. Please try again.');
}
if (!$chain['exists']) {
    anchorFail(409, 'The blockchain has no record of this certificate yet.');
}
if (!$chain['hashMatches']) {
    anchorFail(409, 'The blockchain holds a different hash for this certificate ID than this certificate\'s data produces.');
}
if ($chain['revoked']) {
    anchorFail(409, 'This certificate is already revoked on the blockchain.');
}

$saved = db_exec(
    "UPDATE certificates SET status = 'issued', tx_hash = ?, anchored_at = NOW(), cert_hash = ? WHERE id = ?",
    [$txHash, $hash, $id]
);
if ($saved === false) {
    anchorFail(500, 'The certificate is on the blockchain, but saving it to the database failed. Reload the page and use "Register on blockchain" again.');
}

auditLog('registered', $cert['cert_id'], 'Registered on the blockchain; status is now issued.', $txHash);

echo json_encode(['ok' => true, 'cert_id' => $cert['cert_id'], 'tx_hash' => $txHash]);
