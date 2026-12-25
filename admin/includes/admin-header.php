<?php
require_once __DIR__ . '/../../includes/config.php';
authRedirect(SITE_URL . '/admin/login.php');
if (!isAdmin()) {
  header('Location: ' . SITE_URL . '/admin/login.php');
  exit;
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle ?? 'Dashboard') ?> — Admin | <?= SITE_NAME ?></title>
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap"
    rel="stylesheet">
  <script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
</head>

<body>
  <div class="admin-wrapper">

    <!-- ── Sidebar ─────────────────────────────────────────────────────── -->
    <aside class="admin-sidebar">
      <div class="admin-brand">
        <div class="logo-mark">VU</div>
        <div>
          <span class="logo-name">VU Admin</span><br>
          <span class="logo-sub" style="color:rgba(255,255,255,.4)">Control Panel</span>
        </div>
      </div>

      <nav class="admin-nav">
        <div class="admin-nav-section">Overview</div>
        <a href="index.php" class="admin-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
          <i data-feather="grid"></i> Dashboard
        </a>

        <div class="admin-nav-section">Academics</div>
        <a href="departments.php" class="admin-nav-link <?= $currentPage === 'departments.php' ? 'active' : '' ?>">
          <i data-feather="layers"></i> Departments
        </a>
        <a href="programs.php" class="admin-nav-link <?= $currentPage === 'programs.php' ? 'active' : '' ?>">
          <i data-feather="book-open"></i> Programs
        </a>
        <a href="faculty.php" class="admin-nav-link <?= $currentPage === 'faculty.php' ? 'active' : '' ?>">
          <i data-feather="users"></i> Faculty
        </a>
        <a href="certificates.php" class="admin-nav-link <?= $currentPage === 'certificates.php' ? 'active' : '' ?>">
          <i data-feather="award"></i> Certificates
        </a>
        <a href="audit-log.php" class="admin-nav-link <?= $currentPage === 'audit-log.php' ? 'active' : '' ?>">
          <i data-feather="clipboard"></i> Audit Log
        </a>

        <div class="admin-nav-section">Content</div>
        <a href="posts.php" class="admin-nav-link <?= $currentPage === 'posts.php' ? 'active' : '' ?>">
          <i data-feather="file-text"></i> News & Events
        </a>
        <a href="notices.php" class="admin-nav-link <?= $currentPage === 'notices.php' ? 'active' : '' ?>">
          <i data-feather="bell"></i> Notice Board
          <?php $un = db_one("SELECT COUNT(*) c FROM notices WHERE is_published=0")['c'] ?? 0;
          if ($un > 0): ?>
            <span
              style="margin-left:auto;background:#D97706;color:#fff;font-size:.65rem;font-weight:800;padding:.05rem .4rem;border-radius:999px"><?= $un ?></span>
          <?php endif; ?>
        </a>
        <a href="lost-found.php" class="admin-nav-link <?= $currentPage === 'lost-found.php' ? 'active' : '' ?>">
          <i data-feather="search"></i> Lost & Found
          <?php $lf = db_one("SELECT COUNT(*) c FROM lost_found WHERE is_approved=0")['c'] ?? 0;
          if ($lf > 0): ?>
            <span
              style="margin-left:auto;background:#ef4444;color:#fff;font-size:.65rem;font-weight:800;padding:.05rem .4rem;border-radius:999px"><?= $lf ?></span>
          <?php endif; ?>
        </a>
        <a href="gallery.php" class="admin-nav-link <?= $currentPage === 'gallery.php' ? 'active' : '' ?>">
          <i data-feather="image"></i> Gallery
        </a>
        <a href="testimonials.php" class="admin-nav-link <?= $currentPage === 'testimonials.php' ? 'active' : '' ?>">
          <i data-feather="message-square"></i> Testimonials
        </a>

        <div class="admin-nav-section">Admissions</div>
        <a href="admissions.php" class="admin-nav-link <?= $currentPage === 'admissions.php' ? 'active' : '' ?>">
          <i data-feather="user-plus"></i> Applications
          <?php
          $pendingCount = db_one("SELECT COUNT(*) c FROM admissions WHERE status='pending'")['c'] ?? 0;
          if ($pendingCount > 0):
            ?>
            <span
              style="margin-left:auto;background:var(--amber-500);color:#000;font-size:.65rem;font-weight:800;padding:.05rem .4rem;border-radius:999px"><?= $pendingCount ?></span>
          <?php endif; ?>
        </a>
        <a href="messages.php" class="admin-nav-link <?= $currentPage === 'messages.php' ? 'active' : '' ?>">
          <i data-feather="mail"></i> Messages
          <?php
          $unreadCount = db_one("SELECT COUNT(*) c FROM contact_messages WHERE is_read=0")['c'] ?? 0;
          if ($unreadCount > 0):
            ?>
            <span
              style="margin-left:auto;background:#ef4444;color:#fff;font-size:.65rem;font-weight:800;padding:.05rem .4rem;border-radius:999px"><?= $unreadCount ?></span>
          <?php endif; ?>
        </a>

        <div class="admin-nav-section">Settings</div>
        <a href="users.php" class="admin-nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>">
          <i data-feather="users"></i> User Management
        </a>
        <a href="settings.php" class="admin-nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>">
          <i data-feather="settings"></i> Site Settings
        </a>
        <a href="<?= SITE_URL ?>/index.php" class="admin-nav-link" target="_blank">
          <i data-feather="external-link"></i> View Site
        </a>
        <a href="logout.php" class="admin-nav-link" style="color:#fca5a5">
          <i data-feather="log-out"></i> Logout
        </a>
      </nav>
    </aside>

    <!-- ── Main ────────────────────────────────────────────────────────── -->
    <div class="admin-main">
      <div class="admin-topbar">
        <h1><?= h($pageTitle ?? 'Dashboard') ?></h1>
        <div style="display:flex;align-items:center;gap:.75rem">
          <span style="font-size:.85rem;color:var(--gray-500)">Hi, <?= h($_SESSION['user_name'] ?? 'Admin') ?></span>
          <div
            style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--indigo-600),var(--teal-600));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.8rem">
            <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
          </div>
        </div>
      </div>
      <div class="admin-content">