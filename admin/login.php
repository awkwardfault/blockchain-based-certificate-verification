<?php
require_once __DIR__ . '/../includes/config.php';

if (isLoggedIn() && isAdmin()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = db_one("SELECT * FROM users WHERE email = ? AND role = 'admin'", [$email]);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — <?= SITE_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
<script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/main.css">
<style>
  body { background: linear-gradient(135deg, var(--indigo-950), var(--indigo-900) 60%, #1a2860); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
  .login-card { background: var(--white); border-radius: var(--radius-lg); padding: 2.75rem; max-width: 400px; width: 100%; box-shadow: var(--shadow-xl); }
  .login-logo { display: flex; flex-direction: column; align-items: center; gap: .75rem; margin-bottom: 2rem; }
</style>
</head>
<body>

<div class="login-card">
  <div class="login-logo">
    <div class="logo-mark" style="width:56px;height:56px;font-size:1.3rem">VU</div>
    <div style="text-align:center">
      <div style="font-weight:800;font-size:1.1rem"><?= SITE_NAME ?></div>
      <div style="font-size:.8rem;color:var(--gray-400)">Admin Control Panel</div>
    </div>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
  <?php endif; ?>

  <?php if (flash('login_msg')): $f = flash('login_msg'); ?>
  <div class="alert alert-<?= $f['type'] ?>"><?= h($f['msg']) ?></div>
  <?php endif; ?>

  <form method="post" data-validate>
    <div class="form-group">
      <label class="form-label">Email Address</label>
      <input type="text" name="email" class="form-control" required autofocus placeholder="admin@varendra.edu.bd" value="<?= h($_POST['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" required placeholder="••••••••">
    </div>
    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
      Sign In <i data-feather="arrow-right"></i>
    </button>
  </form>

  <p style="text-align:center;font-size:.78rem;color:var(--gray-400);margin-top:1.5rem">
    <a href="<?= SITE_URL ?>/index.php" style="color:var(--indigo-600)">← Back to website</a>
  </p>

  <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--gray-100);font-size:.72rem;color:var(--gray-400);text-align:center">
    Demo credentials: admin@varendra.edu.bd / admin123
  </div>
</div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script>feather.replace();</script>
</body>
</html>
