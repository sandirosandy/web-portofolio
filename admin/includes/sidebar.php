<?php
/**
 * Admin Sidebar Navigation Component
 */

if (!defined('APP_INIT')) {
    require_once dirname(dirname(__DIR__)) . '/config/config.php';
}

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$unreadMsgCount = getUnreadMessagesCount();
?>
<aside class="admin-sidebar">
    <div class="sidebar-brand">
        <a href="<?= e(BASE_URL) ?>admin/index.php" style="color: white;">
            PORTFOLIO<span>.CMS</span>
        </a>
    </div>

    <ul class="sidebar-nav">
        <li class="sidebar-heading">Utama</li>
        <li class="sidebar-item <?= $currentScript === 'index.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/index.php">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
        </li>

        <li class="sidebar-heading">Kelola Konten</li>
        <li class="sidebar-item <?= in_array($currentScript, ['portfolio.php', 'portfolio-add.php', 'portfolio-edit.php']) ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/portfolio.php">
                <i class="fa-solid fa-folder-open"></i> Portfolio
            </a>
        </li>
        <li class="sidebar-item <?= $currentScript === 'categories.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/categories.php">
                <i class="fa-solid fa-tags"></i> Kategori
            </a>
        </li>
        <li class="sidebar-item <?= $currentScript === 'skills.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/skills.php">
                <i class="fa-solid fa-code"></i> Skills
            </a>
        </li>
        <li class="sidebar-item <?= $currentScript === 'experience.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/experience.php">
                <i class="fa-solid fa-briefcase"></i> Pengalaman & Edukasi
            </a>
        </li>

        <li class="sidebar-heading">Komunikasi</li>
        <li class="sidebar-item <?= $currentScript === 'messages.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/messages.php">
                <i class="fa-solid fa-envelope"></i> Pesan Masuk
                <?php if ($unreadMsgCount > 0): ?>
                    <span class="badge-unread"><?= $unreadMsgCount ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="sidebar-heading">Pengaturan Akun & Profil</li>
        <li class="sidebar-item <?= $currentScript === 'profile.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/profile.php">
                <i class="fa-solid fa-id-card"></i> Profil Saya
            </a>
        </li>
        <li class="sidebar-item <?= $currentScript === 'social-media.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/social-media.php">
                <i class="fa-solid fa-share-nodes"></i> Media Sosial
            </a>
        </li>
        <li class="sidebar-item <?= $currentScript === 'settings.php' ? 'active' : '' ?>">
            <a href="<?= e(BASE_URL) ?>admin/settings.php">
                <i class="fa-solid fa-gear"></i> Keamanan & Website
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= e(BASE_URL) ?>admin/logout.php" class="btn-adm btn-adm-danger" style="width: 100%; justify-content: center;">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar
        </a>
    </div>
</aside>
