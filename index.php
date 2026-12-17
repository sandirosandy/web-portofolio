<?php
/**
 * Homepage - Minimalist Personal Portfolio
 */

require_once __DIR__ . '/config/config.php';

$db = getDB();
$profile = getProfileData();
$socials = getSocialLinks();

// Fetch Categories for Filter
$catStmt = $db->query("SELECT * FROM categories ORDER BY id ASC");
$categories = $catStmt->fetchAll();

// Fetch Featured / Selected Portfolio Items
$portfolioStmt = $db->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM portfolio p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.is_featured DESC, p.sort_order ASC, p.id DESC
    LIMIT 6
");
$portfolios = $portfolioStmt->fetchAll();

// Fetch Skills grouped by Category
$skillStmt = $db->query("SELECT * FROM skills ORDER BY category ASC, sort_order ASC, id ASC");
$skillsRaw = $skillStmt->fetchAll();
$skillsGrouped = [];
foreach ($skillsRaw as $s) {
    $skillsGrouped[$s['category']][] = $s;
}

// Fetch Experience & Education Timeline
$expStmt = $db->query("SELECT * FROM experiences ORDER BY sort_order ASC, id ASC");
$experiences = $expStmt->fetchAll();

// Page metadata
$pageTitle = ($profile['name'] ?? 'Portfolio') . ' — ' . ($profile['headline'] ?? 'Personal Portfolio');
$pageDescription = $profile['bio'] ?? 'Personal portfolio showcase';

require_once INCLUDES_PATH . 'header.php';
require_once INCLUDES_PATH . 'navbar.php';
?>

<!-- 1. HERO SECTION -->
<section class="section hero-section" id="hero">
    <div class="container">
        <div class="hero-grid">
            <div class="hero-text-col">
                <p class="hero-intro">Hello, I'm</p>
                <h1 class="hero-name"><?= e($profile['name'] ?? 'Your Name') ?></h1>
                <div class="hero-headline"><?= e($profile['headline'] ?? 'Web Developer & Designer') ?></div>
                <p class="hero-bio"><?= e($profile['bio'] ?? '') ?></p>
                
                <div class="btn-group">
                    <a href="#portfolio" class="btn btn-primary">
                        View My Work <i class="fa-solid fa-arrow-down"></i>
                    </a>
                    <a href="#contact" class="btn btn-secondary">
                        Contact Me <i class="fa-regular fa-envelope"></i>
                    </a>
                </div>
            </div>

            <div class="hero-image-wrapper">
                <div class="hero-image-card">
                    <?php if (!empty($profile['profile_image']) && file_exists(PROFILE_UPLOAD_PATH . $profile['profile_image'])): ?>
                        <img src="<?= e(BASE_URL . 'assets/uploads/profile/' . $profile['profile_image']) ?>" alt="<?= e($profile['name'] ?? 'Profile Avatar') ?>">
                    <?php else: ?>
                        <img src="<?= e(BASE_URL . 'assets/uploads/profile/avatar-default.svg') ?>" alt="Default Avatar">
                    <?php endif; ?>
                </div>
                
                <?php if (!empty(getSetting('hero_badge'))): ?>
                    <div class="hero-floating-badge">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?= e(getSetting('hero_badge')) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- 2. ABOUT SECTION -->
<section class="section section-subtle" id="about">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">Get To Know Me</span>
            <h2 class="section-title">About Me</h2>
            <p class="section-subtitle">A brief overview of my background, focus, and core specializations.</p>
        </div>

        <div class="about-grid">
            <div class="about-photo-wrapper">
                <div class="about-photo-card">
                    <?php if (!empty($profile['profile_image']) && file_exists(PROFILE_UPLOAD_PATH . $profile['profile_image'])): ?>
                        <img src="<?= e(BASE_URL . 'assets/uploads/profile/' . $profile['profile_image']) ?>" alt="<?= e($profile['name'] ?? 'About Me') ?>">
                    <?php else: ?>
                        <img src="<?= e(BASE_URL . 'assets/uploads/profile/avatar-default.svg') ?>" alt="About Me">
                    <?php endif; ?>
                </div>
            </div>

            <div class="about-content">
                <h3>Building intuitive, robust, and meaningful digital solutions.</h3>
                <div class="about-text">
                    <?= nl2br(e($profile['about'] ?? $profile['bio'] ?? '')) ?>
                </div>

                <div class="about-details-grid">
                    <div class="detail-item">
                        <span class="detail-label">Name</span>
                        <span class="detail-value"><?= e($profile['name'] ?? '-') ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Role</span>
                        <span class="detail-value"><?= e($profile['headline'] ?? '-') ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Location</span>
                        <span class="detail-value"><?= e($profile['location'] ?? '-') ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email</span>
                        <span class="detail-value"><a href="mailto:<?= e($profile['email'] ?? '') ?>" style="color: var(--accent-blue);"><?= e($profile['email'] ?? '-') ?></a></span>
                    </div>
                </div>

                <div class="btn-group">
                    <?php if (!empty($profile['cv_file']) && file_exists(CV_UPLOAD_PATH . $profile['cv_file'])): ?>
                        <a href="<?= e(BASE_URL) ?>download-cv.php" class="btn btn-primary">
                            <i class="fa-solid fa-file-arrow-down"></i> Download Resume / CV
                        </a>
                    <?php endif; ?>
                    <a href="#contact" class="btn btn-secondary">Let's Discuss a Project</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. SELECTED PORTFOLIO SECTION -->
<section class="section" id="portfolio">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">Selected Works</span>
            <h2 class="section-title">Featured Projects</h2>
            <p class="section-subtitle">Showcase of web applications, design systems, UI/UX explorations, and certifications.</p>
        </div>

        <!-- Dynamic Category Filters -->
        <div class="portfolio-filters">
            <button type="button" class="filter-btn active" data-filter="all">All</button>
            <?php foreach ($categories as $cat): ?>
                <button type="button" class="filter-btn" data-filter="<?= e($cat['slug']) ?>">
                    <?= e($cat['name']) ?>
                </button>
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

            <div style="text-align: center; margin-top: 3.5rem;">
                <a href="<?= e(BASE_URL) ?>portfolio.php" class="btn btn-outline-navy">
                    View All Projects <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa-regular fa-folder-open"></i>
                <p>Belum ada project yang ditampilkan saat ini.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 4. SKILLS SECTION -->
<section class="section section-subtle" id="skills">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">Capabilities</span>
            <h2 class="section-title">Skills & Technologies</h2>
            <p class="section-subtitle">The tools, languages, and frameworks I use to bring digital ideas into reality.</p>
        </div>

        <?php if (!empty($skillsGrouped)): ?>
            <div class="skills-category-group">
                <?php foreach ($skillsGrouped as $catTitle => $skills): ?>
                    <div class="skills-group">
                        <h3 class="skills-group-title">
                            <i class="fa-solid fa-layer-group" style="color: var(--accent-blue); font-size: 1rem;"></i>
                            <?= e($catTitle) ?>
                        </h3>
                        <div class="skills-list">
                            <?php foreach ($skills as $s): ?>
                                <div class="skill-chip">
                                    <span><?= e($s['name']) ?></span>
                                    <?php if (!empty($s['level'])): ?>
                                        <span class="skill-level-badge"><?= e($s['level']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa-solid fa-code"></i>
                <p>Data skills belum ditambahkan.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 5. EXPERIENCE & EDUCATION SECTION -->
<section class="section" id="experience">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">Career & Learning</span>
            <h2 class="section-title">Experience & Education</h2>
            <p class="section-subtitle">My academic trajectory, organizational involvement, and professional milestones.</p>
        </div>

        <?php if (!empty($experiences)): ?>
            <div class="timeline">
                <?php foreach ($experiences as $exp): ?>
                    <div class="timeline-item">
                        <div class="timeline-marker"></div>
                        <div class="timeline-card">
                            <div class="timeline-header">
                                <h3 class="timeline-title"><?= e($exp['title']) ?></h3>
                                <span class="timeline-period"><?= e($exp['start_date']) ?> — <?= e($exp['end_date']) ?></span>
                            </div>
                            <div class="timeline-org">
                                <i class="fa-regular fa-building"></i> <?= e($exp['organization']) ?>
                            </div>
                            <?php if (!empty($exp['description'])): ?>
                                <p class="timeline-desc"><?= nl2br(e($exp['description'])) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa-solid fa-briefcase"></i>
                <p>Data pengalaman & pendidikan belum tersedia.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 6. CONTACT SECTION -->
<section class="section section-subtle" id="contact">
    <div class="container">
        <div class="section-header">
            <span class="section-badge">Get In Touch</span>
            <h2 class="section-title">Let's Work Together</h2>
            <p class="section-subtitle">Interested in collaborating or having a question? Send me a message directly.</p>
        </div>

        <?php renderFlashMessages(); ?>

        <div class="contact-grid">
            <!-- Contact Information -->
            <div class="contact-info-card">
                <div>
                    <h3 style="font-size: 1.35rem; margin-bottom: 0.5rem;">Contact Information</h3>
                    <p style="font-size: 0.95rem;">Feel free to reach out directly via email, phone, or through the contact form.</p>
                </div>

                <?php if (!empty($profile['email'])): ?>
                    <div class="contact-method">
                        <div class="contact-icon-box">
                            <i class="fa-regular fa-envelope"></i>
                        </div>
                        <div class="contact-detail-text">
                            <h4>Email</h4>
                            <a href="mailto:<?= e($profile['email']) ?>"><?= e($profile['email']) ?></a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($profile['phone'])): ?>
                    <div class="contact-method">
                        <div class="contact-icon-box">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div class="contact-detail-text">
                            <h4>Phone / WhatsApp</h4>
                            <a href="tel:<?= e($profile['phone']) ?>"><?= e($profile['phone']) ?></a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($profile['location'])): ?>
                    <div class="contact-method">
                        <div class="contact-icon-box">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div class="contact-detail-text">
                            <h4>Location</h4>
                            <span><?= e($profile['location']) ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($socials)): ?>
                    <div style="margin-top: 1rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color);">
                        <h4 style="font-size: 0.85rem; text-transform: uppercase; color: var(--text-subtle); margin-bottom: 0.75rem;">Connect on Socials</h4>
                        <div class="social-links">
                            <?php foreach ($socials as $soc): ?>
                                <a href="<?= e($soc['url']) ?>" target="_blank" rel="noopener noreferrer" class="social-link-btn" title="<?= e($soc['platform']) ?>">
                                    <i class="<?= e($soc['icon']) ?>"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Contact Form -->
            <div style="background-color: var(--bg-surface); padding: 2.25rem; border-radius: var(--radius-lg); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm);">
                <form action="<?= e(BASE_URL) ?>contact.php" method="POST">
                    <?php csrfField(); ?>
                    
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
                        <i class="fa-regular fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php
require_once INCLUDES_PATH . 'footer.php';
?>
