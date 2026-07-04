<?php
$pageTitle = 'About Us';
require_once __DIR__ . '/../includes/config.php';
$stats   = db_all("SELECT * FROM stats ORDER BY sort");
$gallery = db_all("SELECT * FROM gallery ORDER BY created_at DESC LIMIT 6");
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>About</span>
    </div>
    <h1>About Varendra University</h1>
    <p>Committed to excellence in education, research, and community since <?= FOUNDED_YEAR ?>.</p>
  </div>
</div>

<section style="padding:5rem 0">
  <div class="container" style="display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:center">
    <div>
      <span class="section-label">Our Story</span>
      <h2 style="margin-bottom:1rem">Shaping Bangladesh's Academic Future</h2>
      <p style="margin-bottom:1rem">Varendra University (VU) was established in <?= FOUNDED_YEAR ?> in Rajshahi, Bangladesh, with a mission to provide high-quality higher education that empowers students to excel in a rapidly changing world.</p>
      <p style="margin-bottom:1rem">Named after the historic Varendra region — the ancient seat of learning in Bengal — our university carries forward a tradition of scholarly pursuit and intellectual curiosity that stretches back centuries.</p>
      <p style="margin-bottom:2rem">Today, VU is home to over 12,000 students, 350+ faculty members, and six thriving academic departments offering undergraduate, graduate, and doctoral programs accredited by the University Grants Commission (UGC) of Bangladesh.</p>
      <div style="display:flex;gap:1rem;flex-wrap:wrap">
        <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-primary">Apply Now</a>
        <a href="<?= SITE_URL ?>/pages/contact.php" class="btn btn-ghost">Get In Touch</a>
      </div>
    </div>
    <div style="background:var(--gray-100);border-radius:var(--radius-lg);overflow:hidden;height:400px">
      <img src="https://images.unsplash.com/photo-1562774053-701939374585?w=700&q=80" alt="VU Campus" style="width:100%;height:100%;object-fit:cover">
    </div>
  </div>
</section>

<!-- Stats -->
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

<!-- Mission / Vision -->
<section style="padding:5rem 0;background:var(--gray-50)">
  <div class="container">
    <div class="section-header center">
      <span class="section-label">Our Values</span>
      <h2>Mission, Vision & Core Values</h2>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem">
      <?php $mvv = [
        ['target','Mission','To provide accessible, high-quality education that fosters critical thinking, innovation, and a commitment to serving society.','var(--indigo-600)','var(--indigo-50)'],
        ['eye','Vision','To be a leading university in South Asia, recognized for academic excellence, impactful research, and producing ethical global citizens.','var(--teal-600)','var(--teal-100)'],
        ['heart','Core Values','Integrity · Academic Excellence · Innovation · Inclusivity · Community Engagement · Global Perspective.','var(--amber-500)','var(--amber-100)'],
      ]; foreach ($mvv as $v): ?>
      <div style="background:var(--white);border-radius:var(--radius-md);padding:2rem;border:1px solid var(--gray-200);text-align:center">
        <div style="width:60px;height:60px;background:<?= $v[4] ?>;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:<?= $v[3] ?>">
          <i data-feather="<?= $v[0] ?>" style="width:26px;height:26px"></i>
        </div>
        <h3 style="margin-bottom:.75rem"><?= $v[1] ?></h3>
        <p style="font-size:.9rem;line-height:1.7"><?= $v[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($gallery): ?>
<!-- Gallery Section -->
<section style="padding:5rem 0;background:var(--gray-50)">
  <div class="container">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem;margin-bottom:2rem">
      <div>
        <span class="section-label">Campus Life</span>
        <h2 class="section-title">Our Gallery</h2>
        <p class="section-sub">A glimpse into life at Varendra University.</p>
      </div>
      <a href="<?= SITE_URL ?>/pages/gallery.php" class="btn btn-ghost">View Full Gallery <i data-feather="arrow-right" class="icon-xs"></i></a>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);grid-template-rows:repeat(2,200px);gap:.75rem">
      <?php foreach ($gallery as $i => $img): ?>
      <div class="gallery-item" <?= $i===0?'style="grid-row:span 2"':'' ?> data-lightbox="<?= h(resolveImageUrl($img['image_url'])) ?>">
        <img src="<?= h(imageThumb($img['image_url'])) ?>" alt="<?= h($img['title']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover">
        <div class="gallery-overlay"><span><?= h($img['title']) ?></span></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<div class="lightbox" id="lightbox">
  <div id="lbClose" class="lightbox-close"><i data-feather="x"></i></div>
  <img id="lbImg" src="" alt="Gallery image">
</div>
<?php endif; ?>

<!-- CTA -->
<section class="cta-section">
  <div class="container cta-inner">
    <div>
      <h2 class="cta-title">Be Part of Our Story</h2>
      <p class="cta-sub">Join thousands of students who have transformed their lives at Varendra University.</p>
    </div>
    <div class="cta-actions">
      <a href="<?= SITE_URL ?>/pages/admission.php" class="btn btn-outline btn-lg">Apply for Admission</a>
      <a href="<?= SITE_URL ?>/pages/programs.php" class="btn btn-lg" style="background:var(--white);color:var(--teal-700)">Explore Programs</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
