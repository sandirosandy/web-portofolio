<?php
/**
 * Admin Header & Topbar Component
 */

if (!defined('APP_INIT')) {
    require_once dirname(dirname(__DIR__)) . '/config/config.php';
}

requireAuth();

$user = getAuthUser();
$unreadCount = getUnreadMessagesCount();
$profile = getProfileData();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminPageTitle ?? 'Admin Dashboard') ?> — Portfolio CMS</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Admin CSS -->
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
    <!-- Sidebar Included Separately -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">
        <!-- Topbar -->
        <header class="admin-topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle-btn" aria-label="Toggle Sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <a href="<?= e(BASE_URL) ?>" target="_blank" class="btn-adm btn-adm-secondary btn-adm-sm">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Website
                </a>
            </div>

            <div class="topbar-right">
                <a href="<?= e(BASE_URL) ?>admin/messages.php" class="btn-adm btn-adm-secondary btn-adm-sm" style="position: relative;">
                    <i class="fa-regular fa-envelope"></i> Pesan
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge badge-red" style="padding: 0.1rem 0.4rem; font-size: 0.7rem;"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <div class="topbar-user">
                    <div class="topbar-avatar">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <span><?= e($user['name'] ?? 'Admin') ?></span>
                </div>
            </div>
        </header>

        <!-- Admin Main Content Area -->
        <main class="admin-content">
            <?php renderFlashMessages(); ?>
