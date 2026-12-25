<?php
/**
 * Audit log: a permanent record of who did what to which certificate.
 * Writing an entry never breaks the action being logged: if the table is missing or the
 * insert fails, the problem goes to the PHP error log and the page carries on.
 */
require_once __DIR__ . '/config.php';

function auditLog(string $action, ?string $certId = null, string $details = '', ?string $txHash = null): void
{
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $ok = db_exec(
        "INSERT INTO audit_log (actor_id, actor_name, action, cert_id, details, tx_hash, ip)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        [
            $_SESSION['user_id'] ?? null,
            substr((string) ($_SESSION['user_name'] ?? ''), 0, 120),
            substr($action, 0, 40),
            $certId,
            substr($details, 0, 500),
            $txHash,
            $ip,
        ]
    );
    if ($ok === false) {
        error_log('[audit] could not write an audit entry for "' . $action . '" (has _run-once/add-audit-log.sql been run?)');
    }
}
