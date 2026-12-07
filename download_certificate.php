<?php
/**
 * Download Whistleblower Certificate - PDF Version with Signature and Seal
 * Includes IGP Signature Image and Integrity Commission Seal Image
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

// Get report ID from query string
$reportId = $_GET['report_id'] ?? '';

if (empty($reportId)) {
    die('Invalid request. Report ID is required.');
}

$reportId = sanitize($reportId);

$reportModel = new Report();
$report = $reportModel->getByReportId($reportId);

if (!$report) {
    die('Report not found. Please check your Report ID.');
}

// Get image paths
$signatureImage = __DIR__ . '/assets/images/Signature.png';
$sealImage = __DIR__ . '/assets/images/images (4).jfif';

// If images don't exist, use HTML fallback
$signatureHtml = '';
if (file_exists($signatureImage)) {
    $signatureHtml = '<img src="data:image/png;base64,' . base64_encode(file_get_contents($signatureImage)) . '" style="max-width: 180px; max-height: 60px;" alt="IGP Signature">';
} else {
    $signatureHtml = '<div class="signature-line"></div>';
}

$sealHtml = '';
if (file_exists($sealImage)) {
    $sealHtml = '<img src="data:image/jpeg;base64,' . base64_encode(file_get_contents($sealImage)) . '" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;" alt="Integrity Commission Seal">';
} else {
    $sealHtml = '<div class="seal-circle"></div>';
}

// Generate HTML content for PDF with Signature and Seal
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Whistleblower Protection Certificate</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Times New Roman", Arial, serif;
            background: #f0f0f0;
            padding: 40px;
        }
        .certificate {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        /* Print Button */
        .print-btn-container {
            text-align: right;
            padding: 15px 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        .print-btn {
            background: #003178;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .print-btn:hover {
            background: #002158;
            transform: translateY(-2px);
        }
        @media print {
            .print-btn-container {
                display: none;
            }
            body {
                padding: 0;
                background: white;
            }
            .certificate {
                box-shadow: none;
            }
        }
        
        /* Border Frame */
        .certificate-border {
            border: 8px solid #003178;
            padding: 30px;
            position: relative;
        }
        
        .certificate-border::before {
            content: "★";
            position: absolute;
            top: -15px;
            left: -15px;
            font-size: 30px;
            color: #f59e0b;
            background: white;
            padding: 0 5px;
        }
        
        .certificate-border::after {
            content: "★";
            position: absolute;
            bottom: -15px;
            right: -15px;
            font-size: 30px;
            color: #f59e0b;
            background: white;
            padding: 0 5px;
        }
        
        /* Header Section */
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .npf-logo {
            text-align: center;
            margin-bottom: 15px;
        }
        
        .npf-logo .star {
            font-size: 24px;
            color: #f59e0b;
            letter-spacing: 5px;
        }
        
        .npf-title {
            font-size: 22px;
            font-weight: bold;
            color: #003178;
            letter-spacing: 2px;
        }
        
        .npf-motto {
            font-size: 11px;
            color: #666;
            font-style: italic;
            margin-top: 5px;
        }
        
        .commission-title {
            font-size: 14px;
            color: #003178;
            margin-top: 5px;
        }
        
        .certificate-title {
            font-size: 28px;
            font-weight: bold;
            color: #003178;
            text-transform: uppercase;
            margin: 20px 0 10px;
            letter-spacing: 3px;
            border-top: 2px solid #f59e0b;
            border-bottom: 2px solid #f59e0b;
            display: inline-block;
            padding: 10px 30px;
        }
        
        /* Content Section */
        .content {
            text-align: center;
            margin: 30px 0;
        }
        
        .content p {
            font-size: 16px;
            line-height: 1.8;
            color: #333;
        }
        
        /* Report ID Box */
        .report-id-box {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 20px;
            margin: 25px 0;
            border: 1px solid #003178;
            border-radius: 12px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.05), 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .report-id-label {
            font-size: 11px;
            font-weight: bold;
            color: #003178;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }
        
        .report-id {
            font-family: "Courier New", monospace;
            font-size: 28px;
            letter-spacing: 3px;
            font-weight: bold;
            color: #003178;
            background: white;
            display: inline-block;
            padding: 10px 25px;
            border-radius: 8px;
            border: 1px dashed #003178;
        }
        
        /* Details Table */
        .details-table {
            width: 100%;
            margin: 25px 0;
            border-collapse: collapse;
            background: #f8f9fa;
        }
        
        .details-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .details-table td:first-child {
            font-weight: bold;
            width: 40%;
            color: #003178;
        }
        
        .details-table td:last-child {
            color: #555;
        }
        
        /* Notice Box */
        .notice-box {
            background: #fff3cd;
            border-left: 5px solid #f59e0b;
            padding: 15px 20px;
            margin: 25px 0;
            text-align: left;
            border-radius: 8px;
        }
        
        .notice-box strong {
            color: #856404;
        }
        
        .notice-box p {
            font-size: 12px;
            color: #856404;
            margin-top: 5px;
        }
        
        /* Signature and Seal Section */
        .signature-seal {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin: 40px 0 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
        }
        
        /* IGP Signature Box */
        .signature-box {
            text-align: center;
            flex: 1;
        }
        
        .signature-line {
            width: 200px;
            border-top: 2px solid #003178;
            margin: 10px auto 8px;
            position: relative;
        }
        
        .signature-name {
            font-size: 14px;
            font-weight: bold;
            color: #003178;
            margin-top: 5px;
        }
        
        .signature-title {
            font-size: 11px;
            color: #666;
        }
        
        /* Seal Box */
        .seal-box {
            text-align: center;
            flex: 1;
        }
        
        .seal {
            width: 120px;
            height: 120px;
            margin: 0 auto;
            position: relative;
        }
        
        .seal-circle {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            border: 3px solid #003178;
            margin: 0 auto;
            position: relative;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .seal-text {
            font-size: 8px;
            color: #003178;
            margin-top: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Footer */
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        
        .footer a {
            color: #003178;
            text-decoration: none;
        }
        
        .security-badge {
            display: inline-block;
            background: #e8f5e9;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 9px;
            margin: 10px 5px;
        }
        
        /* Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 80px;
            color: rgba(0, 49, 120, 0.03);
            white-space: nowrap;
            font-weight: bold;
            pointer-events: none;
        }
        
        @media print {
            body {
                padding: 0;
                background: white;
            }
            .certificate {
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="certificate">
        <!-- Print Button -->
        <div class="print-btn-container">
            <button class="print-btn" onclick="window.print();">
                <span>🖨️</span> Print Certificate
            </button>
        </div>
        
        <div class="certificate-border">
            <div class="watermark">NIGERIA POLICE FORCE</div>
            
            <!-- Header -->
            <div class="header">
                <div class="npf-logo">
                    <div class="star">★ ★ ★</div>
                </div>
                <div class="npf-title">NIGERIA POLICE FORCE</div>
                <div class="npf-motto">"Police is Your Friend"</div>
                <div class="commission-title">INTEGRITY & TRANSPARENCY COMMISSION</div>
                <div class="certificate-title">CERTIFICATE OF REPORT</div>
            </div>
            
            <!-- Content -->
            <div class="content">
                <p><strong>THIS CERTIFIES THAT</strong></p>
                <p>A corruption report has been duly submitted to the<br>
                Nigeria Police Force - Integrity & Transparency Commission<br>
                through the secure WhistleTrack Nigeria Portal.</p>
                
                <!-- Report ID Box -->
                <div class="report-id-box">
                    <div class="report-id-label">OFFICIAL REPORT REFERENCE NUMBER</div>
                    <div class="report-id">' . htmlspecialchars($reportId) . '</div>
                    <div style="font-size: 10px; margin-top: 8px; color: #666;">Keep this ID confidential for tracking purposes</div>
                </div>
                
                <!-- Details Table -->
                <table class="details-table">
                    <tr>
                        <td>📅 Date of Submission:</td>
                        <td>' . date('F d, Y', strtotime($report['submitted_at'])) . '</td>
                    </tr>
                    <tr>
                        <td>⏰ Time of Submission:</td>
                        <td>' . date('h:i:s A', strtotime($report['submitted_at'])) . '</td>
                    </tr>
                    <tr>
                        <td>📋 Report Status:</td>
                        <td>' . str_replace('_', ' ', $report['status']) . '</td>
                    </tr>
                    <tr>
                        <td>🏷️ Category:</td>
                        <td>' . str_replace('_', ' ', $report['category']) . '</td>
                    </tr>
                    <tr>
                        <td>📊 Credibility Score:</td>
                        <td>' . ($report['report_credibility_score'] ?? 'N/A') . '/100</span></td>
                    </tr>
                    <tr>
                        <td>🆔 Certificate ID:</td>
                        <td>' . uniqid('CERT-') . date('Ymd') . '</td>
                    </tr>
                </table>
                
                <!-- Notice Box -->
                <div class="notice-box">
                    <strong>⚠ WHISTLEBLOWER PROTECTION NOTICE</strong>
                    <p>This certificate serves as legal proof of your report submission under the Nigerian Whistleblower Protection Act 2011. Your identity remains completely anonymous and protected by law. This document does not contain the content of your report and is safe to retain as evidence of your civic action.</p>
                </div>
            </div>
            
            <!-- Signature and Seal Section -->
            <div class="signature-seal">
                <!-- IGP Signature -->
                <div class="signature-box">
                    ' . $signatureHtml . '
                    <div class="signature-name">Dr. Kayode A. Egbetokun, NPM</div>
                    <div class="signature-title">Inspector General of Police</div>
                    <div style="font-size: 10px; margin-top: 5px;">Nigeria Police Force</div>
                </div>
                
                <!-- Integrity Commission Seal -->
                <div class="seal-box">
                    <div class="seal">
                        ' . $sealHtml . '
                    </div>
                    <div class="seal-text">INTEGRITY & TRANSPARENCY<br>COMMISSION SEAL</div>
                    <div style="font-size: 8px; margin-top: 5px;">AES-256 SECURED</div>
                </div>
            </div>
            
            <!-- Additional Seal Info -->
            <div style="text-align: center; margin-top: 10px;">
                <div class="security-badge">🔒 AES-256 Military Grade Encryption</div>
                <div class="security-badge">⚡ SSL Secure Transmission</div>
                <div class="security-badge">✓ ICPC Compliant</div>
            </div>
            
            <!-- Footer -->
            <div class="footer">
                <p>Protected under the Nigerian Whistleblower Protection Act 2011 | Section 3(1) - Anonymity Guarantee</p>
                <p>This is a computer-generated official document. No handwritten signature required.</p>
                <p>Verify authenticity at: <a href="' . BASE_URL . '/track.php">' . BASE_URL . '/track.php</a> | Reference ID: ' . htmlspecialchars($reportId) . '</p>
                <p>© ' . date('Y') . ' Nigeria Police Force - Integrity & Transparency Commission | All Rights Reserved</p>
                <p style="margin-top: 10px;">Document generated on ' . date('F d, Y \a\t h:i:s A') . '</p>
            </div>
        </div>
    </div>
</body>
</html>';

// Output as HTML (browser can print to PDF)
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="Whistleblower_Certificate_' . $reportId . '.html"');
echo $html;
exit;
?>