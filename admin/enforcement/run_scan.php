<?php
/**
 * Admin - Trigger Enforcement Scan manually
 * Runs AgencyNotifier::runEnforcementScan() to send SLA overdue notifications
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') { header('Location: ../../staff/index.php'); exit; }

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../includes/Security.php';
require_once __DIR__ . '/../../includes/AgencyNotifier.php';

$actions = [];
$ran = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_scan'])) {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $actions = AgencyNotifier::runEnforcementScan();
        logAudit("Manual enforcement scan triggered. " . count($actions) . " actions taken.");
        $ran = true;
    }
}

$userName   = $_SESSION['full_name'] ?? 'Admin';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Run Enforcement Scan – Admin</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;background:#f9f9f9;}.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;}</style>
</head>
<body class="text-gray-800">

<aside class="fixed top-0 left-0 h-screen w-64 bg-slate-50 border-r border-slate-200 flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-2xl font-black text-[#003178]">NPF Integrity</h1></div>
    <nav class="flex-1 space-y-1 px-3">
        <a href="../index.php" class="flex items-center gap-3 px-3 py-3 text-slate-600 hover:bg-slate-200 rounded-lg text-sm"><span class="material-symbols-outlined text-base">dashboard</span>Overview</a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-3 py-3 text-slate-600 hover:bg-slate-200 rounded-lg text-sm"><span class="material-symbols-outlined text-base">description</span>Reports</a>
        <a href="index.php" class="flex items-center gap-3 px-3 py-3 bg-blue-50 text-[#003178] font-bold border-r-4 border-[#003178] rounded-l-lg text-sm"><span class="material-symbols-outlined text-base">gavel</span>Enforcement</a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="../logout.php" class="text-sm text-red-600 flex items-center gap-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a>
    </div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex items-center px-8">
    <div>
        <h1 class="text-xl font-bold text-[#003178]">Enforcement Scan</h1>
        <p class="text-xs text-slate-500">Send SLA overdue notifications to agencies</p>
    </div>
</header>

<main class="ml-64 pt-20 pb-12 min-h-screen px-8 max-w-3xl">

    <?php if ($ran): ?>
    <div class="bg-green-50 border-l-4 border-green-500 rounded-lg p-5 mb-6">
        <p class="font-semibold text-green-800 mb-2">Enforcement scan completed. <?php echo count($actions); ?> action(s) taken.</p>
        <?php if (empty($actions)): ?>
        <p class="text-sm text-green-700">No violations found — all agencies are within SLA timeframes.</p>
        <?php else: ?>
        <ul class="list-disc list-inside text-sm text-green-700 space-y-1">
            <?php foreach ($actions as $a): ?><li><?php echo htmlspecialchars($a); ?></li><?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-8">
        <div class="flex items-start gap-4 mb-6">
            <span class="material-symbols-outlined text-4xl text-red-600">gavel</span>
            <div>
                <h2 class="text-xl font-bold text-gray-800">Manual Enforcement Scan</h2>
                <p class="text-sm text-gray-500 mt-1">
                    This scan checks all active cases against SLA deadlines and sends mandatory notifications to agencies that are overdue.
                    It also auto-escalates cases that have exceeded the 30-day final disposition deadline.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4 mb-6 text-center text-sm">
            <div class="bg-blue-50 rounded-lg p-4">
                <span class="material-symbols-outlined text-blue-600 mb-1 block">notifications_active</span>
                <p class="font-semibold text-blue-800">Ack Overdue (&gt;48h)</p>
                <p class="text-blue-600 text-xs mt-1">Sends first warning to agency</p>
            </div>
            <div class="bg-yellow-50 rounded-lg p-4">
                <span class="material-symbols-outlined text-yellow-600 mb-1 block">schedule</span>
                <p class="font-semibold text-yellow-800">Interim Overdue (&gt;14d)</p>
                <p class="text-yellow-600 text-xs mt-1">Sends second warning to agency</p>
            </div>
            <div class="bg-red-50 rounded-lg p-4">
                <span class="material-symbols-outlined text-red-600 mb-1 block">report_problem</span>
                <p class="font-semibold text-red-800">Final Overdue (&gt;30d)</p>
                <p class="text-red-600 text-xs mt-1">Auto-escalates + critical notice</p>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <button type="submit" name="run_scan" value="1"
                    class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-3 rounded-lg transition flex items-center justify-center gap-2">
                <span class="material-symbols-outlined">play_arrow</span>
                Run Enforcement Scan Now
            </button>
        </form>

        <p class="text-xs text-gray-400 text-center mt-3">
            This scan also runs automatically via the cron job in <code>cron/escalate_reports.php</code>.
            You only need to run it manually if the cron is delayed.
        </p>
    </div>

    <div class="mt-4 flex gap-3">
        <a href="index.php" class="px-4 py-2 bg-[#003178] text-white text-sm rounded-lg font-semibold hover:bg-blue-900">← Back to Enforcement Dashboard</a>
        <a href="history.php" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 text-sm rounded-lg font-semibold hover:bg-gray-50">View Escalation History</a>
    </div>
</main>
</body>
</html>
