<?php
/**
 * Credibility Scores - Overview of report credibility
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

$userId = $_SESSION['user_id'];
$db = Database::getInstance();
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userRank = $_SESSION['rank'] ?? 'Staff Investigator';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);

// Get credibility statistics
$credibilityStats = $db->fetchOne("
    SELECT 
        AVG(report_credibility_score) as avg_score,
        COUNT(*) as total,
        SUM(CASE WHEN report_credibility_score >= 70 THEN 1 ELSE 0 END) as high_credibility,
        SUM(CASE WHEN report_credibility_score BETWEEN 40 AND 69 THEN 1 ELSE 0 END) as medium_credibility,
        SUM(CASE WHEN report_credibility_score < 40 THEN 1 ELSE 0 END) as low_credibility
    FROM reports 
    WHERE assigned_to = ? AND report_credibility_score IS NOT NULL
", [$userId]);

// Get reports with credibility scores
$reports = $db->fetchAll("
    SELECT report_id, category, status, report_credibility_score, 
           evidence_score, detail_score, corroboration_score,
           submitted_at
    FROM reports 
    WHERE assigned_to = ? AND report_credibility_score IS NOT NULL
    ORDER BY report_credibility_score DESC
    LIMIT 20
", [$userId]);

$pageTitle = 'Credibility Scores | NPF Staff';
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
        .score-high { background: #059669; color: white; }
        .score-medium { background: #f59e0b; color: white; }
        .score-low { background: #dc2626; color: white; }
        .credibility-card { transition: all 0.2s; }
        .credibility-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .progress-bar { transition: width 0.5s ease; }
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
        <a href="reports.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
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
        <a href="credibility.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-100 text-primary font-semibold border-r-4 border-primary transition-all duration-200">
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
            <h1 class="text-xl font-bold text-primary">Credibility Analysis</h1>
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
        
        <!-- Page Header -->
        <div>
            <h2 class="font-h1 text-primary">Credibility Scores</h2>
            <p class="font-body-lg text-on-surface-variant">AI-powered credibility analysis for your assigned reports</p>
        </div>

        <!-- Main Score Card -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Overall Score -->
            <div class="lg:col-span-1 bg-gradient-to-br from-primary to-secondary rounded-xl p-6 text-white">
                <p class="text-sm opacity-90 mb-2">Overall Credibility</p>
                <p class="text-5xl font-bold mb-2"><?php echo round($overallStats['avg_score'] ?? 0); ?><span class="text-2xl">/100</span></p>
                <p class="text-xs opacity-80">Based on <?php echo $overallStats['total'] ?? 0; ?> reports</p>
                <div class="mt-4 pt-4 border-t border-white/20">
                    <div class="flex justify-between text-xs mb-1"><span>Highest</span><span class="font-bold"><?php echo round($overallStats['highest_score'] ?? 0); ?>/100</span></div>
                    <div class="flex justify-between text-xs"><span>Lowest</span><span class="font-bold"><?php echo round($overallStats['lowest_score'] ?? 0); ?>/100</span></div>
                </div>
            </div>
            
            <!-- Distribution Cards -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 credibility-card">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-green-600">check_circle</span>
                    <span class="text-2xl font-bold text-green-600"><?php echo $overallStats['high_credibility'] ?? 0; ?></span>
                </div>
                <p class="font-semibold text-slate-800">High Credibility</p>
                <p class="text-xs text-slate-500 mt-1">Scores 70-100 • Strong evidence and detail</p>
                <div class="mt-3 w-full bg-slate-200 rounded-full h-1.5">
                    <div class="bg-green-600 h-1.5 rounded-full progress-bar" style="width: <?php echo ($overallStats['total'] > 0) ? (($overallStats['high_credibility'] ?? 0) / $overallStats['total']) * 100 : 0; ?>%"></div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl border border-slate-200 p-5 credibility-card">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-yellow-600">pending</span>
                    <span class="text-2xl font-bold text-yellow-600"><?php echo $overallStats['medium_credibility'] ?? 0; ?></span>
                </div>
                <p class="font-semibold text-slate-800">Medium Credibility</p>
                <p class="text-xs text-slate-500 mt-1">Scores 40-69 • Needs additional verification</p>
                <div class="mt-3 w-full bg-slate-200 rounded-full h-1.5">
                    <div class="bg-yellow-600 h-1.5 rounded-full progress-bar" style="width: <?php echo ($overallStats['total'] > 0) ? (($overallStats['medium_credibility'] ?? 0) / $overallStats['total']) * 100 : 0; ?>%"></div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl border border-slate-200 p-5 credibility-card">
                <div class="flex items-center justify-between mb-3">
                    <span class="material-symbols-outlined text-red-600">warning</span>
                    <span class="text-2xl font-bold text-red-600"><?php echo $overallStats['low_credibility'] ?? 0; ?></span>
                </div>
                <p class="font-semibold text-slate-800">Low Credibility</p>
                <p class="text-xs text-slate-500 mt-1">Scores 0-39 • Requires investigation</p>
                <div class="mt-3 w-full bg-slate-200 rounded-full h-1.5">
                    <div class="bg-red-600 h-1.5 rounded-full progress-bar" style="width: <?php echo ($overallStats['total'] > 0) ? (($overallStats['low_credibility'] ?? 0) / $overallStats['total']) * 100 : 0; ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Credibility Formula Explanation -->
        <div class="bg-blue-50 rounded-xl border border-blue-200 p-5">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-primary">info</span>
                <div>
                    <h3 class="font-semibold text-primary mb-2">How Credibility is Calculated</h3>
                    <p class="text-sm text-slate-600">Credibility scores are calculated using a weighted formula: <strong>Evidence (40%) + Detail Level (30%) + Corroboration (20%) + Location (10%)</strong></p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3 text-xs">
                        <div><span class="font-semibold">Evidence Quality:</span> File type and quality</div>
                        <div><span class="font-semibold">Detail Level:</span> Description length and specificity</div>
                        <div><span class="font-semibold">Corroboration:</span> Witnesses, receipts, transaction IDs</div>
                        <div><span class="font-semibold">Location:</span> Specific location provided</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Credibility Trend -->
        <?php if (!empty($trendData)): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined">trending_up</span>
                    Credibility Trend (Last 6 Months)
                </h3>
            </div>
            <div class="space-y-4">
                <?php foreach ($trendData as $trend): ?>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="font-medium"><?php echo $trend['month']; ?></span>
                        <span class="font-bold text-primary"><?php echo round($trend['avg_score']); ?>/100 (<?php echo $trend['count']; ?> reports)</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                        <div class="bg-primary h-2 rounded-full progress-bar" style="width: <?php echo $trend['avg_score']; ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Reports Table with Credibility Breakdown -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center flex-wrap gap-3">
                <h3 class="font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined">receipt_long</span>
                    Detailed Credibility Breakdown by Report
                </h3>
                <div class="flex gap-2">
                    <button onclick="sortTable('score')" class="text-xs px-3 py-1 bg-white border rounded-lg hover:bg-slate-50">Sort by Score</button>
                    <button onclick="sortTable('date')" class="text-xs px-3 py-1 bg-white border rounded-lg hover:bg-slate-50">Sort by Date</button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full" id="credibilityTable">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Report ID</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Category</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-slate-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Score</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Evidence (40%)</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Detail (30%)</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Corroboration (20%)</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Location (10%)</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Days Open</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-slate-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($reports)): ?>
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-slate-500">
                                <span class="material-symbols-outlined text-4xl mb-2">analytics</span>
                                <p>No credibility data available for your assigned reports.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report): 
                                $scoreClass = '';
                                $scoreBg = '';
                                if ($report['report_credibility_score'] >= 70) {
                                    $scoreClass = 'bg-green-100 text-green-700';
                                    $scoreBg = 'bg-green-500';
                                } elseif ($report['report_credibility_score'] >= 40) {
                                    $scoreClass = 'bg-yellow-100 text-yellow-700';
                                    $scoreBg = 'bg-yellow-500';
                                } else {
                                    $scoreClass = 'bg-red-100 text-red-700';
                                    $scoreBg = 'bg-red-500';
                                }
                                $isOverdue = $report['days_open'] > 7 && $report['status'] != 'Closed';
                            ?>
                            <tr class="hover:bg-slate-50 transition-colors credibility-row" data-score="<?php echo $report['report_credibility_score']; ?>" data-date="<?php echo strtotime($report['submitted_at']); ?>">
                                <td class="px-4 py-3 font-mono text-sm font-semibold text-primary"><?php echo htmlspecialchars($report['report_id']); ?></td>
                                <td class="px-4 py-3 text-sm"><?php echo str_replace('_', ' ', $report['category']); ?></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                        <?php echo str_replace('_', ' ', $report['status']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-14 px-2 py-1 rounded-full text-xs font-bold <?php echo $scoreClass; ?>">
                                        <?php echo $report['report_credibility_score']; ?>/100
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-sm font-semibold"><?php echo $report['evidence_score']; ?>/40</span>
                                        <div class="w-16 bg-slate-200 rounded-full h-1 mt-1">
                                            <div class="<?php echo $scoreBg; ?> h-1 rounded-full" style="width: <?php echo ($report['evidence_score'] / 40) * 100; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-sm font-semibold"><?php echo $report['detail_score']; ?>/30</span>
                                        <div class="w-16 bg-slate-200 rounded-full h-1 mt-1">
                                            <div class="<?php echo $scoreBg; ?> h-1 rounded-full" style="width: <?php echo ($report['detail_score'] / 30) * 100; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-sm font-semibold"><?php echo $report['corroboration_score']; ?>/20</span>
                                        <div class="w-16 bg-slate-200 rounded-full h-1 mt-1">
                                            <div class="<?php echo $scoreBg; ?> h-1 rounded-full" style="width: <?php echo ($report['corroboration_score'] / 20) * 100; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-sm font-semibold"><?php echo $report['location_score']; ?>/10</span>
                                        <div class="w-16 bg-slate-200 rounded-full h-1 mt-1">
                                            <div class="<?php echo $scoreBg; ?> h-1 rounded-full" style="width: <?php echo ($report['location_score'] / 10) * 100; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center <?php echo $isOverdue ? 'text-red-600 font-bold' : 'text-slate-500'; ?>">
                                    <?php echo $report['days_open']; ?> days
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <a href="view_report.php?id=<?php echo urlencode($report['report_id']); ?>" class="inline-flex items-center gap-1 text-primary hover:underline text-sm">
                                        View <span class="material-symbols-outlined text-sm">arrow_forward</span>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tips to Improve Credibility -->
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-bold text-primary mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined">lightbulb</span>
                Tips to Improve Report Credibility
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-green-600">attach_file</span>
                    <div><p class="font-semibold text-sm">Upload Evidence</p><p class="text-xs text-slate-500">Documents, photos, or recordings increase credibility by up to 40%</p></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-green-600">description</span>
                    <div><p class="font-semibold text-sm">Be Detailed</p><p class="text-xs text-slate-500">Include dates, times, amounts, and specific descriptions</p></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-green-600">witness</span>
                    <div><p class="font-semibold text-sm">Add Witnesses</p><p class="text-xs text-slate-500">Mention witness names or contact information</p></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-green-600">location_on</span>
                    <div><p class="font-semibold text-sm">Provide Location</p><p class="text-xs text-slate-500">Specify exact location of the incident</p></div>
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
    function sortTable(type) {
        const tbody = document.querySelector('#credibilityTable tbody');
        const rows = Array.from(tbody.querySelectorAll('.credibility-row'));
        
        rows.sort((a, b) => {
            if (type === 'score') {
                return parseFloat(b.dataset.score) - parseFloat(a.dataset.score);
            } else if (type === 'date') {
                return parseFloat(b.dataset.date) - parseFloat(a.dataset.date);
            }
            return 0;
        });
        
        rows.forEach(row => tbody.appendChild(row));
    }
    
    // Animate progress bars on load
    document.addEventListener('DOMContentLoaded', function() {
        const progressBars = document.querySelectorAll('.progress-bar');
        progressBars.forEach(bar => {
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