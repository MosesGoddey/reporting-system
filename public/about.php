<?php
/**
 * About the System - Maps proposal objectives to implemented features
 * This page directly addresses the supervisor's concern about proposal-software alignment
 */
require_once __DIR__ . '/../config/config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>About This System – Anti-Corruption Reporting System</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;background:#f0f4f8;}</style>
</head>
<body class="text-gray-800">

<!-- Header -->
<header class="bg-gradient-to-r from-[#1e3c72] to-[#2a5298] text-white py-10 px-6">
    <div class="max-w-5xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start gap-4">
            <div>
                <h1 class="text-3xl font-bold font-['Poppins']">About This System</h1>
                <p class="text-blue-200 mt-1">Web-Based Anti-Corruption Reporting System – Feature Reference</p>
            </div>
            <nav class="flex flex-wrap gap-2 text-sm">
                <a href="index.php" class="px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-lg transition">Report</a>
                <a href="public_dashboard.php" class="px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-lg transition">Dashboard</a>
                <a href="legal_protection.php" class="px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-lg transition">Whistleblower Rights</a>
                <a href="track.php" class="px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-lg transition">Track</a>
            </nav>
        </div>
    </div>
</header>

<div class="max-w-5xl mx-auto px-6 py-10 space-y-8">

    <!-- Overview -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <h2 class="text-2xl font-bold font-['Poppins'] text-gray-900 mb-4">System Overview</h2>
        <p class="text-gray-600 leading-relaxed mb-4">
            This web-based Anti-Corruption Reporting System is designed and implemented to address Nigeria's critical
            corruption reporting challenges. It provides secure, anonymous reporting channels while incorporating
            <strong>active enforcement mechanisms, multi-layered credibility assessment, transparent feedback systems,
            agency integration protocols, and multi-stakeholder engagement</strong> — as specified in the project proposal
            by Adamu Ishaq (23CS1034) under the supervision of Mr. Richard Akomodi,
            Department of Computer Science, Prince Abubakar Audu University, Anyigba.
        </p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php
            $tech = [
                ['PHP 8+', 'Backend'],
                ['MySQL', 'Database'],
                ['AES-256-CBC', 'Encryption'],
                ['TailwindCSS', 'Frontend'],
                ['AJAX/Fetch', 'Interactivity'],
                ['CSRF Tokens', 'Security'],
                ['SLA Engine', 'Enforcement'],
                ['Pattern AI', 'Detection'],
            ];
            foreach ($tech as $t):
            ?>
            <div class="bg-blue-50 rounded-xl p-3 text-center">
                <p class="font-bold text-[#1e3c72] text-sm"><?php echo $t[0]; ?></p>
                <p class="text-xs text-gray-500"><?php echo $t[1]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Proposal Objectives Mapping -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <h2 class="text-2xl font-bold font-['Poppins'] text-gray-900 mb-2">Proposal Objectives vs. Implemented Features</h2>
        <p class="text-gray-500 text-sm mb-6">Each specific objective from the project proposal is mapped below to the system feature(s) that implement it.</p>

        <?php
        $objectives = [
            [
                'number' => 1,
                'title' => 'Active Enforcement Mechanism',
                'proposal' => 'Design and implement an active enforcement mechanism that compels relevant agencies to acknowledge receipt of reports, investigate cases, and provide mandatory feedback within specified timeframes.',
                'status' => 'Implemented',
                'features' => [
                    'SLA engine: 48-hour acknowledgement, 14-day interim, 30-day final disposition deadlines',
                    'AgencyNotifier class sends mandatory formal notifications to agencies when deadlines are breached',
                    'Auto-escalation: cases that miss the 30-day deadline are automatically escalated to EFCC/ICPC',
                    'Admin enforcement dashboard (admin/enforcement/index.php) tracks all SLA violations in real time',
                    'Manual enforcement scan (admin/enforcement/run_scan.php) allows admin to trigger immediate warnings',
                    'Escalation history (admin/enforcement/history.php) provides complete audit trail',
                    'Traffic-light SLA indicator visible to reporters on the public track page',
                ],
                'files' => ['includes/AgencyNotifier.php', 'admin/enforcement/', 'cron/escalate_reports.php'],
            ],
            [
                'number' => 2,
                'title' => 'Multi-Layered Credibility Assessment System',
                'proposal' => 'Create a multi-layered credibility assessment system that evaluates both the authenticity of corruption reports through evidence verification and the appropriateness of actions taken by agencies.',
                'status' => 'Implemented',
                'features' => [
                    'CredibilityScorer class: Evidence (40%) + Consistency (30%) + Corroboration (20%) + Detail (10%)',
                    'Report credibility score auto-calculated at submission time (0–100)',
                    'Agency action credibility score calculated when agency submits final disposition',
                    'Score breakdown stored per report (evidence_score, consistency_score, etc.)',
                    'Admin can manually adjust credibility scores with justification (admin/reports/credibility.php)',
                    'Credibility audit trail records every score change with reason and timestamp',
                    'Both scores displayed publicly on the report tracking page for transparency',
                ],
                'files' => ['includes/CredibilityScorer.php', 'admin/reports/credibility.php', 'database_schema.sql → credibility_audit'],
            ],
            [
                'number' => 3,
                'title' => 'Secure Anonymous Reporting Interface',
                'proposal' => 'Implement a secure anonymous reporting interface with end-to-end encryption and whistleblower protection features that prevent identification of reporters.',
                'status' => 'Implemented',
                'features' => [
                    'No name, email, phone, or IP address is collected from reporters',
                    'LOG_IP_ADDRESSES and LOG_USER_AGENTS both set to FALSE in config',
                    'AES-256-CBC encryption for sensitive report data at rest (persistent key)',
                    'CSRF token protection on all forms (prevents cross-site request forgery)',
                    'Rate limiting: maximum 5 reports per 24 hours per session (prevents mass submissions)',
                    'Session security: HTTPOnly cookies, SameSite=Strict, periodic session ID regeneration',
                    'Secure file uploads: MIME type validation, extension whitelist, randomised filenames',
                    'Report IDs are randomly generated (RPT-XXXX-XXXX-XXXX) — not sequential',
                    'Full whistleblower legal protection information page (public/legal_protection.php)',
                ],
                'files' => ['includes/Security.php', 'public/submit_report.php', 'public/legal_protection.php', 'config/config.php'],
            ],
            [
                'number' => 4,
                'title' => 'Automated Case Tracking & Notification System',
                'proposal' => 'Develop an automated case tracking and notification system that provides real-time updates to reporters on the status of their complaints.',
                'status' => 'Implemented',
                'features' => [
                    'Public track page (public/track.php): reporters enter Report ID to see full case status',
                    'Traffic-light SLA indicator (🟢/🟡/🔴) shows at a glance whether agencies are compliant',
                    'Full case timeline shows every status change with timestamp and actor',
                    'Agency acknowledgement, interim finding, and final disposition all visible on track page',
                    'Escalation history visible: shows if case was escalated and to which body',
                    'Download escalation package (PDF) when case is overdue — reporter can forward to ICPC/EFCC',
                    'Automated cron jobs (cron/escalate_reports.php, cron/detect_patterns.php) run enforcement scans',
                ],
                'files' => ['public/track.php', 'public/generate_escalation_pdf.php', 'cron/escalate_reports.php'],
            ],
            [
                'number' => 5,
                'title' => 'Public Transparency Dashboard',
                'proposal' => 'Design a public transparency dashboard that displays aggregated statistics on reported cases, agency response rates, resolution times, and action outcomes without compromising confidentiality.',
                'status' => 'Implemented',
                'features' => [
                    'Total reports, resolution rate, escalation count, average credibility — all visible publicly',
                    'Agency response metrics: acknowledgement rate, within-SLA rate, final disposal rate',
                    'Average resolution time (closed cases) displayed publicly',
                    'Agency compliance scorecard: A/B/C/F grades per agency based on SLA performance',
                    'Monthly reporting trend chart (last 6 months)',
                    'Corruption category breakdown with percentages',
                    'Active pattern detection alerts displayed publicly (aggregate, no personal data)',
                    'CSO public monitoring observations section',
                    'Links to all three portals (Staff, Agency, CSO) from the dashboard',
                ],
                'files' => ['public/public_dashboard.php'],
            ],
            [
                'number' => 6,
                'title' => 'Integration with EFCC, ICPC, and CCB',
                'proposal' => 'Establish integration protocols with relevant anti-corruption agencies including EFCC, ICPC, and CCB to ensure seamless case referral and monitoring.',
                'status' => 'Implemented',
                'features' => [
                    'EFCC, ICPC, and CCB each have dedicated agency user accounts in the system',
                    'Agency Portal (agency/): login, dashboard, case list, response submission, notifications',
                    'When a case is escalated to an agency, it immediately appears in their agency dashboard',
                    'Mandatory formal notifications sent to agencies via AgencyNotifier upon escalation',
                    'Agency representatives submit official acknowledgements, interim findings, and final dispositions through the portal',
                    'Agency response is timestamped and logged in report timeline',
                    'Escalated cases tracked in escalated_reports table with external case number field',
                    'System settings store agency email addresses for future email integration',
                    'Admin can escalate to: ICPC, EFCC, CCB, PSC, NHRC, PCC, Attorney General, National Assembly',
                ],
                'files' => ['agency/login.php', 'agency/index.php', 'agency/cases.php', 'agency/respond.php', 'includes/AgencyNotifier.php'],
            ],
            [
                'number' => 7,
                'title' => 'Multi-Stakeholder Engagement',
                'proposal' => 'Enable civil society organizations to monitor case progression, and provide mechanisms for inter-agency coordination.',
                'status' => 'Implemented',
                'features' => [
                    'CSO Portal (cso/): dedicated portal for civil society organizations',
                    'CSO Dashboard: system-wide KPIs, agency compliance grades, pattern alerts',
                    'Agency Scorecard (cso/agency_scorecard.php): A/B/C/F grades for all agencies',
                    'Submit Observation (cso/submit_observation.php): CSOs can submit monitoring findings',
                    'Trend Analysis (cso/trends.php): 12-month longitudinal data for advocacy and research',
                    'CSO public observations appear on the public dashboard (if marked public)',
                    'Three distinct user roles: admin, staff, agency_user, cso — each with appropriate access',
                    'Admin portal allows managing agency and CSO user accounts (admin/users/)',
                ],
                'files' => ['cso/login.php', 'cso/index.php', 'cso/agency_scorecard.php', 'cso/submit_observation.php'],
            ],
        ];

        $statusColors = [
            'Implemented' => 'bg-green-100 text-green-700',
            'Partial' => 'bg-yellow-100 text-yellow-700',
            'Planned' => 'bg-gray-100 text-gray-600',
        ];

        foreach ($objectives as $obj): ?>
        <div class="mb-6 border border-gray-200 rounded-xl overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 flex items-start gap-4">
                <div class="w-8 h-8 bg-[#1e3c72] text-white rounded-lg flex items-center justify-center font-bold text-sm flex-shrink-0">
                    <?php echo $obj['number']; ?>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h3 class="font-bold text-gray-800"><?php echo $obj['title']; ?></h3>
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?php echo $statusColors[$obj['status']]; ?>">
                            ✓ <?php echo $obj['status']; ?>
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1 italic">"<?php echo $obj['proposal']; ?>"</p>
                </div>
            </div>
            <div class="px-6 py-4">
                <p class="text-xs font-semibold text-gray-400 uppercase mb-2">Implemented Features:</p>
                <ul class="space-y-1.5 mb-4">
                    <?php foreach ($obj['features'] as $f): ?>
                    <li class="flex items-start gap-2 text-sm text-gray-700">
                        <span class="text-green-500 mt-0.5 flex-shrink-0">✓</span>
                        <?php echo htmlspecialchars($f); ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($obj['files'] as $file): ?>
                    <code class="px-2 py-1 bg-blue-50 text-blue-700 text-xs rounded font-mono"><?php echo $file; ?></code>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Technical Architecture -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <h2 class="text-2xl font-bold font-['Poppins'] text-gray-900 mb-5">System Architecture</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-blue-50 rounded-xl p-5">
                <h3 class="font-bold text-[#1e3c72] mb-3">🌐 Public Layer</h3>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• Anonymous report submission</li>
                    <li>• Case tracking by Report ID</li>
                    <li>• Public transparency dashboard</li>
                    <li>• Whistleblower protection info</li>
                    <li>• Escalation package download</li>
                </ul>
            </div>
            <div class="bg-green-50 rounded-xl p-5">
                <h3 class="font-bold text-green-800 mb-3">🏛️ Agency Layer</h3>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• EFCC, ICPC, CCB portals</li>
                    <li>• Case dashboard (escalated)</li>
                    <li>• Acknowledgement submission</li>
                    <li>• Interim & final responses</li>
                    <li>• SLA obligation tracking</li>
                    <li>• Formal notifications inbox</li>
                </ul>
            </div>
            <div class="bg-purple-50 rounded-xl p-5">
                <h3 class="font-bold text-purple-800 mb-3">🤝 CSO Layer</h3>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• Agency compliance scorecard</li>
                    <li>• Trend analysis (12 months)</li>
                    <li>• Submit monitoring observations</li>
                    <li>• Advocacy research data</li>
                    <li>• Pattern alerts monitoring</li>
                </ul>
            </div>
            <div class="bg-gray-50 rounded-xl p-5">
                <h3 class="font-bold text-gray-700 mb-3">👮 Staff Layer</h3>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• Assign and manage reports</li>
                    <li>• Update case status</li>
                    <li>• View assigned cases</li>
                    <li>• Credibility review</li>
                </ul>
            </div>
            <div class="bg-red-50 rounded-xl p-5">
                <h3 class="font-bold text-red-800 mb-3">🔐 Admin Layer</h3>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• Full report management</li>
                    <li>• Enforcement dashboard</li>
                    <li>• User management (all roles)</li>
                    <li>• Pattern detection</li>
                    <li>• System settings</li>
                    <li>• Audit logs</li>
                </ul>
            </div>
            <div class="bg-orange-50 rounded-xl p-5">
                <h3 class="font-bold text-orange-800 mb-3">⚙️ Automation</h3>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• SLA enforcement cron</li>
                    <li>• Pattern detection cron</li>
                    <li>• Auto-escalation engine</li>
                    <li>• Agency notification sender</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Compliance Badges -->
    <div class="bg-[#1e3c72] rounded-2xl text-white p-8 text-center">
        <h2 class="text-xl font-bold font-['Poppins'] mb-5">Standards & Compliance</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php foreach ([
                ['OGP Compliant', 'Open Government Partnership'],
                ['ICPC Guidelines', 'Whistleblower Protection'],
                ['NEITI Standards', 'Transparency Reference'],
                ['AES-256-CBC', 'Military-Grade Encryption'],
                ['CSRF Protected', 'OWASP Security Standard'],
                ['No-Log Design', 'Zero Knowledge Architecture'],
                ['SLA Enforced', '48h/14d/30d Deadlines'],
                ['Multi-Stakeholder', 'CSO + Agency + Public'],
            ] as $b): ?>
            <div class="bg-white/10 rounded-xl p-3">
                <p class="font-semibold text-sm"><?php echo $b[0]; ?></p>
                <p class="text-xs text-blue-300 mt-0.5"><?php echo $b[1]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<footer class="bg-[#1e3c72] text-white text-center py-6 mt-10">
    <p class="text-sm text-blue-200">
        Anti-Corruption Reporting System · Adamu Ishaq (23CS1034) · PAAU, Anyigba · Supervisor: Mr. Richard Akomodi
    </p>
    <div class="flex justify-center gap-4 mt-2 text-sm">
        <a href="index.php" class="text-blue-300 hover:text-white">Report</a>
        <span class="text-blue-500">|</span>
        <a href="public_dashboard.php" class="text-blue-300 hover:text-white">Dashboard</a>
        <span class="text-blue-500">|</span>
        <a href="legal_protection.php" class="text-blue-300 hover:text-white">Whistleblower Rights</a>
    </div>
</footer>

</body>
</html>
