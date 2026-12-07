<?php
/**
 * Agency Cases - All cases escalated to this agency with full filtering
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agency_user') {
    header('Location: login.php'); exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/Security.php';

$db = Database::getInstance();
$agencyName = $_SESSION['agency_name'] ?? '';
$userName   = $_SESSION['full_name'] ?? 'Agency User';

$filter = Security::sanitizeInput($_GET['filter'] ?? 'all');

$baseWhere = "(r.escalated_to LIKE ? OR er.escalated_to_agency LIKE ?)";
$params = ["%{$agencyName}%", "%{$agencyName}%"];

if ($filter === 'pending') {
    $baseWhere .= " AND (r.agency_acknowledged_at IS NULL)";
} elseif ($filter === 'acknowledged') {
    $baseWhere .= " AND r.agency_acknowledged_at IS NOT NULL AND r.agency_interim_finding IS NULL";
} elseif ($filter === 'interim') {
    $baseWhere .= " AND r.agency_interim_finding IS NOT NULL AND r.agency_final_disposition IS NULL";
} elseif ($filter === 'closed') {
    $baseWhere .= " AND r.agency_final_disposition IS NOT NULL";
}

$cases = $db->fetchAll(
    "SELECT r.*, er.escalation_reason, er.status as escalation_status, er.escalated_at
     FROM reports r
     LEFT JOIN escalated_reports er ON r.report_id = er.report_id
     WHERE $baseWhere
     ORDER BY er.escalated_at DESC, r.submitted_at DESC",
    $params
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>All Cases – Agency Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;background:#f1f5f9;}.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;}</style>
</head>
<body class="text-gray-800">

<aside class="fixed top-0 left-0 h-screen w-64 bg-green-900 text-white flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-xl font-bold">Agency Portal</h1><p class="text-xs text-green-400"><?php echo htmlspecialchars($agencyName); ?></p></div>
    <nav class="flex-1 space-y-1 px-3">
        <a href="index.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 hover:text-white text-sm transition"><span class="material-symbols-outlined text-base">dashboard</span>Dashboard</a>
        <a href="cases.php" class="flex items-center gap-3 px-3 py-3 bg-green-800 rounded-lg text-white font-semibold text-sm"><span class="material-symbols-outlined text-base">folder_open</span>All Cases</a>
        <a href="respond.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 hover:text-white text-sm transition"><span class="material-symbols-outlined text-base">reply</span>Submit Response</a>
        <a href="notifications.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 hover:text-white text-sm transition"><span class="material-symbols-outlined text-base">notifications</span>Notifications</a>
    </nav>
    <div class="px-6 mt-auto"><a href="logout.php" class="flex items-center gap-2 text-green-300 hover:text-white text-sm py-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a></div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex items-center px-8">
    <h2 class="font-bold text-gray-800 text-lg">Escalated Cases</h2>
</header>

<main class="ml-64 pt-20 pb-12 min-h-screen px-8">
    <!-- Filter Tabs -->
    <div class="flex gap-2 mb-6 flex-wrap">
        <?php $filters = ['all' => 'All Cases', 'pending' => 'Unacknowledged', 'acknowledged' => 'Acknowledged', 'interim' => 'Interim Filed', 'closed' => 'Closed']; ?>
        <?php foreach ($filters as $key => $label): ?>
        <a href="?filter=<?php echo $key; ?>"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition <?php echo $filter === $key ? 'bg-green-700 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'; ?>">
            <?php echo $label; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <p class="text-sm text-gray-500"><?php echo count($cases); ?> case(s) found</p>
        </div>
        <?php if (empty($cases)): ?>
        <div class="text-center py-16 text-gray-400">
            <span class="material-symbols-outlined text-5xl mb-3">folder_open</span>
            <p>No cases match this filter.</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Report ID</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Category</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Location</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Escalated On</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Score</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Response Stage</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($cases as $case):
                        $ackOk = !empty($case['agency_acknowledged_at']);
                        $intOk = !empty($case['agency_interim_finding']);
                        $finOk = !empty($case['agency_final_disposition']);
                        $stage = $finOk ? 'Complete' : ($intOk ? 'Interim Filed' : ($ackOk ? 'Acknowledged' : 'Awaiting Acknowledgement'));
                        $stageClass = $finOk ? 'bg-green-100 text-green-700' : ($intOk ? 'bg-blue-100 text-blue-700' : ($ackOk ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-600'));
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-mono text-xs"><?php echo htmlspecialchars($case['report_id']); ?></td>
                        <td class="px-5 py-3"><?php echo str_replace('_', ' ', $case['category']); ?></td>
                        <td class="px-5 py-3 text-gray-600"><?php echo htmlspecialchars($case['location']); ?></td>
                        <td class="px-5 py-3 text-xs text-gray-500"><?php echo $case['escalated_at'] ? date('d M Y', strtotime($case['escalated_at'])) : '—'; ?></td>
                        <td class="px-5 py-3 font-bold <?php echo $case['report_credibility_score'] >= 70 ? 'text-green-600' : ($case['report_credibility_score'] >= 40 ? 'text-yellow-600' : 'text-red-600'); ?>">
                            <?php echo $case['report_credibility_score']; ?>/100
                        </td>
                        <td class="px-5 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $stageClass; ?>"><?php echo $stage; ?></span></td>
                        <td class="px-5 py-3">
                            <a href="respond.php?id=<?php echo urlencode($case['report_id']); ?>"
                               class="px-3 py-1.5 bg-green-700 text-white text-xs rounded-lg hover:bg-green-800 font-semibold">
                                <?php echo $finOk ? 'View' : 'Respond'; ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
