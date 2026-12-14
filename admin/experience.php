<?php
/**
 * Experience & Education Management (CRUD)
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Kelola Pengalaman & Edukasi';
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/experience.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');

    // 1. ADD
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $organization = trim($_POST['organization'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate = trim($_POST['end_date'] ?? '');
        $type = trim($_POST['type'] ?? 'experience');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (empty($title) || empty($organization)) {
            $errors[] = 'Judul posisi / gelar dan nama institusi / organisasi wajib diisi.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO experiences (title, organization, description, start_date, end_date, type, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))");
            $stmt->execute([$title, $organization, $description, $startDate, $endDate, $type, $sortOrder]);
            flash('success', 'Riwayat berhasil ditambahkan!', 'success');
            header('Location: ' . BASE_URL . 'admin/experience.php');
            exit;
        }
    }

    // 2. EDIT
    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $organization = trim($_POST['organization'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate = trim($_POST['end_date'] ?? '');
        $type = trim($_POST['type'] ?? 'experience');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if ($id <= 0 || empty($title) || empty($organization)) {
            $errors[] = 'Data tidak valid.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE experiences SET title = ?, organization = ?, description = ?, start_date = ?, end_date = ?, type = ?, sort_order = ?, updated_at = datetime('now') WHERE id = ?");
            $stmt->execute([$title, $organization, $description, $startDate, $endDate, $type, $sortOrder, $id]);
            flash('success', 'Riwayat berhasil diperbarui!', 'success');
            header('Location: ' . BASE_URL . 'admin/experience.php');
            exit;
        }
    }

    // 3. DELETE
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM experiences WHERE id = ?");
            $stmt->execute([$id]);
            flash('success', 'Data riwayat berhasil dihapus.', 'success');
        }
        header('Location: ' . BASE_URL . 'admin/experience.php');
        exit;
    }
}

// Fetch all experiences
$stmt = $db->query("SELECT * FROM experiences ORDER BY sort_order ASC, id ASC");
$experiences = $stmt->fetchAll();

// Check if editing
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($experiences as $e) {
        if ($e['id'] == $editId) {
            $editItem = $e;
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Pengalaman & Edukasi</h1>
        <p class="page-subtitle">Timeline riwayat karir, pendidikan formal, dan keorganisasian.</p>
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
            <h2 class="card-title"><?= $editItem ? 'Edit Riwayat' : 'Tambah Riwayat Baru' ?></h2>
            <?php if ($editItem): ?>
                <a href="<?= e(BASE_URL) ?>admin/experience.php" class="btn-adm btn-adm-secondary btn-adm-sm">Batal</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form action="<?= e(BASE_URL) ?>admin/experience.php" method="POST">
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
                <?php if ($editItem): ?>
                    <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
                <?php endif; ?>

                <div class="form-group-adm">
                    <label for="title" class="form-label-adm">Posisi / Gelar / Judul *</label>
                    <input type="text" id="title" name="title" class="form-input-adm" placeholder="Contoh: Web Developer atau S1 Komunikasi" value="<?= e($editItem['title'] ?? $_POST['title'] ?? '') ?>" required>
                </div>

                <div class="form-group-adm">
                    <label for="organization" class="form-label-adm">Institusi / Perusahaan / Organisasi *</label>
                    <input type="text" id="organization" name="organization" class="form-input-adm" placeholder="Contoh: Tech Agency / Universitas" value="<?= e($editItem['organization'] ?? $_POST['organization'] ?? '') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group-adm">
                        <label for="start_date" class="form-label-adm">Tahun Mulai</label>
                        <input type="text" id="start_date" name="start_date" class="form-input-adm" placeholder="2023" value="<?= e($editItem['start_date'] ?? $_POST['start_date'] ?? '') ?>">
                    </div>
                    <div class="form-group-adm">
                        <label for="end_date" class="form-label-adm">Tahun Selesai</label>
                        <input type="text" id="end_date" name="end_date" class="form-input-adm" placeholder="Present / 2025" value="<?= e($editItem['end_date'] ?? $_POST['end_date'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group-adm">
                        <label for="type" class="form-label-adm">Tipe Riwayat</label>
                        <select id="type" name="type" class="form-select-adm">
                            <?php 
                            $types = [
                                'experience' => 'Pekerjaan / Proyek',
                                'education' => 'Pendidikan Formal',
                                'organization' => 'Organisasi & Komunitas',
                                'other' => 'Lainnya'
                            ];
                            $currentType = $editItem['type'] ?? $_POST['type'] ?? 'experience';
                            foreach ($types as $key => $label):
                            ?>
                                <option value="<?= $key ?>" <?= $currentType === $key ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group-adm">
                        <label for="sort_order" class="form-label-adm">Urutan (Sort Order)</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-input-adm" value="<?= e($editItem['sort_order'] ?? $_POST['sort_order'] ?? '0') ?>">
                    </div>
                </div>

                <div class="form-group-adm">
                    <label for="description" class="form-label-adm">Deskripsi Tanggung Jawab / Pencapaian</label>
                    <textarea id="description" name="description" class="form-textarea-adm" rows="4" placeholder="Jelaskan peran, kontribusi, atau mata kuliah yang dipelajari..."><?= e($editItem['description'] ?? $_POST['description'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; margin-top: 0.5rem;">
                    <i class="fa-solid <?= $editItem ? 'fa-check' : 'fa-plus' ?>"></i>
                    <?= $editItem ? 'Simpan Perubahan' : 'Tambah Riwayat' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Experiences List Table -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title">Daftar Timeline (<?= count($experiences) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Judul & Institusi</th>
                        <th>Periode</th>
                        <th>Tipe</th>
                        <th>Urutan</th>
                        <th style="width: 90px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($experiences)): ?>
                        <?php foreach ($experiences as $exp): ?>
                            <tr>
                                <td>
                                    <strong><?= e($exp['title']) ?></strong>
                                    <div style="font-size: 0.8rem; color: var(--admin-text-muted);"><?= e($exp['organization']) ?></div>
                                </td>
                                <td><?= e($exp['start_date']) ?> — <?= e($exp['end_date']) ?></td>
                                <td>
                                    <span class="badge <?= $exp['type'] === 'education' ? 'badge-purple' : ($exp['type'] === 'experience' ? 'badge-blue' : 'badge-gray') ?>">
                                        <?= e(ucfirst($exp['type'])) ?>
                                    </span>
                                </td>
                                <td><?= $exp['sort_order'] ?></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.35rem;">
                                        <a href="<?= e(BASE_URL) ?>admin/experience.php?edit=<?= $exp['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <form action="<?= e(BASE_URL) ?>admin/experience.php" method="POST" class="delete-confirm-form" data-confirm-msg="Hapus riwayat '<?= e($exp['title']) ?>'?">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $exp['id'] ?>">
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
                                Belum ada riwayat pengalaman atau pendidikan.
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
