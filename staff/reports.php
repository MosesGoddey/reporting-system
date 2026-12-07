<?php
/**
 * Staff Reports - List all assigned reports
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

// Get filter parameters
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$whereConditions = ["assigned_to = ?"];
$params = [$userId];

if ($status && $status !== 'all') {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

if ($search) {
    $whereConditions[] = "(report_id LIKE ? OR location LIKE ? OR category LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = "WHERE " . implode(" AND ", $whereConditions);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM reports $whereClause";
$totalResult = $db->fetchOne($countSql, $params);
$totalReports = $totalResult['total'];
$totalPages = ceil($totalReports / $limit);

// Get reports
$sql = "SELECT report_id, category, location, status, report_credibility_score, 
               submitted_at, DATEDIFF(NOW(), submitted_at) as days_open
        FROM reports 
        $whereClause 
        ORDER BY 
            CASE status 
                WHEN 'Pending' THEN 1 
                WHEN 'Under_Review' THEN 2 
                ELSE 3 
            END ASC,
            submitted_at DESC 
        LIMIT $limit OFFSET $offset";

$reports = $db->fetchAll($sql, $params);

// Get status counts for filter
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

$pageTitle = 'My Reports | NPF Staff';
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
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        body { background-color: #f9f9f9; }
        .status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #d97706; }
        .status-Under_Review { background: #dbeafe; color: #2563eb; }
        .status-Investigation { background: #e0e7ff; color: #4f46e5; }
        .status-Closed { background: #d1fae5; color: #059669; }
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 8px 12px; background: white; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; }
        .pagination .active { background: #003178; color: white; border-color: #003178; }
    </style>
</head>
<body class="font-body-md text-on-surface">

<!-- SideNavBar -->
<aside class="h-screen w-64 border-r fixed left-0 top-0 bg-slate-50 border-slate-200 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="font-h3 text-primary leading-tight">NPF Staff</h1>
        </div>
        <p class="font-caption text-slate-500 uppercase tracking-wider mt-1">Nigeria Police Force</p>
    </div>
    <nav class="flex-1 px-3 space-y-1">
        <a href="index.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-body-sm">Dashboard</span>
        </a>
        <a href="reports.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-100 text-primary font-semibold border-r-4 border-primary transition-all duration-200">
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

<!-- Main Content -->
<main class="ml-64 min-h-screen">
    <header class="h-16 flex items-center justify-between px-8 bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="flex items-center gap-4">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">search</span>
                <form method="GET" class="inline">
                    <input name="search" class="pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none w-64 bg-slate-50" placeholder="Search reports..." type="text" value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right">
                <p class="font-body-sm font-semibold text-on-surface"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] uppercase font-bold text-slate-500"><?php echo htmlspecialchars($userRank); ?></p>
            </div>
            <img class="w-10 h-10 rounded-full object-cover border border-slate-200" src="<?php echo $userAvatar; ?>" alt="Profile">
        </div>
    </header>

    <div class="p-8 max-w-[1400px] mx-auto space-y-8">
        <!-- Page Header -->
        <div>
            <h2 class="font-h1 text-primary">My Assigned Reports</h2>
            <p class="font-body-lg text-on-surface-variant">View and manage all reports assigned to you</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <p class="text-2xl font-bold text-primary"><?php echo $statusCounts['total'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">Total Assigned</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <p class="text-2xl font-bold text-orange-600"><?php echo $statusCounts['pending'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">Pending</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <p class="text-2xl font-bold text-blue-600"><?php echo $statusCounts['under_review'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">Under Review</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <p class="text-2xl font-bold text-purple-600"><?php echo $statusCounts['investigation'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">Investigation</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <p class="text-2xl font-bold text-green-600"><?php echo $statusCounts['closed'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">Closed</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                    <select name="status" class="p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="all">All Status</option>
                        <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Under_Review" <?php echo $status === 'Under_Review' ? 'selected' : ''; ?>>Under Review</option>
                        <option value="Investigation" <?php echo $status === 'Investigation' ? 'selected' : ''; ?>>Investigation</option>
                        <option value="Closed" <?php echo $status === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg text-sm">Apply Filter</button>
                    <a href="reports.php" class="px-4 py-2 text-slate-500 text-sm">Reset</a>
                </div>
            </form>
        </div>

        <!-- Reports Table -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase">Report ID</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase">Category</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase">Location</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase">Credibility</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase">Days Open</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($reports)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">No reports found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report): 
                                $isOverdue = $report['days_open'] > 7 && $report['status'] != 'Closed';
                            ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 font-mono text-sm font-semibold text-primary"><?php echo htmlspecialchars($report['report_id']); ?></td>
                                <td class="px-6 py-4 text-sm"><?php echo str_replace('_', ' ', $report['category']); ?></td>
                                <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($report['location']); ?></td>
                                <td class="px-6 py-4">
                                    <span class="status-badge status-<?php echo $report['status']; ?>">
                                        <?php echo str_replace('_', ' ', $report['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm"><?php echo $report['report_credibility_score'] ?? 'N/A'; ?>/100</td>
                                <td class="px-6 py-4 text-sm <?php echo $isOverdue ? 'text-red-600 font-bold' : 'text-slate-500'; ?>">
                                    <?php echo $report['days_open']; ?> days
                                </td>
                                <td class="px-6 py-4">
                                    <a href="view_report.php?id=<?php echo urlencode($report['report_id']); ?>" class="bg-primary text-white px-4 py-2 rounded-lg text-sm hover:opacity-90">View</a>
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
                <a href="?page=<?php echo $page-1; ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>">← Previous</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= min(10, $totalPages); $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>">Next →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <footer class="w-full border-t border-slate-200 bg-white">
        <div class="flex flex-col md:flex-row justify-between items-center py-6 px-8 max-w-[1400px] mx-auto gap-4">
            <p class="text-xs text-slate-500">© <?php echo date('Y'); ?> NPF Integrity Commission • Staff Portal</p>
            <div class="flex gap-6">
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Privacy Policy</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Security Commitment</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Contact Support</a>
            </div>
        </div>
    </footer>
</main>

</body>
</html>