<?php
/**
 * Users List Page - Manage all system users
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

$db = Database::getInstance();

// Handle activation/deactivation toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $userId = (int)$_POST['user_id'];
        $newStatus = (int)$_POST['new_status'];
        
        if ($userId == $_SESSION['user_id']) {
            throw new Exception('You cannot deactivate your own account');
        }
        
        $db->execute("UPDATE users SET is_active = ? WHERE id = ?", [$newStatus, $userId]);
        logAudit("User ID {$userId} " . ($newStatus ? 'activated' : 'deactivated'));
        
        $_SESSION['flash_message'] = "User has been " . ($newStatus ? 'activated' : 'deactivated') . " successfully!";
        $_SESSION['flash_type'] = 'success';
        
    } catch (Exception $e) {
        $_SESSION['flash_message'] = $e->getMessage();
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Get filter parameters
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$whereConditions = [];
$params = [];

if ($role && $role !== 'all') {
    $whereConditions[] = "role = ?";
    $params[] = $role;
}

if ($status !== '') {
    $whereConditions[] = "is_active = ?";
    $params[] = (int)$status;
}

if ($search) {
    $whereConditions[] = "(username LIKE ? OR full_name LIKE ? OR email LIKE ? OR badge_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM users $whereClause";
$totalResult = $db->fetchOne($countSql, $params);
$totalUsers = $totalResult['total'];
$totalPages = ceil($totalUsers / $limit);

// Get users
$sql = "SELECT id, username, full_name, email, phone, badge_number, division, rank, 
               role, is_active, last_login, created_at 
        FROM users 
        $whereClause 
        ORDER BY created_at DESC 
        LIMIT $limit OFFSET $offset";

$users = $db->fetchAll($sql, $params);

// Get stats
$stats = $db->fetchOne("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
    SUM(CASE WHEN role = 'staff' THEN 1 ELSE 0 END) as staff,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
    FROM users");

// Display flash message
$flashMessage = $_SESSION['flash_message'] ?? null;
$flashType = $_SESSION['flash_type'] ?? null;
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$pageTitle = 'User Management | NPF Integrity';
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
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&amp;family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#003178",
                        "secondary": "#005db7",
                        "tertiary": "#003f0b",
                        "error": "#ba1a1a",
                        "background": "#f9f9f9",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-surface-variant": "#434652",
                        "outline-variant": "#c3c6d4",
                        "primary-container": "#0d47a1",
                        "error-container": "#ffdad6",
                        "tertiary-fixed": "#a3f69c"
                    },
                    "fontFamily": {
                        "h1": ["Poppins"],
                        "h2": ["Poppins"],
                        "h3": ["Poppins"],
                        "body-md": ["Inter"],
                        "caption": ["Inter"],
                        "label-mono": ["JetBrains Mono"]
                    }
                },
            },
        }
    </script>
<style>
        body { background-color: #f9f9f9; color: #1a1c1c; -webkit-font-smoothing: antialiased; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; }
        .role-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .role-admin { background: #0a2647; color: white; }
        .role-staff { background: #e5e7eb; color: #374151; }
        .status-active { color: #059669; font-weight: 600; }
        .status-inactive { color: #dc2626; font-weight: 600; }
        .btn-icon { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .btn-view { background: #003178; color: white; }
        .btn-edit { background: #f59e0b; color: white; }
        .btn-reset { background: #6b7280; color: white; }
        .btn-delete { background: #dc2626; color: white; }
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 8px 12px; background: white; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; }
        .pagination .active { background: #003178; color: white; border-color: #003178; }
        .alert-success { background: #d1fae5; color: #059669; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #059669; }
        .alert-error { background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc2626; }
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
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-sans text-sm tracking-wide">Overview</span>
        </a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">description</span>
            <span class="font-sans text-sm tracking-wide">All Reports</span>
        </a>
        <a href="../patterns/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">query_stats</span>
            <span class="font-sans text-sm tracking-wide">Pattern Detection</span>
        </a>
        <a href="../enforcement/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">gavel</span>
            <span class="font-sans text-sm tracking-wide">Enforcement</span>
        </a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
            <span class="material-symbols-outlined">manage_accounts</span>
            <span class="font-sans text-sm tracking-wide">User Management</span>
        </a>
        <a href="../audit/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">history</span>
            <span class="font-sans text-sm tracking-wide">Audit Logs</span>
        </a>
        <a href="../settings/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">settings</span>
            <span class="font-sans text-sm tracking-wide">Settings</span>
        </a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="../logout.php" class="w-full py-3 bg-error text-white font-button text-sm rounded flex items-center justify-center gap-2 hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined text-sm">logout</span>
            Logout
        </a>
        <div class="mt-4 pt-4 border-t border-slate-200">
            <div class="flex items-center gap-3">
                <img src="<?php echo $userAvatar; ?>" alt="Avatar" class="w-10 h-10 rounded-full border-2 border-white shadow-sm">
                <div>
                    <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="text-[10px] text-slate-500 font-medium"><?php echo strtoupper($userRole); ?></p>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Top App Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div class="flex items-center bg-slate-100 rounded-lg px-3 py-1.5 w-96">
        <span class="material-symbols-outlined text-slate-400 text-xl mr-2">search</span>
        <form method="GET" class="w-full">
            <input type="text" name="search" class="bg-transparent border-none focus:ring-0 text-sm w-full font-sans text-slate-600" placeholder="Search by name, username, email, or badge..." value="<?php echo htmlspecialchars($search); ?>">
        </form>
    </div>
    <div class="flex items-center gap-6">
        <button class="text-slate-600 hover:text-primary transition-colors relative">
            <span class="material-symbols-outlined">notifications</span>
        </button>
        <div class="flex items-center gap-3 pl-6 border-l border-slate-200">
            <div class="text-right hidden sm:block">
                <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] text-slate-500 font-medium"><?php echo ucfirst($userRole); ?></p>
            </div>
            <img src="<?php echo $userAvatar; ?>" alt="Avatar" class="w-10 h-10 rounded-full border-2 border-white shadow-sm">
        </div>
    </div>
</header>

<!-- Main Content -->
<main class="ml-64 pt-16 min-h-screen pb-16">
    <div class="p-6 max-w-[1400px] mx-auto space-y-6">
        
        <!-- Page Header -->
        <div class="flex justify-between items-end mb-6">
            <div>
                <h2 class="font-h2 text-primary leading-tight">User Management</h2>
                <p class="text-on-surface-variant font-body-sm">Manage staff and admin accounts</p>
            </div>
            <a href="create.php" class="px-5 py-2.5 bg-primary text-white rounded-lg font-semibold text-sm hover:bg-primary/90 transition-colors flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">person_add</span>
                Create New User
            </a>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-primary-container/10 text-primary rounded-lg material-symbols-outlined">group</span>
                </div>
                <h3 class="text-3xl font-bold text-primary"><?php echo $stats['total']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Total Users</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-primary-container/10 text-primary rounded-lg material-symbols-outlined">admin_panel_settings</span>
                </div>
                <h3 class="text-3xl font-bold text-primary"><?php echo $stats['admins']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Administrators</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-secondary-container/10 text-secondary rounded-lg material-symbols-outlined">badge</span>
                </div>
                <h3 class="text-3xl font-bold text-secondary"><?php echo $stats['staff']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Staff Members</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-tertiary-fixed/20 text-tertiary rounded-lg material-symbols-outlined">check_circle</span>
                </div>
                <h3 class="text-3xl font-bold text-tertiary"><?php echo $stats['active']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Active Accounts</p>
            </div>
        </div>
        
        <!-- Flash Messages -->
        <?php if ($flashMessage): ?>
            <div class="alert-<?php echo $flashType === 'success' ? 'success' : 'error'; ?>">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined"><?php echo $flashType === 'success' ? 'check_circle' : 'error'; ?></span>
                    <?php echo htmlspecialchars($flashMessage); ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Filters -->
        <div class="bg-white border border-outline-variant rounded-lg p-5">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Role</label>
                    <select name="role" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="all">All Roles</option>
                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="staff" <?php echo $role === 'staff' ? 'selected' : ''; ?>>Staff</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">All Status</option>
                        <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Active</option>
                        <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="px-5 py-2 bg-primary text-white rounded-lg font-semibold text-sm">Apply Filters</button>
                    <a href="index.php" class="px-4 py-2 text-slate-500 text-sm">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Users Table -->
        <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Username</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Badge #</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Division</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Rank</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Role</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Last Login</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="11" class="px-6 py-12 text-center text-slate-500">No users found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 text-sm"><?php echo $user['id']; ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center">
                                            <span class="material-symbols-outlined text-primary text-sm">person</span>
                                        </div>
                                        <span class="font-semibold text-sm"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm font-mono"><?php echo htmlspecialchars($user['username']); ?></td>
                                <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td class="px-6 py-4 text-sm font-mono"><?php echo htmlspecialchars($user['badge_number'] ?? '—'); ?></td>
                                <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars(substr($user['division'] ?? '', 0, 25)); ?></td>
                                <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($user['rank'] ?? '—'); ?></td>
                                <td class="px-6 py-4">
                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="<?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-500">
                                    <?php echo $user['last_login'] ? date('M d, Y', strtotime($user['last_login'])) : 'Never'; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex gap-2">
                                        <a href="view.php?id=<?php echo $user['id']; ?>" class="btn-icon btn-view">
                                            <span class="material-symbols-outlined text-sm">visibility</span> View
                                        </a>
                                        <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn-icon btn-edit">
                                            <span class="material-symbols-outlined text-sm">edit</span> Edit
                                        </a>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="reset_password.php?id=<?php echo $user['id']; ?>" class="btn-icon btn-reset">
                                                <span class="material-symbols-outlined text-sm">key</span> Reset
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&role=<?php echo urlencode($role); ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>">← Previous</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= min(10, $totalPages); $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&role=<?php echo urlencode($role); ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>&role=<?php echo urlencode($role); ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>">Next →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Footer -->
<footer class="ml-64 bg-white border-t border-slate-200 px-6 py-3 flex justify-between items-center fixed bottom-0 left-0 right-0 z-40">
    <div class="flex items-center gap-4">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-tertiary"></span>
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">System Operational</span>
        </div>
        <span class="text-[10px] font-label-mono text-slate-400">Total: <?php echo number_format($totalUsers); ?> users</span>
    </div>
    <div class="flex items-center gap-6">
        <span class="text-[10px] text-slate-400 font-medium italic">© 2025 NPF Integrity Commission • Confidential</span>
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-sm text-slate-400">encrypted</span>
            <span class="text-[10px] font-bold text-slate-400 uppercase">AES-256 Secured</span>
        </div>
    </div>
</footer>

</body>
</html>