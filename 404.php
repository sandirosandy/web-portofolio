<?php
/**
 * Custom 404 Not Found Page
 */

require_once __DIR__ . '/config/config.php';

$pageTitle = '404 Page Not Found';
$pageDescription = 'Halaman yang Anda cari tidak ditemukan.';

require_once INCLUDES_PATH . 'header.php';
require_once INCLUDES_PATH . 'navbar.php';
?>

<section class="section" style="min-height: 75vh; display: flex; align-items: center;">
    <div class="container" style="text-align: center;">
        <div style="max-width: 500px; margin: 0 auto;">
            <div style="font-size: 5rem; font-weight: 800; color: var(--accent-navy); line-height: 1; margin-bottom: 1rem;">404</div>
            <h1 style="font-size: 1.75rem; margin-bottom: 1rem;">Halaman Tidak Ditemukan</h1>
            <p style="margin-bottom: 2rem;">Mohon maaf, halaman atau project yang Anda tuju tidak tersedia atau telah dipindahkan.</p>
            <div class="btn-group" style="justify-content: center;">
                <a href="<?= e(BASE_URL) ?>index.php" class="btn btn-primary">
                    <i class="fa-solid fa-house"></i> Kembali ke Beranda
                </a>
                <a href="<?= e(BASE_URL) ?>portfolio.php" class="btn btn-secondary">
                    Lihat Portfolio
                </a>
            </div>
        </div>
    </div>
</section>

<?php
require_once INCLUDES_PATH . 'footer.php';
?>
