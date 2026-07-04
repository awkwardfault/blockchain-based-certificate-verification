<?php
$pageTitle = 'Site Settings';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$success = '';
$error = '';

// ── Handle logo/hero-bg removal (moved to the top, before any HTML output) ──
if (isset($_GET['remove_logo'])) {
  db_exec("INSERT INTO settings (setting_key, setting_value) VALUES ('site_logo','') ON DUPLICATE KEY UPDATE setting_value=''");
  $success = 'Logo removed.';
}
if (isset($_GET['remove_hero_bg'])) {
  db_exec("INSERT INTO settings (setting_key, setting_value) VALUES ('hero_bg_image','') ON DUPLICATE KEY UPDATE setting_value=''");
  db_exec("INSERT INTO settings (setting_key, setting_value) VALUES ('hero_bg_type','gradient') ON DUPLICATE KEY UPDATE setting_value='gradient'");
  $success = 'Hero background removed.';
}

// ── Save settings ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $section = $_POST['section'] ?? '';

  // Generic upsert helper
  $upsert = function (string $key, string $value) {
    db_exec("INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
      [$key, $value]
    );
  };

  // ── Branding ──────────────────────────────────────────────────────────────
  if ($section === 'branding') {
    $upsert('site_name', trim($_POST['site_name'] ?? ''));
    $upsert('site_tagline', trim($_POST['site_tagline'] ?? ''));

    // Logo upload or URL
    $existingLogo = getSetting('site_logo');
    $logoUpload = handleImageUpload('site_logo_file', 'branding', $existingLogo ?: null);
    if ($logoUpload['error']) {
      $error = $logoUpload['error'];
    } else {
      $logo = $logoUpload['path'];
      if (!$_FILES['site_logo_file']['name'] && trim($_POST['site_logo_url'] ?? '')) {
        $logo = trim($_POST['site_logo_url']);
      }
      $upsert('site_logo', $logo ?? $existingLogo ?? '');
    }

    if (!$error)
      $success = 'Branding settings saved.';
  }

  // ── Theme / Colors ────────────────────────────────────────────────────────
  if ($section === 'theme') {
    foreach (['color_primary', 'color_primary_dark', 'color_accent', 'color_highlight'] as $key) {
      $upsert($key, trim($_POST[$key] ?? ''));
    }
    $success = 'Color theme saved. Reload the website to see changes.';
  }

  // ── Typography ────────────────────────────────────────────────────────────
  if ($section === 'typography') {
    $upsert('font_body', trim($_POST['font_body'] ?? 'Inter'));
    $upsert('font_display', trim($_POST['font_display'] ?? 'Playfair Display'));
    $upsert('font_base_size', (string) (int) ($_POST['font_base_size'] ?? 16));
    $success = 'Typography saved. Reload the website to see changes.';
  }

  // ── Hero Section ──────────────────────────────────────────────────────────
  if ($section === 'hero') {
    $upsert('hero_title', trim($_POST['hero_title'] ?? ''));
    $upsert('hero_subtitle', trim($_POST['hero_subtitle'] ?? ''));
    $upsert('hero_bg_type', $_POST['hero_bg_type'] ?? 'gradient');

    // Hero background image: upload or URL
    $existingHero = getSetting('hero_bg_image');
    $heroUpload = handleImageUpload('hero_bg_file', 'branding', $existingHero ?: null);
    if ($heroUpload['error']) {
      $error = $heroUpload['error'];
    } else {
      $heroBg = $heroUpload['path'];
      if (!$_FILES['hero_bg_file']['name'] && trim($_POST['hero_bg_url'] ?? '')) {
        $heroBg = trim($_POST['hero_bg_url']);
      }
      $upsert('hero_bg_image', $heroBg ?? $existingHero ?? '');
    }

    if (!$error)
      $success = 'Hero section saved.';
  }
}

// ── Load current settings ─────────────────────────────────────────────────────
$s = getAllSettings();

// Preset font options
$fontBodyOptions = ['Inter', 'Roboto', 'Open Sans', 'Lato', 'Nunito', 'Poppins', 'Source Sans Pro', 'DM Sans', 'Raleway', 'Outfit'];
$fontDisplayOptions = ['Playfair Display', 'Merriweather', 'Lora', 'Cormorant Garamond', 'DM Serif Display', 'EB Garamond', 'Spectral', 'Libre Baskerville'];

// Color presets
$colorPresets = [
  ['name' => 'Indigo & Teal (Default)', 'primary' => '#4F46E5', 'dark' => '#1E1B4B', 'accent' => '#0D9488', 'highlight' => '#F59E0B'],
  ['name' => 'Royal Blue & Gold', 'primary' => '#1D4ED8', 'dark' => '#1E3A8A', 'accent' => '#B45309', 'highlight' => '#EAB308'],
  ['name' => 'Deep Green & Orange', 'primary' => '#059669', 'dark' => '#064E3B', 'accent' => '#EA580C', 'highlight' => '#FBBF24'],
  ['name' => 'Crimson & Teal', 'primary' => '#DC2626', 'dark' => '#7F1D1D', 'accent' => '#0891B2', 'highlight' => '#F59E0B'],
  ['name' => 'Purple & Pink', 'primary' => '#7C3AED', 'dark' => '#2E1065', 'accent' => '#DB2777', 'highlight' => '#F59E0B'],
  ['name' => 'Slate & Emerald', 'primary' => '#475569', 'dark' => '#0F172A', 'accent' => '#10B981', 'highlight' => '#F97316'],
];
?>

<?php if ($success): ?>
  <div class="alert alert-success" style="margin-bottom:1.5rem">
    <i data-feather="check-circle" class="icon-sm"></i> <?= h($success) ?>
  </div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert-error" style="margin-bottom:1.5rem">
    <i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?>
  </div>
<?php endif; ?>

<!-- ── Live preview banner ──────────────────────────────────────────────────── -->
<div
  style="background:var(--indigo-50);border:1px solid var(--indigo-100);border-radius:var(--radius-md);padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
  <div style="display:flex;align-items:center;gap:.5rem;font-size:.875rem;color:var(--indigo-700)">
    <i data-feather="info" class="icon-sm"></i>
    Changes apply site-wide instantly after saving. Click below to preview the website.
  </div>
  <a href="<?= SITE_URL ?>/index.php" target="_blank" class="btn btn-ghost btn-sm">
    <i data-feather="external-link" class="icon-xs"></i> Preview Website
  </a>
</div>

<div style="display:grid;grid-template-columns:220px 1fr;gap:1.5rem;align-items:start">

  <!-- ── Sidebar tabs ──────────────────────────────────────────────────────── -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);overflow:hidden">
    <?php $tabs = [
      'branding' => ['paint-bucket', 'Branding & Logo'],
      'theme' => ['droplet', 'Color Theme'],
      'typography' => ['type', 'Typography'],
      'hero' => ['image', 'Hero Section'],
    ];
    $activeTab = $_GET['tab'] ?? 'branding';
    foreach ($tabs as $tab => [$icon, $label]): ?>
      <a href="?tab=<?= $tab ?>"
        style="display:flex;align-items:center;gap:.65rem;padding:.9rem 1.25rem;font-size:.875rem;font-weight:500;color:<?= $activeTab === $tab ? 'var(--indigo-600)' : 'var(--gray-700)' ?>;background:<?= $activeTab === $tab ? 'var(--indigo-50)' : 'transparent' ?>;border-left:3px solid <?= $activeTab === $tab ? 'var(--indigo-600)' : 'transparent' ?>;transition:all .2s;text-decoration:none">
        <i data-feather="<?= $icon ?>" class="icon-sm"></i> <?= $label ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- ── Main panel ────────────────────────────────────────────────────────── -->
  <div>

    <!-- ════ BRANDING & LOGO ════════════════════════════════════════════════ -->
    <?php if ($activeTab === 'branding'): ?>
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:2rem">
        <h2 style="font-size:1.15rem;margin-bottom:.25rem">Branding & Logo</h2>
        <p style="font-size:.85rem;margin-bottom:1.75rem">Upload your university logo and set the site name displayed in
          the navigation, footer, and browser tab.</p>

        <!-- Current logo preview -->
        <div style="margin-bottom:1.75rem">
          <label class="form-label">Current Logo</label>
          <?php $currentLogo = $s['site_logo'] ? resolveImageUrl($s['site_logo']) : null; ?>
          <?php if ($currentLogo): ?>
            <div
              style="display:flex;align-items:center;gap:1rem;padding:1rem;background:var(--gray-50);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
              <img src="<?= h($currentLogo) ?>" alt="Logo"
                style="width:64px;height:64px;object-fit:contain;border-radius:var(--radius-sm);background:#fff;padding:4px">
              <div>
                <div style="font-size:.85rem;font-weight:600;color:var(--gray-800)">Logo uploaded</div>
                <div style="font-size:.75rem;color:var(--gray-400)">Shown in nav, footer & browser tab</div>
              </div>
              <a href="?tab=branding&remove_logo=1" class="btn btn-ghost btn-sm" style="margin-left:auto;color:#ef4444"
                onclick="return confirm('Remove logo and use text fallback?')">
                <i data-feather="trash-2" class="icon-xs"></i> Remove
              </a>
            </div>
          <?php else: ?>
            <div
              style="padding:1.5rem;background:var(--gray-50);border-radius:var(--radius-md);border:2px dashed var(--gray-200);text-align:center;color:var(--gray-400)">
              <i data-feather="image" style="width:32px;height:32px;margin-bottom:.5rem"></i>
              <p style="font-size:.85rem;margin:0">No logo uploaded — showing "VU" text mark</p>
            </div>
          <?php endif; ?>
        </div>

        <form method="post" enctype="multipart/form-data" data-validate>
          <input type="hidden" name="section" value="branding">

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem">
            <div class="form-group" style="margin:0">
              <label class="form-label">Upload Logo File</label>
              <input type="file" name="site_logo_file" class="form-control"
                accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
              <p style="font-size:.72rem;color:var(--gray-400);margin-top:.3rem">PNG or SVG recommended. Ideal size:
                200×200px.</p>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">— or — Logo URL</label>
              <input type="url" name="site_logo_url" class="form-control" placeholder="https://..."
                value="<?= h($s['site_logo'] && !str_starts_with($s['site_logo'], '/assets/') ? $s['site_logo'] : '') ?>">
            </div>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.75rem">
            <div class="form-group" style="margin:0">
              <label class="form-label">Site Name</label>
              <input type="text" name="site_name" class="form-control" value="<?= h($s['site_name']) ?>">
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Site Tagline</label>
              <input type="text" name="site_tagline" class="form-control" value="<?= h($s['site_tagline']) ?>">
            </div>
          </div>

          <!-- Live preview -->
          <div
            style="margin-bottom:1.75rem;padding:1.25rem;background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-md)">
            <label class="form-label" style="margin-bottom:.75rem">Nav Logo Preview</label>
            <div style="display:flex;align-items:center;gap:.65rem">
              <?php if ($currentLogo): ?>
                <img src="<?= h($currentLogo) ?>" style="width:44px;height:44px;border-radius:8px;object-fit:cover">
              <?php else: ?>
                <div class="logo-mark">VU</div>
              <?php endif; ?>
              <div>
                <span
                  style="display:block;font-weight:700;font-size:.95rem;color:var(--gray-900)"><?= h($s['site_name'] ?: 'Varendra University') ?></span>
                <span style="display:block;font-size:.7rem;color:var(--gray-400)">Est. <?= FOUNDED_YEAR ?></span>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary"><i data-feather="save" class="icon-xs"></i> Save Branding</button>
        </form>
      </div>

      <!-- ════ COLOR THEME ════════════════════════════════════════════════════ -->
    <?php elseif ($activeTab === 'theme'): ?>
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:2rem">
        <h2 style="font-size:1.15rem;margin-bottom:.25rem">Color Theme</h2>
        <p style="font-size:.85rem;margin-bottom:1.75rem">Choose a preset or pick custom colors. These control all
          buttons, navbars, headings and accents site-wide.</p>

        <!-- Preset swatches -->
        <div style="margin-bottom:1.75rem">
          <label class="form-label">Quick Presets</label>
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem">
            <?php foreach ($colorPresets as $preset): ?>
              <button type="button" class="preset-btn"
                onclick="applyPreset('<?= $preset['primary'] ?>','<?= $preset['dark'] ?>','<?= $preset['accent'] ?>','<?= $preset['highlight'] ?>')"
                style="padding:.75rem;border:2px solid var(--gray-200);border-radius:var(--radius-md);background:var(--white);cursor:pointer;text-align:left;transition:all .2s;display:flex;flex-direction:column;gap:.5rem">
                <div style="display:flex;gap:.3rem">
                  <span style="flex:1;height:20px;border-radius:4px;background:<?= $preset['primary'] ?>"></span>
                  <span style="flex:1;height:20px;border-radius:4px;background:<?= $preset['dark'] ?>"></span>
                  <span style="flex:1;height:20px;border-radius:4px;background:<?= $preset['accent'] ?>"></span>
                  <span style="width:20px;height:20px;border-radius:4px;background:<?= $preset['highlight'] ?>"></span>
                </div>
                <span style="font-size:.75rem;font-weight:600;color:var(--gray-700)"><?= h($preset['name']) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <form method="post" data-validate>
          <input type="hidden" name="section" value="theme">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.75rem">
            <?php $colorFields = [
              'color_primary' => ['Primary Color', 'Main color for buttons, links, nav highlights'],
              'color_primary_dark' => ['Dark Primary', 'Used for hero backgrounds, sidebar, footer'],
              'color_accent' => ['Accent Color', 'Teal/green for secondary elements & CTA bar'],
              'color_highlight' => ['Highlight Color', 'Amber for badges, stats & hero label'],
            ]; ?>
            <?php foreach ($colorFields as $key => [$label, $desc]): ?>
              <div class="form-group" style="margin:0">
                <label class="form-label"><?= $label ?></label>
                <div style="display:flex;gap:.5rem;align-items:center">
                  <input type="color" name="<?= $key ?>" id="<?= $key ?>" value="<?= h($s[$key] ?: '#4F46E5') ?>"
                    style="width:48px;height:42px;padding:.25rem;border:1.5px solid var(--gray-200);border-radius:var(--radius-sm);cursor:pointer"
                    oninput="document.getElementById('txt_<?= $key ?>').value=this.value;updatePreview()">
                  <input type="text" id="txt_<?= $key ?>" value="<?= h($s[$key] ?: '#4F46E5') ?>" maxlength="7"
                    style="flex:1;padding:.65rem .75rem;border:1.5px solid var(--gray-200);border-radius:var(--radius-sm);font-size:.875rem;font-family:monospace"
                    oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)){document.getElementById('<?= $key ?>').value=this.value;updatePreview()}">
                </div>
                <p style="font-size:.72rem;color:var(--gray-400);margin-top:.25rem"><?= $desc ?></p>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Live color preview -->
          <div style="margin-bottom:1.75rem">
            <label class="form-label">Live Preview</label>
            <div id="colorPreview"
              style="border:1px solid var(--gray-200);border-radius:var(--radius-md);overflow:hidden">
              <div id="prev-hero" style="padding:1.25rem;background:#1E1B4B;display:flex;align-items:center;gap:.75rem">
                <div id="prev-logo"
                  style="width:36px;height:36px;border-radius:8px;background:#4F46E5;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:.75rem">
                  VU</div>
                <div style="color:#fff;font-weight:700;font-size:.9rem"><?= h($s['site_name'] ?: 'Varendra University') ?>
                </div>
                <div style="margin-left:auto;display:flex;gap:.5rem">
                  <div id="prev-btn"
                    style="padding:.35rem .85rem;background:#4F46E5;color:#fff;border-radius:6px;font-size:.75rem;font-weight:600">
                    Apply Now</div>
                </div>
              </div>
              <div style="padding:1.25rem;background:#f9fafb;display:flex;gap:.75rem;flex-wrap:wrap">
                <div id="prev-badge"
                  style="padding:.2rem .7rem;background:#0D9488;color:#fff;border-radius:999px;font-size:.72rem;font-weight:700">
                  Announcements</div>
                <div id="prev-link" style="font-size:.875rem;font-weight:600;color:#4F46E5;cursor:pointer">View Programs →
                </div>
                <div id="prev-stat" style="font-size:1.25rem;font-weight:800;color:#F59E0B">12,000+</div>
              </div>
              <div id="prev-cta"
                style="padding:1rem 1.25rem;background:#0D9488;display:flex;justify-content:space-between;align-items:center">
                <span style="color:#fff;font-weight:700;font-size:.9rem">Ready to Start Your Journey?</span>
                <div
                  style="padding:.4rem .9rem;border:2px solid rgba(255,255,255,.6);color:#fff;border-radius:6px;font-size:.75rem;font-weight:600">
                  Apply Now</div>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary"><i data-feather="save" class="icon-xs"></i> Save Color
            Theme</button>
        </form>
      </div>

      <!-- ════ TYPOGRAPHY ════════════════════════════════════════════════════ -->
    <?php elseif ($activeTab === 'typography'): ?>
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:2rem">
        <h2 style="font-size:1.15rem;margin-bottom:.25rem">Typography</h2>
        <p style="font-size:.85rem;margin-bottom:1.75rem">Choose fonts for body text and display headings. Fonts load from
          Google Fonts. Adjust base size to scale all text.</p>

        <form method="post" data-validate>
          <input type="hidden" name="section" value="typography">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem">
            <div class="form-group" style="margin:0">
              <label class="form-label">Body Font</label>
              <select name="font_body" class="form-control" onchange="updateTypoPreview()">
                <?php foreach ($fontBodyOptions as $f): ?>
                  <option value="<?= h($f) ?>" <?= $s['font_body'] === $f ? 'selected' : '' ?>><?= h($f) ?></option>
                <?php endforeach; ?>
              </select>
              <p style="font-size:.72rem;color:var(--gray-400);margin-top:.25rem">Used for paragraphs, labels, and UI
                text.</p>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Display / Heading Font</label>
              <select name="font_display" class="form-control" onchange="updateTypoPreview()">
                <?php foreach ($fontDisplayOptions as $f): ?>
                  <option value="<?= h($f) ?>" <?= $s['font_display'] === $f ? 'selected' : '' ?>><?= h($f) ?></option>
                <?php endforeach; ?>
              </select>
              <p style="font-size:.72rem;color:var(--gray-400);margin-top:.25rem">Used for all h1–h6 headings.</p>
            </div>
          </div>

          <div class="form-group" style="max-width:280px;margin-bottom:1.5rem">
            <label class="form-label">Base Font Size: <strong
                id="sizeLabel"><?= h($s['font_base_size'] ?: '16') ?>px</strong></label>
            <input type="range" name="font_base_size" id="fontSizeSlider" min="13" max="20"
              value="<?= h($s['font_base_size'] ?: '16') ?>" style="width:100%;accent-color:var(--indigo-600)"
              oninput="document.getElementById('sizeLabel').textContent=this.value+'px';updateTypoPreview()">
            <div style="display:flex;justify-content:space-between;font-size:.7rem;color:var(--gray-400)"><span>13px
                (small)</span><span>20px (large)</span></div>
          </div>

          <!-- Live typography preview -->
          <div
            style="margin-bottom:1.75rem;padding:1.5rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-md)"
            id="typoPreview">
            <div id="prev-heading"
              style="font-family:'<?= h($s['font_display'] ?: 'Playfair Display') ?>',serif;font-size:1.6rem;font-weight:700;color:var(--gray-900);margin-bottom:.5rem">
              Shaping Minds. Building Futures.
            </div>
            <div id="prev-body"
              style="font-family:'<?= h($s['font_body'] ?: 'Inter') ?>',sans-serif;font-size:<?= h($s['font_base_size'] ?: '16') ?>px;color:var(--gray-600);line-height:1.65">
              Varendra University offers world-class education, cutting-edge research facilities, and a vibrant campus
              life to prepare you for a successful global career.
            </div>
            <div style="margin-top:.85rem;display:flex;gap:1.5rem">
              <div id="prev-label"
                style="font-family:'<?= h($s['font_body'] ?: 'Inter') ?>',sans-serif;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--teal-600)">
                Academic Programs</div>
              <div id="prev-num"
                style="font-family:'<?= h($s['font_display'] ?: 'Playfair Display') ?>',serif;font-size:1.4rem;font-weight:800;color:var(--amber-500)">
                12,000+</div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary"><i data-feather="save" class="icon-xs"></i> Save
            Typography</button>
        </form>
      </div>

      <!-- ════ HERO SECTION ════════════════════════════════════════════════════ -->
    <?php elseif ($activeTab === 'hero'): ?>
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:2rem">
        <h2 style="font-size:1.15rem;margin-bottom:.25rem">Homepage Hero Section</h2>
        <p style="font-size:.85rem;margin-bottom:1.75rem">Control the hero headline, subtitle text, and background style
          (gradient, solid image, or blended image+overlay).</p>

        <!-- Current hero bg preview -->
        <?php $currentHeroBg = $s['hero_bg_image'] ? resolveImageUrl($s['hero_bg_image']) : null; ?>
        <div style="margin-bottom:1.75rem">
          <label class="form-label">Current Hero Background</label>
          <div
            style="position:relative;border-radius:var(--radius-md);overflow:hidden;height:160px;background:linear-gradient(135deg,#0F0D29,#1E1B4B)">
            <?php if ($currentHeroBg): ?>
              <img src="<?= h($currentHeroBg) ?>" alt="Hero BG" style="width:100%;height:100%;object-fit:cover;opacity:.55">
            <?php endif; ?>
            <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:1.5rem">
              <div style="text-align:center">
                <div style="font-size:1.4rem;font-weight:800;color:#fff;margin-bottom:.35rem">
                  <?= h(strip_tags($s['hero_title'] ?: 'Shaping Minds. Building Futures.')) ?></div>
                <div style="font-size:.8rem;color:rgba(255,255,255,.7);max-width:400px">
                  <?= h($s['hero_subtitle'] ?: '') ?></div>
              </div>
            </div>
            <?php if ($currentHeroBg): ?>
              <a href="?tab=hero&remove_hero_bg=1" class="btn btn-sm"
                style="position:absolute;top:.5rem;right:.5rem;background:rgba(0,0,0,.5);color:#fff"
                onclick="return confirm('Remove hero background image?')">
                <i data-feather="trash-2" class="icon-xs"></i> Remove Image
              </a>
            <?php endif; ?>
          </div>
        </div>

        <form method="post" enctype="multipart/form-data" data-validate>
          <input type="hidden" name="section" value="hero">

          <!-- Hero text -->
          <div class="form-group">
            <label class="form-label">Hero Headline</label>
            <input type="text" name="hero_title" class="form-control"
              value="<?= h(strip_tags($s['hero_title'] ?: 'Shaping Minds. Building Futures.')) ?>">
            <p style="font-size:.72rem;color:var(--gray-400);margin-top:.25rem">Large headline text on the homepage hero.
            </p>
          </div>
          <div class="form-group">
            <label class="form-label">Hero Subtitle</label>
            <textarea name="hero_subtitle" class="form-control" rows="3"><?= h($s['hero_subtitle'] ?: '') ?></textarea>
          </div>

          <!-- Background type -->
          <div class="form-group">
            <label class="form-label">Background Style</label>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem;margin-top:.4rem">
              <?php $bgTypes = ['gradient' => ['cpu', 'Gradient Only', 'Deep indigo gradient (default)'], 'image' => ['image', 'Full Image', 'Your uploaded image fills the hero'], 'overlay' => ['layers', 'Image + Overlay', 'Image behind a dark gradient']]; ?>
              <?php foreach ($bgTypes as $val => [$icon, $label, $desc]): ?>
                <label
                  style="display:block;border:2px solid <?= $s['hero_bg_type'] === $val ? 'var(--indigo-600)' : 'var(--gray-200)' ?>;border-radius:var(--radius-md);padding:1rem;cursor:pointer;transition:all .2s"
                  onclick="this.querySelector('input').checked=true">
                  <input type="radio" name="hero_bg_type" value="<?= $val ?>" <?= $s['hero_bg_type'] === $val ? 'checked' : '' ?>
                    style="display:none">
                  <div style="text-align:center">
                    <i data-feather="<?= $icon ?>"
                      style="width:24px;height:24px;color:<?= $s['hero_bg_type'] === $val ? 'var(--indigo-600)' : 'var(--gray-400)' ?>;margin-bottom:.5rem"></i>
                    <div style="font-weight:600;font-size:.875rem;color:var(--gray-800)"><?= $label ?></div>
                    <div style="font-size:.72rem;color:var(--gray-400);margin-top:.2rem"><?= $desc ?></div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Image upload -->
          <div
            style="border:1px solid var(--gray-200);border-radius:var(--radius-md);padding:1.25rem;margin-bottom:1.5rem">
            <h4 style="font-size:.875rem;font-weight:700;margin-bottom:1rem;color:var(--gray-700)">Background Image (for
              Image or Overlay styles)</h4>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
              <div class="form-group" style="margin:0">
                <label class="form-label">Upload Image</label>
                <input type="file" name="hero_bg_file" class="form-control" accept="image/jpeg,image/png,image/webp">
                <p style="font-size:.72rem;color:var(--gray-400);margin-top:.25rem">Recommended: 1920×1080px or wider.</p>
              </div>
              <div class="form-group" style="margin:0">
                <label class="form-label">— or — Image URL</label>
                <input type="url" name="hero_bg_url" class="form-control" placeholder="https://images.unsplash.com/..."
                  value="<?= h($s['hero_bg_image'] && !str_starts_with($s['hero_bg_image'], '/assets/') ? $s['hero_bg_image'] : '') ?>">
              </div>
            </div>
            <!-- Quick-pick Unsplash suggestions -->
            <div style="margin-top:1rem">
              <label class="form-label" style="font-size:.75rem">Quick-Pick Campus Images</label>
              <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <?php $suggestions = [
                  'https://images.unsplash.com/photo-1562774053-701939374585?w=1600' => 'Campus Building',
                  'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=1600' => 'Graduation',
                  'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?w=1600' => 'Library',
                  'https://images.unsplash.com/photo-1519452635265-7b1fbfd1e4e0?w=1600' => 'Lecture Hall',
                  'https://images.unsplash.com/photo-1607237138185-eedd9c632b0b?w=1600' => 'University',
                  'https://images.unsplash.com/photo-1498243691581-b145c3f54a5a?w=1600' => 'Campus Life',
                ]; ?>
                <?php foreach ($suggestions as $url => $label): ?>
                  <button type="button" onclick="document.querySelector('[name=hero_bg_url]').value='<?= $url ?>'"
                    style="padding:.35rem .75rem;font-size:.75rem;background:var(--gray-100);border:1px solid var(--gray-200);border-radius:6px;cursor:pointer;transition:all .2s">
                    <?= $label ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary"><i data-feather="save" class="icon-xs"></i> Save Hero
            Settings</button>
        </form>
      </div>

    <?php endif; ?>
  </div><!-- /main panel -->
</div><!-- /grid -->

<!-- JavaScript for live previews ─────────────────────────────────────────── -->
<script>
  // ── Color preset applier ──────────────────────────────────────────────────────
  function applyPreset(primary, dark, accent, highlight) {
    const map = {
      color_primary: primary, color_primary_dark: dark,
      color_accent: accent, color_highlight: highlight
    };
    Object.entries(map).forEach(([key, val]) => {
      const cp = document.getElementById(key);
      const tx = document.getElementById('txt_' + key);
      if (cp) cp.value = val;
      if (tx) tx.value = val;
    });
    // highlight preset card
    document.querySelectorAll('.preset-btn').forEach(b => b.style.borderColor = 'var(--gray-200)');
    event.currentTarget.style.borderColor = 'var(--indigo-600)';
    updatePreview();
  }

  // ── Live color preview ────────────────────────────────────────────────────────
  function updatePreview() {
    const primary = document.getElementById('color_primary')?.value || '#4F46E5';
    const dark = document.getElementById('color_primary_dark')?.value || '#1E1B4B';
    const accent = document.getElementById('color_accent')?.value || '#0D9488';
    const highlight = document.getElementById('color_highlight')?.value || '#F59E0B';

    const $ = id => document.getElementById(id);
    if ($('prev-hero')) $('prev-hero').style.background = dark;
    if ($('prev-logo')) $('prev-logo').style.background = primary;
    if ($('prev-btn')) $('prev-btn').style.background = primary;
    if ($('prev-badge')) $('prev-badge').style.background = accent;
    if ($('prev-link')) $('prev-link').style.color = primary;
    if ($('prev-stat')) $('prev-stat').style.color = highlight;
    if ($('prev-cta')) $('prev-cta').style.background = accent;
  }

  // Keep text inputs and color pickers in sync on both directions
  document.querySelectorAll('input[type="text"][id^="txt_"]').forEach(tx => {
    tx.addEventListener('input', () => {
      const key = tx.id.replace('txt_', '');
      const cp = document.getElementById(key);
      if (cp && /^#[0-9A-Fa-f]{6}$/.test(tx.value)) cp.value = tx.value;
      updatePreview();
    });
  });

  // ── Typography live preview ───────────────────────────────────────────────────
  function updateTypoPreview() {
    const bodyFont = document.querySelector('[name=font_body]')?.value || 'Inter';
    const displayFont = document.querySelector('[name=font_display]')?.value || 'Playfair Display';
    const size = document.getElementById('fontSizeSlider')?.value || '16';

    // Load font from Google Fonts dynamically
    const link = document.getElementById('typo-preview-font') || document.createElement('link');
    link.id = 'typo-preview-font';
    link.rel = 'stylesheet';
    link.href = `https://fonts.googleapis.com/css2?family=${bodyFont.replace(/ /g, '+')}:wght@400;600&family=${displayFont.replace(/ /g, '+')}:wght@700&display=swap`;
    document.head.appendChild(link);

    const $ = id => document.getElementById(id);
    const setFont = (id, font, sz) => {
      if ($(id)) {
        $(id).style.fontFamily = `'${font}', serif`;
        if (sz) $(id).style.fontSize = sz + 'px';
      }
    };
    setFont('prev-heading', displayFont);
    setFont('prev-body', bodyFont, size);
    setFont('prev-label', bodyFont);
    setFont('prev-num', displayFont);
  }
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>