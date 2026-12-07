<?php
/**
 * Track Report Page - Public Report Tracking
 * WhistleTrack Nigeria - NPF Integrity Commission
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/includes/Report.php';

$error = null;
$report = null;
$timeline = null;
$reportId = null;
$slaStatus = 'green';
$slaMessage = 'Agency on Track';
$slaIcon = 'check_circle';
$daysRemaining = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'track_report') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh the page.');
        }
        
        $reportId = sanitize($_POST['report_id']);
        
        if (empty($reportId)) {
            throw new Exception('Please enter a valid Report ID.');
        }
        
        $reportModel = new Report();
        $report = $reportModel->getByReportId($reportId);
        
        if (!$report) {
            throw new Exception('Report not found. Please check your Report ID and try again.');
        }
        
        // Get timeline
        $timeline = $reportModel->getTimeline($reportId);
        
        // Calculate SLA status
        $submittedTime = strtotime($report['submitted_at']);
        $hoursElapsed = (time() - $submittedTime) / 3600;
        $daysElapsed = $hoursElapsed / 24;
        
        // Calculate days remaining for escalation
        $daysRemaining = max(0, 30 - $daysElapsed);
        
        if (!$report['agency_acknowledged_at'] && $hoursElapsed > SLA_ACKNOWLEDGEMENT_HOURS) {
            $slaStatus = 'red';
            $slaMessage = 'Critical - Escalation Pending';
            $slaIcon = 'warning';
        } elseif ($report['agency_acknowledged_at'] && !$report['agency_interim_finding'] && $daysElapsed > SLA_INTERIM_DAYS) {
            $slaStatus = 'yellow';
            $slaMessage = 'Agency Delayed - Action Required';
            $slaIcon = 'schedule';
        } elseif ($report['agency_acknowledged_at'] && !$report['agency_final_disposition'] && $daysElapsed > SLA_FINAL_DAYS) {
            $slaStatus = 'red';
            $slaMessage = 'Critical - Escalation Pending';
            $slaIcon = 'warning';
        } else {
            $slaStatus = 'green';
            $slaMessage = 'Agency on Track';
            $slaIcon = 'check_circle';
        }
        
        if ($report['enforcement_escalation_level'] === 'Escalated') {
            $slaStatus = 'red';
            $slaMessage = 'Escalated to Oversight Body';
            $slaIcon = 'gavel';
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Track Report | WhistleTrack Nigeria';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Poppins:wght@600;700&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-error-container": "#93000a",
                        "tertiary": "#003f0b",
                        "on-primary-fixed": "#001945",
                        "tertiary-fixed": "#a3f69c",
                        "surface-container": "#eeeeee",
                        "secondary": "#005db7",
                        "inverse-surface": "#2f3131",
                        "inverse-primary": "#b0c6ff",
                        "primary-fixed-dim": "#b0c6ff",
                        "outline": "#737783",
                        "on-tertiary-fixed-variant": "#005312",
                        "error-container": "#ffdad6",
                        "secondary-container": "#64a1ff",
                        "outline-variant": "#c3c6d4",
                        "on-background": "#1a1c1c",
                        "on-error": "#ffffff",
                        "on-tertiary": "#ffffff",
                        "on-primary-fixed-variant": "#00429c",
                        "surface-container-lowest": "#ffffff",
                        "surface": "#f9f9f9",
                        "primary-container": "#0d47a1",
                        "on-secondary-container": "#003670",
                        "on-secondary-fixed-variant": "#00468c",
                        "secondary-fixed": "#d6e3ff",
                        "tertiary-fixed-dim": "#88d982",
                        "surface-tint": "#2b5bb5",
                        "primary": "#003178",
                        "on-secondary": "#ffffff",
                        "surface-dim": "#dadada",
                        "tertiary-container": "#005914",
                        "secondary-fixed-dim": "#a9c7ff",
                        "error": "#ba1a1a",
                        "background": "#f9f9f9",
                        "primary-fixed": "#d9e2ff",
                        "on-tertiary-fixed": "#002204",
                        "surface-variant": "#e2e2e2",
                        "on-primary-container": "#a1bbff",
                        "surface-container-high": "#e8e8e8",
                        "surface-container-highest": "#e2e2e2",
                        "surface-container-low": "#f3f3f3",
                        "inverse-on-surface": "#f1f1f1",
                        "surface-bright": "#f9f9f9",
                        "on-surface-variant": "#434652",
                        "on-secondary-fixed": "#001b3d",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-tertiary-container": "#7ecf79"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "container-max": "1200px",
                        "unit": "8px",
                        "md": "24px",
                        "lg": "40px",
                        "sm": "12px",
                        "xs": "4px",
                        "xl": "64px",
                        "gutter": "24px"
                    },
                    "fontFamily": {
                        "caption": ["Inter"],
                        "h2": ["Poppins"],
                        "body-lg": ["Inter"],
                        "h3": ["Poppins"],
                        "label-mono": ["JetBrains Mono"],
                        "body-sm": ["Inter"],
                        "h1": ["Poppins"],
                        "button": ["Inter"],
                        "body-md": ["Inter"]
                    },
                    "fontSize": {
                        "caption": ["12px", {"lineHeight": "1.2", "letterSpacing": "0.05em", "fontWeight": "500"}],
                        "h2": ["32px", {"lineHeight": "1.3", "fontWeight": "600"}],
                        "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                        "h3": ["24px", {"lineHeight": "1.4", "fontWeight": "600"}],
                        "label-mono": ["14px", {"lineHeight": "1.2", "fontWeight": "500"}],
                        "body-sm": ["14px", {"lineHeight": "1.5", "fontWeight": "400"}],
                        "h1": ["40px", {"lineHeight": "1.2", "fontWeight": "700"}],
                        "button": ["16px", {"lineHeight": "1", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}]
                    }
                },
            },
        }
    </script>
<style>
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .zebra-table tr:nth-child(even) { background-color: #f5f5f5; }
        .copy-btn:hover { background-color: #f0f0f0; }
    </style>
</head>
<body class="bg-background text-on-background flex flex-col min-h-screen">

<?php include 'includes/navbar.php' ?>

<main class="flex-grow pt-20">
    <div class="max-w-[1200px] mx-auto px-8 py-8">
        
        <!-- Tracking Search Section -->
        <section class="mb-8 text-center">
            <h1 class="font-h1 text-h1 text-primary mb-4">Secure Tracking Portal</h1>
            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl mx-auto mb-6">
                Enter your unique tracking reference code below to view the current status and internal progress of your report.
            </p>
            
            <?php if ($error): ?>
                <div class="max-w-2xl mx-auto mb-4 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg text-left">
                    <p class="text-red-700 text-sm"><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="flex flex-col md:flex-row gap-4 justify-center items-stretch max-w-2xl mx-auto bg-white p-4 rounded-xl border border-outline-variant shadow-sm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="track_report">
                
                <div class="relative flex-grow">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline">search</span>
                    <input class="w-full pl-10 pr-4 py-3 font-label-mono text-label-mono bg-surface-container-low border border-outline-variant rounded-lg focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all" 
                           placeholder="XXXX-XXXX-XXXX-XXXX" 
                           type="text" 
                           name="report_id" 
                           value="<?php echo htmlspecialchars($reportId ?? ''); ?>"
                           required>
                </div>
                <button type="submit" class="bg-primary text-white px-6 py-3 rounded-lg font-button text-button hover:bg-primary-container transition-colors flex items-center justify-center gap-2">
                    Track My Report
                    <span class="material-symbols-outlined text-sm">arrow_forward</span>
                </button>
            </form>
        </section>
        
        <?php if ($report): ?>
        <!-- Results View Bento Layout -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
            
            <!-- Report Header & Status -->
            <div class="md:col-span-8 bg-white border border-outline-variant rounded-xl p-6 shadow-sm">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                    <div>
                        <span class="font-caption text-caption text-outline uppercase tracking-widest block mb-1">Reference ID</span>
                        <h2 class="font-label-mono text-h3 text-primary flex items-center gap-2">
                            <?php echo htmlspecialchars($report['report_id']); ?>
                            <span class="material-symbols-outlined text-outline cursor-pointer hover:text-primary copy-trigger" data-id="<?php echo htmlspecialchars($report['report_id']); ?>">content_copy</span>
                        </h2>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <span class="bg-secondary/10 text-secondary px-4 py-2 rounded-full font-button text-caption flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-secondary"></span>
                            <?php echo str_replace('_', ' ', $report['status']); ?>
                        </span>
                        <span class="font-caption text-caption text-outline">Last activity: <?php echo timeAgo($report['updated_at']); ?></span>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-outline-variant pt-6">
                    <!-- Traffic Light Indicator -->
                    <div class="flex items-center gap-4 p-4 bg-surface-container-low rounded-lg border border-outline-variant">
                        <div class="relative flex items-center justify-center w-16 h-16">
                            <?php if ($slaStatus === 'green'): ?>
                                <div class="absolute inset-0 bg-tertiary-fixed-dim rounded-full animate-pulse opacity-20"></div>
                                <span class="material-symbols-outlined text-5xl text-tertiary-container" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                            <?php elseif ($slaStatus === 'yellow'): ?>
                                <div class="absolute inset-0 bg-yellow-200 rounded-full animate-pulse opacity-20"></div>
                                <span class="material-symbols-outlined text-5xl text-yellow-600" style="font-variation-settings: 'FILL' 1;">schedule</span>
                            <?php else: ?>
                                <div class="absolute inset-0 bg-red-200 rounded-full animate-pulse opacity-20"></div>
                                <span class="material-symbols-outlined text-5xl text-red-600" style="font-variation-settings: 'FILL' 1;">warning</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h3 class="font-h3 text-body-md font-bold <?php echo $slaStatus === 'green' ? 'text-tertiary-container' : ($slaStatus === 'yellow' ? 'text-yellow-600' : 'text-red-600'); ?>">
                                <?php echo $slaMessage; ?>
                            </h3>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                <?php if ($slaStatus === 'green'): ?>
                                    Your report is being processed within the standard SLA timeframe.
                                <?php elseif ($slaStatus === 'yellow'): ?>
                                    The agency response is delayed. Action is required.
                                <?php else: ?>
                                    Urgent attention needed. Escalation may be required.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="flex flex-col justify-center gap-3">
                        <!-- <button class="w-full flex items-center justify-between p-3 border border-outline-variant rounded-lg hover:bg-surface-variant transition-all">
                            <span class="flex items-center gap-2 font-button text-body-sm">
                                <span class="material-symbols-outlined text-primary">download</span> Download Certificate
                            </span>
                            <span class="material-symbols-outlined">chevron_right</span>
                        </button> -->

                        <!-- Replace the existing download button with this -->
<a href="download_certificate.php?report_id=<?php echo urlencode($report['report_id']); ?>" 
   class="w-full flex items-center justify-between p-3 border border-outline-variant rounded-lg hover:bg-surface-variant transition-all"
   target="_blank">
    <span class="flex items-center gap-2 font-button text-body-sm">
        <span class="material-symbols-outlined text-primary">download</span> Download Certificate
    </span>
    <span class="material-symbols-outlined">chevron_right</span>
</a>
                        <?php if ($report['enforcement_escalation_level'] === 'Escalated' || ($daysElapsed > 30 && !$report['agency_final_disposition'])): ?>
                        <button class="w-full flex items-center justify-between p-3 border border-outline-variant rounded-lg hover:bg-surface-variant transition-all" onclick="openEscalateModal()">
                            <span class="flex items-center gap-2 font-button text-body-sm">
                                <span class="material-symbols-outlined text-red-500">warning</span> Escalate to Oversight
                            </span>
                            <span class="material-symbols-outlined">chevron_right</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Credibility Score Panel -->
            <div class="md:col-span-4 bg-primary text-white rounded-xl p-6 flex flex-col justify-between shadow-lg">
                <div>
                    <h3 class="font-h3 text-h3 mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined">analytics</span>
                        Trust Metrics
                    </h3>
                    <div class="space-y-6">
                        <div class="space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="font-body-sm text-caption">Report Credibility</span>
                                <span class="font-label-mono text-caption"><?php echo $report['report_credibility_score'] ?? 'N/A'; ?>/100</span>
                            </div>
                            <div class="w-full bg-white/20 h-2 rounded-full overflow-hidden">
                                <div class="bg-tertiary-fixed h-full rounded-full" style="width: <?php echo $report['report_credibility_score'] ?? 0; ?>%"></div>
                            </div>
                        </div>
                        <?php if ($report['agency_action_credibility']): ?>
                        <div class="space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="font-body-sm text-caption">Agency Response Credibility</span>
                                <span class="font-label-mono text-caption"><?php echo $report['agency_action_credibility']; ?>/100</span>
                            </div>
                            <div class="w-full bg-white/20 h-2 rounded-full overflow-hidden">
                                <div class="bg-secondary-container h-full rounded-full" style="width: <?php echo $report['agency_action_credibility']; ?>%"></div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mt-6 pt-4 border-t border-white/10">
                    <p class="font-caption text-[11px] leading-relaxed text-white/70">
                        These scores are generated by the Pattern Detection engine to ensure accountability for both the whistleblower and the responding institution.
                    </p>
                </div>
            </div>
            
            <!-- Timeline Section -->
            <div class="md:col-span-12 bg-white border border-outline-variant rounded-xl p-8 shadow-sm">
                <h3 class="font-h3 text-h3 text-primary mb-6">Investigation Timeline</h3>
                <div class="relative">
                    <!-- Vertical Line -->
                    <div class="absolute left-[11px] top-0 bottom-0 w-[2px] bg-surface-container-highest"></div>
                    <div class="space-y-6">
                        <?php foreach ($timeline as $index => $item): 
                            $isCompleted = true;
                            $icon = '';
                            $iconColor = '';
                            
                            if (strpos($item['status'], 'Pending') !== false) {
                                $icon = 'pending';
                                $iconColor = 'bg-yellow-500';
                            } elseif (strpos($item['status'], 'Submitted') !== false) {
                                $icon = 'check';
                                $iconColor = 'bg-tertiary-container';
                            } elseif (strpos($item['status'], 'Acknowledged') !== false) {
                                $icon = 'visibility';
                                $iconColor = 'bg-secondary';
                            } elseif (strpos($item['status'], 'Closed') !== false) {
                                $icon = 'check_circle';
                                $iconColor = 'bg-tertiary-container';
                            } else {
                                $icon = 'receipt';
                                $iconColor = 'bg-primary';
                            }
                        ?>
                        <div class="relative pl-10">
                            <div class="absolute left-0 top-1 w-6 h-6 rounded-full <?php echo $iconColor; ?> flex items-center justify-center z-10 shadow-sm">
                                <span class="material-symbols-outlined text-white text-sm"><?php echo $icon; ?></span>
                            </div>
                            <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-4">
                                <span class="font-label-mono text-primary text-body-sm whitespace-nowrap"><?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                                <div class="flex-grow">
                                    <h4 class="font-button text-body-md text-on-background"><?php echo str_replace('_', ' ', $item['status']); ?></h4>
                                    <?php if ($item['note']): ?>
                                        <p class="font-body-sm text-on-surface-variant"><?php echo htmlspecialchars($item['note']); ?></p>
                                    <?php endif; ?>
                                    <p class="font-caption text-caption text-outline mt-1">by <?php echo $item['created_by'] ?? 'System'; ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Escalation Callout -->
            <div class="md:col-span-12 bg-surface-container-low border border-dashed border-outline rounded-lg p-5 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="material-symbols-outlined text-error text-3xl">info</span>
                    <p class="font-body-sm text-on-surface-variant">
                        <strong>System Notice:</strong> In accordance with the Nigerian Whistleblower Policy, if 30 days pass without a meaningful resolution from the assigned agency, a secure "Escalate" button will appear here to involve the Independent Corrupt Practices Commission (ICPC).
                    </p>
                </div>
                <div class="font-label-mono text-caption text-outline bg-white px-4 py-2 rounded border border-outline-variant whitespace-nowrap">
                    T-Minus: <?php echo floor($daysRemaining); ?> Days
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Escalation Modal -->
<div id="escalateModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-xl max-w-md w-full mx-4 p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-red-600 flex items-center gap-2">
                <span class="material-symbols-outlined">warning</span>
                Escalate Report
            </h3>
            <button onclick="closeEscalateModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <p class="text-gray-600 mb-4">This will generate a secure PDF package containing all report details to forward to oversight bodies (ICPC, EFCC).</p>
        <form action="generate_escalation_pdf.php" method="POST" target="_blank">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="report_id" value="<?php echo htmlspecialchars($reportId ?? ''); ?>">
            <div class="mb-4">
                <label class="block text-sm font-semibold mb-2">Reason for Escalation</label>
                <textarea name="reason" rows="3" class="w-full p-3 border border-gray-300 rounded-lg" placeholder="Explain why you are escalating this report..."></textarea>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="flex-1 bg-red-600 text-white py-2 rounded-lg font-semibold hover:bg-red-700">Generate PDF</button>
                <button type="button" onclick="closeEscalateModal()" class="flex-1 bg-gray-200 text-gray-700 py-2 rounded-lg font-semibold hover:bg-gray-300">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Footer -->
<footer class="w-full border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 mt-auto">
    <div class="flex flex-col md:flex-row justify-between items-center py-8 px-8 max-w-[1200px] mx-auto gap-4">
        <p class="font-sans text-xs text-slate-500">
            © 2025 WhistleTrack Nigeria. Securing the future through transparency.
        </p>
        <div class="flex flex-wrap justify-center gap-6">
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Privacy Policy</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Security Commitment</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Whistleblower Pledge</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Contact Support</a>
        </div>
    </div>
</footer>

<script>
    // Copy report ID functionality
    document.querySelectorAll('.copy-trigger').forEach(btn => {
        btn.addEventListener('click', function() {
            const reportId = this.getAttribute('data-id');
            navigator.clipboard.writeText(reportId);
            
            // Show toast notification
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg z-50';
            toast.innerHTML = 'Report ID copied to clipboard!';
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        });
    });
    
    // Escalate modal functions
    function openEscalateModal() {
        document.getElementById('escalateModal').classList.remove('hidden');
    }
    
    function closeEscalateModal() {
        document.getElementById('escalateModal').classList.add('hidden');
    }
    
    // Close modal on outside click
    document.getElementById('escalateModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeEscalateModal();
        }
    });
</script>
</body>
</html>