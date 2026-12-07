<?php
/**
 * View User Details - Full user profile and activity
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
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);

if (!$user) {
    header('Location: index.php?error=notfound');
    exit;
}

// Get user's assigned reports
$assignedReports = $db->fetchAll(
    "SELECT report_id, category, status, submitted_at FROM reports WHERE assigned_to = ? ORDER BY submitted_at DESC LIMIT 10",
    [$userId]
);

// Get user's audit log
$auditLogs = $db->fetchAll(
    "SELECT action, report_id, created_at FROM audit_logs WHERE staff_username = ? ORDER BY created_at DESC LIMIT 20",
    [$user['username']]
);

$pageTitle = 'View User | ' . $user['full_name'];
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
    body { background-color: #f9f9f9; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .info-card { background: #f8fafc; border-radius: 12px; padding: 16px; }
    .role-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .role-admin { background: #0a2647; color: white; }
    .role-staff { background: #e5e7eb; color: #374151; }
    .btn { padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .btn-edit { background: #f59e0b; color: white; }
    .btn-reset { background: #6b7280; color: white; }
    .btn-back { background: #9ca3af; color: white; }
</style>
</head>
<body class="font-body-md text-on-surface">

<!-- Sidebar Navigation -->
<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="text-2xl font-black text-primary">NPF Integrity</h1>
        </div>
        <p class="text-xs font-medium tracking-widest text-slate-500 uppercase">Nigeria Police Force</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">📊 Overview</a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">📋 Reports</a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">👥 Users</a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="../logout.php" class="w-full py-3 bg-error text-white text-sm rounded flex items-center justify-center gap-2">🚪 Logout</a>
        <div class="mt-4 pt-4 border-t border-slate-200">
            <div class="flex items-center gap-3">
                <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
                <div>
                    <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="text-[10px] text-slate-500"><?php echo strtoupper($userRole); ?></p>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Top Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div>
        <h1 class="text-xl font-bold text-primary">User Profile</h1>
        <p class="text-xs text-slate-500"><?php echo htmlspecialchars($user['username']); ?></p>
    </div>
    <div class="flex items-center gap-4">
        <a href="index.php" class="text-slate-500 hover:text-primary transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Users
        </a>
        <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
    </div>
</header>

<!-- Main Content -->
<main class="ml-64 pt-20 min-h-screen pb-20">
    <div class="max-w-[1200px] mx-auto px-6 space-y-6">
        
        <!-- User Header Card -->
        <div class="bg-white border border-outline-variant rounded-lg p-6">
            <div class="flex items-center gap-6 flex-wrap">
                <div class="w-24 h-24 rounded-full bg-gradient-to-br from-primary to-secondary flex items-center justify-center">
                    <span class="material-symbols-outlined text-white text-5xl">person</span>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-3 mb-2">
                        <h2 class="text-2xl font-bold text-primary"><?php echo htmlspecialchars($user['full_name']); ?></h2>
                        <span class="role-badge role-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                        <span class="text-sm <?php echo $user['is_active'] ? 'text-green-600' : 'text-red-600'; ?>">
                            <?php echo $user['is_active'] ? '● Active' : '● Inactive'; ?>
                        </span>
                    </div>
                    <p class="text-slate-500">@<?php echo htmlspecialchars($user['username']); ?></p>
                </div>
                <div class="flex gap-3">
                    <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-edit">✏️ Edit Profile</a>
                    <a href="reset_password.php?id=<?php echo $user['id']; ?>" class="btn btn-reset">🔑 Reset Password</a>
                </div>
            </div>
        </div>
        
        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- User Information - 2 columns -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary">📋 User Information</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Full Name</p>
                                <p class="font-semibold mt-1"><?php echo htmlspecialchars($user['full_name']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Username</p>
                                <p class="font-semibold mt-1 font-mono"><?php echo htmlspecialchars($user['username']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Email Address</p>
                                <p class="font-semibold mt-1"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Phone Number</p>
                                <p class="font-semibold mt-1"><?php echo htmlspecialchars($user['phone'] ?? '—'); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Badge/Service Number</p>
                                <p class="font-semibold mt-1 font-mono"><?php echo htmlspecialchars($user['badge_number'] ?? '—'); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Division / Command</p>
                                <p class="font-semibold mt-1"><?php echo htmlspecialchars($user['division'] ?? '—'); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Rank</p>
                                <p class="font-semibold mt-1"><?php echo htmlspecialchars($user['rank'] ?? '—'); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Account Created</p>
                                <p class="font-semibold mt-1"><?php echo date('F d, Y h:i A', strtotime($user['created_at'])); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Last Login</p>
                                <p class="font-semibold mt-1"><?php echo $user['last_login'] ? date('F d, Y h:i A', strtotime($user['last_login'])) : 'Never'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Assigned Reports -->
                <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary">📋 Assigned Reports</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($assignedReports)): ?>
                            <p class="text-center text-slate-500 py-8">No reports assigned to this user.</p>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead>
                                        <tr class="border-b border-slate-200">
                                            <th class="text-left py-2 text-xs font-semibold text-slate-500">Report ID</th>
                                            <th class="text-left py-2 text-xs font-semibold text-slate-500">Category</th>
                                            <th class="text-left py-2 text-xs font-semibold text-slate-500">Status</th>
                                            <th class="text-left py-2 text-xs font-semibold text-slate-500">Submitted</th>
                                            <th class="text-left py-2 text-xs font-semibold text-slate-500">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assignedReports as $report): ?>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-3 font-mono text-sm"><?php echo htmlspecialchars($report['report_id']); ?></td>
                                            <td class="py-3 text-sm"><?php echo str_replace('_', ' ', $report['category']); ?></td>
                                            <td class="py-3"><?php echo getStatusBadge($report['status']); ?></td>
                                            <td class="py-3 text-sm text-slate-500"><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                                            <td class="py-3">
                                                <a href="../reports/view.php?id=<?php echo urlencode($report['report_id']); ?>" class="text-primary hover:underline text-sm">View →</a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Audit Log - 1 column -->
            <div class="space-y-6">
                <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary">📜 Recent Activity</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($auditLogs)): ?>
                            <p class="text-center text-slate-500 py-8">No activity recorded.</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($auditLogs as $log): ?>
                                <div class="pb-3 border-b border-slate-100 last:border-0">
                                    <div class="flex justify-between items-start mb-1">
                                        <p class="text-sm font-semibold"><?php echo htmlspecialchars($log['action']); ?></p>
                                        <span class="text-[10px] text-slate-400"><?php echo timeAgo($log['created_at']); ?></span>
                                    </div>
                                    <?php if ($log['report_id']): ?>
                                        <p class="text-xs text-slate-500 font-mono">Report: <?php echo htmlspecialchars($log['report_id']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

</body>
</html>