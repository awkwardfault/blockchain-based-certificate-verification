-- ============================================================
-- widen-verify-code.sql
-- The certificate string holds the full name, department and program, so it can be
-- longer than the old 255-character column. This widens it to 600.
-- Safe to run more than once. Existing data is kept.
--
-- HOW TO RUN: phpMyAdmin -> select university_db -> SQL tab -> paste -> Go.
-- ============================================================
USE university_db;
ALTER TABLE certificates MODIFY verify_code VARCHAR(600) DEFAULT NULL;
SELECT 'Done - certificates.verify_code is now VARCHAR(600).' AS status;
