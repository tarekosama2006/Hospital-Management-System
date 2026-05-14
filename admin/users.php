<?php
/**
 * Admin — User Management
 */
$pageTitle   = 'User Management';
$activePage  = 'users';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Admin','url'=>'#'],['label'=>'Users','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin(); requireRole(['admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo    = db();
$errors = [];
$mode   = $_GET['mode'] ?? 'list'; // list | add | edit
$editId = (int)($_GET['id'] ?? 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['form_action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = $_POST['role']       ?? 'receptionist';
        $phone = trim($_POST['phone'] ?? '');
        $pw    = $_POST['password']   ?? '';

        if (!$name)  $errors[] = 'Name is required.';
        if (!$email) $errors[] = 'Email is required.';

        // Check duplicate email
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email=?" . ($action==='edit' ? " AND id!=?" : ""));
        $action==='edit' ? $checkStmt->execute([$email,$editId]) : $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) $errors[] = 'Email already in use.';

        if (empty($errors)) {
            if ($action === 'add') {
                if (strlen($pw) < 6) { $errors[] = 'Password must be at least 6 characters.'; }
                else {
                    $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role,phone) VALUES (?,?,?,?,?)");
                    $stmt->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT),$role,$phone]);
                    setFlash('success','User added successfully!');
                    redirect('/hospital_management_system/admin/users.php');
                }
            } else {
                $sets = "name=?,email=?,role=?,phone=?";
                $params = [$name,$email,$role,$phone];
                if ($pw && strlen($pw) >= 6) { $sets .= ",password=?"; $params[] = password_hash($pw,PASSWORD_DEFAULT); }
                $params[] = $editId;
                $pdo->prepare("UPDATE users SET $sets WHERE id=?")->execute($params);
                setFlash('success','User updated!');
                redirect('/hospital_management_system/admin/users.php');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['del_id'] ?? 0);
        if ($id !== currentUserId()) {
            $pdo->prepare("UPDATE users SET status=0 WHERE id=?")->execute([$id]);
        }
        setFlash('success','User deactivated.');
        redirect('/hospital_management_system/admin/users.php');
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['toggle_id'] ?? 0);
        $pdo->prepare("UPDATE users SET status = 1-status WHERE id=? AND id!=?")->execute([$id,currentUserId()]);
        setFlash('success','User status updated.');
        redirect('/hospital_management_system/admin/users.php');
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

// Load edit user
$editUser = null;
if ($mode === 'edit' && $editId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type']==='error'?'error':'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-users text-primary"></i> User Management</h1>
    <p class="page-subtitle">Manage system users and roles</p>
  </div>
  <button onclick="Modal.open('addUserModal')" class="btn btn-primary"><i class="fas fa-user-plus"></i> Add User</button>
</div>

<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h5 class="card-title">System Users</h5>
    <span class="badge badge-primary"><?= count($users) ?> Users</span>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <table>
        <thead>
          <tr><th>#</th><th>User</th><th>Role</th><th>Phone</th><th>Status</th><th>Created</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($users as $i => $u): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td>
              <div class="table-avatar">
                <img src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($u['avatar'],ENT_QUOTES) ?>"
                     onerror="this.src='/hospital_management_system/assets/images/default_avatar.png'" alt="">
                <div class="ta-info">
                  <div class="ta-name"><?= htmlspecialchars($u['name'],ENT_QUOTES) ?></div>
                  <div class="ta-sub"><?= htmlspecialchars($u['email'],ENT_QUOTES) ?></div>
                </div>
              </div>
            </td>
            <td>
              <span class="badge <?= $u['role']==='admin'?'badge-danger':($u['role']==='doctor'?'badge-primary':'badge-success') ?>">
                <?= ucfirst($u['role']) ?>
              </span>
            </td>
            <td><?= htmlspecialchars($u['phone']??'—',ENT_QUOTES) ?></td>
            <td>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="form_action" value="toggle_status">
                <input type="hidden" name="toggle_id" value="<?= $u['id'] ?>">
                <button type="submit" class="badge <?= $u['status']?'badge-success':'badge-danger' ?>" style="cursor:pointer;border:none;" <?= $u['id']===currentUserId()?'disabled':'' ?>>
                  <?= $u['status']?'Active':'Inactive' ?>
                </button>
              </form>
            </td>
            <td><?= date('M d, Y',strtotime($u['created_at'])) ?></td>
            <td>
              <div class="table-actions">
                <button onclick="openEditUser(<?= htmlspecialchars(json_encode($u),ENT_QUOTES) ?>)" class="action-btn edit" title="Edit"><i class="fas fa-edit"></i></button>
                <?php if ($u['id'] !== currentUserId()): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="form_action" value="delete">
                  <input type="hidden" name="del_id" value="<?= $u['id'] ?>">
                  <button type="submit" class="action-btn delete" title="Deactivate" onclick="return confirm('Deactivate this user?')"><i class="fas fa-user-slash"></i></button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addUserModal">
  <div class="modal">
    <div class="modal-header">
      <h5 class="modal-title"><i class="fas fa-user-plus text-primary"></i> Add New User</h5>
      <button class="modal-close" onclick="Modal.close('addUserModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="form_action" value="add">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Full Name <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Role</label>
            <select name="role" class="form-control">
              <option value="admin">Admin</option>
              <option value="doctor">Doctor</option>
              <option value="receptionist" selected>Receptionist</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control">
          </div>
          <div class="form-group span-2">
            <label class="form-label">Password <span class="required">*</span></label>
            <input type="password" name="password" class="form-control" required placeholder="Min 6 characters">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="Modal.close('addUserModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add User</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal-overlay" id="editUserModal">
  <div class="modal">
    <div class="modal-header">
      <h5 class="modal-title"><i class="fas fa-user-edit text-warning"></i> Edit User</h5>
      <button class="modal-close" onclick="Modal.close('editUserModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="form_action" value="edit">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="edit_id" id="editUserId">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" id="editName" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" id="editEmail" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Role</label>
            <select name="role" id="editRole" class="form-control">
              <option value="admin">Admin</option>
              <option value="doctor">Doctor</option>
              <option value="receptionist">Receptionist</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" id="editPhone" class="form-control">
          </div>
          <div class="form-group span-2">
            <label class="form-label">New Password <small style="color:var(--text-muted);">(leave blank to keep)</small></label>
            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="Modal.close('editUserModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
      </div>
    </form>
  </div>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function openEditUser(user) {
  document.getElementById('editUserId').value = user.id;
  document.getElementById('editName').value   = user.name;
  document.getElementById('editEmail').value  = user.email;
  document.getElementById('editRole').value   = user.role;
  document.getElementById('editPhone').value  = user.phone || '';
  // Update form action
  document.querySelector('#editUserModal form input[name=form_action]').value = 'edit';
  // Add hidden edit_id
  let hiddenId = document.querySelector('#editUserModal input[name=edit_id]');
  if (hiddenId) hiddenId.value = user.id;
  Modal.open('editUserModal');
}
</script>
</body></html>
