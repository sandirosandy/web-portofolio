<?php
/**
 * Portfolio Detail Page (Case Study)
 * Accessible via: /portfolio-detail.php?slug=...
 */

require_once __DIR__ . '/config/config.php';

$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    header('Location: ' . BASE_URL . 'portfolio.php');
    exit;
}

$db = getDB();

// Fetch portfolio with category
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM portfolio p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.slug = ?
    LIMIT 1
");
$stmt->execute([$slug]);
$project = $stmt->fetch();

if (!$project) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

// Fetch Gallery Images
$imgStmt = $db->prepare("SELECT * FROM portfolio_images WHERE portfolio_id = ? ORDER BY sort_order ASC, id ASC");
$imgStmt->execute([$project['id']]);
$galleryImages = $imgStmt->fetchAll();

// Technologies list array
$techList = !empty($project['technologies']) ? array_map('trim', explode(',', $project['technologies'])) : [];

// Page metadata
$profile = getProfileData();
$pageTitle = $project['title'] . ' — ' . ($profile['name'] ?? 'Portfolio');
$pageDescription = !empty($project['short_description']) ? $project['short_description'] : substr(strip_tags($project['description'] ?? ''), 0, 160);
$ogImage = !empty($project['thumbnail']) ? BASE_URL . 'assets/uploads/portfolio/' . $project['thumbnail'] : '';

require_once INCLUDES_PATH . 'header.php';
require_once INCLUDES_PATH . 'navbar.php';
?>

<!-- Project Detail Header -->
<div class="project-detail-hero">
    <div class="container">
        <a href="<?= e(BASE_URL) ?>portfolio.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Portfolio
        </a>

        <div style="max-width: 800px;">
            <span class="portfolio-category-badge"
                style="font-size: 0.85rem; margin-bottom: 0.75rem; display: inline-block;">
                <?= e($project['category_name'] ?? 'General') ?>
            </span>
            <h1 class="project-title">
                <?= e($project['title']) ?>
            </h1>
            <?php if (!empty($project['short_description'])): ?>
                <p style="font-size: 1.2rem; color: var(--text-muted); line-height: 1.6;">
                    <?= e($project['short_description']) ?>
                </p>
            <?php endif; ?>
        </div>

        <div class="project-meta-strip">
            <?php if (!empty($project['year'])): ?>
                <div class="project-meta-item">
                    <span class="label">Timeline / Year</span>
                    <span class="val">
                        <?= e($project['year']) ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($project['role'])): ?>
                <div class="project-meta-item">
                    <span class="label">My Role</span>
                    <span class="val">
                        <?= e($project['role']) ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($project['category_name'])): ?>
                <div class="project-meta-item">
                    <span class="label">Category</span>
                    <span class="val">
                        <?= e($project['category_name']) ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($project['demo_url']) || !empty($project['github_url'])): ?>
                <div class="project-meta-item" style="margin-left: auto;">
                    <div class="btn-group">
                        <?php if (!empty($project['demo_url'])): ?>
                            <a href="<?= e($project['demo_url']) ?>" target="_blank" rel="noopener noreferrer"
                                class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i> Live Demo
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($project['github_url'])): ?>
                            <a href="<?= e($project['github_url']) ?>" target="_blank" rel="noopener noreferrer"
                                class="btn btn-secondary btn-sm">
                                <i class="fa-brands fa-github"></i> Source Code
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Project Main Showcase Content -->
<section class="section" style="padding-top: 2rem;">
    <div class="container">
        <!-- Cover Banner Image -->
        <?php
        $hasThumb = !empty($project['thumbnail']) && file_exists(PORTFOLIO_UPLOAD_PATH . $project['thumbnail']);
        $thumbSrc = $hasThumb ? (BASE_URL . 'assets/uploads/portfolio/' . $project['thumbnail']) : '';
        $hasVideoFile = !empty($project['video_file']) && file_exists(PORTFOLIO_UPLOAD_PATH . $project['video_file']);
        $parsedVideoUrl = parseVideoEmbedUrl($project['video_url'] ?? '');
        ?>
        <?php if ($hasThumb): ?>
            <div class="project-cover-container">
                <img src="<?= e($thumbSrc) ?>" alt="<?= e($project['title']) ?>" class="project-cover-img">
            </div>
        <?php endif; ?>

        <!-- Project Video Showcase -->
        <?php if ($hasVideoFile || $parsedVideoUrl !== null): ?>
            <div class="project-video-section">
                <?php if ($hasVideoFile): ?>
                    <div class="project-video-wrapper">
                        <video controls playsinline preload="metadata" <?= $hasThumb ? 'poster="' . e($thumbSrc) . '"' : '' ?>>
                            <source src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $project['video_file']) ?>">
                            Browser Anda tidak mendukung pemutar video HTML5.
                        </video>
                    </div>
                <?php endif; ?>

                <?php if ($parsedVideoUrl !== null): ?>
                    <?php if ($parsedVideoUrl['type'] === 'iframe'): ?>
                        <div class="project-video-wrapper">
                            <iframe src="<?= e($parsedVideoUrl['src']) ?>" title="<?= e($project['title']) ?> Video"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen loading="lazy"></iframe>
                        </div>
                    <?php elseif ($parsedVideoUrl['type'] === 'video'): ?>
                        <div class="project-video-wrapper">
                            <video controls playsinline preload="metadata" <?= $hasThumb ? 'poster="' . e($thumbSrc) . '"' : '' ?>>
                                <source src="<?= e($parsedVideoUrl['src']) ?>">
                                Browser Anda tidak mendukung pemutar video HTML5.
                            </video>
                        </div>
                    <?php else: ?>
                        <div style="margin-top: 1rem;">
                            <a href="<?= e($parsedVideoUrl['src']) ?>" target="_blank" rel="noopener noreferrer"
                                class="btn btn-primary">
                                <i class="fa-solid fa-play"></i> Tonton Video Project
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="project-content-grid">
            <!-- Left Column: Case Study Narrative -->
            <div class="project-case-study">
                <?php if (!empty($project['description'])): ?>
                    <div class="case-block">
                        <h3>Project Overview</h3>
                        <p>
                            <?= nl2br(e($project['description'])) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($project['problem'])): ?>
                    <div class="case-block">
                        <h3>The Problem & Challenge</h3>
                        <p>
                            <?= nl2br(e($project['problem'])) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($project['solution'])): ?>
                    <div class="case-block">
                        <h3>The Solution & Architecture</h3>
                        <p>
                            <?= nl2br(e($project['solution'])) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($project['features'])): ?>
                    <div class="case-block">
                        <h3>Key Features & Capabilities</h3>
                        <p>
                            <?= nl2br(e($project['features'])) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($project['result'])): ?>
                    <div class="case-block">
                        <h3>Outcome & Impact</h3>
                        <p>
                            <?= nl2br(e($project['result'])) ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Metadata & Tech Specs -->
            <div class="project-sidebar">
                <?php if (!empty($techList)): ?>
                    <div class="sidebar-widget">
                        <h4>Technologies Used</h4>
                        <div class="tech-tag-list">
                            <?php foreach ($techList as $t): ?>
                                <span class="tech-tag">
                                    <?= e($t) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($project['demo_url']) || !empty($project['github_url'])): ?>
                    <div class="sidebar-widget">
                        <h4>Project Links</h4>
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <?php if (!empty($project['demo_url'])): ?>
                                <a href="<?= e($project['demo_url']) ?>" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-primary" style="width: 100%;">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Visit Live Demo
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($project['github_url'])): ?>
                                <a href="<?= e($project['github_url']) ?>" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-secondary" style="width: 100%;">
                                    <i class="fa-brands fa-github"></i> View on GitHub
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="sidebar-widget" style="background-color: var(--bg-subtle);">
                    <h4>Need Something Similar?</h4>
                    <p style="font-size: 0.9rem; margin-bottom: 1rem;">Let's collaborate on your next web application or
                        design project.</p>
                    <a href="<?= e(BASE_URL) ?>index.php#contact" class="btn btn-outline-navy btn-sm"
                        style="width: 100%;">
                        Get In Touch
                    </a>
                </div>
            </div>
        </div>

        <!-- Gallery Section with Lightbox -->
        <?php if (!empty($galleryImages)): ?>
            <div class="gallery-section">
                <h3 style="margin-bottom: 1.5rem; font-size: 1.5rem;">Project Gallery & Screenshots</h3>
                <div class="gallery-grid">
                    <?php foreach ($galleryImages as $gImg): ?>
                        <?php
                        $imgPath = PORTFOLIO_UPLOAD_PATH . $gImg['image'];
                        if (file_exists($imgPath)):
                            ?>
                            <div class="gallery-item" data-src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $gImg['image']) ?>">
                                <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $gImg['image']) ?>" alt="Gallery Image"
                                    loading="lazy">
                                <div class="gallery-overlay">
                                    <i class="fa-solid fa-magnifying-glass-plus"></i>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Bottom Back Button -->
        <div
            style="margin-top: 4rem; padding-top: 2rem; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <a href="<?= e(BASE_URL) ?>portfolio.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Back to All Projects
            </a>
            <a href="<?= e(BASE_URL) ?>index.php#contact" class="btn btn-primary">
                Contact Me <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- Lightbox Modal -->
<div class="lightbox-modal">
    <button class="lightbox-close" aria-label="Close Lightbox">&times;</button>
    <button class="lightbox-btn lightbox-prev" aria-label="Previous Image">
        <i class="fa-solid fa-chevron-left"></i>
    </button>
    <div class="lightbox-content">
        <img src="" alt="Enlarged Preview" class="lightbox-img">
    </div>
    <button class="lightbox-btn lightbox-next" aria-label="Next Image">
        <i class="fa-solid fa-chevron-right"></i>
    </button>
</div>

<?php
require_once INCLUDES_PATH . 'footer.php';
?>