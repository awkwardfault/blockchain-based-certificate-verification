<?php
$pageTitle = 'Faculty Directory';
require_once __DIR__ . '/../includes/config.php';

$deptFilter = (int)($_GET['dept'] ?? 0);
$params = [];
$where  = [];
if ($deptFilter) { $where[] = 'f.department_id = ?'; $params[] = $deptFilter; }
$sql = "SELECT f.*, d.name AS dept_name FROM faculty f LEFT JOIN departments d ON d.id=f.department_id"
     . ($where ? " WHERE " . implode(' AND ', $where) : "")
     . " ORDER BY d.name, f.name";

$faculty     = db_all($sql, $params);
$departments = db_all("SELECT * FROM departments ORDER BY name");
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Faculty</span>
    </div>
    <h1>Faculty Directory</h1>
    <p>Meet our distinguished academics and researchers who lead the way in education and innovation.</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50)">
  <div class="container">
    <div style="display:flex;gap:.75rem;margin-bottom:2rem;flex-wrap:wrap">
      <a href="faculty.php" class="btn btn-sm <?= !$deptFilter ? 'btn-primary' : 'btn-ghost' ?>">All Departments</a>
      <?php foreach ($departments as $d): ?>
      <a href="?dept=<?= $d['id'] ?>" class="btn btn-sm <?= $deptFilter === (int)$d['id'] ? 'btn-primary' : 'btn-ghost' ?>"><?= h($d['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="faculty-grid">
      <?php foreach ($faculty as $f):
        $initials = implode('', array_map(fn($p) => strtoupper($p[0]), array_slice(explode(' ', $f['name']), 0, 2)));
      ?>
      <div class="faculty-card">
        <?php if ($f['photo']): ?>
        <img src="<?= h(resolveImageUrl($f['photo'])) ?>" alt="<?= h($f['name']) ?>" class="faculty-photo" style="width:90px;height:90px;border-radius:50%;object-fit:cover;margin:1.5rem auto .75rem">
        <?php else: ?>
        <div class="faculty-photo-placeholder"><?= $initials ?></div>
        <?php endif; ?>
        <div class="faculty-body">
          <h3><?= h($f['name']) ?></h3>
          <?php if ($f['title']): ?>
          <div style="font-size:.75rem;font-weight:700;color:var(--gray-400);margin-bottom:.2rem"><?= h($f['title']) ?></div>
          <?php endif; ?>
          <div class="faculty-title"><?= h($f['designation']) ?></div>
          <div class="faculty-dept"><?= h($f['dept_name']) ?></div>
          <?php if ($f['email']): ?>
          <a href="mailto:<?= h($f['email']) ?>" style="font-size:.78rem;color:var(--indigo-600);margin-bottom:.75rem;display:block">
            <i data-feather="mail" class="icon-xs"></i> <?= h($f['email']) ?>
          </a>
          <?php endif; ?>
          <?php if ($f['specializations']): ?>
          <div class="faculty-tags">
            <?php foreach (array_slice(explode(',', $f['specializations']), 0, 3) as $tag): ?>
            <span class="faculty-tag"><?= h(trim($tag)) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
