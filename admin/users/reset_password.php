<?php
/**
 * Reset User Password
 */


// UNIVERSAL ADMIN CHECK - Copy this to ALL admin sub-pages
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../staff/index.php');
    exit;
}


require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../includes/Security.php';
require_once __DIR__ . '/../../includes/User.php';

requireAdmin();

$userId = (int)($_GET['id'] ?? 0);
if (!$userId) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance();
$user = $db->fetchOne("SELECT id, username, full_name FROM users WHERE id = ?", [$userId]);

if (!$user) {
    header('Location: index.php?error=notfound');
    exit;
}

// Don't allow resetting own password through this page
if ($userId == $_SESSION['user_id']) {
    header('Location: index.php?error=cantselfreset');
    exit;
}

$error = null;
$success = null;
$generatedPassword = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        if (isset($_POST['generate_password'])) {
            // Generate random password: NPF + random chars + !
            $random = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'), 0, 8);
            $generatedPassword = 'NPF' . $random . '!';
            
        } elseif (isset($_POST['set_password'])) {
            $password = $_POST['password'];
            $confirmPassword = $_POST['confirm_password'];
            
            if (strlen($password) < 6) {
                throw new Exception('Password must be at least 6 characters');
            }
            
            if ($password !== $confirmPassword) {
                throw new Exception('Passwords do not match');
            }
            
            $passwordHash = Security::hashPassword($password);
            $db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [$passwordHash, $userId]);
            
            logAudit("Reset password for user ID {$userId}");
            $success = "Password has been reset successfully!";
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Reset Password | ' . $user['username'];
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$userRole = $_SESSION['user_role'] ?? 'staff';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<style>
    body { background: #f9f9f9; font-family: 'Inter', sans-serif; }
    .form-card { background: white; border-radius: 16px; border: 1px solid #e5e7eb; max-width: 500px; margin: 0 auto; }
    .btn-primary { background: #0a2647; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; }
    .btn-warning { background: #f59e0b; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; margin-bottom: 12px; }
    .alert-success { background: #d1fae5; color: #059669; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
    .alert-error { background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
    .generated-password { background: #f3f4f6; padding: 16px; border-radius: 8px; text-align: center; margin: 20px 0; font-family: monospace; font-size: 20px; font-weight: bold; letter-spacing: 1px; border: 1px dashed #0a2647; color: #0a2647; }
</style>
</head>
<body>

<!-- Sidebar Navigation -->
<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="text-2xl font-black text-primary">NPF Integrity</h1>
        </div>
    </div>
    <nav class="flex-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200">📊 Dashboard</a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200">📋 Reports</a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary">👥 Users</a>
    </nav>
    <div class="px-6 mt-auto">
        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
            <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
            <div>
                <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] text-slate-500"><?php echo strtoupper($userRole); ?></p>
            </div>
        </div>
    </div>
</aside>

<!-- Top Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div>
        <h1 class="text-xl font-bold text-primary">Reset Password</h1>
        <p class="text-xs text-slate-500"><?php echo htmlspecialchars($user['username']); ?></p>
    </div>
    <a href="view.php?id=<?php echo $userId; ?>" class="text-slate-500 hover:text-primary">← Back to Profile</a>
</header>

<!-- Main Content -->
<main class="ml-64 pt-20 min-h-screen pb-16">
    <div class="max-w-[500px] mx-auto px-6">
        
        <div class="form-card overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-[#0a2647] to-[#144272]">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-[#f59e0b] text-3xl">key</span>
                    <div>
                        <h1 class="text-xl font-bold text-white">Reset Password</h1>
                        <p class="text-xs text-white/70">For: <?php echo htmlspecialchars($user['full_name']); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <?php if ($success): ?>
                    <div class="alert-success">
                        <span class="material-symbols-outlined">check_circle</span>
                        <?php echo $success; ?>
                    </div>
                    <a href="view.php?id=<?php echo $userId; ?>" class="block w-full text-center py-3 bg-primary text-white rounded-lg font-semibold mt-3">← Back to Profile</a>
                <?php elseif ($generatedPassword): ?>
                    <div class="alert-success">
                        <span class="material-symbols-outlined">check_circle</span>
                        Password generated successfully!
                    </div>
                    <div class="generated-password">
                        <?php echo $generatedPassword; ?>
                    </div>
                    <p class="text-xs text-slate-500 text-center mb-4">Copy this password and share it securely with the user.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="password" value="<?php echo $generatedPassword; ?>">
                        <input type="hidden" name="confirm_password" value="<?php echo $generatedPassword; ?>">
                        <button type="submit" name="set_password" class="btn-primary hover:bg-primary/90">Apply This Password</button>
                    </form>
                    <a href="reset_password.php?id=<?php echo $userId; ?>" class="block text-center text-slate-500 hover:text-slate-700 mt-3 text-sm">Generate Different Password</a>
                    
                <?php else: ?>
                    
                    <?php if ($error): ?>
                        <div class="alert-error">
                            <span class="material-symbols-outlined">error</span>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-4 p-3 bg-slate-50 rounded-lg text-center">
                        <p class="text-sm text-slate-600">Resetting password for: <strong><?php echo htmlspecialchars($user['full_name']); ?></strong></p>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <button type="submit" name="generate_password" class="btn-warning hover:bg-[#d97706] transition-colors">
                            <span class="material-symbols-outlined text-sm">auto_awesome</span> Generate Random Password
                        </button>
                    </form>
                    
                    <div class="relative my-5">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-200"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white text-slate-400">OR</span>
                        </div>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-semibold text-slate-700 mb-1">New Password</label>
                            <input type="password" name="password" required class="w-full p-2.5 border border-slate-300 rounded-lg">
                        </div>
                        <div class="mb-5">
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Confirm Password</label>
                            <input type="password" name="confirm_password" required class="w-full p-2.5 border border-slate-300 rounded-lg">
                        </div>
                        
                        <button type="submit" name="set_password" class="btn-primary hover:bg-primary/90">Set Custom Password</button>
                    </form>
                    
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

</body>
</html>