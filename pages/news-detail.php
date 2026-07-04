<?php
require_once __DIR__ . '/../includes/config.php';
$slug = $_GET['slug'] ?? '';
$post = $slug ? db_one("SELECT p.*, u.full_name AS author FROM posts p LEFT JOIN users u ON u.id=p.author_id WHERE p.slug=? AND p.status='published'", [$slug]) : null;
if (!$post) { header('Location: ' . SITE_URL . '/pages/news.php'); exit; }

// increment views
db_exec("UPDATE posts SET views = views + 1 WHERE id = ?", [$post['id']]);

$related = db_all("SELECT * FROM posts WHERE type=? AND slug!=? AND status='published' ORDER BY created_at DESC LIMIT 3", [$post['type'], $slug]);
$pageTitle = $post['title'];
require_once __DIR__ . '/../includes/header.php';
$thumbs = ['562774053-701939374585','481627834876-b7833e8f5570','571260899304-425eee4c7efc'];
?>

<div class="page-hero" style="padding:2.5rem 0">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <a href="<?= SITE_URL ?>/pages/news.php">News & Events</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span><?= ucfirst($post['type']) ?></span>
    </div>
  </div>
</div>

<section style="padding:3rem 0;background:var(--gray-50)">
  <div class="container" style="display:grid;grid-template-columns:2fr 1fr;gap:2.5rem;align-items:start">

    <article style="background:var(--white);border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--gray-200)">
      <img src="<?= $post['thumbnail'] ? h(resolveImageUrl($post['thumbnail'])) : "https://images.unsplash.com/photo-{$thumbs[0]}?w=900&q=80" ?>" alt="<?= h($post['title']) ?>" style="width:100%;height:320px;object-fit:cover">
      <div style="padding:2rem">
        <div style="display:flex;gap:.75rem;align-items:center;margin-bottom:1rem;flex-wrap:wrap">
          <span class="badge badge-published" style="background:var(--indigo-50);color:var(--indigo-700)"><?= ucfirst($post['type']) ?></span>
          <span style="font-size:.8rem;color:var(--gray-400)"><?= date('F j, Y', strtotime($post['created_at'])) ?></span>
          <?php if ($post['author']): ?>
          <span style="font-size:.8rem;color:var(--gray-400)">By <?= h($post['author']) ?></span>
          <?php endif; ?>
          <span style="font-size:.8rem;color:var(--gray-400);margin-left:auto"><i data-feather="eye" class="icon-xs"></i> <?= number_format($post['views']) ?> views</span>
        </div>

        <?php if ($post['event_date']): ?>
        <div style="background:var(--amber-100);border-radius:var(--radius-sm);padding:1rem;margin-bottom:1.5rem;display:flex;gap:2rem;flex-wrap:wrap">
          <div>
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#92400e;margin-bottom:.2rem">Date & Time</div>
            <div style="font-weight:600;color:var(--gray-800)"><?= date('F j, Y — g:i A', strtotime($post['event_date'])) ?></div>
          </div>
          <?php if ($post['event_venue']): ?>
          <div>
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#92400e;margin-bottom:.2rem">Venue</div>
            <div style="font-weight:600;color:var(--gray-800)"><?= h($post['event_venue']) ?></div>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <h1 style="font-size:1.8rem;margin-bottom:1.5rem"><?= h($post['title']) ?></h1>
        <div style="color:var(--gray-700);line-height:1.8;font-size:.95rem" class="post-content">
          <?= $post['content'] ?>
        </div>

        <div style="margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--gray-100);display:flex;gap:.5rem;align-items:center">
          <span style="font-size:.8rem;color:var(--gray-400);font-weight:600">Share:</span>
          <a href="#" class="btn btn-ghost btn-sm"><i data-feather="facebook"></i></a>
          <a href="#" class="btn btn-ghost btn-sm"><i data-feather="twitter"></i></a>
          <a href="#" class="btn btn-ghost btn-sm"><i data-feather="linkedin"></i></a>
        </div>
      </div>
    </article>

    <!-- Sidebar -->
    <div>
      <div style="background:var(--white);border-radius:var(--radius-md);padding:1.5rem;border:1px solid var(--gray-200);margin-bottom:1.25rem">
        <h3 style="font-size:1rem;margin-bottom:1rem">Related Posts</h3>
        <?php foreach ($related as $r):
          $rt = $thumbs[array_rand($thumbs)];
        ?>
        <a href="?slug=<?= h($r['slug']) ?>" style="display:flex;gap:.75rem;padding:.75rem 0;border-bottom:1px solid var(--gray-100);text-decoration:none">
          <img src="https://images.unsplash.com/photo-<?= $rt ?>?w=80&q=60" alt="" style="width:64px;height:64px;border-radius:var(--radius-sm);object-fit:cover;flex-shrink:0">
          <div>
            <div style="font-size:.82rem;font-weight:600;color:var(--gray-800);line-height:1.3;margin-bottom:.2rem"><?= h($r['title']) ?></div>
            <div style="font-size:.75rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($r['created_at'])) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
        <?php if (!$related): ?>
        <p style="font-size:.875rem;color:var(--gray-400)">No related posts.</p>
        <?php endif; ?>
      </div>

      <a href="<?= SITE_URL ?>/pages/admission.php" style="display:block;background:linear-gradient(135deg,var(--indigo-700),var(--teal-600));border-radius:var(--radius-md);padding:1.75rem;color:var(--white);text-align:center;text-decoration:none">
        <i data-feather="user-plus" style="width:32px;height:32px;margin-bottom:.75rem"></i>
        <div style="font-weight:700;font-size:1.1rem;margin-bottom:.3rem">Apply Now</div>
        <div style="font-size:.85rem;opacity:.8">Fall 2025 Admissions Open</div>
      </a>
    </div>

  </div>
</section>

<style>
.post-content p { margin-bottom: 1rem; }
.post-content strong { color: var(--gray-900); }
.post-content h2, .post-content h3 { margin: 1.5rem 0 .75rem; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
