<?php
/**
 * Enforcement Dashboard - SLA Violations and Compliance Tracking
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

requireLogin();

$db = Database::getInstance();

// Get statistics
$stats = $db->fetchOne("
    SELECT 
        COUNT(*) as total_overdue,
        SUM(CASE WHEN agency_acknowledged_at IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 48 HOUR) THEN 1 ELSE 0 END) as ack_overdue,
        SUM(CASE WHEN agency_interim_finding IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 14 DAY) THEN 1 ELSE 0 END) as interim_overdue,
        SUM(CASE WHEN agency_final_disposition IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as final_overdue,
        SUM(CASE WHEN enforcement_escalation_level = 'Escalated' THEN 1 ELSE 0 END) as escalated,
        SUM(CASE WHEN enforcement_escalation_level = 'First_Warning' THEN 1 ELSE 0 END) as first_warning,
        SUM(CASE WHEN enforcement_escalation_level = 'Second_Warning' THEN 1 ELSE 0 END) as second_warning
    FROM reports 
    WHERE status NOT IN ('Closed')
");

// Get SLA violation reports
$violations = $db->fetchAll("
    SELECT report_id, category, location, agency_offender, submitted_at, 
           agency_acknowledged_at, agency_interim_finding, agency_final_disposition,
           enforcement_escalation_level,
           CASE 
               WHEN agency_acknowledged_at IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 48 HOUR) THEN 'acknowledgement'
               WHEN agency_interim_finding IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 14 DAY) THEN 'interim'
               WHEN agency_final_disposition IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 'final'
               ELSE NULL
           END as violation_type,
           TIMESTAMPDIFF(HOUR, submitted_at, NOW()) as hours_since_submission,
           TIMESTAMPDIFF(DAY, submitted_at, NOW()) as days_since_submission
    FROM reports 
    WHERE (agency_acknowledged_at IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 48 HOUR))
       OR (agency_interim_finding IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 14 DAY))
       OR (agency_final_disposition IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 30 DAY))
    ORDER BY 
        CASE 
            WHEN agency_final_disposition IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1
            WHEN agency_interim_finding IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 14 DAY) THEN 2
            ELSE 3
        END ASC,
        submitted_at ASC
    LIMIT 50
");

// Get escalation summary by agency
$agencySummary = $db->fetchAll("
    SELECT 
        agency_offender,
        COUNT(*) as total_reports,
        SUM(CASE WHEN enforcement_escalation_level = 'First_Warning' THEN 1 ELSE 0 END) as warnings,
        SUM(CASE WHEN enforcement_escalation_level = 'Second_Warning' THEN 1 ELSE 0 END) as second_warnings,
        SUM(CASE WHEN enforcement_escalation_level = 'Escalated' THEN 1 ELSE 0 END) as escalated
    FROM reports 
    WHERE enforcement_escalation_level != 'None'
    GROUP BY agency_offender
    ORDER BY escalated DESC, warnings DESC
    LIMIT 10
");

$pageTitle = 'Enforcement Dashboard | NPF Integrity';
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$userRole = $_SESSION['user_role'] ?? 'staff';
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
                        "on-surface": "#1a1c1c"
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
        body { background-color: #f9f9f9; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .severity-critical { background: #dc2626; color: white; }
        .severity-high { background: #f97316; color: white; }
        .severity-medium { background: #fbbf24; color: #92400e; }
        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .btn-icon { padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .btn-primary { background: #0a2647; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-danger { background: #dc2626; color: white; }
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
        <p class="text-xs font-medium tracking-widest text-slate-500 uppercase">Nigeria Police Force</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-sans text-sm tracking-wide">Overview</span>
        </a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">description</span>
            <span class="font-sans text-sm tracking-wide">All Reports</span>
        </a>
        <a href="../patterns/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">query_stats</span>
            <span class="font-sans text-sm tracking-wide">Pattern Detection</span>
        </a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
            <span class="material-symbols-outlined">gavel</span>
            <span class="font-sans text-sm tracking-wide">Enforcement</span>
        </a>
        <a href="../users/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">manage_accounts</span>
            <span class="font-sans text-sm tracking-wide">User Management</span>
        </a>
        <?php if (hasRole('admin')): ?>
        <a href="../audit/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">history</span>
            <span class="font-sans text-sm tracking-wide">Audit Logs</span>
        </a>
        <?php endif; ?>
    </nav>
    <div class="px-6 mt-auto">
        <a href="../logout.php" class="w-full py-3 bg-error text-white font-button text-sm rounded flex items-center justify-center gap-2 hover:opacity-90 transition-opacity">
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

<!-- Top App Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div>
        <h1 class="text-xl font-bold text-primary">Enforcement Dashboard</h1>
        <p class="text-xs text-slate-500">SLA Compliance & Escalation Management</p>
    </div>
    <div class="flex items-center gap-4">
        <a href="history.php" class="text-slate-500 hover:text-primary transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">history</span> Escalation History
        </a>
        <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
    </div>
</header>

<!-- Main Content -->
<main class="ml-64 pt-16 min-h-screen pb-16">
    <div class="p-6 max-w-[1400px] mx-auto space-y-6">
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-red-100 text-red-600 rounded-lg material-symbols-outlined">warning</span>
                </div>
                <h3 class="text-3xl font-bold text-red-600"><?php echo $stats['total_overdue'] ?? 0; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Total SLA Violations</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-orange-100 text-orange-600 rounded-lg material-symbols-outlined">schedule</span>
                </div>
                <h3 class="text-3xl font-bold text-orange-600"><?php echo $stats['ack_overdue'] ?? 0; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Acknowledgement Overdue (48h)</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-yellow-100 text-yellow-600 rounded-lg material-symbols-outlined">pending</span>
                </div>
                <h3 class="text-3xl font-bold text-yellow-600"><?php echo $stats['interim_overdue'] ?? 0; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Interim Finding Overdue (14d)</p>
            </div>
            <div class="bg-white p-5 border border-outline-variant rounded-lg">
                <div class="flex items-center gap-3 mb-3">
                    <span class="p-2 bg-red-100 text-red-600 rounded-lg material-symbols-outlined">gavel</span>
                </div>
                <h3 class="text-3xl font-bold text-red-600"><?php echo $stats['escalated'] ?? 0; ?></h3>
                <p class="text-caption text-slate-500 mt-1">Escalated Cases</p>
            </div>
        </div>
        
        <!-- Escalation Level Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white p-4 border border-outline-variant rounded-lg text-center">
                <span class="material-symbols-outlined text-3xl text-yellow-600">info</span>
                <p class="text-2xl font-bold text-yellow-600"><?php echo $stats['first_warning'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">First Warning Issued</p>
            </div>
            <div class="bg-white p-4 border border-outline-variant rounded-lg text-center">
                <span class="material-symbols-outlined text-3xl text-orange-600">error</span>
                <p class="text-2xl font-bold text-orange-600"><?php echo $stats['second_warning'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">Second Warning Issued</p>
            </div>
            <div class="bg-white p-4 border border-outline-variant rounded-lg text-center">
                <span class="material-symbols-outlined text-3xl text-red-600">report_problem</span>
                <p class="text-2xl font-bold text-red-600"><?php echo $stats['escalated'] ?? 0; ?></p>
                <p class="text-xs text-slate-500">Escalated to ICPC/EFCC</p>
            </div>
        </div>
        
        <!-- Agency Summary Table -->
        <?php if (!empty($agencySummary)): ?>
        <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined">corporate_fare</span>
                    Agencies with Enforcement Actions
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Agency</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Total Reports</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Warnings</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Second Warnings</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Escalated</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($agencySummary as $agency): 
                            $agencyName = Security::decrypt($agency['agency_offender']);
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3 text-sm font-medium"><?php echo htmlspecialchars(substr($agencyName, 0, 50)); ?></td>
                            <td class="px-6 py-3 text-sm"><?php echo $agency['total_reports']; ?></td>
                            <td class="px-6 py-3"><span class="badge bg-yellow-100 text-yellow-700"><?php echo $agency['warnings']; ?> warnings</span></td>
                            <td class="px-6 py-3"><span class="badge bg-orange-100 text-orange-700"><?php echo $agency['second_warnings']; ?> warnings</span></td>
                            <td class="px-6 py-3"><span class="badge bg-red-100 text-red-600"><?php echo $agency['escalated']; ?> escalated</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- SLA Violations Table -->
        <div class="bg-white border border-outline-variant rounded-lg overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
                <h3 class="font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined">schedule</span>
                    Active SLA Violations
                </h3>
                <a href="escalate.php" class="btn-icon btn-danger">
                    <span class="material-symbols-outlined text-sm">send</span> Bulk Escalate
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Report ID</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Category</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Location</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Violation Type</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Time Overdue</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Escalation Level</th>
                            <th class="px-6 py-3 text-left text-[11px] font-bold text-slate-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($violations)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    <span class="material-symbols-outlined text-4xl mb-2">check_circle</span>
                                    <p>No active SLA violations. All reports are compliant!</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($violations as $violation): 
                                $violationTypeText = '';
                                $violationClass = '';
                                $overdueText = '';
                                if ($violation['violation_type'] === 'acknowledgement') {
                                    $violationTypeText = 'Acknowledgement Overdue';
                                    $violationClass = 'bg-red-100 text-red-600';
                                    $overdueText = $violation['hours_since_submission'] - 48 . ' hours overdue';
                                } elseif ($violation['violation_type'] === 'interim') {
                                    $violationTypeText = 'Interim Finding Overdue';
                                    $violationClass = 'bg-orange-100 text-orange-600';
                                    $overdueText = $violation['days_since_submission'] - 14 . ' days overdue';
                                } else {
                                    $violationTypeText = 'Final Disposition Overdue';
                                    $violationClass = 'bg-red-100 text-red-600';
                                    $overdueText = $violation['days_since_submission'] - 30 . ' days overdue';
                                }
                                
                                $escalationText = str_replace('_', ' ', $violation['enforcement_escalation_level']);
                                $escalationClass = $violation['enforcement_escalation_level'] === 'Escalated' ? 'text-red-600 font-bold' : 'text-yellow-600';
                            ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3 font-mono text-sm"><?php echo htmlspecialchars($violation['report_id']); ?></td>
                                <td class="px-6 py-3 text-sm"><?php echo str_replace('_', ' ', $violation['category']); ?></td>
                                <td class="px-6 py-3 text-sm"><?php echo htmlspecialchars($violation['location']); ?></td>
                                <td class="px-6 py-3">
                                    <span class="badge <?php echo $violationClass; ?>"><?php echo $violationTypeText; ?></span>
                                </td>
                                <td class="px-6 py-3 text-sm font-semibold text-red-600"><?php echo $overdueText; ?></td>
                                <td class="px-6 py-3"><span class="<?php echo $escalationClass; ?>"><?php echo $escalationText; ?></span></td>
                                <td class="px-6 py-3">
                                    <a href="../reports/view.php?id=<?php echo urlencode($violation['report_id']); ?>" class="btn-icon btn-primary">
                                        <span class="material-symbols-outlined text-sm">visibility</span> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- SLA Timeline Info -->
        <div class="bg-slate-50 border border-outline-variant rounded-lg p-4">
            <h4 class="text-sm font-semibold text-primary mb-2 flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">info</span>
                Service Level Agreement (SLA) Timeline
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-green-500"></div>
                    <span>Stage 1: Acknowledgement - <strong>48 hours</strong></span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                    <span>Stage 2: Interim Finding - <strong>14 days</strong></span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 rounded-full bg-red-500"></div>
                    <span>Stage 3: Final Disposition - <strong>30 days</strong></span>
                </div>
            </div>
        </div>
    </div>
</main>

</body>
</html>