<?php
/**
 * Report Confirmation Page - After Successful Report Submission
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

// Check if we have a new report ID
if (!isset($_SESSION['new_report_id'])) {
    header('Location: index.php');
    exit;
}

$reportId = $_SESSION['new_report_id'];
$credibilityScore = $_SESSION['credibility_score'] ?? null;

// Get report details
$reportModel = new Report();
$report = $reportModel->getByReportId($reportId);

// Clear session variables
unset($_SESSION['new_report_id']);
unset($_SESSION['credibility_score']);

$pageTitle = 'Report Submitted | WhistleTrack Nigeria';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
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
          }
        }
      }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .shell-shadow {
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }
        .toast-message {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background-color: #059669;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            display: none;
            align-items: center;
            gap: 8px;
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from {
                transform: translateX(100px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body class="bg-background font-body-md text-on-surface flex flex-col min-h-screen">

<?php include 'includes/navbar.php' ?>

<!-- Main Content Area -->
<main class="flex-grow flex items-center justify-center pt-20 pb-12 px-6">
    <div class="max-w-[1200px] w-full flex flex-col items-center">
        
        <!-- Success Card -->
        <div class="w-full max-w-2xl bg-surface-container-lowest rounded-xl border border-outline-variant p-8 shadow-sm flex flex-col items-center text-center space-y-6">
            
            <!-- Success Icon -->
            <div class="w-20 h-20 bg-tertiary-fixed rounded-full flex items-center justify-center text-tertiary-container">
                <span class="material-symbols-outlined text-5xl" style="font-variation-settings: 'FILL' 1;">check_circle</span>
            </div>
            
            <!-- Heading -->
            <div class="space-y-2">
                <h1 class="font-h1 text-h1 text-primary">Report Successfully Submitted</h1>
                <p class="font-body-md text-on-surface-variant">Thank you for your civic contribution to Nigeria's transparency.</p>
            </div>
            
            <!-- Report ID Box -->
            <div class="w-full bg-surface-container rounded-lg p-5 border border-outline-variant flex flex-col items-center gap-3">
                <span class="text-caption font-caption text-outline uppercase tracking-widest">Your Private Report ID</span>
                <div class="flex items-center gap-4">
                    <span class="font-label-mono text-2xl tracking-widest text-primary font-bold"><?php echo htmlspecialchars($reportId); ?></span>
                    <button onclick="copyReportID()" class="p-2 hover:bg-surface-variant rounded-full transition-colors text-primary" title="Copy ID">
                        <span class="material-symbols-outlined">content_copy</span>
                    </button>
                </div>
            </div>
            
            <!-- Warning Message -->
            <div class="flex items-start gap-3 text-left bg-on-error-container/5 p-4 rounded-lg border border-on-error-container/10">
                <span class="material-symbols-outlined text-error mt-0.5">warning</span>
                <p class="font-body-sm text-on-surface-variant">
                    <span class="font-bold text-on-surface">SAVE THIS ID.</span> It is your only way to track this report and remain anonymous. Our system does not store your email for security reasons.
                </p>
            </div>
            
            <!-- Credibility Score Section -->
            <?php if ($credibilityScore): ?>
            <div class="w-full bg-surface rounded-lg p-4 border border-outline-variant">
                <div class="flex justify-between items-center mb-3">
                    <span class="font-semibold text-sm">Report Credibility Score</span>
                    <span class="font-label-mono text-lg font-bold text-primary"><?php echo $credibilityScore['score']; ?>/100</span>
                </div>
                <div class="w-full bg-surface-container h-2 rounded-full overflow-hidden">
                    <div class="bg-primary h-full rounded-full" style="width: <?php echo $credibilityScore['score']; ?>%"></div>
                </div>
                <div class="grid grid-cols-4 gap-2 mt-3 text-center text-xs text-outline">
                    <div>Evidence<br><span class="font-bold"><?php echo $credibilityScore['evidence']; ?>/40</span></div>
                    <div>Detail<br><span class="font-bold"><?php echo $credibilityScore['detail']; ?>/30</span></div>
                    <div>Corroboration<br><span class="font-bold"><?php echo $credibilityScore['corroboration']; ?>/20</span></div>
                    <div>Location<br><span class="font-bold"><?php echo $credibilityScore['location']; ?>/10</span></div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Traffic Light Preview -->
            <div class="w-full flex items-center gap-4 p-4 bg-surface rounded-lg border border-outline-variant">
                <div class="flex flex-col items-center gap-1">
                    <div class="w-4 h-4 bg-green-500 rounded-full shadow-[0_0_8px_rgba(34,197,94,0.6)]"></div>
                    <div class="w-4 h-4 bg-surface-variant rounded-full opacity-30"></div>
                    <div class="w-4 h-4 bg-surface-variant rounded-full opacity-30"></div>
                </div>
                <div class="text-left">
                    <p class="font-button text-green-600">Report Received</p>
                    <p class="font-body-sm text-on-surface-variant">Agency will acknowledge within 48 hours.</p>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="w-full flex flex-col md:flex-row gap-4 pt-4">
                <a href="download_certificate.php?report_id=<?php echo urlencode($reportId); ?>" class="flex-1 bg-primary text-on-primary font-button text-button py-3 rounded-lg flex items-center justify-center gap-2 hover:bg-primary-container transition-all active:scale-[0.98]">
                    <span class="material-symbols-outlined">download</span>
                    Download Certificate (PDF)
                </a>
                <a href="track.php" class="flex-1 border-2 border-primary text-primary font-button text-button py-3 rounded-lg flex items-center justify-center gap-2 hover:bg-primary-fixed-dim transition-all active:scale-[0.98]">
                    <span class="material-symbols-outlined">track_changes</span>
                    Track Your Report Now
                </a>
            </div>
        </div>
        
        <!-- Additional Help/Context Section (Bento Style Sub-row) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 w-full max-w-2xl mt-8">
            <div class="p-5 bg-white rounded-lg border border-outline-variant flex flex-col gap-2">
                <span class="material-symbols-outlined text-secondary-container">shield</span>
                <h3 class="font-button text-on-surface">Encrypted Data</h3>
                <p class="text-caption text-on-surface-variant">Your report details are encrypted with 256-bit AES technology.</p>
            </div>
            <div class="p-5 bg-white rounded-lg border border-outline-variant flex flex-col gap-2">
                <span class="material-symbols-outlined text-secondary-container">policy</span>
                <h3 class="font-button text-on-surface">Legal Protection</h3>
                <p class="text-caption text-on-surface-variant">Whistleblowers are protected under Nigerian Federal Law.</p>
            </div>
            <div class="p-5 bg-white rounded-lg border border-outline-variant flex flex-col gap-2">
                <span class="material-symbols-outlined text-secondary-container">support_agent</span>
                <h3 class="font-button text-on-surface">24/7 Support</h3>
                <p class="text-caption text-on-surface-variant">Facing issues? Use your ID to contact our secure helpdesk.</p>
            </div>
        </div>
    </div>
</main>

<!-- Toast Message -->
<div id="toastMessage" class="toast-message">
    <span class="material-symbols-outlined">check_circle</span>
    Report ID copied to clipboard!
</div>

<!-- Footer -->
<footer class="w-full border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 mt-auto">
    <div class="flex flex-col md:flex-row justify-between items-center py-8 px-8 max-w-[1200px] mx-auto gap-4">
        <p class="font-sans text-xs text-slate-500">
            © 2025 WhistleTrack Nigeria. Securing the future through transparency.
        </p>
        <div class="flex flex-wrap justify-center gap-6 font-sans text-xs">
            <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Privacy Policy</a>
            <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Security Commitment</a>
            <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Whistleblower Pledge</a>
            <a class="text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Contact Support</a>
        </div>
    </div>
</footer>

<script>
    function copyReportID() {
        const reportId = '<?php echo htmlspecialchars($reportId); ?>';
        navigator.clipboard.writeText(reportId).then(() => {
            const toast = document.getElementById('toastMessage');
            toast.style.display = 'flex';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        });
    }
</script>

</body>
</html>