<?php
/**
 * Frontend Header Component
 */

if (!defined('APP_INIT')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

$profile = getProfileData();
$siteTitle = $pageTitle ?? ($profile['name'] ?? 'Portfolio') . ' — ' . ($profile['headline'] ?? 'Personal Portfolio');
$metaDesc = $pageDescription ?? getSetting('meta_description', 'Minimalist Personal Portfolio');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    
    <!-- Primary Meta Tags -->
    <title><?= e($siteTitle) ?></title>
    <meta name="title" content="<?= e($siteTitle) ?>">
    <meta name="description" content="<?= e($metaDesc) ?>">
    <meta name="author" content="<?= e($profile['name'] ?? 'Portfolio') ?>">
    <link rel="canonical" href="<?= e(BASE_URL . ltrim($_SERVER['REQUEST_URI'] ?? '', '/')) ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= e(BASE_URL) ?>">
    <meta property="og:title" content="<?= e($siteTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <?php if (!empty($ogImage)): ?>
        <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php elseif (!empty($profile['profile_image'])): ?>
        <meta property="og:image" content="<?= e(BASE_URL . 'assets/uploads/profile/' . $profile['profile_image']) ?>">
    <?php endif; ?>

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:title" content="<?= e($siteTitle) ?>">
    <meta property="twitter:description" content="<?= e($metaDesc) ?>">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
</head>
<body>
