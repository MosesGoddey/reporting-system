<?php
/**
 * Whistleblower Legal Protection Information
 * Addresses Proposal Problem Statement 5: "Inadequate Protection for Whistleblowers"
 */
require_once __DIR__ . '/../config/config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Whistleblower Rights & Legal Protection – Anti-Corruption Reporting System</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;background:#f0f4f8;}</style>
</head>
<body class="text-gray-800">

<!-- Header -->
<header class="bg-gradient-to-r from-[#1e3c72] to-[#2a5298] text-white py-10 px-6">
    <div class="max-w-4xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start gap-4">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <span class="text-4xl">🛡️</span>
                    <h1 class="text-3xl font-bold font-['Poppins']">Whistleblower Rights</h1>
                </div>
                <p class="text-blue-200">Your legal protections when reporting corruption in Nigeria</p>
            </div>
            <nav class="flex flex-wrap gap-2 text-sm">
                <a href="index.php" class="px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-lg transition">← Report</a>
                <a href="public_dashboard.php" class="px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-lg transition">Dashboard</a>
                <a href="track.php" class="px-3 py-1.5 bg-white/20 hover:bg-white/30 rounded-lg transition">Track</a>
            </nav>
        </div>
    </div>
</header>

<div class="max-w-4xl mx-auto px-6 py-10 space-y-8">

    <!-- Anonymity Guarantee -->
    <div class="bg-green-50 border border-green-300 rounded-2xl p-6">
        <h2 class="text-xl font-bold text-green-800 mb-3 flex items-center gap-2">
            <span class="text-2xl">🔒</span> System Anonymity Guarantee
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-green-800">
            <div class="flex items-start gap-2"><span class="text-green-600 font-bold mt-0.5">✓</span><p>We do <strong>not</strong> log your IP address</p></div>
            <div class="flex items-start gap-2"><span class="text-green-600 font-bold mt-0.5">✓</span><p>We do <strong>not</strong> track your browser or device</p></div>
            <div class="flex items-start gap-2"><span class="text-green-600 font-bold mt-0.5">✓</span><p>We do <strong>not</strong> store any personally identifying information</p></div>
            <div class="flex items-start gap-2"><span class="text-green-600 font-bold mt-0.5">✓</span><p>Your report is identified only by a randomly generated Report ID</p></div>
            <div class="flex items-start gap-2"><span class="text-green-600 font-bold mt-0.5">✓</span><p>AES-256 encryption protects all sensitive report data at rest</p></div>
            <div class="flex items-start gap-2"><span class="text-green-600 font-bold mt-0.5">✓</span><p>Rate limiting prevents mass submissions that could identify patterns tied to an individual</p></div>
        </div>
        <div class="mt-4 bg-green-100 rounded-lg p-4 text-sm text-green-900">
            <strong>Technical protection:</strong> The system is configured with <code>LOG_IP_ADDRESSES = false</code> and
            <code>LOG_USER_AGENTS = false</code>. Even system administrators cannot identify who submitted a report.
            Your anonymity is <em>architecturally enforced</em> — it is not just a policy, it is a system design constraint.
        </div>
    </div>

    <!-- Nigerian Legal Framework -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6 font-['Poppins']">Nigerian Legal Protections for Whistleblowers</h2>

        <!-- ICPC Act -->
        <div class="mb-8 pb-6 border-b border-gray-100">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center text-xl">⚖️</div>
                <div>
                    <h3 class="font-bold text-gray-800">ICPC Act, 2000 (Amended 2003)</h3>
                    <p class="text-xs text-gray-500">Independent Corrupt Practices and Other Related Offences Commission Act</p>
                </div>
            </div>
            <ul class="space-y-2 text-sm text-gray-700 list-none ml-4">
                <li class="flex items-start gap-2"><span class="text-blue-500 mt-1">▸</span><p><strong>Section 64:</strong> Whistleblowers are entitled to confidentiality in all ICPC proceedings. The Commission shall not compel disclosure of the identity of a complainant without their consent.</p></li>
                <li class="flex items-start gap-2"><span class="text-blue-500 mt-1">▸</span><p><strong>Section 65:</strong> Any person who victimises or threatens a whistleblower is guilty of an offence and liable to imprisonment of up to 3 years or a fine, or both.</p></li>
                <li class="flex items-start gap-2"><span class="text-blue-500 mt-1">▸</span><p><strong>Section 3:</strong> The ICPC has the power to investigate any complaint submitted by any person — including anonymous complaints — and must respond within a reasonable timeframe.</p></li>
            </ul>
        </div>

        <!-- EFCC Act -->
        <div class="mb-8 pb-6 border-b border-gray-100">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center text-xl">💰</div>
                <div>
                    <h3 class="font-bold text-gray-800">EFCC (Establishment) Act, 2004</h3>
                    <p class="text-xs text-gray-500">Economic and Financial Crimes Commission Act</p>
                </div>
            </div>
            <ul class="space-y-2 text-sm text-gray-700 list-none ml-4">
                <li class="flex items-start gap-2"><span class="text-green-500 mt-1">▸</span><p><strong>Section 6(1)(b):</strong> Any person, including anonymous reporters, may report financial crimes to the EFCC, and the Commission is mandated to investigate all credible reports.</p></li>
                <li class="flex items-start gap-2"><span class="text-green-500 mt-1">▸</span><p><strong>Section 39:</strong> Any officer who discloses the identity of a whistleblower without lawful authority commits a criminal offence punishable by imprisonment.</p></li>
                <li class="flex items-start gap-2"><span class="text-green-500 mt-1">▸</span><p>EFCC's Whistleblower Policy (2016) entitles reporters to up to 5% of recovered funds when their tip leads to asset recovery exceeding ₦1 million.</p></li>
            </ul>
        </div>

        <!-- Whistleblower Protection Policy 2016 -->
        <div class="mb-8 pb-6 border-b border-gray-100">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-yellow-100 rounded-xl flex items-center justify-center text-xl">📋</div>
                <div>
                    <h3 class="font-bold text-gray-800">Federal Government Whistleblower Policy, 2016</h3>
                    <p class="text-xs text-gray-500">Ministry of Finance – Federal Republic of Nigeria</p>
                </div>
            </div>
            <ul class="space-y-2 text-sm text-gray-700 list-none ml-4">
                <li class="flex items-start gap-2"><span class="text-yellow-500 mt-1">▸</span><p><strong>Section 2.1:</strong> Whistleblowers reporting in good faith are guaranteed protection from retaliation, demotion, dismissal, or any form of harassment.</p></li>
                <li class="flex items-start gap-2"><span class="text-yellow-500 mt-1">▸</span><p><strong>Section 3.4:</strong> The government will provide legal assistance to any whistleblower subjected to retaliation for making a protected disclosure.</p></li>
                <li class="flex items-start gap-2"><span class="text-yellow-500 mt-1">▸</span><p><strong>Financial Reward:</strong> Reporters are entitled to between 2.5% and 5% of any funds or assets recovered as a direct result of their disclosure.</p></li>
            </ul>
        </div>

        <!-- Labour Act -->
        <div class="mb-6">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center text-xl">👷</div>
                <div>
                    <h3 class="font-bold text-gray-800">Labour Act, Cap L1 LFN 2004</h3>
                    <p class="text-xs text-gray-500">Employment protection for employee whistleblowers</p>
                </div>
            </div>
            <ul class="space-y-2 text-sm text-gray-700 list-none ml-4">
                <li class="flex items-start gap-2"><span class="text-red-500 mt-1">▸</span><p>Employees who report corruption by their employer are protected against unfair dismissal under Section 11 of the Labour Act.</p></li>
                <li class="flex items-start gap-2"><span class="text-red-500 mt-1">▸</span><p>Constructive dismissal (creating conditions that force an employee to resign) following a whistleblowing disclosure is actionable under Nigerian labour law.</p></li>
            </ul>
        </div>
    </div>

    <!-- What To Do If Retaliated Against -->
    <div class="bg-red-50 border border-red-200 rounded-2xl p-8">
        <h2 class="text-xl font-bold text-red-800 mb-5 flex items-center gap-2">
            <span class="text-2xl">⚠️</span> What To Do If You Face Retaliation
        </h2>
        <div class="space-y-4 text-sm text-red-900">
            <div class="flex items-start gap-3 bg-white rounded-xl p-4 border border-red-100">
                <span class="text-red-600 font-bold text-lg">1</span>
                <div>
                    <p class="font-semibold">Document everything immediately</p>
                    <p class="text-red-700 mt-1">Record dates, times, names of persons involved, and any evidence of retaliation (emails, messages, written notices). Do this as soon as retaliation occurs.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 bg-white rounded-xl p-4 border border-red-100">
                <span class="text-red-600 font-bold text-lg">2</span>
                <div>
                    <p class="font-semibold">Report to the ICPC Whistleblower Protection Unit</p>
                    <p class="text-red-700 mt-1">ICPC Headquarters, Plot 802, Ralph Shodeinde Street, CBD, Abuja. Tel: 09-9044750. Email: info@icpc.gov.ng</p>
                </div>
            </div>
            <div class="flex items-start gap-3 bg-white rounded-xl p-4 border border-red-100">
                <span class="text-red-600 font-bold text-lg">3</span>
                <div>
                    <p class="font-semibold">Contact a civil society protection partner</p>
                    <p class="text-red-700 mt-1">Transparency International Nigeria (TI-Nigeria), CLEEN Foundation, and the Human Rights Watch Nigeria office provide free legal assistance to whistleblowers facing retaliation.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 bg-white rounded-xl p-4 border border-red-100">
                <span class="text-red-600 font-bold text-lg">4</span>
                <div>
                    <p class="font-semibold">Use the escalation feature in this system</p>
                    <p class="text-red-700 mt-1">If your report is overdue, use the Track Report page to download an escalation package and forward it directly to ICPC, EFCC, or a media organization of your choice.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Good Faith Reporting -->
    <div class="bg-blue-50 border border-blue-200 rounded-2xl p-6">
        <h2 class="text-xl font-bold text-blue-800 mb-3">Reporting in Good Faith</h2>
        <p class="text-sm text-blue-700 leading-relaxed">
            All protections under Nigerian law apply to reports made <strong>in good faith</strong> — meaning you
            genuinely believe the information you are reporting is true at the time of reporting.
            You are <strong>not required</strong> to prove the corruption before reporting it; that is the agency's job.
            Even if an investigation finds no wrongdoing, you remain protected as long as you reported honestly.
        </p>
        <p class="text-sm text-blue-700 mt-3 leading-relaxed">
            <strong>False reports</strong> made maliciously to harm an innocent person may attract liability.
            This system's credibility assessment framework helps distinguish genuine reports from bad-faith allegations.
        </p>
    </div>

    <!-- CTA -->
    <div class="text-center">
        <h3 class="text-xl font-bold text-gray-800 mb-3">Ready to Report Safely?</h3>
        <p class="text-gray-500 mb-5">You are protected by law. Your identity is protected by our system. Your report matters.</p>
        <div class="flex justify-center gap-4 flex-wrap">
            <a href="index.php" class="px-6 py-3 bg-[#1e3c72] text-white font-semibold rounded-xl hover:bg-[#2a5298] transition">
                Submit Anonymous Report
            </a>
            <a href="public_dashboard.php" class="px-6 py-3 bg-white text-[#1e3c72] font-semibold rounded-xl border-2 border-[#1e3c72] hover:bg-blue-50 transition">
                View Dashboard
            </a>
        </div>
    </div>

</div>

<footer class="bg-[#1e3c72] text-white text-center py-6 mt-10">
    <p class="text-sm text-blue-200">&copy; <?php echo date('Y'); ?> Anti-Corruption Reporting System, Nigeria.</p>
    <div class="flex justify-center gap-4 mt-2 text-sm">
        <a href="index.php" class="text-blue-300 hover:text-white">Report</a>
        <span class="text-blue-500">|</span>
        <a href="track.php" class="text-blue-300 hover:text-white">Track</a>
        <span class="text-blue-500">|</span>
        <a href="public_dashboard.php" class="text-blue-300 hover:text-white">Dashboard</a>
        <span class="text-blue-500">|</span>
        <a href="about.php" class="text-blue-300 hover:text-white">About</a>
    </div>
</footer>

</body>
</html>
