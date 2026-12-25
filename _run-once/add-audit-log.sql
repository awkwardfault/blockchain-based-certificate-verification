-- Audit log: who did what to which certificate, and when. Safe to run more than once.
USE university_db;

CREATE TABLE IF NOT EXISTS audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    actor_id    INT NULL,                 -- admin user id (no foreign key on purpose: the history must outlive the user)
    actor_name  VARCHAR(120) NULL,        -- the admin's name at that moment
    action      VARCHAR(40) NOT NULL,     -- created / registered / revoked_chain / revoked_db / deleted / issue_refused
    cert_id     VARCHAR(40) NULL,
    details     VARCHAR(500) NULL,
    tx_hash     VARCHAR(66) NULL,
    ip          VARCHAR(45) NULL,
    INDEX idx_audit_created (created_at),
    INDEX idx_audit_cert (cert_id),
    INDEX idx_audit_action (action)
);

SELECT 'audit_log table ready' AS status;
