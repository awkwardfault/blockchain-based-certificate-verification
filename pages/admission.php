<?php
$pageTitle = 'Apply for Admission';
require_once __DIR__ . '/../includes/config.php';

$programs = db_all("SELECT p.*, d.name AS dept FROM programs p JOIN departments d ON d.id=p.department_id WHERE p.is_active=1 ORDER BY p.level, p.name");
$success    = $error = '';
$newAppId   = null;
$newAppData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['first_name','last_name','email','phone','dob','gender','address','program_id','ssc_result','hsc_result','statement'];
    $data   = [];
    foreach ($fields as $f) $data[$f] = trim($_POST[$f] ?? '');

    if (!$data['first_name'] || !$data['last_name'] || !$data['email'] || !$data['program_id']) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (db_one("SELECT id FROM admissions WHERE email=? AND program_id=?", [$data['email'], $data['program_id']])) {
        $error = 'You have already applied for this program with this email.';
    } else {
        $newAppId = db_exec(
            "INSERT INTO admissions (first_name,last_name,email,phone,dob,gender,address,program_id,ssc_result,hsc_result,statement)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            array_values($data)
        );
        $newAppData = $data;
        $prog = db_one("SELECT name FROM programs WHERE id=?", [$data['program_id']]);
        $newAppData['program_name'] = $prog['name'] ?? '';
        $success = 'Application submitted successfully!';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Admission</span>
    </div>
    <h1>Apply for Admission</h1>
    <p>Fall 2025 Semester — Applications close July 31, 2025</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50)">
  <div class="container" style="display:grid;grid-template-columns:2fr 1fr;gap:2.5rem;align-items:start">

    <!-- Form -->
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:2.5rem;border:1px solid var(--gray-200)">
      <h2 style="margin-bottom:.25rem;font-size:1.5rem">Admission Application</h2>
      <p style="font-size:.875rem;margin-bottom:2rem">Fields marked <span style="color:#ef4444">*</span> are required.</p>

      <?php if ($success && $newAppId): ?>
      <!-- ── Application ID Confirmation Card ── -->
      <div style="text-align:center;padding:2rem 1rem">
        <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--teal-600),var(--indigo-600));display:flex;align-items:center;justify-content:center;margin:0 auto 1.25rem">
          <i data-feather="check" style="width:32px;height:32px;color:#fff"></i>
        </div>
        <h2 style="margin-bottom:.35rem;color:var(--gray-900)">Application Submitted!</h2>
        <p style="color:var(--gray-500);font-size:.95rem;margin-bottom:2rem">Save your Application ID — you will need it to track your status.</p>

        <!-- Big Application ID box -->
        <div style="background:linear-gradient(135deg,var(--indigo-900),var(--indigo-700));border-radius:var(--radius-lg);padding:1.75rem 2rem;margin-bottom:1.5rem;position:relative;overflow:hidden">
          <div style="position:absolute;inset:0;background-image:radial-gradient(circle at 80% 20%,rgba(13,148,136,.25) 0%,transparent 50%);pointer-events:none"></div>
          <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.6);margin-bottom:.5rem">Your Application ID</div>
          <div style="font-size:3.5rem;font-weight:800;color:#fff;font-family:var(--font-display);line-height:1;margin-bottom:.5rem">#<?= $newAppId ?></div>
          <div style="font-size:.8rem;color:rgba(255,255,255,.6)">Keep this ID safe — required to track your application</div>
          <button onclick="copyId()" style="position:absolute;top:1rem;right:1rem;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.3);color:#fff;border-radius:8px;padding:.4rem .8rem;font-size:.75rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:.35rem" id="copyBtn">
            <i data-feather="copy" style="width:14px;height:14px"></i> Copy
          </button>
        </div>

        <!-- Details summary -->
        <div style="background:var(--gray-50);border-radius:var(--radius-md);padding:1.25rem;text-align:left;margin-bottom:1.5rem;border:1px solid var(--gray-200)">
          <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--gray-400);margin-bottom:.85rem">Application Summary</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
            <?php $summaryFields = [
              ['Applicant',  h($newAppData['first_name'].' '.$newAppData['last_name'])],
              ['Email',      h($newAppData['email'])],
              ['Program',    h($newAppData['program_name'])],
              ['Status',     'Pending Review'],
            ]; foreach ($summaryFields as [$lbl,$val]): ?>
            <div style="padding:.55rem .75rem;background:var(--white);border-radius:8px;border:1px solid var(--gray-100)">
              <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--gray-400);margin-bottom:.15rem"><?= $lbl ?></div>
              <div style="font-size:.85rem;font-weight:600;color:var(--gray-800)"><?= $val ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap">
          <a href="<?= SITE_URL ?>/pages/track-application.php?app_id=<?= $newAppId ?>&email=<?= urlencode($newAppData['email']) ?>" class="btn btn-primary">
            <i data-feather="search"></i> Track My Application
          </a>
          <a href="admission.php" class="btn btn-ghost">Submit Another</a>
        </div>

        <div style="margin-top:1.5rem;padding:1rem;background:var(--amber-100);border-radius:var(--radius-sm);border:1px solid var(--amber-500);font-size:.82rem;color:#92400e">
          <strong>Important:</strong> Screenshot or write down your Application ID <strong>#<?= $newAppId ?></strong> and email <strong><?= h($newAppData['email']) ?></strong>. You will need both to track your application status.
        </div>
      </div>

      <script>
      function copyId() {
        navigator.clipboard.writeText('<?= $newAppId ?>').then(() => {
          const btn = document.getElementById('copyBtn');
          btn.innerHTML = '<i data-feather="check" style="width:14px;height:14px"></i> Copied!';
          btn.style.background = 'rgba(16,185,129,.3)';
          feather.replace();
          setTimeout(() => {
            btn.innerHTML = '<i data-feather="copy" style="width:14px;height:14px"></i> Copy';
            btn.style.background = 'rgba(255,255,255,.15)';
            feather.replace();
          }, 2000);
        });
      }
      </script>

      <?php elseif ($error): ?>
      <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
      <?php endif; ?>

      <?php if (!$success): ?>
      <form method="post" data-validate>
        <h4 style="font-size:.875rem;text-transform:uppercase;letter-spacing:.08em;color:var(--gray-400);margin-bottom:1rem;font-family:var(--font-body)">Personal Information</h4>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">First Name <span style="color:#ef4444">*</span></label>
            <input type="text" name="first_name" class="form-control" required value="<?= h($_POST['first_name'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Last Name <span style="color:#ef4444">*</span></label>
            <input type="text" name="last_name" class="form-control" required value="<?= h($_POST['last_name'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Email Address <span style="color:#ef4444">*</span></label>
            <input type="email" name="email" class="form-control" required value="<?= h($_POST['email'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" value="<?= h($_POST['phone'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= h($_POST['dob'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-control">
              <option value="">Select gender</option>
              <option value="male" <?= ($_POST['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
              <option value="female" <?= ($_POST['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
              <option value="other" <?= ($_POST['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2"><?= h($_POST['address'] ?? '') ?></textarea>
        </div>

        <hr style="border:none;border-top:1px solid var(--gray-100);margin:1.5rem 0">
        <h4 style="font-size:.875rem;text-transform:uppercase;letter-spacing:.08em;color:var(--gray-400);margin-bottom:1rem;font-family:var(--font-body)">Program Selection</h4>

        <div class="form-group">
          <label class="form-label">Choose Program <span style="color:#ef4444">*</span></label>
          <select name="program_id" class="form-control" required>
            <option value="">Select a program</option>
            <?php
            $currentLevel = '';
            foreach ($programs as $p):
              if ($p['level'] !== $currentLevel):
                if ($currentLevel) echo '</optgroup>';
                $currentLevel = $p['level'];
                echo '<optgroup label="' . ucfirst($currentLevel) . '">';
              endif;
            ?>
            <option value="<?= $p['id'] ?>" <?= (($_POST['program_id'] ?? '') == $p['id'] || ($_GET['program'] ?? '') == $p['id']) ? 'selected' : '' ?>>
              <?= h($p['name']) ?> — ৳<?= number_format($p['tuition_per_year']) ?>/yr
            </option>
            <?php endforeach; if ($currentLevel) echo '</optgroup>'; ?>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">SSC GPA</label>
            <input type="text" name="ssc_result" class="form-control" placeholder="e.g. 5.00" value="<?= h($_POST['ssc_result'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">HSC GPA</label>
            <input type="text" name="hsc_result" class="form-control" placeholder="e.g. 5.00" value="<?= h($_POST['hsc_result'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Personal Statement</label>
          <textarea name="statement" class="form-control" rows="5" placeholder="Tell us why you want to study this program and what you hope to achieve..."><?= h($_POST['statement'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-lg" style="width:100%">
          Submit Application <i data-feather="send"></i>
        </button>
      </form>
      <?php endif; ?>
    </div>

    <!-- Sidebar -->
    <div>
      <div style="background:var(--indigo-900);border-radius:var(--radius-md);padding:1.75rem;color:var(--white);margin-bottom:1.25rem">
        <h3 style="color:var(--white);font-size:1.1rem;margin-bottom:1rem">Important Dates</h3>
        <ul style="list-style:none">
          <?php $dates = [
            ['Application Deadline','July 31, 2025'],
            ['Result Publication','August 10, 2025'],
            ['Classes Begin','September 1, 2025'],
          ]; foreach ($dates as $d): ?>
          <li style="display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px solid rgba(255,255,255,.08);font-size:.875rem">
            <span style="color:rgba(255,255,255,.65)"><?= $d[0] ?></span>
            <span style="color:var(--amber-400);font-weight:600"><?= $d[1] ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div style="background:var(--teal-100);border-radius:var(--radius-md);padding:1.5rem;border:1px solid var(--teal-500)">
        <h3 style="color:var(--teal-700);font-size:1rem;margin-bottom:.75rem"><i data-feather="info" style="width:16px;height:16px;vertical-align:middle"></i> Requirements</h3>
        <ul style="list-style:disc;padding-left:1.25rem;font-size:.85rem;color:var(--teal-700)">
          <li style="margin-bottom:.3rem">SSC &amp; HSC certificates</li>
          <li style="margin-bottom:.3rem">Minimum GPA 3.5 in both</li>
          <li style="margin-bottom:.3rem">National ID / Birth Certificate</li>
          <li style="margin-bottom:.3rem">Two passport-size photos</li>
          <li style="margin-bottom:.3rem">Application fee: ৳500</li>
        </ul>
      </div>

      <div style="background:var(--white);border-radius:var(--radius-md);padding:1.5rem;border:1px solid var(--gray-200);margin-top:1.25rem">
        <h3 style="font-size:1rem;margin-bottom:.75rem">Need Help?</h3>
        <p style="font-size:.875rem;margin-bottom:.75rem">Contact our admissions office for any questions.</p>
        <p style="font-size:.875rem;color:var(--indigo-600);font-weight:600"><?= SITE_PHONE ?></p>
        <p style="font-size:.875rem;color:var(--indigo-600)"><?= SITE_EMAIL ?></p>
      </div>
    </div>

  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
