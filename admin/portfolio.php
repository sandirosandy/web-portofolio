<?php
/**
 * Admin Portfolio Listing
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Kelola Portfolio';
$db = getDB();

$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$sql = "
    SELECT p.*, c.name as category_name
    FROM portfolio p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.short_description LIKE ? OR p.technologies LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($categoryFilter)) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY p.is_featured DESC, p.sort_order ASC, p.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$portfolios = $stmt->fetchAll();

// Categories for filter dropdown
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Portfolio</h1>
        <p class="page-subtitle">Daftar semua karya, aplikasi, proyek desain, dan sertifikat.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>admin/portfolio-add.php" class="btn-adm btn-adm-primary">
        <i class="fa-solid fa-plus"></i> Tambah Project Baru
    </a>
</div>

<!-- Filters & Search Toolbar -->
<div class="admin-card" style="margin-bottom: 1.5rem;">
    <div class="card-body" style="padding: 1rem 1.5rem;">
        <form action="<?= e(BASE_URL) ?>admin/portfolio.php" method="GET" style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
            <div style="flex-grow: 1; min-width: 220px;">
                <input type="text" name="search" class="form-input-adm" placeholder="Cari judul, teknologi, atau deskripsi..." value="<?= e($search) ?>">
            </div>
            <div style="width: 200px;">
                <select name="category" class="form-select-adm">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-adm btn-adm-secondary">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <?php if (!empty($search) || !empty($categoryFilter)): ?>
                <a href="<?= e(BASE_URL) ?>admin/portfolio.php" class="btn-adm btn-adm-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Portfolio Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 70px;">Image</th>
                    <th>Judul Project</th>
                    <th>Kategori</th>
                    <th>Tahun</th>
                    <th>Featured</th>
                    <th>Tautan</th>
                    <th style="width: 140px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($portfolios)): ?>
                    <?php foreach ($portfolios as $p): ?>
                        <tr>
                            <td>
                                <?php if (!empty($p['thumbnail']) && file_exists(PORTFOLIO_UPLOAD_PATH . $p['thumbnail'])): ?>
                                    <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/' . $p['thumbnail']) ?>" alt="" class="thumb-preview-sm">
                                <?php else: ?>
                                    <img src="<?= e(BASE_URL . 'assets/uploads/portfolio/thumb-portfolio.svg') ?>" alt="" class="thumb-preview-sm">
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($p['title']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--admin-text-muted);"><?= e($p['slug']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-blue"><?= e($p['category_name'] ?? 'Uncategorized') ?></span>
                            </td>
                            <td><?= e($p['year'] ?? '-') ?></td>
                            <td>
                                <?php if ($p['is_featured']): ?>
                                    <span class="badge badge-amber"><i class="fa-solid fa-star" style="font-size: 0.65rem; margin-right: 0.2rem;"></i> Featured</span>
                                <?php else: ?>
                                    <span class="badge badge-gray">Reguler</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.35rem;">
                                    <?php if (!empty($p['demo_url'])): ?>
                                        <a href="<?= e($p['demo_url']) ?>" target="_blank" class="badge badge-green" title="Demo Link"><i class="fa-solid fa-arrow-up-right-from-square"></i> Demo</a>
                                    <?php endif; ?>
                                    <?php if (!empty($p['github_url'])): ?>
                                        <a href="<?= e($p['github_url']) ?>" target="_blank" class="badge badge-gray" title="GitHub"><i class="fa-brands fa-github"></i> Code</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.35rem;">
                                    <a href="<?= e(BASE_URL) ?>portfolio-detail.php?slug=<?= urlencode($p['slug']) ?>" target="_blank" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Lihat di Web">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <a href="<?= e(BASE_URL) ?>admin/portfolio-edit.php?id=<?= $p['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <form action="<?= e(BASE_URL) ?>admin/portfolio-delete.php" method="POST" class="delete-confirm-form" data-confirm-msg="Apakah Anda yakin ingin menghapus project '<?= e($p['title']) ?>'? Semua gambar terkait juga akan dihapus.">
                                        <?php csrfField(); ?>
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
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
                        <td colspan="7" style="text-align: center; color: var(--admin-text-muted); padding: 3rem;">
                            Tidak ada project yang ditemukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
