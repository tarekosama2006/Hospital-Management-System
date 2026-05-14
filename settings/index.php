<?php
/**
 * Settings Module
 */
$pageTitle   = 'Settings';
$activePage  = 'settings';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Settings','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo      = db();
$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
$user     = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$user->execute([currentUserId()]);
$currentUser = $user->fetch();

$errors   = [];
$tab      = $_GET['tab'] ?? 'hospital';

// Handle Hospital Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hospital') {
    if (!hasRole('admin')) { $errors[] = 'Only admins can change hospital settings.'; }
    else {
        $name    = trim($_POST['hospital_name']    ?? '');
        $email   = trim($_POST['hospital_email']   ?? '');
        $phone   = trim($_POST['hospital_phone']   ?? '');
        $address = trim($_POST['hospital_address'] ?? '');
        $currency= trim($_POST['currency']         ?? 'USD');

        $logo = $settings['hospital_logo'];
        if (!empty($_FILES['hospital_logo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['hospital_logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext,['jpg','jpeg','png','webp','svg'])) {
                $newName = 'logo_'.time().'.'.$ext;
                if (move_uploaded_file($_FILES['hospital_logo']['tmp_name'], __DIR__.'/../uploads/hospital/'.$newName))
                    $logo = $newName;
            }
        }

        $upd = $pdo->prepare("UPDATE settings SET hospital_name=?,hospital_email=?,hospital_phone=?,hospital_address=?,currency=?,hospital_logo=? WHERE id=?");
        $upd->execute([$name,$email,$phone,$address,$currency,$logo,$settings['id']]);
        setFlash('success', 'Hospital settings updated!');
        redirect('/hospital_management_system/settings/index.php?tab=hospital');
    }
}

// Handle Change Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $currentUser['password'])) { $errors[] = 'Current password is incorrect.'; }
    elseif (strlen($new) < 6) { $errors[] = 'New password must be at least 6 characters.'; }
    elseif ($new !== $confirm) { $errors[] = 'Passwords do not match.'; }
    else {
        $upd = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
        $upd->execute([password_hash($new, PASSWORD_DEFAULT), currentUserId()]);
        setFlash('success', 'Password changed successfully!');
        redirect('/hospital_management_system/settings/index.php?tab=password');
    }
}

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'profile') {
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!$name)  $errors[] = 'Name is required.';
    if (!$email) $errors[] = 'Email is required.';

    $avatar = $currentUser['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext,['jpg','jpeg','png','webp'])) {
            $newName = 'user_'.time().'.'.$ext;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], __DIR__.'/../uploads/patients/'.$newName)) {
                $avatar = $newName;
                $_SESSION['user_avatar'] = $avatar;
            }
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE users SET name=?,email=?,phone=?,avatar=? WHERE id=?");
        $upd->execute([$name,$email,$phone,$avatar,currentUserId()]);
        $_SESSION['user_name']   = $name;
        $_SESSION['user_email']  = $email;
        setFlash('success','Profile updated!');
        redirect('/hospital_management_system/settings/index.php?tab=profile');
    }
}

// Reload settings
$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type']==='error'?'error':'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-cog text-primary"></i> Settings</h1>
    <p class="page-subtitle">Manage hospital and account settings</p>
  </div>
</div>

<!-- Tabs -->
<div style="display:flex;gap:4px;margin-bottom:20px;background:var(--card-bg);border-radius:var(--radius);padding:6px;border:1px solid var(--border);width:fit-content;">
  <?php
  $tabs = ['hospital'=>'Hospital Info','profile'=>'My Profile','password'=>'Change Password'];
  foreach ($tabs as $key => $label):
    $active = $tab === $key;
  ?>
  <a href="?tab=<?= $key ?>" style="padding:8px 20px;border-radius:8px;font-size:13.5px;font-weight:600;<?= $active?'background:var(--primary);color:#fff;':'color:var(--text-light);' ?>">
    <?= $label ?>
  </a>
  <?php endforeach; ?>
</div>

<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Hospital Info Tab -->
<?php if ($tab === 'hospital'): ?>
<div class="card" style="max-width:700px;">
  <div class="card-header"><h5 class="card-title"><i class="fas fa-hospital text-primary"></i> Hospital Information</h5></div>
  <div class="card-body">
    <?php if (!hasRole('admin')): ?>
    <div style="background:var(--warning-light);border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px;color:var(--warning);">
      <i class="fas fa-info-circle"></i> Only administrators can modify hospital settings.
    </div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="hospital">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-grid">
        <div class="form-group span-2">
          <label class="form-label">Hospital Name</label>
          <input type="text" name="hospital_name" class="form-control" value="<?= htmlspecialchars($settings['hospital_name'],ENT_QUOTES) ?>" <?= !hasRole('admin')?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="hospital_email" class="form-control" value="<?= htmlspecialchars($settings['hospital_email']??'',ENT_QUOTES) ?>" <?= !hasRole('admin')?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="tel" name="hospital_phone" class="form-control" value="<?= htmlspecialchars($settings['hospital_phone']??'',ENT_QUOTES) ?>" <?= !hasRole('admin')?'readonly':'' ?>>
        </div>
        <div class="form-group span-2">
          <label class="form-label">Address</label>
          <textarea name="hospital_address" class="form-control" <?= !hasRole('admin')?'readonly':'' ?>><?= htmlspecialchars($settings['hospital_address']??'',ENT_QUOTES) ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Currency</label>
          <select name="currency" class="form-control" <?= !hasRole('admin')?'disabled':'' ?>>
            <?php foreach(['USD','EUR','GBP','SAR','AED','EGP','PKR','INR'] as $c): ?>
            <option value="<?= $c ?>" <?= $settings['currency']===$c?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if (hasRole('admin')): ?>
        <div class="form-group">
          <label class="form-label">Hospital Logo</label>
          <input type="file" name="hospital_logo" class="form-control" accept="image/*">
        </div>
        <?php endif; ?>
      </div>
      <?php if (hasRole('admin')): ?>
      <div style="margin-top:10px;">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Profile Tab -->
<?php elseif ($tab === 'profile'): ?>
<div class="card" style="max-width:700px;">
  <div class="card-header"><h5 class="card-title"><i class="fas fa-user text-primary"></i> My Profile</h5></div>
  <div class="card-body">
    <form method="POST" enctype="multipart/form-data">
      <?php
        $profileAvatar = $currentUser['avatar'] ?? 'default_avatar.png';
        $profileAvatarPath = $profileAvatar === 'default_avatar.png'
            ? '/hospital_management_system/assets/images/default_avatar.png'
            : '/hospital_management_system/uploads/patients/'.htmlspecialchars($profileAvatar,ENT_QUOTES);
      ?>
      <input type="hidden" name="action" value="profile">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div style="display:flex;align-items:center;gap:20px;margin-bottom:20px;padding:16px;background:var(--bg);border-radius:var(--radius);">
        <img id="avatarPreview"
             src="<?= $profileAvatarPath ?>"
             onerror="this.src='/hospital_management_system/assets/images/default_avatar.png'"
             style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);">
        <div>
          <div style="font-weight:700;font-size:16px;"><?= currentUserName() ?></div>
          <div style="font-size:13px;color:var(--text-light);margin:4px 0;"><?= ucfirst(currentUserRole()) ?></div>
          <label style="cursor:pointer;font-size:12.5px;color:var(--primary);" onclick="document.getElementById('avatarInput').click()">
            <i class="fas fa-camera"></i> Change Photo
          </label>
          <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;" onchange="previewImage(this,'avatarPreview')">
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Full Name <span class="required">*</span></label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($currentUser['name'],ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email <span class="required">*</span></label>
          <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($currentUser['email'],ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($currentUser['phone']??'',ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <input type="text" class="form-control" value="<?= ucfirst(currentUserRole()) ?>" readonly style="background:var(--bg);">
        </div>
      </div>
      <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
    </form>
  </div>
</div>

<!-- Password Tab -->
<?php elseif ($tab === 'password'): ?>
<div class="card" style="max-width:500px;">
  <div class="card-header"><h5 class="card-title"><i class="fas fa-lock text-warning"></i> Change Password</h5></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="password">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <input type="password" name="current_password" class="form-control" required placeholder="••••••••">
      </div>
      <div class="form-group">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" required placeholder="Min 6 characters">
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password">
      </div>
      <button type="submit" class="btn btn-warning"><i class="fas fa-key"></i> Change Password</button>
    </form>
  </div>
</div>
<?php endif; ?>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
