<?php
$pageTitle = 'Departments';
require_once __DIR__ . '/includes/admin-header.php';

$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$error = '';
$message = '';

// ── Create / Update ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $head_name = trim($_POST['head_name'] ?? '');
  $icon = trim($_POST['icon'] ?? 'building');
  $color = trim($_POST['color'] ?? '#4F46E5');
  $slug = slugify($name);

  if (!$name) {
    $error = 'Department name is required.';
  } else {
    if ($id) {
      db_exec(
        "UPDATE departments SET name=?, slug=?, description=?, head_name=?, icon=?, color=? WHERE id=?",
        [$name, $slug, $description, $head_name, $icon, $color, $id]
      );
      $message = 'Department updated successfully.';
    } else {
      db_exec(
        "INSERT INTO departments (name, slug, description, head_name, icon, color) VALUES (?,?,?,?,?,?)",
        [$name, $slug, $description, $head_name, $icon, $color]
      );
      $message = 'Department created successfully.';
    }
    $action = 'list'; // fall through to the list view instead of redirecting
  }
}

// ── Delete ────────────────────────────────────────────────────────
if ($action === 'delete' && $id) {
  db_exec("DELETE FROM departments WHERE id=?", [$id]);
  $message = 'Department deleted.';
  $action = 'list';
}

$editDept = ($action === 'edit' && $id) ? db_one("SELECT * FROM departments WHERE id=?", [$id]) : null;
$departments = db_all("SELECT d.*, (SELECT COUNT(*) FROM programs p WHERE p.department_id=d.id) AS program_count FROM departments d ORDER BY d.name");
$iconOptions = ['building', 'cpu', 'briefcase', 'zap', 'home', 'activity', 'book-open', 'globe', 'heart', 'award', 'shield', 'star'];
?>

<?php if ($message): ?>
  <div class="alert alert-success"><i data-feather="check-circle" class="icon-sm"></i> <?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<div
  style="display:grid;grid-template-columns:<?= ($action === 'new' || $editDept) ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <!-- List -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div
      style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">All Departments (<?= count($departments) ?>)</h3>
      <?php if (!($action === 'new' || $editDept)): ?>
        <a href="?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> Add
          Department</a>
      <?php endif; ?>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead>
          <tr>
            <th>Department</th>
            <th>Head</th>
            <th>Programs</th>
            <th>Color</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($departments as $d): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:.6rem">
                  <div
                    style="width:32px;height:32px;border-radius:8px;background:<?= h($d['color']) ?>22;display:flex;align-items:center;justify-content:center;color:<?= h($d['color']) ?>">
                    <i data-feather="<?= h($d['icon']) ?>" class="icon-xs"></i>
                  </div>
                  <span style="font-weight:600;color:var(--gray-900)"><?= h($d['name']) ?></span>
                </div>
              </td>
              <td><?= h($d['head_name'] ?: '—') ?></td>
              <td><?= $d['program_count'] ?></td>
              <td><span
                  style="display:inline-block;width:16px;height:16px;border-radius:4px;background:<?= h($d['color']) ?>;vertical-align:middle"></span>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <a href="?action=edit&id=<?= $d['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="edit-2"
                    class="icon-xs"></i></a>
                <a href="?action=delete&id=<?= $d['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444"
                  onclick="return confirm('Delete this department? This cannot be undone.')"><i data-feather="trash-2"
                    class="icon-xs"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$departments): ?>
            <tr>
              <td colspan="5" style="text-align:center;color:var(--gray-400)">No departments yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Form -->
  <?php if ($action === 'new' || $editDept): ?>
    <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
      <h3 style="font-size:1rem;margin-bottom:1rem"><?= $editDept ? 'Edit Department' : 'New Department' ?></h3>
      <form method="post" data-validate>
        <div class="form-group">
          <label class="form-label">Department Name <span style="color:#ef4444">*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= h($editDept['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Department Head</label>
          <input type="text" name="head_name" class="form-control" value="<?= h($editDept['head_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= h($editDept['description'] ?? '') ?></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Icon</label>
            <select name="icon" class="form-control">
                <?php foreach ($iconOptions as $ic): ?>
                <option value="<?= $ic ?>" <?= ($editDept['icon'] ?? '') === $ic ? 'selected' : '' ?>><?= ucfirst($ic) ?>
                </option>
                <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Color</label>
            <input type="color" name="color" class="form-control" style="height:42px;padding:.25rem"
              value="<?= h($editDept['color'] ?? '#4F46E5') ?>">
          </div>
        </div>
        <div style="display:flex;gap:.5rem">
          <button type="submit" class="btn btn-primary" style="flex:1">Save Department</button>
          <a href="departments.php" class="btn btn-ghost">Cancel</a>
        </div>
      </form>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>