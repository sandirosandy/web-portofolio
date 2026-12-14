<?php
/**
 * Profile & Resume Settings
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Profil Saya';
$db = getDB();
$errors = [];

// Fetch current profile
$profile = getProfileData();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        $errors[] = 'Token keamanan CSRF tidak valid.';
    }

    $name = trim($_POST['name'] ?? '');
    $headline = trim($_POST['headline'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $about = trim($_POST['about'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');

    if (empty($name)) {
        $errors[] = 'Nama lengkap wajib diisi.';
    }

    $avatarName = $profile['profile_image'] ?? '';
    // Handle Avatar Upload
    if (!empty($_FILES['profile_image']['name'])) {
        $uploadAvatar = handleFileUpload($_FILES['profile_image'], PROFILE_UPLOAD_PATH, ['jpg', 'jpeg', 'png', 'webp', 'svg']);
        if (!$uploadAvatar['success']) {
            $errors[] = 'Foto Profil: ' . $uploadAvatar['error'];
        } else {
            // Delete old avatar if not default
            if (!empty($avatarName) && strpos($avatarName, 'avatar-default') === false) {
                $oldAvatarPath = PROFILE_UPLOAD_PATH . $avatarName;
                if (file_exists($oldAvatarPath)) {
                    @unlink($oldAvatarPath);
                }
            }
            $avatarName = $uploadAvatar['filename'];
        }
    }

    $cvName = $profile['cv_file'] ?? '';
    // Handle CV PDF Upload
    if (!empty($_FILES['cv_file']['name'])) {
        $uploadCv = handleFileUpload($_FILES['cv_file'], CV_UPLOAD_PATH, ['pdf'], 10485760); // 10MB max
        if (!$uploadCv['success']) {
            $errors[] = 'Berkas CV: ' . $uploadCv['error'];
        } else {
            // Delete old CV if not default sample
            if (!empty($cvName) && strpos($cvName, 'sample-cv') === false) {
                $oldCvPath = CV_UPLOAD_PATH . $cvName;
                if (file_exists($oldCvPath)) {
                    @unlink($oldCvPath);
                }
            }
            $cvName = $uploadCv['filename'];
        }
    }

    if (empty($errors)) {
        if (!empty($profile['id'])) {
            $stmt = $db->prepare("
                UPDATE profile SET
                    name = ?,
                    headline = ?,
                    bio = ?,
                    about = ?,
                    email = ?,
                    phone = ?,
                    location = ?,
                    profile_image = ?,
                    cv_file = ?,
                    updated_at = datetime('now')
                WHERE id = ?
            ");
            $stmt->execute([$name, $headline, $bio, $about, $email, $phone, $location, $avatarName, $cvName, $profile['id']]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO profile (name, headline, bio, about, email, phone, location, profile_image, cv_file, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))
            ");
            $stmt->execute([$name, $headline, $bio, $about, $email, $phone, $location, $avatarName, $cvName]);
        }

        flash('success', 'Data profil pribadi berhasil diperbarui!', 'success');
        header('Location: ' . BASE_URL . 'admin/profile.php');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Profil Saya & Informasi Kontak</h1>
        <p class="page-subtitle">Data ini ditampilkan pada bagian Hero, About Me, Kontak, dan Footer di frontend.</p>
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

<form action="<?= e(BASE_URL) ?>admin/profile.php" method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
        <!-- Left: Basic Bio & Text Info -->
        <div class="admin-card">
            <div class="card-header">
                <h2 class="card-title">Informasi Pribadi & Narasi</h2>
            </div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group-adm">
                        <label for="name" class="form-label-adm">Nama Lengkap *</label>
                        <input type="text" id="name" name="name" class="form-input-adm" value="<?= e($_POST['name'] ?? $profile['name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group-adm">
                        <label for="headline" class="form-label-adm">Headline / Spesialisasi</label>
                        <input type="text" id="headline" name="headline" class="form-input-adm" placeholder="Web Developer & UI/UX Designer" value="<?= e($_POST['headline'] ?? $profile['headline'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group-adm">
                    <label for="bio" class="form-label-adm">Bio Singkat (Ditampilkan di Hero Section)</label>
                    <textarea id="bio" name="bio" class="form-textarea-adm" rows="3"><?= e($_POST['bio'] ?? $profile['bio'] ?? '') ?></textarea>
                </div>

                <div class="form-group-adm">
                    <label for="about" class="form-label-adm">About Me (Ditampilkan di About Section)</label>
                    <textarea id="about" name="about" class="form-textarea-adm" rows="6"><?= e($_POST['about'] ?? $profile['about'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group-adm">
                        <label for="email" class="form-label-adm">Alamat Email Publik</label>
                        <input type="email" id="email" name="email" class="form-input-adm" value="<?= e($_POST['email'] ?? $profile['email'] ?? '') ?>">
                    </div>
                    <div class="form-group-adm">
                        <label for="phone" class="form-label-adm">Nomor Telepon / WhatsApp</label>
                        <input type="text" id="phone" name="phone" class="form-input-adm" value="<?= e($_POST['phone'] ?? $profile['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group-adm">
                    <label for="location" class="form-label-adm">Lokasi Domisili</label>
                    <input type="text" id="location" name="location" class="form-input-adm" placeholder="Bandung, Indonesia" value="<?= e($_POST['location'] ?? $profile['location'] ?? '') ?>">
                </div>

                <button type="submit" class="btn-adm btn-adm-primary" style="margin-top: 1rem;">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Profil
                </button>
            </div>
        </div>

        <!-- Right: Photo Avatar & CV Upload -->
        <div>
            <!-- Avatar Upload -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Foto Profil / Avatar</h2>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; align-items: center; margin-bottom: 1.25rem;">
                        <div style="width: 140px; height: 140px; border-radius: 50%; overflow: hidden; border: 2px solid var(--admin-border); margin-bottom: 1rem; background-color: #F8FAFC;">
                            <?php if (!empty($profile['profile_image']) && file_exists(PROFILE_UPLOAD_PATH . $profile['profile_image'])): ?>
                                <img id="avatarPreview" src="<?= e(BASE_URL . 'assets/uploads/profile/' . $profile['profile_image']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <img id="avatarPreview" src="<?= e(BASE_URL . 'assets/uploads/profile/avatar-default.svg') ?>" alt="Default Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-group-adm">
                        <label for="profile_image" class="form-label-adm">Unggah Foto Baru</label>
                        <input type="file" id="profile_image" name="profile_image" accept="image/*" class="form-input-adm" data-preview="#avatarPreview">
                        <span class="form-hint">Format JPG, PNG, WEBP, atau SVG. Rasio 1:1 disarankan.</span>
                    </div>
                </div>
            </div>

            <!-- CV / Resume Upload -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Berkas CV / Resume (PDF)</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($profile['cv_file']) && file_exists(CV_UPLOAD_PATH . $profile['cv_file'])): ?>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 1rem; background-color: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 8px; margin-bottom: 1.25rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #1E40AF;">
                                <i class="fa-solid fa-file-pdf" style="font-size: 1.25rem; color: #DC2626;"></i>
                                <span><?= e($profile['cv_file']) ?></span>
                            </div>
                            <a href="<?= e(BASE_URL) ?>download-cv.php" class="btn-adm btn-adm-secondary btn-adm-sm" title="Download untuk Cek">
                                <i class="fa-solid fa-download"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin-bottom: 1rem;">
                            Belum ada berkas CV yang diunggah. Tombol "Download CV" di frontend disembunyikan secara otomatis.
                        </p>
                    <?php endif; ?>

                    <div class="form-group-adm">
                        <label for="cv_file" class="form-label-adm">Unggah / Ganti Berkas PDF</label>
                        <input type="file" id="cv_file" name="cv_file" accept=".pdf,application/pdf" class="form-input-adm">
                        <span class="form-hint">Format PDF saja. Maksimal 10MB.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
