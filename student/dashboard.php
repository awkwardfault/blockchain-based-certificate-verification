<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/student-header.php';

$myPosts    = db_all("SELECT * FROM lost_found WHERE posted_by = ? ORDER BY created_at DESC LIMIT 5", [$_SESSION['user_id']]);
$latestNotices = db_all("SELECT * FROM notices WHERE is_published=1 AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY priority DESC, published_at DESC LIMIT 5");
$openLostFound = db_one("SELECT COUNT(*) c FROM lost_found WHERE is_approved=1 AND status='open'")['c'] ?? 0;
$unreadNotices = db_one("SELECT COUNT(*) c FROM notices WHERE is_published=1 AND (expires_at IS NULL OR expires_at > NOW())")['c'] ?? 0;
$myPostsCount  = db_one("SELECT COUNT(*) c FROM lost_found WHERE posted_by = ?", [$_SESSION['user_id']])['c'] ?? 0;
?>

<div class="stats-cards" style="margin-bottom:1.5rem">
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--indigo-50);color:var(--indigo-600)"><i data-feather="bell"></i></div>
    <div><div class="stat-card-value"><?= $unreadNotices ?></div><div class="stat-card-label">Active Notices</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--teal-100);color:var(--teal-700)"><i data-feather="search"></i></div>
    <div><div class="stat-card-value"><?= $openLostFound ?></div><div class="stat-card-label">Open L&F Posts</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--amber-100);color:#92400e"><i data-feather="edit-3"></i></div>
    <div><div class="stat-card-value"><?= $myPostsCount ?></div><div class="stat-card-label">My Posts</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fce7f3;color:#be185d"><i data-feather="user"></i></div>
    <div><div class="stat-card-value" style="font-size:1rem"><?= h($_SESSION['user_name']) ?></div><div class="stat-card-label">Logged In As</div></div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">

  <!-- Latest notices -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">Latest Notices</h3>
      <a href="<?= SITE_URL ?>/pages/notice-board.php" class="btn btn-ghost btn-sm" target="_blank">View All</a>
    </div>
    <div style="padding:.5rem">
      <?php
      $pc = ['urgent'=>'#DC2626','important'=>'#D97706','normal'=>'#059669'];
      foreach ($latestNotices as $n): ?>
      <a href="<?= SITE_URL ?>/pages/notice-board.php?id=<?= $n['id'] ?>" target="_blank" style="display:block;padding:.75rem 1rem;border-radius:var(--radius-sm);margin-bottom:.25rem;text-decoration:none;transition:background .15s" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
        <div style="display:flex;gap:.5rem;align-items:flex-start">
          <div style="width:3px;height:100%;min-height:36px;background:<?= $pc[$n['priority']] ?>;border-radius:2px;flex-shrink:0;align-self:stretch"></div>
          <div style="flex:1;min-width:0">
            <div style="font-size:.85rem;font-weight:600;color:var(--gray-900);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($n['title']) ?></div>
            <div style="font-size:.72rem;color:var(--gray-400);margin-top:.15rem"><?= date('M j, Y', strtotime($n['published_at'])) ?> · <?= ucfirst($n['category']) ?></div>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
      <?php if (!$latestNotices): ?>
      <p style="padding:1rem;font-size:.875rem;color:var(--gray-400)">No notices yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- My Lost & Found posts -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">My Recent Posts</h3>
      <a href="lost-found.php?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> New Post</a>
    </div>
    <div style="padding:.5rem">
      <?php foreach ($myPosts as $p): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:.75rem 1rem;border-radius:var(--radius-sm);margin-bottom:.25rem">
        <div>
          <div style="font-size:.85rem;font-weight:600;color:var(--gray-900)"><?= h($p['title']) ?></div>
          <div style="font-size:.72rem;color:var(--gray-400)"><?= ucfirst($p['type']) ?> · <?= date('M j', strtotime($p['created_at'])) ?></div>
        </div>
        <div style="display:flex;gap:.4rem;align-items:center">
          <?php if (!$p['is_approved']): ?>
          <span style="font-size:.68rem;background:var(--amber-100);color:#92400e;padding:.15rem .5rem;border-radius:999px;font-weight:700">Pending</span>
          <?php else: ?>
          <span style="font-size:.68rem;background:#d1fae5;color:#065f46;padding:.15rem .5rem;border-radius:999px;font-weight:700">Approved</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$myPosts): ?>
      <div style="padding:1.5rem;text-align:center">
        <p style="font-size:.875rem;color:var(--gray-400);margin-bottom:.75rem">You haven't posted anything yet.</p>
        <a href="lost-found.php?action=new" class="btn btn-ghost btn-sm">Post a Lost or Found Item</a>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<!-- Quick links -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1.5rem">
  <?php $links = [
    [SITE_URL.'/pages/notice-board.php',   'bell',       'Notice Board',      'var(--indigo-50)',  'var(--indigo-600)'],
    ['lost-found.php?action=new',           'plus-circle','Post Lost/Found',   'var(--teal-100)',   'var(--teal-600)'],
    [SITE_URL.'/pages/track-application.php','search',   'Track Application', 'var(--amber-100)',  '#92400e'],
    [SITE_URL.'/pages/contact.php',         'mail',      'Contact Us',        '#fce7f3',           '#be185d'],
  ]; foreach ($links as [$url,$icon,$label,$bg,$color]): ?>
  <a href="<?= $url ?>" style="display:flex;flex-direction:column;align-items:center;gap:.5rem;padding:1.25rem;background:<?= $bg ?>;border-radius:var(--radius-md);text-decoration:none;transition:all .2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
    <i data-feather="<?= $icon ?>" style="width:24px;height:24px;color:<?= $color ?>"></i>
    <span style="font-size:.82rem;font-weight:600;color:<?= $color ?>;text-align:center"><?= $label ?></span>
  </a>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/student-footer.php'; ?>
