<?php
/**
 * Static Site Exporter for GitHub Pages (outputs to /docs)
 * Usage: php -d extension=mbstring -d extension=fileinfo export-static.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

// Internal subprocess renderer so each page runs with a fresh PHP state (require_once, globals, exit)
if (isset($argv[1]) && $argv[1] === '--render') {
    $targetFile = $argv[2] ?? 'index.php';
    $slug = $argv[3] ?? null;

    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['SERVER_PORT'] = 80;
    $_SERVER['SCRIPT_NAME'] = '/' . ltrim($targetFile, '/');
    $_SERVER['REQUEST_URI'] = '/' . ltrim($targetFile, '/') . ($slug !== null ? '?slug=' . urlencode($slug) : '');

    if ($slug !== null) {
        $_GET['slug'] = $slug;
    }

    require __DIR__ . '/' . basename($targetFile);
    exit(0);
}

require_once __DIR__ . '/config/config.php';

$docsDir = __DIR__ . DIRECTORY_SEPARATOR . 'docs';
$baseUrlPattern = 'http://localhost:8000/';

/**
 * Recursively remove a directory.
 */
function removeDirectory(string $dir): void {
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            removeDirectory($path);
        } else {
            unlink($path);
        }
    }
    rmdir($dir);
}

/**
 * Recursively copy a directory, optionally skipping specific relative files.
 */
function copyDirectory(string $src, string $dst, array $excludeRelPaths = []): void {
    if (!is_dir($dst)) {
        mkdir($dst, 0755, true);
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    $srcPrefixLen = strlen(rtrim($src, DIRECTORY_SEPARATOR)) + 1;
    foreach ($iterator as $item) {
        $relPath = str_replace('\\', '/', substr($item->getPathname(), $srcPrefixLen));
        if (in_array($relPath, $excludeRelPaths, true)) {
            continue;
        }
        $targetPath = $dst . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if ($item->isDir()) {
            if (!is_dir($targetPath)) {
                mkdir($targetPath, 0755, true);
            }
        } else {
            $parentDir = dirname($targetPath);
            if (!is_dir($parentDir)) {
                mkdir($parentDir, 0755, true);
            }
            copy($item->getPathname(), $targetPath);
        }
    }
}

/**
 * Render a PHP page in a clean CLI subprocess.
 */
function renderPage(string $file, ?string $slug = null): string {
    $phpBin = PHP_BINARY;
    $cmd = escapeshellarg($phpBin)
        . ' -d display_startup_errors=0 -d display_errors=0 -d extension=mbstring -d extension=fileinfo '
        . escapeshellarg(__FILE__)
        . ' --render '
        . escapeshellarg($file);

    if ($slug !== null) {
        $cmd .= ' ' . escapeshellarg($slug);
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($cmd, $descriptors, $pipes, __DIR__);
    if (!is_resource($process)) {
        throw new RuntimeException("Failed to start PHP subprocess for {$file}");
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $exitCode = proc_close($process);
    if ($exitCode !== 0) {
        throw new RuntimeException("Error rendering {$file}" . ($slug ? " ({$slug})" : '') . ": {$stderr}");
    }

    // Ensure no PHP startup warnings precede <!DOCTYPE html>
    $doctypePos = stripos($stdout, '<!DOCTYPE html>');
    if ($doctypePos !== false && $doctypePos > 0) {
        $stdout = substr($stdout, $doctypePos);
    }

    return $stdout;
}

/**
 * Rewrite dynamic PHP URLs and localhost references to GitHub Pages-compatible relative URLs.
 */
function transformHtmlForStatic(string $html, array $profile, string $baseUrlPrefix): string {
    // 1. Remove localhost canonical & og:url tags (they won't match github.io domain)
    $html = preg_replace('/^\s*<link rel="canonical"[^>]*>\r?\n?/m', '', $html);
    $html = preg_replace('/^\s*<meta property="og:url"[^>]*>\r?\n?/m', '', $html);

    // 2. Replace download-cv.php with direct relative PDF download
    $cvFile = !empty($profile['cv_file']) && file_exists(CV_UPLOAD_PATH . $profile['cv_file'])
        ? basename($profile['cv_file'])
        : '';
    if ($cvFile !== '') {
        $cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $profile['name'] ?? 'Resume');
        $downloadAttr = 'CV_' . $cleanName . '.pdf';
        $html = str_replace(
            'href="' . $baseUrlPrefix . 'download-cv.php"',
            'href="assets/uploads/cv/' . rawurlencode($cvFile) . '" download="' . htmlspecialchars($downloadAttr, ENT_QUOTES, 'UTF-8') . '"',
            $html
        );
    }

    // 3. Rewrite portfolio-detail.php?slug=... -> project-<slug>.html
    $html = preg_replace_callback(
        '/' . preg_quote($baseUrlPrefix, '/') . 'portfolio-detail\.php\?slug=([^"\'&\s<>]+)/',
        static function (array $m): string {
            $slug = urldecode($m[1]);
            $safeSlug = preg_replace('/[^a-zA-Z0-9_-]/', '-', $slug);
            return 'project-' . $safeSlug . '.html';
        },
        $html
    );

    // 4. Rewrite page links
    $html = str_replace($baseUrlPrefix . 'index.php', 'index.html', $html);
    $html = str_replace($baseUrlPrefix . 'portfolio.php', 'portfolio.html', $html);
    $html = str_replace('href="' . $baseUrlPrefix . '"', 'href="index.html"', $html);

    // 5. Strip remaining localhost base URL prefix (assets, og:image, etc.)
    $html = str_replace($baseUrlPrefix, '', $html);

    return $html;
}

/**
 * Replace portfolio.php server-side filter links with client-side filter buttons (handled by script.js).
 */
function convertPortfolioFiltersToButtons(string $html): string {
    return preg_replace_callback(
        '/<div class="portfolio-filters">(.*?)<\/div>/s',
        static function (array $matches): string {
            $inner = $matches[1];
            $converted = preg_replace_callback(
                '/<a\s+href="([^"]+)"\s+class="([^"]+)">(.*?)<\/a>/s',
                static function (array $link): string {
                    $href = $link[1];
                    $class = trim($link[2]);
                    $label = trim($link[3]);
                    $filter = 'all';
                    if (preg_match('/category=([^&"\']+)/', $href, $catMatch)) {
                        $filter = htmlspecialchars(urldecode($catMatch[1]), ENT_QUOTES, 'UTF-8');
                    }
                    return '<button type="button" class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" data-filter="' . $filter . '">' . $label . '</button>';
                },
                $inner
            );
            return '<div class="portfolio-filters">' . $converted . '</div>';
        },
        $html
    );
}

/**
 * Replace PHP POST contact form with a static mailto-backed form for GitHub Pages.
 */
function convertContactFormToStatic(string $html, string $recipientEmail): string {
    $safeEmail = htmlspecialchars($recipientEmail, ENT_QUOTES, 'UTF-8');
    $staticForm = <<<HTML
<form id="staticContactForm" data-recipient="{$safeEmail}">
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="Your name" required>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="name@domain.com" required>
                    </div>

                    <div class="form-group">
                        <label for="subject" class="form-label">Subject *</label>
                        <input type="text" id="subject" name="subject" class="form-control" placeholder="Project inquiry / collaboration" required>
                    </div>

                    <div class="form-group">
                        <label for="message" class="form-label">Message *</label>
                        <textarea id="message" name="message" class="form-control" rows="5" placeholder="Write your message here..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fa-regular fa-paper-plane"></i> Send Message via Email
                    </button>
                    <p id="staticContactHint" style="margin-top: 0.75rem; font-size: 0.85rem; color: var(--text-muted); text-align: center;">
                        Clicking send will open your default email app addressed to {$safeEmail}.
                    </p>
                </form>
                <script>
                document.getElementById('staticContactForm')?.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const recipient = this.dataset.recipient || '';
                    const name = document.getElementById('name')?.value.trim() || '';
                    const email = document.getElementById('email')?.value.trim() || '';
                    const subject = document.getElementById('subject')?.value.trim() || 'Portfolio Contact';
                    const message = document.getElementById('message')?.value.trim() || '';
                    const body = 'Name: ' + name + '\nEmail: ' + email + '\n\n' + message;
                    window.location.href = 'mailto:' + encodeURIComponent(recipient)
                        + '?subject=' + encodeURIComponent(subject)
                        + '&body=' + encodeURIComponent(body);
                });
                </script>
HTML;

    return preg_replace(
        '/<form\s+action="[^"]*contact\.php"[^>]*>.*?<\/form>/s',
        $staticForm,
        $html
    );
}

// --- Main Export Pipeline ---
$db = getDB();
$profile = getProfileData();
$projects = $db->query("SELECT slug, title FROM portfolio ORDER BY id ASC")->fetchAll();

// Rebuild docs directory cleanly
removeDirectory($docsDir);
mkdir($docsDir, 0755, true);

// Copy frontend assets (exclude admin-only CSS/JS)
copyDirectory(
    __DIR__ . DIRECTORY_SEPARATOR . 'assets',
    $docsDir . DIRECTORY_SEPARATOR . 'assets',
    ['css/admin.css', 'js/admin.js']
);

// Prevent GitHub Pages Jekyll processing
file_put_contents($docsDir . DIRECTORY_SEPARATOR . '.nojekyll', '');

// 1. Export index.html
$indexHtml = transformHtmlForStatic(renderPage('index.php'), $profile, $baseUrlPattern);
$indexHtml = convertContactFormToStatic($indexHtml, $profile['email'] ?? '');
file_put_contents($docsDir . DIRECTORY_SEPARATOR . 'index.html', $indexHtml);

// 2. Export portfolio.html (with client-side category filters)
$portfolioHtml = transformHtmlForStatic(renderPage('portfolio.php'), $profile, $baseUrlPattern);
$portfolioHtml = convertPortfolioFiltersToButtons($portfolioHtml);
file_put_contents($docsDir . DIRECTORY_SEPARATOR . 'portfolio.html', $portfolioHtml);

// 3. Export each project-<slug>.html
$exportedProjects = 0;
foreach ($projects as $proj) {
    $slug = $proj['slug'];
    $safeSlug = preg_replace('/[^a-zA-Z0-9_-]/', '-', $slug);
    $detailHtml = transformHtmlForStatic(renderPage('portfolio-detail.php', $slug), $profile, $baseUrlPattern);
    file_put_contents($docsDir . DIRECTORY_SEPARATOR . 'project-' . $safeSlug . '.html', $detailHtml);
    $exportedProjects++;
}

// 4. Export 404.html
$notFoundHtml = transformHtmlForStatic(renderPage('404.php'), $profile, $baseUrlPattern);
file_put_contents($docsDir . DIRECTORY_SEPARATOR . '404.html', $notFoundHtml);

echo "Static export complete -> docs/\n";
echo "- index.html\n";
echo "- portfolio.html\n";
echo "- {$exportedProjects} project detail pages\n";
echo "- 404.html\n";
echo "- assets/ & .nojekyll\n";
