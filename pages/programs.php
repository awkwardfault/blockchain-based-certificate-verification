<?php
$pageTitle = 'Academic Programs';
require_once __DIR__ . '/../includes/config.php';

$levelFilter = $_GET['level'] ?? '';
$deptFilter  = (int)($_GET['dept'] ?? 0);
$params      = [];
$where       = ['p.is_active = 1'];

if ($levelFilter) { $where[] = 'p.level = ?'; $params[] = $levelFilter; }
if ($deptFilter)  { $where[] = 'd.id = ?';    $params[] = $deptFilter; }

$sql = "SELECT p.*, d.name AS dept_name, d.color AS dept_color
        FROM programs p
        JOIN departments d ON d.id = p.department_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.level, d.name, p.name";

$programs    = db_all($sql, $params);
$departments = db_all("SELECT * FROM departments ORDER BY name");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Programs</span>
    </div>
    <h1>Academic Programs</h1>
    <p>Discover undergraduate, graduate, and doctoral programs designed for tomorrow's leaders.</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50)">
  <div class="container">
    <!-- Filters -->
    <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:2rem;align-items:center">
      <div style="position:relative;flex:1;max-width:320px">
        <i data-feather="search" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none"></i>
        <input type="text" id="searchInput" class="form-control" style="padding-left:2.5rem" placeholder="Search programs…">
      </div>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <button class="btn btn-sm btn-ghost active" data-level-filter="all">All Levels</button>
        <button class="btn btn-sm btn-ghost" data-level-filter="bachelor">Bachelor</button>
        <button class="btn btn-sm btn-ghost" data-level-filter="master">Master</button>
        <button class="btn btn-sm btn-ghost" data-level-filter="phd">PhD</button>
      </div>
      <select class="form-control" style="max-width:200px" onchange="location.href='?dept='+this.value">
        <option value="">All Departments</option>
        <?php foreach ($departments as $d): ?>
        <option value="<?= $d['id'] ?>" <?= $deptFilter === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <p style="font-size:.875rem;color:var(--gray-400);margin-bottom:1.5rem"><?= count($programs) ?> program(s) found</p>

    <div class="programs-grid" id="programsGrid">
      <?php foreach ($programs as $prog): ?>
      <div class="program-card" data-level="<?= h($prog['level']) ?>" data-searchable>
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.5rem">
          <span class="program-level <?= in_array($prog['level'], ['master','phd']) ? 'master' : '' ?>">
            <?= ucfirst($prog['level']) ?>
          </span>
          <span style="font-size:.75rem;color:var(--gray-400)"><?= $prog['credits'] ?> credits</span>
        </div>
        <h3 style="font-size:1rem;margin-bottom:.3rem"><?= h($prog['name']) ?></h3>
        <div class="program-dept" style="display:flex;align-items:center;gap:.3rem">
          <span style="width:8px;height:8px;border-radius:50%;background:<?= h($prog['dept_color']) ?>;flex-shrink:0"></span>
          <?= h($prog['dept_name']) ?>
        </div>
        <?php if ($prog['description']): ?>
        <p style="font-size:.82rem;color:var(--gray-500);margin-bottom:.75rem;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
          <?= h($prog['description']) ?>
        </p>
        <?php endif; ?>
        <div class="program-meta">
          <span class="program-meta-item"><i data-feather="clock" class="icon-xs"></i> <?= $prog['duration_years'] ?> Years</span>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:.75rem;border-top:1px solid var(--gray-100)">
          <div>
            <div style="font-size:.7rem;color:var(--gray-400)">Tuition / year</div>
            <div class="program-tuition">৳<?= number_format($prog['tuition_per_year']) ?></div>
          </div>
          <a href="<?= SITE_URL ?>/pages/admission.php?program=<?= $prog['id'] ?>" class="btn btn-primary btn-sm">Apply Now</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if (!$programs): ?>
    <div style="text-align:center;padding:4rem 0">
      <i data-feather="search" style="width:48px;height:48px;color:var(--gray-300);margin-bottom:1rem"></i>
      <p style="color:var(--gray-500)">No programs found matching your criteria.</p>
      <a href="programs.php" class="btn btn-ghost" style="margin-top:1rem">Clear Filters</a>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
