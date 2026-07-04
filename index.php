<?php
$pageTitle = 'Welcome';
$metaDesc  = 'Varendra University — Shaping Minds. Building Futures. Top university in Rajshahi, Bangladesh.';
require_once __DIR__ . '/includes/header.php';

$departments  = db_all("SELECT * FROM departments LIMIT 6");
$programs     = db_all("SELECT p.*, d.name AS dept_name FROM programs p JOIN departments d ON d.id=p.department_id WHERE p.is_active=1 LIMIT 8");
$featuredNews = db_all("SELECT * FROM posts WHERE status='published' ORDER BY created_at DESC LIMIT 5");
$faculty      = db_all("SELECT f.*, d.name AS dept_name FROM faculty f LEFT JOIN departments d ON d.id=f.department_id WHERE f.is_featured=1 LIMIT 4");
$testimonials = db_all("SELECT * FROM testimonials WHERE is_featured=1 LIMIT 4");
$stats        = db_all("SELECT * FROM stats ORDER BY sort");
$gallery      = db_all("SELECT * FROM gallery LIMIT 5");

// Hero settings
$heroBgType  = getSetting('hero_bg_type', 'gradient');
$heroBgImage = getSetting('hero_bg_image', '');
$heroTitle   = getSetting('hero_title', 'Shaping Minds.<br><span>Building Futures.</span>');
$heroSub     = getSetting('hero_subtitle', 'Varendra University offers world-class education, cutting-edge research facilities, and a vibrant campus life to prepare you for a successful global career.');

// Build hero inline style
$heroStyle = '';
if ($heroBgImage && $heroBgType !== 'gradient') {
    $imgUrl = resolveImageUrl($heroBgImage);
    if ($heroBgType === 'image') {
        $heroStyle = "background: url('" . htmlspecialchars($imgUrl, ENT_QUOTES) . "') center/cover no-repeat;";
    } elseif ($heroBgType === 'overlay') {
        $heroStyle = "background: linear-gradient(135deg, rgba(15,13,41,.88) 0%, rgba(30,27,75,.80) 55%, rgba(26,40,96,.82) 100%), url('" . htmlspecialchars($imgUrl, ENT_QUOTES) . "') center/cover no-repeat;";
    }
}
?>

<!-- ══ HERO ══════════════════════════════════════════════════════════════════ -->
<section class="hero" <?= $heroStyle ? "style=\"$heroStyle\"" : '' ?>>
  <?php if ($heroBgType === 'gradient' || !$heroBgImage): ?>
  <div class="hero-bg-pattern"></div>
  <?php endif; ?>
  <div class="container hero-inner">

    <!-- Left: Text -->
    <div class="hero-content animate-in">
      <span class="hero-label">
        <i data-feather="award"></i>
        Ranked Among Top Universities 2025
      </span>
      <h1 class="hero-title"><?= $heroTitle ?></h1>
      <p class="hero-desc"><?= h($heroSub) ?></p>
      <div class="hero-actions">
        <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-primary btn-lg">
          Apply Now <i data-feather="arrow-right"></i>
        </a>
        <a href="<?= SITE_URL ?>/pages/programs.php" class="btn btn-outline btn-lg">
          Explore Programs
        </a>
      </div>
      <div class="hero-stats">
        <?php foreach ($stats as $s): ?>
        <div>
          <div class="hero-stat-num" data-count="<?= h($s['value']) ?>"><?= h($s['value']) ?></div>
          <div class="hero-stat-lbl"><?= h($s['label']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Right: Cards -->
    <div class="hero-visual animate-in delay-2">
      <div class="hero-cards-grid">
        <div class="hero-card">
          <div class="hero-card-icon" style="background:rgba(99,102,241,.2)">
            <i data-feather="cpu" style="color:#818CF8"></i>
          </div>
          <div class="hero-card-title">Computer Science</div>
          <div class="hero-card-sub">AI · Web · Cloud</div>
        </div>
        <div class="hero-card">
          <div class="hero-card-icon" style="background:rgba(13,148,136,.2)">
            <i data-feather="briefcase" style="color:#2DD4BF"></i>
          </div>
          <div class="hero-card-title">Business Admin</div>
          <div class="hero-card-sub">MBA · Finance · HR</div>
        </div>
        <div class="hero-card">
          <div class="hero-card-icon" style="background:rgba(245,158,11,.2)">
            <i data-feather="zap" style="color:#FCD34D"></i>
          </div>
          <div class="hero-card-title">Engineering</div>
          <div class="hero-card-sub">EEE · Civil · Mech</div>
        </div>
        <div class="hero-card">
          <div class="hero-card-icon" style="background:rgba(219,39,119,.2)">
            <i data-feather="activity" style="color:#F472B6"></i>
          </div>
          <div class="hero-card-title">Life Sciences</div>
          <div class="hero-card-sub">Pharmacy · Bio</div>
        </div>
      </div>
      <!-- Admission card -->
      <div class="hero-card" style="background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.3)">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div>
            <div class="hero-card-title" style="color:#FCD34D;font-size:1rem">Admissions Open</div>
            <div class="hero-card-sub">Fall 2025 Semester — Apply by 31 July</div>
          </div>
          <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-sm" style="background:var(--amber-500);color:#000;font-weight:700">
            Apply <i data-feather="arrow-right"></i>
          </a>
        </div>
      </div>
    </div>

  </div>
</section>

<!-- ══ NOTICE TICKER ══════════════════════════════════════════════════════════ -->
<?php
$urgentNotices = db_all("SELECT id, title, priority FROM notices WHERE is_published=1 AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY priority DESC, published_at DESC LIMIT 5");
if ($urgentNotices):
?>
<div style="background:var(--indigo-800);padding:.6rem 0;overflow:hidden">
  <div class="container" style="display:flex;align-items:center;gap:1rem">
    <span style="background:var(--amber-500);color:#000;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.06em;padding:.25rem .7rem;border-radius:4px;white-space:nowrap;flex-shrink:0">
      <i data-feather="bell" class="icon-xs"></i> Notice
    </span>
    <div style="overflow:hidden;flex:1">
      <div class="notice-ticker" style="display:flex;gap:3rem;animation:ticker 28s linear infinite;white-space:nowrap">
        <?php foreach ($urgentNotices as $n): ?>
        <a href="<?= SITE_URL ?>/pages/notice-board.php?id=<?= $n['id'] ?>" style="color:rgba(255,255,255,.85);font-size:.82rem;text-decoration:none;flex-shrink:0" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.85)'">
          <?php if ($n['priority']==='urgent'): ?><span style="color:var(--amber-400);margin-right:.3rem">⚡</span><?php endif; ?>
          <?= h($n['title']) ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <a href="<?= SITE_URL ?>/pages/notice-board.php" style="color:var(--teal-500);font-size:.78rem;font-weight:600;white-space:nowrap;flex-shrink:0;text-decoration:none">View All →</a>
  </div>
</div>
<style>
@keyframes ticker { 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }
.notice-ticker:hover { animation-play-state:paused }
</style>
<?php endif; ?>

<!-- ══ STATS BAR ═══════════════════════════════════════════════════════════ -->
<div class="stats-bar">
  <div class="container stats-grid">
    <?php foreach ($stats as $s): ?>
    <div>
      <div class="stat-value" data-count="<?= h($s['value']) ?>"><?= h($s['value']) ?></div>
      <div class="stat-label"><?= h($s['label']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ══ DEPARTMENTS ══════════════════════════════════════════════════════════ -->
<section class="departments-section">
  <div class="container">
    <div class="section-header">
      <span class="section-label">Academics</span>
      <h2 class="section-title">Our Departments</h2>
      <p class="section-sub">Six dynamic departments offering programs that meet global academic and industry standards.</p>
    </div>
    <div class="dept-grid">
      <?php foreach ($departments as $dept): ?>
      <div class="dept-card animate-on-scroll" data-dept-color="<?= h($dept['color']) ?>" style="--dept-color:<?= h($dept['color']) ?>">
        <div class="dept-icon">
          <i data-feather="<?= h($dept['icon']) ?>" style="width:22px;height:22px"></i>
        </div>
        <h3><?= h($dept['name']) ?></h3>
        <p><?= h($dept['description']) ?></p>
        <div class="dept-card-footer">
          <span class="dept-programs">Head: <?= h($dept['head_name']) ?></span>
          <a href="<?= SITE_URL ?>/pages/programs.php?dept=<?= h($dept['id']) ?>" class="dept-link">
            View Programs <i data-feather="arrow-right" class="icon-xs"></i>
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ PROGRAMS ═════════════════════════════════════════════════════════════ -->
<section class="programs-section">
  <div class="container">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem">
      <div>
        <span class="section-label">Programs</span>
        <h2 class="section-title">Featured Programs</h2>
      </div>
      <a href="<?= SITE_URL ?>/pages/programs.php" class="btn btn-ghost">View All Programs <i data-feather="arrow-right" class="icon-xs"></i></a>
    </div>
    <div class="programs-grid">
      <?php foreach ($programs as $prog): ?>
      <div class="program-card animate-on-scroll" data-level="<?= h($prog['level']) ?>" data-searchable>
        <span class="program-level <?= $prog['level'] === 'master' || $prog['level'] === 'phd' ? 'master' : '' ?>">
          <?= ucfirst($prog['level']) ?>
        </span>
        <h3><?= h($prog['name']) ?></h3>
        <div class="program-dept"><?= h($prog['dept_name']) ?></div>
        <div class="program-meta">
          <span class="program-meta-item"><i data-feather="clock" class="icon-xs"></i> <?= $prog['duration_years'] ?> Years</span>
          <span class="program-meta-item"><i data-feather="book" class="icon-xs"></i> <?= $prog['credits'] ?> Credits</span>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto">
          <div class="program-tuition">৳<?= number_format($prog['tuition_per_year']) ?>/yr</div>
          <a href="<?= SITE_URL ?>/pages/admission.php?program=<?= $prog['id'] ?>" class="btn btn-ghost btn-sm">Apply</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ NEWS & EVENTS ════════════════════════════════════════════════════════ -->
<section class="news-section">
  <div class="container">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem">
      <div>
        <span class="section-label">Latest</span>
        <h2 class="section-title">News & Events</h2>
      </div>
      <a href="<?= SITE_URL ?>/pages/news.php" class="btn btn-ghost">View All <i data-feather="arrow-right" class="icon-xs"></i></a>
    </div>
    <div class="news-grid">
      <?php foreach ($featuredNews as $i => $post):
        $unsplashIds = ['562774053-701939374585','481627834876-b7833e8f5570','571260899304-425eee4c7efc','532094349884-543559c0c4bb','522202176988-66273c2fd55f'];
        $thumb = "https://images.unsplash.com/photo-{$unsplashIds[$i % count($unsplashIds)]}?w=800&q=70";
      ?>
      <article class="news-card <?= $i === 0 ? 'featured' : '' ?> animate-on-scroll">
        <div class="news-thumb">
          <img src="<?= $post['thumbnail'] ? h(resolveImageUrl($post['thumbnail'])) : $thumb ?>" alt="<?= h($post['title']) ?>" loading="lazy">
          <span class="news-type-badge <?= $post['type'] ?>"><?= ucfirst($post['type']) ?></span>
        </div>
        <div class="news-body">
          <div class="news-meta">
            <span><?= date('M j, Y', strtotime($post['created_at'])) ?></span>
            <?php if ($post['event_date']): ?>
            <span><i data-feather="calendar" class="icon-xs"></i> <?= date('M j', strtotime($post['event_date'])) ?></span>
            <?php endif; ?>
          </div>
          <h3><?= h($post['title']) ?></h3>
          <p><?= h($post['excerpt']) ?></p>
          <a href="<?= SITE_URL ?>/pages/news-detail.php?slug=<?= h($post['slug']) ?>" class="news-read-more">
            Read More <i data-feather="arrow-right" class="icon-xs"></i>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ FACULTY ══════════════════════════════════════════════════════════════ -->
<section class="faculty-section">
  <div class="container">
    <div class="section-header center">
      <span class="section-label">Our Team</span>
      <h2 class="section-title">Featured Faculty</h2>
      <p class="section-sub">Learn from experienced academics and industry practitioners who are leaders in their fields.</p>
    </div>
    <div class="faculty-grid">
      <?php foreach ($faculty as $f):
        $initials = implode('', array_map(fn($p) => strtoupper($p[0]), array_slice(explode(' ', $f['name']), 0, 2)));
      ?>
      <div class="faculty-card animate-on-scroll">
        <?php if ($f['photo']): ?>
        <img src="<?= h(resolveImageUrl($f['photo'])) ?>" alt="<?= h($f['name']) ?>" class="faculty-photo">
        <?php else: ?>
        <div class="faculty-photo-placeholder"><?= $initials ?></div>
        <?php endif; ?>
        <div class="faculty-body">
          <h3><?= h($f['name']) ?></h3>
          <div class="faculty-title"><?= h($f['designation']) ?></div>
          <div class="faculty-dept"><?= h($f['dept_name']) ?></div>
          <?php if ($f['specializations']): ?>
          <div class="faculty-tags">
            <?php foreach (array_slice(explode(',', $f['specializations']), 0, 2) as $tag): ?>
            <span class="faculty-tag"><?= h(trim($tag)) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:2rem">
      <a href="<?= SITE_URL ?>/pages/faculty.php" class="btn btn-ghost">Meet All Faculty <i data-feather="arrow-right" class="icon-xs"></i></a>
    </div>
  </div>
</section>

<!-- ══ TESTIMONIALS ══════════════════════════════════════════════════════════ -->
<section class="testimonials-section">
  <div class="container">
    <div class="section-header center">
      <span class="section-label">Alumni Voices</span>
      <h2 class="section-title">What Our Graduates Say</h2>
    </div>
    <div class="testimonials-grid">
      <?php foreach ($testimonials as $t):
        $initials = implode('', array_map(fn($p) => strtoupper($p[0]), array_slice(explode(' ', $t['name']), 0, 2)));
      ?>
      <div class="testimonial-card animate-on-scroll">
        <div class="testimonial-quote">"</div>
        <p class="testimonial-text"><?= h($t['quote']) ?></p>
        <div class="testimonial-author">
          <?php if (!empty($t['photo'])): ?>
          <img src="<?= h(resolveImageUrl($t['photo'])) ?>" alt="<?= h($t['name']) ?>" class="testimonial-avatar" style="object-fit:cover">
          <?php else: ?>
          <div class="testimonial-avatar"><?= $initials ?></div>
          <?php endif; ?>
          <div>
            <div class="testimonial-name"><?= h($t['name']) ?></div>
            <div class="testimonial-program"><?= h($t['program']) ?></div>
            <div class="stars"><?= str_repeat('★', $t['rating']) ?><?= str_repeat('☆', 5 - $t['rating']) ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ GALLERY PREVIEW ══════════════════════════════════════════════════════ -->
<?php if ($gallery): ?>
<section class="gallery-section">
  <div class="container">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem">
      <div>
        <span class="section-label">Campus Life</span>
        <h2 class="section-title">Our Gallery</h2>
      </div>
      <a href="<?= SITE_URL ?>/pages/gallery.php" class="btn btn-ghost">View All <i data-feather="arrow-right" class="icon-xs"></i></a>
    </div>
    <div class="gallery-grid">
      <?php foreach ($gallery as $img): ?>
      <div class="gallery-item" data-lightbox="<?= h(resolveImageUrl($img['image_url'])) ?>" title="<?= h($img['title']) ?>">
        <img src="<?= h(imageThumb($img['image_url'])) ?>" alt="<?= h($img['title']) ?>" loading="lazy">
        <div class="gallery-overlay"><span><?= h($img['title']) ?></span></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── Lightbox ──────────────────────────────────────────────────────────── -->
<div class="lightbox" id="lightbox">
  <div id="lbClose" class="lightbox-close"><i data-feather="x"></i></div>
  <img id="lbImg" src="" alt="Gallery image">
</div>

<!-- ══ CTA BANNER ════════════════════════════════════════════════════════════ -->
<section class="cta-section">
  <div class="container cta-inner">
    <div>
      <h2 class="cta-title">Ready to Start Your Journey?</h2>
      <p class="cta-sub">Applications for Fall 2025 are open. Secure your place at Varendra University today.</p>
    </div>
    <div class="cta-actions">
      <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-outline btn-lg">Apply Now</a>
      <a href="<?= SITE_URL ?>/pages/contact.php" class="btn btn-lg" style="background:var(--white);color:var(--teal-700)">Contact Us</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
