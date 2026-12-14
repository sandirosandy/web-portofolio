<?php
/**
 * Contact Messages Management
 */

require_once dirname(__DIR__) . '/config/config.php';

$adminPageTitle = 'Pesan Masuk';
$db = getDB();

// Handle POST actions (delete / mark status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid.', 'danger');
        header('Location: ' . BASE_URL . 'admin/messages.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        if ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->execute([$id]);
            flash('success', 'Pesan berhasil dihapus.', 'success');
        } elseif ($action === 'toggle_read') {
            $status = (int)($_POST['status'] ?? 0);
            $newStatus = $status === 1 ? 0 : 1;
            $stmt = $db->prepare("UPDATE contact_messages SET is_read = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);
            flash('success', 'Status pesan diperbarui.', 'success');
        }
    }
    header('Location: ' . BASE_URL . 'admin/messages.php');
    exit;
}

// Fetch all messages
$stmt = $db->query("SELECT * FROM contact_messages ORDER BY is_read ASC, id DESC");
$messages = $stmt->fetchAll();

// Check if viewing a specific message
$viewMessage = null;
if (isset($_GET['view'])) {
    $viewId = (int)$_GET['view'];
    foreach ($messages as $m) {
        if ($m['id'] == $viewId) {
            $viewMessage = $m;
            // Mark as read automatically when opened
            if (!$m['is_read']) {
                $db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")->execute([$viewId]);
                $viewMessage['is_read'] = 1;
            }
            break;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Pesan Masuk (Contact Form)</h1>
        <p class="page-subtitle">Daftar semua pesan dan pertanyaan yang dikirimkan oleh pengunjung melalui form kontak.</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: <?= $viewMessage ? '1.2fr 1fr' : '1fr' ?>; gap: 1.5rem;">
    <!-- Messages Table -->
    <div class="admin-card">
        <div class="card-header">
            <h2 class="card-title">Daftar Pesan (<?= count($messages) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">Status</th>
                        <th>Pengirim</th>
                        <th>Subjek</th>
                        <th>Waktu</th>
                        <th style="width: 110px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($messages)): ?>
                        <?php foreach ($messages as $msg): ?>
                            <tr style="<?= !$msg['is_read'] ? 'background-color: #F8FAFC; font-weight: 600;' : '' ?>">
                                <td>
                                    <?php if ($msg['is_read']): ?>
                                        <span class="badge badge-gray">Dibaca</span>
                                    <?php else: ?>
                                        <span class="badge badge-red">Baru</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?= e($msg['name']) ?></div>
                                    <div style="font-size: 0.75rem; color: var(--admin-text-muted); font-weight: normal;"><?= e($msg['email']) ?></div>
                                </td>
                                <td><?= e($msg['subject']) ?></td>
                                <td style="font-size: 0.8rem; color: var(--admin-text-muted); font-weight: normal;">
                                    <?= formatDate($msg['created_at'], 'd M Y H:i') ?>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.35rem;">
                                        <a href="<?= e(BASE_URL) ?>admin/messages.php?view=<?= $msg['id'] ?>" class="btn-adm btn-adm-secondary btn-adm-icon btn-adm-sm" title="Buka Detail">
                                            <i class="fa-solid fa-envelope-open"></i>
                                        </a>
                                        <form action="<?= e(BASE_URL) ?>admin/messages.php" method="POST" class="delete-confirm-form" data-confirm-msg="Hapus pesan ini dari database?">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $msg['id'] ?>">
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
                            <td colspan="5" style="text-align: center; color: var(--admin-text-muted); padding: 3rem;">
                                Kotak masuk kosong. Belum ada pesan baru.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Message Detail View Pane (If opened) -->
    <?php if ($viewMessage): ?>
        <div class="admin-card">
            <div class="card-header">
                <h2 class="card-title">Detail Pesan</h2>
                <a href="<?= e(BASE_URL) ?>admin/messages.php" class="btn-adm btn-adm-secondary btn-adm-sm">Tutup</a>
            </div>
            <div class="card-body">
                <div style="margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--admin-border);">
                    <div style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;"><?= e($viewMessage['subject']) ?></div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; color: var(--admin-text-muted);">
                        <span>Dari: <strong><?= e($viewMessage['name']) ?></strong> (&lt;<?= e($viewMessage['email']) ?>&gt;)</span>
                        <span><?= formatDate($viewMessage['created_at'], 'd M Y, H:i') ?></span>
                    </div>
                </div>

                <div style="margin-bottom: 2rem;">
                    <div style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: var(--admin-text-subtle); margin-bottom: 0.5rem;">Isi Pesan:</div>
                    <div style="background-color: var(--admin-bg); padding: 1.25rem; border-radius: 8px; border: 1px solid var(--admin-border); white-space: pre-line; line-height: 1.7; font-size: 0.95rem;">
                        <?= e($viewMessage['message']) ?>
                    </div>
                </div>

                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="mailto:<?= e($viewMessage['email']) ?>?subject=Re: <?= urlencode($viewMessage['subject']) ?>" class="btn-adm btn-adm-primary">
                        <i class="fa-solid fa-reply"></i> Balas via Email
                    </a>
                    
                    <form action="<?= e(BASE_URL) ?>admin/messages.php" method="POST">
                        <?php csrfField(); ?>
                        <input type="hidden" name="action" value="toggle_read">
                        <input type="hidden" name="id" value="<?= $viewMessage['id'] ?>">
                        <input type="hidden" name="status" value="<?= $viewMessage['is_read'] ?>">
                        <button type="submit" class="btn-adm btn-adm-secondary">
                            <i class="fa-solid <?= $viewMessage['is_read'] ? 'fa-envelope' : 'fa-envelope-open' ?>"></i>
                            Tandai <?= $viewMessage['is_read'] ? 'Belum Dibaca' : 'Sudah Dibaca' ?>
                        </button>
                    </form>

                    <form action="<?= e(BASE_URL) ?>admin/messages.php" method="POST" class="delete-confirm-form" data-confirm-msg="Hapus pesan ini?">
                        <?php csrfField(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $viewMessage['id'] ?>">
                        <button type="submit" class="btn-adm btn-adm-danger">
                            <i class="fa-solid fa-trash"></i> Hapus Pesan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
