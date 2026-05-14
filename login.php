<?php
/**
 * Login Page
 * Hospital Management System
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/hospital_management_system/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['name']?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter your Username and password.';
    } else {
        try {
            $pdo  = db();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE name = ? AND status = 1 LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID to prevent fixation
                session_regenerate_id(true);
                $_SESSION['user_id']     = $user['id'];
                $_SESSION['user_name']   = $user['name'];
                $_SESSION['user_email']  = $user['email'];
                $_SESSION['user_role']   = $user['role'];
                $_SESSION['user_avatar'] = $user['avatar'] ?? 'default_avatar.png';
                redirect('/hospital_management_system/dashboard.php');
            } else {
                $error = 'Invalid Username or password. Please try again.';
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Hospital Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/hospital_management_system/assets/css/style.css">
  <link rel="stylesheet" href="/hospital_management_system/assets/css/login.css">
</head>
<body>

<div class="login-wrapper">
  <div class="login-card">
    <div class="login-logo">
      <div class="logo-circle"><i class="fas fa-hospital-alt"></i></div>
      <h1>Hospital Management</h1>
      <p>Sign in to access your dashboard</p>
    </div>

    <?php if ($error): ?>
    <div class="error-alert">
      <i class="fas fa-exclamation-circle"></i>
      <?= htmlspecialchars($error, ENT_QUOTES) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="" id="loginForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label class="form-label">User Name</label>
        <div style="position:relative;">
          <i class="fas fa-envelope" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
          <input type="text" name="name" class="form-control" style="padding-left:36px;"
                 placeholder="Enter userame"
                 value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES) ?>"
                 required autofocus>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="password-wrap">
          <i class="fas fa-lock" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
          <input type="password" name="password" id="passwordInput" class="form-control"
                 style="padding-left:36px; padding-right:40px;"
                 placeholder="••••••••" required>
          <span class="toggle-pw" onclick="togglePassword()">
            <i class="fas fa-eye" id="eyeIcon"></i>
          </span>
        </div>
      </div>

      <button type="submit" class="btn btn-primary login-btn">
        <i class="fas fa-sign-in-alt"></i> Sign In
      </button>
    </form>

    <!-- <div class="demo-info">
      <strong>Demo Credentials</strong><br>
      Email: <code>admin@hospital.com</code><br>
      Password: <code>password</code>
    </div> -->
  </div>
  <!-- <div class="login-footer">
    &copy; <?= date('Y') ?> Hospital Management System &mdash; All rights reserved
  </div> -->
</div>



<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function togglePassword() {
  const input = document.getElementById('passwordInput');
  const icon  = document.getElementById('eyeIcon');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fas fa-eye';
  }
}
</script>
</body>
</html>
