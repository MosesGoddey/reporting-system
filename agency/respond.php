<?php
/**
 * Agency Response Page - Submit acknowledgement, interim findings, and final disposition
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agency_user') {
    header('Location: login.php'); exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Report.php';

$db = Database::getInstance();
$agencyName = $_SESSION['agency_name'] ?? '';
$userName   = $_SESSION['full_name'] ?? 'Agency User';

$reportId = Security::sanitizeInput($_GET['id'] ?? '');
$error  = null;
$success = null;
$report = null;

if ($reportId) {
    $report = $db->fetchOne("SELECT * FROM reports WHERE report_id = ?", [$reportId]);
    if (!$report) { $error = 'Report not found.'; $report = null; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token.');
        }

        $postReportId = Security::sanitizeInput($_POST['report_id'] ?? '');
        $responseType = Security::sanitizeInput($_POST['response_type'] ?? '');
        $responseText = trim($_POST['response_text'] ?? '');
        $caseNumber   = Security::sanitizeInput($_POST['case_number'] ?? '');

        if (empty($postReportId) || empty($responseType) || empty($responseText)) {
            throw new Exception('Please fill in all required fields.');
        }

        if (strlen($responseText) < 30) {
            throw new Exception('Response must be at least 30 characters long.');
        }

        $postReport = $db->fetchOne("SELECT * FROM reports WHERE report_id = ?", [$postReportId]);
        if (!$postReport) throw new Exception('Invalid report ID.');

        // Apply the right response type
        if ($responseType === 'acknowledgement') {
            $db->execute(
                "UPDATE reports SET agency_acknowledged_at = NOW(), updated_at = NOW() WHERE report_id = ?",
                [$postReportId]
            );
            // Log to escalated_reports
            $db->execute(
                "UPDATE escalated_reports SET status = 'investigating' WHERE report_id = ?",
                [$postReportId]
            );
            // Update agency notification as acknowledged
            $db->execute(
                "UPDATE agency_notifications SET acknowledged_at = NOW() WHERE report_id = ? AND agency_name LIKE ?",
                [$postReportId, "%{$agencyName}%"]
            );
            $note = "Agency acknowledged case. Case number: {$caseNumber}. Response: {$responseText}";
            $reportModel = new Report();
            $reportModel->addTimeline($postReportId, 'Awaiting_Agency_Response', $note, 'agency_response', $agencyName);

        } elseif ($responseType === 'interim_finding') {
            $db->execute(
                "UPDATE reports SET agency_interim_finding = ?, updated_at = NOW() WHERE report_id = ?",
                [$responseText, $postReportId]
            );
            $reportModel = new Report();
            $reportModel->addTimeline($postReportId, 'Investigation', "Interim finding submitted by {$agencyName}: {$responseText}", 'agency_response', $agencyName);

        } elseif ($responseType === 'final_disposition') {
            $db->execute(
                "UPDATE reports SET agency_final_disposition = ?, status = 'Closed', updated_at = NOW() WHERE report_id = ?",
                [$responseText, $postReportId]
            );
            $db->execute("UPDATE escalated_reports SET status = 'closed' WHERE report_id = ?", [$postReportId]);
            $reportModel = new Report();
            $reportModel->addTimeline($postReportId, 'Closed', "Final disposition submitted by {$agencyName}: {$responseText}", 'agency_response', $agencyName);

            // Calculate agency action credibility score
            $credScore = strlen($responseText) > 200 ? 80 : (strlen($responseText) > 100 ? 60 : 40);
            $db->execute("UPDATE reports SET agency_action_credibility = ? WHERE report_id = ?", [$credScore, $postReportId]);
        } else {
            throw new Exception('Invalid response type selected.');
        }

        $success = 'Your response has been submitted successfully and recorded on the case timeline.';
        $report = $db->fetchOne("SELECT * FROM reports WHERE report_id = ?", [$postReportId]);
        $reportId = $postReportId;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Submit Response – Agency Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>body{font-family:'Inter',sans-serif;background:#f1f5f9;}.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;}</style>
</head>
<body class="text-gray-800">

<aside class="fixed top-0 left-0 h-screen w-64 bg-green-900 text-white flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-xl font-bold">Agency Portal</h1><p class="text-xs text-green-400"><?php echo htmlspecialchars($agencyName); ?></p></div>
    <nav class="flex-1 space-y-1 px-3">
        <a href="index.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 text-sm transition"><span class="material-symbols-outlined text-base">dashboard</span>Dashboard</a>
        <a href="cases.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 text-sm transition"><span class="material-symbols-outlined text-base">folder_open</span>All Cases</a>
        <a href="respond.php" class="flex items-center gap-3 px-3 py-3 bg-green-800 rounded-lg text-white font-semibold text-sm"><span class="material-symbols-outlined text-base">reply</span>Submit Response</a>
        <a href="notifications.php" class="flex items-center gap-3 px-3 py-3 hover:bg-green-800 rounded-lg text-green-200 text-sm transition"><span class="material-symbols-outlined text-base">notifications</span>Notifications</a>
    </nav>
    <div class="px-6 mt-auto"><a href="logout.php" class="flex items-center gap-2 text-green-300 text-sm py-2"><span class="material-symbols-outlined text-base">logout</span>Logout</a></div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-gray-200 z-40 flex items-center px-8">
    <div>
        <h2 class="font-bold text-gray-800 text-lg">Submit Agency Response</h2>
        <p class="text-xs text-gray-500">Record your official response to an escalated case</p>
    </div>
</header>

<main class="ml-64 pt-20 pb-12 min-h-screen px-8">

    <?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg mb-5 text-sm text-red-700"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg mb-5 text-sm text-green-700">
        <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>

    <!-- Case summary if report_id is known -->
    <?php if ($report): ?>
    <div class="bg-white rounded-xl border border-gray-200 p-5 mb-6 shadow-sm">
        <h3 class="font-bold text-gray-800 mb-3">Case: <?php echo htmlspecialchars($report['report_id']); ?></h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            <div><p class="text-gray-400 text-xs">Category</p><p class="font-semibold"><?php echo str_replace('_', ' ', $report['category']); ?></p></div>
            <div><p class="text-gray-400 text-xs">Location</p><p class="font-semibold"><?php echo htmlspecialchars($report['location']); ?></p></div>
            <div><p class="text-gray-400 text-xs">Submitted</p><p class="font-semibold"><?php echo date('d M Y', strtotime($report['submitted_at'])); ?></p></div>
            <div><p class="text-gray-400 text-xs">Credibility</p><p class="font-bold <?php echo $report['report_credibility_score'] >= 70 ? 'text-green-600' : 'text-yellow-600'; ?>"><?php echo $report['report_credibility_score']; ?>/100</p></div>
        </div>
        <div class="mt-4 grid grid-cols-3 gap-4 text-xs">
            <div class="flex items-center gap-2 p-2 rounded <?php echo $report['agency_acknowledged_at'] ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'; ?>">
                <span class="material-symbols-outlined text-sm"><?php echo $report['agency_acknowledged_at'] ? 'check_circle' : 'radio_button_unchecked'; ?></span>
                Acknowledgement <?php echo $report['agency_acknowledged_at'] ? '✓' : '(pending)'; ?>
            </div>
            <div class="flex items-center gap-2 p-2 rounded <?php echo $report['agency_interim_finding'] ? 'bg-green-50 text-green-700' : 'bg-yellow-50 text-yellow-700'; ?>">
                <span class="material-symbols-outlined text-sm"><?php echo $report['agency_interim_finding'] ? 'check_circle' : 'radio_button_unchecked'; ?></span>
                Interim Finding <?php echo $report['agency_interim_finding'] ? '✓' : '(pending)'; ?>
            </div>
            <div class="flex items-center gap-2 p-2 rounded <?php echo $report['agency_final_disposition'] ? 'bg-green-50 text-green-700' : 'bg-gray-50 text-gray-500'; ?>">
                <span class="material-symbols-outlined text-sm"><?php echo $report['agency_final_disposition'] ? 'check_circle' : 'radio_button_unchecked'; ?></span>
                Final Disposition <?php echo $report['agency_final_disposition'] ? '✓' : '(pending)'; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Response Form -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h3 class="font-bold text-gray-800 mb-5">Official Agency Response Form</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Report ID <span class="text-red-500">*</span></label>
                <input type="text" name="report_id" required
                       value="<?php echo htmlspecialchars($reportId); ?>"
                       placeholder="e.g. RPT-XXXX-XXXX-XXXX"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none text-sm">
            </div>

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Response Type <span class="text-red-500">*</span></label>
                <select name="response_type" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none text-sm">
                    <option value="">-- Select Response Stage --</option>
                    <option value="acknowledgement">Stage 1: Acknowledgement (confirm receipt, within 48 hours)</option>
                    <option value="interim_finding">Stage 2: Interim Finding (preliminary investigation result, within 14 days)</option>
                    <option value="final_disposition">Stage 3: Final Disposition (full outcome and action taken, within 30 days)</option>
                </select>
                <p class="text-xs text-gray-400 mt-1">Respond in sequence: acknowledgement → interim finding → final disposition.</p>
            </div>

            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Internal Case/Reference Number (optional)</label>
                <input type="text" name="case_number"
                       value="<?php echo htmlspecialchars($_POST['case_number'] ?? ''); ?>"
                       placeholder="Your agency's internal case number"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none text-sm">
            </div>

            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Official Response <span class="text-red-500">*</span></label>
                <textarea name="response_text" rows="7" required
                          placeholder="Provide your official agency response. For acknowledgements: confirm receipt and outline next steps. For interim findings: provide preliminary investigation results. For final dispositions: state the action taken, outcome, and whether the case led to prosecution, disciplinary action, or was dismissed with reasons..."
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none text-sm resize-y"><?php echo htmlspecialchars($_POST['response_text'] ?? ''); ?></textarea>
                <p class="text-xs text-gray-400 mt-1">Minimum 30 characters. Your response will appear on the case timeline and is auditable.</p>
            </div>

            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6 text-sm text-yellow-800">
                <strong>Important:</strong> This response is legally binding and will be recorded in the permanent audit trail.
                It will also be visible to the reporter via the case tracking system.
                False or misleading responses may constitute obstruction of justice.
            </div>

            <button type="submit" class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-3 rounded-lg transition">
                Submit Official Response
            </button>
        </form>
    </div>
</main>
</body>
</html>
