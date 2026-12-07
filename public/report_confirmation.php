<?php
require_once __DIR__ . '/../config/config.php';

// Start session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Check if we have a new report ID
if (!isset($_SESSION['new_report_id'])) {
    header('Location: index.php');
    exit;
}

$reportId = $_SESSION['new_report_id'];

// Get report details (just basic info, not decrypted content)
$reportModel = new Report();
$report = $reportModel->getByReportId($reportId);

// Clear session variable
unset($_SESSION['new_report_id']);

$pageTitle = 'Report Submitted Successfully';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Anti-Corruption Reporting System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f4f4f4;
        }
        
        .header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 3rem 0;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        
        .success-box {
            background: white;
            padding: 3rem;
            margin: 2rem 0;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .success-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
        }
        
        .report-id-box {
            background: #f8f9fa;
            border: 2px solid #28a745;
            padding: 2rem;
            margin: 2rem 0;
            border-radius: 8px;
        }
        
        .report-id-box h2 {
            color: #28a745;
            margin-bottom: 1rem;
        }
        
        .report-id {
            font-size: 2rem;
            font-weight: bold;
            color: #1e3c72;
            font-family: 'Courier New', monospace;
            padding: 1rem;
            background: white;
            border-radius: 4px;
            letter-spacing: 2px;
        }
        
        .important-notice {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 4px;
        }
        
        .important-notice h3 {
            color: #856404;
            margin-bottom: 1rem;
        }
        
        .important-notice ul {
            margin-left: 1.5rem;
            color: #856404;
        }
        
        .important-notice li {
            margin-bottom: 0.5rem;
        }
        
        .credibility-score {
            background: #e7f3ff;
            border-left: 4px solid #0066cc;
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 4px;
        }
        
        .credibility-score h3 {
            color: #0066cc;
            margin-bottom: 1rem;
        }
        
        .score-display {
            font-size: 3rem;
            font-weight: bold;
            color: #0066cc;
            margin: 1rem 0;
        }
        
        .score-breakdown {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .score-item {
            background: white;
            padding: 1rem;
            border-radius: 4px;
            text-align: center;
        }
        
        .score-item-label {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .score-item-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #0066cc;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 2rem;
        }
        
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #1e3c72;
        }
        
        .btn-primary:hover {
            background: #2a5298;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #20c997;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .timeline-info {
            background: white;
            padding: 2rem;
            margin: 2rem 0;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .timeline-info h3 {
            color: #1e3c72;
            margin-bottom: 1.5rem;
        }
        
        .timeline-step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding-left: 2rem;
            position: relative;
        }
        
        .timeline-step::before {
            content: '';
            position: absolute;
            left: 0;
            top: 8px;
            width: 12px;
            height: 12px;
            background: #28a745;
            border-radius: 50%;
        }
        
        .timeline-step h4 {
            color: #1e3c72;
            margin-bottom: 0.25rem;
        }
        
        .timeline-step p {
            color: #666;
            font-size: 0.95rem;
        }
        
        @media print {
            .action-buttons, .timeline-info { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>✓ Report Submitted Successfully</h1>
        <p>Your corruption report has been received and logged securely.</p>
    </div>
    
    <div class="container">
        <div class="success-box">
            <div class="success-icon">✅</div>
            
            <div class="report-id-box">
                <h2>Your Report ID</h2>
                <div class="report-id"><?php echo htmlspecialchars($reportId); ?></div>
                <p style="margin-top: 1rem; color: #666;">
                    <strong>Save this ID!</strong> You will need it to track your report.
                </p>
            </div>
            
            <div class="important-notice">
                <h3>⚠️ IMPORTANT: Please Read</h3>
                <ul style="text-align: left;">
                    <li><strong>Write down your Report ID immediately.</strong> We cannot recover it if you lose it.</li>
                    <li>Your identity is completely anonymous. We did not log your IP address or any identifying information.</li>
                    <li>This case will never be deleted. It remains auditable for 10 years minimum.</li>
                    <li>Track your report status anytime using the Report ID at: 
                        <a href="track.php" style="color: #0066cc; font-weight: bold;">track.php</a>
                    </li>
                </ul>
            </div>
            
            <div class="credibility-score">
                <h3>📊 Your Report's Credibility Score</h3>
                <div class="score-display"><?php echo $report['report_credibility_score']; ?>/100</div>
                <p>This score is calculated automatically based on the evidence, detail, and consistency of your report.</p>
                
                <div class="score-breakdown">
                    <div class="score-item">
                        <div class="score-item-label">Evidence Quality</div>
                        <div class="score-item-value"><?php echo $report['evidence_score']; ?></div>
                    </div>
                    <div class="score-item">
                        <div class="score-item-label">Consistency</div>
                        <div class="score-item-value"><?php echo $report['consistency_score']; ?></div>
                    </div>
                    <div class="score-item">
                        <div class="score-item-label">Corroboration</div>
                        <div class="score-item-value"><?php echo $report['corroboration_score']; ?></div>
                    </div>
                    <div class="score-item">
                        <div class="score-item-label">Detail Level</div>
                        <div class="score-item-value"><?php echo $report['detail_score']; ?></div>
                    </div>
                </div>
            </div>
            
            <div class="action-buttons">
                <a href="track.php" class="btn btn-primary">Track This Report</a>
                <a href="download_certificate.php?report_id=<?php echo urlencode($reportId); ?>" 
                   class="btn btn-success">Download Whistleblower Certificate</a>
                <a href="index.php" class="btn btn-secondary">Submit Another Report</a>
            </div>
        </div>
        
        <div class="timeline-info">
            <h3>What Happens Next? (Expected Timeline)</h3>
            
            <div class="timeline-step">
                <div>
                    <h4>Stage 1: Agency Acknowledgement (Within 48 Hours)</h4>
                    <p>The relevant agency must acknowledge receipt of your report. If they fail to do so, 
                       a warning is automatically sent to the agency head.</p>
                </div>
            </div>
            
            <div class="timeline-step">
                <div>
                    <h4>Stage 2: Interim Investigation (Within 14 Days)</h4>
                    <p>The agency submits preliminary findings of their investigation. Delays result in a public "Delayed" flag 
                       on the tracking page.</p>
                </div>
            </div>
            
            <div class="timeline-step">
                <div>
                    <h4>Stage 3: Final Disposition (Within 30 Days)</h4>
                    <p>The agency must submit their final action taken with supporting evidence. Failure to comply results in 
                       automatic escalation to the Anti-Corruption Commission.</p>
                </div>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 3rem; padding: 2rem; background: white; border-radius: 8px;">
            <h3 style="color: #1e3c72; margin-bottom: 1rem;">Case Lifetime Guarantee</h3>
            <p style="font-size: 1.1rem; line-height: 1.8;">
                <strong>This case will never be deleted.</strong> Even if closed, it remains auditable. 
                Your Report ID remains retrievable for 10 years. This is your permanent record that you reported corruption.
            </p>
        </div>
    </div>
</body>
</html>
