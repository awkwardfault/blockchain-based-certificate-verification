<?php
$pageTitle = 'Verify Certificate';
require_once __DIR__ . '/../includes/config.php';

$certId = trim($_GET['cert'] ?? $_POST['cert'] ?? '');
$cert = null;
$verified = false;
$mismatchReason = '';

if ($certId) {
  $cert = db_one(
    "SELECT c.*, u.full_name AS student_name, u.avatar AS student_avatar, p.name AS program_name,
            d.name AS department_name, sp.student_id AS reg_no, sp.batch_no
         FROM certificates c
         JOIN users u ON u.id = c.student_id
         LEFT JOIN programs p ON p.id = c.program_id
         LEFT JOIN departments d ON d.id = c.department_id
         LEFT JOIN student_profiles sp ON sp.user_id = c.student_id
         WHERE c.cert_id = ?",
    [$certId]
  );

  if ($cert) {
    if ($cert['status'] === 'revoked') {
      $mismatchReason = 'This certificate has been revoked by the university.';
    } elseif ($cert['status'] !== 'issued') {
      $mismatchReason = 'This certificate record is not yet finalized.';
    } else {
      $verified = true;
    }
  }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Verify Certificate</span>
    </div>
    <h1>Certificate Verification</h1>
    <p>Instantly verify the authenticity of a Varendra University certificate — free, no account needed.</p>
  </div>
</div>

<section style="padding:3rem 0;background:var(--gray-50);min-height:60vh">
  <div class="container" style="max-width:820px">

    <!-- Search box -->
    <div
      style="background:var(--white);border-radius:var(--radius-lg);padding:2rem;border:1px solid var(--gray-200);margin-bottom:1.5rem">
      <h3 style="font-size:1.05rem;margin-bottom:1rem">Enter Certificate ID</h3>
      <form method="get" style="display:flex;gap:.6rem">
        <input type="text" name="cert" class="form-control" placeholder="e.g. VU-2026-00042" value="<?= h($certId) ?>"
          required style="font-family:monospace">
        <button type="submit" class="btn btn-primary" style="flex-shrink:0"><i data-feather="search"
            class="icon-xs"></i> Verify</button>
      </form>
      <p style="font-size:.78rem;color:var(--gray-400);margin-top:.6rem">Certificate IDs are printed on the certificate
        and encoded in its QR code.</p>
    </div>

    <?php if ($certId && !$cert): ?>
      <!-- Not found -->
      <div
        style="background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--gray-200);padding:2.5rem;text-align:center">
        <div
          style="width:64px;height:64px;border-radius:50%;background:#fee2e2;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem">
          <i data-feather="x-circle" style="width:30px;height:30px;color:#DC2626"></i>
        </div>
        <h2 style="font-size:1.2rem;color:#DC2626;margin-bottom:.5rem">Certificate Not Found</h2>
        <p style="color:var(--gray-500);font-size:.9rem">No certificate matches ID <strong><?= h($certId) ?></strong>.
          Please check the ID and try again, or contact the university if you believe this is an error.</p>
      </div>

    <?php elseif ($cert): ?>
      <!-- Result card -->
      <div
        style="background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--gray-200);overflow:hidden">

        <div
          style="display:flex;gap:1.75rem;padding:2rem;align-items:flex-start;background:<?= $verified ? '#d1fae5' : '#fee2e2' ?>">
          <!-- Left: photo + name -->
          <div style="text-align:center;flex-shrink:0;width:180px">
            <?php if (!empty($cert['student_avatar'])): ?>
              <img src="<?= h(SITE_URL . '/' . $cert['student_avatar']) ?>" alt="<?= h($cert['student_name']) ?>"
                style="width:160px;height:160px;border-radius:12px;object-fit:cover;margin-bottom:.6rem;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.1)">
            <?php else: ?>
              <div
                style="width:160px;height:160px;border-radius:12px;background:#fff;display:flex;align-items:center;justify-content:center;margin-bottom:.6rem;color:var(--gray-300)">
                <i data-feather="user" style="width:56px;height:56px"></i>
              </div>
            <?php endif; ?>
            <div style="font-weight:700;font-size:.9rem;color:var(--gray-900);line-height:1.3">
              <?= h($cert['student_name']) ?></div>
          </div>

          <!-- Right: status -->
          <div style="flex:1;padding-top:.25rem">
            <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem">
              <div
                style="width:36px;height:36px;border-radius:50%;background:<?= $verified ? '#059669' : '#DC2626' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i data-feather="<?= $verified ? 'check' : 'x' ?>" style="width:18px;height:18px;color:#fff"></i>
              </div>
              <h2 style="font-size:1.3rem;color:<?= $verified ? '#065f46' : '#991b1b' ?>">
                <?= $verified ? 'Verified' : 'Not Verified' ?>
              </h2>
            </div>
            <p style="font-size:.88rem;color:<?= $verified ? '#065f46' : '#991b1b' ?>;opacity:.85">
              <?= $verified ? 'This certificate is authentic and was issued by Varendra University.' : h($mismatchReason) ?>
            </p>
          </div>
        </div>

        <div style="padding:1.75rem 2rem">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.75rem">
            <?php $details = [
              ['Certificate ID', $cert['cert_id']],
              ['Student ID', $cert['reg_no'] ?? '—'],
              ['Department', $cert['department_name'] ?? '—'],
              ['Program', $cert['program_name'] ?? '—'],
              ['Batch', $cert['batch_no'] ?? '—'],
              ['CGPA', $cert['cgpa'] ?? '—'],
              ['Graduation Year', $cert['grad_year'] ?: '—'],
              ['Issued On', date('F j, Y', strtotime($cert['issued_at']))],
              ['Status', ucfirst($cert['status'])],
            ];
            foreach ($details as [$lbl, $val]): ?>
              <div style="padding:.65rem .85rem;background:var(--gray-50);border-radius:var(--radius-sm)">
                <div
                  style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--gray-400);margin-bottom:.2rem">
                  <?= $lbl ?>
                </div>
                <div style="font-size:.85rem;font-weight:600;color:var(--gray-800)"><?= h((string) $val) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if (!empty($cert['verify_code'])): ?>
            <div
              style="padding:.65rem .85rem;background:var(--gray-50);border-radius:var(--radius-sm);margin-bottom:1.5rem">
              <div
                style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--gray-400);margin-bottom:.2rem">
                Verification Code</div>
              <div style="font-size:.8rem;font-weight:600;color:var(--gray-800);font-family:monospace;word-break:break-all">
                <?= h($cert['verify_code']) ?></div>
            </div>
          <?php endif; ?>

          <p style="font-size:.75rem;color:var(--gray-400);text-align:center">
            This page performs a free, read-only lookup against the university's certificate records. No account is
            required to verify a certificate.
          </p>
        </div>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>