<?php
/**
 * Adjust Report Credibility Score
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
require_once __DIR__ . '/../../includes/Report.php';

requireLogin();

$reportId = $_GET['id'] ?? '';
if (empty($reportId)) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance();
$reportModel = new Report();
$report = $reportModel->getByReportId($reportId);

if (!$report) {
    header('Location: index.php?error=notfound');
    exit;
}

$error = null;
$success = null;
$currentScore = $report['report_credibility_score'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $newScore = (int)$_POST['score'];
        $justification = trim($_POST['justification']);
        
        if ($newScore < 0 || $newScore > 100) {
            throw new Exception('Score must be between 0 and 100');
        }
        
        if (empty($justification)) {
            throw new Exception('Please provide a justification for changing the credibility score');
        }
        
        $difference = abs($newScore - $currentScore);
        if (!hasRole('admin') && $difference > 20) {
            throw new Exception('Staff can only adjust credibility scores by ±20 points. Contact an admin for larger adjustments.');
        }
        
        $sql = "UPDATE reports SET report_credibility_score = ?, credibility_justification = ?, updated_at = NOW() WHERE report_id = ?";
        $db->execute($sql, [$newScore, Security::encrypt($justification), $reportId]);
        
        $sql = "INSERT INTO credibility_audit (report_id, score_type, previous_score, new_score, justification, changed_by, changed_at) 
                VALUES (?, 'report', ?, ?, ?, ?, NOW())";
        $db->execute($sql, [$reportId, $currentScore, $newScore, $justification, $_SESSION['username']]);
        
        $reportModel->addTimeline($reportId, $report['status'], "Credibility score adjusted from {$currentScore} to {$newScore}", 'staff', $_SESSION['username']);
        logAudit("Adjusted credibility for report {$reportId} from {$currentScore} to {$newScore}", $reportId);
        
        $success = "Credibility score updated successfully!";
        $currentScore = $newScore;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Adjust Credibility | ' . $reportId;
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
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
    body { background: #f9f9f9; font-family: 'Inter', sans-serif; }
</style>
</head>
<body class="bg-[#f9f9f9]">

<div class="min-h-screen flex items-center justify-center p-6">
    <div class="max-w-lg w-full bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-[#0a2647] to-[#144272]">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[#f59e0b] text-3xl">analytics</span>
                <div>
                    <h1 class="text-xl font-bold text-white">Adjust Credibility Score</h1>
                    <p class="text-xs text-white/70">Case ID: <?php echo htmlspecialchars($reportId); ?></p>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded mb-6">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-green-500">check_circle</span>
                        <span class="text-green-700"><?php echo $success; ?></span>
                    </div>
                </div>
                <a href="view.php?id=<?php echo urlencode($reportId); ?>" class="block w-full text-center py-3 bg-[#0a2647] text-white rounded-lg font-semibold">← Back to Report</a>
            <?php else: ?>
                
                <?php if ($error): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded mb-6">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-red-500">error</span>
                            <span class="text-red-700"><?php echo $error; ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!hasRole('admin')): ?>
                <div class="mb-6 p-3 bg-yellow-50 border-l-4 border-yellow-500 rounded">
                    <p class="text-xs text-yellow-700">⚠️ Staff can only adjust credibility scores by ±20 points. Admin can make any adjustment.</p>
                </div>
                <?php endif; ?>
                
                <div class="text-center mb-6">
                    <div class="text-6xl font-bold text-[#0a2647]" id="scoreDisplay"><?php echo $currentScore; ?><span class="text-2xl">/100</span></div>
                    <div class="w-full bg-slate-200 rounded-full h-3 mt-3">
                        <div class="bg-[#0a2647] h-3 rounded-full transition-all" id="scoreBar" style="width: <?php echo $currentScore; ?>%"></div>
                    </div>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Adjust Score: <span id="sliderValue" class="text-[#0a2647]"><?php echo $currentScore; ?></span></label>
                        <input type="range" name="score" id="scoreSlider" min="0" max="100" value="<?php echo $currentScore; ?>" class="w-full" oninput="updateScore(this.value)">
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Justification for Change <span class="text-red-500">*</span></label>
                        <textarea name="justification" rows="3" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[#0a2647]" placeholder="Explain why you are adjusting this credibility score..." required></textarea>
                        <p class="text-xs text-slate-400 mt-1">This justification will be logged for audit purposes.</p>
                    </div>
                    
                    <button type="submit" class="w-full py-3 bg-[#0a2647] text-white rounded-lg font-semibold hover:bg-[#144272] transition-colors">Update Credibility Score</button>
                    <a href="view.php?id=<?php echo urlencode($reportId); ?>" class="block w-full text-center py-3 mt-3 text-slate-500 hover:text-slate-700">Cancel</a>
                </form>
                
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function updateScore(value) {
        document.getElementById('scoreDisplay').innerHTML = value + '<span class="text-2xl">/100</span>';
        document.getElementById('scoreBar').style.width = value + '%';
        document.getElementById('sliderValue').innerHTML = value;
    }
</script>

</body>
</html>