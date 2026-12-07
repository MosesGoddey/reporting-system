<?php
require_once __DIR__ . '/../config/config.php';

// Start session
session_start();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $reportId = Security::sanitizeInput($_POST['report_id']);
        
        if (empty($reportId)) {
            throw new Exception('Report ID is required');
        }
        
        // Get report details
        $reportModel = new Report();
        $report = $reportModel->getByReportId($reportId);
        
        if (!$report) {
            throw new Exception('Report not found');
        }
        
        // Get timeline
        $timeline = $reportModel->getTimeline($reportId);
        
        // Generate escalation package (text format - can be upgraded to PDF later)
        $package = "==============================================\n";
        $package .= "CORRUPTION REPORT ESCALATION PACKAGE\n";
        $package .= "FOR EXTERNAL OVERSIGHT BODIES\n";
        $package .= "==============================================\n\n";
        $package .= "CONFIDENTIAL - ENCRYPTION PASSWORD: " . $reportId . "\n\n";
        $package .= "==============================================\n";
        $package .= "REPORT IDENTIFICATION\n";
        $package .= "==============================================\n\n";
        $package .= "Report ID: " . $reportId . "\n";
        $package .= "Date Submitted: " . date('F d, Y H:i:s', strtotime($report['submitted_at'])) . "\n";
        $package .= "Current Status: " . str_replace('_', ' ', $report['status']) . "\n";
        $package .= "Escalation Level: " . str_replace('_', ' ', $report['enforcement_escalation_level']) . "\n\n";
        
        // Calculate days elapsed
        $daysElapsed = floor((time() - strtotime($report['submitted_at'])) / 86400);
        $package .= "Days Since Submission: " . $daysElapsed . " days\n";
        $package .= "SLA Compliance: ";
        
        if ($daysElapsed > 30 && !$report['agency_final_disposition']) {
            $package .= "VIOLATED - Final disposition overdue\n";
        } elseif ($daysElapsed > 14 && !$report['agency_interim_finding']) {
            $package .= "VIOLATED - Interim finding overdue\n";
        } elseif ($daysElapsed > 2 && !$report['agency_acknowledged_at']) {
            $package .= "VIOLATED - Acknowledgement overdue\n";
        } else {
            $package .= "Within SLA\n";
        }
        
        $package .= "\n==============================================\n";
        $package .= "CORRUPTION DETAILS\n";
        $package .= "==============================================\n\n";
        $package .= "Category: " . str_replace('_', ' ', $report['category']) . "\n";
        $package .= "Location: " . htmlspecialchars($report['location']) . "\n";
        $package .= "Agency/Individual Involved: " . htmlspecialchars($report['agency_offender']) . "\n\n";
        $package .= "Full Description:\n";
        $package .= "----------------\n";
        $package .= wordwrap($report['description'], 80) . "\n\n";
        
        if ($report['evidence_path']) {
            $package .= "Evidence File: " . $report['evidence_path'] . "\n";
            $package .= "Note: Evidence file available in system database\n\n";
        }
        
        $package .= "==============================================\n";
        $package .= "CREDIBILITY ASSESSMENT\n";
        $package .= "==============================================\n\n";
        $package .= "Report Credibility Score: " . $report['report_credibility_score'] . "/100\n\n";
        $package .= "Breakdown:\n";
        $package .= "  - Evidence Quality: " . $report['evidence_score'] . "/100\n";
        $package .= "  - Consistency: " . $report['consistency_score'] . "/100\n";
        $package .= "  - Corroboration: " . $report['corroboration_score'] . "/100\n";
        $package .= "  - Detail Level: " . $report['detail_score'] . "/100\n\n";
        
        if ($report['agency_action_credibility']) {
            $package .= "Agency Action Credibility: " . $report['agency_action_credibility'] . "/100\n\n";
        }
        
        $package .= "==============================================\n";
        $package .= "AGENCY RESPONSE HISTORY\n";
        $package .= "==============================================\n\n";
        
        if ($report['agency_acknowledged_at']) {
            $package .= "Acknowledged: " . date('F d, Y H:i:s', strtotime($report['agency_acknowledged_at'])) . "\n";
        } else {
            $package .= "Acknowledged: NO - VIOLATION\n";
        }
        
        if ($report['agency_interim_finding']) {
            $package .= "\nInterim Finding Submitted:\n";
            $package .= wordwrap($report['agency_interim_finding'], 80) . "\n";
        } else {
            $package .= "\nInterim Finding: NOT SUBMITTED\n";
        }
        
        if ($report['agency_final_disposition']) {
            $package .= "\nFinal Disposition:\n";
            $package .= wordwrap($report['agency_final_disposition'], 80) . "\n";
        } else {
            $package .= "\nFinal Disposition: NOT SUBMITTED - VIOLATION\n";
        }
        
        $package .= "\n==============================================\n";
        $package .= "TIMELINE OF EVENTS\n";
        $package .= "==============================================\n\n";
        
        foreach ($timeline as $event) {
            $package .= date('Y-m-d H:i:s', strtotime($event['created_at'])) . " - ";
            $package .= str_replace('_', ' ', $event['status']) . "\n";
            if ($event['note']) {
                $package .= "  Note: " . wordwrap($event['note'], 76) . "\n";
            }
            if ($event['created_by']) {
                $package .= "  By: " . $event['created_by'] . "\n";
            }
            $package .= "\n";
        }
        
        $package .= "==============================================\n";
        $package .= "ESCALATION JUSTIFICATION\n";
        $package .= "==============================================\n\n";
        
        if ($report['enforcement_escalation_level'] === 'Escalated') {
            $package .= "This report has been automatically escalated due to failure\n";
            $package .= "of the responsible agency to meet statutory deadlines:\n\n";
            $package .= "- Acknowledgement Deadline: 48 hours\n";
            $package .= "- Interim Finding Deadline: 14 days\n";
            $package .= "- Final Disposition Deadline: 30 days\n\n";
            
            if ($report['escalated_to']) {
                $package .= "Escalated To: " . $report['escalated_to'] . "\n";
            }
            if ($report['escalated_at']) {
                $package .= "Escalated On: " . date('F d, Y H:i:s', strtotime($report['escalated_at'])) . "\n";
            }
        } else {
            $package .= "This report is being escalated by the citizen due to:\n";
            $package .= "- Lack of satisfactory response from responsible agency\n";
            $package .= "- Exceeding " . $daysElapsed . " days without resolution\n";
            $package .= "- Citizen's right to seek external oversight\n";
        }
        
        $package .= "\n==============================================\n";
        $package .= "RECOMMENDED ACTIONS\n";
        $package .= "==============================================\n\n";
        $package .= "1. Independent investigation by oversight body\n";
        $package .= "2. Review of agency compliance with reporting deadlines\n";
        $package .= "3. Assessment of credibility scores and evidence provided\n";
        $package .= "4. Determination of appropriate corrective action\n\n";
        
        $package .= "==============================================\n";
        $package .= "CONTACT INFORMATION\n";
        $package .= "==============================================\n\n";
        $package .= "This package was generated from:\n";
        $package .= "Anti-Corruption Reporting System\n";
        $package .= "System URL: " . BASE_URL . "\n";
        $package .= "Report Verification: " . BASE_URL . "/public/track.php\n";
        $package .= "Generated: " . date('F d, Y H:i:s') . "\n\n";
        
        $package .= "==============================================\n";
        $package .= "END OF ESCALATION PACKAGE\n";
        $package .= "==============================================\n";
        
        // Set headers for download
        $filename = "Escalation_Package_" . $reportId . "_" . date('Ymd') . ".txt";
        
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($package));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Output package
        echo $package;
        exit;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// If we get here, there was an error
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escalation Package Error</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f4f4; padding: 2rem; }
        .container { max-width: 800px; margin: 0 auto; }
        .error-box { background: #f8d7da; border-left: 4px solid #dc3545; padding: 2rem; border-radius: 4px; }
        .error-box h2 { color: #721c24; margin-bottom: 1rem; }
        .error-box p { color: #721c24; }
        .btn { display: inline-block; margin-top: 1rem; padding: 0.75rem 1.5rem; background: #1e3c72; color: white; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-box">
            <h2>⚠️ Error Generating Escalation Package</h2>
            <p><?php echo htmlspecialchars($error ?? 'An unknown error occurred.'); ?></p>
            <a href="track.php" class="btn">← Back to Tracking</a>
        </div>
    </div>
</body>
</html>
