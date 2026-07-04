<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/student-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$user = db_one("SELECT * FROM users WHERE id=?", [$_SESSION['user_id']]);
$profile = db_one("SELECT sp.*, d.name AS dept_name, p.name AS prog_name
    FROM student_profiles sp
    LEFT JOIN departments d ON d.id = sp.department_id
    LEFT JOIN programs p    ON p.id = sp.program_id
    WHERE sp.user_id = ?", [$_SESSION['user_id']]) ?: [];

$photoUrl = !empty($user['avatar']) ? SITE_URL . '/' . $user['avatar'] : null;
$initials = strtoupper(implode('', array_map(fn($p) => $p[0], array_slice(explode(' ', $user['full_name']), 0, 2))));
?>

<div style="display:grid;grid-template-columns:260px 1fr;gap:1.5rem;align-items:start">

  <!-- Profile card -->
  <div
    style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem;text-align:center">
    <?php if ($photoUrl): ?>
      <img src="<?= h($photoUrl) ?>" alt="Profile"
        style="width:90px;height:90px;border-radius:50%;object-fit:cover;margin:0 auto .85rem;border:3px solid var(--indigo-100)">
    <?php else: ?>
      <div
        style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--indigo-600),var(--teal-600));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:1.6rem;margin:0 auto .85rem;font-family:var(--font-display)">

        <?= $initials ?>
      </div>
    <?php endif; ?>
    <div style="font-weight:700;font-size:1rem;color:var(--gray-900)">
      <?= h($user['full_name']) ?>

    </div>
    <div style="font-size:.8rem;color:var(--indigo-600);margin-top:.2rem">
      <?= h($profile['student_id'] ?? 'No ID set') ?>
    </div>
    <div style="font-size:.78rem;color:var(--gray-400);margin-top:.2rem">
        <?= h($user['email']) ?>

    </div>
    <?php if (!empty($profile['dept_name'])): ?>
      <div
        style="font-size:.78rem;color:var(--gray-500);margin-top:.5rem;padding:.35rem .6rem;background:var(--indigo-50);border-radius:999px">
        <?= h($profile['dept_name']) ?>
      </div>
    <?php endif; ?>
    <div
      style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--gray-100);font-size:.78rem;color:var(--gray-400)">
      Member since
      <?= date('M Y', strtotime($user['created_at'])) ?>
    </div>
  </div>

  <!-- Profile details (read-only) -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.75rem">
    <h3 style="font-size:1rem;margin-bottom:.25rem">Profile Details</h3>
    <p style="font-size:.8rem;color:var(--gray-400);margin-bottom:1.25rem">
      Your profile is managed by the administration. Contact the registrar's office if anything below needs correction.
    </p>

    <?php if (!$profile): ?>
      <div class="alert alert-error" style="margin-bottom:1.25rem">
        <i data-feather="alert-circle" class="icon-sm"></i>
        No student profile has been set up for your account yet. Please contact the registrar's office.
      </div>
    <?php endif; ?>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <div
          style="padding:.6rem .75rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);color:var(--gray-700)">
          <?= h($user['full_name']) ?>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Student ID</label>
        <div
          style="padding:.6rem .75rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);color:var(--gray-700)">
          <?= h($profile['student_id'] ?? 'Not set') ?>
        </div>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Department</label>
        <div
          style="padding:.6rem .75rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);color:var(--gray-700)">
          <?= h($profile['dept_name'] ?? 'Not set') ?>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Program</label>
        <div
          style="padding:.6rem .75rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);color:var(--gray-700)">
          <?= h($profile['prog_name'] ?? 'Not set') ?>
        </div>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Batch Year</label>
        <div
          style="padding:.6rem .75rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);color:var(--gray-700)">
          <?= h($profile['batch_year'] ?? 'Not set') ?>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <div
          style="padding:.6rem .75rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-sm);color:var(--gray-700)">
          <?= h($profile['phone'] ?? 'Not set') ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/student-footer.php'; ?>