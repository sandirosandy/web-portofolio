<?php
/**
 * Authentication and Session Management Helper
 */

if (!defined('APP_INIT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

/**
 * Check if the current user is logged in
 */
function isLoggedIn(): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return !empty($_SESSION['admin_user_id']) && !empty($_SESSION['admin_logged_in']);
}

/**
 * Enforce authentication on admin pages
 */
function requireAuth(): void {
    if (!isLoggedIn()) {
        flash('error', 'Silakan login terlebih dahulu untuk mengakses panel admin.', 'warning');
        header('Location: ' . BASE_URL . 'admin/login.php');
        exit;
    }
}

/**
 * Get current authenticated user details
 */
function getAuthUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, name, username, email, created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['admin_user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

/**
 * Attempt user login with secure verification & session regeneration
 */
function attemptLogin(string $username, string $password): bool {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, name, username, password, email FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Regenerate session ID to prevent session fixation attacks
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['admin_user_id'] = $user['id'];
        $_SESSION['admin_user_name'] = $user['name'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_login_time'] = time();

        return true;
    }

    return false;
}

/**
 * Log out user safely and invalidate session
 */
function logout(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}
