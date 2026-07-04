<?php
$pageTitle = 'Gallery';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title     = trim($_POST['title'] ?? '');
    $image_url_input = trim($_POST['image_url'] ?? '');
    $category  = trim($_POST['category'] ?? 'campus');

    $upload = handleImageUpload('image_file', 'gallery', null);
    $image_url = $upload['path'] ?: $image_url_input;

    if ($upload['error']) {
        flash('gal_msg', $upload['error'], 'error');
    } elseif (!$image_url) {
        flash('gal_msg', 'Please upload an image or provide an image URL.', 'error');
    } else {
        db_exec("INSERT INTO gallery (title, image_url, category) VALUES (?,?,?)", [$title, $image_url, $category]);
        flash('gal_msg', 'Image added to gallery.', 'success');
    }
    header('Location: gallery.php');
    exit;
}

if (isset($_GET['delete'])) {
    db_exec("DELETE FROM gallery WHERE id=?", [(int)$_GET['delete']]);
    flash('gal_msg', 'Image deleted.', 'success');
    header('Location: gallery.php');
    exit;
}

$images = db_all("SELECT * FROM gallery ORDER BY created_at DESC");

// Helper: append Unsplash sizing param only when safe to do so
function galleryThumb(string $url, int $w = 300): string {
    $resolved = resolveImageUrl($url);
    if (str_contains($resolved, 'images.unsplash.com')) {
        $resolved .= (str_contains($resolved, '?') ? '&' : '?') . 'w=' . $w;
    }
    return $resolved;
}
?>

<?php $f = flash('gal_msg'); if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 360px;gap:1.5rem;align-items:start">

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.25rem">
    <h3 style="font-size:1rem;margin-bottom:1rem">Gallery (<?= count($images) ?> images)</h3>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem">
      <?php foreach ($images as $img): ?>
      <div style="position:relative;border-radius:var(--radius-sm);overflow:hidden;border:1px solid var(--gray-200)">
        <img src="<?= h(galleryThumb($img['image_url'])) ?>" alt="<?= h($img['title']) ?>" style="width:100%;height:140px;object-fit:cover">
        <div style="padding:.6rem;background:var(--white)">
          <div style="font-size:.8rem;font-weight:600;color:var(--gray-800);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($img['title'] ?: 'Untitled') ?></div>
          <div style="font-size:.7rem;color:var(--gray-400);text-transform:capitalize"><?= h($img['category']) ?></div>
        </div>
        <a href="?delete=<?= $img['id'] ?>" onclick="return confirm('Delete this image?')" style="position:absolute;top:.4rem;right:.4rem;width:28px;height:28px;background:rgba(0,0,0,.6);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff">
          <i data-feather="trash-2" class="icon-xs"></i>
        </a>
      </div>
      <?php endforeach; ?>
      <?php if (!$images): ?>
      <p style="color:var(--gray-400);grid-column:1/-1;text-align:center">No images yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem">
    <h3 style="font-size:1rem;margin-bottom:1rem">Add Image</h3>
    <form method="post" data-validate enctype="multipart/form-data">
      <div class="form-group">
        <label class="form-label">Upload Image File</label>
        <input type="file" name="image_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
      </div>
      <div class="form-group">
        <label class="form-label">— or — Image URL</label>
        <input type="url" name="image_url" class="form-control" placeholder="https://images.unsplash.com/...">
      </div>
      <div class="form-group">
        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-control" placeholder="Library Building">
      </div>
      <div class="form-group">
        <label class="form-label">Category</label>
        <select name="category" class="form-control">
          <option value="campus">Campus</option>
          <option value="academic">Academic</option>
          <option value="sports">Sports</option>
          <option value="events">Events</option>
          <option value="student-life">Student Life</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%">Add to Gallery</button>
    </form>
    <p style="font-size:.78rem;color:var(--gray-400);margin-top:1rem">Upload a file directly, or paste an external image URL (e.g. from Unsplash). If you upload a file, it takes priority.</p>
  </div>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
