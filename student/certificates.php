<?php
$pageTitle = 'My Certificates';
require_once __DIR__ . '/includes/student-header.php';
require_once __DIR__ . '/../includes/cert-string.php';

// Only this student's own certificates, and only once they are issued (or later revoked).
$rows = db_all(
  "SELECT c.cert_id, c.status, c.issued_at, c.revoked_at, c.verify_code
     FROM certificates c
    WHERE c.student_id = ? AND c.status IN ('issued', 'revoked')
    ORDER BY c.issued_at DESC",
  [$_SESSION['user_id']]
);
?>

<?php if (!$rows): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:2.5rem;text-align:center">
    <div style="width:64px;height:64px;border-radius:50%;background:var(--indigo-50);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:var(--indigo-600)">
      <i data-feather="award" style="width:28px;height:28px"></i>
    </div>
    <h3 style="font-size:1.05rem;margin-bottom:.4rem">No certificates yet</h3>
    <p style="color:var(--gray-500);font-size:.9rem;max-width:460px;margin:0 auto">
      Your certificate will appear here once the university has issued it. If you think it should already be here,
      please contact the Registrar's office.</p>
  </div>
<?php else: ?>
  <div style="display:grid;gap:1rem;max-width:900px">
    <?php foreach ($rows as $c):
      $f = certStringParse((string) $c['verify_code']);
      $revoked = $c['status'] === 'revoked';
      $verifyUrl = $f ? SITE_URL . '/pages/verify.php?s=' . rawurlencode($c['verify_code']) : '';
      $pdfUrl = $f ? SITE_URL . '/pages/certificate-pdf.php?s=' . rawurlencode($c['verify_code']) : '';
      ?>
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid <?= $revoked ? '#fecaca' : 'var(--gray-200)' ?>;padding:1.5rem">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.75rem;align-items:flex-start;margin-bottom:1rem">
          <div>
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)">Certificate of Graduation</div>
            <h3 style="font-size:1.1rem;margin-top:.2rem"><?= h($f['program'] ?? 'Certificate ' . $c['cert_id']) ?></h3>
          </div>
          <span style="font-size:.72rem;font-weight:700;text-transform:uppercase;padding:.2rem .7rem;border-radius:999px;<?= $revoked ? 'background:#fee2e2;color:#991b1b' : 'background:#d1fae5;color:#065f46' ?>">
            <?= $revoked ? 'Revoked' : 'Issued' ?></span>
        </div>

        <?php if ($revoked): ?>
          <div style="background:#fef2f2;color:#991b1b;border-radius:var(--radius-sm);padding:.65rem .85rem;font-size:.82rem;margin-bottom:1rem">
            This certificate has been revoked by the university and will not verify. Please contact the Registrar's office.
          </div>
        <?php endif; ?>

        <?php if ($f): ?>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.6rem;margin-bottom:1.1rem">
            <?php foreach ([
              ['Certificate ID', $f['cert_id']],
              ['Department', $f['department'] !== '' ? $f['department'] : '—'],
              ['CGPA', $f['cgpa']],
              ['Graduation year', $f['grad_year']],
              ['Issued on', date('F j, Y', strtotime($f['issue_date'] . ' 12:00:00'))],
              ['Check code', certCheckCode($c['verify_code'])],
            ] as [$lbl, $val]): ?>
              <div style="padding:.55rem .75rem;background:var(--gray-50);border-radius:var(--radius-sm)">
                <div style="font-size:.64rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)"><?= h($lbl) ?></div>
                <div style="font-size:.85rem;font-weight:600;color:var(--gray-800);word-break:break-word"><?= h((string) $val) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:.5rem">
            <?php if (!$revoked): ?>
              <a href="<?= h($pdfUrl) ?>" target="_blank" class="btn btn-primary btn-sm"><i data-feather="download" class="icon-xs"></i> Download PDF</a>
            <?php endif; ?>
            <a href="<?= h($verifyUrl) ?>" target="_blank" class="btn btn-ghost btn-sm"><i data-feather="shield" class="icon-xs"></i> Verify online</a>
            <button type="button" class="btn btn-ghost btn-sm js-copy" data-link="<?= h($verifyUrl) ?>">
              <i data-feather="link" class="icon-xs"></i> Copy verification link</button>
          </div>
        <?php else: ?>
          <p style="font-size:.85rem;color:var(--gray-500)">
            This certificate was issued in an older format and can't be shown here. Please contact the Registrar's office to have it re-issued.
            Certificate ID: <strong><?= h($c['cert_id']) ?></strong></p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <p style="font-size:.78rem;color:var(--gray-400);margin-top:1rem;max-width:900px">
    Employers can check your certificate by scanning the QR code on it, or by opening the verification link above.
    The link contains your certificate details, so share it only with people you want to see them.
  </p>

  <script>
    document.querySelectorAll('.js-copy').forEach(function (b) {
      b.addEventListener('click', function () {
        var link = b.dataset.link;
        var done = function () { var t = b.textContent; b.textContent = 'Copied!'; setTimeout(function () { b.innerHTML = '<i data-feather="link" class="icon-xs"></i> Copy verification link'; feather.replace({ width: 16, height: 16 }); }, 1500); };
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(link).then(done); }
        else { var i = document.createElement('input'); i.value = link; document.body.appendChild(i); i.select(); document.execCommand('copy'); i.remove(); done(); }
      });
    });
  </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/student-footer.php'; ?>
