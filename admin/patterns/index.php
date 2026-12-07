<?php
/**
 * Pattern Alerts List - View all detected corruption patterns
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

requireLogin();

$db = Database::getInstance();

// Get filter parameters
$severity = $_GET['severity'] ?? '';
$patternType = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$whereConditions = [];
$params = [];

if ($severity && $severity !== 'all') {
    $whereConditions[] = "severity = ?";
    $params[] = $severity;
}

if ($patternType && $patternType !== 'all') {
    $whereConditions[] = "pattern_type = ?";
    $params[] = $patternType;
}

if ($status && $status !== 'all') {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM pattern_alerts $whereClause";
$totalResult = $db->fetchOne($countSql, $params);
$totalAlerts = $totalResult['total'];
$totalPages = ceil($totalAlerts / $limit);

// Get pattern alerts
$sql = "SELECT * FROM pattern_alerts 
        $whereClause 
        ORDER BY 
            CASE severity 
                WHEN 'critical' THEN 1 
                WHEN 'high' THEN 2 
                WHEN 'medium' THEN 3 
                ELSE 4 
            END ASC,
            created_at DESC 
        LIMIT $limit OFFSET $offset";

$alerts = $db->fetchAll($sql, $params);

// Get statistics
$stats = $db->fetchAll("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical,
        SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high,
        SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) as medium,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN status = 'investigating' THEN 1 ELSE 0 END) as investigating,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
    FROM pattern_alerts
");

$stats = $stats[0] ?? ['total' => 0, 'critical' => 0, 'high' => 0, 'medium' => 0, 'active' => 0, 'investigating' => 0, 'resolved' => 0];

$pageTitle = 'Pattern Alerts | NPF Integrity';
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 20px; }
        .severity-critical { background: #dc2626; color: white; }
        .severity-high { background: #f97316; color: white; }
        .severity-medium { background: #fbbf24; color: #92400e; }
        .severity-low { background: #10b981; color: white; }
        .status-active { background: #fee2e2; color: #dc2626; }
        .status-investigating { background: #fef3c7; color: #d97706; }
        .status-resolved { background: #d1fae5; color: #059669; }
        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .btn-icon { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .btn-view { background: #0a2647; color: white; }
        .btn-investigate { background: #f59e0b; color: white; }
        .btn-resolve { background: #059669; color: white; }
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 8px 12px; background: white; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; }
        .pagination .active { background: #003178; color: white; border-color: #003178; }
        .pattern-card { transition: all 0.2s; }
        .pattern-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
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
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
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
            <input type="text" name="search" class="bg-transparent border-none focus:ring-0 text-sm w-full font-sans text-slate-600" placeholder="Search patterns by entity name..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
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
                <h2 class="font-h2 text-primary leading-tight">Pattern Detection</h2>
                <p class="text-on-surface-variant font-body-sm">AI-powered detection of repeat offenders, corruption hotspots, and systemic failures</p>
            </div>
            <div class="flex gap-3">
                <button onclick="location.reload()" class="px-4 py-2 bg-white border border-outline-variant text-primary font-button text-sm rounded shadow-sm hover:bg-slate-50 transition-colors flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">refresh</span>
                    Refresh
                </button>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-primary-container/10 text-primary rounded-lg material-symbols-outlined">analytics</span>
                </div>
                <h3 class="text-3xl font-bold text-primary"><?php echo $stats['total']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Total Patterns</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-error/10 text-error rounded-lg material-symbols-outlined">warning</span>
                </div>
                <h3 class="text-3xl font-bold text-error"><?php echo $stats['critical']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Critical Alerts</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-orange-100 text-orange-600 rounded-lg material-symbols-outlined">priority_high</span>
                </div>
                <h3 class="text-3xl font-bold text-orange-600"><?php echo $stats['high']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">High Severity</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-tertiary-fixed/20 text-tertiary rounded-lg material-symbols-outlined">check_circle</span>
                </div>
                <h3 class="text-3xl font-bold text-tertiary"><?php echo $stats['resolved']; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Resolved</p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white border border-outline-variant rounded-lg p-5">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[140px]">
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Severity</label>
                    <select name="severity" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="all">All Severity</option>
                        <option value="critical" <?php echo $severity === 'critical' ? 'selected' : ''; ?>>Critical</option>
                        <option value="high" <?php echo $severity === 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="medium" <?php echo $severity === 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="low" <?php echo $severity === 'low' ? 'selected' : ''; ?>>Low</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[140px]">
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Pattern Type</label>
                    <select name="type" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="all">All Types</option>
                        <option value="repeat_offender" <?php echo $patternType === 'repeat_offender' ? 'selected' : ''; ?>>Repeat Offender</option>
                        <option value="hotspot" <?php echo $patternType === 'hotspot' ? 'selected' : ''; ?>>Corruption Hotspot</option>
                        <option value="systemic_failure" <?php echo $patternType === 'systemic_failure' ? 'selected' : ''; ?>>Systemic Failure</option>
                        <option value="agency_pattern" <?php echo $patternType === 'agency_pattern' ? 'selected' : ''; ?>>Agency Pattern</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[140px]">
                    <label class="block text-caption font-semibold text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full p-2 border border-slate-300 rounded-lg text-sm">
                        <option value="all">All Status</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="investigating" <?php echo $status === 'investigating' ? 'selected' : ''; ?>>Investigating</option>
                        <option value="resolved" <?php echo $status === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="px-5 py-2 bg-primary text-white rounded-lg font-semibold text-sm">Apply Filters</button>
                    <a href="index.php" class="px-4 py-2 text-slate-500 text-sm">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Pattern Alerts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <?php if (empty($alerts)): ?>
                <div class="col-span-2 bg-white border border-outline-variant rounded-lg p-12 text-center">
                    <span class="material-symbols-outlined text-5xl text-slate-300">analytics</span>
                    <p class="text-slate-500 mt-3">No pattern alerts found</p>
                </div>
            <?php else: ?>
                <?php foreach ($alerts as $alert): 
                    $severityColor = '';
                    $severityBg = '';
                    switch($alert['severity']) {
                        case 'critical':
                            $severityColor = 'text-red-700';
                            $severityBg = 'bg-red-50 border-l-4 border-red-500';
                            break;
                        case 'high':
                            $severityColor = 'text-orange-700';
                            $severityBg = 'bg-orange-50 border-l-4 border-orange-500';
                            break;
                        case 'medium':
                            $severityColor = 'text-yellow-700';
                            $severityBg = 'bg-yellow-50 border-l-4 border-yellow-500';
                            break;
                        default:
                            $severityColor = 'text-green-700';
                            $severityBg = 'bg-green-50 border-l-4 border-green-500';
                    }
                    
                    $statusText = ucfirst($alert['status']);
                    $statusClass = '';
                    if ($alert['status'] === 'active') $statusClass = 'status-active';
                    elseif ($alert['status'] === 'investigating') $statusClass = 'status-investigating';
                    else $statusClass = 'status-resolved';
                ?>
                <div class="pattern-card bg-white border border-outline-variant rounded-lg overflow-hidden">
                    <div class="<?php echo $severityBg; ?> p-4">
                        <div class="flex justify-between items-start">
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="badge severity-<?php echo $alert['severity']; ?>">
                                        <?php echo ucfirst($alert['severity']); ?>
                                    </span>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo $statusText; ?>
                                    </span>
                                </div>
                                <h3 class="text-lg font-bold <?php echo $severityColor; ?>">
                                    <?php echo ucwords(str_replace('_', ' ', $alert['pattern_type'])); ?>
                                </h3>
                                <p class="text-sm font-semibold text-slate-800 mt-1">
                                    <?php echo htmlspecialchars($alert['entity_name']); ?>
                                </p>
                            </div>
                            <span class="material-symbols-outlined text-3xl text-slate-300">
                                <?php echo $alert['pattern_type'] === 'repeat_offender' ? 'corporate_fare' : ($alert['pattern_type'] === 'hotspot' ? 'location_on' : 'warning'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="p-4">
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <div class="text-center p-2 bg-slate-50 rounded">
                                <p class="text-2xl font-bold text-primary"><?php echo $alert['report_count']; ?></p>
                                <p class="text-xs text-slate-500">Related Reports</p>
                            </div>
                            <div class="text-center p-2 bg-slate-50 rounded">
                                <p class="text-xs font-mono"><?php echo date('M d, Y', strtotime($alert['first_report_date'])); ?></p>
                                <p class="text-xs text-slate-500">to</p>
                                <p class="text-xs font-mono"><?php echo date('M d, Y', strtotime($alert['last_report_date'])); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex gap-2">
                            <a href="view.php?id=<?php echo $alert['id']; ?>" class="flex-1 btn-icon btn-view justify-center">
                                <span class="material-symbols-outlined text-sm">visibility</span> View Details
                            </a>
                            <?php if ($alert['status'] === 'active'): ?>
                                <a href="investigate.php?id=<?php echo $alert['id']; ?>" class="btn-icon btn-investigate">
                                    <span class="material-symbols-outlined text-sm">search</span>
                                </a>
                            <?php elseif ($alert['status'] === 'investigating'): ?>
                                <a href="resolve.php?id=<?php echo $alert['id']; ?>" class="btn-icon btn-resolve">
                                    <span class="material-symbols-outlined text-sm">check_circle</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&severity=<?php echo urlencode($severity); ?>&type=<?php echo urlencode($patternType); ?>&status=<?php echo urlencode($status); ?>">← Previous</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= min(10, $totalPages); $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&severity=<?php echo urlencode($severity); ?>&type=<?php echo urlencode($patternType); ?>&status=<?php echo urlencode($status); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>&severity=<?php echo urlencode($severity); ?>&type=<?php echo urlencode($patternType); ?>&status=<?php echo urlencode($status); ?>">Next →</a>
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
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Auto-Detection Active</span>
        </div>
        <span class="text-[10px] font-label-mono text-slate-400">Last scan: <?php echo date('M d, Y H:i'); ?></span>
    </div>
    <div class="flex items-center gap-6">
        <span class="text-[10px] text-slate-400 font-medium italic">© 2025 NPF Integrity Commission • Confidential</span>
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-sm text-slate-400">encrypted</span>
            <span class="text-[10px] font-bold text-slate-400 uppercase">AI Pattern Analysis</span>
        </div>
    </div>
</footer>

</body>
</html>