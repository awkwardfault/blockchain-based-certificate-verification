<?php
$pageTitle = 'Faculty';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $department_id = (int) ($_POST['department_id'] ?? 0) ?: null;
  $name = trim($_POST['name'] ?? '');
  $title = trim($_POST['title'] ?? '');
  $designation = trim($_POST['designation'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $bio = trim($_POST['bio'] ?? '');
  $specializations = trim($_POST['specializations'] ?? '');
  $is_featured = isset($_POST['is_featured']) ? 1 : 0;
  $photo_url_input = trim($_POST['photo_url'] ?? '');

  $existingPhoto = $id ? (db_one("SELECT photo FROM faculty WHERE id=?", [$id])['photo'] ?? null) : null;

  // Priority: uploaded file > manual URL field > keep existing
  $upload = handleImageUpload('photo_file', 'faculty', $existingPhoto);
  if ($upload['error']) {
    $error = $upload['error'];
  }
  $photo = $upload['path'];
  if (!$_FILES['photo_file']['name'] && $photo_url_input) {
    $photo = $photo_url_input;
  }

  if (!$name) {
    $error = 'Faculty name is required.';
  } elseif (!$error) {
    if ($id) {
      db_exec(
        "UPDATE faculty SET department_id=?, name=?, title=?, designation=?, email=?, phone=?, bio=?, specializations=?, is_featured=?, photo=? WHERE id=?",
        [$department_id, $name, $title, $designation, $email, $phone, $bio, $specializations, $is_featured, $photo, $id]
      );
      $message = 'Faculty member updated successfully.';
    } else {
      db_exec(
        "INSERT INTO faculty (department_id, name, title, designation, email, phone, bio, specializations, is_featured, photo) VALUES (?,?,?,?,?,?,?,?,?,?)",
        [$department_id, $name, $title, $designation, $email, $phone, $bio, $specializations, $is_featured, $photo]
      );
      $message = 'Faculty member added successfully.';
    }
    $action = 'list'; // fall through to the list view instead of redirecting
  }
}

if ($action === 'delete' && $id) {
  db_exec("DELETE FROM faculty WHERE id=?", [$id]);
  $message = 'Faculty member deleted.';
  $action = 'list';
}

$editFac = ($action === 'edit' && $id) ? db_one("SELECT * FROM faculty WHERE id=?", [$id]) : null;
$departments = db_all("SELECT * FROM departments ORDER BY name");
$faculty = db_all("SELECT f.*, d.name AS dept_name FROM faculty f LEFT JOIN departments d ON d.id=f.department_id ORDER BY f.created_at DESC");
?>

<?php if ($message): ?>
  <div class="alert alert-success"><i data-feather="check-circle" class="icon-sm"></i> <?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<div
  style="display:grid;grid-template-columns:<?= ($action === 'new' || $editFac) ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div
      style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">All Faculty (<?= count($faculty) ?>)</h3>
      <?php if (!($action === 'new' || $editFac)): ?>
        <a href="?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> Add Faculty</a>
      <?php endif; ?>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead>
          <tr>
            <th></th>
            <th>Name</th>
            <th>Designation</th>
            <th>Department</th>
            <th>Email</th>
            <th>Featured</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($faculty as $fac): ?>
            <tr>
              <td style="width:44px">
                <?php if ($fac['photo']): ?>
                  <img src="<?= h(resolveImageUrl($fac['photo'])) ?>" alt=""
                    style="width:36px;height:36px;border-radius:50%;object-fit:cover">
                <?php else: ?>
                  <div
                    style="width:36px;height:36px;border-radius:50%;background:var(--indigo-50);display:flex;align-items:center;justify-content:center;color:var(--indigo-600);font-size:.7rem;font-weight:700">
                    <?= strtoupper(substr($fac['name'], 0, 1)) ?></div>
                <?php endif; ?>
              </td>
              <td style="font-weight:600;color:var(--gray-900)"><?= h($fac['name']) ?></td>
              <td><?= h($fac['designation'] ?: '—') ?></td>
              <td><?= h($fac['dept_name'] ?: '—') ?></td>
              <td style="font-size:.8rem;color:var(--gray-500)"><?= h($fac['email'] ?: '—') ?></td>
              <td>
                <?= $fac['is_featured'] ? '<span class="badge badge-published">Yes</span>' : '<span class="badge badge-draft">No</span>' ?>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <a href="?action=edit&id=<?= $fac['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="edit-2"
                    class="icon-xs"></i></a>
                <a href="?action=delete&id=<?= $fac['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444"
                  onclick="return confirm('Delete this faculty member?')"><i data-feather="trash-2"
                    class="icon-xs"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$faculty): ?>
            <tr>
              <td colspan="7" style="text-align:center;color:var(--gray-400)">No faculty added yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($action === 'new' || $editFac): ?>
    <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
      <h3 style="font-size:1rem;margin-bottom:1rem"><?= $editFac ? 'Edit Faculty' : 'New Faculty Member' ?></h3>
      <form method="post" data-validate enctype="multipart/form-data">
        <?php if ($editFac && $editFac['photo']): ?>
          <div class="form-group" style="text-align:center">
            <img src="<?= h(resolveImageUrl($editFac['photo'])) ?>" alt="Current photo"
              style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid var(--gray-200)">
          </div>
        <?php endif; ?>
        <div class="form-group">
          <label class="form-label">Photo — Upload File</label>
          <input type="file" name="photo_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
        </div>
        <div class="form-group">
          <label class="form-label">— or — Photo URL</label>
          <input type="url" name="photo_url" class="form-control" placeholder="https://images.unsplash.com/..."
            value="<?= h(($editFac['photo'] ?? '') && !str_starts_with($editFac['photo'] ?? '', '/assets/') ? $editFac['photo'] : '') ?>">
          <p style="font-size:.72rem;color:var(--gray-400);margin-top:.3rem">If you upload a file, it takes priority over
            the URL field.</p>
        </div>
        <div class="form-group">
          <label class="form-label">Full Name <span style="color:#ef4444">*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= h($editFac['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-control">
            <option value="">None</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= ($editFac['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
                <?= h($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Title (e.g. Ph.D)</label>
            <input type="text" name="title" class="form-control" value="<?= h($editFac['title'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Designation</label>
            <input type="text" name="designation" class="form-control" placeholder="Professor & Head"
              value="<?= h($editFac['designation'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= h($editFac['email'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= h($editFac['phone'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Specializations (comma-separated)</label>
          <input type="text" name="specializations" class="form-control" placeholder="AI, Machine Learning, Data Mining"
            value="<?= h($editFac['specializations'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Bio</label>
          <textarea name="bio" class="form-control" rows="3"><?= h($editFac['bio'] ?? '') ?></textarea>
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
          <input type="checkbox" name="is_featured" id="is_featured" <?= ($editFac['is_featured'] ?? 0) ? 'checked' : '' ?>
            style="width:16px;height:16px">
          <label for="is_featured" style="font-size:.875rem;margin:0">Featured on homepage</label>
        </div>
        <div style="display:flex;gap:.5rem">
          <button type="submit" class="btn btn-primary" style="flex:1">Save Faculty</button>
          <a href="faculty.php" class="btn btn-ghost">Cancel</a>
        </div>
      </form>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>