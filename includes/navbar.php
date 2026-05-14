<?php
/**
 * Top Navbar
 * Hospital Management System
 */
$breadcrumbs = $breadcrumbs ?? [['label' => 'Dashboard', 'url' => '/hospital_management_system/dashboard.php']];
$currentPage = $currentPageTitle ?? 'Dashboard';
?>
<!-- NAVBAR -->
<header class="navbar">
  <!-- Mobile toggle -->
  <button class="navbar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
  </button>

  <!-- Breadcrumb -->
  <nav class="breadcrumb">
    <i class="fas fa-home text-primary"></i>
    <?php foreach ($breadcrumbs as $i => $bc): ?>
      <span class="separator">/</span>
      <?php if ($i === count($breadcrumbs) - 1): ?>
        <span class="current"><?= htmlspecialchars($bc['label'], ENT_QUOTES) ?></span>
      <?php else: ?>
        <a href="<?= $bc['url'] ?>"><?= htmlspecialchars($bc['label'], ENT_QUOTES) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>

  <!-- Right side -->
  <div class="navbar-right">
    <!-- Clock -->
    <div class="navbar-clock">
      <i class="fas fa-clock text-primary"></i>
      <span id="realtimeClock">--:--:--</span>
    </div>

    <!-- Theme Toggle -->
    <button class="icon-btn" onclick="toggleTheme()" title="Toggle Dark Mode">
      <i class="fas fa-moon" id="themeIcon"></i>
    </button>

    <!-- Notifications -->
    <div class="dropdown">
      <button class="icon-btn" data-dropdown="notifDropdown" title="Notifications">
        <i class="fas fa-bell"></i>
        <span class="dot"></span>
      </button>
      <div class="dropdown-menu" id="notifDropdown" style="min-width:300px;">
        <div style="padding:12px 14px; border-bottom:1px solid var(--border);">
          <strong style="font-size:13px;">Notifications</strong>
        </div>
        <?php
        // Get today's appointments count
        try {
            $pdo   = db();
            $today = date('Y-m-d');
            $appts = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = ? AND status = 'Pending'");
            $appts->execute([$today]);
            $pendingCount = $appts->fetchColumn();
        } catch (Exception $e) { $pendingCount = 0; }
        ?>
        <a href="/hospital_management_system/appointments/index.php">
          <i class="fas fa-calendar-check text-primary"></i>
          <div>
            <strong style="font-size:12.5px;"><?= $pendingCount ?> Pending Appointments</strong>
            <span style="font-size:11.5px; color:var(--text-light);">Today</span>
          </div>
        </a>
        <div class="divider"></div>
        <a href="/hospital_management_system/appointments/index.php" style="justify-content:center; color:var(--primary);">
          View All
        </a>
      </div>
    </div>

    <!-- User Menu -->
    <div class="dropdown">
      <?php
        $userAvatar = $_SESSION['user_avatar'] ?? 'default_avatar.png';
        $userAvatarPath = $userAvatar === 'default_avatar.png'
            ? '/hospital_management_system/assets/images/default_avatar.png'
            : '/hospital_management_system/uploads/patients/'.htmlspecialchars($userAvatar, ENT_QUOTES);
      ?>
      <div class="navbar-avatar" data-dropdown="userDropdown">
        <img src="<?= $userAvatarPath ?>"
             alt="User" onerror="this.src='/hospital_management_system/assets/images/default_avatar.png'">
        <div>
          <div class="avatar-name"><?= currentUserName() ?></div>
          <div class="avatar-role"><?= ucfirst(currentUserRole()) ?></div>
        </div>
        <i class="fas fa-chevron-down" style="font-size:11px; color:var(--text-muted);"></i>
      </div>
      <div class="dropdown-menu" id="userDropdown">
        <a href="/hospital_management_system/settings/index.php">
          <i class="fas fa-user-circle"></i> My Profile
        </a>
        <a href="/hospital_management_system/settings/index.php">
          <i class="fas fa-cog"></i> Settings
        </a>
        <div class="divider"></div>
        <a href="/hospital_management_system/logout.php" class="danger">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </div>
    </div>
  </div>
</header>
