<?php
/**
 * Category Management (CRUD with Project Count & Dependency Safety)
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Kelola Kategori';
$db = getDB();
$errors = [];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/categories.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');

    // 1. ADD CATEGORY
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        if (empty($name)) {
            $errors[] = 'Nama kategori wajib diisi.';
        }
        if (empty($slug)) {
            $slug = slugify($name);
        } else {
            $slug = slugify($slug);
        }

        // Check duplicates
        $dupStmt = $db->prepare("SELECT COUNT(*) as count FROM categories WHERE name = ? OR slug = ?");
        $dupStmt->execute([$name, $slug]);
        if ($dupStmt->fetch()['count'] > 0) {
            $errors[] = 'Kategori dengan nama atau slug tersebut sudah ada.';
        }

        if (empty($errors)) {
            $insertStmt = $db->prepare("INSERT INTO categories (name, slug, created_at, updated_at) VALUES (?, ?, datetime('now'), datetime('now'))");
            $insertStmt->execute([$name, $slug]);
            flash('success', 'Kategori baru "' . $name . '" berhasil ditambahkan!', 'success');
            header('Location: ' . BASE_URL . 'admin/categories.php');
            exit;
        }
    }

    // 2. EDIT CATEGORY
    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');

        if ($id <= 0 || empty($name)) {
            $errors[] = 'Data kategori tidak valid.';
        }
        if (empty($slug)) {
            $slug = slugify($name);
        } else {
            $slug = slugify($slug);
        }

        $dupStmt = $db->prepare("SELECT COUNT(*) as count FROM categories WHERE (name = ? OR slug = ?) AND id != ?");
        $dupStmt->execute([$name, $slug, $id]);
        if ($dupStmt->fetch()['count'] > 0) {
            $errors[] = 'Nama atau slug kategori sudah digunakan oleh kategori lain.';
        }

        if (empty($errors)) {
            $updateStmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, updated_at = datetime('now') WHERE id = ?");
            $updateStmt->execute([$name, $slug, $id]);
            flash('success', 'Kategori berhasil diperbarui!', 'success');
            header('Location: ' . BASE_URL . 'admin/categories.php');
            exit;
        }
    }

    // 3. DELETE CATEGORY (WITH SAFETY CONSTRAINT CHECK)
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        // Count portfolio items using this category
        $countStmt = $db->prepare("SELECT COUNT(*) as count FROM portfolio WHERE category_id = ?");
        $countStmt->execute([$id]);
        $projectCount = (int)($countStmt->fetch()['count'] ?? 0);

        if ($projectCount > 0) {
            flash('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $projectCount . ' project portfolio. Silakan ubah kategori project terkait terlebih dahulu.', 'danger');
        } else {
            $delStmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $delStmt->execute([$id]);
            flash('success', 'Kategori berhasil dihapus.', 'success');
        }
        header('Location: ' . BASE_URL . 'admin/categories.php');
        exit;
    }
}

// Fetch all categories with portfolio count
$stmt = $db->query("
    SELECT c.*, COUNT(p.id) as portfolio_count
    FROM categories c
    LEFT JOIN portfolio p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.id ASC
");
$categories = $stmt->fetchAll();

// Check if editing a specific category
$editCategory = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($categories as $c) {
        if ($c['id'] == $editId) {
            $editCategory = $c;
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Kategori Portfolio</h1>
        <p class="page-subtitle">Kategori dinamis digunakan untuk mengelompokkan karya dan filter di frontend.</p>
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
    <!-- Form Add / Edit Category -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title"><?= $editCategory ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h2>
            <?php if ($editCategory): ?>
                <a href="<?= e(BASE_URL) ?>admin/categories.php" class="btn-adm btn-adm-secondary btn-adm-sm">Batal</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form action="<?= e(BASE_URL) ?>admin/categories.php" method="POST">
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="<?= $editCategory ? 'edit' : 'add' ?>">
                <?php if ($editCategory): ?>
                    <input type="hidden" name="id" value="<?= $editCategory['id'] ?>">
                <?php endif; ?>

                <div class="form-group-adm">
                    <label for="name" class="form-label-adm">Nama Kategori *</label>
                    <input type="text" id="name" name="name" class="form-input-adm" placeholder="Contoh: Mobile Apps" value="<?= e($editCategory['name'] ?? $_POST['name'] ?? '') ?>" required>
                </div>

                <div class="form-group-adm">
                    <label for="slug" class="form-label-adm">Slug URL</label>
                    <input type="text" id="slug" name="slug" class="form-input-adm" placeholder="mobile-apps" value="<?= e($editCategory['slug'] ?? $_POST['slug'] ?? '') ?>">
                    <span class="form-hint">Otomatis dibuat dari nama kategori jika dikosongkan.</span>
                </div>

                <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; margin-top: 0.5rem;">
                    <i class="fa-solid <?= $editCategory ? 'fa-check' : 'fa-plus' ?>"></i>
                    <?= $editCategory ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Categories List Table -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title">Daftar Kategori (<?= count($categories) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th>Nama Kategori</th>
                        <th>Slug</th>
                        <th>Jumlah Project</th>
                        <th style="width: 100px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>#<?= $cat['id'] ?></td>
                                <td>
                                    <strong><?= e($cat['name']) ?></strong>
                                </td>
                                <td><code><?= e($cat['slug']) ?></code></td>
                                <td>
                                    <span class="badge <?= $cat['portfolio_count'] > 0 ? 'badge-blue' : 'badge-gray' ?>">
                                        <?= $cat['portfolio_count'] ?> Project
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.35rem;">
                                        <a href="<?= e(BASE_URL) ?>admin/categories.php?edit=<?= $cat['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <?php if ($cat['portfolio_count'] > 0): ?>
                                            <button type="button" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" style="opacity: 0.5; cursor: not-allowed;" title="Tidak dapat dihapus karena masih digunakan oleh <?= $cat['portfolio_count'] ?> project">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <form action="<?= e(BASE_URL) ?>admin/categories.php" method="POST" class="delete-confirm-form" data-confirm-msg="Apakah Anda yakin ingin menghapus kategori '<?= e($cat['name']) ?>'?">
                                                <?php csrfField(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                                <button type="submit" class="btn-adm btn-adm-danger btn-adm-icon btn-adm-sm" title="Hapus">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--admin-text-muted); padding: 2rem;">
                                Belum ada kategori yang dibuat.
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
