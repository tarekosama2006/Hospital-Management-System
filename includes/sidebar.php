<?php
/**
 * Sidebar Navigation
 * Hospital Management System
 */
$role = currentUserRole();
?>
<!-- SIDEBAR -->
<nav class="sidebar" id="sidebar">

  <!-- Logo -->
  <div class="sidebar-logo">
    <div class="logo-icon"><i class="fas fa-hospital-alt"></i></div>
    <div class="logo-text">
      <?= $hospitalName ?>
      <span>Management System</span>
    </div>
  </div>

  <!-- User Info -->
  <?php
    $userAvatar = $_SESSION['user_avatar'] ?? 'default_avatar.png';
    $userAvatarPath = $userAvatar === 'default_avatar.png'
        ? '/hospital_management_system/assets/images/default_avatar.png'
        : '/hospital_management_system/uploads/patients/'.htmlspecialchars($userAvatar, ENT_QUOTES);
  ?>
  <div class="sidebar-user">
    <img src="<?= $userAvatarPath ?>"
         alt="User" onerror="this.src='/hospital_management_system/assets/images/default_avatar.png'">
    <div class="user-info">
      <div class="user-name"><?= currentUserName() ?></div>
      <div class="user-role"><?= ucfirst($role) ?></div>
    </div>
  </div>

  <!-- Navigation -->
  <div class="sidebar-nav">

    <div class="nav-section-title">Main</div>

    <a href="/hospital_management_system/dashboard.php" class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
      <i class="fas fa-th-large"></i> Dashboard
    </a>

    <div class="nav-section-title">Modules</div>

    <a href="/hospital_management_system/patients/index.php" class="nav-item <?= $activePage === 'patients' ? 'active' : '' ?>">
      <i class="fas fa-procedures"></i> Patients
    </a>

    <a href="/hospital_management_system/doctor/index.php" class="nav-item <?= $activePage === 'doctors' ? 'active' : '' ?>">
      <i class="fas fa-user-md"></i> Doctors
    </a>

    <a href="/hospital_management_system/appointments/index.php" class="nav-item <?= $activePage === 'appointments' ? 'active' : '' ?>">
      <i class="fas fa-calendar-check"></i> Appointments
    </a>

    <a href="/hospital_management_system/billing/index.php" class="nav-item <?= $activePage === 'billing' ? 'active' : '' ?>">
      <i class="fas fa-file-invoice-dollar"></i> Billing
    </a>

    <?php if ($role === 'admin'): ?>
    <div class="nav-section-title">Administration</div>

    <a href="/hospital_management_system/reports/index.php" class="nav-item <?= $activePage === 'reports' ? 'active' : '' ?>">
      <i class="fas fa-chart-bar"></i> Reports
    </a>

    <a href="/hospital_management_system/admin/users.php" class="nav-item <?= $activePage === 'users' ? 'active' : '' ?>">
      <i class="fas fa-users"></i> Users
    </a>

    <a href="/hospital_management_system/admin/departments.php" class="nav-item <?= $activePage === 'departments' ? 'active' : '' ?>">
      <i class="fas fa-building"></i> Departments
    </a>

    <a href="/hospital_management_system/admin/rooms.php" class="nav-item <?= $activePage === 'rooms' ? 'active' : '' ?>">
      <i class="fas fa-bed"></i> Rooms
    </a>
    <?php endif; ?>

    <div class="nav-section-title">Account</div>

    <a href="/hospital_management_system/settings/index.php" class="nav-item <?= $activePage === 'settings' ? 'active' : '' ?>">
      <i class="fas fa-cog"></i> Settings
    </a>

    <a href="/hospital_management_system/logout.php" class="nav-item" style="color: #FCA5A5;">
      <i class="fas fa-sign-out-alt"></i> Logout
    </a>

  </div>

  <div class="sidebar-footer">
    HMS &copy; <?= date('Y') ?> &mdash; v1.0
  </div>
</nav>
