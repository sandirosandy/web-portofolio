<?php
/**
 * Administrator Security & General Site Settings
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Pengaturan Akun & Website';
$db = getDB();
$user = getAuthUser();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/settings.php');
        exit;
    }

    $formType = trim($_POST['form_type'] ?? '');

    // 1. UPDATE ACCOUNT INFO (USERNAME & EMAIL)
    if ($formType === 'account_info') {
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name) || empty($username) || empty($email)) {
            $errors[] = 'Nama, username, dan email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } else {
            // Check uniqueness
            $chkStmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $chkStmt->execute([$username, $email, $user['id']]);
            if ($chkStmt->fetch()['count'] > 0) {
                $errors[] = 'Username atau email sudah digunakan oleh akun lain.';
            } else {
                $updStmt = $db->prepare("UPDATE users SET name = ?, username = ?, email = ?, updated_at = datetime('now') WHERE id = ?");
                $updStmt->execute([$name, $username, $email, $user['id']]);
                $_SESSION['admin_user_name'] = $name;
                $_SESSION['admin_username'] = $username;
                flash('success', 'Informasi akun admin berhasil diperbarui.', 'success');
                header('Location: ' . BASE_URL . 'admin/settings.php');
                exit;
            }
        }
    }

    // 2. CHANGE PASSWORD
    if ($formType === 'change_password') {
        $currentPass = trim($_POST['current_password'] ?? '');
        $newPass = trim($_POST['new_password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');

        // Fetch current password hash
        $pStmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $pStmt->execute([$user['id']]);
        $currHash = $pStmt->fetch()['password'] ?? '';

        if (!password_verify($currentPass, $currHash)) {
            $errors[] = 'Password saat ini yang Anda masukkan salah.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $updPassStmt = $db->prepare("UPDATE users SET password = ?, updated_at = datetime('now') WHERE id = ?");
            $updPassStmt->execute([$newHash, $user['id']]);
            flash('success', 'Password akun admin berhasil diubah. Gunakan password baru untuk login berikutnya.', 'success');
            header('Location: ' . BASE_URL . 'admin/settings.php');
            exit;
        }
    }

    // 3. UPDATE GENERAL SITE SETTINGS
    if ($formType === 'site_settings') {
        $siteTitle = trim($_POST['site_title'] ?? '');
        $metaDescription = trim($_POST['meta_description'] ?? '');
        $footerTagline = trim($_POST['footer_tagline'] ?? '');
        $heroBadge = trim($_POST['hero_badge'] ?? '');

        $settingsToUpdate = [
            'site_title' => $siteTitle,
            'meta_description' => $metaDescription,
            'footer_tagline' => $footerTagline,
            'hero_badge' => $heroBadge
        ];

        $setStmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, datetime('now')) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = datetime('now')");

        foreach ($settingsToUpdate as $key => $val) {
            $setStmt->execute([$key, $val]);
        }

        flash('success', 'Pengaturan umum website berhasil disimpan.', 'success');
        header('Location: ' . BASE_URL . 'admin/settings.php');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Keamanan Akun & Pengaturan Website</h1>
        <p class="page-subtitle">Kelola kredensial login administrator serta konfigurasi metadata global website.</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation alert-icon"></i>
        <div class="alert-text">
            <strong>Terjadi Kesalahan:</strong>
            <ul style="margin-top: 0.25rem; margin-left: 1.25rem;">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
    <!-- Left Column: Account & Password -->
    <div>
        <!-- Account Info Form -->
        <div class="admin-card">
            <div class="card-header">
                <h2 class="card-title">Informasi Akun Administrator</h2>
            </div>
            <div class="card-body">
                <form action="<?= e(BASE_URL) ?>admin/settings.php" method="POST">
                    <?php csrfField(); ?>
                    <input type="hidden" name="form_type" value="account_info">

                    <div class="form-group-adm">
                        <label for="name" class="form-label-adm">Nama Lengkap</label>
                        <input type="text" id="name" name="name" class="form-input-adm" value="<?= e($_POST['name'] ?? $user['name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group-adm">
                        <label for="username" class="form-label-adm">Username Login</label>
                        <input type="text" id="username" name="username" class="form-input-adm" value="<?= e($_POST['username'] ?? $user['username'] ?? '') ?>" required>
                    </div>

                    <div class="form-group-adm">
                        <label for="email" class="form-label-adm">Email Administrator</label>
                        <input type="email" id="email" name="email" class="form-input-adm" value="<?= e($_POST['email'] ?? $user['email'] ?? '') ?>" required>
                    </div>

                    <button type="submit" class="btn-adm btn-adm-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Informasi Akun
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Password Form -->
        <div class="admin-card">
            <div class="card-header">
                <h2 class="card-title">Ganti Password</h2>
            </div>
            <div class="card-body">
                <form action="<?= e(BASE_URL) ?>admin/settings.php" method="POST">
                    <?php csrfField(); ?>
                    <input type="hidden" name="form_type" value="change_password">

                    <div class="form-group-adm">
                        <label for="current_password" class="form-label-adm">Password Saat Ini *</label>
                        <input type="password" id="current_password" name="current_password" class="form-input-adm" placeholder="••••••••" required>
                    </div>

                    <div class="form-group-adm">
                        <label for="new_password" class="form-label-adm">Password Baru *</label>
                        <input type="password" id="new_password" name="new_password" class="form-input-adm" placeholder="Minimal 6 karakter" required>
                    </div>

                    <div class="form-group-adm">
                        <label for="confirm_password" class="form-label-adm">Konfirmasi Password Baru *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input-adm" placeholder="Ketik ulang password baru" required>
                    </div>

                    <button type="submit" class="btn-adm btn-adm-primary">
                        <i class="fa-solid fa-key"></i> Perbarui Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Site Settings -->
    <div>
        <div class="admin-card">
            <div class="card-header">
                <h2 class="card-title">Pengaturan Website & SEO</h2>
            </div>
            <div class="card-body">
                <form action="<?= e(BASE_URL) ?>admin/settings.php" method="POST">
                    <?php csrfField(); ?>
                    <input type="hidden" name="form_type" value="site_settings">

                    <div class="form-group-adm">
                        <label for="site_title" class="form-label-adm">Judul Tab / Default Page Title</label>
                        <input type="text" id="site_title" name="site_title" class="form-input-adm" value="<?= e(getSetting('site_title')) ?>" placeholder="Nama — Portfolio">
                    </div>

                    <div class="form-group-adm">
                        <label for="meta_description" class="form-label-adm">Meta Description (SEO)</label>
                        <textarea id="meta_description" name="meta_description" class="form-textarea-adm" rows="3"><?= e(getSetting('meta_description')) ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="hero_badge" class="form-label-adm">Teks Badge Status di Hero Section</label>
                        <input type="text" id="hero_badge" name="hero_badge" class="form-input-adm" value="<?= e(getSetting('hero_badge')) ?>" placeholder="Available for freelance & collaborations">
                    </div>

                    <div class="form-group-adm">
                        <label for="footer_tagline" class="form-label-adm">Tagline Footer</label>
                        <textarea id="footer_tagline" name="footer_tagline" class="form-textarea-adm" rows="2"><?= e(getSetting('footer_tagline')) ?></textarea>
                    </div>

                    <button type="submit" class="btn-adm btn-adm-primary" style="margin-top: 0.5rem;">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan Website
                    </button>
                </form>
            </div>
        </div>

        <div class="admin-card" style="background-color: #F8FAFC;">
            <div class="card-body" style="font-size: 0.85rem; color: var(--admin-text-muted); line-height: 1.6;">
                <h4 style="color: var(--admin-text); font-size: 0.95rem; margin-bottom: 0.5rem;"><i class="fa-solid fa-circle-info" style="color: var(--admin-primary);"></i> Informasi Database</h4>
                <p>Aplikasi ini berjalan menggunakan <strong>SQLite 3 + PDO</strong> secara mandiri tanpa memerlukan server MySQL atau phpMyAdmin eksternal. Berkas database tersimpan di:</p>
                <code style="display: block; background: #E2E8F0; padding: 0.35rem 0.5rem; border-radius: 4px; margin-top: 0.35rem; color: #0F172A; word-break: break-all;">database/portfolio.sqlite</code>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
