<?php
/**
 * Agency Dashboard - Cases escalated to this agency
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agency_user') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';

$db = Database::getInstance();
$agencyName = $_SESSION['agency_name'] ?? '';
$userName   = $_SESSION['full_name'] ?? 'Agency User';

// Cases escalated TO this specific agency
$escalatedCases = $db->fetchAll(
    "SELECT r.report_id, r.category, r.location, r.status, r.submitted_at, r.updated_at,
            r.report_credibility_score, r.agency_acknowledged_at, r.agency_interim_finding,
            r.agency_final_disposition, r.enforcement_escalation_level,
            er.escalation_reason, er.status as escalation_status, er.escalated_at
     FROM reports r
     LEFT JOIN escalated_reports er ON r.report_id = er.report_id
     WHERE r.escalated_to LIKE ? OR er.escalated_to_agency LIKE ?
     ORDER BY er.escalated_at DESC, r.submitted_at DESC",
    ["%{$agencyName}%", "%{$agencyName}%"]
);

// Stats
$stats = [
    'total'       => count($escalatedCases),
    'pending'     => count(array_filter($escalatedCases, fn($c) => $c['escalation_status'] === 'pending')),
    'investigating' => count(array_filter($escalatedCases, fn($c) => $c['escalation_status'] === 'investigating')),
    'closed'      => count(array_filter($escalatedCases, fn($c) => $c['escalation_status'] === 'closed')),
    'unacknowledged' => count(array_filter($escalatedCases, fn($c) => empty($c['agency_acknowledged_at']))),
];

// Unread notifications for this agency
$notifications = $db->fetchAll(
    "SELECT * FROM agency_notifications WHERE agency_name LIKE ? AND acknowledged_at IS NULL ORDER BY sent_at DESC LIMIT 5",
    ["%{$agencyName}%"]
);

$pageTitle = 'Agency Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?php echo $pageTitle; ?> – Agency Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>
  body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
</style>
</head>
<body class="text-gray-800">

<!-- Sidebar -->
<aside class="fixed top-0 left-0 h-screen w-64 bg-green-900 text-white flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-1">
            <span class="material-symbols-outlined text-2xl text-green-300">account_balance</span>
            <h1 class="text-xl font-bold font-['Poppins']">Agency Portal</h1>
        </div>
        <p class="text-xs text-green-400 leading-tight"><?php echo htmlspecialchars($agencyName); ?></p>
    </div>
    <nav class="flex-1 space-y-1 px-3">
        <a href="index.php" class="flex items-center gap-3 px-3 py-3 bg-green-800 rounded-lg text-white font-semibold text-sm">
            <span class="material-symbols-outlined text-base">dashboard</span> Dashboard
        </a>
        <a href="cases.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 hover:text-white text-sm transition">
            <span class="material-symbols-outlined text-base">folder_open</span> All Escalated Cases
        </a>
        <a href="respond.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 hover:text-white text-sm transition">
            <span class="material-symbols-outlined text-base">reply</span> Submit Response
        </a>
        <a href="notifications.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 hover:text-white text-sm transition">
            <span class="material-symbols-outlined text-base">notifications</span> Notifications
            <?php if (count($notifications) > 0): ?>
                <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?php echo count($notifications); ?></span>
            <?php endif; ?>
        </a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="logout.php" class="flex items-center gap-2 text-green-300 hover:text-white text-sm py-2 transition">
            <span class="material-symbols-outlined text-base">logout</span> Logout
        </a>
        <div class="mt-3 pt-3 border-t border-green-700">
            <p class="text-xs font-semibold text-green-100"><?php echo htmlspecialchars($userName); ?></p>
            <p class="text-xs text-green-400">Agency User</p>
        </div>
    </div>
</aside>

<!-- Top Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex justify-between items-center px-8">
    <div>
        <h2 class="font-bold text-gray-800 text-lg">Agency Dashboard</h2>
        <p class="text-xs text-gray-500">Cases escalated to <?php echo htmlspecialchars($agencyName); ?></p>
    </div>
    <div class="flex items-center gap-3">
        <?php if (count($notifications) > 0): ?>
        <a href="notifications.php" class="relative">
            <span class="material-symbols-outlined text-gray-500">notifications</span>
            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center"><?php echo count($notifications); ?></span>
        </a>
        <?php endif; ?>
        <div class="w-9 h-9 bg-green-700 text-white rounded-full flex items-center justify-center font-bold text-sm">
            <?php echo strtoupper(substr($userName, 0, 1)); ?>
        </div>
    </div>
</header>

<!-- Main -->
<main class="ml-64 pt-20 pb-12 min-h-screen px-8">

    <!-- Unacknowledged Notifications Banner -->
    <?php if (count($notifications) > 0): ?>
    <div class="bg-yellow-50 border border-yellow-300 rounded-lg p-4 mb-6 flex items-start gap-3">
        <span class="material-symbols-outlined text-yellow-600 mt-0.5">warning</span>
        <div>
            <p class="font-semibold text-yellow-800 text-sm">You have <?php echo count($notifications); ?> unread notification(s) requiring attention.</p>
            <a href="notifications.php" class="text-yellow-700 underline text-xs mt-1 inline-block">View notifications →</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stats Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-5 mb-8">
        <?php
        $cards = [
            ['label' => 'Total Cases', 'value' => $stats['total'], 'icon' => 'folder_open', 'color' => 'blue'],
            ['label' => 'Pending Action', 'value' => $stats['pending'], 'icon' => 'pending', 'color' => 'yellow'],
            ['label' => 'Unacknowledged', 'value' => $stats['unacknowledged'], 'icon' => 'mark_email_unread', 'color' => 'red'],
            ['label' => 'Closed Cases', 'value' => $stats['closed'], 'icon' => 'check_circle', 'color' => 'green'],
        ];
        $colorMap = ['blue' => 'bg-blue-50 text-blue-600', 'yellow' => 'bg-yellow-50 text-yellow-600', 'red' => 'bg-red-50 text-red-600', 'green' => 'bg-green-50 text-green-600'];
        foreach ($cards as $card): ?>
        <div class="bg-white rounded-xl p-5 border border-gray-200 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="p-2 rounded-lg <?php echo $colorMap[$card['color']]; ?> material-symbols-outlined text-xl"><?php echo $card['icon']; ?></span>
            </div>
            <p class="text-3xl font-bold text-gray-800"><?php echo $card['value']; ?></p>
            <p class="text-xs text-gray-500 mt-1"><?php echo $card['label']; ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Cases Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                <span class="material-symbols-outlined text-green-700">gavel</span>
                Cases Escalated to Your Agency
            </h3>
            <a href="cases.php" class="text-green-700 text-sm font-semibold hover:underline">View all →</a>
        </div>

        <?php if (empty($escalatedCases)): ?>
        <div class="text-center py-16 text-gray-400">
            <span class="material-symbols-outlined text-5xl mb-3">check_circle</span>
            <p class="text-lg font-medium">No cases escalated to your agency yet.</p>
            <p class="text-sm mt-1">Cases will appear here once escalated by the system administrator.</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Report ID</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Category</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Location</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Escalated</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Credibility</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Agency Response</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach (array_slice($escalatedCases, 0, 15) as $case): ?>
                    <?php
                        $ackOk  = !empty($case['agency_acknowledged_at']);
                        $intOk  = !empty($case['agency_interim_finding']);
                        $finOk  = !empty($case['agency_final_disposition']);
                        $responseLevel = $finOk ? 'Complete' : ($intOk ? 'Interim filed' : ($ackOk ? 'Acknowledged' : 'No response'));
                        $responseColor = $finOk ? 'bg-green-100 text-green-700' : ($intOk ? 'bg-blue-100 text-blue-700' : ($ackOk ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-600'));
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-mono text-xs text-gray-700"><?php echo htmlspecialchars($case['report_id']); ?></td>
                        <td class="px-5 py-3"><?php echo str_replace('_', ' ', $case['category']); ?></td>
                        <td class="px-5 py-3 text-gray-600"><?php echo htmlspecialchars($case['location']); ?></td>
                        <td class="px-5 py-3 text-gray-500 text-xs"><?php echo $case['escalated_at'] ? date('d M Y', strtotime($case['escalated_at'])) : date('d M Y', strtotime($case['submitted_at'])); ?></td>
                        <td class="px-5 py-3">
                            <span class="font-bold <?php echo ($case['report_credibility_score'] >= 70) ? 'text-green-600' : (($case['report_credibility_score'] >= 40) ? 'text-yellow-600' : 'text-red-600'); ?>">
                                <?php echo $case['report_credibility_score']; ?>/100
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $responseColor; ?>"><?php echo $responseLevel; ?></span>
                        </td>
                        <td class="px-5 py-3">
                            <a href="respond.php?id=<?php echo urlencode($case['report_id']); ?>"
                               class="px-3 py-1.5 bg-green-700 text-white text-xs rounded-lg hover:bg-green-800 transition font-semibold">
                                Respond
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- SLA Obligation Notice -->
    <div class="mt-6 bg-green-50 border border-green-200 rounded-xl p-5">
        <h4 class="font-bold text-green-800 mb-3 flex items-center gap-2">
            <span class="material-symbols-outlined text-base">schedule</span>
            Your SLA Obligations
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="flex items-start gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-green-500 mt-1.5 flex-shrink-0"></div>
                <div>
                    <p class="font-semibold text-gray-700">Acknowledgement</p>
                    <p class="text-gray-500">Within <strong>48 hours</strong> of case escalation</p>
                </div>
            </div>
            <div class="flex items-start gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-yellow-500 mt-1.5 flex-shrink-0"></div>
                <div>
                    <p class="font-semibold text-gray-700">Interim Findings</p>
                    <p class="text-gray-500">Within <strong>14 days</strong> of acknowledgement</p>
                </div>
            </div>
            <div class="flex items-start gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-red-500 mt-1.5 flex-shrink-0"></div>
                <div>
                    <p class="font-semibold text-gray-700">Final Disposition</p>
                    <p class="text-gray-500">Within <strong>30 days</strong> of case escalation</p>
                </div>
            </div>
        </div>
        <p class="text-xs text-green-700 mt-3 font-medium">
            Failure to respond within these timeframes will trigger automatic escalation to the National Assembly – Public Petitions Committee and public notification on the transparency dashboard.
        </p>
    </div>

</main>

</body>
</html>
