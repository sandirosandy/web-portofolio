<?php
/**
 * Skills Management (CRUD)
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Kelola Skills';
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/skills.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');

    // 1. ADD SKILL
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? 'Development');
        $level = trim($_POST['level'] ?? 'Intermediate');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (empty($name)) {
            $errors[] = 'Nama keahlian / skill wajib diisi.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO skills (name, category, level, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, datetime('now'), datetime('now'))");
            $stmt->execute([$name, $category, $level, $sortOrder]);
            flash('success', 'Skill "' . $name . '" berhasil ditambahkan!', 'success');
            header('Location: ' . BASE_URL . 'admin/skills.php');
            exit;
        }
    }

    // 2. EDIT SKILL
    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? 'Development');
        $level = trim($_POST['level'] ?? 'Intermediate');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if ($id <= 0 || empty($name)) {
            $errors[] = 'Data skill tidak valid.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE skills SET name = ?, category = ?, level = ?, sort_order = ?, updated_at = datetime('now') WHERE id = ?");
            $stmt->execute([$name, $category, $level, $sortOrder, $id]);
            flash('success', 'Skill berhasil diperbarui!', 'success');
            header('Location: ' . BASE_URL . 'admin/skills.php');
            exit;
        }
    }

    // 3. DELETE SKILL
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM skills WHERE id = ?");
            $stmt->execute([$id]);
            flash('success', 'Skill berhasil dihapus.', 'success');
        }
        header('Location: ' . BASE_URL . 'admin/skills.php');
        exit;
    }
}

// Fetch all skills
$stmt = $db->query("SELECT * FROM skills ORDER BY category ASC, sort_order ASC, id ASC");
$skills = $stmt->fetchAll();

// Check if edit mode
$editSkill = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($skills as $s) {
        if ($s['id'] == $editId) {
            $editSkill = $s;
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Keahlian & Skills</h1>
        <p class="page-subtitle">Daftar teknologi, alat desain, bahasa pemrograman, dan kemampuan teknis.</p>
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
    <!-- Form Add / Edit Skill -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title"><?= $editSkill ? 'Edit Skill' : 'Tambah Skill Baru' ?></h2>
            <?php if ($editSkill): ?>
                <a href="<?= e(BASE_URL) ?>admin/skills.php" class="btn-adm btn-adm-secondary btn-adm-sm">Batal</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form action="<?= e(BASE_URL) ?>admin/skills.php" method="POST">
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="<?= $editSkill ? 'edit' : 'add' ?>">
                <?php if ($editSkill): ?>
                    <input type="hidden" name="id" value="<?= $editSkill['id'] ?>">
                <?php endif; ?>

                <div class="form-group-adm">
                    <label for="name" class="form-label-adm">Nama Skill / Tools *</label>
                    <input type="text" id="name" name="name" class="form-input-adm" placeholder="Contoh: PHP, Figma, SQLite" value="<?= e($editSkill['name'] ?? $_POST['name'] ?? '') ?>" required>
                </div>

                <div class="form-group-adm">
                    <label for="category" class="form-label-adm">Kategori Kelompok *</label>
                    <input type="text" id="category" name="category" list="category-suggestions" class="form-input-adm" placeholder="Frontend / Backend / UI/UX / Tools" value="<?= e($editSkill['category'] ?? $_POST['category'] ?? 'Frontend') ?>" required>
                    <datalist id="category-suggestions">
                        <option value="Frontend">
                        <option value="Backend & Logic">
                        <option value="UI/UX & Design">
                        <option value="Tools & Workflow">
                    </datalist>
                </div>

                <div class="form-row">
                    <div class="form-group-adm">
                        <label for="level" class="form-label-adm">Tingkat Kemahiran</label>
                        <select id="level" name="level" class="form-select-adm">
                            <?php 
                            $levels = ['Beginner', 'Intermediate', 'Advanced', 'Expert'];
                            $currentLevel = $editSkill['level'] ?? $_POST['level'] ?? 'Advanced';
                            foreach ($levels as $lvl):
                            ?>
                                <option value="<?= $lvl ?>" <?= $currentLevel === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group-adm">
                        <label for="sort_order" class="form-label-adm">Urutan (Sort Order)</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-input-adm" value="<?= e($editSkill['sort_order'] ?? $_POST['sort_order'] ?? '0') ?>">
                    </div>
                </div>

                <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; margin-top: 0.5rem;">
                    <i class="fa-solid <?= $editSkill ? 'fa-check' : 'fa-plus' ?>"></i>
                    <?= $editSkill ? 'Simpan Perubahan' : 'Tambah Skill' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Skills Table -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title">Daftar Keahlian (<?= count($skills) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Nama Skill</th>
                        <th>Kategori</th>
                        <th>Level</th>
                        <th>Urutan</th>
                        <th style="width: 90px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($skills)): ?>
                        <?php foreach ($skills as $s): ?>
                            <tr>
                                <td>
                                    <strong><?= e($s['name']) ?></strong>
                                </td>
                                <td><span class="badge badge-gray"><?= e($s['category']) ?></span></td>
                                <td><span class="badge badge-blue"><?= e($s['level']) ?></span></td>
                                <td><?= $s['sort_order'] ?></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.35rem;">
                                        <a href="<?= e(BASE_URL) ?>admin/skills.php?edit=<?= $s['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <form action="<?= e(BASE_URL) ?>admin/skills.php" method="POST" class="delete-confirm-form" data-confirm-msg="Hapus skill '<?= e($s['name']) ?>'?">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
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
                            <td colspan="5" style="text-align: center; color: var(--admin-text-muted); padding: 2rem;">
                                Belum ada data skills.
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
