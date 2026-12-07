<?php
/**
 * CSO Dashboard - Civil Society monitoring of anti-corruption system performance
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cso') {
    header('Location: login.php'); exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/Security.php';

$db = Database::getInstance();
$userName   = $_SESSION['full_name'] ?? 'CSO Monitor';
$orgName    = $_SESSION['agency_name'] ?? 'Civil Society Organization';

// System-wide statistics (no personal data)
$totalReports     = $db->fetchOne("SELECT COUNT(*) as c FROM reports")['c'];
$closedReports    = $db->fetchOne("SELECT COUNT(*) as c FROM reports WHERE status = 'Closed'")['c'];
$escalatedReports = $db->fetchOne("SELECT COUNT(*) as c FROM reports WHERE status = 'Escalated'")['c'];
$pendingReports   = $db->fetchOne("SELECT COUNT(*) as c FROM reports WHERE status = 'Pending'")['c'];

// Agency response compliance rate
$agencyCompliance = $db->fetchOne("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN agency_acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged,
        SUM(CASE WHEN agency_final_disposition IS NOT NULL THEN 1 ELSE 0 END) as final_disposed,
        SUM(CASE WHEN enforcement_escalation_level = 'Escalated' THEN 1 ELSE 0 END) as escalated_count
    FROM reports WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
");
$ackRate   = $agencyCompliance['total'] > 0 ? round(($agencyCompliance['acknowledged'] / $agencyCompliance['total']) * 100) : 0;
$closeRate = $totalReports > 0 ? round(($closedReports / $totalReports) * 100) : 0;

// Average resolution time
$avgRes = $db->fetchOne("SELECT AVG(DATEDIFF(updated_at, submitted_at)) as avg FROM reports WHERE status = 'Closed'");
$avgResolutionDays = round($avgRes['avg'] ?? 0);

// Category breakdown
$categories = $db->fetchAll("SELECT category, COUNT(*) as c FROM reports GROUP BY category ORDER BY c DESC LIMIT 7");

// Monthly trends
$monthlyTrend = $db->fetchAll("
    SELECT DATE_FORMAT(submitted_at, '%b %Y') as month, COUNT(*) as c
    FROM reports WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(submitted_at, '%Y-%m') ORDER BY submitted_at ASC
");

// Agency compliance scorecard
$agencyScores = $db->fetchAll("
    SELECT agency_offender,
           COUNT(*) as reports,
           SUM(CASE WHEN agency_acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as ack,
           SUM(CASE WHEN agency_final_disposition IS NOT NULL THEN 1 ELSE 0 END) as disposed,
           SUM(CASE WHEN enforcement_escalation_level = 'Escalated' THEN 1 ELSE 0 END) as escalated
    FROM reports
    GROUP BY agency_offender
    ORDER BY reports DESC
    LIMIT 10
");

// CSO observations
$myObservations = $db->fetchAll(
    "SELECT * FROM cso_observations WHERE cso_user_id = ? ORDER BY created_at DESC LIMIT 5",
    [$_SESSION['user_id']]
);

// Active pattern alerts (public info)
$patternAlerts = $db->fetchAll(
    "SELECT * FROM pattern_alerts WHERE status = 'active' ORDER BY severity DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>CSO Dashboard – Anti-Corruption Monitoring</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>
body{font-family:'Inter',sans-serif;background:#f5f3ff;}
.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;}
</style>
</head>
<body class="text-gray-800">

<!-- Sidebar -->
<aside class="fixed top-0 left-0 h-screen w-64 bg-purple-900 text-white flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-1">
            <span class="material-symbols-outlined text-2xl text-purple-300">groups</span>
            <h1 class="text-xl font-bold font-['Poppins']">CSO Portal</h1>
        </div>
        <p class="text-xs text-purple-400 leading-tight"><?php echo htmlspecialchars($orgName); ?></p>
    </div>
    <nav class="flex-1 space-y-1 px-3">
        <a href="index.php" class="flex items-center gap-3 px-3 py-3 bg-purple-800 rounded-lg text-white font-semibold text-sm">
            <span class="material-symbols-outlined text-base">dashboard</span>Dashboard
        </a>
        <a href="agency_scorecard.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 hover:text-white text-sm transition">
            <span class="material-symbols-outlined text-base">leaderboard</span>Agency Scorecard
        </a>
        <a href="submit_observation.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 hover:text-white text-sm transition">
            <span class="material-symbols-outlined text-base">edit_note</span>Submit Observation
        </a>
        <a href="observations.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 hover:text-white text-sm transition">
            <span class="material-symbols-outlined text-base">article</span>My Observations
        </a>
        <a href="trends.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 hover:text-white text-sm transition">
            <span class="material-symbols-outlined text-base">trending_up</span>Trend Analysis
        </a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="logout.php" class="flex items-center gap-2 text-purple-300 hover:text-white text-sm py-2 transition">
            <span class="material-symbols-outlined text-base">logout</span>Logout
        </a>
        <div class="mt-3 pt-3 border-t border-purple-700">
            <p class="text-xs font-semibold text-purple-100"><?php echo htmlspecialchars($userName); ?></p>
            <p class="text-xs text-purple-400">CSO Monitor</p>
        </div>
    </div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex justify-between items-center px-8">
    <div>
        <h2 class="font-bold text-gray-800 text-lg">CSO Monitoring Dashboard</h2>
        <p class="text-xs text-gray-500">System-wide transparency metrics – <?php echo date('F Y'); ?></p>
    </div>
    <div class="flex items-center gap-3">
        <a href="submit_observation.php"
           class="px-4 py-2 bg-purple-700 text-white text-sm font-semibold rounded-lg hover:bg-purple-800 transition">
            + Submit Observation
        </a>
    </div>
</header>

<main class="ml-64 pt-20 pb-12 min-h-screen px-8">

    <!-- KPI Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-5 mb-8">
        <?php
        $kpis = [
            ['label' => 'Total Reports', 'value' => number_format($totalReports), 'sub' => 'All time', 'icon' => 'description', 'color' => 'purple'],
            ['label' => 'Agency Ack. Rate', 'value' => $ackRate . '%', 'sub' => 'Last 6 months', 'icon' => 'how_to_reg', 'color' => $ackRate >= 70 ? 'green' : ($ackRate >= 40 ? 'yellow' : 'red')],
            ['label' => 'Resolution Rate', 'value' => $closeRate . '%', 'sub' => 'All time', 'icon' => 'check_circle', 'color' => $closeRate >= 60 ? 'green' : 'yellow'],
            ['label' => 'Avg. Resolution', 'value' => $avgResolutionDays . ' days', 'sub' => 'Closed cases', 'icon' => 'schedule', 'color' => $avgResolutionDays <= 30 ? 'green' : 'orange'],
        ];
        $cmap = ['purple' => 'bg-purple-100 text-purple-700', 'green' => 'bg-green-100 text-green-700', 'yellow' => 'bg-yellow-100 text-yellow-700', 'red' => 'bg-red-100 text-red-600', 'orange' => 'bg-orange-100 text-orange-600'];
        foreach ($kpis as $k): ?>
        <div class="bg-white rounded-xl p-5 border border-gray-200 shadow-sm">
            <div class="mb-3"><span class="p-2 rounded-lg <?php echo $cmap[$k['color']]; ?> material-symbols-outlined text-xl"><?php echo $k['icon']; ?></span></div>
            <p class="text-2xl font-bold text-gray-800"><?php echo $k['value']; ?></p>
            <p class="text-xs text-gray-500 mt-1"><?php echo $k['label']; ?></p>
            <p class="text-xs text-gray-400"><?php echo $k['sub']; ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Category Breakdown -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-600">pie_chart</span>
                Reports by Corruption Category
            </h3>
            <?php $max = $categories[0]['c'] ?? 1; ?>
            <?php foreach ($categories as $cat): ?>
            <div class="mb-3">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-700"><?php echo str_replace('_', ' ', $cat['category']); ?></span>
                    <span class="font-semibold text-gray-600"><?php echo $cat['c']; ?></span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full">
                    <div class="h-2 bg-purple-600 rounded-full" style="width: <?php echo round(($cat['c'] / $max) * 100); ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Monthly Trend -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-600">trending_up</span>
                Reporting Trend (Last 6 Months)
            </h3>
            <?php $maxM = max(array_column($monthlyTrend, 'c')) ?: 1; ?>
            <?php foreach ($monthlyTrend as $m): ?>
            <div class="mb-3">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-700"><?php echo $m['month']; ?></span>
                    <span class="font-semibold text-gray-600"><?php echo $m['c']; ?> reports</span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full">
                    <div class="h-2 bg-green-500 rounded-full" style="width: <?php echo round(($m['c'] / $maxM) * 100); ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Agency Compliance Scorecard -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-600">leaderboard</span>
                Agency Compliance Scorecard
            </h3>
            <a href="agency_scorecard.php" class="text-purple-700 text-sm font-semibold hover:underline">Full scorecard →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Agency</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Reports</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Ack. Rate</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Disposal Rate</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Escalated</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Grade</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach (array_slice($agencyScores, 0, 8) as $ag):
                        $ackPct  = $ag['reports'] > 0 ? round(($ag['ack'] / $ag['reports']) * 100) : 0;
                        $disPct  = $ag['reports'] > 0 ? round(($ag['disposed'] / $ag['reports']) * 100) : 0;
                        $grade   = ($ackPct >= 80 && $disPct >= 60) ? 'A' : (($ackPct >= 60 && $disPct >= 40) ? 'B' : (($ackPct >= 40) ? 'C' : 'F'));
                        $gc      = ['A' => 'bg-green-100 text-green-700', 'B' => 'bg-blue-100 text-blue-700', 'C' => 'bg-yellow-100 text-yellow-700', 'F' => 'bg-red-100 text-red-600'][$grade];
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 max-w-[200px] truncate text-sm font-medium"><?php echo htmlspecialchars(substr($ag['agency_offender'], 0, 45)); ?></td>
                        <td class="px-5 py-3 text-center font-semibold"><?php echo $ag['reports']; ?></td>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 bg-gray-200 rounded-full">
                                    <div class="h-1.5 <?php echo $ackPct >= 70 ? 'bg-green-500' : ($ackPct >= 40 ? 'bg-yellow-400' : 'bg-red-500'); ?> rounded-full" style="width: <?php echo $ackPct; ?>%"></div>
                                </div>
                                <span class="text-xs font-semibold w-8"><?php echo $ackPct; ?>%</span>
                            </div>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 bg-gray-200 rounded-full">
                                    <div class="h-1.5 <?php echo $disPct >= 60 ? 'bg-green-500' : ($disPct >= 30 ? 'bg-yellow-400' : 'bg-red-500'); ?> rounded-full" style="width: <?php echo $disPct; ?>%"></div>
                                </div>
                                <span class="text-xs font-semibold w-8"><?php echo $disPct; ?>%</span>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-center <?php echo $ag['escalated'] > 0 ? 'text-red-600 font-bold' : 'text-gray-400'; ?>"><?php echo $ag['escalated']; ?></td>
                        <td class="px-5 py-3"><span class="px-2 py-1 rounded font-bold text-xs <?php echo $gc; ?>"><?php echo $grade; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pattern Alerts + My Observations -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Pattern Alerts -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-orange-500">warning</span>
                Active Corruption Pattern Alerts
            </h3>
            <?php if (empty($patternAlerts)): ?>
            <p class="text-gray-400 text-sm text-center py-6">No active pattern alerts.</p>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($patternAlerts as $alert):
                    $sevColor = ['critical' => 'bg-red-100 text-red-700', 'high' => 'bg-orange-100 text-orange-700', 'medium' => 'bg-yellow-100 text-yellow-700', 'low' => 'bg-blue-100 text-blue-700'][$alert['severity']] ?? 'bg-gray-100 text-gray-600';
                ?>
                <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                    <span class="px-2 py-0.5 text-xs font-bold rounded <?php echo $sevColor; ?>"><?php echo strtoupper($alert['severity']); ?></span>
                    <div class="flex-1">
                        <p class="text-sm font-semibold"><?php echo str_replace('_', ' ', ucwords($alert['pattern_type'])); ?></p>
                        <p class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars(substr($alert['entity_name'], 0, 60)); ?> · <?php echo $alert['report_count']; ?> reports</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- My Recent Observations -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-gray-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-purple-600">edit_note</span>
                    My Recent Observations
                </h3>
                <a href="submit_observation.php" class="text-purple-700 text-sm font-semibold hover:underline">+ New</a>
            </div>
            <?php if (empty($myObservations)): ?>
            <div class="text-center py-6">
                <p class="text-gray-400 text-sm mb-3">No observations submitted yet.</p>
                <a href="submit_observation.php" class="px-4 py-2 bg-purple-700 text-white text-sm rounded-lg hover:bg-purple-800 font-semibold">Submit First Observation</a>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($myObservations as $obs): ?>
                <div class="p-3 bg-gray-50 rounded-lg border-l-4 border-purple-400">
                    <div class="flex justify-between text-xs text-gray-400 mb-1">
                        <span class="font-semibold text-purple-700"><?php echo str_replace('_', ' ', ucwords($obs['observation_type'])); ?></span>
                        <span><?php echo date('d M Y', strtotime($obs['created_at'])); ?></span>
                    </div>
                    <p class="text-sm text-gray-700 line-clamp-2"><?php echo htmlspecialchars(substr($obs['observation_text'], 0, 100)) . (strlen($obs['observation_text']) > 100 ? '...' : ''); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>
