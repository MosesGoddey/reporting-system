<?php
/**
 * Agency Portal Login - EFCC, ICPC, CCB and other oversight agencies
 */
if (session_status() === PHP_SESSION_NONE) session_start();

// If already logged in as agency_user, go to dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'agency_user') {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh and try again.');
        }

        $username = Security::sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            throw new Exception('Please enter both username and password.');
        }

        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE username = ? AND role = 'agency_user' AND is_active = 1",
            [$username]
        );

        if (!$user) {
            throw new Exception('Invalid credentials or account not authorized for agency access.');
        }

        // Check lockout
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            throw new Exception("Account temporarily locked. Try again in {$remaining} minutes.");
        }

        if (!Security::verifyPassword($password, $user['password_hash'])) {
            // Increment login attempts
            $attempts = $user['login_attempts'] + 1;
            $lockUntil = $attempts >= MAX_LOGIN_ATTEMPTS ? date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_MINUTES * 60) : null;
            $db->execute(
                "UPDATE users SET login_attempts = ?, locked_until = ? WHERE id = ?",
                [$attempts, $lockUntil, $user['id']]
            );
            throw new Exception('Invalid credentials.');
        }

        // Successful login
        $db->execute(
            "UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?",
            [$user['id']]
        );

        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['user_role'] = 'agency_user';
        $_SESSION['agency_name'] = $user['agency_name'];

        header('Location: index.php');
        exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Agency Portal Login – Anti-Corruption Reporting System</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
<style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-900 to-green-700 flex items-center justify-center p-4">

<div class="w-full max-w-md">
    <!-- Logo / Header -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-full mb-4 shadow-lg">
            <span style="font-size:2rem;">🏛️</span>
        </div>
        <h1 class="text-2xl font-bold text-white font-['Poppins']">Agency Portal</h1>
        <p class="text-green-200 text-sm mt-1">EFCC · ICPC · CCB · Oversight Bodies</p>
    </div>

    <!-- Login Card -->
    <div class="bg-white rounded-2xl shadow-2xl p-8">
        <h2 class="text-xl font-semibold text-gray-800 mb-6">Agency Sign In</h2>

        <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded mb-5 text-sm text-red-700">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Agency Username</label>
                <input type="text" name="username" required
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                       placeholder="e.g. efcc_user"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none text-sm">
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" required
                       placeholder="Enter agency password"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none text-sm">
            </div>

            <button type="submit"
                    class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-3 rounded-lg transition-colors">
                Sign In to Agency Portal
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-gray-200">
            <p class="text-xs text-gray-500 text-center">
                Authorised agency representatives only.<br>
                Contact system admin if you need access credentials.
            </p>
        </div>
    </div>

    <div class="text-center mt-6">
        <a href="../public/index.php" class="text-green-200 hover:text-white text-sm">← Back to Public Portal</a>
        <span class="text-green-400 mx-2">|</span>
        <a href="../admin/login.php" class="text-green-200 hover:text-white text-sm">Staff Login</a>
    </div>
</div>

</body>
</html>
