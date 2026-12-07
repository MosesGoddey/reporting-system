<?php
/**
 * User Model - Authentication
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Security.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Authenticate user
     */
    public function authenticate($username, $password) {
        $sql = "SELECT * FROM users WHERE username = ? AND is_active = 1";
        $user = $this->db->fetchOne($sql, [$username]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Check lockout
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $minutes = ceil((strtotime($user['locked_until']) - time()) / 60);
            return ['success' => false, 'message' => "Account locked. Try again in {$minutes} minutes"];
        }
        
        // Verify password
        if (!Security::verifyPassword($password, $user['password_hash'])) {
            $this->incrementAttempts($user['id']);
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Reset attempts and update login
        $this->resetAttempts($user['id']);
        $this->updateLastLogin($user['id']);
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        logAudit('Logged in');
        
        return ['success' => true, 'role' => $user['role']];
    }
    
    private function incrementAttempts($userId) {
        $sql = "UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?";
        $this->db->execute($sql, [$userId]);
        
        // Check if should lock
        $sql = "SELECT login_attempts FROM users WHERE id = ?";
        $result = $this->db->fetchOne($sql, [$userId]);
        
        if ($result['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $lockUntil = date('Y-m-d H:i:s', strtotime('+' . LOGIN_LOCKOUT_MINUTES . ' minutes'));
            $sql = "UPDATE users SET locked_until = ? WHERE id = ?";
            $this->db->execute($sql, [$lockUntil, $userId]);
        }
    }
    
    private function resetAttempts($userId) {
        $sql = "UPDATE users SET login_attempts = 0, locked_until = NULL WHERE id = ?";
        $this->db->execute($sql, [$userId]);
    }
    
    private function updateLastLogin($userId) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $this->db->execute($sql, [$userId]);
    }
    
    /**
     * Logout
     */
    public static function logout() {
        if (isLoggedIn()) {
            logAudit('Logged out');
        }
        session_destroy();
        redirect('/admin/login.php');
    }
}