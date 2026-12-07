<?php
/**
 * View Single Report - Full report details with timeline
 * ADMIN ONLY
 */

// UNIVERSAL ADMIN CHECK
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

$reportId = $_GET['id'] ?? '';
if (empty($reportId)) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance();
$reportModel = new Report();
$report = $reportModel->getByReportId($reportId);

// DEBUG: Check if decryption worked
if (!$report) {
    header('Location: index.php?error=notfound');
    exit;
}

// Verify decryption worked - if still encrypted, try manual decryption
if (!empty($report['description']) && (strpos($report['description'], '�') !== false || strlen($report['description']) > 500 && strpos($report['description'], 'RPT-') === false)) {
    // Try manual decryption
    try {
        $report['description'] = Security::decrypt($report['description']);
        $report['agency_offender'] = Security::decrypt($report['agency_offender']);
    } catch (Exception $e) {
        // Log error but continue
        error_log("Decryption failed for report {$reportId}: " . $e->getMessage());
    }
}

// Get timeline
$timeline = $reportModel->getTimeline($reportId);

// Get assigned staff name
$assignedName = 'Unassigned';
if ($report['assigned_to']) {
    $staff = $db->fetchOne("SELECT full_name FROM users WHERE id = ?", [$report['assigned_to']]);
    $assignedName = $staff['full_name'] ?? 'Unknown';
}

// Calculate SLA status
$submittedTime = strtotime($report['submitted_at']);
$hoursElapsed = (time() - $submittedTime) / 3600;
$daysElapsed = $hoursElapsed / 24;

$slaStatus = 'green';
$slaMessage = 'Within SLA';
$slaColor = 'text-green-600';
if (!$report['agency_acknowledged_at'] && $hoursElapsed > 48) {
    $slaStatus = 'red';
    $slaMessage = 'OVERDUE: Acknowledgement';
    $slaColor = 'text-red-600';
} elseif (!$report['agency_interim_finding'] && $daysElapsed > 14) {
    $slaStatus = 'yellow';
    $slaMessage = 'Delayed: Interim finding';
    $slaColor = 'text-yellow-600';
} elseif (!$report['agency_final_disposition'] && $daysElapsed > 30) {
    $slaStatus = 'red';
    $slaMessage = 'OVERDUE: Final disposition';
    $slaColor = 'text-red-600';
}

$pageTitle = 'View Report | ' . $reportId;
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$userRole = $_SESSION['user_role'] ?? 'admin';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&amp;family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<style>
        body { background-color: #f9f9f9; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #d97706; }
        .status-Under_Review { background: #dbeafe; color: #2563eb; }
        .status-Investigation { background: #e0e7ff; color: #4f46e5; }
        .status-Closed { background: #d1fae5; color: #059669; }
        .status-Escalated { background: #fee2e2; color: #dc2626; }
        .btn { padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #003178; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-danger { background: #dc2626; color: white; }
        .timeline-item { position: relative; padding-bottom: 20px; border-left: 2px solid #e5e7eb; margin-left: 20px; padding-left: 24px; }
        .timeline-item::before { content: ''; position: absolute; left: -6px; top: 0; width: 12px; height: 12px; background: #003178; border-radius: 50%; }
        .info-card { background: #f8fafc; border-radius: 12px; padding: 16px; }
    </style>
</head>
<body class="font-body-md text-on-surface">

<!-- Sidebar Navigation -->
<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="text-2xl font-black text-primary">NPF Integrity</h1>
        </div>
        <p class="text-xs font-medium tracking-widest text-slate-500 uppercase">Admin Portal</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-sans text-sm tracking-wide">Overview</span>
        </a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
            <span class="material-symbols-outlined">description</span>
            <span class="font-sans text-sm tracking-wide">All Reports</span>
        </a>
        <a href="../patterns/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">query_stats</span>
            <span class="font-sans text-sm tracking-wide">Pattern Detection</span>
        </a>
        <a href="../enforcement/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">gavel</span>
            <span class="font-sans text-sm tracking-wide">Enforcement</span>
        </a>
        <a href="../users/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">manage_accounts</span>
            <span class="font-sans text-sm tracking-wide">User Management</span>
        </a>
        <a href="../audit/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">history</span>
            <span class="font-sans text-sm tracking-wide">Audit Logs</span>
        </a>
        <a href="../settings/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">settings</span>
            <span class="font-sans text-sm tracking-wide">System Settings</span>
        </a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="../logout.php" class="w-full py-3 bg-red-600 text-white text-sm rounded flex items-center justify-center gap-2 hover:bg-red-700 transition-colors">
            <span class="material-symbols-outlined text-sm">logout</span>
            Logout
        </a>
        <div class="mt-4 pt-4 border-t border-slate-200">
            <div class="flex items-center gap-3">
                <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
                <div>
                    <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="text-[10px] text-slate-500"><?php echo strtoupper($userRole); ?></p>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Top Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div>
        <h1 class="text-xl font-bold text-primary">Report Details</h1>
        <p class="text-xs text-slate-500">Case #<?php echo htmlspecialchars($reportId); ?></p>
    </div>
    <div class="flex items-center gap-4">
        <a href="index.php" class="text-slate-500 hover:text-primary transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Reports
        </a>
        <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
    </div>
</header>

<!-- Main Content -->
<main class="ml-64 pt-20 min-h-screen pb-20">
    <div class="max-w-[1200px] mx-auto px-6 space-y-6">
        
        <!-- Status Banner -->
        <div class="bg-white border border-slate-200 rounded-lg p-5 flex justify-between items-center flex-wrap gap-4">
            <div class="flex items-center gap-4">
                <span class="status-badge status-<?php echo $report['status']; ?>">
                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                    <?php echo str_replace('_', ' ', $report['status']); ?>
                </span>
                <span class="text-sm <?php echo $slaColor; ?> font-semibold">⚡ <?php echo $slaMessage; ?></span>
            </div>
            <div class="flex gap-3">
                <a href="update.php?id=<?php echo urlencode($reportId); ?>" class="btn btn-primary">✏️ Update Status</a>
                <a href="assign.php?id=<?php echo urlencode($reportId); ?>" class="btn btn-primary">👥 Assign</a>
                <a href="credibility.php?id=<?php echo urlencode($reportId); ?>" class="btn btn-warning">📊 Adjust Credibility</a>
                <?php if (hasRole('admin')): ?>
                <a href="delete.php?id=<?php echo urlencode($reportId); ?>" class="btn btn-danger" onclick="return confirm('Are you sure?')">🗑️ Delete</a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Main Details - 2 columns -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Report Details Card -->
                <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary">📄 Report Information</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Category</p>
                                <p class="font-semibold mt-1"><?php echo str_replace('_', ' ', $report['category']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Location</p>
                                <p class="font-semibold mt-1"><?php echo htmlspecialchars($report['location']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Submitted</p>
                                <p class="font-semibold mt-1"><?php echo date('F d, Y h:i A', strtotime($report['submitted_at'])); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-caption text-slate-500 uppercase">Assigned To</p>
                                <p class="font-semibold mt-1"><?php echo htmlspecialchars($assignedName); ?></p>
                            </div>
                        </div>
                        
                        <!-- Agency/Individual Involved - DECRYPTED -->
                        <div class="info-card">
                            <p class="text-caption text-slate-500 uppercase">Agency/Individual Involved</p>
                            <p class="font-semibold mt-1 text-gray-800"><?php echo !empty($report['agency_offender']) ? htmlspecialchars($report['agency_offender']) : '<span class="text-red-500">Not available</span>'; ?></p>
                        </div>
                        
                        <!-- Description - DECRYPTED -->
                        <div class="info-card">
                            <p class="text-caption text-slate-500 uppercase">Description</p>
                            <div class="mt-2 p-3 bg-gray-100 rounded-lg">
                                <?php if (!empty($report['description'])): ?>
                                    <p class="leading-relaxed whitespace-pre-wrap text-gray-800"><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                                <?php else: ?>
                                    <p class="text-red-500">Description not available or decryption failed.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Evidence Download -->
                        <?php if ($report['evidence_path']): ?>
                        <div class="info-card">
                            <p class="text-caption text-slate-500 uppercase">Evidence</p>
                            <?php 
                            // Get just the filename from the path
                            $evidenceFile = basename($report['evidence_path']);
                            $downloadUrl = '../../download.php?file=' . urlencode($evidenceFile) . '&report=' . urlencode($reportId);
                            ?>
                            <a href="<?php echo $downloadUrl; ?>" class="mt-2 inline-flex items-center gap-2 text-primary font-semibold hover:underline" target="_blank">
                                <span class="material-symbols-outlined">download</span> Download Evidence File
                            </a>
                            <p class="text-xs text-slate-400 mt-1">Filename: <?php echo htmlspecialchars($evidenceFile); ?></p>
                        </div>
                        <?php else: ?>
                        <div class="info-card">
                            <p class="text-caption text-slate-500 uppercase">Evidence</p>
                            <p class="text-slate-500">No evidence uploaded</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Timeline -->
                <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary">📅 Case Timeline</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($timeline)): ?>
                            <p class="text-center text-slate-500 py-4">No timeline events yet.</p>
                        <?php else: ?>
                            <?php foreach ($timeline as $item): ?>
                            <div class="timeline-item">
                                <div class="flex justify-between flex-wrap gap-2 mb-1">
                                    <span class="font-semibold"><?php echo str_replace('_', ' ', $item['status']); ?></span>
                                    <span class="text-xs text-slate-400"><?php echo date('M d, Y h:i A', strtotime($item['created_at'])); ?></span>
                                </div>
                                <?php if ($item['note']): ?>
                                <p class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($item['note']); ?></p>
                                <?php endif; ?>
                                <p class="text-xs text-slate-400 mt-1">by <?php echo $item['created_by'] ?? 'System'; ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar - 1 column -->
            <div class="space-y-6">
                <!-- Credibility Scores -->
                <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary">📊 Credibility Scores</h3>
                    </div>
                    <div class="p-6 space-y-6">
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-sm font-medium">Report Credibility</span>
                                <span class="text-2xl font-bold text-primary"><?php echo $report['report_credibility_score'] ?? 'N/A'; ?>/100</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2">
                                <div class="bg-primary h-2 rounded-full" style="width: <?php echo $report['report_credibility_score'] ?? 0; ?>%"></div>
                            </div>
                        </div>
                        <?php if ($report['agency_action_credibility']): ?>
                        <div>
                            <div class="flex justify-between mb-2">
                                <span class="text-sm font-medium">Agency Action</span>
                                <span class="text-2xl font-bold text-primary"><?php echo $report['agency_action_credibility']; ?>/100</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2">
                                <div class="bg-secondary h-2 rounded-full" style="width: <?php echo $report['agency_action_credibility']; ?>%"></div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Enforcement Status -->
                <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary">⚖️ Enforcement Status</h3>
                    </div>
                    <div class="p-6 space-y-3">
                        <div class="flex justify-between">
                            <span class="text-sm">Acknowledgement</span>
                            <span class="text-sm font-semibold <?php echo $report['agency_acknowledged_at'] ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo $report['agency_acknowledged_at'] ? '✓ Completed' : '⏳ Pending'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm">Interim Finding</span>
                            <span class="text-sm font-semibold <?php echo $report['agency_interim_finding'] ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo $report['agency_interim_finding'] ? '✓ Submitted' : '⏳ Pending'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm">Final Disposition</span>
                            <span class="text-sm font-semibold <?php echo $report['agency_final_disposition'] ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo $report['agency_final_disposition'] ? '✓ Completed' : '⏳ Pending'; ?>
                            </span>
                        </div>
                        <div class="pt-3 mt-3 border-t border-slate-200">
                            <div class="flex justify-between">
                                <span class="text-sm">Escalation Level</span>
                                <span class="text-sm font-bold <?php echo $report['enforcement_escalation_level'] === 'Escalated' ? 'text-red-600' : 'text-slate-500'; ?>">
                                    <?php echo str_replace('_', ' ', $report['enforcement_escalation_level'] ?? 'None'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

</body>
</html>