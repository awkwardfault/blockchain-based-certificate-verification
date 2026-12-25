<?php
require_once __DIR__ . '/../../includes/config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ' . SITE_URL . '/student/login.php'); exit;
}
$currentPage = basename($_SERVER['PHP_SELF']);
$studentProfile = db_one("SELECT sp.*, d.name AS dept_name, p.name AS prog_name
    FROM student_profiles sp
    LEFT JOIN departments d ON d.id = sp.department_id
    LEFT JOIN programs p ON p.id = sp.program_id
    WHERE sp.user_id = ?", [$_SESSION['user_id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle ?? 'Student Portal') ?> — <?= SITE_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
<script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/theme.php">
</head>
<body>
<div class="admin-wrapper">

  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <div class="admin-brand">
      <div class="logo-mark">VU</div>
      <div>
        <span class="logo-name">Student Portal</span><br>
        <span class="logo-sub" style="color:rgba(255,255,255,.4)"><?= h($_SESSION['user_name']) ?></span>
      </div>
    </div>
    <nav class="admin-nav">
      <div class="admin-nav-section">My Portal</div>
      <a href="dashboard.php"  class="admin-nav-link <?= $currentPage==='dashboard.php'?'active':'' ?>"><i data-feather="grid"></i> Dashboard</a>
      <a href="profile.php"    class="admin-nav-link <?= $currentPage==='profile.php'?'active':'' ?>"><i data-feather="user"></i> My Profile</a>
      <a href="certificates.php" class="admin-nav-link <?= $currentPage==='certificates.php'?'active':'' ?>"><i data-feather="award"></i> My Certificates</a>

      <div class="admin-nav-section">Campus</div>
      <a href="lost-found.php" class="admin-nav-link <?= $currentPage==='lost-found.php'?'active':'' ?>"><i data-feather="search"></i> Lost & Found</a>
      <a href="<?= SITE_URL ?>/pages/notice-board.php" class="admin-nav-link" target="_blank"><i data-feather="bell"></i> Notice Board</a>
      <a href="<?= SITE_URL ?>/pages/track-application.php" class="admin-nav-link" target="_blank"><i data-feather="file-text"></i> Track Application</a>

      <div class="admin-nav-section">Account</div>
      <a href="<?= SITE_URL ?>/index.php" class="admin-nav-link" target="_blank"><i data-feather="external-link"></i> Main Website</a>
      <a href="logout.php" class="admin-nav-link" style="color:#fca5a5"><i data-feather="log-out"></i> Logout</a>
    </nav>
  </aside>

  <div class="admin-main">
    <div class="admin-topbar">
      <h1><?= h($pageTitle ?? 'Student Portal') ?></h1>
      <div style="display:flex;align-items:center;gap:.75rem">
        <span style="font-size:.85rem;color:var(--gray-500)"><?= h($studentProfile['student_id'] ?? 'Student') ?></span>
        <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--indigo-600),var(--teal-600));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.8rem">
          <?= strtoupper(substr($_SESSION['user_name'],0,1)) ?>
        </div>
      </div>
    </div>
    <div class="admin-content">
