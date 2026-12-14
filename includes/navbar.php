<?php
/**
 * Frontend Navbar Component
 */

if (!defined('APP_INIT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

$profile = getProfileData();
$hasCV = !empty($profile['cv_file']) && file_exists(CV_UPLOAD_PATH . $profile['cv_file']);
$isHomePage = basename($_SERVER['SCRIPT_NAME']) === 'index.php';
$navPrefix = $isHomePage ? '' : BASE_URL . 'index.php';
?>
<!-- Header Navigation -->
<nav class="navbar" id="mainNavbar">
    <div class="container navbar-container">
        <a href="<?= e(BASE_URL) ?>" class="navbar-brand" aria-label="Home">
            <?= e($profile['name'] ?? 'Portfolio') ?><span>.</span>
        </a>

        <!-- Desktop Menu Links -->
        <ul class="nav-menu">
            <li><a href="<?= $isHomePage ? '#hero' : BASE_URL . 'index.php#hero' ?>" class="nav-link active">Home</a></li>
            <li><a href="<?= $isHomePage ? '#about' : BASE_URL . 'index.php#about' ?>" class="nav-link">About</a></li>
            <li><a href="<?= $isHomePage ? '#portfolio' : BASE_URL . 'index.php#portfolio' ?>" class="nav-link">Portfolio</a></li>
            <li><a href="<?= $isHomePage ? '#skills' : BASE_URL . 'index.php#skills' ?>" class="nav-link">Skills</a></li>
            <li><a href="<?= $isHomePage ? '#experience' : BASE_URL . 'index.php#experience' ?>" class="nav-link">Experience</a></li>
            <li><a href="<?= $isHomePage ? '#contact' : BASE_URL . 'index.php#contact' ?>" class="nav-link">Contact</a></li>
        </ul>

        <!-- Navbar Actions (Download CV & Mobile Hamburger) -->
        <div class="navbar-actions">
            <?php if ($hasCV): ?>
                <a href="<?= e(BASE_URL) ?>download-cv.php" class="btn btn-primary btn-sm btn-download-cv">
                    <i class="fa-solid fa-arrow-down-to-bracket"></i> Download CV
                </a>
            <?php endif; ?>
            <button class="hamburger-btn" aria-label="Toggle Navigation Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
    </div>
</nav>

<!-- Mobile Navigation Drawer -->
<div class="mobile-nav-overlay"></div>
<div class="mobile-nav-drawer">
    <div>
        <div class="mobile-nav-header">
            <span class="navbar-brand"><?= e($profile['name'] ?? 'Portfolio') ?><span>.</span></span>
            <button class="mobile-nav-close" aria-label="Close Menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <ul class="mobile-nav-links">
            <li><a href="<?= $isHomePage ? '#hero' : BASE_URL . 'index.php#hero' ?>" class="mobile-nav-link">Home</a></li>
            <li><a href="<?= $isHomePage ? '#about' : BASE_URL . 'index.php#about' ?>" class="mobile-nav-link">About</a></li>
            <li><a href="<?= $isHomePage ? '#portfolio' : BASE_URL . 'index.php#portfolio' ?>" class="mobile-nav-link">Portfolio</a></li>
            <li><a href="<?= $isHomePage ? '#skills' : BASE_URL . 'index.php#skills' ?>" class="mobile-nav-link">Skills</a></li>
            <li><a href="<?= $isHomePage ? '#experience' : BASE_URL . 'index.php#experience' ?>" class="mobile-nav-link">Experience</a></li>
            <li><a href="<?= $isHomePage ? '#contact' : BASE_URL . 'index.php#contact' ?>" class="mobile-nav-link">Contact</a></li>
        </ul>
    </div>
    <div>
        <?php if ($hasCV): ?>
            <a href="<?= e(BASE_URL) ?>download-cv.php" class="btn btn-primary" style="width: 100%;">
                <i class="fa-solid fa-arrow-down-to-bracket"></i> Download CV
            </a>
        <?php endif; ?>
    </div>
</div>
