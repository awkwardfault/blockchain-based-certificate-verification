<?php
$pageTitle = 'Notice Board';
require_once __DIR__ . '/../includes/config.php';

$category = $_GET['category'] ?? '';
$search   = trim($_GET['q'] ?? '');
$id       = (int)($_GET['id'] ?? 0);

$where  = ['n.is_published = 1', '(n.expires_at IS NULL OR n.expires_at > NOW())'];
$params = [];
if ($category) { $where[] = 'n.category = ?'; $params[] = $category; }
if ($search)   { $where[] = '(n.title LIKE ? OR n.content LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$notices = db_all("SELECT n.*, u.full_name AS author FROM notices n
                   LEFT JOIN users u ON u.id = n.created_by
                   WHERE " . implode(' AND ', $where) . "
                   ORDER BY n.priority DESC, n.published_at DESC", $params);

$viewNotice = $id ? db_one("SELECT n.*, u.full_name AS author FROM notices n
                             LEFT JOIN users u ON u.id = n.created_by
                             WHERE n.id = ? AND n.is_published = 1", [$id]) : null;

$priorityColors = ['urgent'=>'#DC2626','important'=>'#D97706','normal'=>'#059669'];
$priorityBg     = ['urgent'=>'#fee2e2','important'=>'#fef3c7','normal'=>'#d1fae5'];
$categoryIcons  = ['academic'=>'book-open','administrative'=>'briefcase','exam'=>'edit-3','scholarship'=>'award','general'=>'bell'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Notice Board</span>
    </div>
    <h1>Notice Board</h1>
    <p>Official notices, circulars and announcements from Varendra University.</p>
  </div>
</div>

<section style="padding:3rem 0;background:var(--gray-50);min-height:60vh">
  <div class="container">

    <?php if ($viewNotice): ?>
    <!-- ── Single Notice View ───────────────────────────────────────────── -->
    <div style="max-width:760px;margin:0 auto">
      <a href="notice-board.php" class="btn btn-ghost btn-sm" style="margin-bottom:1.25rem">
        <i data-feather="arrow-left" class="icon-xs"></i> Back to All Notices
      </a>
      <div style="background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--gray-200);overflow:hidden">
        <!-- Priority bar -->
        <div style="height:4px;background:<?= $priorityColors[$viewNotice['priority']] ?>"></div>
        <div style="padding:2rem 2rem 1.5rem">
          <!-- Meta -->
          <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:1rem">
            <span style="padding:.2rem .75rem;border-radius:999px;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;background:<?= $priorityBg[$viewNotice['priority']] ?>;color:<?= $priorityColors[$viewNotice['priority']] ?>">
              <?= ucfirst($viewNotice['priority']) ?>
            </span>
            <span style="padding:.2rem .75rem;border-radius:999px;font-size:.72rem;font-weight:700;text-transform:uppercase;background:var(--indigo-50);color:var(--indigo-600)">
              <?= ucfirst($viewNotice['category']) ?>
            </span>
            <span style="font-size:.8rem;color:var(--gray-400);margin-left:auto">
              <?= date('F j, Y', strtotime($viewNotice['published_at'])) ?>
            </span>
          </div>
          <h1 style="font-size:1.6rem;margin-bottom:1.25rem;line-height:1.3"><?= h($viewNotice['title']) ?></h1>
          <div style="font-size:.95rem;line-height:1.8;color:var(--gray-700);white-space:pre-wrap"><?= h($viewNotice['content']) ?></div>

          <?php if (!empty($viewNotice['attachment'])): ?>
          <div style="margin-top:1.5rem;padding:1rem 1.25rem;background:var(--indigo-50);border-radius:var(--radius-md);border:1px solid var(--indigo-100);display:flex;align-items:center;gap:1rem">
            <div style="width:44px;height:44px;background:var(--indigo-600);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i data-feather="file" style="width:20px;height:20px;color:#fff"></i>
            </div>
            <div style="flex:1;min-width:0">
              <div style="font-size:.85rem;font-weight:700;color:var(--gray-900);margin-bottom:.1rem">Attachment</div>
              <div style="font-size:.78rem;color:var(--gray-500);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($viewNotice['attachment_name'] ?? 'Download Document') ?></div>
            </div>
            <a href="<?= SITE_URL . h($viewNotice['attachment']) ?>" target="_blank" download class="btn btn-primary btn-sm" style="flex-shrink:0">
              <i data-feather="download" class="icon-xs"></i> Download PDF
            </a>
          </div>
          <?php endif; ?>
          <?php if ($viewNotice['expires_at']): ?>
          <div style="margin-top:1.5rem;padding:.75rem 1rem;background:var(--amber-100);border-radius:var(--radius-sm);font-size:.85rem;color:#92400e;display:flex;gap:.4rem;align-items:center">
            <i data-feather="clock" class="icon-xs"></i>
            Notice valid until: <?= date('F j, Y', strtotime($viewNotice['expires_at'])) ?>
          </div>
          <?php endif; ?>
          <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem">
            <span style="font-size:.8rem;color:var(--gray-400)">Posted by: <?= h($viewNotice['author'] ?? 'Administration') ?></span>
            <a href="notice-board.php" class="btn btn-ghost btn-sm"><i data-feather="list" class="icon-xs"></i> All Notices</a>
          </div>
        </div>
      </div>
    </div>

    <?php else: ?>
    <!-- ── Notice Listing ──────────────────────────────────────────────── -->
    <div style="display:grid;grid-template-columns:240px 1fr;gap:1.5rem;align-items:start">

      <!-- Sidebar filters -->
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.25rem;position:sticky;top:84px">
        <form method="get" style="margin-bottom:1.25rem">
          <div style="position:relative">
            <i data-feather="search" style="position:absolute;left:.65rem;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none"></i>
            <input type="text" name="q" value="<?= h($search) ?>" class="form-control" style="padding-left:2.2rem;font-size:.85rem" placeholder="Search notices…">
          </div>
          <?php if ($category): ?><input type="hidden" name="category" value="<?= h($category) ?>"><?php endif; ?>
        </form>

        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--gray-400);margin-bottom:.6rem">Categories</div>
        <a href="notice-board.php<?= $search ? "?q=$search" : '' ?>" style="display:flex;align-items:center;gap:.5rem;padding:.5rem .6rem;border-radius:var(--radius-sm);font-size:.875rem;margin-bottom:.2rem;background:<?= !$category ? 'var(--indigo-50)' : 'transparent' ?>;color:<?= !$category ? 'var(--indigo-600)' : 'var(--gray-700)' ?>">
          <i data-feather="grid" class="icon-xs"></i> All Notices
          <span style="margin-left:auto;font-size:.7rem;font-weight:700;background:var(--gray-100);padding:.1rem .4rem;border-radius:4px"><?= count($notices) ?></span>
        </a>
        <?php
        $cats = db_all("SELECT category, COUNT(*) c FROM notices WHERE is_published=1 GROUP BY category");
        foreach ($cats as $cat):
          $icon = $categoryIcons[$cat['category']] ?? 'file';
          $active = $category === $cat['category'];
        ?>
        <a href="?category=<?= h($cat['category']) ?><?= $search ? "&q=$search" : '' ?>" style="display:flex;align-items:center;gap:.5rem;padding:.5rem .6rem;border-radius:var(--radius-sm);font-size:.875rem;margin-bottom:.2rem;background:<?= $active ? 'var(--indigo-50)' : 'transparent' ?>;color:<?= $active ? 'var(--indigo-600)' : 'var(--gray-700)' ?>">
          <i data-feather="<?= $icon ?>" class="icon-xs"></i> <?= ucfirst($cat['category']) ?>
          <span style="margin-left:auto;font-size:.7rem;font-weight:700;background:var(--gray-100);padding:.1rem .4rem;border-radius:4px"><?= $cat['c'] ?></span>
        </a>
        <?php endforeach; ?>

        <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--gray-100)">
          <a href="<?= SITE_URL ?>/pages/track-application.php" style="display:flex;align-items:center;gap:.5rem;padding:.65rem .75rem;background:var(--indigo-600);color:#fff;border-radius:var(--radius-sm);font-size:.82rem;font-weight:600;text-decoration:none">
            <i data-feather="search" class="icon-xs"></i> Track My Application
          </a>
        </div>
      </div>

      <!-- Notice list -->
      <div>
        <?php if (!$notices): ?>
        <div style="text-align:center;padding:4rem 0;background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
          <i data-feather="bell-off" style="width:48px;height:48px;color:var(--gray-300);margin-bottom:1rem"></i>
          <p style="color:var(--gray-500)">No notices found.</p>
        </div>
        <?php endif; ?>

        <?php foreach ($notices as $n): ?>
        <a href="?id=<?= $n['id'] ?>" style="display:block;text-decoration:none;margin-bottom:.75rem">
          <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);border-left:4px solid <?= $priorityColors[$n['priority']] ?>;padding:1.25rem;transition:all .2s" onmouseover="this.style.boxShadow='var(--shadow-md)';this.style.transform='translateY(-1px)'" onmouseout="this.style.boxShadow='';this.style.transform=''">
            <div style="display:flex;gap:.6rem;align-items:flex-start;flex-wrap:wrap">
              <div style="flex:1;min-width:0">
                <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:.5rem;flex-wrap:wrap">
                  <span style="font-size:.7rem;font-weight:700;text-transform:uppercase;padding:.15rem .55rem;border-radius:999px;background:<?= $priorityBg[$n['priority']] ?>;color:<?= $priorityColors[$n['priority']] ?>">
                    <?= ucfirst($n['priority']) ?>
                  </span>
                  <span style="font-size:.7rem;font-weight:600;text-transform:uppercase;padding:.15rem .55rem;border-radius:999px;background:var(--indigo-50);color:var(--indigo-600)">
                    <?= ucfirst($n['category']) ?>
                  </span>
                </div>
                <h3 style="font-size:1rem;color:var(--gray-900);margin-bottom:.35rem;line-height:1.35"><?= h($n['title']) ?></h3>
                <p style="font-size:.84rem;color:var(--gray-500);overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;margin:0"><?= h($n['content']) ?></p>
                <?php if (!empty($n['attachment'])): ?>
                <div style="margin-top:.4rem;display:flex;align-items:center;gap:.3rem;font-size:.72rem;color:var(--indigo-600);font-weight:600">
                  <i data-feather="paperclip" class="icon-xs"></i> PDF Attachment
                </div>
                <?php endif; ?>
              </div>
              <div style="flex-shrink:0;text-align:right">
                <div style="font-size:.75rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($n['published_at'])) ?></div>
                <?php if ($n['expires_at'] && strtotime($n['expires_at']) < strtotime('+3 days')): ?>
                <div style="font-size:.7rem;color:#DC2626;margin-top:.2rem;font-weight:600">Expiring soon</div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
