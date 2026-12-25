<?php
$pageTitle = 'Certificates';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/cert-hash.php';
require_once __DIR__ . '/../includes/blockchain-chain.php';
require_once __DIR__ . '/../includes/cert-string.php';
require_once __DIR__ . '/../includes/audit.php';

$message = '';
$autoAnchor = null;   // set after a successful save, so the page starts the MetaMask step by itself

// ── Issue a certificate ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'issue') {
  $certId = trim($_POST['cert_id'] ?? '');
  $studentId = (int) ($_POST['student_id'] ?? 0);
  $programId = (int) ($_POST['program_id'] ?? 0) ?: null;
  $gradYear = (int) ($_POST['grad_year'] ?? 0);
  $cgpa = trim($_POST['cgpa'] ?? '') !== '' ? (float) $_POST['cgpa'] : null;
  // (Any "verification code" sent by the browser is ignored: the server builds the certificate string itself.)
  $verifyCode = '';

  $deptId = null;
  if ($studentId) {
    $studentDept = db_one("SELECT department_id FROM student_profiles WHERE user_id=?", [$studentId]);
    $deptId = $studentDept['department_id'] ?? null;
  }

  if ($certId && $studentId) {
    $existing = db_one("SELECT id FROM certificates WHERE cert_id = ?", [$certId]);
    if ($existing) {
      $message = "Certificate ID $certId is already in use — please use a different ID.";
    } else {
      // The server builds the certificate string itself, from the stored records - nothing the
      // browser sends is trusted for it. This one string is what gets hashed, registered on the
      // blockchain, put in the QR code, and printed on the PDF.
      $student = db_one(
        "SELECT u.full_name, sp.student_id AS reg_no, sp.batch_no, sp.program_id AS profile_program_id, sp.department_id AS profile_dept_id,
                d.name AS department_name
           FROM users u
           LEFT JOIN student_profiles sp ON sp.user_id = u.id
           LEFT JOIN departments d ON d.id = sp.department_id
          WHERE u.id = ? AND u.role = 'student'",
        [$studentId]
      );
      if (!$programId && !empty($student['profile_program_id'])) {
        $programId = (int) $student['profile_program_id'];
      }
      $programRow = $programId ? db_one("SELECT name, department_id FROM programs WHERE id = ?", [$programId]) : null;

      // Checks before anything is saved or registered on the blockchain.
      $issueError = '';
      if ($student) {
        $studentDeptId = (int) ($student['profile_dept_id'] ?? 0);
        if (!$programRow) {
          $issueError = 'This student has no program on their profile.';
        } elseif (!$studentDeptId) {
          $issueError = 'This student has no department on their profile.';
        } elseif ((int) $programRow['department_id'] !== $studentDeptId) {
          $issueError = 'The program "' . $programRow['name'] . '" does not belong to the student\'s department ('
            . ($student['department_name'] ?? '?') . '). Fix the student\'s profile first.';
        } else {
          $dup = db_one(
            "SELECT cert_id, status FROM certificates WHERE student_id = ? AND program_id = ? AND status IN ('pending','issued') LIMIT 1",
            [$studentId, $programId]
          );
          if ($dup) {
            $issueError = 'This student already has certificate ' . $dup['cert_id'] . ' (' . $dup['status']
              . ') for this program. Revoke or delete it first if it needs to be re-issued.';
          }
        }
      }

      $issueStamp = date('Y-m-d H:i:s');
      $built = $issueError !== ''
        ? ['ok' => false, 'error' => $issueError]
        : ($student
        ? certStringBuild([
          'cert_id' => $certId,
          'name' => $student['full_name'],
          'department' => $student['department_name'] ?? '',
          'program' => $programRow['name'] ?? '',
          'batch' => $student['batch_no'] ?? '',
          'student_id' => $student['reg_no'] ?? '',
          'cgpa' => $cgpa,
          'grad_year' => $gradYear,
          'issue_date' => substr($issueStamp, 0, 10),
        ])
        : ['ok' => false, 'error' => 'Student not found.']);

      $verifyCode = $built['ok'] ? $built['string'] : '';
      // SHA-256 of that exact string, stored alongside it.
      $certHash = $built['ok'] ? computeCertHash($verifyCode) : '';

      // With the blockchain on, a new certificate starts as 'pending' and only becomes
      // 'issued' once it has really been registered on the chain (see anchor-certificate.php).
      $initialStatus = BLOCKCHAIN_ENABLED ? 'pending' : 'issued';

      $result = !$built['ok'] ? false : db_exec(
        "INSERT INTO certificates (cert_id, student_id, department_id, program_id, grad_year, cgpa, verify_code, cert_hash, status, issued_by, issued_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$certId, $studentId, $deptId, $programId, $gradYear, $cgpa, $verifyCode, $certHash, $initialStatus, $_SESSION['user_id'], $issueStamp]
      );

      if ($result !== false) {
        auditLog('created', $certId, 'Student ' . ($student['full_name'] ?? '?') . ' (' . ($student['reg_no'] ?? '?') . '), CGPA '
          . ($cgpa !== null ? number_format($cgpa, 2) : '-') . ', status ' . $initialStatus);
      } elseif (!$built['ok']) {
        auditLog('issue_refused', $certId, (string) $built['error']);
      }

      if ($result === false) {
        $message = $built['ok']
          ? 'Something went wrong while issuing the certificate. Please try again.'
          : 'Could not issue this certificate: ' . $built['error'];
      } elseif (BLOCKCHAIN_ENABLED) {
        $message = "Certificate $certId saved. Approve the transaction in MetaMask to register it on the blockchain and finish issuing it.";
        $autoAnchor = ['id' => (int) $result, 'certId' => $certId, 'hash' => $certHash];
      } else {
        $message = "Certificate $certId issued.";
      }
    }
  } else {
    $message = 'Please select a student before issuing.';
  }
}

// ── Revoke a certificate ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'revoke') {
  $cid = (int) ($_POST['id'] ?? 0);
  if ($cid) {
    $row = db_one("SELECT cert_id FROM certificates WHERE id=?", [$cid]);
    db_exec("UPDATE certificates SET status='revoked', revoked_at=NOW() WHERE id=?", [$cid]);
    auditLog('revoked_db', $row['cert_id'] ?? null, 'Revoked in the database only (this certificate has no blockchain record).');
    $message = 'Certificate revoked.';
  }
}

// ── Delete a certificate ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
  $cid = (int) ($_POST['id'] ?? 0);
  if ($cid) {
    $row = db_one("SELECT cert_id, status, tx_hash FROM certificates WHERE id=?", [$cid]);
    db_exec("DELETE FROM certificates WHERE id=?", [$cid]);
    auditLog('deleted', $row['cert_id'] ?? null, 'Deleted from the database; status was ' . ($row['status'] ?? '?')
      . (!empty($row['tx_hash']) ? '. The blockchain record remains.' : '.'));
    $message = 'Certificate deleted.';
  }
}

// ── Next cert_id preview ─────────────────────────────────────────────────
// Based on the highest existing numeric suffix for this year, not a row COUNT —
// COUNT breaks (and can collide with an existing cert_id) once any row for the
// year has been deleted.
$year = date('Y');
$lastCert = db_one(
  "SELECT cert_id FROM certificates WHERE cert_id LIKE ? ORDER BY CAST(SUBSTRING_INDEX(cert_id, '-', -1) AS UNSIGNED) DESC LIMIT 1",
  ["VU-$year-%"]
);
$lastNum = $lastCert ? (int) substr(strrchr($lastCert['cert_id'], '-'), 1) : 0;
$nextCertId = sprintf('VU-%s-%05d', $year, $lastNum + 1);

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
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

// Live blockchain health for the status strip (node, network, contract, owner wallet).
$chainInfo = BLOCKCHAIN_ENABLED ? chainStatus() : null;
$todayIso = date('Y-m-d');
function certShortAddr(?string $a): string
{
  return $a && strlen($a) > 12 ? substr($a, 0, 6) . '…' . substr($a, -4) : (string) $a;
}
?>

<?php if ($message): ?>
  <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>


<!-- Blockchain status strip -->
<?php if (!BLOCKCHAIN_ENABLED): ?>
  <div style="padding:.7rem 1rem;border-radius:var(--radius-md);margin-bottom:1rem;font-size:.82rem;background:#f3f4f6;color:#4b5563">
    <strong>Blockchain: switched off.</strong> Certificates are issued with a database-only check.
  </div>
<?php else:
  $nodeOk = $chainInfo['reachable'] && $chainInfo['chain_id_ok'];
  $contractOk = $chainInfo['contract_ok'];
  $allOk = $nodeOk && $contractOk && $chainInfo['owner']; ?>
  <div id="chainStrip" style="padding:.75rem 1rem;border-radius:var(--radius-md);margin-bottom:1rem;font-size:.82rem;border:1px solid <?= $allOk ? '#a7f3d0' : '#fecaca' ?>;background:<?= $allOk ? '#ecfdf5' : '#fef2f2' ?>">
    <div style="display:flex;flex-wrap:wrap;gap:.4rem 1.6rem;align-items:center">
      <span><strong>Blockchain</strong></span>
      <span style="color:<?= $nodeOk ? '#065f46' : '#991b1b' ?>">
        <?= $nodeOk ? '&#10003;' : '&#10007;' ?> Network: <?= h($chainInfo['network_name']) ?>
        <?= $chainInfo['reachable'] ? '(chain ' . (int) $chainInfo['chain_id'] . ')' : '— not reachable' ?>
      </span>
      <span style="color:<?= $contractOk ? '#065f46' : '#991b1b' ?>">
        <?= $contractOk ? '&#10003;' : '&#10007;' ?> Contract
        <span style="font-family:monospace" title="<?= h($chainInfo['contract_address']) ?>"><?= h(certShortAddr($chainInfo['contract_address'])) ?></span>
        <?= $contractOk ? '' : '— not found' ?>
      </span>
      <?php if ($chainInfo['owner']): ?>
        <span style="color:#374151">Owner wallet
          <span style="font-family:monospace" title="<?= h($chainInfo['owner']) ?>"><?= h(certShortAddr($chainInfo['owner'])) ?></span></span>
      <?php endif; ?>
      <span id="walletStatus" style="color:#374151">MetaMask: checking…</span>
      <button type="button" id="walletConnect" class="btn btn-sm btn-ghost" style="display:none">Connect MetaMask</button>
    </div>
    <?php foreach ($chainInfo['errors'] as $err): ?>
      <div style="margin-top:.4rem;color:#991b1b"><?= h($err) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Progress / result of the MetaMask step (filled in by JavaScript) -->
<div id="chainBanner" style="display:none;padding:.85rem 1.1rem;border-radius:var(--radius-md);margin-bottom:1rem;font-size:.9rem;font-weight:600;word-break:break-word"></div>

<style>
  /* One column: the issue form on top, the list of certificates below it. */
  .cert-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; align-items: start; }
  .cert-layout > * { min-width: 0; }
  .cert-layout > :nth-child(2) { order: -1; }
  .issue-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 1.25rem; align-items: start; }
  @media (max-width: 800px) { .issue-grid { grid-template-columns: 1fr; } }
  .cert-layout .cert-table-wrap { overflow-x: auto; }
  .cert-layout .cert-actions { text-align: right; min-width: 170px; }
  .cert-layout .cert-actions > * { margin: 0 0 .3rem .3rem; }
</style>
<div class="cert-layout">

  <!-- List -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">Issued Certificates (<?= count($certificates) ?>)</h3>
    </div>
    <div class="table-wrap cert-table-wrap" style="border:none;border-radius:0">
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
            <?php
            // Does this certificate still need to be registered on the blockchain?
            // (new 'pending' ones, and older 'issued' ones from before the blockchain step existed)
            $txHash = $c['tx_hash'] ?? null;
            $needsAnchor = BLOCKCHAIN_ENABLED && $c['status'] !== 'revoked' && empty($txHash);
            $chainHash = '';
            $dataChanged = false;
            if ($needsAnchor) {
              $chainHash = computeCertHash((string) ($c['verify_code'] ?? ''));
              // If the stored hash no longer matches the verification code, the data was edited
              // after issuance - we must not put that on the blockchain.
              $dataChanged = !empty($c['cert_hash']) && !hash_equals($c['cert_hash'], $chainHash);
            }
            // Certificates issued before the certificate-string format cannot be put on the chain.
            $oldFormat = $needsAnchor && certStringParse((string) ($c['verify_code'] ?? '')) === null;
            // Deleting a row cannot remove its blockchain record, so say so before it happens.
            $deleteMsg = (BLOCKCHAIN_ENABLED && !empty($txHash))
              ? 'Delete this certificate from the database? Its blockchain record cannot be removed, so this certificate ID can never be registered again.'
              : 'Delete this certificate permanently?';
            ?>
            <tr>
              <td style="font-family:monospace;white-space:nowrap"><?= h($c['cert_id']) ?></td>
              <td><?= h($c['student_name']) ?></td>
              <td><?= h($c['program_name'] ?? '—') ?></td>
              <td><?= h($c['cgpa'] !== null ? $c['cgpa'] : '—') ?></td>
              <td>
                <span
                  style="font-size:.7rem;font-weight:700;text-transform:uppercase;padding:.15rem .55rem;border-radius:999px;background:<?= $statusBg[$c['status']] ?>;color:<?= $statusColors[$c['status']] ?>">
                  <?= ucfirst($c['status']) ?>
                </span>
                <?php if (BLOCKCHAIN_ENABLED && $c['status'] !== 'revoked'): ?>
                  <div style="font-size:.66rem;margin-top:.25rem;color:<?= $txHash ? '#059669' : 'var(--gray-400)' ?>">
                    <?= $txHash ? 'On blockchain' : 'Not on blockchain' ?>
                  </div>
                <?php elseif (BLOCKCHAIN_ENABLED && !empty($c['revoke_tx_hash'])): ?>
                  <div style="font-size:.66rem;margin-top:.25rem;color:#DC2626">Revoked on blockchain</div>
                <?php endif; ?>
              </td>
              <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($c['issued_at'])) ?></td>
              <td class="cert-actions">
                <?php if ($needsAnchor && !$dataChanged && !$oldFormat): ?>
                  <button type="button" class="btn btn-sm btn-ghost js-anchor" style="color:#4F46E5"
                    data-id="<?= (int) $c['id'] ?>" data-cert="<?= h($c['cert_id']) ?>" data-hash="<?= h($chainHash) ?>">
                    Register on blockchain
                  </button>
                <?php elseif ($oldFormat): ?>
                  <span style="font-size:.72rem;color:#92400e;font-weight:600"
                    title="This certificate was issued before the certificate-string format. Delete it and issue it again.">Old format: re-issue</span>
                <?php elseif ($needsAnchor && $dataChanged): ?>
                  <span style="font-size:.72rem;color:#DC2626;font-weight:600"
                    title="The stored hash no longer matches this certificate's verification code.">Data changed</span>
                <?php endif; ?>
                <?php if ($c['status'] === 'issued'): ?>
                  <a href="certificate-pdf.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-ghost" target="_blank">PDF</a>
                  <?php if (BLOCKCHAIN_ENABLED && !empty($txHash)): ?>
                    <!-- On the blockchain: revoking has to happen there too, through MetaMask. -->
                    <button type="button" class="btn btn-sm btn-ghost js-revoke" style="color:#DC2626"
                      data-id="<?= (int) $c['id'] ?>" data-cert="<?= h($c['cert_id']) ?>">Revoke</button>
                  <?php else: ?>
                    <form method="post" style="display:inline" onsubmit="return confirm('Revoke this certificate?');">
                      <input type="hidden" name="do" value="revoke">
                      <input type="hidden" name="id" value="<?= $c['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-ghost" style="color:#DC2626">Revoke</button>
                    </form>
                  <?php endif; ?>
                <?php endif; ?>
                <form method="post" style="display:inline"
                  onsubmit="return confirm(<?= h(json_encode($deleteMsg)) ?>);">
                  <input type="hidden" name="do" value="delete">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-ghost" style="color:#DC2626">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$certificates): ?>
            <tr>
              <td colspan="7" style="text-align:center;color:var(--gray-400)">No certificates issued yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Issue form -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
    <h3 style="font-size:1rem;margin-bottom:1rem">Issue New Certificate</h3>
    <form method="post" onsubmit="return validateIssueForm()">
      <input type="hidden" name="do" value="issue">
      <div class="issue-grid">
      <div class="form-group">
        <label class="form-label">Certificate ID</label>
        <input type="text" name="cert_id" id="certIdInput" class="form-control" value="<?= h($nextCertId) ?>" required>
      </div>
      <div class="form-group" style="position:relative">
        <label class="form-label">Student</label>
        <input type="text" id="studentSearch" class="form-control" autocomplete="off"
          placeholder="Search by student ID or name…" oninput="filterStudents()" onfocus="filterStudents()">
        <input type="hidden" name="student_id" id="studentIdInput" required>

        <!-- Hidden data source for JS filtering — not rendered -->
        <div id="studentData" style="display:none">
          <?php foreach ($students as $s): ?>
            <div data-id="<?= $s['id'] ?>" data-name="<?= h($s['full_name']) ?>"
              data-program="<?= h($s['program_id'] ?? '') ?>" data-program-name="<?= h($s['program_name'] ?? '') ?>"
              data-dept-name="<?= h($s['department_name'] ?? '') ?>"
              data-dept-code="<?= h($s['department_slug'] ? strtoupper($s['department_slug']) : '') ?>"
              data-batch="<?= h($s['batch_no'] ?? '') ?>" data-sid="<?= h($s['reg_no'] ?? '') ?>"
              data-phone="<?= h($s['profile_phone'] ?: $s['user_phone'] ?: '') ?>"></div>
          <?php endforeach; ?>
        </div>

        <div id="studentResults"
          style="display:none;position:absolute;z-index:20;top:100%;left:0;right:0;max-height:260px;overflow-y:auto;background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-sm);box-shadow:var(--shadow-md);margin-top:.25rem">
        </div>
      </div>

      <!-- Student details panel — filled in by JS once a student is picked -->
      <div id="studentDetails"
        style="display:none;grid-column:1 / -1;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);padding:.75rem .9rem;margin-bottom:1rem;font-size:.8rem;color:var(--gray-600)">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem .8rem">
          <div><strong>Student ID:</strong> <span id="detailSid">—</span></div>
          <div><strong>Batch:</strong> <span id="detailBatch">—</span></div>
          <div><strong>Department:</strong> <span id="detailDept">—</span></div>
          <div><strong>Program:</strong> <span id="detailProgram">—</span></div>
          <div style="grid-column:1 / -1"><strong>Phone:</strong> <span id="detailPhone">—</span></div>
        </div>
      </div>

      <input type="hidden" name="program_id" id="programSelect" value="">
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
      </div><!-- /issue-grid -->

      <!-- Live preview: the exact record that will be registered -->
      <div id="issuePreview" style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);padding:1rem;margin-bottom:1rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem;gap:1rem">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--gray-500)">
            Preview &mdash; exactly what will be registered</div>
          <div id="previewState" style="font-size:.75rem;font-weight:700"></div>
        </div>
        <div id="previewBody" style="font-size:.82rem;color:var(--gray-500)">
          Pick a student and enter a CGPA to see the record.</div>
      </div>
      <p style="font-size:.74rem;color:var(--gray-500);margin-bottom:1rem;line-height:1.5">
        When you save, the system builds one certificate string (ID, name, department, program, batch, student ID,
        CGPA, graduation year and today's date). Its SHA-256 hash is registered on the blockchain, and the same
        string goes in the QR code and on the PDF.
      </p>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;text-align:center">Issue Certificate</button>
      <?php if (BLOCKCHAIN_ENABLED): ?>
        <p style="font-size:.72rem;color:var(--gray-400);margin-top:.6rem;text-align:center">
          After saving, MetaMask will ask you to approve registering the certificate on the blockchain.
        </p>
      <?php endif; ?>
    </form>
  </div>

</div>

<script>
  // Build a plain JS array from the hidden data source once, up front.
  const allStudents = Array.from(document.querySelectorAll('#studentData > div')).map(el => ({
    id: el.dataset.id,
    name: el.dataset.name || '',
    program: el.dataset.program || '',
    programName: el.dataset.programName || '',
    deptName: el.dataset.deptName || '',
    deptCode: el.dataset.deptCode || '',
    batch: el.dataset.batch || '',
    sid: el.dataset.sid || '',
    phone: el.dataset.phone || '',
  }));

  let selectedStudent = null;

  function filterStudents() {
    const box = document.getElementById('studentResults');
    const q = document.getElementById('studentSearch').value.trim().toLowerCase();

    // If the field no longer matches the selected student, clear the selection.
    if (selectedStudent && !document.getElementById('studentSearch').value.includes(selectedStudent.name)) {
      clearStudentSelection();
    }

    if (!q) { box.style.display = 'none'; box.innerHTML = ''; return; }

    const matches = allStudents.filter(s =>
      s.sid.toLowerCase().includes(q) || s.name.toLowerCase().includes(q)
    ).slice(0, 25);

    if (!matches.length) {
      box.innerHTML = '<div style="padding:.65rem .85rem;font-size:.82rem;color:var(--gray-400)">No matching students</div>';
      box.style.display = '';
      return;
    }

    box.innerHTML = matches.map((s, i) => `
      <div class="student-result-item" data-idx="${allStudents.indexOf(s)}"
        style="padding:.55rem .85rem;font-size:.85rem;cursor:pointer;border-bottom:1px solid var(--gray-100)"
        onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
        <div style="font-weight:600;color:var(--gray-800)">${escapeHtml(s.name)}</div>
        <div style="font-size:.75rem;color:var(--gray-400)">${escapeHtml(s.sid || '—')}${s.deptName ? ' · ' + escapeHtml(s.deptName) : ''}</div>
      </div>
    `).join('');
    box.style.display = '';

    box.querySelectorAll('.student-result-item').forEach(item => {
      item.addEventListener('click', () => selectStudent(allStudents[parseInt(item.dataset.idx, 10)]));
    });
  }

  function escapeHtml(s) {
    return s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function selectStudent(s) {
    selectedStudent = s;
    document.getElementById('studentIdInput').value = s.id;
    document.getElementById('studentSearch').value = s.sid ? `${s.name} — ${s.sid}` : s.name;
    document.getElementById('studentResults').style.display = 'none';

    if (s.program) document.getElementById('programSelect').value = s.program;

    document.getElementById('detailSid').textContent = s.sid || '—';
    document.getElementById('detailBatch').textContent = s.batch || '—';
    document.getElementById('detailDept').textContent = s.deptName || '—';
    document.getElementById('detailProgram').textContent = s.programName || '—';
    document.getElementById('detailPhone').textContent = s.phone || '—';
    document.getElementById('studentDetails').style.display = '';

    updateVerifyCode();
  }

  function clearStudentSelection() {
    selectedStudent = null;
    document.getElementById('studentIdInput').value = '';
    document.getElementById('studentDetails').style.display = 'none';
    updateVerifyCode();
  }

  // Close the results dropdown when clicking elsewhere.
  document.addEventListener('click', (e) => {
    if (!e.target.closest('#studentSearch') && !e.target.closest('#studentResults')) {
      document.getElementById('studentResults').style.display = 'none';
    }
  });

  // ── Live preview: builds the same certificate string the server will build ───────────
  const PREVIEW_DATE = <?= json_encode($todayIso) ?>;
  const previewEnc = new TextEncoder();

  function pvClean(v) {                       // trim, one Unicode form, collapse spaces; null if control chars
    v = String(v == null ? '' : v).trim();
    if (/[\x00-\x1F\x7F]/.test(v)) return null;
    return v.normalize('NFC').replace(/ {2,}/g, ' ');
  }
  function pvEsc(v) { return v.replace(/\\/g, '\\\\').replace(/\|/g, '\\|'); }

  async function pvSha256Hex(text) {
    if (!window.crypto || !crypto.subtle) return null;
    const buf = await crypto.subtle.digest('SHA-256', previewEnc.encode(text));
    return Array.from(new Uint8Array(buf)).map(b => b.toString(16).padStart(2, '0')).join('');
  }

  let previewToken = 0;
  async function updatePreview() {
    const token = ++previewToken;
    const body = document.getElementById('previewBody');
    const state = document.getElementById('previewState');
    if (!selectedStudent) {
      state.textContent = '';
      body.style.color = 'var(--gray-500)';
      body.textContent = 'Pick a student and enter a CGPA to see the record.';
      return;
    }
    const problems = [];
    const cleaned = {};
    const parts = [
      ['cert_id', 'Certificate ID', document.getElementById('certIdInput').value],
      ['name', 'Student name', selectedStudent.name],
      ['department', 'Department', selectedStudent.deptName],
      ['program', 'Program', selectedStudent.programName],
      ['batch', 'Batch', selectedStudent.batch],
      ['student_id', 'Student ID', selectedStudent.sid],
    ];
    parts.forEach(([k, label, raw]) => {
      const c = pvClean(raw);
      if (c === null) problems.push(label + ' contains invalid characters.');
      cleaned[k] = c === null ? '' : c;
    });
    [['cert_id', 'Certificate ID'], ['name', 'Student name'], ['program', 'Program (set it on the student profile)'],
     ['student_id', 'Student ID']].forEach(([k, label]) => {
      if (!cleaned[k]) problems.push(label + ' is missing.');
    });
    if (cleaned.cert_id && previewEnc.encode(cleaned.cert_id).length > 40) problems.push('Certificate ID is too long (40 bytes max).');

    const cgpaRaw = document.getElementById('cgpaInput').value.trim();
    let cgpa = '';
    if (cgpaRaw === '' || isNaN(Number(cgpaRaw)) || Number(cgpaRaw) < 0 || Number(cgpaRaw) > 4) {
      problems.push('CGPA must be a number from 0 to 4.');
    } else {
      cgpa = Number(cgpaRaw).toFixed(2);
    }
    const year = document.getElementById('gradYearInput').value.trim();
    if (!/^\d{4}$/.test(year)) problems.push('Graduation year must be 4 digits.');

    const fields = [cleaned.cert_id, cleaned.name, cleaned.department, cleaned.program, cleaned.batch,
                    cleaned.student_id, cgpa, year, PREVIEW_DATE];
    const certString = fields.map(pvEsc).join('|');
    const labels = ['Certificate ID', 'Name', 'Department', 'Program', 'Batch', 'Student ID', 'CGPA', 'Graduation year', 'Issue date'];

    const ok = problems.length === 0;
    let hash = null;
    if (ok) hash = await pvSha256Hex(certString);
    if (token !== previewToken) return;       // a newer keystroke superseded this one

    state.style.color = ok ? '#059669' : '#DC2626';
    state.textContent = ok ? '\u2713 Ready to issue' : 'Fix before issuing';
    body.style.color = 'var(--gray-700)';

    const cell = (l, v) => `<div style="padding:.45rem .6rem;background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-sm)">
      <div style="font-size:.62rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)">${escapeHtml(l)}</div>
      <div style="font-size:.82rem;font-weight:600;color:var(--gray-800);word-break:break-word">${v ? escapeHtml(String(v)) : '<span style="color:var(--gray-300)">&mdash;</span>'}</div></div>`;
    let html = '';
    if (problems.length) {
      html += '<ul style="margin:0 0 .7rem 1.1rem;padding:0;color:#b91c1c;font-size:.8rem">' +
        problems.map(p => '<li>' + escapeHtml(p) + '</li>').join('') + '</ul>';
    }
    html += '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-bottom:.8rem">' +
      fields.map((v, i) => cell(labels[i], v)).join('') + '</div>';
    const sepHtml = fields.map(v => escapeHtml(pvEsc(v))).join('<span style="color:#4F46E5;font-weight:700">|</span>');
    html += `<div style="font-size:.62rem;font-weight:700;text-transform:uppercase;color:var(--gray-400);margin-bottom:.2rem">Certificate string (hashed, registered on the blockchain, and put in the QR code)</div>
      <div style="font-family:monospace;font-size:.78rem;word-break:break-all;padding:.5rem .6rem;background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-sm);margin-bottom:.6rem">${sepHtml}</div>`;
    if (ok) {
      if (hash) {
        const code = hash.slice(0, 12).toUpperCase().match(/.{4}/g).join('-');
        html += `<div style="display:flex;flex-wrap:wrap;gap:.4rem 1.5rem;font-size:.75rem">
          <div><span style="font-weight:700;color:var(--gray-400);text-transform:uppercase;font-size:.62rem">SHA-256</span><br>
            <span style="font-family:monospace;word-break:break-all">${hash}</span></div>
          <div><span style="font-weight:700;color:var(--gray-400);text-transform:uppercase;font-size:.62rem">Check code</span><br>
            <span style="font-family:monospace;font-weight:700">${code}</span></div></div>`;
      } else {
        html += '<div style="font-size:.75rem;color:var(--gray-500)">The hash preview needs a secure page (https or localhost).</div>';
      }
    }
    html += '<div style="font-size:.7rem;color:var(--gray-400);margin-top:.6rem">This is a preview. The server builds the final string when you press Issue, using the date at that moment.</div>';
    body.innerHTML = html;
  }

  // The certificate string is built by the server when the certificate is saved;
  // this just refreshes the preview of it.
  function updateVerifyCode() { updatePreview(); }
  document.getElementById('gradYearInput').addEventListener('input', updateVerifyCode);
  document.getElementById('cgpaInput').addEventListener('input', updateVerifyCode);

  document.getElementById('certIdInput').addEventListener('input', updateVerifyCode);

  function validateIssueForm() {
    if (!document.getElementById('studentIdInput').value) {
      alert('Please search for and select a student before issuing.');
      document.getElementById('studentSearch').focus();
      return false;
    }
    return true;
  }
</script>

<?php if (BLOCKCHAIN_ENABLED): ?>
  <!-- Registering certificates on the blockchain, through MetaMask -->
  <script src="<?= h(SITE_URL) ?>/assets/js/blockchain-admin.js"></script>
  <script>
    const chainCfg = <?= json_encode([
      'chainId' => (int) BLOCKCHAIN_CHAIN_ID,
      'chainIdHex' => '0x' . dechex((int) BLOCKCHAIN_CHAIN_ID),
      'networkName' => BLOCKCHAIN_NETWORK_NAME,
      'rpcUrl' => BLOCKCHAIN_RPC_URL,
      'currencySymbol' => BLOCKCHAIN_CURRENCY_SYMBOL,
      'contract' => BLOCKCHAIN_CONTRACT_ADDRESS,
      'anchorUrl' => 'anchor-certificate.php',
      'revokeUrl' => 'revoke-certificate.php',
    ], $jsonFlags) ?>;

    // ── Wallet strip: is MetaMask connected, on the right network, and the contract owner? ──
    (function () {
      const el = document.getElementById('walletStatus');
      const btn = document.getElementById('walletConnect');
      if (!el) return;
      const owner = <?= json_encode(strtolower((string) ($chainInfo['owner'] ?? ''))) ?>;
      const eth = window.ethereum;
      const short = a => a.slice(0, 6) + '\u2026' + a.slice(-4);
      function paint(color, text, showBtn) {
        el.style.color = color; el.textContent = text; btn.style.display = showBtn ? '' : 'none';
      }
      async function refresh() {
        if (!eth) { paint('#991b1b', 'MetaMask: not detected in this browser', false); return; }
        try {
          const accounts = await eth.request({ method: 'eth_accounts' });
          if (!accounts.length) { paint('#92400e', 'MetaMask: not connected', true); return; }
          const acct = accounts[0].toLowerCase();
          const chain = parseInt(await eth.request({ method: 'eth_chainId' }), 16);
          let text = 'MetaMask: ' + short(acct);
          let color = '#065f46';
          if (owner && acct !== owner) { text += ' \u2014 NOT the contract owner (registering will fail)'; color = '#991b1b'; }
          else if (owner) { text += ' \u2014 contract owner \u2713'; }
          if (chain !== chainCfg.chainId) { text += ' \u2014 on a different network (it will offer to switch)'; if (color === '#065f46') color = '#92400e'; }
          paint(color, text, false);
        } catch (e) { paint('#92400e', 'MetaMask: could not be checked', true); }
      }
      btn.addEventListener('click', async () => {
        try { await eth.request({ method: 'eth_requestAccounts' }); } catch (e) { /* user said no */ }
        refresh();
      });
      if (eth && eth.on) { eth.on('accountsChanged', refresh); eth.on('chainChanged', refresh); }
      refresh();
    })();

    const chainBanner = document.getElementById('chainBanner');
    const bannerColors = { info: ['#dbeafe', '#1e40af'], ok: ['#d1fae5', '#065f46'], error: ['#fee2e2', '#991b1b'] };

    function showBanner(kind, text) {
      chainBanner.style.display = '';
      chainBanner.style.background = bannerColors[kind][0];
      chainBanner.style.color = bannerColors[kind][1];
      chainBanner.textContent = text;
    }

    function setAnchorButtonsDisabled(disabled) {
      document.querySelectorAll('.js-anchor, .js-revoke').forEach(b => { b.disabled = disabled; });
    }

    let anchoring = false;
    async function startAnchor(item) {
      if (anchoring) return;
      anchoring = true;
      setAnchorButtonsDisabled(true);
      try {
        await BlockchainAdmin.anchorCertificate(chainCfg, item.id, item.certId, item.hash, t => showBanner('info', t));
        showBanner('ok', 'Certificate ' + item.certId + ' is registered on the blockchain and issued. Refreshing…');
        setTimeout(() => { window.location.href = 'certificates.php'; }, 1500);
      } catch (err) {
        showBanner('error', BlockchainAdmin.friendlyError(err) +
          ' — The certificate is not on the blockchain yet. Use "Register on blockchain" in the list to try again.');
        anchoring = false;
        setAnchorButtonsDisabled(false);
      }
    }

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-anchor');
      if (!btn) return;
      startAnchor({ id: btn.dataset.id, certId: btn.dataset.cert, hash: btn.dataset.hash });
    });

    async function startRevoke(item) {
      if (anchoring) return;
      if (!confirm('Revoke certificate ' + item.certId + '?\n\nThis is recorded permanently on the blockchain and cannot be undone.')) return;
      anchoring = true;
      setAnchorButtonsDisabled(true);
      try {
        await BlockchainAdmin.revokeCertificate(chainCfg, item.id, item.certId, t => showBanner('info', t));
        showBanner('ok', 'Certificate ' + item.certId + ' is revoked on the blockchain. Refreshing…');
        setTimeout(() => { window.location.href = 'certificates.php'; }, 1500);
      } catch (err) {
        showBanner('error', BlockchainAdmin.friendlyError(err) +
          ' — If the certificate still shows as Issued in the list, use "Revoke" to try again.');
        anchoring = false;
        setAnchorButtonsDisabled(false);
      }
    }

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-revoke');
      if (!btn) return;
      startRevoke({ id: btn.dataset.id, certId: btn.dataset.cert });
    });

    <?php if ($autoAnchor): ?>
      // A certificate was just saved: start the MetaMask step straight away.
      window.addEventListener('load', () => startAnchor(<?= json_encode($autoAnchor, $jsonFlags) ?>));
    <?php endif; ?>
  </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
