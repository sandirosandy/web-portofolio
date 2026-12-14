<?php
/**
 * Contact Submission Handler
 */

require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!validateCsrfToken()) {
        flash('error', 'Token keamanan CSRF tidak valid atau sudah kedaluwarsa. Silakan coba lagi.', 'danger');
        header('Location: ' . BASE_URL . 'index.php#contact');
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validation
    $errors = [];
    if (empty($name)) {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Alamat email tidak valid.';
    }
    if (empty($subject)) {
        $errors[] = 'Subjek pesan wajib diisi.';
    }
    if (empty($message) || mb_strlen($message) < 10) {
        $errors[] = 'Isi pesan minimal 10 karakter.';
    }

    if (!empty($errors)) {
        flash('error', implode('<br>', $errors), 'danger');
        header('Location: ' . BASE_URL . 'index.php#contact');
        exit;
    }

    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO contact_messages (name, email, subject, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, datetime('now'))");
        $stmt->execute([$name, $email, $subject, $message]);

        flash('success', 'Terima kasih, pesan Anda berhasil dikirim! Saya akan segera menghubungi Anda kembali.', 'success');
    } catch (Exception $e) {
        error_log('Contact Form Error: ' . $e->getMessage());
        flash('error', 'Mohon maaf, terjadi gangguan saat mengirim pesan. Silakan hubungi langsung via email.', 'danger');
    }

    header('Location: ' . BASE_URL . 'index.php#contact');
    exit;
}

// Redirect GET requests
header('Location: ' . BASE_URL . 'index.php#contact');
exit;
