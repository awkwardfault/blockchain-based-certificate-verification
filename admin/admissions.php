<?php
$pageTitle = 'Admission Applications';
require_once __DIR__ . '/includes/admin-header.php';

$id = (int)($_GET['id'] ?? 0);

// ── Update status ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    db_exec("UPDATE admissions SET status=? WHERE id=?", [$_POST['status'], (int)$_POST['app_id']]);
    flash('app_msg', 'Application status updated.', 'success');
    header('Location: admissions.php' . ($id ? "?id=$id" : ''));
    exit;
}

if (isset($_GET['delete'])) {
    db_exec("DELETE FROM admissions WHERE id=?", [(int)$_GET['delete']]);
    flash('app_msg', 'Application deleted.', 'success');
    header('Location: admissions.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$where  = [];
$params = [];
if ($statusFilter) { $where[] = 'a.status = ?'; $params[] = $statusFilter; }

$sql = "SELECT a.*, p.name AS program_name FROM admissions a LEFT JOIN programs p ON p.id=a.program_id"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY a.applied_at DESC";
$applications = db_all($sql, $params);
$viewApp = $id ? db_one("SELECT a.*, p.name AS program_name FROM admissions a LEFT JOIN programs p ON p.id=a.program_id WHERE a.id=?", [$id]) : null;

$counts = db_all("SELECT status, COUNT(*) c FROM admissions GROUP BY status");
$countMap = array_column($counts, 'c', 'status');
?>

<?php $f = flash('app_msg'); if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:<?= $viewApp ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem;margin-bottom:.85rem">All Applications (<?= count($applications) ?>)</h3>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <a href="?" class="btn btn-sm <?= !$statusFilter ? 'btn-primary' : 'btn-ghost' ?>">All</a>
        <?php foreach (['pending','reviewing','accepted','rejected','waitlisted'] as $st): ?>
        <a href="?status=<?= $st ?>" class="btn btn-sm <?= $statusFilter === $st ? 'btn-primary' : 'btn-ghost' ?>">
          <?= ucfirst($st) ?> (<?= $countMap[$st] ?? 0 ?>)
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th>Applicant</th><th>Program</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($applications as $app): ?>
          <tr>
            <td>
              <div style="font-weight:600;color:var(--gray-900)"><?= h($app['first_name'] . ' ' . $app['last_name']) ?></div>
              <div style="font-size:.75rem;color:var(--gray-400)"><?= h($app['email']) ?></div>
            </td>
            <td style="font-size:.85rem"><?= h($app['program_name'] ?? '—') ?></td>
            <td style="font-size:.85rem"><?= date('M j, Y', strtotime($app['applied_at'])) ?></td>
            <td><span class="badge badge-<?= $app['status'] ?>"><?= ucfirst($app['status']) ?></span></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?id=<?= $app['id'] ?><?= $statusFilter ? "&status=$statusFilter" : '' ?>" class="btn btn-sm btn-ghost"><i data-feather="eye" class="icon-xs"></i></a>
              <a href="?delete=<?= $app['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete this application?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$applications): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--gray-400)">No applications found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Detail panel -->
  <?php if ($viewApp): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem;position:sticky;top:88px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem">
      <h3 style="font-size:1rem">Application Details</h3>
      <a href="admissions.php" style="color:var(--gray-400)"><i data-feather="x"></i></a>
    </div>

    <div style="text-align:center;margin-bottom:1.25rem">
      <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,var(--indigo-600),var(--teal-600));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:1.3rem;margin:0 auto .75rem">
        <?= strtoupper(substr($viewApp['first_name'],0,1) . substr($viewApp['last_name'],0,1)) ?>
      </div>
      <div style="font-weight:700;font-size:1.05rem"><?= h($viewApp['first_name'] . ' ' . $viewApp['last_name']) ?></div>
      <div style="font-size:.8rem;color:var(--gray-400)"><?= h($viewApp['email']) ?></div>
    </div>

    <div style="font-size:.85rem;display:flex;flex-direction:column;gap:.65rem;margin-bottom:1.25rem">
      <div style="display:flex;justify-content:space-between"><span style="color:var(--gray-400)">Phone</span><span><?= h($viewApp['phone'] ?: '—') ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--gray-400)">Date of Birth</span><span><?= $viewApp['dob'] ? date('M j, Y', strtotime($viewApp['dob'])) : '—' ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--gray-400)">Gender</span><span style="text-transform:capitalize"><?= h($viewApp['gender'] ?: '—') ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--gray-400)">Program</span><span style="text-align:right"><?= h($viewApp['program_name'] ?? '—') ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--gray-400)">SSC GPA</span><span><?= h($viewApp['ssc_result'] ?: '—') ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--gray-400)">HSC GPA</span><span><?= h($viewApp['hsc_result'] ?: '—') ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--gray-400)">Applied</span><span><?= date('M j, Y g:i A', strtotime($viewApp['applied_at'])) ?></span></div>
    </div>

    <?php if ($viewApp['address']): ?>
    <div style="margin-bottom:1rem">
      <div style="font-size:.75rem;color:var(--gray-400);margin-bottom:.25rem">Address</div>
      <div style="font-size:.85rem"><?= h($viewApp['address']) ?></div>
    </div>
    <?php endif; ?>

    <?php if ($viewApp['statement']): ?>
    <div style="margin-bottom:1.25rem">
      <div style="font-size:.75rem;color:var(--gray-400);margin-bottom:.25rem">Personal Statement</div>
      <div style="font-size:.85rem;line-height:1.6;background:var(--gray-50);padding:.75rem;border-radius:var(--radius-sm)"><?= h($viewApp['statement']) ?></div>
    </div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="app_id" value="<?= $viewApp['id'] ?>">
      <label class="form-label">Update Status</label>
      <select name="status" class="form-control" style="margin-bottom:.75rem" onchange="this.form.submit()">
        <?php foreach (['pending','reviewing','accepted','rejected','waitlisted'] as $st): ?>
        <option value="<?= $st ?>" <?= $viewApp['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button type="submit" class="btn btn-primary" style="width:100%">Update Status</button></noscript>
    </form>
  </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
