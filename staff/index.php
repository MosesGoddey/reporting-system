<?php
/**
 * Staff Dashboard - NPF Integrity Commission
 * Staff Portal - Assigned reports and case management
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

// Get assigned reports count by status
$statusCounts = $db->fetchOne("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'Under_Review' THEN 1 ELSE 0 END) as under_review,
        SUM(CASE WHEN status = 'Investigation' THEN 1 ELSE 0 END) as investigation,
        SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END) as closed
    FROM reports 
    WHERE assigned_to = ?
", [$userId]);

// Get recent assigned reports
$recentReports = $db->fetchAll("
    SELECT report_id, category, status, submitted_at,
           DATEDIFF(NOW(), submitted_at) as days_open
    FROM reports 
    WHERE assigned_to = ? 
    ORDER BY submitted_at DESC 
    LIMIT 5
", [$userId]);

// Get overdue reports (SLA breaches)
$overdueReports = $db->fetchAll("
    SELECT report_id, category, status, submitted_at,
           DATEDIFF(NOW(), submitted_at) as days_open
    FROM reports 
    WHERE assigned_to = ? 
      AND status IN ('Pending', 'Under_Review')
      AND submitted_at < DATE_SUB(NOW(), INTERVAL 5 DAY)
    ORDER BY submitted_at ASC
    LIMIT 5
", [$userId]);

// Get team aggregate credibility score
$teamCredibility = $db->fetchOne("
    SELECT AVG(report_credibility_score) as avg_score
    FROM reports 
    WHERE assigned_to = ? AND report_credibility_score IS NOT NULL
", [$userId]);

$teamScore = round($teamCredibility['avg_score'] ?? 0);

$pageTitle = 'Staff Dashboard | NPF Integrity';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-error-container": "#93000a",
                        "tertiary": "#003f0b",
                        "on-primary-fixed": "#001945",
                        "tertiary-fixed": "#a3f69c",
                        "surface-container": "#eeeeee",
                        "secondary": "#005db7",
                        "inverse-surface": "#2f3131",
                        "inverse-primary": "#b0c6ff",
                        "primary-fixed-dim": "#b0c6ff",
                        "outline": "#737783",
                        "on-tertiary-fixed-variant": "#005312",
                        "error-container": "#ffdad6",
                        "secondary-container": "#64a1ff",
                        "outline-variant": "#c3c6d4",
                        "on-background": "#1a1c1c",
                        "on-error": "#ffffff",
                        "on-tertiary": "#ffffff",
                        "on-primary-fixed-variant": "#00429c",
                        "surface-container-lowest": "#ffffff",
                        "surface": "#f9f9f9",
                        "primary-container": "#0d47a1",
                        "on-secondary-container": "#003670",
                        "on-secondary-fixed-variant": "#00468c",
                        "secondary-fixed": "#d6e3ff",
                        "tertiary-fixed-dim": "#88d982",
                        "surface-tint": "#2b5bb5",
                        "primary": "#003178",
                        "on-secondary": "#ffffff",
                        "surface-dim": "#dadada",
                        "tertiary-container": "#005914",
                        "secondary-fixed-dim": "#a9c7ff",
                        "error": "#ba1a1a",
                        "background": "#f9f9f9",
                        "primary-fixed": "#d9e2ff",
                        "on-tertiary-fixed": "#002204",
                        "surface-variant": "#e2e2e2",
                        "on-primary-container": "#a1bbff",
                        "surface-container-high": "#e8e8e8",
                        "surface-container-highest": "#e2e2e2",
                        "surface-container-low": "#f3f3f3",
                        "inverse-on-surface": "#f1f1f1",
                        "surface-bright": "#f9f9f9",
                        "on-surface-variant": "#434652",
                        "on-secondary-fixed": "#001b3d",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-tertiary-container": "#7ecf79"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "container-max": "1200px",
                        "unit": "8px",
                        "md": "24px",
                        "lg": "40px",
                        "sm": "12px",
                        "xs": "4px",
                        "xl": "64px",
                        "gutter": "24px"
                    },
                    "fontFamily": {
                        "caption": ["Inter"],
                        "h2": ["Poppins"],
                        "body-lg": ["Inter"],
                        "h3": ["Poppins"],
                        "label-mono": ["JetBrains Mono"],
                        "body-sm": ["Inter"],
                        "h1": ["Poppins"],
                        "button": ["Inter"],
                        "body-md": ["Inter"]
                    },
                    "fontSize": {
                        "caption": ["12px", {"lineHeight": "1.2", "letterSpacing": "0.05em", "fontWeight": "500"}],
                        "h2": ["32px", {"lineHeight": "1.3", "fontWeight": "600"}],
                        "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                        "h3": ["24px", {"lineHeight": "1.4", "fontWeight": "600"}],
                        "label-mono": ["14px", {"lineHeight": "1.2", "fontWeight": "500"}],
                        "body-sm": ["14px", {"lineHeight": "1.5", "fontWeight": "400"}],
                        "h1": ["40px", {"lineHeight": "1.2", "fontWeight": "700"}],
                        "button": ["16px", {"lineHeight": "1", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}]
                    }
                },
            },
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        body {
            background-color: #f9f9f9;
        }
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

<!-- Main Content Area -->
<main class="ml-64 min-h-screen">
    <!-- Top Utility Bar -->
    <header class="h-16 flex items-center justify-between px-8 bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="flex items-center gap-4">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">search</span>
                <input class="pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none w-64 bg-slate-50" placeholder="Search case files..." type="text" id="globalSearch">
            </div>
        </div>
        <div class="flex items-center gap-6">
            <button class="relative p-2 text-slate-500 hover:bg-slate-100 rounded-full transition-colors">
                <span class="material-symbols-outlined">notifications</span>
                <?php if (!empty($overdueReports)): ?>
                <span class="absolute top-2 right-2 w-2 h-2 bg-error rounded-full border-2 border-white"></span>
                <?php endif; ?>
            </button>
            <div class="flex items-center gap-3">
                <div class="text-right">
                    <p class="font-body-sm font-semibold text-on-surface"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="text-[10px] uppercase font-bold text-slate-500"><?php echo htmlspecialchars($userRank); ?></p>
                </div>
                <img class="w-10 h-10 rounded-full object-cover border border-slate-200" src="<?php echo $userAvatar; ?>" alt="Profile">
            </div>
        </div>
    </header>

    <div class="p-8 max-w-[1400px] mx-auto space-y-8">
        <!-- Welcome Header -->
        <section>
            <h2 class="font-h1 text-primary">Good <?php echo date('H') < 12 ? 'Morning' : (date('H') < 18 ? 'Afternoon' : 'Evening'); ?>, <?php echo explode(' ', $userName)[0]; ?>.</h2>
            <p class="font-body-lg text-on-surface-variant">You have <span class="font-bold text-primary"><?php echo $statusCounts['pending'] ?? 0; ?> pending actions</span> across your assigned case files.</p>
        </section>

        <!-- Urgent Alert Banner -->
        <?php if (!empty($overdueReports)): ?>
        <div class="bg-error-container border-l-4 border-error p-4 flex items-center gap-4 rounded-r-lg shadow-sm">
            <span class="material-symbols-outlined text-on-error-container" style="font-variation-settings: 'FILL' 1;">warning</span>
            <p class="font-body-md text-on-error-container font-medium"><?php echo count($overdueReports); ?> report(s) pending for more than 5 days. Action required immediately to maintain SLA compliance.</p>
            <a href="overdue.php" class="ml-auto text-on-error-container font-button text-sm hover:underline">View Urgent Files</a>
        </div>
        <?php endif; ?>

        <!-- Bento Grid Stats Row -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-xl border border-slate-200 flex flex-col justify-between">
                <span class="text-slate-500 font-caption uppercase mb-4 block">Assigned Reports</span>
                <div class="flex items-end justify-between">
                    <span class="font-h1 leading-none"><?php echo $statusCounts['total'] ?? 0; ?></span>
                    <div class="p-2 bg-blue-50 text-blue-700 rounded-lg">
                        <span class="material-symbols-outlined">folder_shared</span>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl border border-slate-200 flex flex-col justify-between">
                <span class="text-slate-500 font-caption uppercase mb-4 block">Pending Review</span>
                <div class="flex items-end justify-between">
                    <span class="font-h1 leading-none text-error"><?php echo $statusCounts['pending'] ?? 0; ?></span>
                    <div class="p-2 bg-error-container text-error rounded-lg">
                        <span class="material-symbols-outlined">pending_actions</span>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl border border-slate-200 flex flex-col justify-between">
                <span class="text-slate-500 font-caption uppercase mb-4 block">In Progress</span>
                <div class="flex items-end justify-between">
                    <span class="font-h1 leading-none text-secondary"><?php echo ($statusCounts['under_review'] ?? 0) + ($statusCounts['investigation'] ?? 0); ?></span>
                    <div class="p-2 bg-secondary-fixed text-secondary rounded-lg">
                        <span class="material-symbols-outlined">sync</span>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl border border-slate-200 flex flex-col justify-between">
                <span class="text-slate-500 font-caption uppercase mb-4 block">Closed Cases</span>
                <div class="flex items-end justify-between">
                    <span class="font-h1 leading-none text-tertiary-container"><?php echo $statusCounts['closed'] ?? 0; ?></span>
                    <div class="p-2 bg-tertiary-fixed text-tertiary-container rounded-lg">
                        <span class="material-symbols-outlined">task_alt</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Workspace Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Recent Reports Table -->
            <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-h3 text-on-surface">My Recent Reports</h3>
                    <a href="reports.php" class="text-primary font-button text-sm hover:bg-slate-50 px-3 py-1 rounded transition-colors">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="px-6 py-4 font-button text-slate-600 text-xs uppercase tracking-wider">Report ID</th>
                                <th class="px-6 py-4 font-button text-slate-600 text-xs uppercase tracking-wider">Category</th>
                                <th class="px-6 py-4 font-button text-slate-600 text-xs uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 font-button text-slate-600 text-xs uppercase tracking-wider text-center">Days Open</th>
                                <th class="px-6 py-4 font-button text-slate-600 text-xs uppercase tracking-wider text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($recentReports)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                    <span class="material-symbols-outlined text-4xl mb-2">inbox</span>
                                    <p>No reports assigned to you yet.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($recentReports as $report): 
                                    $statusClass = '';
                                    $statusColor = '';
                                    if ($report['status'] == 'Pending') {
                                        $statusClass = 'bg-orange-100 text-orange-800';
                                        $statusColor = 'bg-orange-500';
                                    } elseif ($report['status'] == 'Under_Review' || $report['status'] == 'Investigation') {
                                        $statusClass = 'bg-blue-100 text-blue-800';
                                        $statusColor = 'bg-blue-500';
                                    } else {
                                        $statusClass = 'bg-green-100 text-green-800';
                                        $statusColor = 'bg-green-500';
                                    }
                                    $isOverdue = $report['days_open'] > 5 && $report['status'] != 'Closed';
                                ?>
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="px-6 py-4 font-label-mono text-primary font-bold"><?php echo htmlspecialchars($report['report_id']); ?></td>
                                    <td class="px-6 py-4 text-sm"><?php echo str_replace('_', ' ', $report['category']); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?php echo $statusClass; ?>">
                                            <span class="w-2 h-2 rounded-full <?php echo $statusColor; ?> mr-2"></span>
                                            <?php echo str_replace('_', ' ', $report['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-center font-medium <?php echo $isOverdue ? 'text-error' : ''; ?>">
                                        <?php echo $report['days_open']; ?> days
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="view_report.php?id=<?php echo urlencode($report['report_id']); ?>" class="bg-primary text-white px-4 py-2 rounded font-button text-sm hover:opacity-90 transition-opacity inline-block">Review</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Overdue Widget Sidebar -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white rounded-xl border border-slate-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="font-h3 text-error">Critical Alerts</h3>
                        <span class="material-symbols-outlined text-error">report</span>
                    </div>
                    <?php if (empty($overdueReports)): ?>
                        <p class="text-center text-slate-500 py-8">No critical alerts at this time.</p>
                    <?php else: ?>
                    <ul class="space-y-4">
                        <?php foreach ($overdueReports as $report): ?>
                        <li class="flex items-center gap-4 p-3 rounded-lg border border-error-container bg-error-container/20 group hover:bg-error-container/30 transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-error">error_outline</span>
                            <div class="flex-1">
                                <p class="font-label-mono text-sm font-bold text-on-error-container"><?php echo htmlspecialchars($report['report_id']); ?></p>
                                <p class="text-xs text-on-error-container/80">SLA breached: <?php echo $report['days_open'] - 5; ?>h overdue</p>
                            </div>
                            <a href="view_report.php?id=<?php echo urlencode($report['report_id']); ?>" class="material-symbols-outlined text-error opacity-0 group-hover:opacity-100 transition-opacity">chevron_right</a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <a href="overdue.php" class="block text-center text-primary text-sm mt-4 hover:underline">View All Alerts →</a>
                </div>

                <!-- Credibility Context Card -->
                <div class="bg-primary text-white rounded-xl p-6 relative overflow-hidden">
                    <div class="relative z-10">
                        <h4 class="font-h3 mb-2">Team Score</h4>
                        <p class="text-primary-fixed-dim text-sm mb-6">Aggregate credibility of currently processing reports.</p>
                        <div class="flex items-center gap-4">
                            <span class="font-h1"><?php echo $teamScore; ?><span class="text-lg">%</span></span>
                            <div class="flex-1 h-2 bg-primary-container rounded-full overflow-hidden">
                                <div class="w-[<?php echo $teamScore; ?>%] h-full bg-on-tertiary-container rounded-full"></div>
                            </div>
                        </div>
                    </div>
                    <div class="absolute -right-4 -bottom-4 opacity-10">
                        <span class="material-symbols-outlined text-[120px]">verified_user</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Component -->
    <footer class="w-full border-t border-slate-200 mt-auto bg-white">
        <div class="flex flex-col md:flex-row justify-between items-center py-8 px-8 max-w-[1200px] mx-auto gap-4">
            <p class="font-caption text-slate-500">© <?php echo date('Y'); ?> WhistleTrack Nigeria. Securing the future through transparency.</p>
            <div class="flex gap-6">
                <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4 font-caption" href="#">Privacy Policy</a>
                <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4 font-caption" href="#">Security Commitment</a>
                <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4 font-caption" href="#">Whistleblower Pledge</a>
                <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4 font-caption" href="#">Contact Support</a>
            </div>
        </div>
    </footer>
</main>

<script>
    // Global search functionality
    document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            window.location.href = 'reports.php?search=' + encodeURIComponent(this.value);
        }
    });
</script>
</body>
</html>