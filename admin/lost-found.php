<?php
$pageTitle = 'Lost & Found';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

// Approve / reject / status change
if (isset($_GET['approve'])) {
    db_exec("UPDATE lost_found SET is_approved=1 WHERE id=?", [(int)$_GET['approve']]);
    flash('lf_msg','Post approved and now visible to students.','success');
    header('Location: lost-found.php'); exit;
}
if (isset($_GET['reject'])) {
    db_exec("UPDATE lost_found SET is_approved=0 WHERE id=?", [(int)$_GET['reject']]);
    flash('lf_msg','Post rejected.','success');
    header('Location: lost-found.php'); exit;
}
if (isset($_GET['setstatus'])) {
    $allowed = ['open','claimed','closed'];
    $ns = $_GET['setstatus'];
    if (in_array($ns, $allowed)) {
        db_exec("UPDATE lost_found SET status=? WHERE id=?", [$ns, $id]);
    }
    header('Location: lost-found.php'); exit;
}
if ($action === 'delete' && $id) {
    $post = db_one("SELECT image FROM lost_found WHERE id=?", [$id]);
    if ($post && $post['image'] && str_starts_with($post['image'],'/assets/')) {
        $fp = __DIR__ . '/..' . $post['image'];
        if (is_file($fp)) @unlink($fp);
    }
    db_exec("DELETE FROM lost_found WHERE id=?", [$id]);
    flash('lf_msg','Post deleted.','success');
    header('Location: lost-found.php'); exit;
}

// Admin edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $category    = $_POST['category'] ?? 'other';
    $type        = $_POST['type'] ?? 'lost';
    $contact     = trim($_POST['contact'] ?? '');
    $status      = $_POST['status'] ?? 'open';
    $is_approved = isset($_POST['is_approved']) ? 1 : 0;

    $existingImg = db_one("SELECT image FROM lost_found WHERE id=?", [$id])['image'] ?? null;
    $upload = handleImageUpload('image', 'lost-found', $existingImg);
    $image  = $upload['path'];
    if ($upload['error']) $error = $upload['error'];

    if (!$title || !$description) { $error = 'Title and description are required.'; }
    elseif (!$error) {
        db_exec("UPDATE lost_found SET title=?,description=?,location=?,category=?,type=?,contact=?,status=?,is_approved=?,image=? WHERE id=?",
            [$title,$description,$location,$category,$type,$contact,$status,$is_approved,$image,$id]);
        flash('lf_msg','Post updated.','success');
        header('Location: lost-found.php'); exit;
    }
}

$filter      = $_GET['filter'] ?? '';
$typeFilter  = $_GET['type'] ?? '';
$params = []; $where = [];
if ($filter === 'pending') { $where[] = 'lf.is_approved = 0'; }
if ($typeFilter) { $where[] = 'lf.type = ?'; $params[] = $typeFilter; }

$posts = db_all(
    "SELECT lf.*, u.full_name AS poster_name FROM lost_found lf
     LEFT JOIN users u ON u.id = lf.posted_by
     " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
     ORDER BY lf.is_approved ASC, lf.created_at DESC",
    $params
);

$pendingCount = db_one("SELECT COUNT(*) c FROM lost_found WHERE is_approved=0")['c'] ?? 0;
$editPost = ($action === 'edit' && $id) ? db_one("SELECT * FROM lost_found WHERE id=?", [$id]) : null;
$viewPost = ($action === 'view' && $id) ? db_one("SELECT lf.*, u.full_name AS poster_name, u.email AS poster_email FROM lost_found lf LEFT JOIN users u ON u.id=lf.posted_by WHERE lf.id=?", [$id]) : null;

$typeColors  = ['lost'=>'#DC2626','found'=>'#059669'];
$typeBg      = ['lost'=>'#fee2e2','found'=>'#d1fae5'];
$statusColors= ['open'=>'#059669','claimed'=>'#D97706','closed'=>'#9CA3AF'];
$catIcons    = ['electronics'=>'smartphone','clothing'=>'shopping-bag','books'=>'book','documents'=>'file','accessories'=>'watch','other'=>'package'];
?>

<?php $f = flash('lf_msg'); if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<?php if ($editPost): ?>
<!-- ── Edit form ──────────────────────────────────────────────────────────── -->
<div style="max-width:700px">
  <a href="lost-found.php" class="btn btn-ghost btn-sm" style="margin-bottom:1rem"><i data-feather="arrow-left" class="icon-xs"></i> Back</a>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.75rem">
    <h3 style="font-size:1rem;margin-bottom:1.25rem">Edit Post #<?= $editPost['id'] ?></h3>
    <form method="post" action="?action=edit&id=<?= $editPost['id'] ?>" enctype="multipart/form-data" data-validate>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Type</label>
          <select name="type" class="form-control">
            <option value="lost"  <?= $editPost['type']==='lost'  ? 'selected':'' ?>>Lost</option>
            <option value="found" <?= $editPost['type']==='found' ? 'selected':'' ?>>Found</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category" class="form-control">
            <?php foreach (['electronics'=>'Electronics','clothing'=>'Clothing','books'=>'Books','documents'=>'Documents','accessories'=>'Accessories','other'=>'Other'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= $editPost['category']===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Title <span style="color:#ef4444">*</span></label>
        <input type="text" name="title" class="form-control" required value="<?= h($editPost['title']) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Description <span style="color:#ef4444">*</span></label>
        <textarea name="description" class="form-control" rows="4" required><?= h($editPost['description']) ?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Location</label>
          <input type="text" name="location" class="form-control" value="<?= h($editPost['location']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Contact</label>
          <input type="text" name="contact" class="form-control" value="<?= h($editPost['contact']) ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <?php foreach (['open'=>'Open','claimed'=>'Claimed','closed'=>'Closed'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= $editPost['status']===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:.3rem">
          <label style="display:flex;align-items:center;gap:.5rem;font-size:.875rem;cursor:pointer">
            <input type="checkbox" name="is_approved" <?= $editPost['is_approved']?'checked':'' ?> style="width:16px;height:16px">
            Approved (visible to students)
          </label>
        </div>
      </div>
      <?php if ($editPost['image']): ?>
      <div class="form-group">
        <label class="form-label">Current Image</label>
        <img src="<?= h(resolveImageUrl($editPost['image'])) ?>" alt="" style="width:120px;height:90px;object-fit:cover;border-radius:var(--radius-sm);border:1px solid var(--gray-200)">
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">Replace Image</label>
        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
      </div>
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1">Save Changes</button>
        <a href="lost-found.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php elseif ($viewPost): ?>
<!-- ── Detail view ────────────────────────────────────────────────────────── -->
<div style="max-width:640px">
  <a href="lost-found.php" class="btn btn-ghost btn-sm" style="margin-bottom:1rem"><i data-feather="arrow-left" class="icon-xs"></i> Back</a>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);overflow:hidden">
    <?php if ($viewPost['image']): ?>
    <img src="<?= h(resolveImageUrl($viewPost['image'])) ?>" style="width:100%;height:220px;object-fit:cover">
    <?php endif; ?>
    <div style="padding:1.75rem">
      <div style="display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap">
        <span style="padding:.2rem .7rem;border-radius:999px;font-size:.72rem;font-weight:800;text-transform:uppercase;background:<?= $typeBg[$viewPost['type']] ?>;color:<?= $typeColors[$viewPost['type']] ?>"><?= ucfirst($viewPost['type']) ?></span>
        <span style="padding:.2rem .7rem;border-radius:999px;font-size:.72rem;font-weight:700;background:var(--gray-100);color:var(--gray-600)"><?= ucfirst($viewPost['category']) ?></span>
        <span style="padding:.2rem .7rem;border-radius:999px;font-size:.72rem;font-weight:700;background:<?= $viewPost['is_approved'] ? '#d1fae5' : '#fef3c7' ?>;color:<?= $viewPost['is_approved'] ? '#065f46' : '#92400e' ?>">
          <?= $viewPost['is_approved'] ? 'Approved' : 'Pending' ?>
        </span>
      </div>
      <h2 style="font-size:1.3rem;margin-bottom:.75rem"><?= h($viewPost['title']) ?></h2>
      <p style="font-size:.9rem;color:var(--gray-600);line-height:1.7;margin-bottom:1.25rem"><?= h($viewPost['description']) ?></p>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;font-size:.85rem;margin-bottom:1.25rem">
        <?php $meta = [['map-pin','Location',$viewPost['location']],['phone','Contact',$viewPost['contact']],['user','Posted By',$viewPost['poster_name']],['mail','Email',$viewPost['poster_email']],['hash','Student ID',$viewPost['student_id']],['clock','Posted',date('M j, Y',strtotime($viewPost['created_at']))]]; ?>
        <?php foreach ($meta as [$icon,$lbl,$val]): if (!$val) continue; ?>
        <div style="padding:.6rem .85rem;background:var(--gray-50);border-radius:var(--radius-sm)">
          <div style="font-size:.7rem;color:var(--gray-400);font-weight:700;text-transform:uppercase;margin-bottom:.15rem"><?= $lbl ?></div>
          <div style="color:var(--gray-800);font-weight:500"><?= h($val) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <?php if (!$viewPost['is_approved']): ?>
        <a href="?approve=<?= $viewPost['id'] ?>" class="btn btn-sm btn-teal"><i data-feather="check" class="icon-xs"></i> Approve</a>
        <?php else: ?>
        <a href="?reject=<?= $viewPost['id'] ?>" class="btn btn-sm btn-ghost" style="color:#D97706"><i data-feather="x" class="icon-xs"></i> Unapprove</a>
        <?php endif; ?>
        <a href="?action=edit&id=<?= $viewPost['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="edit-2" class="icon-xs"></i> Edit</a>
        <a href="?action=delete&id=<?= $viewPost['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete this post?')"><i data-feather="trash-2" class="icon-xs"></i> Delete</a>
      </div>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ── List ───────────────────────────────────────────────────────────────── -->

<!-- Stat + filter bar -->
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1.25rem">
  <div style="display:flex;gap:.5rem;flex-wrap:wrap">
    <a href="lost-found.php" class="btn btn-sm <?= !$filter&&!$typeFilter?'btn-primary':'btn-ghost' ?>">All (<?= count($posts) ?>)</a>
    <a href="?filter=pending" class="btn btn-sm <?= $filter==='pending'?'btn-primary':'btn-ghost' ?>">
      Pending <?php if ($pendingCount): ?><span style="background:#ef4444;color:#fff;font-size:.65rem;font-weight:800;padding:.05rem .35rem;border-radius:999px;margin-left:.2rem"><?= $pendingCount ?></span><?php endif; ?>
    </a>
    <a href="?type=lost"  class="btn btn-sm <?= $typeFilter==='lost'?'btn-primary':'btn-ghost' ?>" style="<?= $typeFilter==='lost'?'':'color:#DC2626' ?>">Lost</a>
    <a href="?type=found" class="btn btn-sm <?= $typeFilter==='found'?'btn-primary':'btn-ghost' ?>" style="<?= $typeFilter==='found'?'':'color:#059669' ?>">Found</a>
  </div>
</div>

<div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
  <div class="table-wrap" style="border:none;border-radius:0">
    <table>
      <thead><tr><th></th><th>Title</th><th>Type</th><th>Category</th><th>Posted By</th><th>Status</th><th>Approved</th><th>Date</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($posts as $p): ?>
        <tr>
          <td style="width:48px">
            <?php if ($p['image']): ?>
            <img src="<?= h(resolveImageUrl($p['image'])) ?>" alt="" style="width:40px;height:32px;object-fit:cover;border-radius:4px">
            <?php else: ?>
            <div style="width:40px;height:32px;background:var(--gray-100);border-radius:4px;display:flex;align-items:center;justify-content:center;color:var(--gray-300)"><i data-feather="<?= $catIcons[$p['category']]??'package' ?>" class="icon-xs"></i></div>
            <?php endif; ?>
          </td>
          <td style="font-weight:600;color:var(--gray-900);max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
            <a href="?action=view&id=<?= $p['id'] ?>" style="color:var(--gray-900)"><?= h($p['title']) ?></a>
          </td>
          <td><span style="font-size:.72rem;font-weight:800;text-transform:uppercase;padding:.15rem .5rem;border-radius:999px;background:<?= $typeBg[$p['type']] ?>;color:<?= $typeColors[$p['type']] ?>"><?= ucfirst($p['type']) ?></span></td>
          <td style="font-size:.82rem;text-transform:capitalize"><?= h($p['category']) ?></td>
          <td style="font-size:.82rem;color:var(--gray-600)"><?= h($p['poster_name'] ?? $p['student_name'] ?? '—') ?></td>
          <td>
            <select onchange="location.href='?setstatus='+this.value+'&id=<?= $p['id'] ?>'" style="font-size:.75rem;padding:.2rem .4rem;border:1px solid var(--gray-200);border-radius:4px;cursor:pointer;background:transparent">
              <?php foreach (['open'=>'Open','claimed'=>'Claimed','closed'=>'Closed'] as $sv=>$sl): ?>
              <option value="<?= $sv ?>" <?= $p['status']===$sv?'selected':'' ?>><?= $sl ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td style="text-align:center">
            <?php if ($p['is_approved']): ?>
              <a href="?reject=<?= $p['id'] ?>" title="Click to unapprove"><span class="badge badge-published">Yes</span></a>
            <?php else: ?>
              <a href="?approve=<?= $p['id'] ?>" title="Click to approve"><span class="badge badge-pending">Pending</span></a>
            <?php endif; ?>
          </td>
          <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($p['created_at'])) ?></td>
          <td style="text-align:right;white-space:nowrap">
            <a href="?action=view&id=<?= $p['id'] ?>"   class="btn btn-sm btn-ghost"><i data-feather="eye"     class="icon-xs"></i></a>
            <a href="?action=edit&id=<?= $p['id'] ?>"   class="btn btn-sm btn-ghost"><i data-feather="edit-2"  class="icon-xs"></i></a>
            <a href="?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete this post?')"><i data-feather="trash-2" class="icon-xs"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$posts): ?>
        <tr><td colspan="9" style="text-align:center;padding:2rem;color:var(--gray-400)">No posts found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
