<?php
$pageTitle = 'Gallery';
require_once __DIR__ . '/../includes/config.php';

$category = $_GET['category'] ?? '';
$params   = [];
$sql      = "SELECT * FROM gallery";
if ($category) { $sql .= " WHERE category = ?"; $params[] = $category; }
$sql .= " ORDER BY created_at DESC";

$gallery    = db_all($sql, $params);
$categories = db_all("SELECT DISTINCT category FROM gallery ORDER BY category");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Gallery</span>
    </div>
    <h1>Campus Gallery</h1>
    <p>A glimpse into life at Varendra University.</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50)">
  <div class="container">

    <div style="display:flex;gap:.5rem;margin-bottom:2rem;flex-wrap:wrap">
      <a href="gallery.php" class="btn btn-sm <?= !$category ? 'btn-primary' : 'btn-ghost' ?>">All</a>
      <?php foreach ($categories as $c): ?>
      <a href="?category=<?= h($c['category']) ?>" class="btn btn-sm <?= $category === $c['category'] ? 'btn-primary' : 'btn-ghost' ?>" style="text-transform:capitalize"><?= h(str_replace('-', ' ', $c['category'])) ?></a>
      <?php endforeach; ?>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem">
      <?php foreach ($gallery as $img): ?>
      <div class="gallery-item" style="height:240px;" data-lightbox="<?= h(resolveImageUrl($img['image_url'])) ?>">
        <img src="<?= h(imageThumb($img['image_url'])) ?>" alt="<?= h($img['title']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover">
        <div class="gallery-overlay"><span><?= h($img['title']) ?></span></div>
      </div>
      <?php endforeach; ?>

      <?php if (!$gallery): ?>
      <div style="grid-column:1/-1;text-align:center;padding:3rem 0;color:var(--gray-400)">No images found in this category.</div>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="lightbox" id="lightbox">
  <div id="lbClose" class="lightbox-close"><i data-feather="x"></i></div>
  <img id="lbImg" src="" alt="Gallery image">
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

