<?php
/**
 * Overdue Alerts - SLA violations requiring attention
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// If user is admin, redirect to admin dashboard
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: ../admin/index.php');
    exit;
}

// If user is not staff, redirect to login
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';

$userId = $_SESSION['user_id'];
$db = Database::getInstance();
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userRank = $_SESSION['rank'] ?? 'Staff Investigator';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);

// Get all overdue reports
$overdueReports = $db->fetchAll("
    SELECT report_id, category, location, status, submitted_at,
           DATEDIFF(NOW(), submitted_at) as days_open,
           CASE 
               WHEN status = 'Pending' AND DATEDIFF(NOW(), submitted_at) > 7 THEN 'critical'
               WHEN status = 'Under_Review' AND DATEDIFF(NOW(), submitted_at) > 14 THEN 'critical'
               WHEN DATEDIFF(NOW(), submitted_at) > 5 THEN 'warning'
               ELSE 'info'
           END as severity
    FROM reports 
    WHERE assigned_to = ? 
      AND status NOT IN ('Closed')
      AND submitted_at < DATE_SUB(NOW(), INTERVAL 5 DAY)
    ORDER BY submitted_at ASC
", [$userId]);

$pageTitle = 'Overdue Alerts | NPF Staff';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<style>
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    body { background-color: #f9f9f9; }
    .severity-critical { background: #fee2e2; border-left: 4px solid #dc2626; }
    .severity-warning { background: #fef3c7; border-left: 4px solid #f59e0b; }
    .severity-info { background: #dbeafe; border-left: 4px solid #3b82f6; }
</style>
</head>
<body class="font-body-md text-on-surface">

<!-- SideNavBar Component -->
<aside class="h-screen w-64 border-r fixed left-0 top-0 bg-slate-50 border-slate-200 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="font-h3 text-primary leading-tight">NPF Staff</h1>
        </div>
        <p class="font-caption text-slate-500 uppercase tracking-wider mt-1">Nigeria Police Force</p>
    </div>
    <nav class="flex-1 px-3 space-y-1">
        <a href="index.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-100 text-primary font-semibold border-r-4 border-primary transition-all duration-200">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-body-sm">Dashboard</span>
        </a>
        <a href="reports.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">assignment</span>
            <span class="font-body-sm">My Reports</span>
        </a>
        <a href="overdue.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">notification_important</span>
            <span class="font-body-sm">Overdue Alerts</span>
        </a>
        <a href="update_status.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">update</span>
            <span class="font-body-sm">Update Status</span>
        </a>
        <a href="credibility.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">analytics</span>
            <span class="font-body-sm">Credibility Scores</span>
        </a>
        <a href="profile.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">person</span>
            <span class="font-body-sm">Profile</span>
        </a>
    </nav>
    <div class="px-3 pt-6 border-t border-slate-200">
        <a href="logout.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">logout</span>
            <span class="font-body-sm">Logout</span>
        </a>
    </div>
</aside>

<main class="ml-64 min-h-screen">
    <header class="h-16 flex items-center justify-between px-8 bg-white border-b border-slate-200 sticky top-0 z-10">
        <h1 class="text-xl font-bold text-primary">Overdue Alerts</h1>
        <div class="flex items-center gap-3">
            <div class="text-right"><p class="font-body-sm font-semibold"><?php echo htmlspecialchars($userName); ?></p><p class="text-[10px] text-slate-500"><?php echo htmlspecialchars($userRank); ?></p></div>
            <img class="w-10 h-10 rounded-full" src="<?php echo $userAvatar; ?>">
        </div>
    </header>

    <div class="p-8 max-w-[1200px] mx-auto space-y-6">
        <div><h2 class="font-h1 text-primary">SLA Violations</h2><p class="text-slate-500">Reports that require immediate attention</p></div>

        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <div class="flex items-center gap-3"><span class="material-symbols-outlined text-red-500">warning</span><p class="text-red-700">You have <?php echo count($overdueReports); ?> report(s) that have exceeded SLA deadlines. Immediate action required.</p></div>
        </div>

        <?php if (empty($overdueReports)): ?>
            <div class="bg-white rounded-xl border border-slate-200 p-12 text-center"><span class="material-symbols-outlined text-5xl text-green-500 mb-3">check_circle</span><p class="text-slate-500">No overdue reports! All cases are within SLA.</p></div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($overdueReports as $report): ?>
                <div class="severity-<?php echo $report['severity']; ?> bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex justify-between items-start flex-wrap gap-4">
                        <div><p class="font-mono text-lg font-bold text-primary"><?php echo htmlspecialchars($report['report_id']); ?></p><p class="text-sm text-slate-500 mt-1"><?php echo str_replace('_', ' ', $report['category']); ?> • <?php echo htmlspecialchars($report['location']); ?></p></div>
                        <div class="text-right"><p class="text-sm font-semibold text-red-600"><?php echo $report['days_open']; ?> days open</p><p class="text-xs text-slate-500">Status: <?php echo str_replace('_', ' ', $report['status']); ?></p></div>
                    </div>
                    <div class="mt-4 flex gap-3"><a href="view_report.php?id=<?php echo urlencode($report['report_id']); ?>" class="bg-primary text-white px-4 py-2 rounded-lg text-sm">View Report</a><a href="update_status.php?id=<?php echo urlencode($report['report_id']); ?>" class="border border-primary text-primary px-4 py-2 rounded-lg text-sm">Update Status</a></div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer class="w-full border-t border-slate-200 bg-white"><div class="text-center py-4"><p class="text-xs text-slate-500">© <?php echo date('Y'); ?> NPF Integrity Commission</p></div></footer>
</main>

</body>
</html>