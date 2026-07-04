<?php
$pageTitle = 'Contact Us';
require_once __DIR__ . '/../includes/config.php';

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name || !$email || !$message) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        db_exec("INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)", [$name, $email, $subject, $message]);
        $success = "Thank you, $name! Your message has been received. We will respond within 2 business days.";
    }
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>/index.php">Home</a>
      <i data-feather="chevron-right" class="icon-xs"></i>
      <span>Contact</span>
    </div>
    <h1>Contact Us</h1>
    <p>We'd love to hear from you. Reach out with any questions or inquiries.</p>
  </div>
</div>

<section style="padding:4rem 0;background:var(--gray-50)">
  <div class="container" style="display:grid;grid-template-columns:3fr 2fr;gap:3rem;align-items:start">

    <!-- Form -->
    <div style="background:var(--white);border-radius:var(--radius-lg);padding:2.5rem;border:1px solid var(--gray-200)">
      <h2 style="margin-bottom:.25rem">Send a Message</h2>
      <p style="margin-bottom:2rem;font-size:.875rem">Fill out the form and our team will get back to you promptly.</p>

      <?php if ($success): ?>
      <div class="alert alert-success" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
      <?php endif; ?>

      <?php if (!$success): ?>
      <form method="post" data-validate>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Full Name <span style="color:#ef4444">*</span></label>
            <input type="text" name="name" class="form-control" required value="<?= h($_POST['name'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email Address <span style="color:#ef4444">*</span></label>
            <input type="email" name="email" class="form-control" required value="<?= h($_POST['email'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Subject</label>
          <select name="subject" class="form-control">
            <option value="">Select a subject</option>
            <option value="Admission Inquiry">Admission Inquiry</option>
            <option value="Academic Programs">Academic Programs</option>
            <option value="Tuition & Fees">Tuition & Fees</option>
            <option value="Campus Tour">Campus Tour</option>
            <option value="Technical Issue">Technical Issue</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Message <span style="color:#ef4444">*</span></label>
          <textarea name="message" class="form-control" required rows="6" placeholder="Write your message here…"><?= h($_POST['message'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-lg" style="width:100%">
          Send Message <i data-feather="send"></i>
        </button>
      </form>
      <?php endif; ?>
    </div>

    <!-- Info -->
    <div>
      <?php $info = [
        ['map-pin','Address', SITE_ADDRESS],
        ['phone', 'Phone', SITE_PHONE],
        ['mail',  'Email', SITE_EMAIL],
        ['clock', 'Office Hours', 'Monday – Friday: 8:00 AM – 5:00 PM<br>Saturday: 9:00 AM – 1:00 PM'],
      ]; foreach ($info as $item): ?>
      <div style="display:flex;gap:1rem;padding:1.25rem;background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);margin-bottom:.75rem">
        <div style="width:44px;height:44px;background:var(--indigo-50);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--indigo-600)">
          <i data-feather="<?= $item[0] ?>"></i>
        </div>
        <div>
          <div style="font-weight:700;font-size:.875rem;color:var(--gray-900);margin-bottom:.2rem"><?= $item[1] ?></div>
          <div style="font-size:.85rem;color:var(--gray-600);line-height:1.5"><?= $item[2] ?></div>
        </div>
      </div>
      <?php endforeach; ?>

      <div style="background:var(--indigo-900);border-radius:var(--radius-md);padding:1.5rem;margin-top:1.25rem">
        <h3 style="color:var(--white);font-size:1rem;margin-bottom:1rem">Connect With Us</h3>
        <div style="display:flex;gap:.6rem">
          <?php foreach (['facebook','twitter','linkedin','youtube','instagram'] as $sn): ?>
          <a href="#" style="width:38px;height:38px;background:rgba(255,255,255,.1);border-radius:50%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);transition:all .2s">
            <i data-feather="<?= $sn ?>"></i>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
