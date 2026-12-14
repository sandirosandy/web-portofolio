<?php
/**
 * Administrator Login
 */

require_once dirname(__DIR__) . '/config/config.php';

// Redirect if already authenticated
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'admin/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        $error = 'Token keamanan CSRF tidak valid. Silakan coba lagi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($password)) {
            $error = 'Username dan password wajib diisi.';
        } else {
            if (attemptLogin($username, $password)) {
                flash('success', 'Selamat datang kembali di panel administrasi!', 'success');
                header('Location: ' . BASE_URL . 'admin/index.php');
                exit;
            } else {
                $error = 'Username atau password yang Anda masukkan salah.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator — Portfolio CMS</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/admin.css">
</head>
<body class="login-body">
    <div class="login-card">
        <h1 class="login-brand">PORTFOLIO<span style="color: var(--admin-primary);">.CMS</span></h1>
        <p class="login-subtitle">Masuk untuk mengelola portofolio & konten</p>

        <?php if (!empty($error)): ?>
            <div style="background-color: #FEF2F2; color: #DC2626; border: 1px solid #FECACA; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php
        $flashes = flash();
        if (!empty($flashes)) {
            foreach ($flashes as $f) {
                echo '<div style="background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1.25rem;">' . e($f['message']) . '</div>';
            }
        }
        ?>

        <form action="<?= e(BASE_URL) ?>admin/login.php" method="POST">
            <?php csrfField(); ?>

            <div class="form-group-adm">
                <label for="username" class="form-label-adm">Username atau Email</label>
                <input type="text" id="username" name="username" class="form-input-adm" placeholder="admin" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
            </div>

            <div class="form-group-adm">
                <label for="password" class="form-label-adm">Password</label>
                <input type="password" id="password" name="password" class="form-input-adm" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; padding: 0.75rem; font-size: 0.95rem; margin-top: 0.5rem;">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk ke Dashboard
            </button>
        </form>

        <div style="text-align: center; margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--admin-border);">
            <a href="<?= e(BASE_URL) ?>" style="font-size: 0.85rem; color: var(--admin-text-muted); display: inline-flex; align-items: center; gap: 0.35rem;">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Website Utama
            </a>
        </div>
    </div>
</body>
</html>
