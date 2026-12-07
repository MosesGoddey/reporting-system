<?php
/**
 * Staff Login Page - NPF Staff Portal
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If staff is already logged in, redirect to staff dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'staff') {
    header('Location: index.php');
    exit;
}



require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/User.php';

$error = null;
$message = null;

// Check for logout message
if (isset($_GET['message']) && $_GET['message'] === 'loggedout') {
    $message = 'You have been successfully logged out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh the page.');
        }
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            throw new Exception('Please enter username and password');
        }
        
        $db = Database::getInstance();
        
        // Get user from database
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE username = ? AND is_active = 1",
            [$username]
        );
        
        if (!$user) {
            throw new Exception('Invalid username or password');
        }
        
        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $minutes = ceil((strtotime($user['locked_until']) - time()) / 60);
            throw new Exception("Account locked. Try again in {$minutes} minutes.");
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $attempts = ($user['login_attempts'] ?? 0) + 1;
            $lockUntil = null;
            
            if ($attempts >= 5) {
                $lockUntil = date('Y-m-d H:i:s', strtotime('+30 minutes'));
                $db->execute(
                    "UPDATE users SET login_attempts = ?, locked_until = ? WHERE id = ?",
                    [$attempts, $lockUntil, $user['id']]
                );
                throw new Exception('Too many failed attempts. Account locked for 30 minutes.');
            } else {
                $db->execute(
                    "UPDATE users SET login_attempts = ? WHERE id = ?",
                    [$attempts, $user['id']]
                );
            }
            throw new Exception('Invalid username or password');
        }
        
        // Reset login attempts and update last login
        $db->execute(
            "UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?",
            [$user['id']]
        );
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Log audit - fix the table name if needed
        try {
            $db->execute(
                "INSERT INTO audit_logs (staff_username, action, created_at) VALUES (?, 'Staff logged in', NOW())",
                [$user['username']]
            );
        } catch (Exception $e) {
            // Audit table might not exist - ignore
        }
        
        // Redirect based on role
        if ($user['role'] === 'staff') {
            header('Location: index.php');
        } else {
            header('Location: ../staff/index.php');
        }
        exit;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Login | NPF Integrity Commission</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
<style>
    * { font-family: 'Inter', sans-serif; }
    body { background: linear-gradient(135deg, #0a2647 0%, #144272 100%); }
</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

<div class="max-w-md w-full">
    <!-- Logo Area -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-2xl mb-4">
            <span class="material-symbols-outlined text-4xl text-yellow-500">local_police</span>
        </div>
        <h1 class="text-2xl font-bold text-white">NPF Staff Portal</h1>
        <p class="text-white/70 text-sm mt-1">Nigeria Police Force - Integrity Commission</p>
    </div>
    
    <!-- Login Card -->
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <div class="p-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-6">Staff Login</h2>
            
            <?php if ($message): ?>
                <div class="mb-4 p-3 bg-green-50 border-l-4 border-green-500 rounded">
                    <p class="text-green-700 text-sm"><?php echo htmlspecialchars($message); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="mb-4 p-3 bg-red-50 border-l-4 border-red-500 rounded">
                    <p class="text-red-700 text-sm"><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                            <span class="material-symbols-outlined text-xl">person</span>
                        </span>
                        <input type="text" name="username" required class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent" placeholder="Enter your username">
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                            <span class="material-symbols-outlined text-xl">lock</span>
                        </span>
                        <input type="password" name="password" required class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent" placeholder="Enter your password">
                    </div>
                </div>
                
                <button type="submit" class="w-full bg-blue-900 hover:bg-blue-800 text-white font-semibold py-3 rounded-xl transition flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">login</span>
                    Login to Portal
                </button>
            </form>
            
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="flex justify-between items-center text-sm">
                    <a href="register.php" class="text-blue-600 hover:underline">Don't have an account? Register</a>
                    <a href="../index.php" class="text-gray-500 hover:text-gray-700">← Back to Home</a>
                </div>
            </div>
        </div>
        
        <div class="bg-gray-50 px-8 py-4 border-t border-gray-200">
            <div class="flex items-center gap-2 text-xs text-gray-500 justify-center">
                <span class="material-symbols-outlined text-sm">shield</span>
                <span>Authorized personnel only. All activities are logged.</span>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <p class="text-center text-white/50 text-xs mt-6">© 2025 NPF Integrity Commission | Securing Justice</p>
</div>

</body>
</html>