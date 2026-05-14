<?php
/**
 * Header Include
 * Hospital Management System
 */
if (!defined('HMS_INCLUDED')) define('HMS_INCLUDED', true);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

// Get hospital settings
try {
    $pdo      = db();
    $settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
} catch (Exception $e) {
    $settings = ['hospital_name' => 'City Hospital', 'hospital_logo' => ''];
}

$hospitalName = htmlspecialchars($settings['hospital_name'] ?? 'City Hospital', ENT_QUOTES, 'UTF-8');
$pageTitle    = ($pageTitle ?? 'Dashboard') . ' | ' . $hospitalName;
$activePage   = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="/hospital_management_system/assets/images/favicon.png">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

  <!-- Main Stylesheet -->
  <link rel="stylesheet" href="/hospital_management_system/assets/css/style.css">

  <?php if (isset($extraCSS)) echo $extraCSS; ?>
</head>
<body>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
  <div class="spinner"></div>
</div>

<!-- Confirm Modal -->
<div class="modal-overlay" id="confirmModal">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h5 class="modal-title"><i class="fas fa-exclamation-triangle text-warning me-2"></i> Confirm Action</h5>
      <button class="modal-close" onclick="Modal.close('confirmModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <p id="confirmMessage">Are you sure you want to proceed?</p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="Modal.close('confirmModal')">Cancel</button>
      <button class="btn btn-danger" id="confirmOk">Yes, Confirm</button>
    </div>
  </div>
</div>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="wrapper">
