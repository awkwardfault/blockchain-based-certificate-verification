<?php
$pageTitle = 'Verify Certificate';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/cert-verify.php';

// ── What did the visitor give us? ────────────────────────────────────────
//   ?s=<certificate string>   a QR link: everything needed, no database involved
//   ?cert=<ID> or ?q=<ID>     only an ID: the database is used ONLY to fetch that ID's string
//   ?q=<text containing "|">  a pasted certificate string
$q = trim((string) ($_GET['q'] ?? ''));
$certString = (string) ($_GET['s'] ?? '');
$idGiven = trim((string) ($_GET['cert'] ?? $_POST['cert'] ?? ''));
if ($certString === '' && $q !== '') {
  if (strpos($q, '|') !== false) {
    $certString = $q;
  } else {
    $idGiven = $q;
  }
}

// Option 2 (compare with the paper): the visitor types the ID plus what else the paper says.
// The ID is used exactly like a typed ID (the database only fetches the string); the typed
// details are then compared with the data the BLOCKCHAIN confirmed.
$cmpInput = [];
$viaCompare = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cmp']) && is_array($_POST['cmp'])) {
  foreach (['cert_id', 'name', 'student_id', 'program', 'cgpa', 'grad_year', 'check_code'] as $k) {
    $cmpInput[$k] = isset($_POST['cmp'][$k]) && is_string($_POST['cmp'][$k]) ? substr($_POST['cmp'][$k], 0, 300) : '';
  }
  if ($certString === '' && $idGiven === '' && trim($cmpInput['cert_id']) !== '') {
    $idGiven = trim(substr($cmpInput['cert_id'], 0, 60));
    $viaCompare = true;
  }
}

$dbRow = null;
$notFound = false;
if ($certString === '' && $idGiven !== '') {
  $dbRow = db_one("SELECT cert_id, status, cert_hash, verify_code FROM certificates WHERE cert_id = ?", [$idGiven]);
  if ($dbRow) {
    $certString = (string) $dbRow['verify_code'];
  } else {
    $notFound = true;
  }
}

// ── The decision: certificate string + blockchain ────────────────────────
$result = $certString !== '' ? certVerifyString($certString, $dbRow) : null;
$state = $result['state'] ?? null;
$fields = $result['fields'] ?? null;
$chain = $result['chain'] ?? null;
$verified = $state === 'verified';
$dataMatches = $result['dataMatches'] ?? null;
$checkCode = $fields ? certCheckCode($certString) : '';

// Comparison: compare what the visitor typed from the PAPER with the verified data.
$cmpResult = null;
if ($verified && $cmpInput) {
  $cmpResult = certCompareFields($fields, $certString, $cmpInput);
}

$ui = [
  'verified'    => ['bg' => '#d1fae5', 'fg' => '#065f46', 'icon' => 'check',        'iconBg' => '#059669', 'title' => 'Verified'],
  'failed'      => ['bg' => '#fee2e2', 'fg' => '#991b1b', 'icon' => 'x',            'iconBg' => '#DC2626', 'title' => 'Not Verified'],
  'unavailable' => ['bg' => '#fef3c7', 'fg' => '#92400e', 'icon' => 'alert-circle', 'iconBg' => '#D97706', 'title' => 'Could Not Verify Right Now'],
][$state ?? 'failed'];

// What to call the data panel, depending on how far the data can be trusted.
if ($verified) {
  $dataLabel = BLOCKCHAIN_ENABLED ? 'Confirmed by the blockchain' : 'Matches the university record';
} elseif ($dataMatches === true) {
  $dataLabel = 'Matches the blockchain record (but see the status above)';
} else {
  $dataLabel = 'Data in this link — NOT confirmed, do not rely on it';
}

$searchValue = $idGiven !== '' ? $idGiven : ($fields['cert_id'] ?? '');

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
      <h3 style="font-size:1.05rem;margin-bottom:1rem"><span style="color:var(--gray-400);font-weight:600">Option 1 &middot;</span> Enter the Certificate ID</h3>
      <form method="get" style="display:flex;gap:.6rem">
        <input type="text" name="q" class="form-control" placeholder="e.g. VU-2026-00042" value="<?= h($searchValue) ?>"
          required style="font-family:monospace">
        <button type="submit" class="btn btn-primary" style="flex-shrink:0"><i data-feather="search"
            class="icon-xs"></i> Verify</button>
      </form>
      <p style="font-size:.78rem;color:var(--gray-400);margin-top:.6rem">The easiest way is to scan the QR code printed on
        the certificate. You can also type its ID, or paste the full certificate string.</p>
    </div>

    <?php if ($result === null): ?>
      <!-- Option 2: compare with the paper -->
      <?php $opt2 = ['cert_id' => 'Certificate ID *', 'name' => 'Student name', 'student_id' => 'Student ID',
        'program' => 'Program', 'cgpa' => 'CGPA', 'grad_year' => 'Graduation year', 'check_code' => 'Check code']; ?>
      <div
        style="background:var(--white);border-radius:var(--radius-lg);padding:2rem;border:1px solid var(--gray-200);margin-bottom:1.5rem">
        <h3 style="font-size:1.05rem;margin-bottom:.4rem"><span style="color:var(--gray-400);font-weight:600">Option 2 &middot;</span>
          Compare with the paper certificate</h3>
        <p style="font-size:.82rem;color:var(--gray-500);margin-bottom:1rem">No QR code? Type what is printed on the paper. We check the
          certificate on the blockchain, then tell you whether each detail you typed matches. Only the Certificate ID is required;
          leave out anything you don't want to check.</p>
        <form method="post" action="">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
            <?php foreach ($opt2 as $k => $lbl): ?>
              <div>
                <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)"><?= h($lbl) ?></label>
                <input type="text" name="cmp[<?= h($k) ?>]" value="<?= h($cmpInput[$k] ?? '') ?>" class="form-control"
                  maxlength="300" autocomplete="off" <?= $k === 'cert_id' ? 'required placeholder="e.g. VU-2026-00042"' : '' ?>
                  style="<?= in_array($k, ['cgpa', 'check_code', 'cert_id'], true) ? 'font-family:monospace;' : '' ?>">
              </div>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:1rem"><i data-feather="check-square" class="icon-xs"></i>
            Verify and compare</button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($notFound): ?>
      <!-- Not found -->
      <div
        style="background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--gray-200);padding:2.5rem;text-align:center">
        <div
          style="width:64px;height:64px;border-radius:50%;background:#fee2e2;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem">
          <i data-feather="x-circle" style="width:30px;height:30px;color:#DC2626"></i>
        </div>
        <h2 style="font-size:1.2rem;color:#DC2626;margin-bottom:.5rem">Certificate Not Found</h2>
        <p style="color:var(--gray-500);font-size:.9rem">No certificate matches ID <strong><?= h($idGiven) ?></strong>.
          Please check the ID and try again, or scan the QR code on the certificate itself.</p>
      </div>

    <?php elseif ($result !== null): ?>
      <!-- Result card -->
      <div
        style="background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--gray-200);overflow:hidden">

        <div style="display:flex;gap:1.75rem;padding:2rem;align-items:flex-start;background:<?= $ui['bg'] ?>">
          <!-- Left: name (taken from the certificate string; no database photo, since no hash covers it) -->
          <div style="text-align:center;flex-shrink:0;width:180px">
            <div
              style="width:96px;height:96px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;margin:0 auto .6rem;color:var(--gray-300)">
              <i data-feather="award" style="width:44px;height:44px"></i>
            </div>
            <?php if ($fields): ?>
              <div style="font-weight:700;font-size:.9rem;color:var(--gray-900);line-height:1.3">
                <?= h($fields['name']) ?></div>
            <?php endif; ?>
          </div>

          <!-- Right: status -->
          <div style="flex:1;padding-top:.25rem">
            <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem">
              <div
                style="width:36px;height:36px;border-radius:50%;background:<?= $ui['iconBg'] ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i data-feather="<?= $ui['icon'] ?>" style="width:18px;height:18px;color:#fff"></i>
              </div>
              <h2 style="font-size:1.3rem;color:<?= $ui['fg'] ?>"><?= h($ui['title']) ?></h2>
            </div>
            <p style="font-size:.88rem;color:<?= $ui['fg'] ?>;opacity:.85">
              <?php if ($verified): ?>
                <?php if (BLOCKCHAIN_ENABLED): ?>
                  This certificate is genuine. Its data matches the record registered on the blockchain by the university, and it has not been revoked.
                <?php else: ?>
                  This certificate matches the university's records. (Blockchain checks are currently switched off, so this is a records check only.)
                <?php endif; ?>
              <?php else: ?>
                <?= h($result['reason']) ?>
              <?php endif; ?>
            </p>
            <?php if ($state === 'failed' && $chain && $chain['revoked'] && $chain['revokedAt']): ?>
              <p style="font-size:.8rem;color:<?= $ui['fg'] ?>;opacity:.85;margin-top:.4rem">
                Revoked on <?= h(date('F j, Y', (int) $chain['revokedAt'])) ?>.
              </p>
            <?php endif; ?>
          </div>
        </div>

        <div style="padding:1.75rem 2rem">

          <?php if ($fields): ?>
            <div
              style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.6rem;color:<?= $verified || $dataMatches === true ? '#059669' : '#DC2626' ?>">
              <?= h($dataLabel) ?></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1rem">
              <?php $details = [
                ['Certificate ID', $fields['cert_id']],
                ['Student Name', $fields['name']],
                ['Student ID', $fields['student_id']],
                ['Department', $fields['department'] !== '' ? $fields['department'] : '—'],
                ['Program', $fields['program']],
                ['Batch', $fields['batch'] !== '' ? $fields['batch'] : '—'],
                ['CGPA', $fields['cgpa']],
                ['Graduation Year', $fields['grad_year']],
                ['Issue Date', date('F j, Y', strtotime($fields['issue_date'] . ' 12:00:00'))],
                ['Check Code', $checkCode],
              ];
              foreach ($details as [$lbl, $val]): ?>
                <div style="padding:.65rem .85rem;background:var(--gray-50);border-radius:var(--radius-sm)">
                  <div
                    style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--gray-400);margin-bottom:.2rem">
                    <?= h($lbl) ?></div>
                  <div style="font-size:.85rem;font-weight:600;color:var(--gray-800)"><?= h((string) $val) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($result['mode'] === 'blockchain' && $chain !== null): ?>
            <!-- Blockchain check -->
            <div style="padding:.85rem 1rem;background:var(--gray-50);border-radius:var(--radius-sm);margin-bottom:1rem">
              <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--gray-400);margin-bottom:.55rem">
                Blockchain Check</div>

              <?php if ($chain['available']): ?>
                <?php
                $checks = $chain['exists']
                  ? [
                    ['Registered on the blockchain', true],
                    ['Data matches the blockchain record', $dataMatches === true],
                    ['Not revoked', !$chain['revoked']],
                  ]
                  : [
                    ['Registered on the blockchain', false],
                    ['Data matches the blockchain record', null],
                    ['Not revoked', null],
                  ];
                foreach ($checks as [$label, $ok]):
                  $color = $ok === null ? 'var(--gray-300)' : ($ok ? '#059669' : '#DC2626');
                  $icon = $ok === null ? 'minus-circle' : ($ok ? 'check-circle' : 'x-circle'); ?>
                  <div style="display:flex;align-items:center;gap:.5rem;font-size:.82rem;color:var(--gray-700);padding:.2rem 0">
                    <i data-feather="<?= $icon ?>" style="width:16px;height:16px;color:<?= $color ?>;flex-shrink:0"></i>
                    <?= h($label) ?>
                  </div>
                <?php endforeach; ?>

                <div style="margin-top:.65rem;padding-top:.65rem;border-top:1px solid var(--gray-200);font-size:.72rem;color:var(--gray-500);line-height:1.6">
                  <div>Network: <strong><?= h(BLOCKCHAIN_NETWORK_NAME) ?></strong></div>
                  <?php if ($chain['exists'] && $chain['issuedAt']): ?>
                    <div>Registered: <strong><?= h(date('F j, Y g:i A', (int) $chain['issuedAt'])) ?></strong></div>
                  <?php endif; ?>
                  <?php if ($chain['exists'] && $chain['issuer']): ?>
                    <div style="font-family:monospace;word-break:break-all">Registered by wallet: <?= h($chain['issuer']) ?></div>
                  <?php endif; ?>
                  <div style="font-family:monospace;word-break:break-all">Contract: <?= h(BLOCKCHAIN_CONTRACT_ADDRESS) ?></div>
                </div>
              <?php else: ?>
                <p style="font-size:.8rem;color:var(--gray-500)">
                  The blockchain could not be reached just now, so this check was skipped.
                </p>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($verified): ?>
            <!-- Compare with the paper -->
            <?php
            $cmpLabels = ['cert_id' => 'Certificate ID', 'name' => 'Student name', 'student_id' => 'Student ID',
              'program' => 'Program', 'cgpa' => 'CGPA', 'grad_year' => 'Graduation year', 'check_code' => 'Check code'];
            $cmpFilled = $cmpResult ? array_filter($cmpResult, fn($v) => $v !== null) : [];
            if ($viaCompare) {
              unset($cmpFilled['cert_id']);   // the ID was only used to find the certificate; it proves nothing about the paper
            }
            $cmpBad = $cmpResult ? count(array_filter($cmpResult, fn($v) => $v === false)) : 0;
            ?>
            <form method="post" action="" style="padding:1rem;background:var(--gray-50);border-radius:var(--radius-sm);margin-bottom:1.5rem">
              <div style="font-size:.8rem;font-weight:700;color:var(--gray-700);margin-bottom:.25rem">Compare with the paper certificate</div>
              <p style="font-size:.75rem;color:var(--gray-500);margin-bottom:.75rem">Type what is printed on the paper you were given
                (leave out anything you don't want to check). The page tells you whether each item matches the verified data above.</p>
              <?php if ($cmpResult !== null): ?>
                <?php if (!$cmpFilled): ?>
                  <p style="font-size:.8rem;color:var(--gray-500);margin-bottom:.6rem">Nothing was entered to compare.</p>
                <?php elseif ($cmpBad === 0): ?>
                  <p style="font-size:.85rem;font-weight:600;color:#065f46;margin-bottom:.6rem">Everything you entered matches the verified certificate.</p>
                <?php else: ?>
                  <p style="font-size:.85rem;font-weight:600;color:#991b1b;margin-bottom:.6rem"><?= $cmpBad ?> item<?= $cmpBad > 1 ? 's' : '' ?> on the paper
                    do not match the verified certificate. Do not trust that paper.</p>
                <?php endif; ?>
              <?php endif; ?>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
                <?php foreach ($cmpLabels as $k => $lbl):
                  $res = $cmpResult[$k] ?? null; ?>
                  <div>
                    <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)">
                      <?= h($lbl) ?>
                      <?php if ($res === true): ?><span style="color:#059669"> &#10003; matches</span>
                      <?php elseif ($res === false): ?><span style="color:#DC2626"> &#10007; does not match</span><?php endif; ?>
                    </label>
                    <input type="text" name="cmp[<?= h($k) ?>]" value="<?= h($cmpInput[$k] ?? '') ?>" class="form-control"
                      maxlength="300" autocomplete="off"
                      style="<?= $res === false ? 'border-color:#DC2626;' : '' ?><?= $k === 'cgpa' || $k === 'check_code' || $k === 'cert_id' ? 'font-family:monospace;' : '' ?>">
                  </div>
                <?php endforeach; ?>
              </div>
              <button type="submit" class="btn btn-primary" style="margin-top:.8rem">Compare</button>
            </form>
          <?php endif; ?>

          <?php if ($fields && $result['hash']): ?>
            <!-- Check it yourself, without trusting this website -->
            <details style="padding:.75rem 1rem;background:var(--gray-50);border-radius:var(--radius-sm);margin-bottom:1.5rem">
              <summary style="cursor:pointer;font-size:.8rem;font-weight:600;color:var(--gray-700)">
                Check it yourself (without trusting this website)</summary>
              <div style="margin-top:.6rem;font-size:.75rem;color:var(--gray-600);line-height:1.6">
                <p style="margin-bottom:.5rem">Hash the exact text below with any SHA-256 tool, then ask the contract for this
                  certificate ID (function <code>getCertificate</code>) and compare the two hashes.</p>
                <div style="font-size:.66rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)">Certificate string</div>
                <div style="font-family:monospace;word-break:break-all;margin-bottom:.5rem"><?= h($certString) ?></div>
                <div style="font-size:.66rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)">SHA-256 of this text</div>
                <div style="font-family:monospace;word-break:break-all;margin-bottom:.5rem"><?= h($result['hash']) ?></div>
                <?php if ($chain && $chain['available'] && $chain['exists']): ?>
                  <div style="font-size:.66rem;font-weight:700;text-transform:uppercase;color:var(--gray-400)">Hash registered on the blockchain</div>
                  <div style="font-family:monospace;word-break:break-all"><?= h($chain['hash']) ?></div>
                <?php endif; ?>
              </div>
            </details>
          <?php endif; ?>

          <?php if ($verified): ?>
            <a href="<?= SITE_URL ?>/pages/certificate-pdf.php?s=<?= h(rawurlencode($certString)) ?>"
              class="btn btn-primary" style="width:100%;justify-content:center;margin-bottom:1.5rem" target="_blank">
              <i data-feather="download" class="icon-xs"></i> Download PDF
            </a>
          <?php endif; ?>

          <p style="font-size:.75rem;color:var(--gray-400);text-align:center">
            Compare the details above with the printed certificate. A genuine QR code on a different document would still
            show genuine data. This page performs a free, read-only check; no account is required.
          </p>
        </div>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
