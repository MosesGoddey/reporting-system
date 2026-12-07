<?php
/**
 * Public Dashboard Page - Transparency Dashboard
 * Anti-Corruption Reporting System - Nigeria
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/Security.php';

$db = Database::getInstance();

// Get all statistics
$stats = [];

// Total reports
$result = $db->fetchOne("SELECT COUNT(*) as total FROM reports");
$stats['total_reports'] = number_format($result['total']);

// Reports this month
$result = $db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE MONTH(submitted_at) = MONTH(NOW()) AND YEAR(submitted_at) = YEAR(NOW())");
$stats['this_month'] = number_format($result['total']);

// Resolved cases (Closed status)
$result = $db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Closed'");
$stats['resolved'] = number_format($result['total']);

// Calculate resolution rate
$stats['resolution_rate'] = $stats['total_reports'] > 0 ? round(($result['total'] / $stats['total_reports']) * 100) : 0;

// Average resolution time
$result = $db->fetchOne("SELECT AVG(DATEDIFF(updated_at, submitted_at)) as avg_days FROM reports WHERE status = 'Closed' AND updated_at IS NOT NULL");
$stats['avg_resolution_days'] = round($result['avg_days'] ?? 0);

// Active agencies count
$result = $db->fetchOne("SELECT COUNT(DISTINCT agency_offender) as total FROM reports");
$stats['agencies'] = number_format($result['total']);

// Reports by category
$categories = $db->fetchAll(
    "SELECT category, COUNT(*) as count FROM reports GROUP BY category ORDER BY count DESC LIMIT 5"
);

// Get all reports for agency display with proper decryption
$allReports = $db->fetchAll(
    "SELECT agency_offender, status, report_credibility_score FROM reports WHERE agency_offender IS NOT NULL"
);

// Process agencies for display (decrypt and aggregate)
$agenciesData = [];
foreach ($allReports as $report) {
    // Decrypt the agency name
    $agencyName = Security::decrypt($report['agency_offender']);
    
    // If decryption fails or returns placeholder, try to use as is
    if (strpos($agencyName, '[') === 0 || strlen($agencyName) > 100) {
        // Try alternative decryption or use a fallback
        $agencyName = 'Agency';
    }
    
    if (!isset($agenciesData[$agencyName])) {
        $agenciesData[$agencyName] = [
            'total_reports' => 0,
            'resolved' => 0,
            'total_credibility' => 0,
            'credibility_count' => 0
        ];
    }
    
    $agenciesData[$agencyName]['total_reports']++;
    
    if ($report['status'] === 'Closed') {
        $agenciesData[$agencyName]['resolved']++;
    }
    
    if ($report['report_credibility_score']) {
        $agenciesData[$agencyName]['total_credibility'] += $report['report_credibility_score'];
        $agenciesData[$agencyName]['credibility_count']++;
    }
}

// Convert to array and calculate averages, then sort by total reports
$topAgencies = [];
foreach ($agenciesData as $name => $data) {
    $avgCredibility = $data['credibility_count'] > 0 ? round($data['total_credibility'] / $data['credibility_count']) : 0;
    $topAgencies[] = [
        'name' => $name,
        'total_reports' => $data['total_reports'],
        'resolved' => $data['resolved'],
        'avg_credibility' => $avgCredibility
    ];
}

// Sort by total reports descending and take top 4
usort($topAgencies, function($a, $b) {
    return $b['total_reports'] - $a['total_reports'];
});
$topAgencies = array_slice($topAgencies, 0, 4);

// Get low trust agencies (credibility < 40)
$lowTrustAgencies = [];
foreach ($agenciesData as $name => $data) {
    $avgCredibility = $data['credibility_count'] > 0 ? round($data['total_credibility'] / $data['credibility_count']) : 0;
    if ($avgCredibility < 40 && $data['total_reports'] >= 1) {
        $lowTrustAgencies[] = [
            'name' => $name,
            'total_reports' => $data['total_reports'],
            'avg_credibility' => $avgCredibility
        ];
    }
}

// Sort by credibility ascending and take top 3
usort($lowTrustAgencies, function($a, $b) {
    return $a['avg_credibility'] - $b['avg_credibility'];
});
$lowTrustAgencies = array_slice($lowTrustAgencies, 0, 3);

// Monthly trend (last 6 months)
$monthlyTrend = $db->fetchAll(
    "SELECT DATE_FORMAT(submitted_at, '%M %Y') as month, 
            DATE_FORMAT(submitted_at, '%Y-%m') as sort_date,
            COUNT(*) as count 
     FROM reports 
     WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY month, sort_date 
     ORDER BY sort_date ASC"
);

// Calculate max for chart scaling
$maxCategory = !empty($categories) ? max(array_column($categories, 'count')) : 1;

$pageTitle = 'Public Transparency Dashboard | Anti-Corruption Reporting System';
?>
<!DOCTYPE html>
<html lang="en">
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
              "primary": "#0a2647",
              "primary-light": "#144272",
              "secondary": "#f59e0b",
              "tertiary": "#059669",
              "error": "#dc2626",
              "background": "#f9f9f9"
            }
          }
        }
      }
    </script>
</head>
<body class="bg-background font-body-md text-on-surface">

<?php include 'includes/navbar.php'; ?>

<main class="pt-24 pb-16 px-8 max-w-[1200px] mx-auto space-y-6">
    
    <!-- Title & Time -->
    <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-2">
        <div>
            <h1 class="font-h1 text-h1 text-primary">Public Transparency Dashboard</h1>
            <p class="text-on-surface-variant font-body-md">Anti-Corruption Reporting System - Real-time Agency Accountability Metrics</p>
        </div>
        <div class="text-caption font-caption text-outline-variant bg-surface-container px-3 py-1 rounded border border-outline-variant/30">
            Last updated: <?php echo date('M d, Y, H:i') . ' WAT'; ?>
        </div>
    </div>
    
    <!-- Key Stats Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-lg border border-outline-variant flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                <span class="material-symbols-outlined">description</span>
            </div>
            <div>
                <p class="text-caption font-caption text-on-surface-variant uppercase tracking-wider">Total Reports</p>
                <p class="text-h2 font-h2 text-on-surface"><?php echo $stats['total_reports']; ?></p>
            </div>
        </div>
        <div class="bg-white p-6 rounded-lg border border-outline-variant flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-full bg-tertiary/10 flex items-center justify-center text-tertiary">
                <span class="material-symbols-outlined">task_alt</span>
            </div>
            <div>
                <p class="text-caption font-caption text-on-surface-variant uppercase tracking-wider">Resolved Cases</p>
                <div class="flex items-baseline gap-2">
                    <p class="text-h2 font-h2 text-on-surface"><?php echo $stats['resolved']; ?></p>
                    <span class="text-tertiary font-bold text-caption">(<?php echo $stats['resolution_rate']; ?>%)</span>
                </div>
            </div>
        </div>
        <div class="bg-white p-6 rounded-lg border border-outline-variant flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-full bg-secondary/10 flex items-center justify-center text-secondary">
                <span class="material-symbols-outlined">schedule</span>
            </div>
            <div>
                <p class="text-caption font-caption text-on-surface-variant uppercase tracking-wider">Avg Resolution</p>
                <p class="text-h2 font-h2 text-on-surface"><?php echo $stats['avg_resolution_days']; ?> <span class="text-body-sm font-body-sm">Days</span></p>
            </div>
        </div>
        <div class="bg-white p-6 rounded-lg border border-outline-variant flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                <span class="material-symbols-outlined">account_balance</span>
            </div>
            <div>
                <p class="text-caption font-caption text-on-surface-variant uppercase tracking-wider">Agencies Monitored</p>
                <p class="text-h2 font-h2 text-on-surface"><?php echo $stats['agencies']; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Two-Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Column: Category Breakdown -->
        <div class="lg:col-span-5 bg-white p-6 rounded-lg border border-outline-variant shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-h3 text-h3">Case Categories</h3>
                <span class="material-symbols-outlined text-outline">bar_chart</span>
            </div>
            <div class="space-y-4">
                <?php foreach ($categories as $category): 
                    $percentage = ($category['count'] / $maxCategory) * 100;
                    $displayName = str_replace('_', ' ', $category['category']);
                ?>
                <div class="space-y-1">
                    <div class="flex justify-between text-body-sm">
                        <span><?php echo $displayName; ?></span>
                        <span class="font-bold"><?php echo number_format($category['count']); ?></span>
                    </div>
                    <div class="h-2 w-full bg-surface-container rounded-full overflow-hidden">
                        <div class="h-full bg-primary" style="width: <?php echo $percentage; ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Right Column: Top NPF Units -->
        <div class="lg:col-span-7 bg-white rounded-lg border border-outline-variant overflow-hidden shadow-sm">
            <div class="p-4 bg-primary text-white border-b border-primary-light">
                <h3 class="font-h3 text-h3 flex items-center gap-2">
                    <span class="material-symbols-outlined">leaderboard</span>
                    Top Agencies by Report Volume
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50 font-button text-caption text-gray-600 border-b border-gray-200">
                            <th class="px-4 py-3">Agency / Institution</th>
                            <th class="px-4 py-3 text-center">Reports</th>
                            <th class="px-4 py-3 text-center">Resolved</th>
                            <th class="px-4 py-3 text-right">Trust Score</th>
                        </tr>
                    </thead>
                    <tbody class="text-body-sm">
                        <?php if (empty($topAgencies)): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">No agency data available</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topAgencies as $agency): 
                                $resolveRate = $agency['total_reports'] > 0 ? round(($agency['resolved'] / $agency['total_reports']) * 100) : 0;
                                $trustScore = $agency['avg_credibility'];
                                if ($trustScore >= 70) {
                                    $scoreClass = 'bg-tertiary';
                                    $scoreText = 'High Trust';
                                } elseif ($trustScore >= 50) {
                                    $scoreClass = 'bg-secondary';
                                    $scoreText = 'Medium Trust';
                                } else {
                                    $scoreClass = 'bg-orange-500';
                                    $scoreText = 'Low Trust';
                                }
                            ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-4 font-medium">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-primary text-sm">account_balance</span>
                                        <?php echo htmlspecialchars(substr($agency['name'], 0, 40)); ?>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-center font-semibold"><?php echo number_format($agency['total_reports']); ?></td>
                                <td class="px-4 py-4 text-center"><?php echo number_format($agency['resolved']); ?> (<?php echo $resolveRate; ?>%)</td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <span class="<?php echo $scoreClass; ?> text-white px-2 py-1 rounded text-xs font-bold"><?php echo $trustScore; ?>/100</span>
                                        <span class="text-xs text-gray-500"><?php echo $scoreText; ?></span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Low Trust Alert Section -->
    <?php if (!empty($lowTrustAgencies)): ?>
    <section class="space-y-3">
        <div class="flex items-center gap-2 text-error">
            <span class="material-symbols-outlined">warning</span>
            <h3 class="font-h3 text-h3">Agencies With Low Trust Scores</h3>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($lowTrustAgencies as $agency):
                $trustScore = $agency['avg_credibility'];
            ?>
            <div class="border-2 border-error/30 bg-error/5 p-5 rounded-xl flex flex-col justify-between hover:shadow-md transition-shadow">
                <div>
                    <div class="flex justify-between items-start mb-2">
                        <span class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">location_on</span>
                            <?php echo htmlspecialchars(substr($agency['name'], 0, 35)); ?>
                        </span>
                        <span class="text-error font-bold text-caption"><?php echo $trustScore; ?>/100</span>
                    </div>
                    <p class="text-body-sm text-gray-600 mt-2">
                        <?php echo number_format($agency['total_reports']); ?> report(s) with low credibility scores
                    </p>
                </div>
                <div class="mt-4 flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-error animate-pulse"></div>
                    <span class="text-caption font-bold text-error uppercase">Flagged for Review</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Monthly Trend Section -->
    <?php if (!empty($monthlyTrend)): ?>
    <div class="bg-white p-6 rounded-lg border border-outline-variant shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-h3 text-h3">Monthly Reporting Trend</h3>
            <span class="material-symbols-outlined text-outline">trending_up</span>
        </div>
        <div class="space-y-4">
            <?php 
            $maxMonthly = !empty($monthlyTrend) ? max(array_column($monthlyTrend, 'count')) : 1;
            foreach ($monthlyTrend as $trend): 
                $percentage = ($trend['count'] / $maxMonthly) * 100;
            ?>
            <div class="space-y-1">
                <div class="flex justify-between text-body-sm">
                    <span><?php echo $trend['month']; ?></span>
                    <span class="font-bold"><?php echo number_format($trend['count']); ?> reports</span>
                </div>
                <div class="h-2 w-full bg-surface-container rounded-full overflow-hidden">
                    <div class="h-full bg-primary" style="width: <?php echo $percentage; ?>%;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- CTA Canvas -->
    <div class="relative h-[320px] rounded-xl overflow-hidden flex items-center justify-center text-center p-6 bg-gradient-to-r from-primary via-primary-light to-primary">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute inset-0" style="background: radial-gradient(circle at 20% 50%, rgba(255,255,255,0.1), transparent 50%), radial-gradient(circle at 80% 80%, rgba(255,255,255,0.1), transparent 50%);"></div>
        </div>
        <div class="relative z-10 max-w-2xl">
            <div class="flex justify-center mb-4">
                <span class="material-symbols-outlined text-secondary text-5xl">gavel</span>
            </div>
            <h2 class="text-white font-h2 text-h2 mb-4">Join the Fight Against Corruption</h2>
            <p class="text-blue-100 font-body-md mb-6">Every anonymous report you file creates an auditable, permanent record. EFCC, ICPC, and CCB agencies investigate escalated cases and hold officials accountable.</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="index.php" class="bg-secondary text-primary px-8 py-3 rounded font-button text-button hover:bg-secondary/90 transition-all font-semibold">Submit a Secure Report</a>
                <a href="track.php" class="border border-white text-white px-8 py-3 rounded font-button text-button hover:bg-white/10 transition-all">Track Existing Report</a>
            </div>
            <p class="text-white/60 text-xs mt-4">Protected under ICPC Act 2000, EFCC Act 2004, and Federal Whistleblower Policy 2016</p>
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="w-full border-t border-gray-200 mt-auto bg-white">
    <div class="flex flex-col md:flex-row justify-between items-center py-8 px-8 max-w-[1200px] mx-auto gap-4">
        <p class="font-sans text-xs text-gray-500">© <?php echo date('Y'); ?> Anti-Corruption Reporting System, Nigeria. All reports retained for 10 years minimum.</p>
        <div class="flex gap-6">
            <a class="text-gray-500 hover:text-primary transition-colors text-xs" href="#">Privacy Policy</a>
            <a class="text-gray-500 hover:text-primary transition-colors text-xs" href="#">Security Commitment</a>
            <a class="text-gray-500 hover:text-primary transition-colors text-xs" href="#">Whistleblower Pledge</a>
            <a class="text-gray-500 hover:text-primary transition-colors text-xs" href="legal_protection.php">Whistleblower Rights</a>
        </div>
    </div>
</footer>

</body>
</html>