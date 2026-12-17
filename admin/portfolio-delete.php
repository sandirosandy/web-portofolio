<?php
/**
 * Delete Portfolio Project Handler
 */

require_once dirname(__DIR__) . '/config/config.php';

requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/portfolio.php');
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        flash('error', 'ID project tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/portfolio.php');
        exit;
    }

    $db = getDB();

    try {
        $db->beginTransaction();

        // 1. Fetch project info to clean files
        $stmt = $db->prepare("SELECT title, thumbnail, video_file FROM portfolio WHERE id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();

        if (!$project) {
            flash('error', 'Project tidak ditemukan.', 'danger');
            header('Location: ' . BASE_URL . 'admin/portfolio.php');
            exit;
        }

        // Delete thumbnail file if not a default seed file
        if (!empty($project['thumbnail']) && strpos($project['thumbnail'], 'thumb-') === false) {
            $thumbPath = PORTFOLIO_UPLOAD_PATH . $project['thumbnail'];
            if (file_exists($thumbPath)) {
                @unlink($thumbPath);
            }
        }

        // Delete uploaded video file if present
        if (!empty($project['video_file'])) {
            $videoPath = PORTFOLIO_UPLOAD_PATH . basename($project['video_file']);
            if (file_exists($videoPath)) {
                @unlink($videoPath);
            }
        }

        // 2. Fetch and delete gallery images
        $imgStmt = $db->prepare("SELECT image FROM portfolio_images WHERE portfolio_id = ?");
        $imgStmt->execute([$id]);
        $galleryImages = $imgStmt->fetchAll();

        foreach ($galleryImages as $g) {
            if (!empty($g['image']) && strpos($g['image'], 'thumb-') === false) {
                $imgPath = PORTFOLIO_UPLOAD_PATH . $g['image'];
                if (file_exists($imgPath)) {
                    @unlink($imgPath);
                }
            }
        }

        // 3. Delete from database (foreign key cascade removes portfolio_images)
        $delStmt = $db->prepare("DELETE FROM portfolio WHERE id = ?");
        $delStmt->execute([$id]);

        $db->commit();
        flash('success', 'Project "' . $project['title'] . '" beserta semua gambarnya berhasil dihapus.', 'success');
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Delete Portfolio Error: ' . $e->getMessage());
        flash('error', 'Gagal menghapus project: ' . $e->getMessage(), 'danger');
    }
}

header('Location: ' . BASE_URL . 'admin/portfolio.php');
exit;
