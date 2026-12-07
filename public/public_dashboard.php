<?php
/**
 * Public Transparency Dashboard
 * Proposal Objective 5: aggregated statistics, agency response rates, resolution times, action outcomes
 */
require_once __DIR__ . '/../config/config.php';

session_start();

$db = Database::getInstance();

// Core stats
$totalReports     = $db->fetchOne("SELECT COUNT(*) as c FROM reports")['c'];
$closedReports    = $db->fetchOne("SELECT COUNT(*) as c FROM reports WHERE status = 'Closed'")['c'];
$escalatedReports = $db->fetchOne("SELECT COUNT(*) as c FROM reports WHERE status = 'Escalated'")['c'];
$pendingReports   = $db->fetchOne("SELECT COUNT(*) as c FROM reports WHERE status = 'Pending'")['c'];
$avgCredibility   = $db->fetchOne("SELECT ROUND(AVG(report_credibility_score)) as avg FROM reports")['avg'];

// Agency response metrics
$responseMetrics = $db->fetchOne("
    SELECT
        SUM(CASE WHEN agency_acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as total_ack,
        SUM(CASE WHEN agency_final_disposition IS NOT NULL THEN 1 ELSE 0 END) as total_disposed,
        SUM(CASE WHEN agency_acknowledged_at IS NOT NULL
                 AND TIMESTAMPDIFF(HOUR, submitted_at, agency_acknowledged_at) <= 48 THEN 1 ELSE 0 END) as within_sla_ack,
        COUNT(*) as total
    FROM reports
");
$ackRate     = $responseMetrics['total'] > 0 ? round(($responseMetrics['total_ack'] / $responseMetrics['total']) * 100) : 0;
$disposalRate = $responseMetrics['total'] > 0 ? round(($responseMetrics['total_disposed'] / $responseMetrics['total']) * 100) : 0;
$withinSlaRate = $responseMetrics['total_ack'] > 0 ? round(($responseMetrics['within_sla_ack'] / $responseMetrics['total_ack']) * 100) : 0;

// Average resolution time (closed cases)
$avgRes = $db->fetchOne("SELECT ROUND(AVG(DATEDIFF(updated_at, submitted_at))) as avg FROM reports WHERE status = 'Closed'");
$avgResolutionDays = $avgRes['avg'] ?? 0;

// Categories
$topCategories = $db->fetchAll("
    SELECT category, COUNT(*) as c FROM reports
    GROUP BY category ORDER BY c DESC LIMIT 6
");

// Monthly trend (last 6 months)
$monthlyTrend = $db->fetchAll("
    SELECT DATE_FORMAT(submitted_at, '%Y-%m') as month, COUNT(*) as c
    FROM reports
    WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month ORDER BY month ASC
");

// Agency compliance snapshot (top agencies by report count)
$agencySnapshot = $db->fetchAll("
    SELECT agency_offender,
           COUNT(*) as reports,
           SUM(CASE WHEN agency_acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as ack,
           SUM(CASE WHEN agency_final_disposition IS NOT NULL THEN 1 ELSE 0 END) as disposed,
           SUM(CASE WHEN enforcement_escalation_level = 'Escalated' THEN 1 ELSE 0 END) as escalated
    FROM reports
    GROUP BY agency_offender
    ORDER BY reports DESC LIMIT 8
");

// Active pattern alerts (public-safe)
$publicPatterns = $db->fetchAll("
    SELECT pattern_type, COUNT(*) as c FROM pattern_alerts WHERE status = 'active' GROUP BY pattern_type
");

// CSO public observations
$csoFindings = $db->fetchAll("
    SELECT o.observation_type, o.observation_text, o.recommendation, o.created_at, u.agency_name as org_name
    FROM cso_observations o
    JOIN users u ON o.cso_user_id = u.id
    WHERE o.is_public = 1
    ORDER BY o.created_at DESC LIMIT 3
");

$resolutionRate = $totalReports > 0 ? round(($closedReports / $totalReports) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Public Transparency Dashboard – Anti-Corruption Reporting System</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>
  body { font-family: 'Inter', sans-serif; background: #f0f4f8; }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
</style>
</head>
<body class="text-gray-800">

<!-- Header -->
<header class="bg-gradient-to-r from-[#1e3c72] to-[#2a5298] text-white py-10 px-6">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold font-['Poppins']">📊 Public Transparency Dashboard</h1>
                <p class="text-blue-200 mt-1">Real-time accountability metrics · Last updated: <?php echo date('d M Y, H:i'); ?></p>
            </div>
            <nav class="flex flex-wrap gap-3 text-sm">
                <a href="index.php" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg font-semibold transition">Report Corruption</a>
                <a href="track.php" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg font-semibold transition">Track Report</a>
                <a href="legal_protection.php" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg font-semibold transition">Whistleblower Rights</a>
                <a href="about.php" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg font-semibold transition">About System</a>
            </nav>
        </div>
    </div>
</header>

<div class="max-w-6xl mx-auto px-6 py-10">

    <!-- Core Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-5 mb-10">
        <?php
        $cards = [
            ['label' => 'Total Reports', 'value' => number_format($totalReports), 'sub' => 'All time', 'icon' => 'description', 'color' => '#1e3c72'],
            ['label' => 'Resolution Rate', 'value' => $resolutionRate . '%', 'sub' => number_format($closedReports) . ' cases closed', 'icon' => 'check_circle', 'color' => '#059669'],
            ['label' => 'Escalated to EFCC/ICPC', 'value' => number_format($escalatedReports), 'sub' => 'External investigation', 'icon' => 'gavel', 'color' => '#dc2626'],
            ['label' => 'Avg. Report Quality', 'value' => $avgCredibility . '/100', 'sub' => 'Credibility score', 'icon' => 'verified', 'color' => '#7c3aed'],
        ];
        foreach ($cards as $card): ?>
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background: <?php echo $card['color']; ?>20">
                    <span class="material-symbols-outlined text-lg" style="color: <?php echo $card['color']; ?>"><?php echo $card['icon']; ?></span>
                </div>
            </div>
            <p class="text-3xl font-bold text-gray-900"><?php echo $card['value']; ?></p>
            <p class="text-sm font-semibold text-gray-700 mt-1"><?php echo $card['label']; ?></p>
            <p class="text-xs text-gray-400"><?php echo $card['sub']; ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Agency Response Metrics -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-8">
        <div class="flex items-center gap-3 mb-6">
            <span class="material-symbols-outlined text-2xl text-blue-700">how_to_reg</span>
            <h2 class="text-xl font-bold text-gray-800 font-['Poppins']">Agency Response Metrics</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <?php
            $metrics = [
                ['label' => 'Acknowledgement Rate', 'value' => $ackRate, 'desc' => '% of reports where agency confirmed receipt', 'good' => 70],
                ['label' => 'Within-SLA Ack. Rate', 'value' => $withinSlaRate, 'desc' => '% acknowledged within 48-hour SLA', 'good' => 70],
                ['label' => 'Final Disposal Rate', 'value' => $disposalRate, 'desc' => '% of reports fully resolved by agencies', 'good' => 60],
                ['label' => 'Avg. Resolution Time', 'value' => $avgResolutionDays, 'desc' => 'days average from submission to closure', 'good' => 30, 'unit' => ' days', 'lower_is_better' => true],
            ];
            foreach ($metrics as $m):
                $isGood = isset($m['lower_is_better']) ? ($m['value'] <= $m['good']) : ($m['value'] >= $m['good']);
                $color = $isGood ? '#059669' : '#dc2626';
                $pct = isset($m['lower_is_better']) ? min(100, round(($m['good'] / max($m['value'], 1)) * 100)) : $m['value'];
            ?>
            <div class="text-center">
                <div class="relative inline-flex items-center justify-center mb-3">
                    <svg class="w-20 h-20 -rotate-90" viewBox="0 0 36 36">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="<?php echo $color; ?>" stroke-width="3"
                                stroke-dasharray="<?php echo min(100, $pct); ?> 100" stroke-linecap="round"/>
                    </svg>
                    <span class="absolute text-sm font-bold" style="color: <?php echo $color; ?>"><?php echo $m['value'] . ($m['unit'] ?? '%'); ?></span>
                </div>
                <p class="font-semibold text-gray-800 text-sm"><?php echo $m['label']; ?></p>
                <p class="text-xs text-gray-400 mt-1"><?php echo $m['desc']; ?></p>
                <span class="inline-block mt-2 px-2 py-0.5 rounded text-xs font-semibold <?php echo $isGood ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'; ?>">
                    <?php echo $isGood ? 'Compliant' : 'Below Target'; ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Agency Compliance Snapshot + Monthly Trend -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <!-- Agency Compliance Snapshot -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-800 text-lg mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-orange-500">leaderboard</span>
                Agency Accountability Snapshot
            </h3>
            <p class="text-xs text-gray-400 mb-4">Agencies ranked by number of corruption reports (last 12 months)</p>
            <?php foreach ($agencySnapshot as $ag):
                $ackPct = $ag['reports'] > 0 ? round(($ag['ack'] / $ag['reports']) * 100) : 0;
                $disPct = $ag['reports'] > 0 ? round(($ag['disposed'] / $ag['reports']) * 100) : 0;
                $grade  = ($ackPct >= 80 && $disPct >= 60) ? ['A', 'bg-green-100 text-green-700'] : (($ackPct >= 60) ? ['B', 'bg-blue-100 text-blue-700'] : (($ackPct >= 40) ? ['C', 'bg-yellow-100 text-yellow-700'] : ['F', 'bg-red-100 text-red-600']));
            ?>
            <div class="flex items-center gap-3 mb-3">
                <span class="px-2 py-0.5 rounded font-bold text-xs <?php echo $grade[1]; ?>"><?php echo $grade[0]; ?></span>
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-700 truncate"><?php echo htmlspecialchars(substr($ag['agency_offender'], 0, 40)); ?></p>
                    <div class="flex items-center gap-2 mt-1">
                        <div class="flex-1 h-1.5 bg-gray-100 rounded-full">
                            <div class="h-1.5 rounded-full <?php echo $ackPct >= 70 ? 'bg-green-500' : ($ackPct >= 40 ? 'bg-yellow-400' : 'bg-red-500'); ?>" style="width: <?php echo $ackPct; ?>%"></div>
                        </div>
                        <span class="text-xs text-gray-400 w-16"><?php echo $ackPct; ?>% ack</span>
                    </div>
                </div>
                <div class="text-right text-xs text-gray-500">
                    <p class="font-semibold"><?php echo $ag['reports']; ?> reports</p>
                    <?php if ($ag['escalated'] > 0): ?><p class="text-red-500 font-semibold"><?php echo $ag['escalated']; ?> escalated</p><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <p class="text-xs text-gray-400 mt-4 italic">A = Excellent compliance, F = Below SLA threshold</p>
        </div>

        <!-- Monthly Trend -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-800 text-lg mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-blue-600">trending_up</span>
                Reporting Trend (Last 6 Months)
            </h3>
            <?php $maxM = max(array_column($monthlyTrend, 'c')) ?: 1; ?>
            <?php foreach ($monthlyTrend as $m):
                $date = DateTime::createFromFormat('Y-m', $m['month']);
                $pct  = round(($m['c'] / $maxM) * 100);
            ?>
            <div class="mb-4">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600 font-medium"><?php echo $date->format('F Y'); ?></span>
                    <span class="font-semibold text-gray-800"><?php echo $m['c']; ?> reports</span>
                </div>
                <div class="h-3 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-3 rounded-full bg-gradient-to-r from-blue-600 to-blue-400 transition-all" style="width: <?php echo $pct; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Categories -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-8">
        <h3 class="font-bold text-gray-800 text-lg mb-5 flex items-center gap-2">
            <span class="material-symbols-outlined text-purple-600">pie_chart</span>
            Most Reported Corruption Categories
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php $maxC = $topCategories[0]['c'] ?? 1; ?>
            <?php foreach ($topCategories as $cat):
                $pct = round(($cat['c'] / $maxC) * 100);
                $totalPct = $totalReports > 0 ? round(($cat['c'] / $totalReports) * 100) : 0;
            ?>
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span class="font-medium"><?php echo str_replace('_', ' ', $cat['category']); ?></span>
                    <span class="text-gray-500"><?php echo $cat['c']; ?> reports (<?php echo $totalPct; ?>%)</span>
                </div>
                <div class="h-2.5 bg-gray-100 rounded-full">
                    <div class="h-2.5 rounded-full bg-gradient-to-r from-[#1e3c72] to-[#2a5298]" style="width: <?php echo $pct; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Active Pattern Alerts -->
    <?php if (!empty($publicPatterns)): ?>
    <div class="bg-orange-50 border border-orange-200 rounded-2xl p-6 mb-8">
        <h3 class="font-bold text-orange-800 mb-3 flex items-center gap-2">
            <span class="material-symbols-outlined">warning</span>
            Active Corruption Pattern Detections
        </h3>
        <p class="text-sm text-orange-700 mb-4">Our automated detection system has identified the following systemic patterns currently under investigation:</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <?php foreach ($publicPatterns as $p): ?>
            <div class="bg-white rounded-xl p-4 text-center border border-orange-100">
                <p class="text-2xl font-bold text-orange-700"><?php echo $p['c']; ?></p>
                <p class="text-xs text-gray-600 mt-1"><?php echo str_replace('_', ' ', ucwords($p['pattern_type'])); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- CSO Monitoring Findings -->
    <?php if (!empty($csoFindings)): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-8">
        <h3 class="font-bold text-gray-800 text-lg mb-2 flex items-center gap-2">
            <span class="material-symbols-outlined text-purple-600">groups</span>
            Civil Society Monitoring Findings
        </h3>
        <p class="text-sm text-gray-500 mb-5">Independent observations submitted by registered civil society organizations monitoring this system:</p>
        <div class="space-y-4">
            <?php foreach ($csoFindings as $f):
                $tl = ['systemic' => 'Systemic Issue', 'case_specific' => 'Case-Specific', 'agency_performance' => 'Agency Performance', 'trend_analysis' => 'Trend Analysis'];
            ?>
            <div class="border-l-4 border-purple-400 pl-4">
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2 py-0.5 bg-purple-100 text-purple-700 text-xs font-semibold rounded-full"><?php echo $tl[$f['observation_type']] ?? $f['observation_type']; ?></span>
                    <span class="text-xs text-gray-400"><?php echo htmlspecialchars($f['org_name']); ?> · <?php echo date('d M Y', strtotime($f['created_at'])); ?></span>
                </div>
                <p class="text-sm text-gray-700"><?php echo nl2br(htmlspecialchars($f['observation_text'])); ?></p>
                <?php if ($f['recommendation']): ?>
                <p class="text-xs text-purple-600 mt-1"><strong>Recommendation:</strong> <?php echo htmlspecialchars($f['recommendation']); ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- What This Means + CTA -->
    <div class="bg-gradient-to-r from-[#1e3c72] to-[#2a5298] rounded-2xl text-white p-8 mb-6">
        <h3 class="text-xl font-bold font-['Poppins'] mb-3">What Does This Data Mean?</h3>
        <p class="text-blue-100 text-sm leading-relaxed mb-4">
            This dashboard shows aggregated, fully anonymised statistics. No personal or identifying information is ever published.
            Higher reporting numbers indicate <strong>increased civic participation and awareness</strong> — a positive sign.
            The system's SLA enforcement mechanism ensures agencies respond within legally-defined timeframes,
            and the agency compliance scorecard holds institutions publicly accountable for their responsiveness.
        </p>
        <div class="flex flex-wrap gap-3 mt-5">
            <a href="index.php" class="px-5 py-2.5 bg-white text-[#1e3c72] font-bold rounded-xl text-sm hover:bg-blue-50 transition">Submit Anonymous Report</a>
            <a href="track.php" class="px-5 py-2.5 bg-white/20 text-white font-semibold rounded-xl text-sm hover:bg-white/30 transition">Track Your Report</a>
            <a href="about.php" class="px-5 py-2.5 bg-white/20 text-white font-semibold rounded-xl text-sm hover:bg-white/30 transition">About This System</a>
        </div>
    </div>

    <!-- Multi-Portal Links -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="../agency/login.php" class="flex items-center gap-4 bg-white rounded-xl p-5 border border-gray-200 hover:shadow-md transition group">
            <span class="text-3xl">🏛️</span>
            <div>
                <p class="font-semibold text-gray-800 group-hover:text-green-700">Agency Portal</p>
                <p class="text-xs text-gray-500">EFCC · ICPC · CCB and oversight bodies</p>
            </div>
        </a>
        <a href="../cso/login.php" class="flex items-center gap-4 bg-white rounded-xl p-5 border border-gray-200 hover:shadow-md transition group">
            <span class="text-3xl">🤝</span>
            <div>
                <p class="font-semibold text-gray-800 group-hover:text-purple-700">CSO Portal</p>
                <p class="text-xs text-gray-500">Civil Society monitoring &amp; advocacy</p>
            </div>
        </a>
        <a href="../admin/login.php" class="flex items-center gap-4 bg-white rounded-xl p-5 border border-gray-200 hover:shadow-md transition group">
            <span class="text-3xl">🔐</span>
            <div>
                <p class="font-semibold text-gray-800 group-hover:text-blue-700">Staff Portal</p>
                <p class="text-xs text-gray-500">Staff and administrator access</p>
            </div>
        </a>
    </div>

</div>

<footer class="bg-[#1e3c72] text-white text-center py-8 mt-10">
    <p class="text-sm">&copy; <?php echo date('Y'); ?> Anti-Corruption Reporting System, Nigeria. All data aggregated and anonymised.</p>
    <div class="flex justify-center gap-4 mt-3 text-sm">
        <a href="index.php" class="text-blue-300 hover:text-white">Report Corruption</a>
        <span class="text-blue-500">|</span>
        <a href="track.php" class="text-blue-300 hover:text-white">Track Report</a>
        <span class="text-blue-500">|</span>
        <a href="legal_protection.php" class="text-blue-300 hover:text-white">Whistleblower Rights</a>
        <span class="text-blue-500">|</span>
        <a href="about.php" class="text-blue-300 hover:text-white">About</a>
    </div>
</footer>

</body>
</html>
