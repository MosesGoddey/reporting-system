<?php
/**
 * Escalation History - Track all escalated reports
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
$status = $_GET['status'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$whereConditions = [];
$params = [];

if ($status && $status !== 'all') {
    $whereConditions[] = "er.status = ?";
    $params[] = $status;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM escalated_reports er $whereClause";
$totalResult = $db->fetchOne($countSql, $params);
$totalEscalations = $totalResult['total'];
$totalPages = ceil($totalEscalations / $limit);

// Get escalations
$escalations = $db->fetchAll("
    SELECT er.*, r.category, r.location, r.submitted_at, r.status as report_status
    FROM escalated_reports er
    JOIN reports r ON er.report_id = r.report_id
    $whereClause
    ORDER BY er.escalated_at DESC
    LIMIT $limit OFFSET $offset
", $params);

// Get statistics
$stats = $db->fetchOne("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted,
        SUM(CASE WHEN status = 'investigating' THEN 1 ELSE 0 END) as investigating,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
    FROM escalated_reports
");

$pageTitle = 'Escalation History | NPF Integrity';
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
    body { background: #f9f9f9; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; }
    .status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .status-pending { background: #fef3c7; color: #d97706; }
    .status-accepted { background: #dbeafe; color: #2563eb; }
    .status-investigating { background: #e0e7ff; color: #4f46e5; }
    .status-closed { background: #d1fae5; color: #059669; }
    .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
    .pagination a, .pagination span { padding: 8px 12px; background: white; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; color: #374151; }
    .pagination .active { background: #003178; color: white; }
</style>
</head>
<body>

<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-2xl font-black text-primary">NPF Integrity</h1></div>
    <nav class="flex-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600">📊 Dashboard</a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600">📋 Reports</a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600">⚖️ Enforcement</a>
        <a href="history.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary">📜 Escalation History</a>
    </nav>
    <div class="px-6 mt-auto">
        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
            <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
            <div><p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p></div>
        </div>
    </div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <h1 class="text-xl font-bold text-primary">Escalation History</h1>
    <a href="index.php" class="text-slate-500">← Back to Dashboard</a>
</header>

<main class="ml-64 pt-16 min-h-screen pb-16">
    <div class="p-6 max-w-[1400px] mx-auto space-y-6">
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="bg-white p-4 border rounded-lg text-center"><p class="text-2xl font-bold text-primary"><?php echo $stats['total']; ?></p><p class="text-xs">Total Escalations</p></div>
            <div class="bg-white p-4 border rounded-lg text-center"><p class="text-2xl font-bold text-yellow-600"><?php echo $stats['pending']; ?></p><p class="text-xs">Pending Review</p></div>
            <div class="bg-white p-4 border rounded-lg text-center"><p class="text-2xl font-bold text-blue-600"><?php echo $stats['accepted']; ?></p><p class="text-xs">Accepted</p></div>
            <div class="bg-white p-4 border rounded-lg text-center"><p class="text-2xl font-bold text-purple-600"><?php echo $stats['investigating']; ?></p><p class="text-xs">Investigating</p></div>
            <div class="bg-white p-4 border rounded-lg text-center"><p class="text-2xl font-bold text-green-600"><?php echo $stats['closed']; ?></p><p class="text-xs">Closed</p></div>
        </div>
        
        <!-- Filters -->
        <div class="bg-white border rounded-lg p-4">
            <form method="GET" class="flex gap-4 items-end">
                <div>
                    <label class="text-xs font-semibold text-slate-500">Status</label>
                    <select name="status" class="p-2 border rounded-lg text-sm">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="accepted">Accepted</option>
                        <option value="investigating">Investigating</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div><button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg text-sm">Filter</button></div>
            </form>
        </div>
        
        <!-- Escalations Table -->
        <div class="bg-white border rounded-lg overflow-hidden">
            <table class="w-full">
                <thead class="bg-slate-50">
                    <tr><th class="px-6 py-3 text-left text-xs font-bold text-slate-500">Report ID</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500">Escalated To</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500">Reason</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500">Status</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500">External Case #</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500">Escalated On</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500">Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($escalations as $esc): ?>
                    <tr class="border-b hover:bg-slate-50">
                        <td class="px-6 py-3 font-mono text-sm"><?php echo htmlspecialchars($esc['report_id']); ?></td>
                        <td class="px-6 py-3 text-sm"><?php echo htmlspecialchars($esc['escalated_to_agency']); ?></td>
                        <td class="px-6 py-3 text-sm"><?php echo htmlspecialchars(substr($esc['escalation_reason'], 0, 50)); ?>...</td>
                        <td class="px-6 py-3"><span class="status-badge status-<?php echo $esc['status']; ?>"><?php echo ucfirst($esc['status']); ?></span></td>
                        <td class="px-6 py-3 text-sm"><?php echo $esc['external_case_number'] ?? '—'; ?></td>
                        <td class="px-6 py-3 text-sm"><?php echo date('M d, Y', strtotime($esc['escalated_at'])); ?></td>
                        <td class="px-6 py-3"><a href="../reports/view.php?id=<?php echo urlencode($esc['report_id']); ?>" class="text-primary text-sm">View →</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?><a href="?page=<?php echo $page-1; ?>">← Prev</a><?php endif; ?>
            <?php for ($i = 1; $i <= min(10, $totalPages); $i++): ?>
                <?php if ($i == $page): ?><span class="active"><?php echo $i; ?></span><?php else: ?><a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?><a href="?page=<?php echo $page+1; ?>">Next →</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

</body>
</html>