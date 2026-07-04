<?php
$pageTitle = 'Programs';
require_once __DIR__ . '/includes/admin-header.php';

$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $department_id = (int) ($_POST['department_id'] ?? 0);
  $name = trim($_POST['name'] ?? '');
  $level = $_POST['level'] ?? 'bachelor';
  $duration_years = (float) ($_POST['duration_years'] ?? 4);
  $credits = (int) ($_POST['credits'] ?? 120);
  $description = trim($_POST['description'] ?? '');
  $tuition = (float) ($_POST['tuition_per_year'] ?? 0);
  $is_active = isset($_POST['is_active']) ? 1 : 0;
  $slug = slugify($name);

  if (!$name || !$department_id) {
    $error = 'Program name and department are required.';
  } else {
    if ($id) {
      db_exec(
        "UPDATE programs SET department_id=?, name=?, slug=?, level=?, duration_years=?, credits=?, description=?, tuition_per_year=?, is_active=? WHERE id=?",
        [$department_id, $name, $slug, $level, $duration_years, $credits, $description, $tuition, $is_active, $id]
      );
      $message = 'Program updated successfully.';
    } else {
      db_exec(
        "INSERT INTO programs (department_id, name, slug, level, duration_years, credits, description, tuition_per_year, is_active) VALUES (?,?,?,?,?,?,?,?,?)",
        [$department_id, $name, $slug, $level, $duration_years, $credits, $description, $tuition, $is_active]
      );
      $message = 'Program created successfully.';
    }
    $action = 'list'; // fall through to the list view instead of redirecting
  }
}

if ($action === 'delete' && $id) {
  db_exec("DELETE FROM programs WHERE id=?", [$id]);
  $message = 'Program deleted.';
  $action = 'list';
}

$editProg = ($action === 'edit' && $id) ? db_one("SELECT * FROM programs WHERE id=?", [$id]) : null;
$departments = db_all("SELECT * FROM departments ORDER BY name");
$programs = db_all("SELECT p.*, d.name AS dept_name, d.color AS dept_color FROM programs p JOIN departments d ON d.id=p.department_id ORDER BY p.created_at DESC");
?>

<?php if ($message): ?>
  <div class="alert alert-success"><i data-feather="check-circle" class="icon-sm"></i> <?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<div
  style="display:grid;grid-template-columns:<?= ($action === 'new' || $editProg) ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div
      style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">All Programs (<?= count($programs) ?>)</h3>
      <?php if (!($action === 'new' || $editProg)): ?>
        <a href="?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> Add Program</a>
      <?php endif; ?>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead>
          <tr>
            <th>Program</th>
            <th>Department</th>
            <th>Level</th>
            <th>Duration</th>
            <th>Tuition</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($programs as $p): ?>
            <tr>
              <td style="font-weight:600;color:var(--gray-900)"><?= h($p['name']) ?></td>
              <td>
                <span style="display:inline-flex;align-items:center;gap:.4rem">
                  <span style="width:8px;height:8px;border-radius:50%;background:<?= h($p['dept_color']) ?>"></span>
                  <?= h($p['dept_name']) ?>
                </span>
              </td>
              <td><span class="badge badge-reviewing" style="text-transform:capitalize"><?= h($p['level']) ?></span></td>
              <td><?= $p['duration_years'] ?> yrs</td>
              <td>৳<?= number_format($p['tuition_per_year']) ?></td>
              <td>
                <?= $p['is_active'] ? '<span class="badge badge-published">Active</span>' : '<span class="badge badge-draft">Inactive</span>' ?>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="edit-2"
                    class="icon-xs"></i></a>
                <a href="?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444"
                  onclick="return confirm('Delete this program?')"><i data-feather="trash-2" class="icon-xs"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$programs): ?>
            <tr>
              <td colspan="7" style="text-align:center;color:var(--gray-400)">No programs yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($action === 'new' || $editProg): ?>
    <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
      <h3 style="font-size:1rem;margin-bottom:1rem"><?= $editProg ? 'Edit Program' : 'New Program' ?></h3>
      <form method="post" data-validate>
        <div class="form-group">
          <label class="form-label">Program Name <span style="color:#ef4444">*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= h($editProg['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Department <span style="color:#ef4444">*</span></label>
          <select name="department_id" class="form-control" required>
            <option value="">Select department</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= ($editProg['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
                <?= h($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Level</label>
            <select name="level" class="form-control">
              <?php foreach (['certificate', 'diploma', 'bachelor', 'master', 'phd'] as $lv): ?>
                <option value="<?= $lv ?>" <?= ($editProg['level'] ?? 'bachelor') === $lv ? 'selected' : '' ?>>
                  <?= ucfirst($lv) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Duration (years)</label>
            <input type="number" step="0.5" name="duration_years" class="form-control"
              value="<?= h($editProg['duration_years'] ?? '4.0') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Credits</label>
            <input type="number" name="credits" class="form-control" value="<?= h($editProg['credits'] ?? '120') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Tuition / year (৳)</label>
            <input type="number" step="0.01" name="tuition_per_year" class="form-control"
              value="<?= h($editProg['tuition_per_year'] ?? '0') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= h($editProg['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
          <input type="checkbox" name="is_active" id="is_active" <?= ($editProg['is_active'] ?? 1) ? 'checked' : '' ?>
            style="width:16px;height:16px">
          <label for="is_active" style="font-size:.875rem;margin:0">Active (visible on website)</label>
        </div>
        <div style="display:flex;gap:.5rem">
          <button type="submit" class="btn btn-primary" style="flex:1">Save Program</button>
          <a href="programs.php" class="btn btn-ghost">Cancel</a>
        </div>
      </form>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>