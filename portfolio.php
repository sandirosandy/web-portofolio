<?php
/**
 * All Portfolio Projects Listing Page
 */

require_once __DIR__ . '/config/config.php';

$db = getDB();
$profile = getProfileData();

// Fetch categories
$catStmt = $db->query("SELECT * FROM categories ORDER BY id ASC");
$categories = $catStmt->fetchAll();

// Check if filter is passed via query param
$selectedCatSlug = trim($_GET['category'] ?? '');

$sql = "
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM portfolio p
    LEFT JOIN categories c ON p.category_id = c.id
";
$params = [];

if (!empty($selectedCatSlug) && $selectedCatSlug !== 'all') {
    $sql .= " WHERE c.slug = ?";
    $params[] = $selectedCatSlug;
}

$sql .= " ORDER BY p.is_featured DESC, p.sort_order ASC, p.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$portfolios = $stmt->fetchAll();

$pageTitle = 'All Projects — ' . ($profile['name'] ?? 'Portfolio');
$pageDescription = 'Browse all works, web projects, UI/UX designs, applications, and certifications.';

require_once INCLUDES_PATH . 'header.php';
require_once INCLUDES_PATH . 'navbar.php';
?>

<section class="section" style="padding-top: 7.5rem; min-height: 80vh;">
    <div class="container">
        <a href="<?= e(BASE_URL) ?>index.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Home
        </a>

        <div class="section-header" style="margin-bottom: 2.5rem;">
            <span class="section-badge">Full Archive</span>
            <h1 class="section-title" style="font-size: 2.75rem;">All Projects & Works</h1>
            <p class="section-subtitle">Explore the complete catalog of projects, UI/UX designs, open source code, and professional certifications.</p>
        </div>

        <!-- Category Filters -->
        <div class="portfolio-filters">
            <a href="<?= e(BASE_URL) ?>portfolio.php" class="filter-btn <?= empty($selectedCatSlug) || $selectedCatSlug === 'all' ? 'active' : '' ?>">
                All (<?= count($portfolios) ?>)
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(BASE_URL) ?>portfolio.php?category=<?= urlencode($cat['slug']) ?>" class="filter-btn <?= $selectedCatSlug === $cat['slug'] ? 'active' : '' ?>">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Portfolio Cards Grid -->
        <?php if (!empty($portfolios)): ?>
            <div class="portfolio-grid">
                <?php foreach ($portfolios as $p): ?>
                    <div class="portfolio-card" data-category="<?= e($p['category_slug'] ?? 'other') ?>">
                        <a href="<?= e(BASE_URL) ?>portfolio-detail.php?slug=<?= urlencode($p['slug']) ?>" class="portfolio-thumb-link" aria-label="<?= e($p['title']) ?>">
                            <?php if (!empty($p['thumbnail']) && file_exists(PORTFOLIO_UPLOAD_PATH . $p['thumbnail'])): ?>
                                <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $p['thumbnail']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/thumb-portfolio.svg') ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                            <?php endif; ?>
                            <?php if (!empty($p['video_file']) || !empty($p['video_url'])): ?>
                                <span class="portfolio-video-badge"><i class="fa-solid fa-play"></i> Video</span>
                            <?php endif; ?>
                        </a>
                        <div class="portfolio-card-body">
                            <div class="portfolio-meta">
                                <span class="portfolio-category-badge"><?= e($p['category_name'] ?? 'General') ?></span>
                                <span class="portfolio-year"><?= e($p['year'] ?? '') ?></span>
                            </div>
                            <h3 class="portfolio-card-title">
                                <a href="<?= e(BASE_URL) ?>portfolio-detail.php?slug=<?= urlencode($p['slug']) ?>">
                                    <?= e($p['title']) ?>
                                </a>
                            </h3>
                            <p class="portfolio-card-desc"><?= e($p['short_description'] ?? '') ?></p>
                            <div class="portfolio-card-footer">
                                <a href="<?= e(BASE_URL) ?>portfolio-detail.php?slug=<?= urlencode($p['slug']) ?>" class="view-project-link">
                                    View Project <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa-regular fa-folder-open"></i>
                <p>Tidak ada project yang ditemukan pada kategori ini.</p>
                <div style="margin-top: 1rem;">
                    <a href="<?= e(BASE_URL) ?>portfolio.php" class="btn btn-secondary btn-sm">Lihat Semua Kategori</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
require_once INCLUDES_PATH . 'footer.php';
?>
