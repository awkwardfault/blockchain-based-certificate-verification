<?php
$pageTitle = 'Track My Application';
require_once __DIR__ . '/../includes/config.php';

$result = null;
$error  = '';

// Auto-fill from GET params (linked from admission confirmation page)
$prefill_id    = (int)($_GET['app_id'] ?? 0);
$prefill_email = trim($_GET['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $app_id = (int)($_POST['app_id'] ?? 0);
    $email  = trim($_POST['email'] ?? '');

    if (!$app_id || !$email) {
        $error = 'Please enter both your Application ID and email address.';
    } else {
        $result = db_one(
            "SELECT a.*, p.name AS program_name, p.level, p.duration_years, d.name AS dept_name
             FROM admissions a
             LEFT JOIN programs p ON p.id = a.program_id
             LEFT JOIN departments d ON d.id = p.department_id
             WHERE a.id = ? AND LOWER(a.email) = LOWER(?)",
            [$app_id, $email]
        );
        if (!$result) {
            $error = 'No application found matching that ID and email. Please check your details.';
        }
    }
}

$statusSteps = ['pending','reviewing','accepted'];
$statusInfo  = [
    'pending'    => ['clock',     '#D97706','#FEF3C7','Application Received',     'Your application has been successfully submitted and is in the queue for review.'],
    'reviewing'  => ['eye',       '#4F46E5','#EEF2FF','Under Review',             'Our admissions team is currently reviewing your application and documents.'],
    'accepted'   => ['check-circle','#059669','#D1FAE5','Congratulations! Accepted','Your application has been accepted. Please check your email for next steps.'],
    'rejected'   => ['x-circle',  '#DC2626','#FEE2E2','Not Selected',             'Unfortunately your application was not successful this time. You may reapply next session.'],
    'waitlisted' => ['pause-circle','#7C3AED','#EDE9FE','Waitlisted',             'You are on the waitlist. We will contact you if a seat becomes available.'],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Track Application</span>
    </div>
    <h1>Track Your Application</h1>
    <p>Enter your Application ID and email to check your admission status.</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50);min-height:60vh">
  <div class="container" style="max-width:700px">

    <!-- Search form -->
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:2rem;border:1px solid var(--gray-200);margin-bottom:1.5rem">
      <h3 style="font-size:1.1rem;margin-bottom:1.25rem">Enter Your Details</h3>
      <?php if ($error): ?>
      <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
      <?php endif; ?>
      <form method="post" data-validate>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Application ID <span style="color:#ef4444">*</span></label>
            <input type="number" name="app_id" id="app_id_input" class="form-control" required placeholder="e.g. 12"
              value="<?= h($_POST['app_id'] ?? ($prefill_id ?: '')) ?>" style="font-size:1.1rem;font-weight:600">
            <p style="font-size:.72rem;color:var(--gray-400);margin-top:.25rem">Provided in your application confirmation.</p>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address <span style="color:#ef4444">*</span></label>
            <input type="email" name="email" id="email_input" class="form-control" required placeholder="you@email.com"
              value="<?= h($_POST['email'] ?? $prefill_email) ?>">
            <p style="font-size:.72rem;color:var(--gray-400);margin-top:.25rem">Email used during application.</p>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
          <i data-feather="search"></i> Track Application
        </button>
      </form>
      <?php if ($prefill_id && $prefill_email && !$result && !$error): ?>
      <script>
        // Auto-submit if arriving from admission confirmation with prefilled data
        document.addEventListener('DOMContentLoaded', function() {
          document.querySelector('form[data-validate]').submit();
        });
      </script>
      <?php endif; ?>
    </div>

    <?php if ($result): ?>
    <!-- ── Result card ─────────────────────────────────────────────────── -->
    <?php
    $st    = $result['status'];
    $info  = $statusInfo[$st] ?? $statusInfo['pending'];
    [$icon,$color,$bgColor,$label,$desc] = $info;
    ?>
    <div style="background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--gray-200);overflow:hidden">

      <!-- Status header -->
      <div style="background:<?= $bgColor ?>;padding:1.75rem 2rem;border-bottom:1px solid <?= $color ?>33">
        <div style="display:flex;align-items:center;gap:1rem">
          <div style="width:56px;height:56px;border-radius:50%;background:<?= $color ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i data-feather="<?= $icon ?>" style="width:26px;height:26px;color:#fff"></i>
          </div>
          <div>
            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:<?= $color ?>;margin-bottom:.2rem">Application Status</div>
            <div style="font-size:1.4rem;font-weight:800;color:<?= $color ?>;font-family:var(--font-display)"><?= h($label) ?></div>
          </div>
          <div style="margin-left:auto;text-align:right">
            <div style="font-size:.75rem;color:var(--gray-500)">Application ID</div>
            <div style="font-size:1.3rem;font-weight:800;color:var(--gray-900)">#<?= $result['id'] ?></div>
          </div>
        </div>
        <p style="margin:1rem 0 0;font-size:.9rem;color:<?= $color ?>;opacity:.9"><?= h($desc) ?></p>
      </div>

      <!-- Progress tracker (for non-rejected) -->
      <?php if (!in_array($st, ['rejected'])): ?>
      <div style="padding:1.5rem 2rem;border-bottom:1px solid var(--gray-100)">
        <div style="display:flex;align-items:center;gap:0">
          <?php
          $steps = [
            ['pending',   'Submitted',  'check'],
            ['reviewing', 'Reviewing',  'eye'],
            ['accepted',  'Decision',   'award'],
          ];
          $reached = false;
          foreach ($steps as $i => [$stepKey, $stepLabel, $stepIcon]):
            $isDone    = ($st === 'accepted' && true) || ($st === 'reviewing' && $stepKey === 'pending') || ($st === 'pending' && false);
            $isActive  = $st === $stepKey || ($st === 'waitlisted' && $stepKey === 'accepted');
            $isComplete = ($stepKey === 'pending' && in_array($st,['pending','reviewing','accepted','waitlisted'])) ||
                          ($stepKey === 'reviewing' && in_array($st,['reviewing','accepted','waitlisted'])) ||
                          ($stepKey === 'accepted' && in_array($st,['accepted']));
          ?>
          <div style="flex:1;display:flex;flex-direction:column;align-items:center;position:relative">
            <div style="width:40px;height:40px;border-radius:50%;background:<?= $isComplete ? 'var(--indigo-600)' : ($isActive ? 'var(--indigo-100)' : 'var(--gray-100)') ?>;border:2px solid <?= $isComplete ? 'var(--indigo-600)' : ($isActive ? 'var(--indigo-400)' : 'var(--gray-200)') ?>;display:flex;align-items:center;justify-content:center;z-index:1;position:relative">
              <i data-feather="<?= $stepIcon ?>" style="width:18px;height:18px;color:<?= $isComplete ? '#fff' : ($isActive ? 'var(--indigo-600)' : 'var(--gray-300)') ?>"></i>
            </div>
            <div style="font-size:.72rem;font-weight:600;color:<?= $isComplete ? 'var(--indigo-600)' : 'var(--gray-400)' ?>;margin-top:.4rem;text-align:center"><?= $stepLabel ?></div>
          </div>
          <?php if ($i < count($steps)-1): ?>
          <div style="flex:1;height:2px;background:<?= ($isComplete && in_array($steps[$i+1][0], ['reviewing','accepted']) && in_array($st,['reviewing','accepted','waitlisted'])) ? 'var(--indigo-600)' : 'var(--gray-200)' ?>;margin-bottom:1.2rem;margin-top:0"></div>
          <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Applicant details -->
      <div style="padding:1.5rem 2rem">
        <h4 style="font-size:.85rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--gray-400);margin-bottom:1rem">Application Details</h4>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
          <?php $details = [
            ['Applicant Name', h($result['first_name'] . ' ' . $result['last_name'])],
            ['Email',          h($result['email'])],
            ['Phone',          h($result['phone'] ?: '—')],
            ['Program Applied', h($result['program_name'] ?: '—')],
            ['Department',     h($result['dept_name'] ?: '—')],
            ['Level',          h(ucfirst($result['level'] ?: '—'))],
            ['SSC GPA',        h($result['ssc_result'] ?: '—')],
            ['HSC GPA',        h($result['hsc_result'] ?: '—')],
            ['Applied On',     date('F j, Y g:i A', strtotime($result['applied_at']))],
            ['Last Updated',   date('F j, Y', strtotime($result['applied_at']))],
          ]; foreach ($details as [$lbl,$val]): ?>
          <div style="padding:.65rem .85rem;background:var(--gray-50);border-radius:var(--radius-sm)">
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--gray-400);margin-bottom:.2rem"><?= $lbl ?></div>
            <div style="font-size:.875rem;color:var(--gray-800);font-weight:500"><?= $val ?></div>
          </div>
          <?php endforeach; ?>
        </div>

        <?php if ($st === 'accepted'): ?>
        <div style="margin-top:1.25rem;padding:1.25rem;background:var(--teal-100);border-radius:var(--radius-md);border:1px solid var(--teal-500)">
          <div style="font-weight:700;color:var(--teal-700);margin-bottom:.35rem">🎉 Next Steps for Accepted Students</div>
          <ul style="font-size:.875rem;color:var(--teal-700);padding-left:1.25rem">
            <li style="margin-bottom:.3rem">Check your email for the official acceptance letter</li>
            <li style="margin-bottom:.3rem">Pay the admission confirmation fee within 7 days</li>
            <li style="margin-bottom:.3rem">Submit original documents to the Admission Office</li>
            <li>Collect your Student ID on orientation day</li>
          </ul>
        </div>
        <?php endif; ?>

        <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid var(--gray-100);display:flex;gap:.75rem;flex-wrap:wrap">
          <a href="<?= SITE_URL ?>/pages/contact.php" class="btn btn-ghost btn-sm"><i data-feather="mail" class="icon-xs"></i> Contact Admissions</a>
          <a href="track-application.php" class="btn btn-ghost btn-sm"><i data-feather="refresh-cw" class="icon-xs"></i> Check Again</a>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Info box -->
    <?php if (!$result): ?>
    <div style="background:var(--indigo-50);border-radius:var(--radius-md);padding:1.5rem;border:1px solid var(--indigo-100)">
      <h4 style="font-size:.9rem;color:var(--indigo-800);margin-bottom:.75rem"><i data-feather="info" style="width:16px;height:16px;vertical-align:middle"></i> How to find your Application ID?</h4>
      <ul style="font-size:.875rem;color:var(--indigo-700);padding-left:1.25rem">
        <li style="margin-bottom:.3rem">Check the confirmation page shown after submitting your application</li>
        <li style="margin-bottom:.3rem">Look for an email from <?= SITE_EMAIL ?> with your application reference number</li>
        <li>Contact our admissions office: <?= SITE_PHONE ?></li>
      </ul>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
