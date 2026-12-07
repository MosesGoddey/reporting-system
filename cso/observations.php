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

$observations = $db->fetchAll(
    "SELECT * FROM cso_observations WHERE cso_user_id = ? ORDER BY created_at DESC",
    [$_SESSION['user_id']]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>My Observations – CSO Portal</title>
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
        <a href="observations.php" class="flex items-center gap-3 px-3 py-3 bg-purple-800 rounded-lg text-white font-semibold text-sm"><span class="material-symbols-outlined text-base">article</span>My Observations</a>
        <a href="trends.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">trending_up</span>Trend Analysis</a>
    </nav>
    <div class="px-6 mt-auto"><a href="logout.php" class="flex items-center gap-2 text-purple-300 text-sm py-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a></div>
</aside>
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex justify-between items-center px-8">
    <h2 class="font-bold text-gray-800 text-lg">My Observations</h2>
    <a href="submit_observation.php" class="px-4 py-2 bg-purple-700 text-white text-sm font-semibold rounded-lg hover:bg-purple-800">+ New Observation</a>
</header>
<main class="ml-64 pt-20 pb-12 min-h-screen px-8">
    <?php if (empty($observations)): ?>
    <div class="text-center py-20 text-gray-400">
        <span class="material-symbols-outlined text-5xl mb-3">article</span>
        <p class="text-lg font-medium">No observations submitted yet.</p>
        <a href="submit_observation.php" class="mt-4 inline-block px-5 py-2 bg-purple-700 text-white rounded-lg text-sm font-semibold hover:bg-purple-800">Submit First Observation</a>
    </div>
    <?php else: ?>
    <div class="space-y-4">
        <?php foreach ($observations as $obs):
            $typeLabels = ['systemic' => 'Systemic Issue', 'case_specific' => 'Case-Specific', 'agency_performance' => 'Agency Performance', 'trend_analysis' => 'Trend Analysis'];
        ?>
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <div class="flex justify-between items-start mb-3">
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 bg-purple-100 text-purple-700 text-xs font-semibold rounded-full"><?php echo $typeLabels[$obs['observation_type']] ?? $obs['observation_type']; ?></span>
                    <?php if ($obs['is_public']): ?><span class="px-2 py-1 bg-green-100 text-green-700 text-xs font-semibold rounded-full">Public</span><?php endif; ?>
                    <?php if ($obs['report_id']): ?><span class="font-mono text-xs text-gray-400">Case: <?php echo htmlspecialchars($obs['report_id']); ?></span><?php endif; ?>
                </div>
                <span class="text-xs text-gray-400"><?php echo date('d M Y, H:i', strtotime($obs['created_at'])); ?></span>
            </div>
            <p class="text-gray-700 text-sm leading-relaxed mb-3"><?php echo nl2br(htmlspecialchars($obs['observation_text'])); ?></p>
            <?php if ($obs['recommendation']): ?>
            <div class="bg-purple-50 rounded-lg p-3 border-l-4 border-purple-400">
                <p class="text-xs font-semibold text-purple-700 mb-1">Recommendation:</p>
                <p class="text-sm text-gray-700"><?php echo nl2br(htmlspecialchars($obs['recommendation'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>
</body>
</html>
