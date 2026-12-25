<?php
$pageTitle = 'Certificates';
require_once __DIR__ . '/includes/admin-header.php';

$message = '';

// ── Issue a certificate ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'issue') {
  $certId = trim($_POST['cert_id'] ?? '');
  $studentId = (int) ($_POST['student_id'] ?? 0);
  $programId = (int) ($_POST['program_id'] ?? 0) ?: null;
  $gradYear = (int) ($_POST['grad_year'] ?? 0);
  $cgpa = trim($_POST['cgpa'] ?? '') !== '' ? (float) $_POST['cgpa'] : null;
  $verifyCode = trim($_POST['verify_code'] ?? '');

  $deptId = null;
  if ($studentId) {
    $studentDept = db_one("SELECT department_id FROM student_profiles WHERE user_id=?", [$studentId]);
    $deptId = $studentDept['department_id'] ?? null;
  }

  if ($certId && $studentId) {
    db_exec(
      "INSERT INTO certificates (cert_id, student_id, department_id, program_id, grad_year, cgpa, verify_code, status, issued_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'issued', ?)",
      [$certId, $studentId, $deptId, $programId, $gradYear, $cgpa, $verifyCode, $_SESSION['user_id']]
    );
    $message = "Certificate $certId issued.";
  } else {
    $message = 'Please select a student before issuing.';
  }
}

// ── Revoke a certificate ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'revoke') {
  $cid = (int) ($_POST['id'] ?? 0);
  if ($cid) {
    db_exec("UPDATE certificates SET status='revoked', revoked_at=NOW() WHERE id=?", [$cid]);
    $message = 'Certificate revoked.';
  }
}

// ── Delete a certificate ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
  $cid = (int) ($_POST['id'] ?? 0);
  if ($cid) {
    db_exec("DELETE FROM certificates WHERE id=?", [$cid]);
    $message = 'Certificate deleted.';
  }
}

// ── Next cert_id preview ─────────────────────────────────────────────────
$year = date('Y');
$countThisYear = db_one("SELECT COUNT(*) c FROM certificates WHERE cert_id LIKE ?", ["VU-$year-%"])['c'] ?? 0;
$nextCertId = sprintf('VU-%s-%05d', $year, $countThisYear + 1);

// Pull everything needed for the student-details panel + the code generator:
// program name, department name/slug, batch number, student ID, phone.
$students = db_all(
  "SELECT u.id, u.full_name, u.phone AS user_phone,
          sp.student_id AS reg_no, sp.program_id, sp.batch_no, sp.phone AS profile_phone,
          p.name AS program_name,
          d.id AS department_id, d.name AS department_name, d.slug AS department_slug
     FROM users u
     LEFT JOIN student_profiles sp ON sp.user_id = u.id
     LEFT JOIN programs p ON p.id = sp.program_id
     LEFT JOIN departments d ON d.id = sp.department_id
    WHERE u.role='student'
    ORDER BY u.full_name"
);
$programs = db_all("SELECT * FROM programs ORDER BY name");
$certificates = db_all(
  "SELECT c.*, u.full_name AS student_name, p.name AS program_name
     FROM certificates c
     JOIN users u ON u.id = c.student_id
     LEFT JOIN programs p ON p.id = c.program_id
     ORDER BY c.issued_at DESC"
);

$statusColors = ['pending' => '#9CA3AF', 'issued' => '#059669', 'revoked' => '#DC2626'];
$statusBg = ['pending' => '#F3F4F6', 'issued' => '#d1fae5', 'revoked' => '#fee2e2'];
?>

<?php if ($message): ?>
  <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 420px;gap:1.5rem;align-items:start">

  <!-- List -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">Issued Certificates (<?= count($certificates) ?>)</h3>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead>
          <tr>
            <th>Cert ID</th>
            <th>Student</th>
            <th>Program</th>
            <th>CGPA</th>
            <th>Status</th>
            <th>Issued</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($certificates as $c): ?>
            <tr>
              <td style="font-family:monospace"><?= h($c['cert_id']) ?></td>
              <td><?= h($c['student_name']) ?></td>
              <td><?= h($c['program_name'] ?? '—') ?></td>
              <td><?= h($c['cgpa'] !== null ? $c['cgpa'] : '—') ?></td>
              <td>
                <span
                  style="font-size:.7rem;font-weight:700;text-transform:uppercase;padding:.15rem .55rem;border-radius:999px;background:<?= $statusBg[$c['status']] ?>;color:<?= $statusColors[$c['status']] ?>">
                  <?= ucfirst($c['status']) ?>
                </span>
              </td>
              <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($c['issued_at'])) ?></td>
              <td style="text-align:right;white-space:nowrap">
                <?php if ($c['status'] === 'issued'): ?>
                  <form method="post" style="display:inline" onsubmit="return confirm('Revoke this certificate?');">
                    <input type="hidden" name="do" value="revoke">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-ghost" style="color:#DC2626">Revoke</button>
                  </form>
                <?php endif; ?>
                <form method="post" style="display:inline"
                  onsubmit="return confirm('Delete this certificate permanently?');">
                  <input type="hidden" name="do" value="delete">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-ghost" style="color:#DC2626">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$certificates): ?>
            <tr>
              <td colspan="6" style="text-align:center;color:var(--gray-400)">No certificates issued yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Issue form -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
    <h3 style="font-size:1rem;margin-bottom:1rem">Issue New Certificate</h3>
    <form method="post">
      <input type="hidden" name="do" value="issue">
      <div class="form-group">
        <label class="form-label">Certificate ID</label>
        <input type="text" name="cert_id" id="certIdInput" class="form-control" value="<?= h($nextCertId) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Student</label>
        <select name="student_id" id="studentSelect" class="form-control" onchange="onStudentChange()" required>
          <option value="">Select student</option>
          <?php foreach ($students as $s): ?>
            <option value="<?= $s['id'] ?>" data-name="<?= h($s['full_name']) ?>"
              data-program="<?= h($s['program_id'] ?? '') ?>" data-program-name="<?= h($s['program_name'] ?? '') ?>"
              data-dept-name="<?= h($s['department_name'] ?? '') ?>"
              data-dept-code="<?= h($s['department_slug'] ? strtoupper($s['department_slug']) : '') ?>"
              data-batch="<?= h($s['batch_no'] ?? '') ?>" data-sid="<?= h($s['reg_no'] ?? '') ?>"
              data-phone="<?= h($s['profile_phone'] ?: $s['user_phone'] ?: '') ?>">
              <?= h($s['full_name']) ?>   <?= $s['reg_no'] ? ' — ' . h($s['reg_no']) : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Student details panel — filled in by JS once a student is picked -->
      <div id="studentDetails"
        style="display:none;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);padding:.75rem .9rem;margin-bottom:1rem;font-size:.8rem;color:var(--gray-600)">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem .8rem">
          <div><strong>Student ID:</strong> <span id="detailSid">—</span></div>
          <div><strong>Batch:</strong> <span id="detailBatch">—</span></div>
          <div><strong>Department:</strong> <span id="detailDept">—</span></div>
          <div><strong>Program:</strong> <span id="detailProgram">—</span></div>
          <div style="grid-column:1 / -1"><strong>Phone:</strong> <span id="detailPhone">—</span></div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Program</label>
        <select name="program_id" id="programSelect" class="form-control" required>
          <option value="">None</option>
          <?php foreach ($programs as $p): ?>
            <option value="<?= $p['id'] ?>">
              <?= h($p['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">CGPA</label>
        <input type="number" step="0.01" min="0" max="4" name="cgpa" id="cgpaInput" class="form-control"
          oninput="updateVerifyCode()" required>
      </div>
      <div class="form-group">
        <label class="form-label">Graduation Year</label>
        <input type="number" name="grad_year" id="gradYearInput" class="form-control" value="<?= date('Y') ?>">
        <p style="font-size:.72rem;color:var(--gray-400);margin-top:.3rem">Defaults to the current year — change it if
          issuing for a different graduating year.</p>
      </div>
      <div class="form-group">
        <label class="form-label">Verification Code</label>
        <input type="text" name="verify_code" id="verifyCodeInput" class="form-control" readonly
          style="font-family:monospace;background:var(--gray-50)">
        <p style="font-size:.72rem;color:var(--gray-400);margin-top:.3rem">Auto-generated: Name + Dept + Batch + Student
          ID + CGPA + Cert ID.</p>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Issue Certificate</button>
    </form>
  </div>

</div>

<script>
  function onStudentChange() {
    const select = document.getElementById('studentSelect');
    const opt = select.selectedOptions[0];
    const panel = document.getElementById('studentDetails');

    if (!opt || !opt.value) {
      panel.style.display = 'none';
      updateVerifyCode();
      return;
    }

    // Auto-fill program (still editable afterward)
    if (opt.dataset.program) {
      document.getElementById('programSelect').value = opt.dataset.program;
    }

    // Show full student details instead of just quietly filling one field
    document.getElementById('detailSid').textContent = opt.dataset.sid || '—';
    document.getElementById('detailBatch').textContent = opt.dataset.batch || '—';
    document.getElementById('detailDept').textContent = opt.dataset.deptName || '—';
    document.getElementById('detailProgram').textContent = opt.dataset.programName || '—';
    document.getElementById('detailPhone').textContent = opt.dataset.phone || '—';
    panel.style.display = '';

    updateVerifyCode();
  }

  function updateVerifyCode() {
    const select = document.getElementById('studentSelect');
    const opt = select.selectedOptions[0];
    const codeInput = document.getElementById('verifyCodeInput');

    if (!opt || !opt.value) {
      codeInput.value = '';
      return;
    }

    const name = (opt.dataset.name || '').replace(/\([^)]*\)/g, '').replace(/\s+/g, ''); const deptCode = opt.dataset.deptCode || '';
    const batch = opt.dataset.batch || '';
    const sid = opt.dataset.sid || '';
    const cgpaRaw = document.getElementById('cgpaInput').value || '';
    const cgpa = cgpaRaw.replace('.', '');
    const certId = (document.getElementById('certIdInput').value || '').replace(/-/g, '');

    codeInput.value = `${name}${deptCode}${batch}${sid}${cgpa}${certId}`;
  }

  document.getElementById('certIdInput').addEventListener('input', updateVerifyCode);
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>