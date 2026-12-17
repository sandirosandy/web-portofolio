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
function e(?string $string): string
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate clean URL-friendly slug
 */
function slugify(string $text): string
{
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
function formatDate(?string $dateStr, string $format = 'd M Y'): string
{
    if (empty($dateStr))
        return '';
    $ts = strtotime($dateStr);
    return $ts ? date($format, $ts) : $dateStr;
}

/**
 * Flash message helper (Set or Get)
 */
function flash(?string $name = null, ?string $message = null, string $type = 'success'): ?array
{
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
function renderFlashMessages(): void
{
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
 * Convert PHP ini size notation (e.g. 8M, 64M, 1G) to bytes
 */
function parseIniSizeBytes(string $size): int
{
    $size = trim($size);
    if ($size === '' || $size === '-1') {
        return 0;
    }
    $unit = strtolower(substr($size, -1));
    $value = (int) $size;
    return match ($unit) {
        'g' => $value * 1024 * 1024 * 1024,
        'm' => $value * 1024 * 1024,
        'k' => $value * 1024,
        default => $value,
    };
}

/**
 * Detect whether PHP discarded POST/FILES because Content-Length exceeded post_max_size
 */
function isPostMaxSizeExceeded(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    if (!empty($_POST) || !empty($_FILES)) {
        return false;
    }
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMaxBytes = parseIniSizeBytes((string) ini_get('post_max_size'));
    return $contentLength > 0 && ($postMaxBytes === 0 || $contentLength > $postMaxBytes);
}

/**
 * Handle secure file uploads
 */
function handleFileUpload(array $file, string $targetDir, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'], int $maxSizeBytes = 10485760): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid parameters.'];
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'No file was uploaded.', 'no_file' => true];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['success' => false, 'error' => 'Ukuran file melebihi batas upload PHP (' . ini_get('upload_max_filesize') . ').'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error code: ' . $file['error']];
    }

    if ($file['size'] > $maxSizeBytes) {
        return ['success' => false, 'error' => 'Ukuran file melebihi batas maksimal ' . ($maxSizeBytes / 1048576) . 'MB.'];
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
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'svg' => ['image/svg+xml'],
            'mp4' => ['video/mp4', 'application/mp4'],
            'webm' => ['video/webm'],
            'ogg' => ['video/ogg', 'application/ogg'],
            'mov' => ['video/quicktime']
        ];

        $validMime = false;
        foreach ($allowedExtensions as $allowExt) {
            if (isset($allowedMimes[$allowExt])) {
                if (in_array($mimeType, $allowedMimes[$allowExt], true) || ($allowExt === 'svg' && strpos($mimeType, 'svg') !== false)) {
                    $validMime = true;
                    break;
                }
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
 * Upload multiple portfolio gallery images and insert into portfolio_images.
 * Returns a list of error messages for any failed files.
 */
function uploadPortfolioGallery(array $galleryFiles, PDO $db, int $portfolioId, int $startOrder = 0): array
{
    $errors = [];
    if (empty($galleryFiles['name']) || !is_array($galleryFiles['name'])) {
        return $errors;
    }

    $galleryStmt = $db->prepare("INSERT INTO portfolio_images (portfolio_id, image, sort_order) VALUES (?, ?, ?)");
    $fileCount = count($galleryFiles['name']);
    $sortIndex = $startOrder;

    for ($i = 0; $i < $fileCount; $i++) {
        $errorCode = $galleryFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $singleFile = [
            'name' => $galleryFiles['name'][$i] ?? '',
            'type' => $galleryFiles['type'][$i] ?? '',
            'tmp_name' => $galleryFiles['tmp_name'][$i] ?? '',
            'error' => $errorCode,
            'size' => $galleryFiles['size'][$i] ?? 0,
        ];

        $galUpload = handleFileUpload($singleFile, PORTFOLIO_UPLOAD_PATH, ['jpg', 'jpeg', 'png', 'webp', 'svg']);
        if ($galUpload['success']) {
            $sortIndex++;
            $galleryStmt->execute([$portfolioId, $galUpload['filename'], $sortIndex]);
        } else {
            $fileName = $singleFile['name'] !== '' ? $singleFile['name'] : ('File #' . ($i + 1));
            $errors[] = 'Galeri (' . $fileName . '): ' . $galUpload['error'];
        }
    }

    return $errors;
}

/**
 * Handle uploading or removing a portfolio video file (max 200MB).
 * Returns ['filename' => string, 'error' => ?string].
 */
function handlePortfolioVideoUpload(?array $file, string $existingFile = '', bool $removeRequested = false): array
{
    $videoName = $existingFile;

    if ($removeRequested && $videoName !== '') {
        $oldPath = PORTFOLIO_UPLOAD_PATH . basename($videoName);
        if (file_exists($oldPath)) {
            @unlink($oldPath);
        }
        $videoName = '';
    }

    if ($file !== null && !empty($file['name'])) {
        $uploadRes = handleFileUpload(
            $file,
            PORTFOLIO_UPLOAD_PATH,
            ['mp4', 'webm', 'ogg', 'mov'],
            209715200 // 200MB
        );
        if (!$uploadRes['success']) {
            return ['filename' => $videoName, 'error' => 'Video: ' . $uploadRes['error']];
        }
        if ($videoName !== '') {
            $oldPath = PORTFOLIO_UPLOAD_PATH . basename($videoName);
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }
        $videoName = $uploadRes['filename'];
    }

    return ['filename' => $videoName, 'error' => null];
}

/**
 * Parse a video URL (YouTube, Vimeo, Google Drive, or direct video file) for safe rendering.
 */
function parseVideoEmbedUrl(?string $url): ?array
{
    $url = trim((string) $url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '';

    // YouTube watch, short, shorts, or embed URLs
    if (strpos($host, 'youtube.com') !== false || strpos($host, 'youtu.be') !== false) {
        $videoId = '';
        if (strpos($host, 'youtu.be') !== false) {
            $videoId = trim($path, '/');
        } elseif (preg_match('#^/(?:embed|shorts)/([a-zA-Z0-9_-]{6,})#', $path, $m)) {
            $videoId = $m[1];
        } else {
            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? '';
        }
        if (preg_match('/^[a-zA-Z0-9_-]{6,}$/', $videoId)) {
            return ['type' => 'iframe', 'src' => 'https://www.youtube.com/embed/' . $videoId];
        }
    }

    // Vimeo URLs
    if (strpos($host, 'vimeo.com') !== false && preg_match('#/(\d+)#', $path, $m)) {
        return ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/' . $m[1]];
    }

    // Google Drive file preview URLs
    if (strpos($host, 'drive.google.com') !== false && preg_match('#/file/d/([a-zA-Z0-9_-]+)#', $path, $m)) {
        return ['type' => 'iframe', 'src' => 'https://drive.google.com/file/d/' . $m[1] . '/preview'];
    }

    // Direct video file URLs
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (in_array($ext, ['mp4', 'webm', 'ogg', 'mov'], true)) {
        return ['type' => 'video', 'src' => $url];
    }

    return ['type' => 'link', 'src' => $url];
}

/**
 * Fetch personal profile data
 */
function getProfileData(): array
{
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
function getSocialLinks(): array
{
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
function getSetting(string $key, string $default = ''): string
{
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
function getUnreadMessagesCount(): int
{
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0");
    return (int) ($stmt->fetch()['count'] ?? 0);
}
