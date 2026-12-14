<?php
/**
 * Administrator Logout Handler
 */

require_once dirname(__DIR__) . '/config/config.php';

logout();
flash('success', 'Anda telah berhasil keluar dari akun administrator.', 'info');
header('Location: ' . BASE_URL . 'admin/login.php');
exit;
