<?php
/**
 * Delete/Deactivate User - Admin only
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
$user = $db->fetchOne("SELECT id, username, full_name, role, is_active FROM users WHERE id = ?", [$userId]);

if (!$user) {
    header('Location: index.php?error=notfound');
    exit;
}

// Don't allow deleting yourself
if ($userId == $_SESSION['user_id']) {
    header('Location: index.php?error=cantselfdelete');
    exit;
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $action = $_POST['action'];
        
        if ($action === 'deactivate') {
            $db->execute("UPDATE users SET is_active = 0 WHERE id = ?", [$userId]);
            logAudit("Deactivated user ID {$userId}");
            $_SESSION['flash_message'] = "User has been deactivated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: index.php');
            exit;
            
        } elseif ($action === 'activate') {
            $db->execute("UPDATE users SET is_active = 1 WHERE id = ?", [$userId]);
            logAudit("Activated user ID {$userId}");
            $_SESSION['flash_message'] = "User has been activated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: index.php');
            exit;
            
        } elseif ($action === 'delete') {
            $confirm = $_POST['confirm'] ?? '';
            if ($confirm !== 'DELETE') {
                throw new Exception('Type "DELETE" to confirm permanent deletion');
            }
            
            // Check if user has assigned reports
            $assignedCount = $db->fetchOne("SELECT COUNT(*) as count FROM reports WHERE assigned_to = ?", [$userId]);
            if ($assignedCount['count'] > 0) {
                throw new Exception("Cannot delete user. They have {$assignedCount['count']} assigned reports. Reassign or close those reports first.");
            }
            
            $db->execute("DELETE FROM users WHERE id = ?", [$userId]);
            logAudit("Permanently deleted user ID {$userId}");
            $_SESSION['flash_message'] = "User has been permanently deleted!";
            $_SESSION['flash_type'] = 'success';
            header('Location: index.php');
            exit;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Manage User | ' . $user['username'];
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
    .btn-danger { background: #dc2626; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; }
    .btn-warning { background: #f59e0b; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; margin-bottom: 12px; }
    .btn-success { background: #059669; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; margin-bottom: 12px; }
    .btn-secondary { background: #9ca3af; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; text-align: center; }
    .alert-error { background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; border-left: 4px solid #dc2626; }
    .warning-box { background: #fef3c7; border-left: 4px solid #f59e0b; padding: 16px; border-radius: 8px; margin: 20px 0; }
    .danger-zone { border: 2px solid #fee2e2; background: #fff5f5; }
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
        <h1 class="text-xl font-bold text-primary">Manage User</h1>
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
                    <span class="material-symbols-outlined text-[#f59e0b] text-3xl">security</span>
                    <div>
                        <h1 class="text-xl font-bold text-white">User Management</h1>
                        <p class="text-xs text-white/70"><?php echo htmlspecialchars($user['full_name']); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                
                <?php if ($error): ?>
                    <div class="alert-error">
                        <span class="material-symbols-outlined">error</span>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <div class="mb-4 p-3 bg-slate-50 rounded-lg text-center">
                    <p class="text-sm"><strong>Current Status:</strong> 
                        <span class="<?php echo $user['is_active'] ? 'text-green-600' : 'text-red-600'; ?>">
                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Role: <?php echo ucfirst($user['role']); ?></p>
                </div>
                
                <!-- Activate/Deactivate Options -->
                <div class="mb-6">
                    <h3 class="text-sm font-semibold text-slate-700 mb-3">Account Status</h3>
                    
                    <?php if ($user['is_active']): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="deactivate">
                            <button type="submit" class="btn-warning" onclick="return confirm('Deactivate this user? They will not be able to login.')">
                                <span class="material-symbols-outlined text-sm">lock</span> Deactivate Account
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="activate">
                            <button type="submit" class="btn-success" onclick="return confirm('Activate this user? They will be able to login again.')">
                                <span class="material-symbols-outlined text-sm">lock_open</span> Activate Account
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                
                <!-- Permanent Deletion - DANGER ZONE -->
                <div class="danger-zone rounded-lg p-4">
                    <h3 class="text-sm font-semibold text-red-600 mb-2 flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm">warning</span> DANGER ZONE
                    </h3>
                    <p class="text-xs text-red-600 mb-3">Permanently delete this user account. This action cannot be undone.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="delete">
                        
                        <div class="mb-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Type "DELETE" to confirm</label>
                            <input type="text" name="confirm" placeholder="DELETE" class="w-full p-2 border border-red-300 rounded-lg text-sm">
                        </div>
                        
                        <button type="submit" class="btn-danger" onclick="return confirm('Are you absolutely sure? This cannot be undone.')">
                            <span class="material-symbols-outlined text-sm">delete_forever</span> Permanently Delete User
                        </button>
                    </form>
                </div>
                
                <div class="mt-4 pt-4 border-t border-slate-200">
                    <a href="view.php?id=<?php echo $userId; ?>" class="btn-secondary w-full block">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</main>

</body>
</html>