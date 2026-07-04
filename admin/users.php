<?php
$pageTitle = 'User Management';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$section = $_GET['section'] ?? 'admin'; // admin | faculty | student
$error = '';
$message = '';

$departments = db_all("SELECT * FROM departments ORDER BY name");
$programs = db_all("SELECT * FROM programs ORDER BY department_id, name");


// ── Save user ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $full_name = trim($_POST['full_name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $role = $_POST['role'] ?? 'student';
  $dept_id = (int) ($_POST['department_id'] ?? 0) ?: null;
  $employee_id = trim($_POST['employee_id'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $section = $_POST['section'] ?? 'admin';
  $program_id = (int) ($_POST['program_id'] ?? 0) ?: null;
  $batch_no = (int) ($_POST['batch_no'] ?? 0) ?: null;

  // Avatar upload (optional) — self-contained, doesn't depend on upload-helper.php
  $avatarPath = null;
  if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = mime_content_type($_FILES['avatar']['tmp_name']);

    if (!isset($allowed[$mime])) {
      $error = 'Avatar must be a JPG, PNG, or WEBP image.';
    } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
      $error = 'Avatar must be under 2MB.';
    } else {
      $destDir = __DIR__ . '/../uploads/avatars';
      if (!is_dir($destDir))
        mkdir($destDir, 0755, true);

      $filename = uniqid('avatar_') . '.' . $allowed[$mime];
      $destPath = $destDir . '/' . $filename;

      if (move_uploaded_file($_FILES['avatar']['tmp_name'], $destPath)) {
        $avatarPath = 'uploads/avatars/' . $filename;
      } else {
        $error = 'Avatar upload failed. Please try again.';
      }
    }
  }

  if (!$error) {
    if (!$full_name || !$email) {
      $error = 'Name and email are required.';
    } elseif (!$id && !$password) {
      $error = 'Password is required for new users.';
    } elseif ($role !== 'admin' && !$dept_id) {
      $error = 'Department is required for faculty and student accounts.';
    } elseif ($role !== 'admin' && !$employee_id) {
      $error = 'Employee/Student ID is required for faculty and student accounts.';
    } elseif ($role === 'student' && !$program_id) {
      $error = 'Program is required for student accounts.';
    } elseif (db_one("SELECT id FROM users WHERE email=? AND id!=?", [$email, $id])) {
      $error = 'Email already in use.';
    } else {
      $fields = [
        'full_name' => $full_name,
        'email' => $email,
        'role' => $role,
        'department_id' => $dept_id,
        'employee_id' => $employee_id,
        'phone' => $phone,
      ];
      if ($password)
        $fields['password'] = password_hash($password, PASSWORD_DEFAULT);
      if ($avatarPath)
        $fields['avatar'] = $avatarPath;

      if ($id) {
        $set = implode(',', array_map(fn($k) => "$k=?", array_keys($fields)));
        db_exec("UPDATE users SET $set WHERE id=?", [...array_values($fields), $id]);
        $userId = $id;
        $message = 'User updated.';
      } else {
        if (!$avatarPath)
          unset($fields['avatar']); // let column default apply
        $cols = implode(',', array_keys($fields));
        $qs = implode(',', array_fill(0, count($fields), '?'));
        db_exec("INSERT INTO users ($cols) VALUES ($qs)", array_values($fields));
        $userId = db_one("SELECT LAST_INSERT_ID() AS id")['id']; // adjust if your db-helper exposes insert id differently
        $message = 'User created.';
      }

      // ── Keep student_profiles in sync ────────────────────────────────
      if ($role === 'student') {
        $existingProfile = db_one("SELECT user_id FROM student_profiles WHERE user_id=?", [$userId]);
        if ($existingProfile) {
          db_exec(
            "UPDATE student_profiles SET student_id=?, department_id=?, program_id=?, batch_no=?, phone=? WHERE user_id=?",
            [$employee_id, $dept_id, $program_id, $batch_no, $phone, $userId]
          );
        } else {
          db_exec(
            "INSERT INTO student_profiles (user_id, student_id, department_id, program_id, batch_no, phone) VALUES (?,?,?,?,?,?)",
            [$userId, $employee_id, $dept_id, $program_id, $batch_no, $phone]
          );
        }
      } else {
        // Role isn't student (or was changed away from it) — drop any stale profile row
        db_exec("DELETE FROM student_profiles WHERE user_id=?", [$userId]);
      }

      $action = 'list'; // fall through to the list view instead of redirecting
    }
  }
}

// ── Delete ─────────────────────────────────────────────────────────────────
if ($action === 'delete' && $id) {
  if ($id === (int) $_SESSION['user_id']) {
    $message = 'You cannot delete your own account.';
  } else {
    db_exec("DELETE FROM users WHERE id=?", [$id]); // student_profiles row cascades via FK ON DELETE CASCADE
    $message = 'User deleted.';
  }
  $action = 'list';
}

$editUser = ($action === 'edit' && $id) ? db_one("SELECT * FROM users WHERE id=?", [$id]) : null;
if ($editUser) {
  $section = $editUser['role'] === 'admin' ? 'admin' : ($editUser['role'] === 'faculty' ? 'faculty' : 'student');
  if ($editUser['role'] === 'student') {
    $editProfile = db_one("SELECT * FROM student_profiles WHERE user_id=?", [$editUser['id']]);
    if ($editProfile) {
      $editUser['program_id'] = $editProfile['program_id'];
      $editUser['batch_no'] = $editProfile['batch_no'];
    }
  }
}

// Fetch users by section
$adminUsers = db_all("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role='admin' ORDER BY u.created_at DESC");
$facultyUsers = db_all("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role='faculty' ORDER BY d.name, u.full_name");
$studentUsers = db_all("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role='student' ORDER BY d.name, u.full_name");

function groupByDept(array $users): array
{
  $grouped = [];
  foreach ($users as $u) {
    $key = $u['dept_name'] ?? 'No Department';
    $grouped[$key][] = $u;
  }
  ksort($grouped);
  return $grouped;
}
$facultyByDept = groupByDept($facultyUsers);
$studentByDept = groupByDept($studentUsers);

// ── Shared avatar/initial bubble ────────────────────────────────────────────
function userAvatar(array $u, string $gradientFrom, string $gradientTo): string
{
  if (!empty($u['avatar'])) {
    return '<img src="' . h(SITE_URL . '/' . $u['avatar']) . '" style="width:32px;height:32px;border-radius:50%;object-fit:cover;flex-shrink:0">';
  }
  $initial = strtoupper(substr($u['full_name'], 0, 1));
  return '<div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,' . $gradientFrom . ',' . $gradientTo . ');display:flex;align-items:center;justify-content:center;color:#fff;font-size:.72rem;font-weight:800;flex-shrink:0">' . $initial . '</div>';
}

// ── Shared table renderer (admin/faculty/student all use this) ─────────────
function renderUserTable(array $users, string $section, array $columns, string $gradFrom, string $gradTo): void
{
  ?>
  <div class="table-wrap" style="border:none;border-radius:0">
    <table>
      <thead>
        <tr>
          <th>Name</th><?php foreach ($columns as $label => $key): ?>
            <th><?= h($label) ?></th><?php endforeach; ?>
          <th>Created</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:.6rem">
                <?= userAvatar($u, $gradFrom, $gradTo) ?>
                <span style="font-weight:600;color:var(--gray-900)"><?= h($u['full_name']) ?></span>
                <?php if ($u['id'] == $_SESSION['user_id']): ?><span
                    style="font-size:.65rem;color:var(--gray-400)">(you)</span><?php endif; ?>
              </div>
            </td>
            <?php foreach ($columns as $key): ?>
              <td style="font-size:.83rem;color:var(--gray-600)"><?= h($u[$key] ?: '—') ?></td>
            <?php endforeach; ?>
            <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?action=edit&id=<?= $u['id'] ?>&section=<?= $section ?>" class="btn btn-sm btn-ghost"><i
                  data-feather="edit-2" class="icon-xs"></i></a>
              <a href="?action=delete&id=<?= $u['id'] ?>&section=<?= $section ?>" class="btn btn-sm btn-ghost"
                style="color:#ef4444" onclick="return confirm('Delete this user?')"><i data-feather="trash-2"
                  class="icon-xs"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php
}

?>

<?php if ($message): ?>
  <div class="alert alert-success"><i data-feather="check-circle" class="icon-sm"></i> <?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<!-- Section tabs -->
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem;border-bottom:2px solid var(--gray-100);padding-bottom:.75rem">
  <?php $tabs = [
    'admin' => ['shield', 'Admins', count($adminUsers), '#4F46E5', '#EEF2FF'],
    'faculty' => ['user-check', 'Faculty', count($facultyUsers), '#0D9488', '#CCFBF1'],
    'student' => ['users', 'Students', count($studentUsers), '#D97706', '#FEF3C7'],
  ];
  foreach ($tabs as $tab => [$icon, $label, $count, $color, $bg]): ?>
    <a href="?section=<?= $tab ?>"
      style="display:flex;align-items:center;gap:.5rem;padding:.6rem 1.1rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;text-decoration:none;background:<?= $section === $tab ? $bg : 'transparent' ?>;color:<?= $section === $tab ? $color : 'var(--gray-600)' ?>;border:2px solid <?= $section === $tab ? $color . '44' : 'transparent' ?>;transition:all .2s">
      <i data-feather="<?= $icon ?>" class="icon-xs"></i> <?= $label ?>
      <span
        style="background:<?= $section === $tab ? $color : 'var(--gray-200)' ?>;color:<?= $section === $tab ? '#fff' : 'var(--gray-600)' ?>;font-size:.7rem;font-weight:800;padding:.1rem .45rem;border-radius:999px"><?= $count ?></span>
    </a>
  <?php endforeach; ?>
  <a href="?action=new&section=<?= $section ?>" class="btn btn-primary btn-sm" style="margin-left:auto">
    <i data-feather="plus" class="icon-xs"></i> Add
    <?= ucfirst($section === 'admin' ? 'Admin' : ($section === 'faculty' ? 'Faculty' : 'Student')) ?>
  </a>
</div>

<div
  style="display:grid;grid-template-columns:<?= ($action === 'new' || $editUser) ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <!-- ── User List ──────────────────────────────────────────────────────── -->
  <div>

    <?php if ($section === 'admin'): ?>
      <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
        <div
          style="padding:1rem 1.25rem;border-bottom:1px solid var(--gray-100);font-weight:700;font-size:.95rem;display:flex;align-items:center;gap:.5rem">
          <i data-feather="shield" class="icon-sm" style="color:#4F46E5"></i> Admin Users
        </div>
        <?php renderUserTable($adminUsers, 'admin', ['Email / Login' => 'email'], '#4F46E5', '#0D9488'); ?>
      </div>

    <?php elseif ($section === 'faculty'): ?>
      <?php if (!$facultyByDept): ?>
        <div
          style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:3rem;text-align:center;color:var(--gray-400)">
          <i data-feather="user-x" style="width:40px;height:40px;margin-bottom:.75rem"></i>
          <p>No faculty accounts yet. Click "Add Faculty" to create one.</p>
        </div>
      <?php endif; ?>
      <?php foreach ($facultyByDept as $deptName => $members): ?>
        <div
          style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);margin-bottom:1rem;overflow:hidden">
          <div
            style="padding:.85rem 1.25rem;background:var(--teal-100);border-bottom:1px solid var(--teal-500);display:flex;align-items:center;gap:.6rem">
            <i data-feather="layers" class="icon-xs" style="color:var(--teal-700)"></i>
            <span style="font-weight:700;font-size:.9rem;color:var(--teal-700)"><?= h($deptName) ?></span>
            <span
              style="margin-left:auto;font-size:.75rem;font-weight:700;background:var(--teal-600);color:#fff;padding:.1rem .5rem;border-radius:999px"><?= count($members) ?></span>
          </div>
          <?php renderUserTable($members, 'faculty', ['Email' => 'email', 'Employee ID' => 'employee_id', 'Phone' => 'phone'], 'var(--teal-600)', 'var(--teal-700)'); ?>
        </div>
      <?php endforeach; ?>

    <?php else: ?>
      <?php if (!$studentByDept): ?>
        <div
          style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:3rem;text-align:center;color:var(--gray-400)">
          <i data-feather="users" style="width:40px;height:40px;margin-bottom:.75rem"></i>
          <p>No student accounts yet. Click "Add Student" to create one.</p>
        </div>
      <?php endif; ?>
      <?php foreach ($studentByDept as $deptName => $members): ?>
        <div
          style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);margin-bottom:1rem;overflow:hidden">
          <div
            style="padding:.85rem 1.25rem;background:var(--amber-100);border-bottom:1px solid #fcd34d;display:flex;align-items:center;gap:.6rem">
            <i data-feather="book-open" class="icon-xs" style="color:#92400e"></i>
            <span style="font-weight:700;font-size:.9rem;color:#92400e"><?= h($deptName) ?></span>
            <span
              style="margin-left:auto;font-size:.75rem;font-weight:700;background:#D97706;color:#fff;padding:.1rem .5rem;border-radius:999px"><?= count($members) ?></span>
          </div>
          <?php renderUserTable($members, 'student', ['Email / ID' => 'email', 'Phone' => 'phone'], '#D97706', '#F59E0B'); ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

  </div><!-- /user list column -->

  <!-- ── Add / Edit Form ────────────────────────────────────────────────── -->
  <?php if ($action === 'new' || $editUser): ?>
    <?php
    $formRole = $editUser['role'] ?? ($section === 'faculty' ? 'faculty' : ($section === 'student' ? 'student' : 'admin'));
    $formSection = $_GET['section'] ?? $section;
    ?>
    <div
      style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem;position:sticky;top:84px">
      <h3 style="font-size:1rem;margin-bottom:1.25rem">
        <?= $editUser ? 'Edit User' : 'New ' . ucfirst($formRole) ?>
      </h3>
      <form method="post" enctype="multipart/form-data" data-validate>
        <input type="hidden" name="section" value="<?= h($formSection) ?>">

        <div class="form-group" style="text-align:center">
          <?php if (!empty($editUser['avatar'])): ?>
            <img src="<?= h(SITE_URL . '/' . $editUser['avatar']) ?>"
              style="width:72px;height:72px;border-radius:50%;object-fit:cover;margin-bottom:.5rem">
          <?php endif; ?>
          <label class="form-label" style="display:block">Avatar</label>
          <input type="file" name="avatar" accept="image/*" class="form-control">
        </div>

        <div class="form-group">
          <label class="form-label">Full Name <span style="color:#ef4444">*</span></label>
          <input type="text" name="full_name" class="form-control" required
            value="<?= h($editUser['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email / Username <span style="color:#ef4444">*</span></label>
          <input type="text" name="email" class="form-control" required value="<?= h($editUser['email'] ?? '') ?>"
            placeholder="e.g. 231311090@vu.edu.bd">
        </div>
        <div class="form-group">
          <label class="form-label">Password
            <?= $editUser ? '(blank = keep current)' : '<span style="color:#ef4444">*</span>' ?></label>
          <input type="password" name="password" class="form-control" <?= $editUser ? '' : 'required' ?>
            placeholder="••••••••">
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role" class="form-control" id="roleSelect" onchange="updateRoleFields()" required>
            <option value="admin" <?= $formRole === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="faculty" <?= $formRole === 'faculty' ? 'selected' : '' ?>>Faculty</option>
            <option value="student" <?= $formRole === 'student' ? 'selected' : '' ?>>Student</option>
          </select>
        </div>
        <div class="form-group" id="deptField">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-control" id="deptSelect" onchange="loadProgramsForDept()" required>
            <option value="">— Select Department —</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= ($editUser['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
                <?= h($d['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" id="progField">
          <label class="form-label">Program</label>
          <select name="program_id" class="form-control" id="progSelect" required>
            <option value="">— Select Program —</option>
          </select>
        </div>
        <div class="form-group" id="batchField">
          <label class="form-label">Batch</label>
          <input type="number" name="batch_no" class="form-control" min="1" max="2200" placeholder="e.g. 32" required
            value="<?= h($editUser['batch_no'] ?? '') ?>">
        </div>
        <div class="form-group" id="empField">
          <label class="form-label" id="idLabel">Employee / Student ID</label>
          <input type="text" name="employee_id" class="form-control" required placeholder="e.g. FAC001 or 231311090"
            value="<?= h($editUser['employee_id'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input type="text" name="phone" class="form-control" placeholder="+880..."
            value="<?= h($editUser['phone'] ?? '') ?>">
        </div>
        <div style="display:flex;gap:.5rem">
          <button type="submit" class="btn btn-primary" style="flex:1">Save User</button>
          <a href="users.php?section=<?= h($formSection) ?>" class="btn btn-ghost">Cancel</a>
        </div>
      </form>
    </div>
    <script>
      const ALL_PROGRAMS = <?= json_encode(array_map(fn($p) => [
        'id' => $p['id'],
        'dept' => $p['department_id'],
        'name' => $p['name'],
      ], $programs)) ?>;
      const SELECTED_PROGRAM_ID = <?= json_encode($editUser['program_id'] ?? '') ?>;

      function updateRoleFields() {
        const role = document.getElementById('roleSelect').value;
        const isStudent = role === 'student';

        document.getElementById('idLabel').textContent = role === 'faculty' ? 'Employee ID' : 'Student ID';
        document.getElementById('deptField').style.display = role === 'admin' ? 'none' : '';
        document.getElementById('empField').style.display = role === 'admin' ? 'none' : '';

        // Program & batch year are student-only fields
        document.getElementById('progField').style.display = isStudent ? '' : 'none';
        document.getElementById('batchField').style.display = isStudent ? '' : 'none';
        document.getElementById('progSelect').required = isStudent;
      }

      function loadProgramsForDept() {
        const deptId = document.getElementById('deptSelect').value;
        const progSelect = document.getElementById('progSelect');

        progSelect.innerHTML = '<option value="">— Select Program —</option>';

        ALL_PROGRAMS
          .filter(p => !deptId || String(p.dept) === String(deptId))
          .forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = p.name;
            if (String(p.id) === String(SELECTED_PROGRAM_ID)) opt.selected = true;
            progSelect.appendChild(opt);
          });
      }

      updateRoleFields();
      loadProgramsForDept();
    </script>
  <?php endif; ?>

</div><!-- /grid -->

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>