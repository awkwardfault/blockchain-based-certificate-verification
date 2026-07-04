<?php
$pageTitle = 'Notice Board';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

// ── Remove attachment ──────────────────────────────────────────────────────
if (isset($_GET['remove_attach']) && $id) {
    $n = db_one("SELECT attachment FROM notices WHERE id=?", [$id]);
    if ($n && $n['attachment']) {
        $fp = __DIR__ . '/..' . $n['attachment'];
        if (is_file($fp)) @unlink($fp);
    }
    db_exec("UPDATE notices SET attachment=NULL, attachment_name=NULL WHERE id=?", [$id]);
    flash('notice_msg','Attachment removed.','success');
    header("Location: notices.php?action=edit&id=$id"); exit;
}

// ── Save ───────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $content     = trim($_POST['content'] ?? '');
    $category    = $_POST['category'] ?? 'general';
    $priority    = $_POST['priority'] ?? 'normal';
    $is_published= isset($_POST['is_published']) ? 1 : 0;
    $expires_at  = trim($_POST['expires_at'] ?? '') ?: null;

    // Handle PDF/file upload
    $existingAttach = $id ? (db_one("SELECT attachment FROM notices WHERE id=?",[$id])['attachment'] ?? null) : null;
    $existingName   = $id ? (db_one("SELECT attachment_name FROM notices WHERE id=?",[$id])['attachment_name'] ?? null) : null;
    $fileUp = handleFileUpload('attachment_file', 'notices', $existingAttach);

    if ($fileUp['error']) { $error = $fileUp['error']; }

    $attachPath = $fileUp['path'];
    $attachName = $fileUp['name'] ?? $existingName;

    if (!$title || !$content) {
        $error = 'Title and content are required.';
    } elseif (!$error) {
        if ($id) {
            db_exec("UPDATE notices SET title=?,content=?,category=?,priority=?,is_published=?,expires_at=?,attachment=?,attachment_name=? WHERE id=?",
                [$title,$content,$category,$priority,$is_published,$expires_at,$attachPath,$attachName,$id]);
            flash('notice_msg','Notice updated.','success');
        } else {
            db_exec("INSERT INTO notices (title,content,category,priority,is_published,expires_at,attachment,attachment_name,created_by) VALUES (?,?,?,?,?,?,?,?,?)",
                [$title,$content,$category,$priority,$is_published,$expires_at,$attachPath,$attachName,$_SESSION['user_id']]);
            flash('notice_msg','Notice published.','success');
        }
        header('Location: notices.php'); exit;
    }
}

// ── Delete ─────────────────────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    $n = db_one("SELECT attachment FROM notices WHERE id=?", [$id]);
    if ($n && $n['attachment']) {
        $fp = __DIR__ . '/..' . $n['attachment'];
        if (is_file($fp)) @unlink($fp);
    }
    db_exec("DELETE FROM notices WHERE id=?", [$id]);
    flash('notice_msg','Notice deleted.','success');
    header('Location: notices.php'); exit;
}

if ($action === 'toggle' && $id) {
    db_exec("UPDATE notices SET is_published = NOT is_published WHERE id=?", [$id]);
    header('Location: notices.php'); exit;
}

$editNotice = ($action === 'edit' && $id) ? db_one("SELECT * FROM notices WHERE id=?", [$id]) : null;
$notices    = db_all("SELECT n.*, u.full_name AS author FROM notices n LEFT JOIN users u ON u.id=n.created_by ORDER BY n.created_at DESC");

$priorityColors = ['urgent'=>'#DC2626','important'=>'#D97706','normal'=>'#059669'];
$priorityBg     = ['urgent'=>'#fee2e2','important'=>'#fef3c7','normal'=>'#d1fae5'];
?>

<?php $f = flash('notice_msg'); if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:<?= ($action==='new'||$editNotice) ? '1fr 420px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <!-- List -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">All Notices (<?= count($notices) ?>)</h3>
      <?php if (!($action==='new'||$editNotice)): ?>
      <a href="?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> New Notice</a>
      <?php endif; ?>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th>Title</th><th>Category</th><th>Priority</th><th>Attach</th><th>Status</th><th>Expires</th><th>Date</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($notices as $n): ?>
          <tr>
            <td style="font-weight:600;color:var(--gray-900);max-width:220px">
              <a href="<?= SITE_URL ?>/pages/notice-board.php?id=<?= $n['id'] ?>" target="_blank" style="color:var(--gray-900)"><?= h($n['title']) ?></a>
            </td>
            <td><span style="font-size:.8rem;text-transform:capitalize"><?= h($n['category']) ?></span></td>
            <td>
              <span style="font-size:.7rem;font-weight:700;text-transform:uppercase;padding:.15rem .5rem;border-radius:999px;background:<?= $priorityBg[$n['priority']] ?>;color:<?= $priorityColors[$n['priority']] ?>">
                <?= ucfirst($n['priority']) ?>
              </span>
            </td>
            <td>
              <?php if ($n['attachment']): ?>
              <a href="<?= SITE_URL . h($n['attachment']) ?>" target="_blank" title="<?= h($n['attachment_name'] ?? 'Download') ?>" style="color:var(--indigo-600);display:flex;align-items:center;gap:.3rem;font-size:.78rem">
                <i data-feather="file" class="icon-xs"></i> PDF
              </a>
              <?php else: ?>
              <span style="color:var(--gray-300);font-size:.78rem">—</span>
              <?php endif; ?>
            </td>
            <td>
              <a href="?action=toggle&id=<?= $n['id'] ?>" title="Click to toggle">
                <?= $n['is_published']
                  ? '<span class="badge badge-published">Published</span>'
                  : '<span class="badge badge-draft">Draft</span>' ?>
              </a>
            </td>
            <td style="font-size:.78rem;color:var(--gray-400)"><?= $n['expires_at'] ? date('M j, Y', strtotime($n['expires_at'])) : '—' ?></td>
            <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($n['created_at'])) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="edit-2" class="icon-xs"></i></a>
              <a href="?action=delete&id=<?= $n['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete this notice and its attachment?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$notices): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--gray-400)">No notices yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Form -->
  <?php if ($action==='new' || $editNotice): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
    <h3 style="font-size:1rem;margin-bottom:1rem"><?= $editNotice ? 'Edit Notice' : 'New Notice' ?></h3>
    <form method="post" enctype="multipart/form-data" data-validate>
      <div class="form-group">
        <label class="form-label">Title <span style="color:#ef4444">*</span></label>
        <input type="text" name="title" class="form-control" required value="<?= h($editNotice['title'] ?? '') ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category" class="form-control">
            <?php foreach (['academic'=>'Academic','administrative'=>'Administrative','exam'=>'Exam','scholarship'=>'Scholarship','general'=>'General'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($editNotice['category'] ?? 'general') === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Priority</label>
          <select name="priority" class="form-control">
            <?php foreach (['normal'=>'Normal','important'=>'Important','urgent'=>'Urgent'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($editNotice['priority'] ?? 'normal') === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Content <span style="color:#ef4444">*</span></label>
        <textarea name="content" class="form-control" rows="6" required><?= h($editNotice['content'] ?? '') ?></textarea>
      </div>

      <!-- PDF Attachment -->
      <div style="border:1px solid var(--gray-200);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem">
        <label class="form-label" style="margin-bottom:.5rem">
          <i data-feather="paperclip" class="icon-xs"></i> Attachment (PDF / DOC / DOCX, max 10MB)
        </label>
        <?php if ($editNotice && $editNotice['attachment']): ?>
        <div style="display:flex;align-items:center;gap:.75rem;padding:.65rem .85rem;background:var(--indigo-50);border-radius:var(--radius-sm);margin-bottom:.6rem">
          <i data-feather="file" style="color:var(--indigo-600);width:20px;height:20px;flex-shrink:0"></i>
          <div style="flex:1;min-width:0">
            <div style="font-size:.82rem;font-weight:600;color:var(--gray-800);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($editNotice['attachment_name'] ?? 'Attachment') ?></div>
            <a href="<?= SITE_URL . h($editNotice['attachment']) ?>" target="_blank" style="font-size:.72rem;color:var(--indigo-600)">View / Download</a>
          </div>
          <a href="?remove_attach=1&id=<?= $editNotice['id'] ?>" onclick="return confirm('Remove attachment?')" style="color:#ef4444;flex-shrink:0">
            <i data-feather="x" class="icon-xs"></i>
          </a>
        </div>
        <p style="font-size:.72rem;color:var(--gray-400);margin-bottom:.5rem">Upload a new file to replace the existing one:</p>
        <?php endif; ?>
        <input type="file" name="attachment_file" class="form-control" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
        <p style="font-size:.72rem;color:var(--gray-400);margin-top:.3rem">Students will see a download button on the public notice page.</p>
      </div>

      <div class="form-group">
        <label class="form-label">Expires On (optional)</label>
        <input type="date" name="expires_at" class="form-control" value="<?= $editNotice && $editNotice['expires_at'] ? date('Y-m-d', strtotime($editNotice['expires_at'])) : '' ?>">
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
        <input type="checkbox" name="is_published" id="is_published" <?= ($editNotice['is_published'] ?? 1) ? 'checked' : '' ?> style="width:16px;height:16px">
        <label for="is_published" style="font-size:.875rem;margin:0">Publish immediately</label>
      </div>
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1"><?= $editNotice ? 'Update Notice' : 'Publish Notice' ?></button>
        <a href="notices.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
