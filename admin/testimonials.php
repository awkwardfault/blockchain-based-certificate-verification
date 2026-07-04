<?php
$pageTitle = 'Testimonials';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $program     = trim($_POST['program'] ?? '');
    $grad_year   = (int)($_POST['grad_year'] ?? date('Y'));
    $quote       = trim($_POST['quote'] ?? '');
    $rating      = (int)($_POST['rating'] ?? 5);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $photo_url_input = trim($_POST['photo_url'] ?? '');

    $existingPhoto = $id ? (db_one("SELECT photo FROM testimonials WHERE id=?", [$id])['photo'] ?? null) : null;
    $upload = handleImageUpload('photo_file', 'testimonials', $existingPhoto);
    $photo  = $upload['path'];
    if (!$_FILES['photo_file']['name'] && $photo_url_input) {
        $photo = $photo_url_input;
    }

    if (!$name || !$quote) {
        flash('test_msg', 'Name and quote are required.', 'error');
    } elseif ($upload['error']) {
        flash('test_msg', $upload['error'], 'error');
    } else {
        if ($id) {
            db_exec("UPDATE testimonials SET name=?, program=?, grad_year=?, quote=?, rating=?, is_featured=?, photo=? WHERE id=?",
                [$name, $program, $grad_year, $quote, $rating, $is_featured, $photo, $id]);
            flash('test_msg', 'Testimonial updated.', 'success');
        } else {
            db_exec("INSERT INTO testimonials (name, program, grad_year, quote, rating, is_featured, photo) VALUES (?,?,?,?,?,?,?)",
                [$name, $program, $grad_year, $quote, $rating, $is_featured, $photo]);
            flash('test_msg', 'Testimonial added.', 'success');
        }
    }
    header('Location: testimonials.php');
    exit;
}

if ($action === 'delete' && $id) {
    db_exec("DELETE FROM testimonials WHERE id=?", [$id]);
    flash('test_msg', 'Testimonial deleted.', 'success');
    header('Location: testimonials.php');
    exit;
}

$editT = ($action === 'edit' && $id) ? db_one("SELECT * FROM testimonials WHERE id=?", [$id]) : null;
$testimonials = db_all("SELECT * FROM testimonials ORDER BY created_at DESC");
?>

<?php $f = flash('test_msg'); if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:<?= ($action==='new'||$editT) ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">All Testimonials (<?= count($testimonials) ?>)</h3>
      <?php if (!($action==='new'||$editT)): ?>
      <a href="?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> Add Testimonial</a>
      <?php endif; ?>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th></th><th>Name</th><th>Program</th><th>Rating</th><th>Featured</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($testimonials as $t): ?>
          <tr>
            <td style="width:44px">
              <?php if ($t['photo']): ?>
              <img src="<?= h(resolveImageUrl($t['photo'])) ?>" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
              <?php else: ?>
              <div style="width:36px;height:36px;border-radius:50%;background:var(--indigo-50);display:flex;align-items:center;justify-content:center;color:var(--indigo-600);font-size:.7rem;font-weight:700"><?= strtoupper(substr($t['name'],0,1)) ?></div>
              <?php endif; ?>
            </td>
            <td style="font-weight:600;color:var(--gray-900)"><?= h($t['name']) ?></td>
            <td style="font-size:.85rem"><?= h($t['program']) ?></td>
            <td style="color:var(--amber-500)"><?= str_repeat('★', $t['rating']) ?></td>
            <td><?= $t['is_featured'] ? '<span class="badge badge-published">Yes</span>' : '<span class="badge badge-draft">No</span>' ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?action=edit&id=<?= $t['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="edit-2" class="icon-xs"></i></a>
              <a href="?action=delete&id=<?= $t['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete this testimonial?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$testimonials): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--gray-400)">No testimonials yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($action==='new' || $editT): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
    <h3 style="font-size:1rem;margin-bottom:1rem"><?= $editT ? 'Edit Testimonial' : 'New Testimonial' ?></h3>
    <form method="post" data-validate enctype="multipart/form-data">
      <?php if ($editT && $editT['photo']): ?>
      <div class="form-group" style="text-align:center">
        <img src="<?= h(resolveImageUrl($editT['photo'])) ?>" alt="Current photo" style="width:70px;height:70px;border-radius:50%;object-fit:cover;border:2px solid var(--gray-200)">
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">Photo — Upload File</label>
        <input type="file" name="photo_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
      </div>
      <div class="form-group">
        <label class="form-label">— or — Photo URL</label>
        <input type="url" name="photo_url" class="form-control" placeholder="https://images.unsplash.com/..." value="<?= h(($editT['photo'] ?? '') && !str_starts_with($editT['photo'] ?? '', '/assets/') ? $editT['photo'] : '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Name <span style="color:#ef4444">*</span></label>
        <input type="text" name="name" class="form-control" required value="<?= h($editT['name'] ?? '') ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Program</label>
          <input type="text" name="program" class="form-control" placeholder="B.Sc. in CSE, 2023" value="<?= h($editT['program'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Graduation Year</label>
          <input type="number" name="grad_year" class="form-control" value="<?= h($editT['grad_year'] ?? date('Y')) ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Quote <span style="color:#ef4444">*</span></label>
        <textarea name="quote" class="form-control" rows="4" required><?= h($editT['quote'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Rating</label>
        <select name="rating" class="form-control">
          <?php for ($r=5;$r>=1;$r--): ?>
          <option value="<?= $r ?>" <?= ($editT['rating'] ?? 5) == $r ? 'selected' : '' ?>><?= str_repeat('★',$r) ?> (<?= $r ?>)</option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
        <input type="checkbox" name="is_featured" id="is_featured" <?= ($editT['is_featured'] ?? 1) ? 'checked' : '' ?> style="width:16px;height:16px">
        <label for="is_featured" style="font-size:.875rem;margin:0">Featured on homepage</label>
      </div>
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1">Save Testimonial</button>
        <a href="testimonials.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
