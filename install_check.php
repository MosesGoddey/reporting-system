#!/usr/bin/env php
<?php
/**
 * INSTALLATION VERIFICATION SCRIPT
 * Run after uploading files to verify system configuration
 * 
 * Usage: php install_check.php
 */

echo "\n";
echo "==============================================\n";
echo "ANTI-CORRUPTION SYSTEM - INSTALLATION CHECK\n";
echo "==============================================\n\n";

$errors = [];
$warnings = [];
$success = [];

// Check PHP version
echo "[1/10] Checking PHP version...\n";
if (version_compare(PHP_VERSION, '8.0.0', '>=')) {
    $success[] = "✓ PHP version: " . PHP_VERSION;
} else {
    $errors[] = "✗ PHP 8.0+ required. Current: " . PHP_VERSION;
}

// Check required extensions
echo "[2/10] Checking required PHP extensions...\n";
$required_extensions = ['pdo', 'pdo_mysql', 'openssl', 'fileinfo', 'mbstring', 'session'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        $success[] = "✓ Extension: {$ext}";
    } else {
        $errors[] = "✗ Missing extension: {$ext}";
    }
}

// Check directory structure
echo "[3/10] Checking directory structure...\n";
$required_dirs = [
    __DIR__ . '/config',
    __DIR__ . '/includes',
    __DIR__ . '/public',
    __DIR__ . '/admin',
    __DIR__ . '/agency',
    __DIR__ . '/cron',
    __DIR__ . '/uploads',
    __DIR__ . '/evidence'
];

foreach ($required_dirs as $dir) {
    if (is_dir($dir)) {
        $success[] = "✓ Directory exists: " . basename($dir);
    } else {
        $errors[] = "✗ Missing directory: " . basename($dir);
    }
}

// Check writable directories
echo "[4/10] Checking directory permissions...\n";
$writable_dirs = [
    __DIR__ . '/uploads',
    __DIR__ . '/evidence'
];

foreach ($writable_dirs as $dir) {
    if (is_writable($dir)) {
        $success[] = "✓ Writable: " . basename($dir);
    } else {
        $errors[] = "✗ Not writable: " . basename($dir) . " (chmod 755 required)";
    }
}

// Check config file
echo "[5/10] Checking configuration file...\n";
$config_file = __DIR__ . '/config/config.php';
if (file_exists($config_file)) {
    $success[] = "✓ Config file exists";
    
    // Check if config has been customized
    $config_content = file_get_contents($config_file);
    
    if (strpos($config_content, 'CHANGE_THIS') !== false) {
        $warnings[] = "⚠ Config file contains default values - please customize encryption keys!";
    }
    
    if (strpos($config_content, "define('DEBUG_MODE', true)") !== false) {
        $warnings[] = "⚠ DEBUG_MODE is enabled - disable in production!";
    }
    
    if (strpos($config_content, "define('BASE_URL', 'http://localhost')") !== false) {
        $warnings[] = "⚠ BASE_URL is set to localhost - update for production!";
    }
} else {
    $errors[] = "✗ Config file not found: config/config.php";
}

// Check database schema file
echo "[6/10] Checking database schema...\n";
$schema_file = __DIR__ . '/database_schema.sql';
if (file_exists($schema_file)) {
    $success[] = "✓ Database schema file exists";
} else {
    $errors[] = "✗ Database schema file not found";
}

// Check core class files
echo "[7/10] Checking core class files...\n";
$core_files = [
    'includes/Database.php',
    'includes/Security.php',
    'includes/CredibilityScorer.php',
    'includes/Report.php',
    'includes/User.php'
];

foreach ($core_files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        $success[] = "✓ Core file: {$file}";
    } else {
        $errors[] = "✗ Missing core file: {$file}";
    }
}

// Check public pages
echo "[8/10] Checking public pages...\n";
$public_files = [
    'public/index.php',
    'public/submit_report.php',
    'public/track.php',
    'public/report_confirmation.php'
];

foreach ($public_files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        $success[] = "✓ Public page: {$file}";
    } else {
        $warnings[] = "⚠ Missing public page: {$file}";
    }
}

// Check cron scripts
echo "[9/10] Checking cron scripts...\n";
$cron_files = [
    'cron/escalate_reports.php',
    'cron/detect_patterns.php'
];

foreach ($cron_files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        $success[] = "✓ Cron script: {$file}";
        
        // Check if executable
        if (is_executable(__DIR__ . '/' . $file)) {
            $success[] = "✓ Executable: {$file}";
        } else {
            $warnings[] = "⚠ Not executable: {$file} (chmod 700 recommended)";
        }
    } else {
        $errors[] = "✗ Missing cron script: {$file}";
    }
}

// Check security settings
echo "[10/10] Checking security configuration...\n";
if (ini_get('display_errors') == '0') {
    $success[] = "✓ display_errors is OFF";
} else {
    $warnings[] = "⚠ display_errors is ON - disable in production!";
}

if (ini_get('expose_php') == '0') {
    $success[] = "✓ expose_php is OFF";
} else {
    $warnings[] = "⚠ expose_php is ON - disable for security";
}

// Display results
echo "\n";
echo "==============================================\n";
echo "INSTALLATION CHECK RESULTS\n";
echo "==============================================\n\n";

if (!empty($success)) {
    echo "✓ SUCCESS (" . count($success) . "):\n";
    echo "-------------------\n";
    foreach ($success as $msg) {
        echo $msg . "\n";
    }
    echo "\n";
}

if (!empty($warnings)) {
    echo "⚠ WARNINGS (" . count($warnings) . "):\n";
    echo "-------------------\n";
    foreach ($warnings as $msg) {
        echo $msg . "\n";
    }
    echo "\n";
}

if (!empty($errors)) {
    echo "✗ ERRORS (" . count($errors) . "):\n";
    echo "-------------------\n";
    foreach ($errors as $msg) {
        echo $msg . "\n";
    }
    echo "\n";
    echo "==============================================\n";
    echo "❌ INSTALLATION CHECK FAILED\n";
    echo "Please fix the errors above before proceeding.\n";
    echo "==============================================\n";
    exit(1);
} else {
    echo "==============================================\n";
    echo "✅ INSTALLATION CHECK PASSED\n";
    
    if (!empty($warnings)) {
        echo "\nNote: Please review warnings before going to production.\n";
    }
    
    echo "\nNext steps:\n";
    echo "1. Import database: mysql -u user -p dbname < database_schema.sql\n";
    echo "2. Update config/config.php with your settings\n";
    echo "3. Setup cron jobs (see README.md)\n";
    echo "4. Configure SSL/TLS certificate\n";
    echo "5. Change default admin password\n";
    echo "==============================================\n";
    exit(0);
}
