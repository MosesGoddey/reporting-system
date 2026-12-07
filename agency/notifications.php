<?php
/**
 * Agency Notifications - SLA alerts and system messages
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

// Mark all as acknowledged
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $db->execute(
        "UPDATE agency_notifications SET acknowledged_at = NOW() WHERE agency_name LIKE ? AND acknowledged_at IS NULL",
        ["%{$agencyName}%"]
    );
    header('Location: notifications.php'); exit;
}

$notifications = $db->fetchAll(
    "SELECT * FROM agency_notifications WHERE agency_name LIKE ? ORDER BY sent_at DESC LIMIT 50",
    ["%{$agencyName}%"]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Notifications – Agency Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;background:#f1f5f9;}.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;}</style>
</head>
<body class="text-gray-800">

<aside class="fixed top-0 left-0 h-screen w-64 bg-green-900 text-white flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-xl font-bold">Agency Portal</h1><p class="text-xs text-green-400"><?php echo htmlspecialchars($agencyName); ?></p></div>
    <nav class="flex-1 space-y-1 px-3">
        <a href="index.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 text-sm transition"><span class="material-symbols-outlined text-base">dashboard</span>Dashboard</a>
        <a href="cases.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 text-sm transition"><span class="material-symbols-outlined text-base">folder_open</span>All Cases</a>
        <a href="respond.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 text-sm transition"><span class="material-symbols-outlined text-base">reply</span>Submit Response</a>
        <a href="notifications.php" class="flex items-center gap-3 px-3 py-3 bg-green-800 rounded-lg text-white font-semibold text-sm"><span class="material-symbols-outlined text-base">notifications</span>Notifications</a>
    </nav>
    <div class="px-6 mt-auto"><a href="logout.php" class="flex items-center gap-2 text-green-300 text-sm py-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a></div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex justify-between items-center px-8">
    <h2 class="font-bold text-gray-800 text-lg">Notifications</h2>
    <form method="POST">
        <input type="hidden" name="mark_all_read" value="1">
        <button class="text-sm text-green-700 font-semibold hover:underline">Mark all as read</button>
    </form>
</header>

<main class="ml-64 pt-20 pb-12 min-h-screen px-8">
    <div class="space-y-3">
        <?php if (empty($notifications)): ?>
        <div class="text-center py-20 text-gray-400">
            <span class="material-symbols-outlined text-5xl mb-3">notifications_none</span>
            <p>No notifications yet.</p>
        </div>
        <?php else: ?>
        <?php foreach ($notifications as $notif):
            $isUnread = empty($notif['acknowledged_at']);
            $typeLabels = [
                'new_escalation' => ['label' => 'New Escalation', 'color' => 'text-red-600 bg-red-50 border-red-200', 'icon' => 'warning'],
                'acknowledgement_overdue' => ['label' => 'Acknowledgement Overdue', 'color' => 'text-orange-600 bg-orange-50 border-orange-200', 'icon' => 'schedule'],
                'interim_overdue' => ['label' => 'Interim Finding Overdue', 'color' => 'text-yellow-600 bg-yellow-50 border-yellow-200', 'icon' => 'pending'],
                'final_overdue' => ['label' => 'Final Disposition Overdue', 'color' => 'text-red-700 bg-red-50 border-red-300', 'icon' => 'gavel'],
                'reminder' => ['label' => 'Reminder', 'color' => 'text-blue-600 bg-blue-50 border-blue-200', 'icon' => 'notifications'],
            ];
            $type = $typeLabels[$notif['notification_type']] ?? ['label' => 'Notification', 'color' => 'text-gray-600 bg-gray-50 border-gray-200', 'icon' => 'info'];
        ?>
        <div class="bg-white rounded-xl border <?php echo $isUnread ? 'border-l-4 border-l-green-500 border-gray-200' : 'border-gray-200'; ?> p-5 <?php echo $isUnread ? 'shadow-md' : 'opacity-80'; ?>">
            <div class="flex items-start gap-4">
                <span class="material-symbols-outlined <?php echo $isUnread ? 'text-green-600' : 'text-gray-400'; ?>"><?php echo $type['icon']; ?></span>
                <div class="flex-1">
                    <div class="flex justify-between items-start mb-1">
                        <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold border <?php echo $type['color']; ?>"><?php echo $type['label']; ?></span>
                        <span class="text-xs text-gray-400"><?php echo date('d M Y, H:i', strtotime($notif['sent_at'])); ?></span>
                    </div>
                    <p class="text-sm text-gray-700 mt-1"><?php echo htmlspecialchars($notif['message']); ?></p>
                    <div class="mt-2 flex gap-3 items-center text-xs">
                        <span class="text-gray-400">Case: <strong class="font-mono"><?php echo htmlspecialchars($notif['report_id']); ?></strong></span>
                        <?php if ($notif['response_due_by']): ?>
                        <span class="text-red-600 font-semibold">Response due: <?php echo date('d M Y', strtotime($notif['response_due_by'])); ?></span>
                        <?php endif; ?>
                        <a href="respond.php?id=<?php echo urlencode($notif['report_id']); ?>" class="text-green-700 font-semibold hover:underline">Respond →</a>
                    </div>
                </div>
                <?php if ($isUnread): ?>
                <div class="w-2.5 h-2.5 bg-green-500 rounded-full flex-shrink-0 mt-1"></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
