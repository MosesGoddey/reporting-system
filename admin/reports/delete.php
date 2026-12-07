<?php
/**
 * Delete Report - Admin Only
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

requireAdmin();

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $reason = trim($_POST['reason'] ?? '');
        $confirm = $_POST['confirm'] ?? '';
        
        if ($confirm !== 'DELETE') {
            throw new Exception('Please type "DELETE" to confirm deletion');
        }
        
        if (empty($reason)) {
            throw new Exception('Please provide a reason for deletion');
        }
        
        if ($report['evidence_path'] && file_exists(UPLOAD_DIR . $report['evidence_path'])) {
            unlink(UPLOAD_DIR . $report['evidence_path']);
        }
        
        logAudit("DELETED report {$reportId}. Reason: {$reason}", $reportId);
        
        $sql = "DELETE FROM reports WHERE report_id = ?";
        $db->execute($sql, [$reportId]);
        
        $success = "Report has been permanently deleted.";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Delete Report | ' . $reportId;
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
    <div class="max-w-md w-full bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-red-700 to-red-600">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-white text-3xl">delete_forever</span>
                <div>
                    <h1 class="text-xl font-bold text-white">Delete Report</h1>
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
                <a href="index.php" class="block w-full text-center py-3 bg-[#0a2647] text-white rounded-lg font-semibold">← Back to Reports</a>
            <?php else: ?>
                
                <?php if ($error): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded mb-6">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-red-500">error</span>
                            <span class="text-red-700"><?php echo $error; ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-red-500">warning</span>
                        <div>
                            <p class="font-bold text-red-700">WARNING: This action cannot be undone!</p>
                            <p class="text-sm text-red-600 mt-1">This will permanently delete the report and all associated data including timeline, evidence files, and audit logs.</p>
                        </div>
                    </div>
                </div>
                
                <div class="mb-4 p-3 bg-slate-50 rounded-lg">
                    <p class="text-sm"><strong>Report ID:</strong> <?php echo htmlspecialchars($reportId); ?></p>
                    <p class="text-sm mt-1"><strong>Category:</strong> <?php echo str_replace('_', ' ', $report['category']); ?></p>
                    <p class="text-sm mt-1"><strong>Submitted:</strong> <?php echo date('F d, Y', strtotime($report['submitted_at'])); ?></p>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Reason for deletion <span class="text-red-500">*</span></label>
                        <textarea name="reason" rows="3" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-red-500" placeholder="Explain why this report is being deleted..." required></textarea>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Type "DELETE" to confirm <span class="text-red-500">*</span></label>
                        <input type="text" name="confirm" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-red-500" placeholder="DELETE" required>
                    </div>
                    
                    <button type="submit" class="w-full py-3 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700 transition-colors" onclick="return confirm('Are you absolutely sure? This cannot be undone.')">Permanently Delete Report</button>
                    <a href="view.php?id=<?php echo urlencode($reportId); ?>" class="block w-full text-center py-3 mt-3 text-slate-500 hover:text-slate-700">Cancel</a>
                </form>
                
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>