<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cso') {
    header('Location: login.php'); exit;
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/Security.php';

$db = Database::getInstance();
$orgName = $_SESSION['agency_name'] ?? 'CSO';

$monthlyTrend = $db->fetchAll("
    SELECT DATE_FORMAT(submitted_at, '%b %Y') as month,
           COUNT(*) as total,
           SUM(CASE WHEN status='Closed' THEN 1 ELSE 0 END) as closed,
           SUM(CASE WHEN status='Escalated' THEN 1 ELSE 0 END) as escalated
    FROM reports
    WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(submitted_at, '%Y-%m')
    ORDER BY submitted_at ASC
");

$categoryTrend = $db->fetchAll("
    SELECT category, COUNT(*) as c,
           AVG(report_credibility_score) as avg_score
    FROM reports GROUP BY category ORDER BY c DESC
");

$overallStats = $db->fetchOne("
    SELECT COUNT(*) as total,
           AVG(report_credibility_score) as avg_score,
           SUM(CASE WHEN status='Closed' THEN 1 ELSE 0 END) as closed,
           SUM(CASE WHEN status='Escalated' THEN 1 ELSE 0 END) as escalated,
           SUM(CASE WHEN enforcement_escalation_level != 'None' THEN 1 ELSE 0 END) as had_enforcement
    FROM reports
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Trend Analysis – CSO Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;background:#f5f3ff;}.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;}</style>
</head>
<body class="text-gray-800">
<aside class="fixed top-0 left-0 h-screen w-64 bg-purple-900 text-white flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-xl font-bold">CSO Portal</h1><p class="text-xs text-purple-400"><?php echo htmlspecialchars($orgName); ?></p></div>
    <nav class="flex-1 space-y-1 px-3">
        <a href="index.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">dashboard</span>Dashboard</a>
        <a href="agency_scorecard.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">leaderboard</span>Agency Scorecard</a>
        <a href="submit_observation.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">edit_note</span>Submit Observation</a>
        <a href="observations.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">article</span>My Observations</a>
        <a href="trends.php" class="flex items-center gap-3 px-3 py-3 bg-purple-800 rounded-lg text-white font-semibold text-sm"><span class="material-symbols-outlined text-base">trending_up</span>Trend Analysis</a>
    </nav>
    <div class="px-6 mt-auto"><a href="logout.php" class="flex items-center gap-2 text-purple-300 text-sm py-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a></div>
</aside>
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex items-center px-8">
    <div>
        <h2 class="font-bold text-gray-800 text-lg">Corruption Trend Analysis</h2>
        <p class="text-xs text-gray-500">12-month longitudinal data for advocacy and research use</p>
    </div>
</header>
<main class="ml-64 pt-20 pb-12 min-h-screen px-8">
    <!-- Summary Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-5 mb-8">
        <?php $e = $overallStats; ?>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm text-center">
            <p class="text-3xl font-bold text-purple-700"><?php echo number_format($e['total']); ?></p>
            <p class="text-xs text-gray-500 mt-1">Total Reports</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm text-center">
            <p class="text-3xl font-bold text-green-600"><?php echo number_format($e['closed']); ?></p>
            <p class="text-xs text-gray-500 mt-1">Cases Resolved</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm text-center">
            <p class="text-3xl font-bold text-red-600"><?php echo number_format($e['escalated']); ?></p>
            <p class="text-xs text-gray-500 mt-1">Escalated to EFCC/ICPC</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm text-center">
            <p class="text-3xl font-bold text-orange-600"><?php echo number_format($e['had_enforcement']); ?></p>
            <p class="text-xs text-gray-500 mt-1">Enforcement Actions Taken</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Monthly Trend -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="font-bold text-gray-800 mb-4">Monthly Reporting Volume (Last 12 Months)</h3>
            <?php $maxM = max(array_column($monthlyTrend, 'total')) ?: 1; ?>
            <?php foreach ($monthlyTrend as $m): ?>
            <div class="mb-3">
                <div class="flex justify-between text-xs text-gray-500 mb-1">
                    <span><?php echo $m['month']; ?></span>
                    <span><?php echo $m['total']; ?> total · <?php echo $m['closed']; ?> closed · <?php echo $m['escalated']; ?> escalated</span>
                </div>
                <div class="h-3 bg-gray-100 rounded-full flex overflow-hidden">
                    <div class="bg-green-400 h-full" style="width:<?php echo round(($m['closed']/$m['total'])*100, 1); ?>%" title="Closed"></div>
                    <div class="bg-red-400 h-full" style="width:<?php echo round(($m['escalated']/$m['total'])*100, 1); ?>%" title="Escalated"></div>
                    <div class="bg-purple-200 h-full flex-1" title="Other"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="flex gap-4 mt-3 text-xs text-gray-500">
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-green-400 rounded-sm inline-block"></span>Closed</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-red-400 rounded-sm inline-block"></span>Escalated</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-purple-200 rounded-sm inline-block"></span>In Progress</span>
            </div>
        </div>

        <!-- Category Analysis -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="font-bold text-gray-800 mb-4">Category Analysis with Average Report Quality</h3>
            <?php $maxC = $categoryTrend[0]['c'] ?? 1; ?>
            <?php foreach ($categoryTrend as $cat): ?>
            <div class="mb-4">
                <div class="flex justify-between text-sm mb-1">
                    <span class="font-medium text-gray-700"><?php echo str_replace('_', ' ', $cat['category']); ?></span>
                    <span class="text-xs text-gray-500"><?php echo $cat['c']; ?> reports · avg score: <strong><?php echo round($cat['avg_score']); ?>/100</strong></span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full">
                    <div class="h-2 bg-purple-500 rounded-full" style="width:<?php echo round(($cat['c']/$maxC)*100); ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="mt-6 bg-purple-50 border border-purple-200 rounded-xl p-5 text-sm text-purple-800">
        <strong>Research Note:</strong> This data is aggregated and anonymised. No personally identifiable information is included.
        CSO members may use this data for advocacy reports, academic research, or policy submissions.
        Please cite: "Anti-Corruption Reporting System, <?php echo date('Y'); ?>, Nigeria."
    </div>
</main>
</body>
</html>
