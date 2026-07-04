<?php
$pageTitle = 'Lost & Found';
require_once __DIR__ . '/../includes/config.php';

$isStudent    = isset($_SESSION['user_id']) && $_SESSION['role'] === 'student';
$isAdmin      = isAdmin();
$currentUserId= $_SESSION['user_id'] ?? 0;

// ── Delete: ONLY admin can delete, students cannot ────────────────────────
if (isset($_GET['delete'])) {
    if (!$isAdmin) {
        flash('lf_pub','Once submitted, posts can only be deleted by admin. Please contact the university office.','error');
        header('Location: lost-found.php'); exit;
    }
    $pid  = (int)$_GET['delete'];
    $post = db_one("SELECT posted_by, image FROM lost_found WHERE id=?", [$pid]);
    if ($post) {
        if ($post['image'] && str_starts_with($post['image'],'/assets/')) {
            $fp = __DIR__ . '/../' . ltrim($post['image'],'/');
            if (is_file($fp)) @unlink($fp);
        }
        db_exec("DELETE FROM lost_found WHERE id=?", [$pid]);
        flash('lf_pub','Post deleted.','success');
    }
    header('Location: lost-found.php'); exit;
}

$typeFilter = $_GET['type']     ?? '';
$catFilter  = $_GET['category'] ?? '';
$search     = trim($_GET['q']   ?? '');

$where  = ['lf.is_approved = 1'];
$params = [];
if ($typeFilter) { $where[] = 'lf.type = ?';     $params[] = $typeFilter; }
if ($catFilter)  { $where[] = 'lf.category = ?'; $params[] = $catFilter; }
if ($search)     { $where[] = '(lf.title LIKE ? OR lf.description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

// Students also see their own pending posts
if ($isStudent) {
    $where = ['(lf.is_approved = 1 OR lf.posted_by = ' . (int)$currentUserId . ')'];
    if ($typeFilter) { $where[] = 'lf.type = ?';     $params[] = $typeFilter; }
    if ($catFilter)  { $where[] = 'lf.category = ?'; $params[] = $catFilter; }
    if ($search)     { $where[] = '(lf.title LIKE ? OR lf.description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
}

$posts = db_all(
    "SELECT lf.*, u.full_name AS poster FROM lost_found lf
     LEFT JOIN users u ON u.id = lf.posted_by
     WHERE " . implode(' AND ', $where) . "
     ORDER BY lf.created_at DESC",
    $params
);

$counts = [
    'all'   => db_one("SELECT COUNT(*) c FROM lost_found WHERE is_approved=1")['c'] ?? 0,
    'lost'  => db_one("SELECT COUNT(*) c FROM lost_found WHERE is_approved=1 AND type='lost'")['c'] ?? 0,
    'found' => db_one("SELECT COUNT(*) c FROM lost_found WHERE is_approved=1 AND type='found'")['c'] ?? 0,
];

$typeColors = ['lost'=>'#DC2626','found'=>'#059669'];
$typeBg     = ['lost'=>'#fee2e2','found'=>'#d1fae5'];
$catIcons   = ['electronics'=>'smartphone','clothing'=>'shopping-bag','books'=>'book','documents'=>'file','accessories'=>'watch','other'=>'package'];
$categories = db_all("SELECT DISTINCT category, COUNT(*) c FROM lost_found WHERE is_approved=1 GROUP BY category ORDER BY c DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Lost & Found</span>
    </div>
    <h1>Lost & Found</h1>
    <p>Browse lost and found items reported by VU students and staff. Students can post after logging in.</p>
  </div>
</div>

<section style="padding:3rem 0;background:var(--gray-50);min-height:60vh">
  <div class="container">

    <?php $f = flash('lf_pub'); if ($f): ?>
    <div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss style="margin-bottom:1.25rem">
      <i data-feather="<?= $f['type']==='success'?'check-circle':'alert-circle' ?>" class="icon-sm"></i> <?= h($f['msg']) ?>
    </div>
    <?php endif; ?>

    <!-- ── Top bar ─────────────────────────────────────────────────────── -->
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1.25rem">
      <!-- Type filters -->
      <div style="display:flex;gap:.4rem;flex-wrap:wrap">
        <a href="lost-found.php<?= $catFilter?"?category=$catFilter":'' ?>" class="btn btn-sm <?= !$typeFilter?'btn-primary':'btn-ghost' ?>">
          All <span style="opacity:.6">(<?= $counts['all'] ?>)</span>
        </a>
        <a href="?type=lost<?= $catFilter?"&category=$catFilter":'' ?>" class="btn btn-sm <?= $typeFilter==='lost'?'btn-primary':'btn-ghost' ?>" style="<?= $typeFilter==='lost'?'':'color:#DC2626' ?>">
          <i data-feather="search" class="icon-xs"></i> Lost <span style="opacity:.6">(<?= $counts['lost'] ?>)</span>
        </a>
        <a href="?type=found<?= $catFilter?"&category=$catFilter":'' ?>" class="btn btn-sm <?= $typeFilter==='found'?'btn-primary':'btn-ghost' ?>" style="<?= $typeFilter==='found'?'':'color:#059669' ?>">
          <i data-feather="package" class="icon-xs"></i> Found <span style="opacity:.6">(<?= $counts['found'] ?>)</span>
        </a>
      </div>

      <!-- Post button -->
      <?php if ($isStudent): ?>
      <a href="<?= SITE_URL ?>/student/lost-found.php?action=new" class="btn btn-primary btn-sm">
        <i data-feather="plus" class="icon-xs"></i> Post Item
      </a>
      <?php else: ?>
      <a href="<?= SITE_URL ?>/student/login.php" class="btn btn-primary btn-sm">
        <i data-feather="log-in" class="icon-xs"></i> Login to Post
      </a>
      <?php endif; ?>
    </div>

    <div style="display:grid;grid-template-columns:220px 1fr;gap:1.5rem;align-items:start">

      <!-- Sidebar -->
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.1rem;position:sticky;top:84px">
        <!-- Search -->
        <form method="get" style="margin-bottom:1rem">
          <?php if ($typeFilter): ?><input type="hidden" name="type" value="<?= h($typeFilter) ?>"><?php endif; ?>
          <div style="position:relative">
            <i data-feather="search" style="position:absolute;left:.6rem;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;width:15px;height:15px"></i>
            <input type="text" name="q" value="<?= h($search) ?>" class="form-control" style="padding-left:2.1rem;font-size:.84rem" placeholder="Search…">
          </div>
        </form>

        <!-- Category filter -->
        <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--gray-400);margin-bottom:.5rem">Category</div>
        <a href="lost-found.php<?= $typeFilter?"?type=$typeFilter":'' ?>" style="display:flex;align-items:center;gap:.5rem;padding:.45rem .6rem;border-radius:var(--radius-sm);font-size:.84rem;margin-bottom:.2rem;background:<?= !$catFilter?'var(--indigo-50)':'transparent' ?>;color:<?= !$catFilter?'var(--indigo-600)':'var(--gray-700)' ?>">
          <i data-feather="grid" class="icon-xs"></i> All Categories
        </a>
        <?php foreach ($categories as $cat): ?>
        <?php $cActive = $catFilter===$cat['category']; ?>
        <a href="?category=<?= h($cat['category']) ?><?= $typeFilter?"&type=$typeFilter":'' ?>" style="display:flex;align-items:center;gap:.5rem;padding:.45rem .6rem;border-radius:var(--radius-sm);font-size:.84rem;margin-bottom:.2rem;background:<?= $cActive?'var(--indigo-50)':'transparent' ?>;color:<?= $cActive?'var(--indigo-600)':'var(--gray-700)' ?>;text-transform:capitalize">
          <i data-feather="<?= $catIcons[$cat['category']]??'package' ?>" class="icon-xs"></i>
          <?= h(str_replace('-',' ',$cat['category'])) ?>
          <span style="margin-left:auto;font-size:.7rem;background:var(--gray-100);padding:.05rem .35rem;border-radius:4px"><?= $cat['c'] ?></span>
        </a>
        <?php endforeach; ?>

        <!-- Student CTA box -->
        <?php if (!$isStudent): ?>
        <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--gray-100)">
          <div style="font-size:.78rem;color:var(--gray-600);margin-bottom:.65rem">Lost or found something? Post it so others can help.</div>
          <a href="<?= SITE_URL ?>/student/login.php" class="btn btn-primary btn-sm" style="width:100%;justify-content:center">
            <i data-feather="log-in" class="icon-xs"></i> Student Login
          </a>
        </div>
        <?php endif; ?>
      </div>

      <!-- Cards grid -->
      <div>
        <p style="font-size:.82rem;color:var(--gray-400);margin-bottom:1rem"><?= count($posts) ?> post(s) found</p>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem">
          <?php foreach ($posts as $p):
            $isOwner  = $isStudent && $p['posted_by'] == $currentUserId;
            $canDelete= $isOwner || $isAdmin;
          ?>
          <div style="background:var(--white);border-radius:var(--radius-md);border:2px solid <?= $isOwner?'var(--indigo-200)':'var(--gray-200)' ?>;overflow:hidden;transition:all .2s;position:relative" onmouseover="this.style.boxShadow='var(--shadow-md)';this.style.transform='translateY(-2px)'" onmouseout="this.style.boxShadow='';this.style.transform=''">

            <?php if ($isOwner): ?>
            <div style="position:absolute;top:.5rem;left:.5rem;z-index:2;background:var(--indigo-600);color:#fff;font-size:.62rem;font-weight:800;padding:.12rem .45rem;border-radius:4px;text-transform:uppercase">My Post</div>
            <?php endif; ?>

            <?php if (!$p['is_approved']): ?>
            <div style="position:absolute;top:.5rem;right:.5rem;z-index:2;background:var(--amber-500);color:#000;font-size:.62rem;font-weight:800;padding:.12rem .45rem;border-radius:4px">Pending</div>
            <?php endif; ?>

            <?php if ($p['image']): ?>
            <img src="<?= h(resolveImageUrl($p['image'])) ?>" style="width:100%;height:150px;object-fit:cover">
            <?php else: ?>
            <div style="height:80px;background:var(--gray-50);display:flex;align-items:center;justify-content:center">
              <i data-feather="<?= $catIcons[$p['category']]??'package' ?>" style="width:28px;height:28px;color:var(--gray-300)"></i>
            </div>
            <?php endif; ?>

            <div style="padding:.9rem">
              <div style="display:flex;gap:.35rem;margin-bottom:.55rem;flex-wrap:wrap">
                <span style="font-size:.67rem;font-weight:800;text-transform:uppercase;padding:.12rem .45rem;border-radius:999px;background:<?= $typeBg[$p['type']] ?>;color:<?= $typeColors[$p['type']] ?>"><?= ucfirst($p['type']) ?></span>
                <span style="font-size:.67rem;font-weight:600;text-transform:capitalize;padding:.12rem .45rem;border-radius:999px;background:var(--gray-100);color:var(--gray-500)"><?= h($p['category']) ?></span>
              </div>
              <h3 style="font-size:.92rem;margin-bottom:.3rem;color:var(--gray-900);line-height:1.3"><?= h($p['title']) ?></h3>
              <p style="font-size:.79rem;color:var(--gray-500);overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;margin-bottom:.55rem;line-height:1.5"><?= h($p['description']) ?></p>

              <?php if ($p['location']): ?>
              <div style="font-size:.73rem;color:var(--gray-400);display:flex;gap:.3rem;align-items:center;margin-bottom:.3rem">
                <i data-feather="map-pin" class="icon-xs"></i> <?= h($p['location']) ?>
              </div>
              <?php endif; ?>
              <?php if ($p['contact']): ?>
              <div style="font-size:.76rem;font-weight:600;color:var(--indigo-600);margin-top:.4rem;display:flex;gap:.3rem;align-items:center">
                <i data-feather="phone" class="icon-xs"></i> <?= h($p['contact']) ?>
              </div>
              <?php endif; ?>

              <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.65rem;padding-top:.6rem;border-top:1px solid var(--gray-100)">
                <div style="font-size:.7rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($p['created_at'])) ?> · <?= h($p['poster'] ?? $p['student_name'] ?? 'Student') ?></div>
                <?php if ($isAdmin): ?>
                <a href="?delete=<?= $p['id'] ?>" onclick="return confirm('Delete this post?')" style="color:#ef4444;display:flex;align-items:center;gap:.2rem;font-size:.73rem;font-weight:600" title="Admin: Delete post">
                  <i data-feather="trash-2" class="icon-xs"></i>
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>

          <?php if (!$posts): ?>
          <div style="grid-column:1/-1;text-align:center;padding:4rem 0;background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
            <i data-feather="search" style="width:48px;height:48px;color:var(--gray-300);margin-bottom:1rem"></i>
            <p style="color:var(--gray-500);margin-bottom:1rem">No posts found<?= $search ? " for \"$search\"" : '' ?>.</p>
            <?php if ($isStudent): ?>
            <a href="<?= SITE_URL ?>/student/lost-found.php?action=new" class="btn btn-primary btn-sm">Be the first to post</a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
