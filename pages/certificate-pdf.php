<?php
/**
 * Public PDF download. A certificate can only be downloaded once the blockchain has confirmed
 * it, and the PDF is drawn from the certificate string itself (not from database columns).
 *
 * Accepts either ?s=<certificate string> (from a QR link) or ?cert=<ID> (the string is then
 * fetched from the database, and verified exactly the same way).
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/cert-verify.php';
require_once __DIR__ . '/../includes/certificate-pdf.php';

$certString = (string) ($_GET['s'] ?? '');
$dbRow = null;
if ($certString === '' && !empty($_GET['cert'])) {
    $dbRow = getCertificateStringRow(trim((string) $_GET['cert']));
    $certString = (string) ($dbRow['verify_code'] ?? '');
}

$result = certVerifyString($certString, $dbRow);
if ($result['state'] !== 'verified') {
    http_response_code(404);
    die('Certificate not found or not available for download.');
}

streamCertificatePdf($certString);
