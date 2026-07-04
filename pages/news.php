<?php
$pageTitle = 'News & Events';
require_once __DIR__ . '/../includes/config.php';

$type   = $_GET['type'] ?? '';
$params = [];
$where  = ["status = 'published'"];
if ($type) { $where[] = 'type = ?'; $params[] = $type; }

$posts = db_all("SELECT * FROM posts WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC", $params);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>News & Events</span>
    </div>
    <h1>News & Events</h1>
    <p>Stay up to date with the latest happenings at Varendra University.</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50)">
  <div class="container">
    <!-- Filter tabs -->
    <div style="display:flex;gap:.5rem;margin-bottom:2rem;flex-wrap:wrap">
      <?php foreach ([''=>'All','news'=>'News','event'=>'Events','announcement'=>'Announcements'] as $val => $label): ?>
      <a href="?type=<?= $val ?>" class="btn btn-sm <?= $type === $val ? 'btn-primary' : 'btn-ghost' ?>">
        <?= $label ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem">
      <?php
      $thumbs = ['562774053-701939374585','481627834876-b7833e8f5570','571260899304-425eee4c7efc','532094349884-543559c0c4bb','522202176988-66273c2fd55f'];
      foreach ($posts as $i => $post):
        $thumb = "https://images.unsplash.com/photo-{$thumbs[$i % count($thumbs)]}?w=600&q=70";
      ?>
      <article class="news-card">
        <div class="news-thumb">
          <img src="<?= $post['thumbnail'] ? h(resolveImageUrl($post['thumbnail'])) : $thumb ?>" alt="<?= h($post['title']) ?>" loading="lazy">
          <span class="news-type-badge <?= $post['type'] ?>"><?= ucfirst($post['type']) ?></span>
        </div>
        <div class="news-body">
          <div class="news-meta">
            <span><?= date('M j, Y', strtotime($post['created_at'])) ?></span>
            <?php if ($post['event_date']): ?>
            <span><i data-feather="map-pin" class="icon-xs"></i> <?= h($post['event_venue']) ?></span>
            <?php endif; ?>
          </div>
          <h3><?= h($post['title']) ?></h3>
          <p><?= h($post['excerpt']) ?></p>
          <a href="<?= SITE_URL ?>/pages/news-detail.php?slug=<?= h($post['slug']) ?>" class="news-read-more">
            Read More <i data-feather="arrow-right" class="icon-xs"></i>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <?php if (!$posts): ?>
    <div style="text-align:center;padding:4rem 0">
      <p style="color:var(--gray-500)">No posts found.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
