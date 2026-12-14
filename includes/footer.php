<?php
/**
 * Frontend Footer Component
 */

if (!defined('APP_INIT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

$profile = getProfileData();
$socials = getSocialLinks();
$tagline = getSetting('footer_tagline', 'Crafting clean, accessible, and high-performance digital experiences.');
$currentYear = date('Y');
?>
    <!-- Footer Section -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">
                <a href="<?= e(BASE_URL) ?>" class="footer-brand">
                    <?= e($profile['name'] ?? 'Portfolio') ?><span style="color: var(--accent-blue);">.</span>
                </a>
                <p class="footer-tagline"><?= e($tagline) ?></p>
                
                <?php if (!empty($socials)): ?>
                    <div class="social-links">
                        <?php foreach ($socials as $soc): ?>
                            <a href="<?= e($soc['url']) ?>" target="_blank" rel="noopener noreferrer" class="social-link-btn" title="<?= e($soc['platform']) ?>" aria-label="<?= e($soc['platform']) ?>">
                                <i class="<?= e($soc['icon']) ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?= e($currentYear) ?> <?= e($profile['name'] ?? 'Portfolio') ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Interactive Scripts -->
    <script src="<?= e(BASE_URL) ?>assets/js/script.js"></script>
</body>
</html>
