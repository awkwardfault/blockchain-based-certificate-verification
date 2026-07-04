<?php
$pageTitle = 'Messages';
require_once __DIR__ . '/includes/admin-header.php';

$id = (int)($_GET['id'] ?? 0);

if (isset($_GET['delete'])) {
    db_exec("DELETE FROM contact_messages WHERE id=?", [(int)$_GET['delete']]);
    flash('msg_msg', 'Message deleted.', 'success');
    header('Location: messages.php');
    exit;
}

// Mark as read when viewed
if ($id) {
    db_exec("UPDATE contact_messages SET is_read=1 WHERE id=?", [$id]);
}

$messages = db_all("SELECT * FROM contact_messages ORDER BY created_at DESC");
$viewMsg  = $id ? db_one("SELECT * FROM contact_messages WHERE id=?", [$id]) : null;
?>

<?php $f = flash('msg_msg'); if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:<?= $viewMsg ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">All Messages (<?= count($messages) ?>)</h3>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th></th><th>From</th><th>Subject</th><th>Date</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($messages as $m): ?>
          <tr style="<?= !$m['is_read'] ? 'background:var(--indigo-50)' : '' ?>">
            <td style="width:20px"><?php if (!$m['is_read']): ?><span style="width:8px;height:8px;border-radius:50%;background:#ef4444;display:inline-block"></span><?php endif; ?></td>
            <td>
              <div style="font-weight:600;color:var(--gray-900)"><?= h($m['name']) ?></div>
              <div style="font-size:.75rem;color:var(--gray-400)"><?= h($m['email']) ?></div>
            </td>
            <td style="font-size:.85rem;max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($m['subject'] ?: $m['message']) ?></td>
            <td style="font-size:.8rem;color:var(--gray-500)"><?= date('M j, Y', strtotime($m['created_at'])) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?id=<?= $m['id'] ?>" class="btn btn-sm btn-ghost"><i data-feather="mail-open" class="icon-xs"></i></a>
              <a href="?delete=<?= $m['id'] ?>" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete this message?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$messages): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--gray-400)">No messages yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($viewMsg): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem;position:sticky;top:88px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem">
      <h3 style="font-size:1rem">Message</h3>
      <a href="messages.php" style="color:var(--gray-400)"><i data-feather="x"></i></a>
    </div>
    <div style="margin-bottom:1rem">
      <div style="font-weight:700;font-size:1rem"><?= h($viewMsg['name']) ?></div>
      <a href="mailto:<?= h($viewMsg['email']) ?>" style="font-size:.85rem;color:var(--indigo-600)"><?= h($viewMsg['email']) ?></a>
    </div>
    <?php if ($viewMsg['subject']): ?>
    <div style="margin-bottom:1rem">
      <div style="font-size:.75rem;color:var(--gray-400);margin-bottom:.2rem">Subject</div>
      <div style="font-size:.9rem;font-weight:600"><?= h($viewMsg['subject']) ?></div>
    </div>
    <?php endif; ?>
    <div style="margin-bottom:1.25rem">
      <div style="font-size:.75rem;color:var(--gray-400);margin-bottom:.4rem">Message</div>
      <div style="font-size:.875rem;line-height:1.7;background:var(--gray-50);padding:1rem;border-radius:var(--radius-sm)"><?= nl2br(h($viewMsg['message'])) ?></div>
    </div>
    <div style="font-size:.78rem;color:var(--gray-400);margin-bottom:1.25rem">
      Received <?= date('M j, Y g:i A', strtotime($viewMsg['created_at'])) ?>
    </div>
    <a href="mailto:<?= h($viewMsg['email']) ?>?subject=Re: <?= h($viewMsg['subject'] ?: 'Your inquiry') ?>" class="btn btn-primary" style="width:100%;justify-content:center">
      <i data-feather="corner-up-left" class="icon-xs"></i> Reply via Email
    </a>
  </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
