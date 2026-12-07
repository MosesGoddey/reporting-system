<?php
/**
 * View Report - Staff view of assigned report with full details
 * Staff Portal - NPF Integrity Commission
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// If user is admin, redirect to admin dashboard
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: ../admin/index.php');
    exit;
}

// If user is not staff, redirect to login
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Report.php';

$reportId = $_GET['id'] ?? '';
if (empty($reportId)) {
    header('Location: reports.php');
    exit;
}

$db = Database::getInstance();
$reportModel = new Report();

// Check if report is assigned to this staff member
$report = $reportModel->getByReportId($reportId);
if (!$report || ($report['assigned_to'] != $_SESSION['user_id'])) {
    header('Location: reports.php?error=unauthorized');
    exit;
}

// Get timeline
$timeline = $reportModel->getTimeline($reportId);

// Calculate SLA status
$submittedTime = strtotime($report['submitted_at']);
$hoursElapsed = (time() - $submittedTime) / 3600;
$daysElapsed = $hoursElapsed / 24;
$daysOpen = floor($daysElapsed);

$slaStatus = 'green';
$slaMessage = 'Within SLA';
$slaColor = 'text-green-600';
$slaBg = 'bg-green-50';

if (!$report['agency_acknowledged_at'] && $hoursElapsed > 48) {
    $slaStatus = 'red';
    $slaMessage = 'OVERDUE: Agency acknowledgement';
    $slaColor = 'text-red-600';
    $slaBg = 'bg-red-50';
} elseif ($report['agency_acknowledged_at'] && !$report['agency_interim_finding'] && $daysElapsed > 14) {
    $slaStatus = 'yellow';
    $slaMessage = 'DELAYED: Interim finding overdue';
    $slaColor = 'text-yellow-600';
    $slaBg = 'bg-yellow-50';
} elseif ($report['agency_acknowledged_at'] && !$report['agency_final_disposition'] && $daysElapsed > 30) {
    $slaStatus = 'red';
    $slaMessage = 'OVERDUE: Final disposition';
    $slaColor = 'text-red-600';
    $slaBg = 'bg-red-50';
}

if ($report['enforcement_escalation_level'] === 'Escalated') {
    $slaStatus = 'red';
    $slaMessage = 'ESCALATED: Sent to external body';
    $slaColor = 'text-red-600';
    $slaBg = 'bg-red-50';
}

// Get assigned staff name
$assignedName = 'Unassigned';
if ($report['assigned_to']) {
    $staff = $db->fetchOne("SELECT full_name FROM users WHERE id = ?", [$report['assigned_to']]);
    $assignedName = $staff['full_name'] ?? 'Unknown';
}

$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userRank = $_SESSION['rank'] ?? 'Staff Investigator';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$pageTitle = 'View Report | ' . $reportId;
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#003178",
                        "secondary": "#005db7",
                        "tertiary": "#003f0b",
                        "error": "#ba1a1a",
                        "warning": "#f59e0b",
                        "background": "#f9f9f9",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-surface-variant": "#434652",
                        "outline-variant": "#c3c6d4"
                    },
                    "fontFamily": {
                        "h1": ["Poppins"],
                        "h2": ["Poppins"],
                        "h3": ["Poppins"],
                        "body-md": ["Inter"],
                        "caption": ["Inter"],
                        "label-mono": ["JetBrains Mono"]
                    }
                },
            },
        }
    </script>
<style>
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        body { background-color: #f9f9f9; }
        .status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #d97706; }
        .status-Under_Review { background: #dbeafe; color: #2563eb; }
        .status-Investigation { background: #e0e7ff; color: #4f46e5; }
        .status-Awaiting_Agency_Response { background: #fef3c7; color: #d97706; }
        .status-Closed { background: #d1fae5; color: #059669; }
        .status-Escalated { background: #fee2e2; color: #dc2626; }
        .info-card { background: #f8fafc; border-radius: 12px; padding: 16px; transition: all 0.2s; }
        .info-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .timeline-item { position: relative; padding-bottom: 20px; border-left: 2px solid #e5e7eb; margin-left: 20px; padding-left: 24px; }
        .timeline-item::before { content: ''; position: absolute; left: -6px; top: 0; width: 12px; height: 12px; background: #003178; border-radius: 50%; border: 2px solid white; }
        .timeline-item.completed::before { background: #059669; }
        .timeline-item.overdue::before { background: #dc2626; }
        .credibility-bar { transition: width 0.5s ease; }
        .action-btn { transition: all 0.2s; }
        .action-btn:hover { transform: translateY(-2px); }
    </style>
</head>
<body class="font-body-md text-on-surface">

<!-- SideNavBar Component -->
<aside class="h-screen w-64 border-r fixed left-0 top-0 bg-slate-50 border-slate-200 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="font-h3 text-primary leading-tight">NPF Staff</h1>
        </div>
        <p class="font-caption text-slate-500 uppercase tracking-wider mt-1">Nigeria Police Force</p>
    </div>
    <nav class="flex-1 px-3 space-y-1">
        <a href="index.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-body-sm">Dashboard</span>
        </a>
        <a href="reports.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-100 text-primary font-semibold border-r-4 border-primary transition-all duration-200">
            <span class="material-symbols-outlined">assignment</span>
            <span class="font-body-sm">My Reports</span>
        </a>
        <a href="overdue.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">notification_important</span>
            <span class="font-body-sm">Overdue Alerts</span>
        </a>
        <a href="update_status.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">update</span>
            <span class="font-body-sm">Update Status</span>
        </a>
        <a href="credibility.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">analytics</span>
            <span class="font-body-sm">Credibility Scores</span>
        </a>
        <a href="profile.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">person</span>
            <span class="font-body-sm">Profile</span>
        </a>
    </nav>
    <div class="px-3 pt-6 border-t border-slate-200">
        <a href="logout.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">logout</span>
            <span class="font-body-sm">Logout</span>
        </a>
    </div>
</aside>

<!-- Main Content Area -->
<main class="ml-64 min-h-screen">
    <!-- Top Utility Bar -->
    <header class="h-16 flex items-center justify-between px-8 bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="flex items-center gap-4">
            <h1 class="text-xl font-bold text-primary">Report Details</h1>
            <span class="px-3 py-1 bg-slate-100 rounded-full text-xs font-mono"><?php echo htmlspecialchars($reportId); ?></span>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right">
                <p class="font-body-sm font-semibold text-on-surface"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] uppercase font-bold text-slate-500"><?php echo htmlspecialchars($userRank); ?></p>
            </div>
            <img class="w-10 h-10 rounded-full object-cover border border-slate-200" src="<?php echo $userAvatar; ?>" alt="Profile">
        </div>
    </header>

    <div class="p-8 max-w-[1400px] mx-auto space-y-8">
        
        <!-- Page Header with Actions -->
        <div class="flex flex-wrap justify-between items-start gap-4">
            <div>
                <div class="flex items-center gap-3 mb-2 flex-wrap">
                    <h2 class="font-h1 text-primary">Case Details</h2>
                    <span class="status-badge status-<?php echo $report['status']; ?>">
                        <span class="w-2 h-2 rounded-full bg-current"></span>
                        <?php echo str_replace('_', ' ', $report['status']); ?>
                    </span>
                    <?php if ($daysOpen > 7 && $report['status'] != 'Closed'): ?>
                        <span class="px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-semibold flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">warning</span>
                            <?php echo $daysOpen; ?> days open
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-on-surface-variant">Submitted on <?php echo date('F d, Y \a\t h:i A', strtotime($report['submitted_at'])); ?></p>
            </div>
            <div class="flex gap-3">
                <a href="update_status.php?id=<?php echo urlencode($reportId); ?>" class="action-btn bg-primary text-white px-5 py-2.5 rounded-lg font-semibold text-sm flex items-center gap-2 hover:bg-primary/90">
                    <span class="material-symbols-outlined text-sm">edit_note</span>
                    Update Status
                </a>
                <a href="reports.php" class="action-btn border border-slate-300 text-slate-600 px-5 py-2.5 rounded-lg font-semibold text-sm flex items-center gap-2 hover:bg-slate-50">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Back to Reports
                </a>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- Left Column - Main Details (8 columns) -->
            <div class="lg:col-span-8 space-y-6">
                
                <!-- Report Information Card -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">info</span>
                            Report Information
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="info-card">
                                <p class="text-xs text-slate-500 uppercase tracking-wider mb-1">Category</p>
                                <p class="font-semibold text-slate-800"><?php echo str_replace('_', ' ', $report['category']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-xs text-slate-500 uppercase tracking-wider mb-1">Location</p>
                                <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($report['location']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-xs text-slate-500 uppercase tracking-wider mb-1">Agency/Individual Involved</p>
                                <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($report['agency_offender']); ?></p>
                            </div>
                            <div class="info-card">
                                <p class="text-xs text-slate-500 uppercase tracking-wider mb-1">Assigned To</p>
                                <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($assignedName); ?></p>
                            </div>
                        </div>
                        
                        <div class="mt-5 pt-4 border-t border-slate-200">
                            <p class="text-xs text-slate-500 uppercase tracking-wider mb-2">Detailed Description</p>
                            <div class="bg-slate-50 rounded-lg p-4">
                                <p class="text-slate-700 leading-relaxed whitespace-pre-wrap"><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                            </div>
                        </div>
                        
                        <?php if ($report['evidence_path']): ?>
                        <div class="mt-5 pt-4 border-t border-slate-200">
                            <p class="text-xs text-slate-500 uppercase tracking-wider mb-2">Evidence Attachments</p>
                            <a href="../download.php?file=<?php echo urlencode($report['evidence_path']); ?>&report=<?php echo urlencode($reportId); ?>" class="inline-flex items-center gap-2 text-primary hover:underline">
                                <span class="material-symbols-outlined">download</span>
                                Download Evidence File
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timeline Card -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">timeline</span>
                            Case Timeline
                        </h3>
                    </div>
                    <div class="p-6 max-h-96 overflow-y-auto">
                        <?php if (empty($timeline)): ?>
                            <div class="text-center py-8 text-slate-500">
                                <span class="material-symbols-outlined text-4xl mb-2">schedule</span>
                                <p>No timeline events yet</p>
                            </div>
                        <?php else: ?>
                            <?php 
                            $statusIcons = [
                                'Submitted' => 'check_circle',
                                'Pending' => 'pending',
                                'Under_Review' => 'visibility',
                                'Investigation' => 'search',
                                'Closed' => 'task_alt',
                                'Escalated' => 'warning'
                            ];
                            foreach ($timeline as $item): 
                                $icon = $statusIcons[$item['status']] ?? 'receipt';
                                $isCompleted = in_array($item['status'], ['Closed', 'Resolved']);
                                $isOverdue = strpos($item['note'], 'overdue') !== false || strpos($item['note'], 'Overdue') !== false;
                            ?>
                            <div class="timeline-item <?php echo $isCompleted ? 'completed' : ($isOverdue ? 'overdue' : ''); ?>">
                                <div class="flex justify-between items-start flex-wrap gap-2 mb-1">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-sm text-slate-500"><?php echo $icon; ?></span>
                                        <span class="font-semibold text-sm"><?php echo str_replace('_', ' ', $item['status']); ?></span>
                                    </div>
                                    <span class="text-xs text-slate-400"><?php echo date('M d, Y h:i A', strtotime($item['created_at'])); ?></span>
                                </div>
                                <?php if ($item['note']): ?>
                                    <p class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($item['note']); ?></p>
                                <?php endif; ?>
                                <p class="text-xs text-slate-400 mt-1">by <?php echo htmlspecialchars($item['created_by'] ?? 'System'); ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column - Sidebar (4 columns) -->
            <div class="lg:col-span-4 space-y-6">
                
                <!-- SLA Compliance Card -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">schedule</span>
                            SLA Compliance
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="<?php echo $slaBg; ?> rounded-lg p-4 mb-4">
                            <div class="flex items-center gap-3">
                                <?php if ($slaStatus === 'green'): ?>
                                    <span class="material-symbols-outlined text-green-600 text-3xl">check_circle</span>
                                <?php elseif ($slaStatus === 'yellow'): ?>
                                    <span class="material-symbols-outlined text-yellow-600 text-3xl">pending</span>
                                <?php else: ?>
                                    <span class="material-symbols-outlined text-red-600 text-3xl">warning</span>
                                <?php endif; ?>
                                <div>
                                    <p class="font-bold <?php echo $slaColor; ?>"><?php echo $slaMessage; ?></p>
                                    <p class="text-xs text-slate-500 mt-1">Days since submission: <?php echo $daysOpen; ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm">Acknowledgement (48h)</span>
                                <?php if ($report['agency_acknowledged_at']): ?>
                                    <span class="text-xs text-green-600 flex items-center gap-1">✓ <?php echo date('M d', strtotime($report['agency_acknowledged_at'])); ?></span>
                                <?php else: ?>
                                    <span class="text-xs text-red-500">Pending</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm">Interim Finding (14d)</span>
                                <?php if ($report['agency_interim_finding']): ?>
                                    <span class="text-xs text-green-600">✓ Submitted</span>
                                <?php else: ?>
                                    <span class="text-xs text-red-500">Pending</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm">Final Disposition (30d)</span>
                                <?php if ($report['agency_final_disposition']): ?>
                                    <span class="text-xs text-green-600">✓ Completed</span>
                                <?php else: ?>
                                    <span class="text-xs text-red-500">Pending</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($report['enforcement_escalation_level'] !== 'None'): ?>
                        <div class="mt-4 pt-3 border-t border-slate-200">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-semibold">Escalation Level</span>
                                <span class="text-xs font-bold text-red-600"><?php echo str_replace('_', ' ', $report['enforcement_escalation_level']); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Credibility Score Card -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">analytics</span>
                            Credibility Analysis
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="text-center mb-4">
                            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full <?php 
                                echo $report['report_credibility_score'] >= 70 ? 'bg-green-100' : ($report['report_credibility_score'] >= 40 ? 'bg-yellow-100' : 'bg-red-100'); 
                            ?>">
                                <span class="text-3xl font-bold <?php 
                                    echo $report['report_credibility_score'] >= 70 ? 'text-green-600' : ($report['report_credibility_score'] >= 40 ? 'text-yellow-600' : 'text-red-600'); 
                                ?>"><?php echo $report['report_credibility_score'] ?? 'N/A'; ?></span>
                            </div>
                            <p class="text-sm text-slate-500 mt-2">Overall Credibility Score</p>
                        </div>
                        
                        <div class="space-y-3">
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Evidence Quality (40%)</span>
                                    <span class="font-semibold"><?php echo $report['evidence_score'] ?? 0; ?>/40</span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-2">
                                    <div class="bg-primary h-2 rounded-full credibility-bar" style="width: <?php echo ($report['evidence_score'] ?? 0) / 40 * 100; ?>%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Detail Level (30%)</span>
                                    <span class="font-semibold"><?php echo $report['detail_score'] ?? 0; ?>/30</span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-2">
                                    <div class="bg-primary h-2 rounded-full credibility-bar" style="width: <?php echo ($report['detail_score'] ?? 0) / 30 * 100; ?>%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Corroboration (20%)</span>
                                    <span class="font-semibold"><?php echo $report['corroboration_score'] ?? 0; ?>/20</span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-2">
                                    <div class="bg-primary h-2 rounded-full credibility-bar" style="width: <?php echo ($report['corroboration_score'] ?? 0) / 20 * 100; ?>%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Location Provided (10%)</span>
                                    <span class="font-semibold"><?php echo $report['location_score'] ?? 0; ?>/10</span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-2">
                                    <div class="bg-primary h-2 rounded-full credibility-bar" style="width: <?php echo ($report['location_score'] ?? 0) / 10 * 100; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($report['agency_action_credibility']): ?>
                        <div class="mt-4 pt-4 border-t border-slate-200">
                            <p class="text-xs text-slate-500 mb-2">Agency Response Credibility</p>
                            <div class="flex items-center gap-3">
                                <span class="text-2xl font-bold text-secondary"><?php echo $report['agency_action_credibility']; ?>/100</span>
                                <div class="flex-1 bg-slate-200 rounded-full h-2">
                                    <div class="bg-secondary h-2 rounded-full" style="width: <?php echo $report['agency_action_credibility']; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Agency Response Card -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">account_balance</span>
                            Agency Response
                        </h3>
                    </div>
                    <div class="p-6">
                        <?php if ($report['agency_interim_finding']): ?>
                            <div class="mb-4">
                                <p class="text-xs text-slate-500 mb-1">Interim Finding</p>
                                <div class="bg-slate-50 rounded-lg p-3">
                                    <p class="text-sm text-slate-700"><?php echo htmlspecialchars($report['agency_interim_finding']); ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-slate-500">
                                <span class="material-symbols-outlined text-3xl mb-2">pending</span>
                                <p class="text-sm">No interim finding submitted yet</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($report['agency_final_disposition']): ?>
                            <div class="mt-4 pt-3 border-t border-slate-200">
                                <p class="text-xs text-slate-500 mb-1">Final Disposition</p>
                                <div class="bg-slate-50 rounded-lg p-3">
                                    <p class="text-sm text-slate-700"><?php echo htmlspecialchars($report['agency_final_disposition']); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions Card -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">bolt</span>
                            Quick Actions
                        </h3>
                    </div>
                    <div class="p-4 space-y-2">
                        <a href="update_status.php?id=<?php echo urlencode($reportId); ?>" class="flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition-colors">
                            <span class="text-sm flex items-center gap-2"><span class="material-symbols-outlined text-sm">edit_note</span> Update Status</span>
                            <span class="material-symbols-outlined text-sm">chevron_right</span>
                        </a>
                        <a href="credibility.php" class="flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition-colors">
                            <span class="text-sm flex items-center gap-2"><span class="material-symbols-outlined text-sm">analytics</span> View Credibility Analysis</span>
                            <span class="material-symbols-outlined text-sm">chevron_right</span>
                        </a>
                        <button onclick="window.print()" class="w-full flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition-colors">
                            <span class="text-sm flex items-center gap-2"><span class="material-symbols-outlined text-sm">print</span> Print Report</span>
                            <span class="material-symbols-outlined text-sm">chevron_right</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="w-full border-t border-slate-200 bg-white mt-8">
        <div class="flex flex-col md:flex-row justify-between items-center py-6 px-8 max-w-[1400px] mx-auto gap-4">
            <p class="text-xs text-slate-500">© <?php echo date('Y'); ?> NPF Integrity Commission • Staff Portal</p>
            <div class="flex gap-6">
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Privacy Policy</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Security Commitment</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Contact Support</a>
            </div>
        </div>
    </footer>
</main>

<script>
    // Animate credibility bars on load
    document.addEventListener('DOMContentLoaded', function() {
        const credibilityBars = document.querySelectorAll('.credibility-bar');
        credibilityBars.forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => {
                bar.style.width = width;
            }, 100);
        });
    });
</script>

</body>
</html>