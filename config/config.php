<?php
/**
 * ANTI-CORRUPTION REPORTING SYSTEM
 * Configuration File - SECURE THIS FILE (chmod 600)
 */

// =====================================================
// ERROR REPORTING
// =====================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// =====================================================
// DATABASE CONFIGURATION
// =====================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'corruption_reports');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// =====================================================
// SECURITY CONFIGURATION
// =====================================================
// Persistent encryption key stored in a file - never regenerated
$_keyFile = __DIR__ . '/../.encryption_key';
if (!file_exists($_keyFile)) {
    file_put_contents($_keyFile, base64_encode(random_bytes(32)));
    chmod($_keyFile, 0600);
}
define('ENCRYPTION_KEY', trim(file_get_contents($_keyFile)));
define('SESSION_SECRET', bin2hex(random_bytes(32)));
define('CSRF_SALT', bin2hex(random_bytes(16)));

// =====================================================
// FILE UPLOAD CONFIGURATION
// =====================================================
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);
define('ALLOWED_MIME_TYPES', [
    'image/jpeg',
    'image/png',
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
]);

// =====================================================
// ANONYMITY CONFIGURATION
// =====================================================
define('LOG_IP_ADDRESSES', false);
define('LOG_USER_AGENTS', false);

// =====================================================
// SLA CONFIGURATION
// =====================================================
define('SLA_ACKNOWLEDGEMENT_HOURS', 48);
define('SLA_INTERIM_DAYS', 14);
define('SLA_FINAL_DAYS', 30);

// =====================================================
// SYSTEM PATHS
// =====================================================
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost/reporting-system');

// =====================================================
// SESSION CONFIGURATION
// =====================================================
define('SESSION_LIFETIME', 3600);
define('SESSION_NAME', 'ACRS_SESSION');

// =====================================================
// RATE LIMITING
// =====================================================
define('MAX_REPORTS_PER_DAY', 5);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 30);

// =====================================================
// TIMEZONE
// =====================================================
date_default_timezone_set('Africa/Lagos');

// =====================================================
// SESSION SETUP - Check if session already active
// =====================================================
// Only configure and start a session when one is not already active.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.cookie_secure', 0); // Set to 1 after HTTPS is enabled.

    session_name(SESSION_NAME);
    session_start();
}

// Regenerate session ID periodically
if (!isset($_SESSION['last_regeneration'])) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}
?>
