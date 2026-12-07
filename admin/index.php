<?php
/**
 * Admin Dashboard - NPF Integrity Commission
 * ADMIN ONLY - Staff cannot access this page
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require login first
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if user is admin - if not, redirect to STAFF dashboard (not admin)
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../staff/index.php');  // ✅ CORRECT - Redirect to staff dashboard
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/User.php';
require_once __DIR__ . '/../includes/Report.php';

// Initialize models
$reportModel = new Report();
$db = Database::getInstance();

// Get dashboard statistics
$stats = $reportModel->getStats();

// Get total reports count
$totalReports = $stats['total'] ?? 0;
$pendingReports = $stats['pending'] ?? 0;
$escalatedReports = $stats['escalated'] ?? 0;

// Get active staff count
$staffCount = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE is_active = 1 AND role IN ('staff', 'admin')");
$activeStaff = $staffCount['count'] ?? 0;

// Get active pattern alerts
$patternAlerts = $db->fetchAll(
    "SELECT * FROM pattern_alerts 
     WHERE status = 'active' 
     ORDER BY 
        CASE severity 
            WHEN 'critical' THEN 1 
            WHEN 'high' THEN 2 
            WHEN 'medium' THEN 3 
            ELSE 4 
        END ASC 
     LIMIT 2"
);

$criticalPatterns = 0;
foreach ($patternAlerts as $alert) {
    if ($alert['severity'] === 'critical') $criticalPatterns++;
}

// Get enforcement queue (overdue reports)
$enforcementQueue = $db->fetchAll(
    "SELECT report_id, agency_offender, category, submitted_at, status,
            CASE 
                WHEN agency_acknowledged_at IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 48 HOUR) THEN 'critical'
                WHEN agency_interim_finding IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 14 DAY) THEN 'warning'
                ELSE 'pending'
            END as sla_status
     FROM reports 
     WHERE (agency_acknowledged_at IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 48 HOUR))
        OR (agency_interim_finding IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 14 DAY))
        OR (agency_final_disposition IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 30 DAY))
     ORDER BY submitted_at ASC 
     LIMIT 4"
);

// Get recent audit logs
$auditLogs = $db->fetchAll(
    "SELECT staff_username, action, report_id, created_at 
     FROM audit_logs 
     ORDER BY created_at DESC 
     LIMIT 4"
);

$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);

$pageTitle = 'Admin Dashboard | NPF Integrity';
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
                        "error": "#ba1a1a",
                        "background": "#f9f9f9"
                    },
                    "fontFamily": {
                        "h1": ["Poppins"],
                        "h2": ["Poppins"],
                        "h3": ["Poppins"],
                        "body-md": ["Inter"]
                    }
                },
            },
        }
    </script>
<style>
        body { background-color: #f9f9f9; color: #1a1c1c; -webkit-font-smoothing: antialiased; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }
        .bento-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 24px; }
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
        <p class="text-xs font-medium tracking-widest text-slate-500 uppercase">Admin Portal</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-sans text-sm tracking-wide">Overview</span>
        </a>
        <a href="reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">description</span>
            <span class="font-sans text-sm tracking-wide">All Reports</span>
        </a>
        <a href="patterns/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">query_stats</span>
            <span class="font-sans text-sm tracking-wide">Pattern Detection</span>
        </a>
        <a href="enforcement/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">gavel</span>
            <span class="font-sans text-sm tracking-wide">Enforcement</span>
        </a>
        <a href="users/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">manage_accounts</span>
            <span class="font-sans text-sm tracking-wide">User Management</span>
        </a>
        <a href="../agency/login.php" target="_blank" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">account_balance</span>
            <span class="font-sans text-sm tracking-wide">Agency Portal ↗</span>
        </a>
        <a href="../cso/login.php" target="_blank" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">groups</span>
            <span class="font-sans text-sm tracking-wide">CSO Portal ↗</span>
        </a>
        <a href="enforcement/run_scan.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">play_circle</span>
            <span class="font-sans text-sm tracking-wide">Run Enforcement Scan</span>
        </a>
        <a href="audit/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">history</span>
            <span class="font-sans text-sm tracking-wide">Audit Logs</span>
        </a>
        <a href="settings/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">settings</span>
            <span class="font-sans text-sm tracking-wide">System Settings</span>
        </a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="logout.php" class="w-full py-3 bg-red-600 text-white font-button text-sm rounded flex items-center justify-center gap-2 hover:bg-red-700 transition-colors">
            <span class="material-symbols-outlined text-sm">logout</span>
            Logout
        </a>
        <div class="mt-4 pt-4 border-t border-slate-200">
            <div class="flex items-center gap-3">
                <img src="<?php echo $userAvatar; ?>" alt="Avatar" class="w-10 h-10 rounded-full border-2 border-white shadow-sm">
                <div>
                    <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="text-[10px] text-slate-500 font-medium">ADMIN</p>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Top App Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div class="flex items-center bg-slate-100 rounded-lg px-3 py-1.5 w-96">
        <span class="material-symbols-outlined text-slate-400 text-xl mr-2">search</span>
        <input class="bg-transparent border-none focus:ring-0 text-sm w-full font-sans text-slate-600" placeholder="Search report ID, agency, or user..." type="text" id="globalSearch">
    </div>
    <div class="flex items-center gap-6">
        <button class="text-slate-600 hover:text-primary transition-colors relative">
            <span class="material-symbols-outlined">notifications</span>
            <?php if ($escalatedReports > 0): ?>
            <span class="absolute -top-1 -right-1 w-2 h-2 bg-red-500 rounded-full"></span>
            <?php endif; ?>
        </button>
        <button class="text-slate-600 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">help_outline</span>
        </button>
        <div class="flex items-center gap-3 pl-6 border-l border-slate-200">
            <div class="text-right hidden sm:block">
                <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] text-slate-500 font-medium">Admin</p>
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
                <h2 class="text-3xl font-bold text-primary">Admin Dashboard</h2>
                <p class="text-slate-500">Real-time monitoring of police corruption reports and institutional integrity.</p>
            </div>
            <div class="flex gap-3">
                <a href="reports-export/export_csv.php" class="px-4 py-2 bg-white border border-slate-300 text-primary text-sm rounded shadow-sm hover:bg-slate-50 transition-colors flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">download</span>
                    Export Data
                </a>
            </div>
        </div>
        
        <!-- System Health Cards -->
        <div class="stats-grid">
            <div class="bg-white p-6 border border-slate-200 rounded-lg shadow-sm">
                <div class="flex justify-between items-start mb-4">
                    <span class="material-symbols-outlined text-3xl text-primary">description</span>
                </div>
                <p class="text-xs text-slate-500 uppercase tracking-wider">Total Reports</p>
                <h3 class="text-3xl font-bold text-primary mt-1"><?php echo number_format($totalReports); ?></h3>
            </div>
            <div class="bg-white p-6 border border-slate-200 rounded-lg shadow-sm">
                <div class="flex justify-between items-start mb-4">
                    <span class="material-symbols-outlined text-3xl text-primary">group</span>
                </div>
                <p class="text-xs text-slate-500 uppercase tracking-wider">Active Staff</p>
                <h3 class="text-3xl font-bold text-primary mt-1"><?php echo $activeStaff; ?></h3>
            </div>
            <div class="bg-white p-6 border border-slate-200 rounded-lg shadow-sm">
                <div class="flex justify-between items-start mb-4">
                    <span class="material-symbols-outlined text-3xl text-yellow-600">analytics</span>
                </div>
                <p class="text-xs text-slate-500 uppercase tracking-wider">Active Patterns</p>
                <h3 class="text-3xl font-bold text-yellow-600 mt-1"><?php echo count($patternAlerts); ?></h3>
            </div>
            <div class="bg-white p-6 border-l-4 border-l-red-500 border border-slate-200 rounded-lg shadow-sm">
                <div class="flex justify-between items-start mb-4">
                    <span class="material-symbols-outlined text-3xl text-red-500">report_problem</span>
                </div>
                <p class="text-xs text-slate-500 uppercase tracking-wider">Escalated Cases</p>
                <h3 class="text-3xl font-bold text-red-600 mt-1"><?php echo number_format($escalatedReports); ?></h3>
            </div>
        </div>
        
        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Pattern Alerts Widget -->
            <div class="bg-white border border-slate-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-primary">Critical Pattern Alerts</h3>
                    <span class="material-symbols-outlined text-red-500">warning</span>
                </div>
                <div class="space-y-3">
                    <?php if (empty($patternAlerts)): ?>
                        <p class="text-sm text-slate-500 text-center py-4">No active pattern alerts</p>
                    <?php else: ?>
                        <?php foreach ($patternAlerts as $alert): ?>
                        <div class="p-3 bg-red-50 border-l-4 border-red-500 rounded">
                            <p class="font-bold text-sm"><?php echo ucwords(str_replace('_', ' ', $alert['pattern_type'])); ?></p>
                            <p class="font-semibold"><?php echo htmlspecialchars($alert['entity_name']); ?></p>
                            <p class="text-xs text-slate-500 mt-1"><?php echo $alert['report_count']; ?> reports</p>
                            <a href="patterns/view.php?id=<?php echo $alert['id']; ?>" class="text-xs text-red-600 hover:underline mt-2 inline-block">View Details →</a>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <a href="patterns/index.php" class="block text-center text-sm text-primary hover:underline mt-4">View All Patterns →</a>
            </div>
            
            <!-- Enforcement Queue -->
            <div class="bg-white border border-slate-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-primary">Enforcement Queue</h3>
                    <a href="enforcement/index.php" class="text-xs text-primary">Bulk Escalate</a>
                </div>
                <?php if (empty($enforcementQueue)): ?>
                    <p class="text-sm text-slate-500 text-center py-4">No reports in enforcement queue</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($enforcementQueue as $item): ?>
                        <div class="flex justify-between items-center p-3 bg-slate-50 rounded">
                            <div>
                                <p class="font-mono text-sm font-bold"><?php echo htmlspecialchars($item['report_id']); ?></p>
                                <p class="text-xs text-slate-500"><?php echo str_replace('_', ' ', $item['category']); ?></p>
                            </div>
                            <a href="reports/view.php?id=<?php echo urlencode($item['report_id']); ?>" class="text-primary">View →</a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Audit Log -->
        <div class="bg-white border border-slate-200 rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-primary">Recent Activity</h3>
                <a href="audit/index.php" class="text-xs text-primary">View All →</a>
            </div>
            <?php if (empty($auditLogs)): ?>
                <p class="text-sm text-slate-500 text-center py-4">No recent activity</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($auditLogs as $log): ?>
                    <div class="flex justify-between items-center py-2 border-b border-slate-100">
                        <div>
                            <p class="text-sm font-medium"><?php echo htmlspecialchars($log['action']); ?></p>
                            <p class="text-xs text-slate-400">By: <?php echo htmlspecialchars($log['staff_username']); ?></p>
                            <?php if ($log['report_id']): ?>
                                <p class="text-xs text-slate-400 font-mono">Report: <?php echo htmlspecialchars($log['report_id']); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs text-slate-400"><?php echo timeAgo($log['created_at']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="bg-primary text-white rounded-lg p-6">
            <h3 class="font-bold text-white text-lg mb-2">Command Center</h3>
            <p class="text-blue-200 text-sm mb-6">Execute priority administrative tasks and system maintenance protocols.</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="users/create.php" class="flex items-center justify-between p-4 bg-white/10 border border-white/20 rounded-lg hover:bg-white/20 transition">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined">person_add</span>
                        <div>
                            <p class="text-sm font-bold">Add New User</p>
                            <p class="text-xs text-blue-200">Configure staff access</p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined">chevron_right</span>
                </a>
                <a href="patterns/index.php" class="flex items-center justify-between p-4 bg-white/10 border border-white/20 rounded-lg hover:bg-white/20 transition">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined">search_insights</span>
                        <div>
                            <p class="text-sm font-bold">Run Pattern Detection</p>
                            <p class="text-xs text-blue-200">Trigger correlation engine</p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined">chevron_right</span>
                </a>
                <a href="reports-export/export_csv.php" class="flex items-center justify-between p-4 bg-white/10 border border-white/20 rounded-lg hover:bg-white/20 transition">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined">backup</span>
                        <div>
                            <p class="text-sm font-bold">Export Reports</p>
                            <p class="text-xs text-blue-200">Download for external audit</p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined">chevron_right</span>
                </a>
            </div>
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="ml-64 bg-white border-t border-slate-200 px-6 py-3 flex justify-between items-center fixed bottom-0 left-0 right-0 z-40">
    <div class="flex items-center gap-4">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-green-500"></span>
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">System Operational</span>
        </div>
        <span class="text-[10px] text-slate-400">Last Sync: <?php echo date('H:i'); ?></span>
    </div>
    <div class="flex items-center gap-6">
        <span class="text-[10px] text-slate-400">© 2025 NPF Integrity Commission • Confidential</span>
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-sm text-slate-400">encrypted</span>
            <span class="text-[10px] text-slate-400">AES-256 Secured</span>
        </div>
    </div>
</footer>

<script>
    // Global search functionality
    document.getElementById('globalSearch').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            window.location.href = 'reports/index.php?search=' + encodeURIComponent(this.value);
        }
    });
</script>
</body>
</html>