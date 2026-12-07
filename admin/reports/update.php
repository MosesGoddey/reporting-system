<?php
/**
 * Update Report Status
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $newStatus = $_POST['status'] ?? '';
        $note = trim($_POST['note'] ?? '');
        
        $validStatuses = ['Pending', 'Under_Review', 'Investigation', 'Awaiting_Agency_Response', 'Closed', 'Escalated'];
        if (!in_array($newStatus, $validStatuses)) {
            throw new Exception('Invalid status selected');
        }
        
        $reportModel->updateStatus($reportId, $newStatus, $note, $_SESSION['username']);
        
        $success = "Report status updated successfully!";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Update Status | ' . $reportId;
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
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
</style>
</head>
<body class="bg-[#f9f9f9]">

<div class="min-h-screen flex items-center justify-center p-6">
    <div class="max-w-lg w-full bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-[#0a2647] to-[#144272]">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[#f59e0b] text-3xl">edit_note</span>
                <div>
                    <h1 class="text-xl font-bold text-white">Update Report Status</h1>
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
                
                <div class="mb-6 p-4 bg-slate-50 rounded-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-slate-500">Current Status</span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700"><?php echo str_replace('_', ' ', $report['status']); ?></span>
                    </div>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">New Status</label>
                        <select name="status" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[#0a2647] focus:border-[#0a2647]">
                            <option value="Pending" <?php echo $report['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Under_Review" <?php echo $report['status'] === 'Under_Review' ? 'selected' : ''; ?>>Under Review</option>
                            <option value="Investigation" <?php echo $report['status'] === 'Investigation' ? 'selected' : ''; ?>>Investigation</option>
                            <option value="Awaiting_Agency_Response" <?php echo $report['status'] === 'Awaiting_Agency_Response' ? 'selected' : ''; ?>>Awaiting Agency Response</option>
                            <option value="Closed" <?php echo $report['status'] === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                            <option value="Escalated" <?php echo $report['status'] === 'Escalated' ? 'selected' : ''; ?>>Escalated</option>
                        </select>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Internal Note / Response</label>
                        <textarea name="note" rows="4" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[#0a2647]" placeholder="Add a note about this status change..."></textarea>
                    </div>
                    
                    <button type="submit" class="w-full py-3 bg-[#0a2647] text-white rounded-lg font-semibold hover:bg-[#144272] transition-colors">Update Status</button>
                    <a href="view.php?id=<?php echo urlencode($reportId); ?>" class="block w-full text-center py-3 mt-3 text-slate-500 hover:text-slate-700">Cancel</a>
                </form>
                
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>