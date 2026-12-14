<?php
/**
 * Secure CV Download Endpoint
 */

require_once __DIR__ . '/config/config.php';

$profile = getProfileData();

if (empty($profile['cv_file'])) {
    http_response_code(404);
    die('Berkas CV / Resume belum tersedia untuk diunduh.');
}

$cvFileName = basename($profile['cv_file']);
$cvFilePath = CV_UPLOAD_PATH . $cvFileName;

if (!file_exists($cvFilePath) || !is_readable($cvFilePath)) {
    http_response_code(404);
    die('Berkas CV tidak ditemukan pada server.');
}

// Clean output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Set secure download headers
$cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $profile['name'] ?? 'Resume');
$downloadName = 'CV_' . $cleanName . '.pdf';

header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($cvFilePath));

readfile($cvFilePath);
exit;
