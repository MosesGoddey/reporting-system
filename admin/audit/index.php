<?php
/**
 * Audit Log Viewer - Track all system actions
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

// Get filter parameters
$username = $_GET['username'] ?? '';
$action = $_GET['action'] ?? '';
$reportId = $_GET['report_id'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 30;
$offset = ($page - 1) * $limit;

// Build query
$whereConditions = [];
$params = [];

if ($username) {
    $whereConditions[] = "staff_username LIKE ?";
    $params[] = "%$username%";
}

if ($action) {
    $whereConditions[] = "action LIKE ?";
    $params[] = "%$action%";
}

if ($reportId) {
    $whereConditions[] = "report_id = ?";
    $params[] = $reportId;
}

if ($dateFrom) {
    $whereConditions[] = "DATE(created_at) >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $whereConditions[] = "DATE(created_at) <= ?";
    $params[] = $dateTo;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM audit_logs $whereClause";
$totalResult = $db->fetchOne($countSql, $params);
$totalLogs = $totalResult['total'];
$totalPages = ceil($totalLogs / $limit);

// Get audit logs
$logs = $db->fetchAll("
    SELECT * FROM audit_logs 
    $whereClause 
    ORDER BY created_at DESC 
    LIMIT $limit OFFSET $offset
", $params);

// Get unique users for filter
$users = $db->fetchAll("SELECT DISTINCT staff_username FROM audit_logs ORDER BY staff_username");

// Get unique actions for filter
$actions = $db->fetchAll("SELECT DISTINCT action FROM audit_logs ORDER BY action");

// Get statistics
$stats = $db->fetchOne("
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT staff_username) as unique_users,
        COUNT(DISTINCT DATE(created_at)) as active_days,
        MAX(created_at) as last_activity
    FROM audit_logs
");

// Get activity by hour (last 24 hours)
$hourlyActivity = $db->fetchAll("
    SELECT HOUR(created_at) as hour, COUNT(*) as count 
    FROM audit_logs 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY HOUR(created_at)
    ORDER BY hour ASC
");

$pageTitle = 'Audit Logs | NPF Integrity';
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
                        "outline-variant": "#c3c6d4"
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-login { background: #dbeafe; color: #2563eb; }
        .badge-report { background: #fef3c7; color: #d97706; }
        .badge-user { background: #d1fae5; color: #059669; }
        .badge-system { background: #e0e7ff; color: #4f46e5; }
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 8px 12px; background: white; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; }
        .pagination .active { background: #003178; color: white; border-color: #003178; }
        .btn-icon { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .btn-primary { background: #0a2647; color: white; }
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
        <a href="../users/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">manage_accounts</span>
            <span class="font-sans text-sm tracking-wide">User Management</span>
        </a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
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
    <div class="flex items-center gap-4">
        <h1 class="text-xl font-bold text-primary">Audit Logs</h1>
        <p class="text-xs text-slate-500">Complete system activity history</p>
    </div>
    <div class="flex items-center gap-4">
        <a href="export.php" class="text-slate-500 hover:text-primary transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">download</span> Export
        </a>
        <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
    </div>
</header>

<!-- Main Content -->
<main class="ml-64 pt-16 min-h-screen pb-16">
    <div class="p-6 max-w-[1400px] mx-auto space-y-6">
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-primary-container/10 text-primary rounded-lg material-symbols-outlined">history</span>
                </div>
                <h3 class="text-3xl font-bold text-primary"><?php echo number_format($stats['total']); ?></h3>
                <p class="text-caption text-slate-500 mt-1">Total Events</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-secondary-container/10 text-secondary rounded-lg material-symbols-outlined">group</span>
                </div>
                <h3 class="text-3xl font-bold text-secondary"><?php echo $stats['unique_users']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Active Users</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-tertiary-fixed/20 text-tertiary rounded-lg material-symbols-outlined">calendar_today</span>
                </div>
                <h3 class="text-3xl font-bold text-tertiary"><?php echo $stats['active_days']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Days with Activity</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-error/10 text-error rounded-lg material-symbols-outlined">schedule</span>
                </div>
                <h3 class="text-3xl font-bold text-error"><?php echo date('M d, H:i', strtotime($stats['last_activity'])); ?></h3>
                <p class="text-caption text-slate-500 mt-1">Last Activity</p>
            </div>
        </div>
        
        <!-- Hourly Activity Chart -->
        <div class="bg-white border border-outline-variant rounded-lg p-5">
            <h3 class="font-semibold text-primary mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined">show_chart</span>
                Activity by Hour (Last 24 Hours)
            </h3>
            <div class="flex items-end h-32 gap-1">
                <?php 
                $maxCount = !empty($hourlyActivity) ? max(array_column($hourlyActivity, 'count')) : 1;
                for ($hour = 0; $hour < 24; $hour++):
                    $count = 0;
                    foreach ($hourlyActivity as $ha) {
                        if ($ha['hour'] == $hour) { $count = $ha['count']; break; }
                    }
                    $height = ($count / $maxCount) * 100;
                    $height = $height > 0 ? max(4, $height) : 4;
                ?>
                <div class="flex-1 text-center">
                    <div class="bg-primary/20 rounded-t transition-all hover:bg-primary/40" style="height: <?php echo $height; ?>px; min-height: 4px;"></div>
                    <p class="text-[10px] text-slate-400 mt-1"><?php echo str_pad($hour, 2, '0', STR_PAD_LEFT); ?>:00</p>
                </div>
                <?php endfor; ?>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white border border-outline-variant rounded-lg p-5">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Username</label>
                    <select name="username" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">All Users</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?php echo htmlspecialchars($u['staff_username']); ?>" <?php echo $username === $u['staff_username'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['staff_username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Action</label>
                    <select name="action" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">All Actions</option>
                        <?php foreach ($actions as $a): ?>
                            <option value="<?php echo htmlspecialchars($a['action']); ?>" <?php echo $action === $a['action'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($a['action']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Report ID</label>
                    <input type="text" name="report_id" class="w-full p-2 border border-slate-300 rounded-lg text-sm" placeholder="RPT-XXXX" value="<?php echo htmlspecialchars($reportId); ?>">
                </div>
                <div>
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Date From</label>
                    <input type="date" name="date_from" class="w-full p-2 border border-slate-300 rounded-lg text-sm" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div>
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Date To</label>
                    <input type="date" name="date_to" class="w-full p-2 border border-slate-300 rounded-lg text-sm" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="md:col-span-5 flex gap-3">
                    <button type="submit" class="px-5 py-2 bg-primary text-white rounded-lg font-semibold text-sm">Apply Filters</button>
                    <a href="index.php" class="px-4 py-2 text-slate-500 text-sm">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Audit Logs Table -->
        <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Timestamp</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">User</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Action</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Report ID</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">IP Address (Hash)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                    <span class="material-symbols-outlined text-4xl mb-2">history</span>
                                    <p>No audit logs found matching the criteria</p>
                                 </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): 
                                $badgeClass = '';
                                if (strpos($log['action'], 'login') !== false || strpos($log['action'], 'Logout') !== false) {
                                    $badgeClass = 'badge-login';
                                } elseif (strpos($log['action'], 'report') !== false || strpos($log['action'], 'Report') !== false) {
                                    $badgeClass = 'badge-report';
                                } elseif (strpos($log['action'], 'user') !== false || strpos($log['action'], 'User') !== false) {
                                    $badgeClass = 'badge-user';
                                } else {
                                    $badgeClass = 'badge-system';
                                }
                            ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-3 text-sm font-mono whitespace-nowrap"><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-primary/10 flex items-center justify-center">
                                            <span class="material-symbols-outlined text-xs text-primary">person</span>
                                        </div>
                                        <span class="text-sm font-medium"><?php echo htmlspecialchars($log['staff_username']); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-3">
                                    <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($log['action']); ?></span>
                                 </td>
                                <td class="px-6 py-3">
                                    <?php if ($log['report_id']): ?>
                                        <a href="../reports/view.php?id=<?php echo urlencode($log['report_id']); ?>" class="text-primary hover:underline font-mono text-sm">
                                            <?php echo htmlspecialchars($log['report_id']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-slate-400">—</span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-3">
                                    <span class="font-mono text-xs text-slate-500"><?php echo htmlspecialchars(substr($log['ip_address_hash'] ?? '', 0, 20)); ?>...</span>
                                 </td>
                             </tr>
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
                <a href="?page=<?php echo $page-1; ?>&username=<?php echo urlencode($username); ?>&action=<?php echo urlencode($action); ?>&report_id=<?php echo urlencode($reportId); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">← Previous</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= min(10, $totalPages); $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&username=<?php echo urlencode($username); ?>&action=<?php echo urlencode($action); ?>&report_id=<?php echo urlencode($reportId); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>&username=<?php echo urlencode($username); ?>&action=<?php echo urlencode($action); ?>&report_id=<?php echo urlencode($reportId); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">Next →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Retention Info -->
        <div class="bg-slate-50 border border-outline-variant rounded-lg p-4 text-center">
            <p class="text-xs text-slate-500">
                <span class="material-symbols-outlined text-sm align-middle">database</span>
                Audit logs are retained for 2 years. Older logs are automatically archived.
            </p>
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="ml-64 bg-white border-t border-slate-200 px-6 py-3 flex justify-between items-center fixed bottom-0 left-0 right-0 z-40">
    <div class="flex items-center gap-4">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-tertiary"></span>
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Audit Mode Active</span>
        </div>
        <span class="text-[10px] font-label-mono text-slate-400">All actions are permanently logged</span>
    </div>
    <div class="flex items-center gap-6">
        <span class="text-[10px] text-slate-400 font-medium italic">© 2025 NPF Integrity Commission • Confidential</span>
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-sm text-slate-400">verified</span>
            <span class="text-[10px] font-bold text-slate-400 uppercase">Forensic Audit Ready</span>
        </div>
    </div>
</footer>

</body>
</html>