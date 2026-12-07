<?php
require_once __DIR__ . '/../config/config.php';

// Start session
session_start();

// Get report ID from query string
$reportId = $_GET['report_id'] ?? null;

if (!$reportId) {
    die('Invalid request');
}

// Sanitize report ID
$reportId = Security::sanitizeInput($reportId);

// Verify report exists
$reportModel = new Report();
$report = $reportModel->getByReportId($reportId);

if (!$report) {
    die('Report not found');
}

// Generate text-based certificate
$certificate = "==============================================\n";
$certificate .= "WHISTLEBLOWER PROTECTION CERTIFICATE\n";
$certificate .= "==============================================\n\n";
$certificate .= "This certifies that a corruption report was submitted to the\n";
$certificate .= "Anti-Corruption Reporting System on the date specified below.\n\n";
$certificate .= "REPORT DETAILS:\n";
$certificate .= "---------------\n";
$certificate .= "Report ID: " . $reportId . "\n";
$certificate .= "Date Submitted: " . date('F d, Y H:i:s', strtotime($report['submitted_at'])) . "\n";
$certificate .= "Status: " . str_replace('_', ' ', $report['status']) . "\n";
$certificate .= "Category: " . str_replace('_', ' ', $report['category']) . "\n\n";
$certificate .= "IMPORTANT NOTICE:\n";
$certificate .= "-----------------\n";
$certificate .= "This certificate serves as proof that you submitted a corruption\n";
$certificate .= "report to the system. It does NOT contain the content of your\n";
$certificate .= "report and is safe to keep as evidence of your whistleblower action.\n\n";
$certificate .= "Your identity remains completely anonymous. This system does not\n";
$certificate .= "log IP addresses or any identifying information.\n\n";
$certificate .= "LEGAL PROTECTION:\n";
$certificate .= "-----------------\n";
$certificate .= "Under the Whistleblower Protection Act, you are protected from\n";
$certificate .= "retaliation for reporting corruption in good faith. Keep this\n";
$certificate .= "certificate as evidence of the date you made your report.\n\n";
$certificate .= "For more information on whistleblower rights and protections,\n";
$certificate .= "visit: www.icpc.gov.ng\n\n";
$certificate .= "==============================================\n";
$certificate .= "ANTI-CORRUPTION REPORTING SYSTEM\n";
$certificate .= "Generated: " . date('F d, Y H:i:s') . "\n";
$certificate .= "==============================================\n\n";
$certificate .= "This is a computer-generated document. No signature required.\n";
$certificate .= "\n\n";
$certificate .= "VERIFICATION:\n";
$certificate .= "You can verify this report exists by visiting the tracking page\n";
$certificate .= "and entering Report ID: " . $reportId . "\n";

// Set headers for text file download
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="Whistleblower_Certificate_' . $reportId . '.txt"');
header('Content-Length: ' . strlen($certificate));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Output certificate
echo $certificate;
exit;
