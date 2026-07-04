<!-- ── Footer ─────────────────────────────────────────────────────────────── -->
<footer class="footer">
  <div class="footer-top">
    <div class="container footer-grid">

      <!-- Brand -->
      <div class="footer-col footer-brand">
        <div class="footer-logo">
          <?php if (!empty($logoUrl)): ?>
          <img src="<?= h($logoUrl) ?>" alt="<?= h($displaySiteName) ?>" style="width:36px;height:36px;border-radius:8px;object-fit:cover">
          <?php else: ?>
          <div class="logo-mark">VU</div>
          <?php endif; ?>
          <span><?= h($displaySiteName ?? SITE_NAME) ?></span>
        </div>
        <p><?= h($displayTagline ?? SITE_TAGLINE) ?></p>
        <p class="footer-address">
          <i data-feather="map-pin" class="icon-xs"></i>
          <?= SITE_ADDRESS ?>
        </p>
        <div class="footer-social">
          <a href="#" aria-label="Facebook"><i data-feather="facebook"></i></a>
          <a href="#" aria-label="Twitter"><i data-feather="twitter"></i></a>
          <a href="#" aria-label="LinkedIn"><i data-feather="linkedin"></i></a>
          <a href="#" aria-label="YouTube"><i data-feather="youtube"></i></a>
        </div>
      </div>

      <!-- Quick Links -->
      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="<?= SITE_URL ?>/index.php">Home</a></li>
          <li><a href="<?= SITE_URL ?>/pages/about.php">About Us</a></li>
          <li><a href="<?= SITE_URL ?>/pages/departments.php">Departments</a></li>
          <li><a href="<?= SITE_URL ?>/pages/programs.php">Programs</a></li>
          <li><a href="<?= SITE_URL ?>/pages/news.php">News & Events</a></li>
          <li><a href="<?= SITE_URL ?>/pages/contact.php">Contact</a></li>
        </ul>
      </div>

      <!-- Academics -->
      <div class="footer-col">
        <h4>Academics</h4>
        <ul>
          <li><a href="<?= SITE_URL ?>/pages/programs.php?level=bachelor">Undergraduate</a></li>
          <li><a href="<?= SITE_URL ?>/pages/programs.php?level=master">Graduate</a></li>
          <li><a href="<?= SITE_URL ?>/pages/faculty.php">Faculty Directory</a></li>
          <li><a href="#">Academic Calendar</a></li>
          <li><a href="#">Library</a></li>
          <li><a href="#">Research</a></li>
        </ul>
      </div>

      <!-- Contact -->
      <div class="footer-col">
        <h4>Contact Us</h4>
        <ul class="contact-list">
          <li><i data-feather="phone" class="icon-xs"></i> <?= SITE_PHONE ?></li>
          <li><i data-feather="mail" class="icon-xs"></i> <?= SITE_EMAIL ?></li>
          <li><i data-feather="clock" class="icon-xs"></i> Mon–Fri: 8:00am – 5:00pm</li>
        </ul>
        <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-primary mt-2">Apply Now →</a>
      </div>

    </div>
  </div>
  <div class="footer-bottom">
    <div class="container">
      <p>&copy; <?= date('Y') ?> <?= h($displaySiteName ?? SITE_NAME) ?>. All rights reserved.</p>
      <p>Developed by <strong style="color:rgba(255,255,255,.7)">Sakie Shahriar</strong></p>
    </div>
  </div>
</footer>

<!-- Main JS -->
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script>feather.replace({ width: 16, height: 16 });</script>
</body>
</html>
