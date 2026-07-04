<?php
$pageTitle = 'News & Events';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type        = $_POST['type'] ?? 'news';
    $title       = trim($_POST['title'] ?? '');
    $excerpt     = trim($_POST['excerpt'] ?? '');
    $content     = $_POST['content'] ?? '';
    $event_date  = trim($_POST['event_date'] ?? '') ?: null;
    $event_venue = trim($_POST['event_venue'] ?? '');
    $status      = $_POST['status'] ?? 'published';
    $slug        = slugify($title);
    $thumb_url_input = trim($_POST['thumbnail_url'] ?? '');

    $existingThumb = $id ? (db_one("SELECT thumbnail FROM posts WHERE id=?", [$id])['thumbnail'] ?? null) : null;
    $upload = handleImageUpload('thumbnail_file', 'posts', $existingThumb);
    $thumbnail = $upload['path'];
    if (!$_FILES['thumbnail_file']['name'] && $thumb_url_input) {
        $thumbnail = $thumb_url_input;
    }

    if (!$title) {
        $error = 'Title is required.';
    } elseif ($upload['error']) {
        $error = $upload['error'];
    } else {
        if ($id) {
            db_exec("UPDATE posts SET type=?, title=?, slug=?, excerpt=?, content=?, event_date=?, event_venue=?, status=?, author_id=?, thumbnail=? WHERE id=?",
                [$type, $title, $slug, $excerpt, $content, $event_date, $event_venue, $status, $_SESSION['user_id'], $thumbnail, $id]);
            flash('post_msg', 'Post updated successfully.', 'success');
        } else {
            db_exec("INSERT INTO posts (type, title, slug, excerpt, content, event_date, event_venue, status, author_id, thumbnail) VALUES (?,?,?,?,?,?,?,?,?,?)",
                [$type, $title, $slug, $excerpt, $content, $event_date, $event_venue, $status, $_SESSION['user_id'], $thumbnail]);
            flash('post_msg', 'Post created successfully.', 'success');
        }
        header('Location: posts.php');
        exit;
    }
}

if ($action === 'delete' && $id) {
    db_exec("DELETE FROM posts WHERE id=?", [$id]);
    flash('post_msg', 'Post deleted.', 'success');
    header('Location: posts.php');
    exit;
}

$editPost = ($action === 'edit' && $id) ? db_one("SELECT * FROM posts WHERE id=?", [$id]) : null;
$posts    = db_all("SELECT * FROM posts ORDER BY created_at DESC");
?>

<?php $f = flash('post_msg'); if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<?php if ($action==='new' || $editPost): ?>

  <!-- Full-width editor -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.75rem;max-width:800px">
    <h3 style="font-size:1.05rem;margin-bottom:1.25rem"><?= $editPost ? 'Edit Post' : 'New Post' ?></h3>
    <form method="post" data-validate enctype="multipart/form-data">
      <?php if ($editPost && $editPost['thumbnail']): ?>
      <div class="form-group">
        <img src="<?= h(resolveImageUrl($editPost['thumbnail'])) ?>" alt="Current thumbnail" style="width:100%;max-height:180px;object-fit:cover;border-radius:var(--radius-sm);border:1px solid var(--gray-200)">
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">Thumbnail — Upload File</label>
        <input type="file" name="thumbnail_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
      </div>
      <div class="form-group">
        <label class="form-label">— or — Thumbnail URL</label>
        <input type="url" name="thumbnail_url" class="form-control" placeholder="https://images.unsplash.com/..." value="<?= h(($editPost['thumbnail'] ?? '') && !str_starts_with($editPost['thumbnail'] ?? '', '/assets/') ? $editPost['thumbnail'] : '') ?>">
        <p style="font-size:.72rem;color:var(--gray-400);margin-top:.3rem">Leave blank to use an automatic placeholder image on the site.</p>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Type</label>
          <select name="type" class="form-control">
            <?php foreach (['news'=>'News','event'=>'Event','announcement'=>'Announcement'] as $val=>$lbl): ?>
            <option value="<?= $val ?>" <?= ($editPost['type'] ?? 'news') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <option value="published" <?= ($editPost['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= ($editPost['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Title <span style="color:#ef4444">*</span></label>
        <input type="text" name="title" class="form-control" required value="<?= h($editPost['title'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Excerpt (short summary)</label>
        <textarea name="excerpt" class="form-control" rows="2"><?= h($editPost['excerpt'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Content (HTML allowed)</label>
        <textarea name="content" class="form-control" rows="8"><?= h($editPost['content'] ?? '') ?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Event Date (if event)</label>
          <input type="datetime-local" name="event_date" class="form-control" value="<?= $editPost && $editPost['event_date'] ? date('Y-m-d\TH:i', strtotime($editPost['event_date'])) : '' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Event Venue</label>
          <input type="text" name="event_venue" class="form-control" value="<?= h($editPost['event_venue'] ?? '') ?>">
        </div>
      </div>
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1">Save Post</button>
        <a href="posts.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>

<?php else: ?>

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">All Posts (<?= count($posts) ?>)</h3>
      <a href="?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> New Post</a>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th></th><th>Title</th><th>Type</th><th>Status</th><th>Views</th><th>Date</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($posts as $p): ?>
          <tr>
            <td style="width:56px">
              <?php if ($p['thumbnail']): ?>
              <img src="<?= h(resolveImageUrl($p['thumbnail'])) ?>" alt="" style="width:48px;height:36px;border-radius:6px;object-fit:cover">
              <?php else: ?>
              <div style="width:48px;height:36px;border-radius:6px;background:var(--gray-100);display:flex;align-items:center;justify-content:center;color:var(--gray-300)"><i data-feather="image" class="icon-xs"></i></div>
              <?php endif; ?>
            </td>
            <td style="font-weight:600;color:var(--gray-900);max-width:320px"><?= h($p['title']) ?></td>
            <td><span class="badge badge-reviewing" style="text-transform:capitalize"><?= h($p['type']) ?></span></td>
            <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
            <td><?= number_format($p['views']) ?></td>
            <td><?= date('M j, Y', strtotime($p['created_at'])) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="<?= SITE_URL ?>/pages/news-detail.php?slug=<?= h($p['slug']) ?>" target="_blank" class="btn btn-sm btn-ghost"><i data-feather="eye" class="icon-xs"></i></a>
              <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="edit-2" class="icon-xs"></i></a>
              <a href="?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete this post?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$posts): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--gray-400)">No posts yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
