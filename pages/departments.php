<?php
$pageTitle = 'Departments';
require_once __DIR__ . '/../includes/config.php';

$departments = db_all(
    "SELECT d.*,
            (SELECT COUNT(*) FROM programs p WHERE p.department_id = d.id AND p.is_active = 1) AS program_count,
            (SELECT COUNT(*) FROM faculty f WHERE f.department_id = d.id) AS faculty_count
     FROM departments d
     ORDER BY d.name"
);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Departments</span>
    </div>
    <h1>Our Departments</h1>
    <p>Six dynamic departments offering programs that meet global academic and industry standards.</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50)">
  <div class="container">
    <div class="dept-grid">
      <?php foreach ($departments as $dept): ?>
      <div class="dept-card" data-dept-color="<?= h($dept['color']) ?>" style="--dept-color:<?= h($dept['color']) ?>">
        <div class="dept-icon">
          <i data-feather="<?= h($dept['icon']) ?>" style="width:22px;height:22px"></i>
        </div>
        <h3><?= h($dept['name']) ?></h3>
        <p><?= h($dept['description']) ?></p>

        <div style="display:flex;gap:1.25rem;margin-top:1rem;font-size:.8rem;color:var(--gray-500)">
          <span><i data-feather="book-open" class="icon-xs"></i> <?= $dept['program_count'] ?> Program<?= $dept['program_count'] == 1 ? '' : 's' ?></span>
          <span><i data-feather="users" class="icon-xs"></i> <?= $dept['faculty_count'] ?> Faculty</span>
        </div>

        <div class="dept-card-footer">
          <span class="dept-programs">Head: <?= h($dept['head_name'] ?: '—') ?></span>
          <a href="<?= SITE_URL ?>/pages/programs.php?dept=<?= h($dept['id']) ?>" class="dept-link">
            View Programs <i data-feather="arrow-right" class="icon-xs"></i>
          </a>
        </div>
      </div>
      <?php endforeach; ?>

      <?php if (!$departments): ?>
      <div style="grid-column:1/-1;text-align:center;padding:3rem 0;color:var(--gray-400)">
        No departments found.
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="container cta-inner">
    <div>
      <h2 class="cta-title">Find the Right Program for You</h2>
      <p class="cta-sub">Explore detailed program listings, faculty profiles, and admission requirements.</p>
    </div>
    <div class="cta-actions">
      <a href="<?= SITE_URL ?>/pages/programs.php" class="btn btn-outline btn-lg">Browse Programs</a>
      <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-lg" style="background:var(--white);color:var(--teal-700)">Apply Now</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
