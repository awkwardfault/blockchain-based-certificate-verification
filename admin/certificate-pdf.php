<?php
require_once __DIR__ . '/../includes/config.php';
authRedirect(SITE_URL . '/admin/login.php');
if (!isAdmin()) { header('Location: ' . SITE_URL . '/admin/login.php'); exit; }

require_once __DIR__ . '/../includes/certificate-pdf.php';

$id = (int) ($_GET['id'] ?? 0);
$row = $id ? db_one("SELECT cert_id, status, verify_code FROM certificates WHERE id = ?", [$id]) : null;

if (!$row || $row['status'] !== 'issued') {
    http_response_code(404);
    die('Certificate not found.');
}
if (certStringParse((string) $row['verify_code']) === null) {
    http_response_code(409);
    die('This certificate was issued in an older format and has no readable certificate string. Delete it and issue it again.');
}

// Drawn from the stored certificate string - exactly what was hashed and registered.
streamCertificatePdf((string) $row['verify_code']);
