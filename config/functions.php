<?php
/**
 * Helper Functions
 */

require_once __DIR__ . '/config.php';

/**
 * Generate CSRF Token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize Input
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate Unique Report ID
 */
/**
 * Generate Unique Report ID
 * Format: RPT-XXXX-XXXX-XXXX (16 chars including hyphens)
 */
function generateReportID() {
    $prefix = 'RPT';
    // Generate 12 characters (3 groups of 4) = total 16 with hyphens
    $random = strtoupper(bin2hex(random_bytes(6))); // 12 chars
    return $prefix . '-' . substr($random, 0, 4) . '-' . substr($random, 4, 4) . '-' . substr($random, 8, 4);
}
/**
 * Redirect with message
 */
function redirect($url, $message = null, $type = 'success') {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header('Location: ' . BASE_URL . $url);
    exit;
}

/**
 * Display flash message
 */
function displayFlash() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'success';
        $class = $type === 'success' ? 'alert-success' : 'alert-danger';
        echo '<div class="alert ' . $class . '">' . htmlspecialchars($_SESSION['flash_message']) . '</div>';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user has role
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    if (is_array($role)) {
        return in_array($_SESSION['user_role'], $role);
    }
    return $_SESSION['user_role'] === $role;
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('/admin/login.php', 'Please login to access this page', 'danger');
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireLogin();
    if (!hasRole('admin')) {
        redirect('/admin/index.php', 'Access denied', 'danger');
        exit;
    }
}

/**
 * Log audit action
 */
function logAudit($action, $reportId = null) {
    if (!isLoggedIn()) {
        return;
    }
    
    $db = Database::getInstance();
    
    $sql = "INSERT INTO audit_logs (staff_username, action, report_id, created_at) 
            VALUES (?, ?, ?, NOW())";
    
    $db->execute($sql, [
        $_SESSION['username'],
        $action,
        $reportId
    ]);
}

/**
 * Get report status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'Pending' => 'badge-warning',
        'Under_Review' => 'badge-info',
        'Investigation' => 'badge-primary',
        'Awaiting_Agency_Response' => 'badge-secondary',
        'Overdue_Interim' => 'badge-danger',
        'Closed' => 'badge-success',
        'Escalated' => 'badge-danger'
    ];
    
    $class = $badges[$status] ?? 'badge-secondary';
    $text = str_replace('_', ' ', $status);
    
    return '<span class="badge ' . $class . '">' . htmlspecialchars($text) . '</span>';
}

/**
 * Time ago function
 */
function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M d, Y', $time);
    }
}