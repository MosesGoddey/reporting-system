<?php
/**
 * Manual Escalation - Escalate reports to oversight bodies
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
require_once __DIR__ . '/../../includes/AgencyNotifier.php';

requireLogin();

$db = Database::getInstance();
$reportModel = new Report();

// Get eligible reports for escalation
$eligibleReports = $db->fetchAll("
    SELECT report_id, category, location, agency_offender, submitted_at, status,
           enforcement_escalation_level
    FROM reports 
    WHERE status NOT IN ('Closed', 'Escalated')
      AND (agency_final_disposition IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 30 DAY))
    ORDER BY submitted_at ASC
    LIMIT 50
");

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $reportIds = $_POST['report_ids'] ?? [];
        $escalateTo = $_POST['escalate_to'] ?? '';
        $escalationReason = trim($_POST['escalation_reason'] ?? '');
        
        if (empty($reportIds)) {
            throw new Exception('Please select at least one report to escalate');
        }
        
        if (empty($escalateTo)) {
            throw new Exception('Please select an oversight body');
        }
        
        if (empty($escalationReason)) {
            throw new Exception('Please provide a reason for escalation');
        }
        
        $notifier = new AgencyNotifier();
        $escalatedCount = 0;
        foreach ($reportIds as $reportId) {
            try {
                $reportModel->escalate($reportId, $escalationReason, $escalateTo);
                // Send mandatory notification to the agency
                $rpt = $db->fetchOne("SELECT category, location, agency_offender FROM reports WHERE report_id = ?", [$reportId]);
                $notifier->notifyNewEscalation($reportId, $escalateTo, $rpt['category'] ?? '', $rpt['location'] ?? '');
                $escalatedCount++;
            } catch (Exception $e) {
                error_log("Failed to escalate report {$reportId}: " . $e->getMessage());
            }
        }

        logAudit("Manually escalated {$escalatedCount} reports to {$escalateTo}");
        $success = "Successfully escalated {$escalatedCount} report(s) to {$escalateTo}! Mandatory notifications sent to the agency.";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Manual Escalation | NPF Integrity';
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$userRole = $_SESSION['user_role'] ?? 'staff';

// Oversight bodies
$oversightBodies = [
    'ICPC - Independent Corrupt Practices Commission',
    'EFCC - Economic and Financial Crimes Commission',
    'Police Service Commission (PSC)',
    'National Human Rights Commission (NHRC)',
    'Public Complaints Commission (PCC)',
    'Office of the Attorney General',
    'National Assembly - Public Petitions Committee'
];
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
    body { background: #f9f9f9; }
    .form-card { background: white; border-radius: 16px; border: 1px solid #e5e7eb; }
    .btn-primary { background: #0a2647; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; }
    .btn-danger { background: #dc2626; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; }
</style>
</head>
<body>

<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-2xl font-black text-primary">NPF Integrity</h1></div>
    <nav class="flex-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600">📊 Dashboard</a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600">📋 Reports</a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary">⚖️ Enforcement</a>
    </nav>
    <div class="px-6 mt-auto">
        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
            <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
            <div><p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p></div>
        </div>
    </div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <h1 class="text-xl font-bold text-primary">Manual Escalation</h1>
    <a href="index.php" class="text-slate-500">← Back to Dashboard</a>
</header>

<main class="ml-64 pt-20 min-h-screen pb-16">
    <div class="max-w-[1200px] mx-auto px-6">
        <div class="form-card overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-red-700 to-red-600">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-white text-3xl">send</span>
                    <div>
                        <h1 class="text-xl font-bold text-white">Manual Escalation</h1>
                        <p class="text-xs text-white/70">Escalate overdue reports to oversight bodies</p>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <?php if ($success): ?>
                    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded mb-6">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-green-500">check_circle</span>
                            <?php echo $success; ?>
                        </div>
                    </div>
                    <a href="index.php" class="btn-primary inline-block">← Back to Dashboard</a>
                <?php else: ?>
                    
                    <?php if ($error): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded mb-6">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (empty($eligibleReports)): ?>
                        <div class="text-center py-8">
                            <span class="material-symbols-outlined text-5xl text-green-500">check_circle</span>
                            <p class="text-slate-500 mt-3">No reports eligible for escalation at this time.</p>
                            <a href="index.php" class="btn-primary inline-block mt-4">Back to Dashboard</a>
                        </div>
                    <?php else: ?>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-6">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Select Oversight Body <span class="text-red-500">*</span></label>
                            <select name="escalate_to" class="w-full p-3 border border-slate-300 rounded-lg" required>
                                <option value="">-- Select Body --</option>
                                <?php foreach ($oversightBodies as $body): ?>
                                    <option value="<?php echo htmlspecialchars($body); ?>"><?php echo htmlspecialchars($body); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Reason for Escalation <span class="text-red-500">*</span></label>
                            <textarea name="escalation_reason" rows="4" class="w-full p-3 border border-slate-300 rounded-lg" placeholder="Explain why these reports require escalation to external oversight..." required></textarea>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-semibold text-slate-700 mb-3">Select Reports to Escalate <span class="text-red-500">*</span></label>
                            <div class="border border-slate-200 rounded-lg overflow-hidden">
                                <table class="w-full">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs"><input type="checkbox" id="selectAll" class="rounded"></th>
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-slate-500">Report ID</th>
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-slate-500">Category</th>
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-slate-500">Location</th>
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-slate-500">Status</th>
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-slate-500">Days Open</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php foreach ($eligibleReports as $report): 
                                            $daysOpen = floor((time() - strtotime($report['submitted_at'])) / 86400);
                                        ?>
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-2"><input type="checkbox" name="report_ids[]" value="<?php echo $report['report_id']; ?>" class="report-checkbox rounded"></td>
                                            <td class="px-4 py-2 font-mono text-sm"><?php echo htmlspecialchars($report['report_id']); ?></td>
                                            <td class="px-4 py-2 text-sm"><?php echo str_replace('_', ' ', $report['category']); ?></td>
                                            <td class="px-4 py-2 text-sm"><?php echo htmlspecialchars($report['location']); ?></td>
                                            <td class="px-4 py-2"><span class="px-2 py-1 rounded-full text-xs bg-red-100 text-red-600">Overdue</span></td>
                                            <td class="px-4 py-2 text-sm font-semibold text-red-600"><?php echo $daysOpen; ?> days</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-danger w-full hover:bg-red-700 transition-colors">
                            <span class="material-symbols-outlined text-sm">send</span> Escalate Selected Reports
                        </button>
                    </form>
                    
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
    document.getElementById('selectAll')?.addEventListener('change', function(e) {
        document.querySelectorAll('.report-checkbox').forEach(cb => cb.checked = e.target.checked);
    });
</script>

</body>
</html>