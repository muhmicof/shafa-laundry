<?php
/**
 * Shafa Laundry Portal - Configuration Settings
 * Centralized settings for database and application environments.
 */

// 1. Detect if running on localhost environment
$is_localhost = php_sapi_name() === 'cli' 
                || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']) 
                || ($_SERVER['HTTP_HOST'] ?? '') === 'localhost' 
                || strpos(($_SERVER['HTTP_HOST'] ?? ''), '127.0.0.1') !== false;

if ($is_localhost) {
    // Local development settings (XAMPP default)
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'shafa_laundry');
} else {
    // Live web hosting settings (Auto-detect environment variables or fallback to your hosting credentials)
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_USER', getenv('DB_USER') ?: 'GANTI_USER_DATABASE_ANDA');
    define('DB_PASS', getenv('DB_PASSWORD') ?: 'GANTI_PASSWORD_DATABASE_ANDA');
    define('DB_NAME', getenv('DB_NAME') ?: 'GANTI_NAMA_DATABASE_ANDA');
}

// 2. Base URL Auto-detection
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptPath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$scriptPath = ($scriptPath === '/') ? '' : $scriptPath;

define('BASE_URL', $protocol . $domainName . $scriptPath);
?>
