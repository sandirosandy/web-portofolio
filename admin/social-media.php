<?php
/**
 * Social Media Links Management (CRUD)
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Kelola Media Sosial';
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/social-media.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');

    // 1. ADD
    if ($action === 'add') {
        $platform = trim($_POST['platform'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-solid fa-link');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (empty($platform) || empty($url)) {
            $errors[] = 'Nama platform dan tautan URL wajib diisi.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO social_links (platform, username, url, icon, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, datetime('now'), datetime('now'))");
            $stmt->execute([$platform, $username, $url, $icon, $sortOrder]);
            flash('success', 'Tautan media sosial berhasil ditambahkan!', 'success');
            header('Location: ' . BASE_URL . 'admin/social-media.php');
            exit;
        }
    }

    // 2. EDIT
    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $platform = trim($_POST['platform'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-solid fa-link');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if ($id <= 0 || empty($platform) || empty($url)) {
            $errors[] = 'Data media sosial tidak valid.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE social_links SET platform = ?, username = ?, url = ?, icon = ?, sort_order = ?, updated_at = datetime('now') WHERE id = ?");
            $stmt->execute([$platform, $username, $url, $icon, $sortOrder, $id]);
            flash('success', 'Tautan media sosial berhasil diperbarui!', 'success');
            header('Location: ' . BASE_URL . 'admin/social-media.php');
            exit;
        }
    }

    // 3. DELETE
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM social_links WHERE id = ?");
            $stmt->execute([$id]);
            flash('success', 'Tautan media sosial berhasil dihapus.', 'success');
        }
        header('Location: ' . BASE_URL . 'admin/social-media.php');
        exit;
    }
}

// Fetch all social links
$stmt = $db->query("SELECT * FROM social_links ORDER BY sort_order ASC, id ASC");
$socials = $stmt->fetchAll();

// Check if editing
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($socials as $s) {
        if ($s['id'] == $editId) {
            $editItem = $s;
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Media Sosial & Tautan Publik</h1>
        <p class="page-subtitle">Ikon dan link akun ditampilkan pada bagian profil, kontak, dan footer website.</p>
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

<div style="display: grid; grid-template-columns: 1fr 1.8fr; gap: 1.5rem;">
    <!-- Form Add / Edit -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title"><?= $editItem ? 'Edit Media Sosial' : 'Tambah Media Sosial Baru' ?></h2>
            <?php if ($editItem): ?>
                <a href="<?= e(BASE_URL) ?>admin/social-media.php" class="btn-adm btn-adm-secondary btn-adm-sm">Batal</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form action="<?= e(BASE_URL) ?>admin/social-media.php" method="POST">
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
                <?php if ($editItem): ?>
                    <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
                <?php endif; ?>

                <div class="form-group-adm">
                    <label for="platform" class="form-label-adm">Platform *</label>
                    <input type="text" id="platform" name="platform" class="form-input-adm" placeholder="GitHub, LinkedIn, Instagram..." value="<?= e($editItem['platform'] ?? $_POST['platform'] ?? '') ?>" required>
                </div>

                <div class="form-group-adm">
                    <label for="username" class="form-label-adm">Username / Handle</label>
                    <input type="text" id="username" name="username" class="form-input-adm" placeholder="@username" value="<?= e($editItem['username'] ?? $_POST['username'] ?? '') ?>">
                </div>

                <div class="form-group-adm">
                    <label for="url" class="form-label-adm">URL Profil Lengkap *</label>
                    <input type="url" id="url" name="url" class="form-input-adm" placeholder="https://github.com/username" value="<?= e($editItem['url'] ?? $_POST['url'] ?? '') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group-adm">
                        <label for="icon" class="form-label-adm">Class Ikon Font Awesome</label>
                        <input type="text" id="icon" name="icon" class="form-input-adm" placeholder="fab fa-github" value="<?= e($editItem['icon'] ?? $_POST['icon'] ?? 'fa-brands fa-github') ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="sort_order" class="form-label-adm">Urutan (Sort Order)</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-input-adm" value="<?= e($editItem['sort_order'] ?? $_POST['sort_order'] ?? '0') ?>">
                    </div>
                </div>

                <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; margin-top: 0.5rem;">
                    <i class="fa-solid <?= $editItem ? 'fa-check' : 'fa-plus' ?>"></i>
                    <?= $editItem ? 'Simpan Perubahan' : 'Tambah Media Sosial' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Socials Table -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title">Daftar Akun Sosial (<?= count($socials) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">Ikon</th>
                        <th>Platform</th>
                        <th>Username</th>
                        <th>Tautan</th>
                        <th>Urutan</th>
                        <th style="width: 90px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($socials)): ?>
                        <?php foreach ($socials as $soc): ?>
                            <tr>
                                <td style="text-align: center; font-size: 1.25rem;">
                                    <i class="<?= e($soc['icon']) ?>"></i>
                                </td>
                                <td><strong><?= e($soc['platform']) ?></strong></td>
                                <td><?= e($soc['username'] ?? '-') ?></td>
                                <td>
                                    <a href="<?= e($soc['url']) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--admin-primary); font-size: 0.8rem;">
                                        <?= e(substr($soc['url'], 0, 25)) ?>... <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                </td>
                                <td><?= $soc['sort_order'] ?></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.35rem;">
                                        <a href="<?= e(BASE_URL) ?>admin/social-media.php?edit=<?= $soc['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <form action="<?= e(BASE_URL) ?>admin/social-media.php" method="POST" class="delete-confirm-form" data-confirm-msg="Hapus link sosial '<?= e($soc['platform']) ?>'?">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $soc['id'] ?>">
                                            <button type="submit" class="btn-adm btn-adm-danger btn-adm-icon btn-adm-sm" title="Hapus">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--admin-text-muted); padding: 2rem;">
                                Belum ada tautan media sosial.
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
