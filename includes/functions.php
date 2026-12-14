<?php
/**
 * General Helper Functions
 */

if (!defined('APP_INIT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

/**
 * Escape HTML output securely
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate clean URL-friendly slug
 */
function slugify(string $text): string {
    // replace non letter or digits by -
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    // transliterate
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    // remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);
    // trim
    $text = trim($text, '-');
    // remove duplicate -
    $text = preg_replace('~-+~', '-', $text);
    // lowercase
    $text = strtolower($text);

    return empty($text) ? 'n-a' : $text;
}

/**
 * Format date display
 */
function formatDate(?string $dateStr, string $format = 'd M Y'): string {
    if (empty($dateStr)) return '';
    $ts = strtotime($dateStr);
    return $ts ? date($format, $ts) : $dateStr;
}

/**
 * Flash message helper (Set or Get)
 */
function flash(?string $name = null, ?string $message = null, string $type = 'success'): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if ($name !== null && $message !== null) {
        $_SESSION['flash'][$name] = [
            'message' => $message,
            'type' => $type
        ];
        return null;
    }

    if ($name !== null) {
        if (isset($_SESSION['flash'][$name])) {
            $msg = $_SESSION['flash'][$name];
            unset($_SESSION['flash'][$name]);
            return $msg;
        }
        return null;
    }

    if (isset($_SESSION['flash'])) {
        $messages = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $messages;
    }

    return null;
}

/**
 * Render all pending flash alerts
 */
function renderFlashMessages(): void {
    $flashes = flash();
    if (!empty($flashes)) {
        echo '<div class="flash-container">';
        foreach ($flashes as $f) {
            $typeClass = ($f['type'] === 'error' || $f['type'] === 'danger') ? 'alert-danger' : (($f['type'] === 'warning') ? 'alert-warning' : 'alert-success');
            $icon = ($f['type'] === 'error' || $f['type'] === 'danger') ? 'fa-circle-exclamation' : (($f['type'] === 'warning') ? 'fa-triangle-exclamation' : 'fa-circle-check');
            echo '<div class="alert ' . e($typeClass) . ' alert-dismissible" role="alert">';
            echo '  <i class="fa-solid ' . $icon . ' alert-icon"></i>';
            echo '  <span class="alert-text">' . e($f['message']) . '</span>';
            echo '  <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Close">&times;</button>';
            echo '</div>';
        }
        echo '</div>';
    }
}

/**
 * Handle secure file uploads
 */
function handleFileUpload(array $file, string $targetDir, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'], int $maxSizeBytes = 5242880): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid parameters.'];
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'No file was uploaded.', 'no_file' => true];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error code: ' . $file['error']];
    }

    if ($file['size'] > $maxSizeBytes) {
        return ['success' => false, 'error' => 'File size exceeds maximum limit of ' . ($maxSizeBytes / 1048576) . 'MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['success' => false, 'error' => 'File type not allowed. Allowed: ' . implode(', ', $allowedExtensions)];
    }

    // Verify MIME type
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'svg' => 'image/svg+xml'
        ];

        $validMime = false;
        foreach ($allowedExtensions as $allowExt) {
            if (isset($allowedMimes[$allowExt]) && ($mimeType === $allowedMimes[$allowExt] || ($allowExt === 'svg' && strpos($mimeType, 'svg') !== false))) {
                $validMime = true;
                break;
            }
        }

        if (!$validMime && $mimeType !== 'application/octet-stream') {
            return ['success' => false, 'error' => 'Invalid file content / MIME type: ' . $mimeType];
        }
    }

    // Create target directory if needed
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // Generate random unique filename
    $newFileName = bin2hex(random_bytes(16)) . '.' . $ext;
    $targetPath = $targetDir . $newFileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'Failed to move uploaded file.'];
    }

    return [
        'success' => true,
        'filename' => $newFileName,
        'path' => $targetPath
    ];
}

/**
 * Fetch personal profile data
 */
function getProfileData(): array {
    static $profile = null;
    if ($profile === null) {
        $db = getDB();
        $stmt = $db->query("SELECT * FROM profile LIMIT 1");
        $profile = $stmt->fetch() ?: [];
    }
    return $profile;
}

/**
 * Fetch all social media links
 */
function getSocialLinks(): array {
    static $socials = null;
    if ($socials === null) {
        $db = getDB();
        $stmt = $db->query("SELECT * FROM social_links ORDER BY sort_order ASC, id ASC");
        $socials = $stmt->fetchAll() ?: [];
    }
    return $socials;
}

/**
 * Fetch site setting by key
 */
function getSetting(string $key, string $default = ''): string {
    static $settings = null;
    if ($settings === null) {
        $db = getDB();
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings[$key] ?? $default;
}

/**
 * Get count of unread messages for admin badge
 */
function getUnreadMessagesCount(): int {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0");
    return (int)($stmt->fetch()['count'] ?? 0);
}
