<?php
/**
 * CSO - Agency Compliance Scorecard
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cso') {
    header('Location: login.php'); exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/Security.php';

$db = Database::getInstance();
$orgName = $_SESSION['agency_name'] ?? 'CSO';

$agencyScores = $db->fetchAll("
    SELECT agency_offender,
           COUNT(*) as total_reports,
           SUM(CASE WHEN agency_acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged,
           SUM(CASE WHEN agency_interim_finding IS NOT NULL THEN 1 ELSE 0 END) as interim,
           SUM(CASE WHEN agency_final_disposition IS NOT NULL THEN 1 ELSE 0 END) as disposed,
           SUM(CASE WHEN enforcement_escalation_level = 'Escalated' THEN 1 ELSE 0 END) as escalated,
           SUM(CASE WHEN enforcement_escalation_level = 'First_Warning' THEN 1 ELSE 0 END) as warnings,
           AVG(report_credibility_score) as avg_credibility,
           AVG(agency_action_credibility) as avg_agency_score
    FROM reports
    GROUP BY agency_offender
    HAVING total_reports >= 1
    ORDER BY total_reports DESC
    LIMIT 30
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Agency Scorecard – CSO Portal</title>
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
        <a href="agency_scorecard.php" class="flex items-center gap-3 px-3 py-3 bg-purple-800 rounded-lg text-white font-semibold text-sm"><span class="material-symbols-outlined text-base">leaderboard</span>Agency Scorecard</a>
        <a href="submit_observation.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">edit_note</span>Submit Observation</a>
        <a href="observations.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">article</span>My Observations</a>
        <a href="trends.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">trending_up</span>Trend Analysis</a>
    </nav>
    <div class="px-6 mt-auto"><a href="logout.php" class="flex items-center gap-2 text-purple-300 text-sm py-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a></div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex items-center px-8">
    <div>
        <h2 class="font-bold text-gray-800 text-lg">Agency Compliance Scorecard</h2>
        <p class="text-xs text-gray-500">Transparency International–style accountability grading per agency</p>
    </div>
</header>

<main class="ml-64 pt-20 pb-12 min-h-screen px-8">
    <!-- Grading legend -->
    <div class="flex gap-3 mb-6 flex-wrap">
        <?php foreach (['A' => ['bg-green-100 text-green-700', '≥80% ack, ≥60% closed'], 'B' => ['bg-blue-100 text-blue-700', '≥60% ack, ≥40% closed'], 'C' => ['bg-yellow-100 text-yellow-700', '≥40% ack'], 'F' => ['bg-red-100 text-red-600', 'Below threshold']] as $g => $info): ?>
        <div class="flex items-center gap-2 px-4 py-2 bg-white rounded-lg border border-gray-200 text-sm">
            <span class="px-2 py-0.5 rounded font-bold <?php echo $info[0]; ?>"><?php echo $g; ?></span>
            <span class="text-gray-600"><?php echo $info[1]; ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <p class="text-sm text-gray-500"><?php echo count($agencyScores); ?> agencies found in the system</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">#</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Agency</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Reports</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Ack. Rate</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Interim Rate</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Close Rate</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Escalated</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Warnings</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Grade</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($agencyScores as $i => $ag):
                        $ackPct = $ag['total_reports'] > 0 ? round(($ag['acknowledged'] / $ag['total_reports']) * 100) : 0;
                        $intPct = $ag['total_reports'] > 0 ? round(($ag['interim'] / $ag['total_reports']) * 100) : 0;
                        $disPct = $ag['total_reports'] > 0 ? round(($ag['disposed'] / $ag['total_reports']) * 100) : 0;
                        $grade  = ($ackPct >= 80 && $disPct >= 60) ? 'A' : (($ackPct >= 60 && $disPct >= 40) ? 'B' : (($ackPct >= 40) ? 'C' : 'F'));
                        $gc     = ['A' => 'bg-green-100 text-green-700', 'B' => 'bg-blue-100 text-blue-700', 'C' => 'bg-yellow-100 text-yellow-700', 'F' => 'bg-red-100 text-red-600'][$grade];
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 text-gray-400 text-xs"><?php echo $i + 1; ?></td>
                        <td class="px-5 py-3 max-w-[200px]">
                            <p class="font-medium truncate"><?php echo htmlspecialchars(substr($ag['agency_offender'], 0, 50)); ?></p>
                        </td>
                        <td class="px-5 py-3 text-center font-semibold"><?php echo $ag['total_reports']; ?></td>
                        <td class="px-5 py-3 text-center">
                            <span class="font-semibold <?php echo $ackPct >= 70 ? 'text-green-600' : ($ackPct >= 40 ? 'text-yellow-600' : 'text-red-600'); ?>"><?php echo $ackPct; ?>%</span>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <span class="font-semibold <?php echo $intPct >= 60 ? 'text-green-600' : ($intPct >= 30 ? 'text-yellow-600' : 'text-red-600'); ?>"><?php echo $intPct; ?>%</span>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <span class="font-semibold <?php echo $disPct >= 60 ? 'text-green-600' : ($disPct >= 30 ? 'text-yellow-600' : 'text-red-600'); ?>"><?php echo $disPct; ?>%</span>
                        </td>
                        <td class="px-5 py-3 text-center <?php echo $ag['escalated'] > 0 ? 'text-red-600 font-bold' : 'text-gray-400'; ?>"><?php echo $ag['escalated']; ?></td>
                        <td class="px-5 py-3 text-center <?php echo $ag['warnings'] > 0 ? 'text-yellow-600 font-bold' : 'text-gray-400'; ?>"><?php echo $ag['warnings']; ?></td>
                        <td class="px-5 py-3 text-center"><span class="px-2 py-1 rounded font-bold text-sm <?php echo $gc; ?>"><?php echo $grade; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 text-xs text-gray-500 bg-purple-50 border border-purple-200 rounded-lg p-4">
        <strong>Note:</strong> This scorecard is generated from system data and is intended for civil society monitoring purposes.
        Agencies with a grade of C or F are flagged for enhanced monitoring. Grade F agencies have been or are eligible for
        escalation to the National Assembly – Public Petitions Committee.
    </div>
</main>
</body>
</html>
