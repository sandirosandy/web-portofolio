<?php
/**
 * Admin Dashboard Overview
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Dashboard';
$db = getDB();

// 1. Fetch Metrics Counters
$totalPortfolio = (int)($db->query("SELECT COUNT(*) as count FROM portfolio")->fetch()['count'] ?? 0);
$totalCategories = (int)($db->query("SELECT COUNT(*) as count FROM categories")->fetch()['count'] ?? 0);
$totalSkills = (int)($db->query("SELECT COUNT(*) as count FROM skills")->fetch()['count'] ?? 0);
$unreadMessages = (int)($db->query("SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0")->fetch()['count'] ?? 0);

// 2. Fetch Recent Portfolio Projects
$recentPortfolio = $db->query("
    SELECT p.*, c.name as category_name
    FROM portfolio p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.id DESC
    LIMIT 5
")->fetchAll();

// 3. Fetch Recent Contact Messages
$recentMessages = $db->query("
    SELECT * FROM contact_messages
    ORDER BY id DESC
    LIMIT 5
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Overview</h1>
        <p class="page-subtitle">Selamat datang kembali! Berikut ringkasan status portofolio dan pesan terkini.</p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
        <a href="<?= e(BASE_URL) ?>admin/portfolio-add.php" class="btn-adm btn-adm-primary">
            <i class="fa-solid fa-plus"></i> Tambah Project
        </a>
    </div>
</div>

<!-- Metrics Stat Cards -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h4>Total Portfolio</h4>
            <div class="stat-number"><?= $totalPortfolio ?></div>
        </div>
        <div class="stat-icon blue">
            <i class="fa-solid fa-folder-open"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Kategori</h4>
            <div class="stat-number"><?= $totalCategories ?></div>
        </div>
        <div class="stat-icon purple">
            <i class="fa-solid fa-tags"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Total Skills</h4>
            <div class="stat-number"><?= $totalSkills ?></div>
        </div>
        <div class="stat-icon green">
            <i class="fa-solid fa-code"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Pesan Belum Dibaca</h4>
            <div class="stat-number" style="<?= $unreadMessages > 0 ? 'color: var(--admin-danger);' : '' ?>"><?= $unreadMessages ?></div>
        </div>
        <div class="stat-icon amber">
            <i class="fa-solid fa-envelope"></i>
        </div>
    </div>
</div>

<!-- Two-Column Recent Tables Grid -->
<div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 1.5rem;">
    <!-- Recent Portfolio Projects -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title">Project Terbaru</h2>
            <a href="<?= e(BASE_URL) ?>admin/portfolio.php" class="btn-adm btn-adm-secondary btn-adm-sm">
                Kelola Semua
            </a>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Thumbnail</th>
                        <th>Judul Project</th>
                        <th>Kategori</th>
                        <th>Tahun</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentPortfolio)): ?>
                        <?php foreach ($recentPortfolio as $p): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($p['thumbnail']) && file_exists(PORTFOLIO_UPLOAD_PATH . $p['thumbnail'])): ?>
                                        <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $p['thumbnail']) ?>" alt="" class="thumb-preview-sm">
                                    <?php else: ?>
                                        <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/thumb-portfolio.svg') ?>" alt="" class="thumb-preview-sm">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= e($p['title']) ?></strong>
                                    <?php if ($p['is_featured']): ?>
                                        <span class="badge badge-amber" style="margin-left: 0.35rem;">Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-blue"><?= e($p['category_name'] ?? '-') ?></span></td>
                                <td><?= e($p['year'] ?? '-') ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.35rem;">
                                        <a href="<?= e(BASE_URL) ?>portfolio-detail.php?slug=<?= urlencode($p['slug']) ?>" target="_blank" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Lihat">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                        <a href="<?= e(BASE_URL) ?>admin/portfolio-edit.php?id=<?= $p['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--admin-text-muted); padding: 2rem;">
                                Belum ada project dalam database.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Contact Messages -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title">Pesan Masuk Terbaru</h2>
            <a href="<?= e(BASE_URL) ?>admin/messages.php" class="btn-adm btn-adm-secondary btn-adm-sm">
                Lihat Semua
            </a>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Pengirim</th>
                        <th>Subjek</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentMessages)): ?>
                        <?php foreach ($recentMessages as $m): ?>
                            <tr>
                                <td>
                                    <strong><?= e($m['name']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--admin-text-muted);"><?= e($m['email']) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><?= e($m['subject']) ?></div>
                                    <div style="font-size: 0.75rem; color: var(--admin-text-muted);"><?= formatDate($m['created_at']) ?></div>
                                </td>
                                <td>
                                    <?php if ($m['is_read']): ?>
                                        <span class="badge badge-gray">Dibaca</span>
                                    <?php else: ?>
                                        <span class="badge badge-red">Baru</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= e(BASE_URL) ?>admin/messages.php?view=<?= $m['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-sm">
                                        Buka
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--admin-text-muted); padding: 2rem;">
                                Belum ada pesan masuk.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
