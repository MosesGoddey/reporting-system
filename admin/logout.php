<?php
/**
 * Admin Logout - Destroy admin session and redirect to admin login
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log the logout action if user was logged in
if (isset($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/../config/config.php';
        require_once __DIR__ . '/../config/database.php';
        
        $db = Database::getInstance();
        $username = $_SESSION['username'] ?? 'Unknown';
        
        // Log audit before destroying session
        $db->execute(
            "INSERT INTO audit_logs (staff_username, action, created_at) VALUES (?, 'Admin logged out', NOW())",
            [$username]
        );
    } catch (Exception $e) {
        // Silent fail - don't break logout if logging fails
    }
}

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Clear any remember me cookie if exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirect to admin login page
header('Location: login.php?message=loggedout');
exit;
?>