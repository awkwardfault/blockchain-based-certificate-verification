<?php
$pageTitle = 'Audit Log';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/audit.php';

$labels = [
  'created'       => ['Created',                  '#1e40af', '#dbeafe'],
  'registered'    => ['Registered on blockchain', '#065f46', '#d1fae5'],
  'revoked_chain' => ['Revoked on blockchain',    '#991b1b', '#fee2e2'],
  'revoked_db'    => ['Revoked (database only)',  '#991b1b', '#fee2e2'],
  'deleted'       => ['Deleted',                  '#92400e', '#fef3c7'],
  'issue_refused' => ['Issue refused',            '#4b5563', '#e5e7eb'],
];

$tableExists = (bool) db_one("SHOW TABLES LIKE 'audit_log'");

$action = (string) ($_GET['action'] ?? '');
if ($action !== '' && !isset($labels[$action])) {
  $action = '';
}
$q = trim((string) ($_GET['q'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));

$rows = [];
$total = 0;
if ($tableExists) {
  $where = [];
  $args = [];
  if ($action !== '') {
    $where[] = 'action = ?';
    $args[] = $action;
  }
  if ($q !== '') {
    $where[] = '(cert_id LIKE ? OR actor_name LIKE ? OR details LIKE ? OR tx_hash LIKE ?)';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    array_push($args, $like, $like, $like, $like);
  }
  $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
  $total = (int) (db_one("SELECT COUNT(*) AS c FROM audit_log $whereSql", $args)['c'] ?? 0);
  $pages = max(1, (int) ceil($total / $perPage));
  $page = min($page, $pages);
  $offset = ($page - 1) * $perPage;
  $rows = db_all("SELECT * FROM audit_log $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset", $args);
}
$pages = max(1, (int) ceil($total / $perPage));

function auditUrl(array $over): string
{
  $p = array_merge(['action' => $_GET['action'] ?? '', 'q' => $_GET['q'] ?? '', 'page' => 1], $over);
  return 'audit-log.php?' . http_build_query(array_filter($p, fn($v) => $v !== '' && $v !== null));
}
?>

<?php if (!$tableExists): ?>
  <div class="alert alert-error" style="margin-bottom:1rem">
    The audit log table doesn't exist yet. In phpMyAdmin, run <code>_run-once/add-audit-log.sql</code>
    (or the <code>audit_log</code> section of <code>db.sql</code>), then reload this page. Until then, actions still work but are not recorded.
  </div>
<?php endif; ?>

<div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
  <div style="padding:1.25rem;border-bottom:1px solid var(--gray-100);display:flex;flex-wrap:wrap;gap:.75rem;justify-content:space-between;align-items:center">
    <h3 style="font-size:1rem">Certificate activity (<?= $total ?>)</h3>
    <form method="get" style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center">
      <select name="action" class="form-control" style="width:auto">
        <option value="">All actions</option>
        <?php foreach ($labels as $key => $l): ?>
          <option value="<?= h($key) ?>" <?= $action === $key ? 'selected' : '' ?>><?= h($l[0]) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="q" value="<?= h($q) ?>" class="form-control" style="width:240px"
        placeholder="Search ID, admin, details, tx…">
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <?php if ($action !== '' || $q !== ''): ?>
        <a href="audit-log.php" class="btn btn-ghost btn-sm">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="table-wrap" style="border:none;border-radius:0;overflow-x:auto">
    <table>
      <thead>
        <tr>
          <th>When</th>
          <th>Admin</th>
          <th>Action</th>
          <th>Certificate</th>
          <th>Details</th>
          <th>Transaction</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r):
          $l = $labels[$r['action']] ?? [$r['action'], '#374151', '#f3f4f6']; ?>
          <tr>
            <td style="white-space:nowrap;font-size:.8rem"><?= h(date('M j, Y g:i:s A', strtotime($r['created_at']))) ?></td>
            <td style="font-size:.85rem"><?= h($r['actor_name'] ?: '—') ?></td>
            <td>
              <span style="font-size:.7rem;font-weight:700;text-transform:uppercase;padding:.15rem .55rem;border-radius:999px;white-space:nowrap;background:<?= $l[2] ?>;color:<?= $l[1] ?>">
                <?= h($l[0]) ?></span>
            </td>
            <td style="font-family:monospace;white-space:nowrap;font-size:.8rem"><?= h($r['cert_id'] ?: '—') ?></td>
            <td style="font-size:.8rem;color:var(--gray-600);min-width:220px"><?= h($r['details'] ?: '') ?></td>
            <td style="font-family:monospace;font-size:.72rem">
              <?php if ($r['tx_hash']): ?>
                <span title="<?= h($r['tx_hash']) ?>"><?= h(substr($r['tx_hash'], 0, 10) . '…' . substr($r['tx_hash'], -6)) ?></span>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td style="font-size:.75rem;color:var(--gray-400)"><?= h($r['ip'] ?: '') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="7" style="text-align:center;color:var(--gray-400)">
              <?= $tableExists ? 'No activity recorded' . ($action !== '' || $q !== '' ? ' for this filter.' : ' yet.') : 'The audit log is not set up yet.' ?>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
    <div style="padding:1rem 1.25rem;display:flex;gap:.5rem;align-items:center;justify-content:flex-end;border-top:1px solid var(--gray-100);font-size:.85rem">
      <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= h(auditUrl(['page' => $page - 1])) ?>">&larr; Newer</a><?php endif; ?>
      <span style="color:var(--gray-500)">Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= h(auditUrl(['page' => $page + 1])) ?>">Older &rarr;</a><?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<p style="font-size:.75rem;color:var(--gray-400);margin-top:.75rem">
  Entries can't be edited or deleted from this website. Blockchain transactions here can be looked up in Ganache.
</p>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
