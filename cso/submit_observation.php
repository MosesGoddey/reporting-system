<?php
/**
 * CSO - Submit Monitoring Observation
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'cso') {
    header('Location: login.php'); exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/Security.php';

$db = Database::getInstance();
$userName = $_SESSION['full_name'] ?? 'CSO Monitor';
$orgName  = $_SESSION['agency_name'] ?? 'CSO';
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token.');
        }

        $type     = Security::sanitizeInput($_POST['observation_type'] ?? '');
        $text     = trim($_POST['observation_text'] ?? '');
        $rec      = trim($_POST['recommendation'] ?? '');
        $reportId = Security::sanitizeInput($_POST['report_id'] ?? '') ?: null;
        $isPublic = isset($_POST['is_public']) ? 1 : 0;

        $validTypes = ['systemic', 'case_specific', 'agency_performance', 'trend_analysis'];
        if (!in_array($type, $validTypes)) throw new Exception('Invalid observation type.');
        if (strlen($text) < 50) throw new Exception('Observation must be at least 50 characters.');

        $db->execute(
            "INSERT INTO cso_observations (cso_user_id, report_id, observation_type, observation_text, recommendation, is_public, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$_SESSION['user_id'], $reportId, $type, $text, $rec ?: null, $isPublic]
        );

        $success = 'Observation submitted successfully. It has been recorded and is visible to system administrators.';

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Submit Observation – CSO Portal</title>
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
        <a href="submit_observation.php" class="flex items-center gap-3 px-3 py-3 bg-purple-800 rounded-lg text-white font-semibold text-sm"><span class="material-symbols-outlined text-base">edit_note</span>Submit Observation</a>
        <a href="observations.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">article</span>My Observations</a>
        <a href="trends.php" class="flex items-center gap-3 px-3 py-3 hover:bg-purple-800 rounded-lg text-purple-200 text-sm transition"><span class="material-symbols-outlined text-base">trending_up</span>Trend Analysis</a>
    </nav>
    <div class="px-6 mt-auto"><a href="logout.php" class="flex items-center gap-2 text-purple-300 text-sm py-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a></div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex items-center px-8">
    <div>
        <h2 class="font-bold text-gray-800 text-lg">Submit Monitoring Observation</h2>
        <p class="text-xs text-gray-500">Record your civil society monitoring findings</p>
    </div>
</header>

<main class="ml-64 pt-20 pb-12 min-h-screen px-8 max-w-3xl">

    <?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg mb-5 text-sm text-red-700"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg mb-5 text-sm text-green-700"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-8">
        <p class="text-sm text-gray-500 mb-6">
            As a civil society organization, your monitoring observations contribute to system accountability.
            Observations are reviewed by system administrators and may influence system-wide policy improvements.
        </p>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Observation Type <span class="text-red-500">*</span></label>
                <select name="observation_type" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 outline-none text-sm">
                    <option value="">-- Select Type --</option>
                    <option value="systemic">Systemic Issue (cross-cutting governance concern)</option>
                    <option value="case_specific">Case-Specific Observation (related to a specific report)</option>
                    <option value="agency_performance">Agency Performance (concerns about a specific agency's responsiveness)</option>
                    <option value="trend_analysis">Trend Analysis (patterns observed over time)</option>
                </select>
            </div>

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Report ID (if case-specific, optional)</label>
                <input type="text" name="report_id"
                       value="<?php echo htmlspecialchars($_POST['report_id'] ?? ''); ?>"
                       placeholder="e.g. RPT-XXXX-XXXX-XXXX"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 outline-none text-sm">
            </div>

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Observation <span class="text-red-500">*</span></label>
                <textarea name="observation_text" rows="7" required
                          placeholder="Describe what you have observed regarding the system's performance, agency responsiveness, or corruption patterns. Be specific about the evidence or data supporting your observation."
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 outline-none text-sm resize-y"><?php echo htmlspecialchars($_POST['observation_text'] ?? ''); ?></textarea>
                <p class="text-xs text-gray-400 mt-1">Minimum 50 characters. Be factual and evidence-based.</p>
            </div>

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Recommendation (optional)</label>
                <textarea name="recommendation" rows="4"
                          placeholder="What action do you recommend the system administrators or oversight bodies take in response to this observation?"
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 outline-none text-sm resize-y"><?php echo htmlspecialchars($_POST['recommendation'] ?? ''); ?></textarea>
            </div>

            <div class="mb-6 flex items-start gap-3">
                <input type="checkbox" name="is_public" id="is_public" class="mt-1 rounded accent-purple-600">
                <label for="is_public" class="text-sm text-gray-700">
                    <strong>Make this observation public</strong><br>
                    <span class="text-gray-500 text-xs">If checked, this observation (anonymised) will appear on the public transparency dashboard as a CSO monitoring finding.</span>
                </label>
            </div>

            <button type="submit" class="w-full bg-purple-700 hover:bg-purple-800 text-white font-semibold py-3 rounded-lg transition">
                Submit Observation
            </button>
        </form>
    </div>
</main>
</body>
</html>
