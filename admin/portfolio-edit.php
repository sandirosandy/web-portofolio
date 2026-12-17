<?php
/**
 * Edit Portfolio Project
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Edit Portfolio';
$db = getDB();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'ID project tidak valid.', 'danger');
    header('Location: ' . BASE_URL . 'admin/portfolio.php');
    exit;
}

// Fetch existing project
$stmt = $db->prepare("SELECT * FROM portfolio WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) {
    flash('error', 'Project portfolio tidak ditemukan.', 'danger');
    header('Location: ' . BASE_URL . 'admin/portfolio.php');
    exit;
}

// Fetch categories
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Fetch gallery images
$galleryStmt = $db->prepare("SELECT * FROM portfolio_images WHERE portfolio_id = ? ORDER BY sort_order ASC, id ASC");
$galleryStmt->execute([$id]);
$galleryImages = $galleryStmt->fetchAll();

$errors = [];

// Handle delete single gallery image action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_gallery_image') {
    if (!validateCsrfToken()) {
        flash('error', 'Token CSRF tidak valid.', 'danger');
    } else {
        $imgId = (int) ($_POST['image_id'] ?? 0);
        $imgFetch = $db->prepare("SELECT image FROM portfolio_images WHERE id = ? AND portfolio_id = ?");
        $imgFetch->execute([$imgId, $id]);
        $imgRow = $imgFetch->fetch();
        if ($imgRow) {
            $filePath = PORTFOLIO_UPLOAD_PATH . $imgRow['image'];
            if (file_exists($filePath) && strpos($imgRow['image'], 'thumb-') === false) {
                @unlink($filePath);
            }
            $delStmt = $db->prepare("DELETE FROM portfolio_images WHERE id = ?");
            $delStmt->execute([$imgId]);
            flash('success', 'Gambar galeri berhasil dihapus.', 'success');
        }
    }
    header('Location: ' . BASE_URL . 'admin/portfolio-edit.php?id=' . $id);
    exit;
}

// Handle update portfolio action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] === 'update_portfolio')) {
    if (isPostMaxSizeExceeded()) {
        $errors[] = 'Total ukuran file yang diunggah melebihi batas maksimal server (' . ini_get('post_max_size') . '). Kurangi jumlah atau ukuran foto dalam sekali unggah.';
    } else {
        if (!validateCsrfToken()) {
            $errors[] = 'Token keamanan CSRF tidak valid.';
        }

        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $shortDescription = trim($_POST['short_description'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $problem = trim($_POST['problem'] ?? '');
        $solution = trim($_POST['solution'] ?? '');
        $features = trim($_POST['features'] ?? '');
        $technologies = trim($_POST['technologies'] ?? '');
        $result = trim($_POST['result'] ?? '');
        $year = trim($_POST['year'] ?? date('Y'));
        $role = trim($_POST['role'] ?? '');
        $demoUrl = trim($_POST['demo_url'] ?? '');
        $githubUrl = trim($_POST['github_url'] ?? '');
        $videoUrl = trim($_POST['video_url'] ?? '');
        $removeVideo = isset($_POST['remove_video']) && $_POST['remove_video'] === '1';
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if (empty($title)) {
            $errors[] = 'Judul project wajib diisi.';
        }

        if (empty($slug)) {
            $slug = slugify($title);
        } else {
            $slug = slugify($slug);
        }

        // Check slug uniqueness excluding current record
        $slugStmt = $db->prepare("SELECT COUNT(*) as count FROM portfolio WHERE slug = ? AND id != ?");
        $slugStmt->execute([$slug, $id]);
        if ($slugStmt->fetch()['count'] > 0) {
            $slug = $slug . '-' . time();
        }

        if ($categoryId <= 0) {
            $errors[] = 'Silakan pilih kategori yang valid.';
        }

        $thumbnailName = $project['thumbnail'];
        if (!empty($_FILES['thumbnail']['name'])) {
            $uploadRes = handleFileUpload($_FILES['thumbnail'], PORTFOLIO_UPLOAD_PATH, ['jpg', 'jpeg', 'png', 'webp', 'svg']);
            if (!$uploadRes['success']) {
                $errors[] = 'Thumbnail: ' . $uploadRes['error'];
            } else {
                // Delete previous thumbnail file if not a default seed file
                if (!empty($thumbnailName) && strpos($thumbnailName, 'thumb-') === false) {
                    $oldPath = PORTFOLIO_UPLOAD_PATH . $thumbnailName;
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $thumbnailName = $uploadRes['filename'];
            }
        }

        $videoRes = handlePortfolioVideoUpload(
            $_FILES['video_file'] ?? null,
            (string) ($project['video_file'] ?? ''),
            $removeVideo
        );
        if ($videoRes['error'] !== null) {
            $errors[] = $videoRes['error'];
        }
        $videoFileName = $videoRes['filename'];

        if ($videoUrl !== '' && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'URL Video harus berupa tautan yang valid (mis. YouTube/Vimeo/MP4).';
        }

        if (empty($errors)) {
            try {
                $db->beginTransaction();

                $updateStmt = $db->prepare("
                    UPDATE portfolio SET
                        category_id = ?,
                        title = ?,
                        slug = ?,
                        short_description = ?,
                        description = ?,
                        problem = ?,
                        solution = ?,
                        features = ?,
                        technologies = ?,
                        result = ?,
                        thumbnail = ?,
                        video_file = ?,
                        video_url = ?,
                        year = ?,
                        role = ?,
                        demo_url = ?,
                        github_url = ?,
                        is_featured = ?,
                        sort_order = ?,
                        updated_at = datetime('now')
                    WHERE id = ?
                ");

                $updateStmt->execute([
                    $categoryId,
                    $title,
                    $slug,
                    $shortDescription,
                    $description,
                    $problem,
                    $solution,
                    $features,
                    $technologies,
                    $result,
                    $thumbnailName,
                    $videoFileName,
                    $videoUrl,
                    $year,
                    $role,
                    $demoUrl,
                    $githubUrl,
                    $isFeatured,
                    $sortOrder,
                    $id
                ]);

                // Handle additional gallery uploads
                if (!empty($_FILES['gallery']['name'][0])) {
                    $galleryErrors = uploadPortfolioGallery($_FILES['gallery'], $db, $id, count($galleryImages));
                    if (!empty($galleryErrors)) {
                        $errors = array_merge($errors, $galleryErrors);
                        $db->rollBack();
                    }
                }

                if (empty($errors)) {
                    $db->commit();
                    flash('success', 'Perubahan project portfolio berhasil disimpan!', 'success');
                    header('Location: ' . BASE_URL . 'admin/portfolio.php');
                    exit;
                }
            } catch (Exception $e) {
                $db->rollBack();
                error_log('Edit Portfolio Error: ' . $e->getMessage());
                $errors[] = 'Gagal menyimpan perubahan: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <a href="<?= e(BASE_URL) ?>admin/portfolio.php" class="btn-adm btn-adm-secondary btn-adm-sm"
            style="margin-bottom: 0.5rem;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Portfolio
        </a>
        <h1 class="page-title">Edit Project: <?= e($project['title']) ?></h1>
        <p class="page-subtitle">Perbarui data, deskripsi studi kasus, dan galeri gambar.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>portfolio-detail.php?slug=<?= urlencode($project['slug']) ?>" target="_blank"
        class="btn-adm btn-adm-secondary">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Pratinjau
    </a>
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

<form action="<?= e(BASE_URL) ?>admin/portfolio-edit.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>
    <input type="hidden" name="action" value="update_portfolio">

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
        <!-- Left Column: Main Project Info -->
        <div>
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Informasi Utama</h2>
                </div>
                <div class="card-body">
                    <div class="form-group-adm">
                        <label for="title" class="form-label-adm">Judul Project *</label>
                        <input type="text" id="title" name="title" class="form-input-adm"
                            value="<?= e($_POST['title'] ?? $project['title']) ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group-adm">
                            <label for="slug" class="form-label-adm">URL Slug (SEO Friendly)</label>
                            <input type="text" id="slug" name="slug" class="form-input-adm"
                                value="<?= e($_POST['slug'] ?? $project['slug']) ?>">
                        </div>
                        <div class="form-group-adm">
                            <label for="category_id" class="form-label-adm">Kategori Project *</label>
                            <select id="category_id" name="category_id" class="form-select-adm" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ((isset($_POST['category_id']) ? $_POST['category_id'] : $project['category_id']) == $cat['id']) ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group-adm">
                        <label for="short_description" class="form-label-adm">Deskripsi Singkat</label>
                        <textarea id="short_description" name="short_description" class="form-textarea-adm"
                            rows="2"><?= e($_POST['short_description'] ?? $project['short_description']) ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="description" class="form-label-adm">Deskripsi Lengkap / Ikhtisar Project</label>
                        <textarea id="description" name="description" class="form-textarea-adm"
                            rows="5"><?= e($_POST['description'] ?? $project['description']) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Case Study Sections -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Studi Kasus & Detail Solusi</h2>
                </div>
                <div class="card-body">
                    <div class="form-group-adm">
                        <label for="problem" class="form-label-adm">Tantangan / Problem</label>
                        <textarea id="problem" name="problem" class="form-textarea-adm"
                            rows="3"><?= e($_POST['problem'] ?? $project['problem']) ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="solution" class="form-label-adm">Solusi yang Diterapkan</label>
                        <textarea id="solution" name="solution" class="form-textarea-adm"
                            rows="3"><?= e($_POST['solution'] ?? $project['solution']) ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="features" class="form-label-adm">Fitur Utama (Baris baru / bullet)</label>
                        <textarea id="features" name="features" class="form-textarea-adm"
                            rows="4"><?= e($_POST['features'] ?? $project['features']) ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="technologies" class="form-label-adm">Teknologi & Tools (Pisahkan dengan
                            koma)</label>
                        <input type="text" id="technologies" name="technologies" class="form-input-adm"
                            value="<?= e($_POST['technologies'] ?? $project['technologies']) ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="result" class="form-label-adm">Hasil & Dampak (Result)</label>
                        <textarea id="result" name="result" class="form-textarea-adm"
                            rows="3"><?= e($_POST['result'] ?? $project['result']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Media & Metadata -->
        <div>
            <!-- Media Uploads -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Cover Thumbnail</h2>
                </div>
                <div class="card-body">
                    <div class="form-group-adm">
                        <label for="thumbnail" class="form-label-adm">Ganti Thumbnail</label>
                        <input type="file" id="thumbnail" name="thumbnail" accept="image/*" class="form-input-adm"
                            data-preview="#thumbPreview">
                        <span class="form-hint">Biarkan kosong jika tidak ingin mengubah thumbnail.</span>
                        <div class="image-preview-box">
                            <?php if (!empty($project['thumbnail']) && file_exists(PORTFOLIO_UPLOAD_PATH . $project['thumbnail'])): ?>
                                <img id="thumbPreview"
                                    src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $project['thumbnail']) ?>"
                                    alt="Thumbnail">
                            <?php else: ?>
                                <img id="thumbPreview"
                                    src="<?= e(BASE_URL . 'assets/uploads/portfolio/thumb-portfolio.svg') ?>" alt="Default">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Existing Gallery Manager -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Galeri Gambar (<?= count($galleryImages) ?>)</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($galleryImages)): ?>
                        <div class="gallery-manage-grid">
                            <?php foreach ($galleryImages as $gImg): ?>
                                <div class="gallery-manage-card">
                                    <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $gImg['image']) ?>" alt="Gallery">
                                    <button type="button" class="gallery-delete-btn js-delete-gallery-item"
                                        data-id="<?= $gImg['id'] ?>" title="Hapus Gambar">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="font-size: 0.85rem; color: var(--admin-text-muted);">Belum ada gambar tambahan dalam
                            galeri.</p>
                    <?php endif; ?>

                    <div class="form-group-adm" style="margin-top: 1.25rem;">
                        <label for="gallery" class="form-label-adm">Tambah Gambar ke Galeri</label>
                        <input type="file" id="gallery" name="gallery[]" accept="image/*" multiple
                            class="form-input-adm">
                        <span class="form-hint">Pilih satu atau beberapa gambar baru. Gambar yang ditambahkan akan
                            tampil di halaman detail project.</span>
                        <!-- Live Preview Grid -->
                        <div id="galleryPreviewGrid" class="gallery-preview-grid"></div>
                        <span class="gallery-preview-count" id="galleryPreviewCount" style="display:none;"></span>
                    </div>
                </div>
            </div>

            <!-- Video Project -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Video Project</h2>
                </div>
                <div class="card-body">
                    <?php
                    $hasExistingVideo = !empty($project['video_file']) && file_exists(PORTFOLIO_UPLOAD_PATH . $project['video_file']);
                    ?>
                    <?php if ($hasExistingVideo): ?>
                        <div class="form-group-adm">
                            <label class="form-label-adm">Video Saat Ini</label>
                            <video controls
                                style="width: 100%; max-height: 220px; border-radius: 8px; background: #0f172a;">
                                <source src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $project['video_file']) ?>">
                            </video>
                            <label
                                style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem; font-size: 0.85rem; color: #dc2626; cursor: pointer;">
                                <input type="checkbox" name="remove_video" value="1">
                                <span>Hapus video yang diunggah ini</span>
                            </label>
                        </div>
                    <?php endif; ?>

                    <div class="form-group-adm">
                        <label for="video_file"
                            class="form-label-adm"><?= $hasExistingVideo ? 'Ganti File Video' : 'Upload Video (Opsional)' ?></label>
                        <input type="file" id="video_file" name="video_file"
                            accept="video/mp4,video/webm,video/ogg,video/quicktime" class="form-input-adm">
                        <span class="form-hint">Format MP4, WEBM, OGG, MOV. Maks 200MB (untuk GitHub Pages disarankan &lt; 100MB, jika lebih besar gunakan URL Video).</span>
                        <video id="videoPreview" controls
                            style="display: none; width: 100%; max-height: 220px; margin-top: 0.75rem; border-radius: 8px; background: #0f172a;"></video>
                    </div>

                    <div class="form-group-adm">
                        <label for="video_url" class="form-label-adm">Atau URL Video (YouTube / Vimeo / Drive /
                            MP4)</label>
                        <input type="url" id="video_url" name="video_url" class="form-input-adm"
                            placeholder="https://www.youtube.com/watch?v=..."
                            value="<?= e($_POST['video_url'] ?? ($project['video_url'] ?? '')) ?>">
                        <span class="form-hint">Jika diisi, video akan otomatis disematkan di halaman detail
                            project.</span>
                    </div>
                </div>
            </div>

            <!-- Metadata & Tautan -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Metadata & Tautan</h2>
                </div>
                <div class="card-body">
                    <div class="form-group-adm">
                        <label for="year" class="form-label-adm">Tahun Pembuatan</label>
                        <input type="text" id="year" name="year" class="form-input-adm"
                            value="<?= e($_POST['year'] ?? $project['year']) ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="role" class="form-label-adm">Peran Anda</label>
                        <input type="text" id="role" name="role" class="form-input-adm"
                            value="<?= e($_POST['role'] ?? $project['role']) ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="demo_url" class="form-label-adm">URL Demo / Website Live</label>
                        <input type="url" id="demo_url" name="demo_url" class="form-input-adm"
                            value="<?= e($_POST['demo_url'] ?? $project['demo_url']) ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="github_url" class="form-label-adm">URL GitHub Repository</label>
                        <input type="url" id="github_url" name="github_url" class="form-input-adm"
                            value="<?= e($_POST['github_url'] ?? $project['github_url']) ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="sort_order" class="form-label-adm">Urutan Tampil (Sort Order)</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-input-adm"
                            value="<?= e($_POST['sort_order'] ?? $project['sort_order']) ?>">
                    </div>

                    <div style="margin-top: 1rem;">
                        <label
                            style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                            <input type="checkbox" name="is_featured" value="1" <?= ((isset($_POST['is_featured']) ? $_POST['is_featured'] : $project['is_featured']) == 1) ? 'checked' : '' ?>>
                            <span>Tandai sebagai <strong>Featured Project</strong></span>
                        </label>
                    </div>

                    <div style="margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--admin-border);">
                        <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; padding: 0.75rem;">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Form terpisah di luar form utama untuk hapus gambar galeri -->
<form id="deleteGalleryImageForm" action="<?= e(BASE_URL) ?>admin/portfolio-edit.php?id=<?= $id ?>" method="POST"
    style="display:none;">
    <?php csrfField(); ?>
    <input type="hidden" name="action" value="delete_gallery_image">
    <input type="hidden" name="image_id" id="deleteGalleryImageId" value="">
</form>

<?php
require_once __DIR__ . '/includes/footer.php';
?>