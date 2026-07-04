<?php
$pageTitle = 'Lost & Found';
require_once __DIR__ . '/includes/student-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action = $_GET['action'] ?? 'list';
$error  = '';

// Delete: ONLY admin — students cannot delete after posting
if (isset($_GET['delete'])) {
    flash('lf_msg','Posts cannot be deleted once submitted. Please contact admin if needed.','error');
    header('Location: lost-found.php'); exit;
}

// Submit new post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type        = $_POST['type'] ?? 'lost';
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $category    = $_POST['category'] ?? 'other';
    $contact     = trim($_POST['contact'] ?? '');
    $student_name = h($_SESSION['user_name']);
    $student_id  = trim($_POST['student_id'] ?? '');

    $upload = handleImageUpload('image', 'lost-found', null);
    $image  = $upload['path'];

    if (!$title || !$description) {
        $error = 'Title and description are required.';
    } elseif ($upload['error']) {
        $error = $upload['error'];
    } else {
        db_exec("INSERT INTO lost_found (type,title,description,location,category,image,contact,posted_by,student_name,student_id,is_approved)
                 VALUES (?,?,?,?,?,?,?,?,?,?,0)",
            [$type,$title,$description,$location,$category,$image,$contact,$_SESSION['user_id'],$student_name,$student_id]);
        flash('lf_msg', 'Your post has been submitted and is awaiting admin approval.', 'success');
        header('Location: lost-found.php'); exit;
    }
}

$filter = $_GET['filter'] ?? 'all';
$typeFilter = $_GET['type'] ?? '';

// All approved posts + own pending posts
$allPosts = db_all(
    "SELECT * FROM lost_found
     WHERE (is_approved = 1 OR posted_by = ?)
     " . ($typeFilter ? "AND type = '$typeFilter'" : '') . "
     ORDER BY created_at DESC",
    [$_SESSION['user_id']]
);

$statusColors = ['open'=>'#059669','claimed'=>'#D97706','closed'=>'#9CA3AF'];
$categoryIcons = ['electronics'=>'smartphone','clothing'=>'shopping-bag','books'=>'book','documents'=>'file','accessories'=>'watch','other'=>'package'];

$f = flash('lf_msg');
?>

<?php if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>

<?php if ($action === 'new'): ?>
<!-- ── Post form ────────────────────────────────────────────────────────────── -->
<div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start">
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.75rem">
    <h3 style="font-size:1.05rem;margin-bottom:1.25rem">Post a Lost or Found Item</h3>
    <?php if ($error): ?>
    <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" data-validate>
      <!-- Type selector -->
      <div class="form-group">
        <label class="form-label">Post Type <span style="color:#ef4444">*</span></label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
          <label style="border:2px solid var(--gray-200);border-radius:var(--radius-md);padding:1rem;cursor:pointer;text-align:center;transition:all .2s" id="lbl_lost">
            <input type="radio" name="type" value="lost" checked style="display:none" onchange="setType('lost')">
            <i data-feather="search" style="width:24px;height:24px;color:#DC2626;margin-bottom:.4rem"></i>
            <div style="font-weight:700;font-size:.9rem;color:#DC2626">Lost Item</div>
            <div style="font-size:.72rem;color:var(--gray-400)">I lost something</div>
          </label>
          <label style="border:2px solid var(--gray-200);border-radius:var(--radius-md);padding:1rem;cursor:pointer;text-align:center;transition:all .2s" id="lbl_found">
            <input type="radio" name="type" value="found" style="display:none" onchange="setType('found')">
            <i data-feather="package" style="width:24px;height:24px;color:#059669;margin-bottom:.4rem"></i>
            <div style="font-weight:700;font-size:.9rem;color:#059669">Found Item</div>
            <div style="font-size:.72rem;color:var(--gray-400)">I found something</div>
          </label>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Item Title <span style="color:#ef4444">*</span></label>
          <input type="text" name="title" class="form-control" required placeholder="e.g. Black Wallet" value="<?= h($_POST['title'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category" class="form-control">
            <?php foreach (['electronics'=>'Electronics','clothing'=>'Clothing','books'=>'Books & Notes','documents'=>'Documents','accessories'=>'Accessories','other'=>'Other'] as $v=>$l): ?>
            <option value="<?= $v ?>"><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Description <span style="color:#ef4444">*</span></label>
        <textarea name="description" class="form-control" rows="4" required placeholder="Describe the item, any identifying features, color, brand etc."><?= h($_POST['description'] ?? '') ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Last Seen / Found At</label>
          <input type="text" name="location" class="form-control" placeholder="e.g. Library, Room 204" value="<?= h($_POST['location'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Your Student ID</label>
          <input type="text" name="student_id" class="form-control" placeholder="e.g. 231311090" value="<?= h($_POST['student_id'] ?? '') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Contact Info</label>
          <input type="text" name="contact" class="form-control" placeholder="Phone or email" value="<?= h($_POST['contact'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Photo of Item</label>
          <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>
      </div>

      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1">Submit Post</button>
        <a href="lost-found.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>

  <div style="background:var(--amber-100);border-radius:var(--radius-md);padding:1.5rem;border:1px solid var(--amber-500)">
    <h4 style="color:#92400e;font-size:.9rem;margin-bottom:.75rem"><i data-feather="info" class="icon-xs"></i> Guidelines</h4>
    <ul style="font-size:.82rem;color:#92400e;padding-left:1.1rem;line-height:1.7">
      <li>Posts are reviewed by admin before appearing publicly</li>
      <li>Do not share sensitive personal information</li>
      <li>Include as much detail as possible</li>
      <li>Contact the finder/owner directly once connected</li>
      <li>Mark as claimed once resolved</li>
    </ul>
  </div>
</div>

<script>
function setType(t) {
  document.getElementById('lbl_lost').style.borderColor  = t==='lost'  ? '#DC2626' : 'var(--gray-200)';
  document.getElementById('lbl_found').style.borderColor = t==='found' ? '#059669' : 'var(--gray-200)';
}
setType('lost');
</script>

<?php else: ?>
<!-- ── Listing ─────────────────────────────────────────────────────────────── -->
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1.25rem">
  <div style="display:flex;gap:.5rem;flex-wrap:wrap">
    <a href="lost-found.php" class="btn btn-sm <?= !$typeFilter ? 'btn-primary' : 'btn-ghost' ?>">All</a>
    <a href="?type=lost"  class="btn btn-sm <?= $typeFilter==='lost'  ? 'btn-primary' : 'btn-ghost' ?>" style="<?= $typeFilter==='lost' ? '' : 'color:#DC2626' ?>">
      <i data-feather="search" class="icon-xs"></i> Lost
    </a>
    <a href="?type=found" class="btn btn-sm <?= $typeFilter==='found' ? 'btn-primary' : 'btn-ghost' ?>" style="<?= $typeFilter==='found' ? '' : 'color:#059669' ?>">
      <i data-feather="package" class="icon-xs"></i> Found
    </a>
  </div>
  <a href="?action=new" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-xs"></i> Post Item</a>
</div>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem">
  <?php foreach ($allPosts as $p):
    $isOwn = $p['posted_by'] == $_SESSION['user_id'];
    $typeColor = $p['type']==='lost' ? '#DC2626' : '#059669';
    $typeBg    = $p['type']==='lost' ? '#fee2e2'  : '#d1fae5';
  ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid <?= $isOwn ? 'var(--indigo-200)' : 'var(--gray-200)' ?>;overflow:hidden;position:relative;transition:all .2s" onmouseover="this.style.boxShadow='var(--shadow-md)'" onmouseout="this.style.boxShadow=''">
    <?php if ($isOwn): ?>
    <div style="position:absolute;top:.5rem;left:.5rem;background:var(--indigo-600);color:#fff;font-size:.65rem;font-weight:800;padding:.15rem .45rem;border-radius:4px;z-index:1">MY POST</div>
    <?php endif; ?>

    <?php if ($p['image']): ?>
    <img src="<?= h(resolveImageUrl($p['image'])) ?>" alt="<?= h($p['title']) ?>" style="width:100%;height:160px;object-fit:cover">
    <?php else: ?>
    <div style="height:100px;background:var(--gray-50);display:flex;align-items:center;justify-content:center">
      <i data-feather="<?= $categoryIcons[$p['category']] ?? 'package' ?>" style="width:36px;height:36px;color:var(--gray-300)"></i>
    </div>
    <?php endif; ?>

    <div style="padding:1rem">
      <div style="display:flex;gap:.4rem;margin-bottom:.6rem;flex-wrap:wrap">
        <span style="font-size:.68rem;font-weight:800;text-transform:uppercase;padding:.15rem .5rem;border-radius:999px;background:<?= $typeBg ?>;color:<?= $typeColor ?>">
          <?= ucfirst($p['type']) ?>
        </span>
        <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;padding:.15rem .5rem;border-radius:999px;background:var(--gray-100);color:var(--gray-500)">
          <?= ucfirst($p['category']) ?>
        </span>
        <?php if (!$p['is_approved']): ?>
        <span style="font-size:.68rem;font-weight:700;padding:.15rem .5rem;border-radius:999px;background:var(--amber-100);color:#92400e">Pending</span>
        <?php endif; ?>
      </div>
      <h3 style="font-size:.95rem;margin-bottom:.35rem;line-height:1.3"><?= h($p['title']) ?></h3>
      <p style="font-size:.8rem;color:var(--gray-500);overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;margin-bottom:.6rem"><?= h($p['description']) ?></p>
      <?php if ($p['location']): ?>
      <div style="font-size:.75rem;color:var(--gray-400);display:flex;gap:.3rem;align-items:center;margin-bottom:.4rem">
        <i data-feather="map-pin" class="icon-xs"></i> <?= h($p['location']) ?>
      </div>
      <?php endif; ?>
      <div style="font-size:.75rem;color:var(--gray-400);display:flex;gap:.3rem;align-items:center;margin-bottom:.85rem">
        <i data-feather="clock" class="icon-xs"></i> <?= date('M j, Y', strtotime($p['created_at'])) ?>
        · <?= h($p['student_name']) ?>
      </div>
      <?php if ($p['contact']): ?>
      <div style="font-size:.78rem;font-weight:600;color:var(--indigo-600);margin-bottom:.75rem">
        <i data-feather="phone" class="icon-xs"></i> <?= h($p['contact']) ?>
      </div>
      <?php endif; ?>
      <?php if ($isOwn): ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>

  <?php if (!$allPosts): ?>
  <div style="grid-column:1/-1;text-align:center;padding:4rem 0;background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <i data-feather="search" style="width:48px;height:48px;color:var(--gray-300);margin-bottom:1rem"></i>
    <p style="color:var(--gray-400);margin-bottom:1rem">No posts yet.</p>
    <a href="?action=new" class="btn btn-primary btn-sm">Post First Item</a>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/student-footer.php'; ?>
