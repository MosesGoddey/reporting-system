<?php
/**
 * Assign Report to Staff Member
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

$staffList = $db->fetchAll("SELECT id, username, full_name FROM users WHERE is_active = 1 AND role IN ('staff', 'admin') ORDER BY full_name");

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $staffId = (int)$_POST['staff_id'];
        
        $staff = $db->fetchOne("SELECT id, full_name FROM users WHERE id = ? AND is_active = 1", [$staffId]);
        if (!$staff) {
            throw new Exception('Invalid staff member selected');
        }
        
        $sql = "UPDATE reports SET assigned_to = ?, assigned_by = ?, assigned_at = NOW(), updated_at = NOW() WHERE report_id = ?";
        $db->execute($sql, [$staffId, $_SESSION['user_id'], $reportId]);
        
        $reportModel->addTimeline($reportId, $report['status'], "Assigned to {$staff['full_name']}", 'staff', $_SESSION['username']);
        logAudit("Assigned report {$reportId} to staff ID {$staffId}", $reportId);
        
        $success = "Report assigned successfully!";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Assign Report | ' . $reportId;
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
        <div class="px-6 py-5 bg-gradient-to-r from-[#0a2647] to-[#144272]">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[#f59e0b] text-3xl">group_add</span>
                <div>
                    <h1 class="text-xl font-bold text-white">Assign Report</h1>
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
                
                <?php if ($report['assigned_to']): 
                    $currentStaff = $db->fetchOne("SELECT full_name FROM users WHERE id = ?", [$report['assigned_to']]);
                ?>
                <div class="mb-6 p-4 bg-slate-50 rounded-lg">
                    <p class="text-sm text-slate-600">Currently assigned to: <strong><?php echo htmlspecialchars($currentStaff['full_name'] ?? 'Unknown'); ?></strong></p>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Assign to Staff Member</label>
                        <select name="staff_id" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[#0a2647]" required>
                            <option value="">-- Select Staff --</option>
                            <?php foreach ($staffList as $staff): ?>
                                <option value="<?php echo $staff['id']; ?>" <?php echo ($report['assigned_to'] == $staff['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($staff['full_name']); ?> (<?php echo $staff['username']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="w-full py-3 bg-[#0a2647] text-white rounded-lg font-semibold hover:bg-[#144272] transition-colors">Assign Report</button>
                    <a href="view.php?id=<?php echo urlencode($reportId); ?>" class="block w-full text-center py-3 mt-3 text-slate-500 hover:text-slate-700">Cancel</a>
                </form>
                
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>