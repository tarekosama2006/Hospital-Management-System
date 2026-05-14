<?php
/**
 * Index - Redirect to dashboard or login
 */
require_once __DIR__ . '/includes/auth.php';
if (isLoggedIn()) {
    header('Location: /hospital_management_system/dashboard.php');
} else {
    header('Location: /hospital_management_system/login.php');
}
exit;
