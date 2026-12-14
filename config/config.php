<?php
/**
 * Configuration File
 * Personal Portfolio Website
 */

// Prevent multiple inclusions
if (!defined('APP_INIT')) {
    define('APP_INIT', true);
}

// Display errors for development (can be turned off in production)
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// App Settings & Directory Paths
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('CONFIG_PATH', ROOT_PATH . 'config' . DIRECTORY_SEPARATOR);
define('DATABASE_PATH', ROOT_PATH . 'database' . DIRECTORY_SEPARATOR);
define('INCLUDES_PATH', ROOT_PATH . 'includes' . DIRECTORY_SEPARATOR);
define('ASSETS_PATH', ROOT_PATH . 'assets' . DIRECTORY_SEPARATOR);
define('UPLOADS_PATH', ROOT_PATH . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);

// Upload sub-directories
define('PORTFOLIO_UPLOAD_PATH', UPLOADS_PATH . 'portfolio' . DIRECTORY_SEPARATOR);
define('PROFILE_UPLOAD_PATH', UPLOADS_PATH . 'profile' . DIRECTORY_SEPARATOR);
define('CV_UPLOAD_PATH', UPLOADS_PATH . 'cv' . DIRECTORY_SEPARATOR);

// SQLite Database file path
define('DB_FILE', DATABASE_PATH . 'portfolio.sqlite');

// Determine Base URL dynamically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = rtrim($scriptName, '/');
// Clean up admin or subfolder path from base URL
$basePath = preg_replace('/\/admin.*$/', '', $basePath);
define('BASE_URL', rtrim($protocol . $host . $basePath, '/') . '/');

// Include Database connection
require_once CONFIG_PATH . 'database.php';

// Include Security & Helpers
require_once INCLUDES_PATH . 'csrf.php';
require_once INCLUDES_PATH . 'functions.php';
require_once INCLUDES_PATH . 'auth.php';
