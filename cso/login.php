<?php
/**
 * CSO Portal Login - Civil Society Organizations
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'cso') {
    header('Location: index.php'); exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/Security.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token.');
        }

        $username = Security::sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            throw new Exception('Please enter both username and password.');
        }

        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE username = ? AND role = 'cso' AND is_active = 1",
            [$username]
        );

        if (!$user || !Security::verifyPassword($password, $user['password_hash'])) {
            throw new Exception('Invalid credentials or account not authorized for CSO access.');
        }

        $db->execute("UPDATE users SET last_login = NOW(), login_attempts = 0 WHERE id = ?", [$user['id']]);

        session_regenerate_id(true);
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['username']   = $user['username'];
        $_SESSION['full_name']  = $user['full_name'];
        $_SESSION['user_role']  = 'cso';
        $_SESSION['agency_name'] = $user['agency_name'];

        header('Location: index.php'); exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>CSO Portal Login – Anti-Corruption Reporting System</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-purple-900 to-purple-700 flex items-center justify-center p-4">

<div class="w-full max-w-md">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-full mb-4 shadow-lg">
            <span style="font-size:2rem;">🤝</span>
        </div>
        <h1 class="text-2xl font-bold text-white">CSO Monitoring Portal</h1>
        <p class="text-purple-200 text-sm mt-1">Civil Society Organizations</p>
    </div>

    <div class="bg-white rounded-2xl shadow-2xl p-8">
        <h2 class="text-xl font-semibold text-gray-800 mb-6">Civil Society Sign In</h2>

        <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded mb-5 text-sm text-red-700"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">CSO Username</label>
                <input type="text" name="username" required placeholder="e.g. cso_user"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 outline-none text-sm">
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" required placeholder="Enter your password"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 outline-none text-sm">
            </div>

            <button type="submit" class="w-full bg-purple-700 hover:bg-purple-800 text-white font-semibold py-3 rounded-lg transition">
                Sign In to CSO Portal
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-gray-200 text-xs text-gray-500 text-center">
            Authorised civil society organisations only.<br>
            Contact system admin for access credentials.
        </div>
    </div>

    <div class="text-center mt-6 text-sm">
        <a href="../public/index.php" class="text-purple-200 hover:text-white">← Back to Public Portal</a>
        <span class="text-purple-400 mx-2">|</span>
        <a href="../agency/login.php" class="text-purple-200 hover:text-white">Agency Login</a>
    </div>
</div>
</body>
</html>
