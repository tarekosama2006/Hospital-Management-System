<?php
/**
 * Authentication Helper
 * Hospital Management System
 */

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    ob_start();
}

/**
 * Check if user is logged in; redirect to login if not
 */
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        $root = getBaseUrl();
        header('Location: ' . $root . '/login.php');
        exit;
    }
}

/**
 * Check role permission
 */
function requireRole(array $roles): void {
    requireLogin();

    if (!in_array($_SESSION['user_role'] ?? '', $roles, true)) {
        // Avoid any output before headers are finalized
        if (!headers_sent()) {
            http_response_code(403);
        }

        // Use output only after headers are safely sent
        echo '<h2>Access Denied</h2><p>You do not have permission to view this page.</p>';
        exit;
    }
}

/**
 * Check if logged in (boolean)
 */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

/**
 * Check role
 */
function hasRole(string $role): bool {
    return ($_SESSION['user_role'] ?? '') === $role;
}

/**
 * Current user id
 */
function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

/**
 * Current user name
 */
function currentUserName(): string {
    return htmlspecialchars($_SESSION['user_name'] ?? 'Unknown', ENT_QUOTES, 'UTF-8');
}

/**
 * Current user role
 */
function currentUserRole(): string {
    return $_SESSION['user_role'] ?? '';
}

/**
 * Get base URL helper
 */
function getBaseUrl(): string {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Determine subfolder based on SCRIPT_NAME
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // Walk up until we reach the project root (contains login.php or index.php)
    return $protocol . '://' . $host . '/hospital_management_system';
}

/**
 * Sanitize input
 */
function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper
 */
function redirect(string $url): void {
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }

    // If headers are already sent, redirect with JavaScript / meta refresh fallback
    $escapedUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $escapedUrl . '"></noscript>';
    exit;
}

/**
 * Set flash message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * CSRF token
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Generate unique number with prefix
 */
function generateNumber(string $prefix, string $table, string $column): string {
    require_once __DIR__ . '/../config/database.php';
    $pdo  = db();
    $date = date('Ymd');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` LIKE ?");
    $stmt->execute([$prefix . $date . '%']);
    $count = (int)$stmt->fetchColumn() + 1;
    return $prefix . $date . str_pad($count, 4, '0', STR_PAD_LEFT);
}
