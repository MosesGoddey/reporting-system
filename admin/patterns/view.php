<?php
/**
 * View Pattern Details - Show pattern information and related reports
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

$patternId = (int)($_GET['id'] ?? 0);
if (!$patternId) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance();
$pattern = $db->fetchOne("SELECT * FROM pattern_alerts WHERE id = ?", [$patternId]);

if (!$pattern) {
    header('Location: index.php?error=notfound');
    exit;
}

// Get related reports based on pattern type
$relatedReports = [];
if ($pattern['pattern_type'] === 'repeat_offender') {
    $relatedReports = $db->fetchAll(
        "SELECT report_id, category, location, status, report_credibility_score, submitted_at 
         FROM reports 
         WHERE agency_offender LIKE ? 
         ORDER BY submitted_at DESC 
         LIMIT 20",
        ['%' . addslashes($pattern['entity_name']) . '%']
    );
} elseif ($pattern['pattern_type'] === 'hotspot') {
    $relatedReports = $db->fetchAll(
        "SELECT report_id, category, location, status, report_credibility_score, submitted_at 
         FROM reports 
         WHERE location LIKE ? 
         ORDER BY submitted_at DESC 
         LIMIT 20",
        ['%' . addslashes($pattern['entity_name']) . '%']
    );
} elseif ($pattern['pattern_type'] === 'systemic_failure') {
    $relatedReports = $db->fetchAll(
        "SELECT report_id, category, location, status, report_credibility_score, submitted_at 
         FROM reports 
         WHERE category = ? 
         ORDER BY submitted_at DESC 
         LIMIT 20",
        [$pattern['entity_name']]
    );
}

$pageTitle = 'Pattern Details | ' . ucwords(str_replace('_', ' ', $pattern['pattern_type']));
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
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .severity-critical { background: #dc2626; color: white; }
    .severity-high { background: #f97316; color: white; }
    .severity-medium { background: #fbbf24; color: #92400e; }
    .btn { padding: 8px 20px; border-radius: 8px; font-weight: 600; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .btn-primary { background: #0a2647; color: white; }
    .btn-warning { background: #f59e0b; color: white; }
    .btn-success { background: #059669; color: white; }
    .status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .status-active { background: #fee2e2; color: #dc2626; }
    .status-investigating { background: #fef3c7; color: #d97706; }
    .status-resolved { background: #d1fae5; color: #059669; }
</style>
</head>
<body>

<!-- Sidebar Navigation (simplified) -->
<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="text-2xl font-black text-primary">NPF Integrity</h1>
        </div>
    </div>
    <nav class="flex-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200">📊 Dashboard</a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200">📋 Reports</a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary">🔍 Patterns</a>
    </nav>
    <div class="px-6 mt-auto">
        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
            <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
            <div>
                <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] text-slate-500"><?php echo strtoupper($userRole); ?></p>
            </div>
        </div>
    </div>
</aside>

<!-- Top Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div>
        <h1 class="text-xl font-bold text-primary">Pattern Analysis</h1>
        <p class="text-xs text-slate-500">ID: #<?php echo $patternId; ?></p>
    </div>
    <div class="flex items-center gap-4">
        <a href="index.php" class="text-slate-500 hover:text-primary">← Back to Patterns</a>
        <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
    </div>
</header>

<!-- Main Content -->
<main class="ml-64 pt-20 min-h-screen pb-16">
    <div class="max-w-[1200px] mx-auto px-6 space-y-6">
        
        <!-- Pattern Header Card -->
        <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-[#0a2647] to-[#144272]">
                <div class="flex justify-between items-center flex-wrap gap-4">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <span class="material-symbols-outlined text-[#f59e0b] text-3xl">
                                <?php echo $pattern['pattern_type'] === 'repeat_offender' ? 'corporate_fare' : ($pattern['pattern_type'] === 'hotspot' ? 'location_on' : 'warning'); ?>
                            </span>
                            <h2 class="text-2xl font-bold text-white">
                                <?php echo ucwords(str_replace('_', ' ', $pattern['pattern_type'])); ?>
                            </h2>
                            <span class="status-badge status-<?php echo $pattern['status']; ?>">
                                <?php echo ucfirst($pattern['status']); ?>
                            </span>
                        </div>
                        <p class="text-white/80"><?php echo htmlspecialchars($pattern['entity_name']); ?></p>
                    </div>
                    <div class="flex gap-3">
                        <?php if ($pattern['status'] === 'active'): ?>
                            <a href="investigate.php?id=<?php echo $pattern['id']; ?>" class="btn btn-warning">
                                <span class="material-symbols-outlined text-sm">search</span> Mark Investigating
                            </a>
                        <?php elseif ($pattern['status'] === 'investigating'): ?>
                            <a href="resolve.php?id=<?php echo $pattern['id']; ?>" class="btn btn-success">
                                <span class="material-symbols-outlined text-sm">check_circle</span> Mark Resolved
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="text-center p-3 bg-slate-50 rounded-lg">
                        <p class="text-3xl font-bold text-primary"><?php echo $pattern['report_count']; ?></p>
                        <p class="text-xs text-slate-500">Total Reports</p>
                    </div>
                    <div class="text-center p-3 bg-slate-50 rounded-lg">
                        <p class="text-sm font-mono"><?php echo date('M d, Y', strtotime($pattern['first_report_date'])); ?></p>
                        <p class="text-xs text-slate-500">First Detected</p>
                    </div>
                    <div class="text-center p-3 bg-slate-50 rounded-lg">
                        <p class="text-sm font-mono"><?php echo date('M d, Y', strtotime($pattern['last_report_date'])); ?></p>
                        <p class="text-xs text-slate-500">Last Report</p>
                    </div>
                    <div class="text-center p-3 bg-slate-50 rounded-lg">
                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold severity-<?php echo $pattern['severity']; ?>">
                            <?php echo ucfirst($pattern['severity']); ?> Severity
                        </span>
                    </div>
                </div>
                
                <?php if ($pattern['resolution_note']): ?>
                <div class="mt-4 p-4 bg-green-50 border-l-4 border-green-500 rounded">
                    <p class="text-sm font-semibold text-green-700 mb-1">Resolution Notes</p>
                    <p class="text-sm text-green-600"><?php echo htmlspecialchars($pattern['resolution_note']); ?></p>
                    <p class="text-xs text-green-500 mt-2">Resolved on: <?php echo date('M d, Y', strtotime($pattern['resolved_at'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Related Reports -->
        <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined">description</span>
                    Related Reports (<?php echo count($relatedReports); ?>)
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Report ID</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Category</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Location</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Credibility</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Submitted</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($relatedReports)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-slate-500">No related reports found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($relatedReports as $report): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3 font-mono text-sm"><?php echo htmlspecialchars($report['report_id']); ?></td>
                                <td class="px-6 py-3 text-sm"><?php echo str_replace('_', ' ', $report['category']); ?></td>
                                <td class="px-6 py-3 text-sm"><?php echo htmlspecialchars($report['location']); ?></td>
                                <td class="px-6 py-3">
                                    <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">
                                        <?php echo str_replace('_', ' ', $report['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-sm"><?php echo $report['report_credibility_score'] ?? 'N/A'; ?>/100</td>
                                <td class="px-6 py-3 text-sm text-slate-500"><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                                <td class="px-6 py-3">
                                    <a href="../reports/view.php?id=<?php echo urlencode($report['report_id']); ?>" class="text-primary hover:underline text-sm">View →</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

</body>
</html>