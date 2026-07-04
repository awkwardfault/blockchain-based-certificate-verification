<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/admin-header.php';

$stats = [
    'students'    => db_one("SELECT COUNT(*) c FROM admissions")['c'] ?? 0,
    'pending'     => db_one("SELECT COUNT(*) c FROM admissions WHERE status='pending'")['c'] ?? 0,
    'programs'    => db_one("SELECT COUNT(*) c FROM programs WHERE is_active=1")['c'] ?? 0,
    'faculty'     => db_one("SELECT COUNT(*) c FROM faculty")['c'] ?? 0,
    'posts'       => db_one("SELECT COUNT(*) c FROM posts WHERE status='published'")['c'] ?? 0,
    'messages'    => db_one("SELECT COUNT(*) c FROM contact_messages WHERE is_read=0")['c'] ?? 0,
];

$recentApplications = db_all("SELECT a.*, p.name AS program_name FROM admissions a LEFT JOIN programs p ON p.id=a.program_id ORDER BY a.applied_at DESC LIMIT 6");
$recentMessages      = db_all("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5");
$admissionsByStatus  = db_all("SELECT status, COUNT(*) cnt FROM admissions GROUP BY status");
?>

<!-- Stat Cards -->
<div class="stats-cards">
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--indigo-50);color:var(--indigo-600)"><i data-feather="user-plus"></i></div>
    <div>
      <div class="stat-card-value"><?= $stats['students'] ?></div>
      <div class="stat-card-label">Total Applications</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--amber-100);color:#92400e"><i data-feather="clock"></i></div>
    <div>
      <div class="stat-card-value"><?= $stats['pending'] ?></div>
      <div class="stat-card-label">Pending Review</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:var(--teal-100);color:var(--teal-700)"><i data-feather="book-open"></i></div>
    <div>
      <div class="stat-card-value"><?= $stats['programs'] ?></div>
      <div class="stat-card-label">Active Programs</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fce7f3;color:#be185d"><i data-feather="users"></i></div>
    <div>
      <div class="stat-card-value"><?= $stats['faculty'] ?></div>
      <div class="stat-card-label">Faculty Members</div>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start">

  <!-- Recent Applications -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;border-bottom:1px solid var(--gray-100)">
      <h3 style="font-size:1rem">Recent Applications</h3>
      <a href="admissions.php" class="btn btn-sm btn-ghost">View All</a>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead>
          <tr><th>Applicant</th><th>Program</th><th>Date</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recentApplications as $app): ?>
          <tr>
            <td>
              <div style="font-weight:600;color:var(--gray-900)"><?= h($app['first_name'] . ' ' . $app['last_name']) ?></div>
              <div style="font-size:.75rem;color:var(--gray-400)"><?= h($app['email']) ?></div>
            </td>
            <td><?= h($app['program_name'] ?? '—') ?></td>
            <td><?= date('M j, Y', strtotime($app['applied_at'])) ?></td>
            <td><span class="badge badge-<?= $app['status'] ?>"><?= ucfirst($app['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$recentApplications): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--gray-400)">No applications yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Sidebar widgets -->
  <div style="display:flex;flex-direction:column;gap:1.5rem">

    <!-- Application status breakdown -->
    <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.25rem">
      <h3 style="font-size:1rem;margin-bottom:1rem">Applications by Status</h3>
      <?php
      $statusColors = ['pending'=>'#F59E0B','reviewing'=>'#4F46E5','accepted'=>'#10B981','rejected'=>'#EF4444','waitlisted'=>'#9CA3AF'];
      $total = array_sum(array_column($admissionsByStatus, 'cnt')) ?: 1;
      foreach ($admissionsByStatus as $row):
        $pct = round($row['cnt'] / $total * 100);
      ?>
      <div style="margin-bottom:.85rem">
        <div style="display:flex;justify-content:space-between;font-size:.8rem;margin-bottom:.3rem">
          <span style="text-transform:capitalize;color:var(--gray-700)"><?= h($row['status']) ?></span>
          <span style="color:var(--gray-400)"><?= $row['cnt'] ?></span>
        </div>
        <div style="height:6px;background:var(--gray-100);border-radius:999px;overflow:hidden">
          <div style="height:100%;width:<?= $pct ?>%;background:<?= $statusColors[$row['status']] ?? '#999' ?>;border-radius:999px"></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$admissionsByStatus): ?>
      <p style="font-size:.85rem;color:var(--gray-400)">No data yet.</p>
      <?php endif; ?>
    </div>

    <!-- Recent messages -->
    <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
      <div style="display:flex;justify-content:space-between;align-items:center;padding:1.25rem;padding-bottom:.75rem">
        <h3 style="font-size:1rem">Recent Messages</h3>
        <a href="messages.php" class="btn btn-sm btn-ghost">View All</a>
      </div>
      <div style="padding:0 1.25rem 1.25rem">
        <?php foreach ($recentMessages as $msg): ?>
        <div style="padding:.75rem 0;border-bottom:1px solid var(--gray-100)">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <span style="font-weight:600;font-size:.85rem;color:var(--gray-900)"><?= h($msg['name']) ?></span>
            <?php if (!$msg['is_read']): ?><span style="width:7px;height:7px;border-radius:50%;background:#ef4444"></span><?php endif; ?>
          </div>
          <div style="font-size:.78rem;color:var(--gray-500);margin-top:.15rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($msg['subject'] ?: $msg['message']) ?></div>
        </div>
        <?php endforeach; ?>
        <?php if (!$recentMessages): ?>
        <p style="font-size:.85rem;color:var(--gray-400);padding:.5rem 0">No messages yet.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Quick actions -->
    <div style="background:var(--indigo-900);border-radius:var(--radius-md);padding:1.25rem">
      <h3 style="font-size:.95rem;color:var(--white);margin-bottom:.85rem">Quick Actions</h3>
      <div style="display:flex;flex-direction:column;gap:.5rem">
        <a href="posts.php?action=new" class="btn btn-sm" style="background:rgba(255,255,255,.1);color:#fff;justify-content:flex-start"><i data-feather="plus" class="icon-xs"></i> New Post</a>
        <a href="programs.php?action=new" class="btn btn-sm" style="background:rgba(255,255,255,.1);color:#fff;justify-content:flex-start"><i data-feather="plus" class="icon-xs"></i> New Program</a>
        <a href="faculty.php?action=new" class="btn btn-sm" style="background:rgba(255,255,255,.1);color:#fff;justify-content:flex-start"><i data-feather="plus" class="icon-xs"></i> Add Faculty</a>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
