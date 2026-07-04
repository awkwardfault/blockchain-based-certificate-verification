<?php
require_once __DIR__ . '/config.php';
$siteSettings = getAllSettings();
$displaySiteName = $siteSettings['site_name'] ?: SITE_NAME;
$displayTagline = $siteSettings['site_tagline'] ?: SITE_TAGLINE;
$logoUrl = $siteSettings['site_logo'] ? resolveImageUrl($siteSettings['site_logo']) : null;

// Build Google Fonts URL dynamically from chosen fonts
$fontBodyParam = str_replace(' ', '+', $siteSettings['font_body'] ?: 'Inter');
$fontDisplayParam = str_replace(' ', '+', $siteSettings['font_display'] ?: 'Playfair Display');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle ?? $displaySiteName) ?> — <?= h($displaySiteName) ?></title>
  <meta name="description" content="<?= h($metaDesc ?? $displayTagline) ?>">
  <meta property="og:title" content="<?= h($pageTitle ?? $displaySiteName) ?> — <?= h($displaySiteName) ?>">
  <meta property="og:description" content="<?= h($metaDesc ?? $displayTagline) ?>">
  <meta property="og:image"
    content="<?= $logoUrl ?: 'https://images.unsplash.com/photo-1562774053-701939374585?w=1200&q=80' ?>">
  <meta property="og:type" content="website">
  <?php if ($logoUrl): ?>
    <link rel="icon" href="<?= h($logoUrl) ?>">
  <?php endif; ?>

  <!-- Fonts (dynamic, based on admin theme settings) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=<?= h($fontBodyParam) ?>:wght@300;400;500;600;700;800&family=<?= h($fontDisplayParam) ?>:wght@600;700;800&display=swap"
    rel="stylesheet">

  <!-- Feather Icons -->
  <script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>

  <!-- Main CSS -->
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
  <!-- Dynamic Theme Overrides (colors, fonts, base size — from admin settings) -->
  <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/theme.php">
</head>

<body>

  <!-- ── Top Bar ───────────────────────────────────────────────────────────── -->
  <div class="topbar">
    <div class="container topbar-inner">
      <div class="topbar-left">
        <span><i data-feather="phone" class="icon-xs"></i> <?= SITE_PHONE ?></span>
        <span><i data-feather="mail" class="icon-xs"></i> <?= SITE_EMAIL ?></span>
      </div>
      <div class="topbar-right">
        <a href="<?= SITE_URL ?>/pages/verify.php"><i data-feather="shield" class="icon-xs"></i> Verify Certificate</a>
        <a href="<?= SITE_URL ?>/pages/track-application.php"><i data-feather="search" class="icon-xs"></i> Track
          Application</a>
        <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'student'): ?>
          <a href="<?= SITE_URL ?>/student/dashboard.php" style="color:var(--amber-400);font-weight:600"><i
              data-feather="user" class="icon-xs"></i> My Portal</a>
          <a href="<?= SITE_URL ?>/student/logout.php"><i data-feather="log-out" class="icon-xs"></i> Logout</a>
        <?php else: ?>
          <a href="<?= SITE_URL ?>/student/login.php"><i data-feather="user" class="icon-xs"></i> Student Portal</a>
        <?php endif; ?>
        <a href="<?= SITE_URL ?>/admin/"><i data-feather="settings" class="icon-xs"></i> Admin</a>
      </div>
    </div>
  </div>

  <!-- ── Main Navigation ───────────────────────────────────────────────────── -->
  <nav class="navbar" id="navbar">
    <div class="container nav-inner">
      <!-- Logo -->
      <a href="<?= SITE_URL ?>/index.php" class="nav-logo">
        <?php if ($logoUrl): ?>
          <img src="<?= h($logoUrl) ?>" alt="<?= h($displaySiteName) ?>"
            style="width:44px;height:44px;border-radius:var(--radius-sm);object-fit:cover">
        <?php else: ?>
          <div class="logo-mark">VU</div>
        <?php endif; ?>
        <div class="logo-text">
          <span class="logo-name"><?= h($displaySiteName) ?></span>
          <span class="logo-sub">Est. <?= FOUNDED_YEAR ?></span>
        </div>
      </a>

      <!-- Desktop Menu -->
      <ul class="nav-menu" id="navMenu">
        <li><a href="<?= SITE_URL ?>/index.php"
            class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'index.php') ? 'active' : '' ?>">Home</a></li>

        <li class="has-dropdown">
          <a href="#" class="nav-link">Academics <i data-feather="chevron-down" class="icon-xs"></i></a>
          <ul class="dropdown">
            <li><a href="<?= SITE_URL ?>/pages/departments.php">Departments</a></li>
            <li><a href="<?= SITE_URL ?>/pages/programs.php">Programs</a></li>
            <li><a href="<?= SITE_URL ?>/pages/faculty.php">Faculty</a></li>
          </ul>
        </li>

        <li class="has-dropdown">
          <a href="<?= SITE_URL ?>/pages/news.php" class="nav-link">News & Events <i data-feather="chevron-down"
              class="icon-xs"></i></a>
          <ul class="dropdown">
            <li><a href="<?= SITE_URL ?>/pages/news.php?type=news"><i data-feather="file-text" class="icon-xs"></i>
                News</a></li>
            <li><a href="<?= SITE_URL ?>/pages/news.php?type=event"><i data-feather="calendar" class="icon-xs"></i>
                Events</a></li>
            <li><a href="<?= SITE_URL ?>/pages/news.php?type=announcement"><i data-feather="volume-2"
                  class="icon-xs"></i> Announcements</a></li>
          </ul>
        </li>

        <li class="has-dropdown">
          <a href="<?= SITE_URL ?>/pages/notice-board.php" class="nav-link">Notices <i data-feather="chevron-down"
              class="icon-xs"></i></a>
          <ul class="dropdown">
            <li><a href="<?= SITE_URL ?>/pages/notice-board.php"><i data-feather="bell" class="icon-xs"></i> All
                Notices</a></li>
            <li><a href="<?= SITE_URL ?>/pages/notice-board.php?category=exam"><i data-feather="edit-3"
                  class="icon-xs"></i> Exam Notices</a></li>
            <li><a href="<?= SITE_URL ?>/pages/notice-board.php?category=scholarship"><i data-feather="award"
                  class="icon-xs"></i> Scholarships</a></li>
            <li><a href="<?= SITE_URL ?>/pages/notice-board.php?category=academic"><i data-feather="book-open"
                  class="icon-xs"></i> Academic</a></li>
            <li style="border-top:1px solid var(--gray-100);margin-top:.35rem;padding-top:.35rem">
              <a href="<?= SITE_URL ?>/pages/lost-found.php"><i data-feather="search" class="icon-xs"></i> Lost &
                Found</a>
            </li>
          </ul>
        </li>

        <li class="has-dropdown">
          <a href="<?= SITE_URL ?>/pages/about.php" class="nav-link">About <i data-feather="chevron-down"
              class="icon-xs"></i></a>
          <ul class="dropdown">
            <li><a href="<?= SITE_URL ?>/pages/about.php"><i data-feather="info" class="icon-xs"></i> About Us</a></li>
            <li><a href="<?= SITE_URL ?>/pages/gallery.php"><i data-feather="image" class="icon-xs"></i> Gallery</a>
            </li>
            <li><a href="<?= SITE_URL ?>/pages/contact.php"><i data-feather="mail" class="icon-xs"></i> Contact Us</a>
            </li>
          </ul>
        </li>
      </ul>

      <!-- CTA -->
      <div style="display:flex;gap:.5rem;align-items:center">
        <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-primary nav-cta">Apply Now</a>
      </div>

      <!-- Hamburger -->
      <button class="hamburger" id="hamburger" aria-label="Toggle menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </nav>