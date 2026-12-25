<?php
/**
 * SHA-256 hashing for certificate tamper-evidence.
 *
 * We hash the exact "Verification Code" string generated at issuance time —
 * the same Name + DeptCode + Batch + StudentID + CGPA + CertID concatenation
 * already shown and stored in `certificates.verify_code` — rather than
 * re-deriving it from individual fields. This keeps the hash tied directly
 * to that one canonical string: if verify_code is ever altered directly in
 * the database after issuance, recomputing the hash from it will no longer
 * match what was stored at issuance, which is the tamper signal we want.
 */

/**
 * Compute the SHA-256 hash of a certificate's verification code string.
 *
 * @param string $verifyCode e.g. "MdTahmidAlamFidaCSE32231311010VU202600006"
 */
function computeCertHash(string $verifyCode): string
{
   return hash('sha256', $verifyCode);
}

/**
 * Recompute the hash for an already-fetched certificate DB row and compare
 * it against the hash stored at issuance time.
 *
 * Returns:
 *   true  — hash matches, verification code is intact
 *   false — hash exists but does NOT match — tampering detected
 *   null  — no hash was stored for this certificate (issued before this
 *           feature existed), so there's nothing to compare against
 */
function verifyCertHash(array $cert): ?bool
{
   if (empty($cert['cert_hash'])) {
      return null;
   }

   $recomputed = computeCertHash($cert['verify_code'] ?? '');

   return hash_equals($cert['cert_hash'], $recomputed);
}