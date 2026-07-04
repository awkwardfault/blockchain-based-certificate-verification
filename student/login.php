<?php
require_once __DIR__ . '/../includes/config.php';

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'student') {
    header('Location: dashboard.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = db_one("SELECT * FROM users WHERE (email = ? OR email = ?) AND role = 'student'", [$email, $email]);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        header('Location: dashboard.php'); exit;
    } else {
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Login — <?= SITE_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
<script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/theme.php">
<style>
body { background:linear-gradient(135deg,var(--indigo-950),var(--indigo-900) 60%,#1a2860);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem; }
.login-card { background:var(--white);border-radius:var(--radius-lg);padding:2.75rem;max-width:420px;width:100%;box-shadow:var(--shadow-xl); }
</style>
</head>
<body>
<div class="login-card">
  <div style="text-align:center;margin-bottom:2rem">
    <div class="logo-mark" style="width:56px;height:56px;font-size:1.2rem;margin:0 auto .85rem">VU</div>
    <div style="font-weight:800;font-size:1.15rem"><?= SITE_NAME ?></div>
    <div style="font-size:.85rem;color:var(--gray-400);margin-top:.2rem">Student Portal</div>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" data-validate>
    <div class="form-group">
      <label class="form-label">Student Email / ID</label>
      <input type="text" name="email" class="form-control" required autofocus placeholder="231311090@vu.edu.bd" value="<?= h($_POST['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <div style="position:relative">
        <input type="password" name="password" id="passwordField" class="form-control" required placeholder="••••••••">
        <button type="button" onclick="togglePass()" style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--gray-400)">
          <i data-feather="eye" id="eyeIcon" class="icon-sm"></i>
        </button>
      </div>
    </div>
    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
      Sign In <i data-feather="arrow-right"></i>
    </button>
  </form>

  <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--gray-100);text-align:center">
    <a href="<?= SITE_URL ?>/index.php" style="font-size:.8rem;color:var(--indigo-600)">← Back to Website</a>
  </div>

  <div style="margin-top:1rem;padding:.85rem;background:var(--gray-50);border-radius:var(--radius-sm);font-size:.72rem;color:var(--gray-400);text-align:center">
    Demo: <strong>231311090@vu.edu.bd</strong> / <strong>admin123</strong>
  </div>
</div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script>
feather.replace();
function togglePass() {
  const f = document.getElementById('passwordField');
  const i = document.getElementById('eyeIcon');
  f.type = f.type === 'password' ? 'text' : 'password';
  i.setAttribute('data-feather', f.type === 'password' ? 'eye' : 'eye-off');
  feather.replace();
}
</script>
</body>
</html>
