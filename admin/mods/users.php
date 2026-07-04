<?php
$pageTitle = 'User Management';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/upload-helper.php';

$action  = $_GET['action'] ?? 'list';
$id      = (int)($_GET['id'] ?? 0);
$section = $_GET['section'] ?? 'admin'; // admin | faculty | student
$error   = '';

$departments = db_all("SELECT * FROM departments ORDER BY name");

// ── Save user ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name    = trim($_POST['full_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';
    $role         = $_POST['role'] ?? 'student';
    $dept_id      = (int)($_POST['department_id'] ?? 0) ?: null;
    $employee_id  = trim($_POST['employee_id'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $section      = $_POST['section'] ?? 'admin';

    if (!$full_name || !$email) { $error = 'Name and email are required.'; }
    elseif (!$id && !$password) { $error = 'Password is required for new users.'; }
    else {
        if (db_one("SELECT id FROM users WHERE email=? AND id!=?", [$email, $id])) {
            $error = 'Email already in use.';
        } elseif ($id) {
            if ($password) {
                db_exec("UPDATE users SET full_name=?,email=?,password=?,role=?,department_id=?,employee_id=?,phone=? WHERE id=?",
                    [$full_name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$dept_id,$employee_id,$phone,$id]);
            } else {
                db_exec("UPDATE users SET full_name=?,email=?,role=?,department_id=?,employee_id=?,phone=? WHERE id=?",
                    [$full_name,$email,$role,$dept_id,$employee_id,$phone,$id]);
            }
            flash('user_msg','User updated.','success');
            header("Location: users.php?section=$section"); exit;
        } else {
            db_exec("INSERT INTO users (full_name,email,password,role,department_id,employee_id,phone) VALUES (?,?,?,?,?,?,?)",
                [$full_name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$dept_id,$employee_id,$phone]);
            flash('user_msg','User created.','success');
            header("Location: users.php?section=$section"); exit;
        }
    }
}

// ── Delete ─────────────────────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    if ($id === (int)$_SESSION['user_id']) {
        flash('user_msg','You cannot delete your own account.','error');
    } else {
        db_exec("DELETE FROM users WHERE id=?", [$id]);
        flash('user_msg','User deleted.','success');
    }
    header("Location: users.php?section=$section"); exit;
}

$editUser = ($action === 'edit' && $id) ? db_one("SELECT * FROM users WHERE id=?", [$id]) : null;
if ($editUser) $section = $editUser['role'] === 'admin' ? 'admin' : ($editUser['role'] === 'faculty' ? 'faculty' : 'student');

// Fetch users by section
$adminUsers   = db_all("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role='admin' ORDER BY u.created_at DESC");
$facultyUsers = db_all("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role='faculty' ORDER BY d.name, u.full_name");
$studentUsers = db_all("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role='student' ORDER BY d.name, u.full_name");

// Group faculty & students by department
function groupByDept(array $users): array {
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

$f = flash('user_msg');
?>

<?php if ($f): ?>
<div class="alert alert-<?= $f['type'] ?>" data-auto-dismiss><i data-feather="check-circle" class="icon-sm"></i> <?= h($f['msg']) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error"><i data-feather="alert-circle" class="icon-sm"></i> <?= h($error) ?></div>
<?php endif; ?>

<!-- Section tabs -->
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem;border-bottom:2px solid var(--gray-100);padding-bottom:.75rem">
  <?php $tabs = [
    'admin'   => ['shield',   'Admins',    count($adminUsers),   '#4F46E5','#EEF2FF'],
    'faculty' => ['user-check','Faculty',  count($facultyUsers), '#0D9488','#CCFBF1'],
    'student' => ['users',    'Students',  count($studentUsers), '#D97706','#FEF3C7'],
  ]; foreach ($tabs as $tab => [$icon,$label,$count,$color,$bg]): ?>
  <a href="?section=<?= $tab ?>" style="display:flex;align-items:center;gap:.5rem;padding:.6rem 1.1rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;text-decoration:none;background:<?= $section===$tab ? $bg : 'transparent' ?>;color:<?= $section===$tab ? $color : 'var(--gray-600)' ?>;border:2px solid <?= $section===$tab ? $color.'44' : 'transparent' ?>;transition:all .2s">
    <i data-feather="<?= $icon ?>" class="icon-xs"></i> <?= $label ?>
    <span style="background:<?= $section===$tab ? $color : 'var(--gray-200)' ?>;color:<?= $section===$tab ? '#fff' : 'var(--gray-600)' ?>;font-size:.7rem;font-weight:800;padding:.1rem .45rem;border-radius:999px"><?= $count ?></span>
  </a>
  <?php endforeach; ?>
  <a href="?action=new&section=<?= $section ?>" class="btn btn-primary btn-sm" style="margin-left:auto">
    <i data-feather="plus" class="icon-xs"></i> Add <?= ucfirst($section === 'admin' ? 'Admin' : ($section === 'faculty' ? 'Faculty' : 'Student')) ?>
  </a>
</div>

<div style="display:grid;grid-template-columns:<?= ($action==='new'||$editUser) ? '1fr 380px' : '1fr' ?>;gap:1.5rem;align-items:start">

  <!-- ── User List ──────────────────────────────────────────────────────── -->
  <div>

  <?php if ($section === 'admin'): ?>
  <!-- Admin list (flat) -->
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--gray-100);font-weight:700;font-size:.95rem;display:flex;align-items:center;gap:.5rem">
      <i data-feather="shield" class="icon-sm" style="color:#4F46E5"></i> Admin Users
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th>Name</th><th>Email / Login</th><th>Created</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($adminUsers as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:.6rem">
                <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#4F46E5,#0D9488);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.72rem;font-weight:800;flex-shrink:0"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                <span style="font-weight:600;color:var(--gray-900)"><?= h($u['full_name']) ?></span>
                <?php if ($u['id']==$_SESSION['user_id']): ?><span style="font-size:.65rem;color:var(--gray-400)">(you)</span><?php endif; ?>
              </div>
            </td>
            <td style="font-size:.84rem;color:var(--gray-600);font-family:monospace"><?= h($u['email']) ?></td>
            <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?action=edit&id=<?= $u['id'] ?>&section=admin" class="btn btn-sm btn-ghost"><i data-feather="edit-2" class="icon-xs"></i></a>
              <a href="?action=delete&id=<?= $u['id'] ?>&section=admin" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete admin user?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php elseif ($section === 'faculty'): ?>
  <!-- Faculty — grouped by department -->
  <?php if (!$facultyByDept): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:3rem;text-align:center;color:var(--gray-400)">
    <i data-feather="user-x" style="width:40px;height:40px;margin-bottom:.75rem"></i>
    <p>No faculty accounts yet. Click "Add Faculty" to create one.</p>
  </div>
  <?php endif; ?>
  <?php foreach ($facultyByDept as $deptName => $members): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);margin-bottom:1rem;overflow:hidden">
    <div style="padding:.85rem 1.25rem;background:var(--teal-100);border-bottom:1px solid var(--teal-500);display:flex;align-items:center;gap:.6rem">
      <i data-feather="layers" class="icon-xs" style="color:var(--teal-700)"></i>
      <span style="font-weight:700;font-size:.9rem;color:var(--teal-700)"><?= h($deptName) ?></span>
      <span style="margin-left:auto;font-size:.75rem;font-weight:700;background:var(--teal-600);color:#fff;padding:.1rem .5rem;border-radius:999px"><?= count($members) ?></span>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th>Name</th><th>Email</th><th>Employee ID</th><th>Phone</th><th>Created</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($members as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:.6rem">
                <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--teal-600),var(--teal-700));display:flex;align-items:center;justify-content:center;color:#fff;font-size:.72rem;font-weight:800;flex-shrink:0"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                <span style="font-weight:600;color:var(--gray-900)"><?= h($u['full_name']) ?></span>
              </div>
            </td>
            <td style="font-size:.83rem;color:var(--gray-600)"><?= h($u['email']) ?></td>
            <td style="font-size:.83rem;color:var(--gray-500)"><?= h($u['employee_id'] ?: '—') ?></td>
            <td style="font-size:.83rem;color:var(--gray-500)"><?= h($u['phone'] ?: '—') ?></td>
            <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?action=edit&id=<?= $u['id'] ?>&section=faculty" class="btn btn-sm btn-ghost"><i data-feather="edit-2" class="icon-xs"></i></a>
              <a href="?action=delete&id=<?= $u['id'] ?>&section=faculty" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete faculty user?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endforeach; ?>

  <?php else: ?>
  <!-- Students — grouped by department -->
  <?php if (!$studentByDept): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:3rem;text-align:center;color:var(--gray-400)">
    <i data-feather="users" style="width:40px;height:40px;margin-bottom:.75rem"></i>
    <p>No student accounts yet. Click "Add Student" to create one.</p>
  </div>
  <?php endif; ?>
  <?php foreach ($studentByDept as $deptName => $members): ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);margin-bottom:1rem;overflow:hidden">
    <div style="padding:.85rem 1.25rem;background:var(--amber-100);border-bottom:1px solid #fcd34d;display:flex;align-items:center;gap:.6rem">
      <i data-feather="book-open" class="icon-xs" style="color:#92400e"></i>
      <span style="font-weight:700;font-size:.9rem;color:#92400e"><?= h($deptName) ?></span>
      <span style="margin-left:auto;font-size:.75rem;font-weight:700;background:#D97706;color:#fff;padding:.1rem .5rem;border-radius:999px"><?= count($members) ?></span>
    </div>
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <thead><tr><th>Name</th><th>Email / ID</th><th>Phone</th><th>Created</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($members as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:.6rem">
                <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#D97706,#F59E0B);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.72rem;font-weight:800;flex-shrink:0"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                <span style="font-weight:600;color:var(--gray-900)"><?= h($u['full_name']) ?></span>
              </div>
            </td>
            <td style="font-size:.83rem;color:var(--gray-600)"><?= h($u['email']) ?></td>
            <td style="font-size:.83rem;color:var(--gray-500)"><?= h($u['phone'] ?: '—') ?></td>
            <td style="font-size:.78rem;color:var(--gray-400)"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a href="?action=edit&id=<?= $u['id'] ?>&section=student" class="btn btn-sm btn-ghost"><i data-feather="edit-2" class="icon-xs"></i></a>
              <a href="?action=delete&id=<?= $u['id'] ?>&section=student" class="btn btn-sm btn-ghost" style="color:#ef4444" onclick="return confirm('Delete student account?')"><i data-feather="trash-2" class="icon-xs"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>

  </div><!-- /user list column -->

  <!-- ── Add / Edit Form ────────────────────────────────────────────────── -->
  <?php if ($action === 'new' || $editUser): ?>
  <?php
    $formRole = $editUser['role'] ?? ($section === 'faculty' ? 'faculty' : ($section === 'student' ? 'student' : 'admin'));
    $formSection = $_GET['section'] ?? ($section);
  ?>
  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200);padding:1.5rem;position:sticky;top:84px">
    <h3 style="font-size:1rem;margin-bottom:1.25rem">
      <?= $editUser ? 'Edit User' : 'New ' . ucfirst($formRole) ?>
    </h3>
    <form method="post" data-validate>
      <input type="hidden" name="section" value="<?= h($formSection) ?>">
      <div class="form-group">
        <label class="form-label">Full Name <span style="color:#ef4444">*</span></label>
        <input type="text" name="full_name" class="form-control" required value="<?= h($editUser['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Email / Username <span style="color:#ef4444">*</span></label>
        <input type="text" name="email" class="form-control" required value="<?= h($editUser['email'] ?? '') ?>" placeholder="e.g. 231311090@vu.edu.bd">
      </div>
      <div class="form-group">
        <label class="form-label">Password <?= $editUser ? '(blank = keep current)' : '<span style="color:#ef4444">*</span>' ?></label>
        <input type="password" name="password" class="form-control" <?= $editUser ? '' : 'required' ?> placeholder="••••••••">
      </div>
      <div class="form-group">
        <label class="form-label">Role</label>
        <select name="role" class="form-control" id="roleSelect" onchange="updateRoleFields()">
          <option value="admin"   <?= $formRole==='admin'   ?'selected':'' ?>>Admin</option>
          <option value="faculty" <?= $formRole==='faculty' ?'selected':'' ?>>Faculty</option>
          <option value="student" <?= $formRole==='student' ?'selected':'' ?>>Student</option>
        </select>
      </div>
      <div class="form-group" id="deptField">
        <label class="form-label">Department</label>
        <select name="department_id" class="form-control">
          <option value="">— Select Department —</option>
          <?php foreach ($departments as $d): ?>
          <option value="<?= $d['id'] ?>" <?= ($editUser['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" id="empField">
        <label class="form-label" id="idLabel">Employee / Student ID</label>
        <input type="text" name="employee_id" class="form-control" placeholder="e.g. FAC001 or 231311090" value="<?= h($editUser['employee_id'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input type="text" name="phone" class="form-control" placeholder="+880..." value="<?= h($editUser['phone'] ?? '') ?>">
      </div>
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary" style="flex:1">Save User</button>
        <a href="users.php?section=<?= h($formSection) ?>" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
  <script>
  function updateRoleFields() {
    const role = document.getElementById('roleSelect').value;
    document.getElementById('idLabel').textContent = role === 'faculty' ? 'Employee ID' : 'Student ID';
    document.getElementById('deptField').style.display = role === 'admin' ? 'none' : '';
    document.getElementById('empField').style.display  = role === 'admin' ? 'none' : '';
  }
  updateRoleFields();
  </script>
  <?php endif; ?>

</div><!-- /grid -->

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
