<?php
/**
 * Add New Portfolio Project
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Tambah Project Portfolio';
$db = getDB();

$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        // Check slug uniqueness
        $slugStmt = $db->prepare("SELECT COUNT(*) as count FROM portfolio WHERE slug = ?");
        $slugStmt->execute([$slug]);
        if ($slugStmt->fetch()['count'] > 0) {
            $slug = $slug . '-' . time();
        }

        if ($categoryId <= 0) {
            $errors[] = 'Silakan pilih kategori yang valid.';
        }

        // Handle Thumbnail Upload
        $thumbnailName = '';
        if (!empty($_FILES['thumbnail']['name'])) {
            $uploadRes = handleFileUpload($_FILES['thumbnail'], PORTFOLIO_UPLOAD_PATH, ['jpg', 'jpeg', 'png', 'webp', 'svg']);
            if (!$uploadRes['success']) {
                $errors[] = 'Thumbnail: ' . $uploadRes['error'];
            } else {
                $thumbnailName = $uploadRes['filename'];
            }
        }

        // Handle Video Upload
        $videoFileName = '';
        if (!empty($_FILES['video_file']['name'])) {
            $videoRes = handlePortfolioVideoUpload($_FILES['video_file']);
            if ($videoRes['error'] !== null) {
                $errors[] = $videoRes['error'];
            } else {
                $videoFileName = $videoRes['filename'];
            }
        }

        if ($videoUrl !== '' && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'URL Video harus berupa tautan yang valid (mis. YouTube/Vimeo/MP4).';
        }

        if (empty($errors)) {
            try {
                $db->beginTransaction();

                $insertStmt = $db->prepare("
                    INSERT INTO portfolio (
                        category_id, title, slug, short_description, description, problem, solution,
                        features, technologies, result, thumbnail, video_file, video_url, year, role, demo_url, github_url,
                        is_featured, sort_order, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))
                ");

                $insertStmt->execute([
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
                    $sortOrder
                ]);

                $portfolioId = (int) $db->lastInsertId();

                // Handle Multiple Gallery Images
                if (!empty($_FILES['gallery']['name'][0])) {
                    $galleryErrors = uploadPortfolioGallery($_FILES['gallery'], $db, $portfolioId, 0);
                    if (!empty($galleryErrors)) {
                        $errors = array_merge($errors, $galleryErrors);
                        $db->rollBack();
                    }
                }

                if (empty($errors)) {
                    $db->commit();
                    flash('success', 'Project portfolio baru berhasil ditambahkan!', 'success');
                    header('Location: ' . BASE_URL . 'admin/portfolio.php');
                    exit;
                }
            } catch (Exception $e) {
                $db->rollBack();
                error_log('Add Portfolio Error: ' . $e->getMessage());
                $errors[] = 'Gagal menyimpan project: ' . $e->getMessage();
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
        <h1 class="page-title">Tambah Project Baru</h1>
        <p class="page-subtitle">Lengkapi formulir di bawah ini untuk mempublikasikan project baru.</p>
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

<form action="<?= e(BASE_URL) ?>admin/portfolio-add.php" method="POST" enctype="multipart/form-data">
    <?php csrfField(); ?>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
        <!-- Left Column: Main Project Information -->
        <div>
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Informasi Utama</h2>
                </div>
                <div class="card-body">
                    <div class="form-group-adm">
                        <label for="title" class="form-label-adm">Judul Project *</label>
                        <input type="text" id="title" name="title" class="form-input-adm"
                            placeholder="Contoh: NutriCore Health Tracker" value="<?= e($_POST['title'] ?? '') ?>"
                            required>
                    </div>

                    <div class="form-row">
                        <div class="form-group-adm">
                            <label for="slug" class="form-label-adm">URL Slug (SEO Friendly)</label>
                            <input type="text" id="slug" name="slug" class="form-input-adm"
                                placeholder="nutricore-health-tracker" value="<?= e($_POST['slug'] ?? '') ?>">
                            <span class="form-hint">Otomatis dibuat dari judul project.</span>
                        </div>
                        <div class="form-group-adm">
                            <label for="category_id" class="form-label-adm">Kategori Project *</label>
                            <select id="category_id" name="category_id" class="form-select-adm" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group-adm">
                        <label for="short_description" class="form-label-adm">Deskripsi Singkat</label>
                        <textarea id="short_description" name="short_description" class="form-textarea-adm" rows="2"
                            placeholder="Ringkasan 1-2 kalimat untuk kartu portfolio..."><?= e($_POST['short_description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="description" class="form-label-adm">Deskripsi Lengkap / Ikhtisar Project</label>
                        <textarea id="description" name="description" class="form-textarea-adm" rows="5"
                            placeholder="Jelaskan gambaran umum, latar belakang, dan cakupan project..."><?= e($_POST['description'] ?? '') ?></textarea>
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
                        <textarea id="problem" name="problem" class="form-textarea-adm" rows="3"
                            placeholder="Masalah apa yang ingin diselesaikan melalui project ini?"><?= e($_POST['problem'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="solution" class="form-label-adm">Solusi yang Diterapkan</label>
                        <textarea id="solution" name="solution" class="form-textarea-adm" rows="3"
                            placeholder="Bagaimana arsitektur atau desain yang Anda buat memecahkan masalah tersebut?"><?= e($_POST['solution'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="features" class="form-label-adm">Fitur Utama (Gunakan baris baru / bullet)</label>
                        <textarea id="features" name="features" class="form-textarea-adm" rows="4"
                            placeholder="• Fitur A&#10;• Fitur B&#10;• Fitur C"><?= e($_POST['features'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group-adm">
                        <label for="technologies" class="form-label-adm">Teknologi & Tools (Pisahkan dengan
                            koma)</label>
                        <input type="text" id="technologies" name="technologies" class="form-input-adm"
                            placeholder="PHP 8, SQLite, Vanilla JS, Figma, Tailwind CSS"
                            value="<?= e($_POST['technologies'] ?? '') ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="result" class="form-label-adm">Hasil & Dampak (Result)</label>
                        <textarea id="result" name="result" class="form-textarea-adm" rows="3"
                            placeholder="Metrik keberhasilan, feedback pengguna, atau pencapaian project..."><?= e($_POST['result'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Media & Metadata -->
        <div>
            <!-- Media Uploads -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Gambar & Thumbnail</h2>
                </div>
                <div class="card-body">
                    <div class="form-group-adm">
                        <label for="thumbnail" class="form-label-adm">Cover Thumbnail</label>
                        <input type="file" id="thumbnail" name="thumbnail" accept="image/*" class="form-input-adm"
                            data-preview="#thumbPreview">
                        <span class="form-hint">Format JPG, PNG, WEBP. Maks 5MB.</span>
                        <div class="image-preview-box">
                            <img id="thumbPreview" src="" alt="Pratinjau Gambar" style="display: none;">
                        </div>
                    </div>

                    <div class="form-group-adm" style="margin-top: 1.5rem;">
                        <label for="gallery" class="form-label-adm">Galeri Screenshot (Bisa pilih banyak)</label>
                        <input type="file" id="gallery" name="gallery[]" accept="image/*" multiple
                            class="form-input-adm">
                        <span class="form-hint">Tekan Ctrl/Shift untuk memilih beberapa gambar sekaligus. Gambar-gambar
                            ini akan tampil di halaman detail project.</span>
                        <!-- Live Preview Grid -->
                        <div id="galleryPreviewGrid" class="gallery-preview-grid"></div>
                        <span class="gallery-preview-count" id="galleryPreviewCount" style="display:none;"></span>
                    </div>

                    <div class="form-group-adm"
                        style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--admin-border);">
                        <label for="video_file" class="form-label-adm">Upload Video Project (Opsional)</label>
                        <input type="file" id="video_file" name="video_file"
                            accept="video/mp4,video/webm,video/ogg,video/quicktime" class="form-input-adm">
                        <span class="form-hint">Format MP4, WEBM, OGG, MOV. Maks 200MB (untuk GitHub Pages disarankan
                            &lt; 100MB, jika lebih besar gunakan URL Video).</span>
                        <video id="videoPreview" controls
                            style="display: none; width: 100%; max-height: 220px; margin-top: 0.75rem; border-radius: 8px; background: #0f172a;"></video>
                    </div>

                    <div class="form-group-adm">
                        <label for="video_url" class="form-label-adm">Atau URL Video (YouTube / Vimeo / Drive /
                            MP4)</label>
                        <input type="url" id="video_url" name="video_url" class="form-input-adm"
                            placeholder="https://www.youtube.com/watch?v=..."
                            value="<?= e($_POST['video_url'] ?? '') ?>">
                        <span class="form-hint">Cocok untuk video berdurasi panjang atau file besar.</span>
                    </div>
                </div>
            </div>

            <!-- Meta & Links -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Metadata & Tautan</h2>
                </div>
                <div class="card-body">
                    <div class="form-group-adm">
                        <label for="year" class="form-label-adm">Tahun Pembuatan</label>
                        <input type="text" id="year" name="year" class="form-input-adm" placeholder="2026"
                            value="<?= e($_POST['year'] ?? date('Y')) ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="role" class="form-label-adm">Peran Anda</label>
                        <input type="text" id="role" name="role" class="form-input-adm"
                            placeholder="Lead Developer & Designer" value="<?= e($_POST['role'] ?? '') ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="demo_url" class="form-label-adm">URL Demo / Website Live</label>
                        <input type="url" id="demo_url" name="demo_url" class="form-input-adm"
                            placeholder="https://demo.example.com" value="<?= e($_POST['demo_url'] ?? '') ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="github_url" class="form-label-adm">URL GitHub Repository</label>
                        <input type="url" id="github_url" name="github_url" class="form-input-adm"
                            placeholder="https://github.com/username/repo" value="<?= e($_POST['github_url'] ?? '') ?>">
                    </div>

                    <div class="form-group-adm">
                        <label for="sort_order" class="form-label-adm">Urutan Tampil (Sort Order)</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-input-adm"
                            value="<?= e($_POST['sort_order'] ?? '0') ?>">
                    </div>

                    <div style="margin-top: 1rem;">
                        <label
                            style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                            <input type="checkbox" name="is_featured" value="1" <?= isset($_POST['is_featured']) ? 'checked' : '' ?>>
                            <span>Tandai sebagai <strong>Featured Project</strong> (Tampil di Beranda)</span>
                        </label>
                    </div>

                    <div style="margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--admin-border);">
                        <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; padding: 0.75rem;">
                            <i class="fa-solid fa-floppy-disk"></i> Publikasikan Project
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
require_once __DIR__ . '/includes/footer.php';
?>