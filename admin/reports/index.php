<?php
/**
 * Reports List Page - View and manage all corruption reports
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
require_once __DIR__ . '/../../includes/Report.php';

requireLogin();

$db = Database::getInstance();
$reportModel = new Report();

// Get filter parameters
$status = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$whereConditions = [];
$params = [];

if ($status && $status !== 'all') {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

if ($category && $category !== 'all') {
    $whereConditions[] = "category = ?";
    $params[] = $category;
}

if ($search) {
    $whereConditions[] = "(report_id LIKE ? OR location LIKE ? OR agency_offender LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM reports $whereClause";
$totalResult = $db->fetchOne($countSql, $params);
$totalReports = $totalResult['total'];
$totalPages = ceil($totalReports / $limit);

// Get reports
$sql = "SELECT id, report_id, category, location, status, report_credibility_score, 
               agency_action_credibility, enforcement_escalation_level, 
               assigned_to, submitted_at, updated_at
        FROM reports 
        $whereClause 
        ORDER BY submitted_at DESC 
        LIMIT $limit OFFSET $offset";

$reports = $db->fetchAll($sql, $params);

// Get stats for filter bar
$stats = $reportModel->getStats();

// Get categories for filter
$categories = $db->fetchAll("SELECT DISTINCT category FROM reports ORDER BY category");

// Get staff list for assignment filter
$staffList = $db->fetchAll("SELECT id, username, full_name FROM users WHERE is_active = 1 AND role IN ('staff', 'admin')");

$pageTitle = 'Manage Reports | NPF Integrity';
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
                        "surface": "#f9f9f9",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-surface-variant": "#434652",
                        "outline-variant": "#c3c6d4",
                        "primary-container": "#0d47a1",
                        "error-container": "#ffdad6",
                        "tertiary-fixed": "#a3f69c"
                    },
                    "borderRadius": {
                        "full": "9999px",
                        "lg": "0.5rem",
                        "xl": "0.75rem"
                    },
                    "fontFamily": {
                        "h1": ["Poppins"],
                        "h2": ["Poppins"],
                        "h3": ["Poppins"],
                        "body-md": ["Inter"],
                        "body-sm": ["Inter"],
                        "caption": ["Inter"],
                        "label-mono": ["JetBrains Mono"]
                    },
                    "fontSize": {
                        "h1": ["40px", {"lineHeight": "1.2", "fontWeight": "700"}],
                        "h2": ["32px", {"lineHeight": "1.3", "fontWeight": "600"}],
                        "h3": ["24px", {"lineHeight": "1.4", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}],
                        "caption": ["12px", {"lineHeight": "1.2", "letterSpacing": "0.05em", "fontWeight": "500"}]
                    }
                },
            },
        }
    </script>
<style>
        body { background-color: #f9f9f9; color: #1a1c1c; -webkit-font-smoothing: antialiased; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #d97706; }
        .status-Under_Review { background: #dbeafe; color: #2563eb; }
        .status-Investigation { background: #e0e7ff; color: #4f46e5; }
        .status-Closed { background: #d1fae5; color: #059669; }
        .status-Escalated { background: #fee2e2; color: #dc2626; }
        .btn-icon { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .btn-view { background: #003178; color: white; }
        .btn-edit { background: #f59e0b; color: white; }
        .btn-delete { background: #dc2626; color: white; }
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 8px 12px; background: white; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; }
        .pagination .active { background: #003178; color: white; border-color: #003178; }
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
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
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
        <?php if (hasRole('admin')): ?>
        <a href="../audit/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">history</span>
            <span class="font-sans text-sm tracking-wide">Audit Logs</span>
        </a>
        <?php endif; ?>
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
            <input type="text" name="search" class="bg-transparent border-none focus:ring-0 text-sm w-full font-sans text-slate-600" placeholder="Search report ID, agency, or location..." value="<?php echo htmlspecialchars($search); ?>">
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
                <h2 class="font-h2 text-primary leading-tight">Report Management</h2>
                <p class="text-on-surface-variant font-body-sm">View, filter, and manage all corruption reports</p>
            </div>
            <div class="flex gap-3">
                <a href="export.php" class="px-4 py-2 bg-white border border-outline-variant text-primary font-button text-sm rounded shadow-sm hover:bg-slate-50 transition-colors flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">download</span>
                    Export Reports
                </a>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-primary-container/10 text-primary rounded-lg material-symbols-outlined">description</span>
                    <span class="text-caption text-on-surface-variant uppercase">Total</span>
                </div>
                <h3 class="text-h3 text-primary"><?php echo number_format($stats['total']); ?></h3>
                <p class="text-caption text-slate-500 mt-1">Total Reports</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-error-container/10 text-error rounded-lg material-symbols-outlined">pending</span>
                    <span class="text-caption text-on-surface-variant uppercase">Pending</span>
                </div>
                <h3 class="text-h3 text-error"><?php echo number_format($stats['pending']); ?></h3>
                <p class="text-caption text-slate-500 mt-1">Awaiting Review</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-tertiary-fixed/20 text-tertiary rounded-lg material-symbols-outlined">check_circle</span>
                    <span class="text-caption text-on-surface-variant uppercase">Resolved</span>
                </div>
                <h3 class="text-h3 text-tertiary"><?php echo number_format($stats['closed']); ?></h3>
                <p class="text-caption text-slate-500 mt-1">Closed Cases</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-error-container/10 text-error rounded-lg material-symbols-outlined">warning</span>
                    <span class="text-caption text-on-surface-variant uppercase">Escalated</span>
                </div>
                <h3 class="text-h3 text-error"><?php echo number_format($stats['escalated']); ?></h3>
                <p class="text-caption text-slate-500 mt-1">Needs Attention</p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white border border-outline-variant rounded-lg p-5">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="all">All Status</option>
                        <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Under_Review" <?php echo $status === 'Under_Review' ? 'selected' : ''; ?>>Under Review</option>
                        <option value="Investigation" <?php echo $status === 'Investigation' ? 'selected' : ''; ?>>Investigation</option>
                        <option value="Awaiting_Agency_Response" <?php echo $status === 'Awaiting_Agency_Response' ? 'selected' : ''; ?>>Awaiting Response</option>
                        <option value="Closed" <?php echo $status === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                        <option value="Escalated" <?php echo $status === 'Escalated' ? 'selected' : ''; ?>>Escalated</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Category</label>
                    <select name="category" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category']; ?>" <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo str_replace('_', ' ', $cat['category']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="px-5 py-2 bg-primary text-white rounded-lg font-semibold text-sm">Apply Filters</button>
                    <a href="index.php" class="px-4 py-2 text-slate-500 text-sm">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Reports Table -->
        <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Report ID</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Category</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Location</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Credibility</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Submitted</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($reports)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">No reports found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 font-label-mono text-sm font-semibold text-primary"><?php echo htmlspecialchars($report['report_id']); ?></td>
                                <td class="px-6 py-4 text-sm"><?php echo str_replace('_', ' ', $report['category']); ?></td>
                                <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($report['location']); ?></td>
                                <td class="px-6 py-4">
                                    <span class="status-badge status-<?php echo $report['status']; ?>">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        <?php echo str_replace('_', ' ', $report['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold"><?php echo $report['report_credibility_score'] ?? 'N/A'; ?>/100</span>
                                        <div class="w-16 bg-slate-200 rounded-full h-1.5">
                                            <div class="bg-primary h-1.5 rounded-full" style="width: <?php echo $report['report_credibility_score'] ?? 0; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-500"><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex gap-2">
                                        <a href="view.php?id=<?php echo urlencode($report['report_id']); ?>" class="btn-icon btn-view">
                                            <span class="material-symbols-outlined text-sm">visibility</span> View
                                        </a>
                                        <a href="update.php?id=<?php echo urlencode($report['report_id']); ?>" class="btn-icon btn-edit">
                                            <span class="material-symbols-outlined text-sm">edit</span> Edit
                                        </a>
                                        <?php if (hasRole('admin')): ?>
                                        <a href="delete.php?id=<?php echo urlencode($report['report_id']); ?>" class="btn-icon btn-delete" onclick="return confirm('Are you sure?')">
                                            <span class="material-symbols-outlined text-sm">delete</span>
                                        </a>
                                        <?php endif; ?>
                                    </div>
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
                <a href="?page=<?php echo $page-1; ?>&status=<?php echo urlencode($status); ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>">← Previous</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= min(10, $totalPages); $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>&status=<?php echo urlencode($status); ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>">Next →</a>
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
        <span class="text-[10px] font-label-mono text-slate-400">Total: <?php echo number_format($totalReports); ?> records</span>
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