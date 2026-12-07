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

$report = null;
$error = null;
$reportId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token';
    } else {
        $reportId = Security::sanitizeInput($_POST['report_id']);
        
        if (empty($reportId)) {
            $error = 'Please enter a Report ID';
        } else {
            $reportModel = new Report();
            $report = $reportModel->getByReportId($reportId);
            
            if (!$report) {
                $error = 'Report not found. Please check your Report ID.';
            }
        }
    }
}

$pageTitle = 'Track Your Report';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Anti-Corruption Reporting System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; background: #f4f4f4; }
        .header { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white; padding: 2rem 0; text-align: center; }
        .header h1 { font-size: 2.5rem; margin-bottom: 0.5rem; }
        .container { max-width: 1000px; margin: 2rem auto; padding: 0 20px; }
        .search-box { background: white; padding: 2rem; margin: 2rem 0; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.5rem; }
        .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        .btn { padding: 1rem 2rem; background: #1e3c72; color: white; border: none; border-radius: 4px; font-size: 1.1rem; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #2a5298; }
        .error-box { background: #f8d7da; border-left: 4px solid #dc3545; padding: 1.5rem; margin: 2rem 0; border-radius: 4px; color: #721c24; }
        .report-details { background: white; padding: 2rem; margin: 2rem 0; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .status-badge { display: inline-block; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600; font-size: 0.9rem; }
        .status-Pending { background: #ffc107; color: #333; }
        .status-Under_Review { background: #17a2b8; color: white; }
        .status-Investigation { background: #007bff; color: white; }
        .status-Awaiting_Agency_Response { background: #6f42c1; color: white; }
        .status-Overdue_Interim { background: #fd7e14; color: white; }
        .status-Closed { background: #28a745; color: white; }
        .status-Escalated { background: #dc3545; color: white; }
        .traffic-light { font-size: 3rem; text-align: center; margin: 1rem 0; }
        .sla-indicator { background: #f8f9fa; padding: 1.5rem; margin: 1.5rem 0; border-radius: 8px; border-left: 4px solid #ddd; }
        .timeline { margin: 2rem 0; }
        .timeline-item { padding: 1rem; margin-bottom: 1rem; background: #f8f9fa; border-left: 4px solid #1e3c72; border-radius: 4px; }
        .timeline-item h4 { color: #1e3c72; margin-bottom: 0.5rem; }
        .timeline-item .meta { font-size: 0.9rem; color: #666; }
        .score-box { background: #e7f3ff; padding: 1.5rem; border-radius: 8px; margin: 1.5rem 0; text-align: center; }
        .score-value { font-size: 3rem; font-weight: bold; color: #0066cc; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin: 1.5rem 0; }
        .info-item { background: #f8f9fa; padding: 1rem; border-radius: 4px; }
        .info-label { font-size: 0.9rem; color: #666; margin-bottom: 0.25rem; }
        .info-value { font-weight: 600; color: #333; }
        .escalate-button { background: #dc3545; color: white; padding: 1rem 2rem; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; margin-top: 1rem; }
        .escalate-button:hover { background: #c82333; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔍 Track Your Report</h1>
        <p>Enter your Report ID to check the status of your corruption report</p>
    </div>
    
    <div class="container">
        <div class="search-box">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="report_id">Report ID</label>
                    <input type="text" name="report_id" id="report_id" 
                           placeholder="e.g., RPT-A1B2C3D4E5F6" 
                           value="<?php echo htmlspecialchars($reportId ?? ''); ?>" required>
                </div>
                
                <button type="submit" class="btn">Track Report</button>
            </form>
        </div>
        
        <?php if ($error): ?>
            <div class="error-box">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($report): ?>
            <div class="report-details">
                <h2>Report: <?php echo htmlspecialchars($report['report_id']); ?></h2>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $report['status']; ?>">
                                <?php echo str_replace('_', ' ', $report['status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Category</div>
                        <div class="info-value"><?php echo str_replace('_', ' ', $report['category']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Location</div>
                        <div class="info-value"><?php echo htmlspecialchars($report['location']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Submitted</div>
                        <div class="info-value"><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></div>
                    </div>
                </div>
                
                <?php
                // Calculate SLA status
                $submittedTime = strtotime($report['submitted_at']);
                $hoursElapsed = (time() - $submittedTime) / 3600;
                $daysElapsed = $hoursElapsed / 24;
                
                // Traffic light logic
                $trafficLight = '🟢'; // GREEN by default
                $slaStatus = 'Agency has responded within all service level agreements.';
                
                if (!$report['agency_acknowledged_at'] && $hoursElapsed > SLA_ACKNOWLEDGEMENT_HOURS) {
                    $trafficLight = '🔴';
                    $slaStatus = 'OVERDUE: Agency has not acknowledged report within 48 hours.';
                } elseif ($report['agency_acknowledged_at'] && !$report['agency_interim_finding'] && $daysElapsed > SLA_INTERIM_DAYS) {
                    $trafficLight = '🟡';
                    $slaStatus = 'DELAYED: Interim findings overdue (14-day deadline passed).';
                } elseif ($report['agency_acknowledged_at'] && !$report['agency_final_disposition'] && $daysElapsed > SLA_FINAL_DAYS) {
                    $trafficLight = '🔴';
                    $slaStatus = 'OVERDUE: Final disposition not submitted within 30 days. May be escalated.';
                }
                
                if ($report['enforcement_escalation_level'] === 'Escalated') {
                    $trafficLight = '🔴';
                    $slaStatus = 'ESCALATED: Report has been escalated to external oversight body.';
                }
                ?>
                
                <div class="sla-indicator">
                    <div class="traffic-light"><?php echo $trafficLight; ?></div>
                    <p style="text-align: center; font-weight: 600; font-size: 1.1rem;">
                        <?php echo $slaStatus; ?>
                    </p>
                </div>
                
                <div class="score-box">
                    <h3 style="color: #0066cc; margin-bottom: 1rem;">Report Credibility Score</h3>
                    <div class="score-value"><?php echo $report['report_credibility_score']; ?>/100</div>
                    <?php if ($report['agency_action_credibility']): ?>
                        <hr style="margin: 1.5rem 0; border: none; border-top: 1px solid #ddd;">
                        <h3 style="color: #0066cc; margin-bottom: 1rem;">Agency Action Credibility</h3>
                        <div class="score-value"><?php echo $report['agency_action_credibility']; ?>/100</div>
                    <?php endif; ?>
                </div>
                
                <?php
                // Get timeline
                $timeline = $reportModel->getTimeline($report['report_id']);
                if ($timeline):
                ?>
                <div class="timeline">
                    <h3 style="margin-bottom: 1rem; color: #1e3c72;">Report Timeline</h3>
                    <?php foreach ($timeline as $item): ?>
                        <div class="timeline-item">
                            <h4><?php echo str_replace('_', ' ', $item['status']); ?></h4>
                            <?php if ($item['note']): ?>
                                <p><?php echo htmlspecialchars($item['note']); ?></p>
                            <?php endif; ?>
                            <div class="meta">
                                <?php echo date('M d, Y H:i', strtotime($item['created_at'])); ?> 
                                <?php if ($item['created_by']): ?>
                                    by <?php echo htmlspecialchars($item['created_by']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <?php
                // Show escalation option if overdue or already escalated
                $canEscalate = (
                    ($report['enforcement_escalation_level'] === 'Escalated') ||
                    ($daysElapsed > 30 && !$report['agency_final_disposition'])
                );
                
                if ($canEscalate):
                ?>
                <div style="margin-top: 2rem; padding: 1.5rem; background: #fff3cd; border-radius: 8px;">
                    <h3 style="color: #856404; margin-bottom: 1rem;">📢 Escalate to Independent Oversight</h3>
                    <p style="color: #856404; margin-bottom: 1rem;">
                        This report is eligible for escalation. You can download a secure PDF package containing all report details
                        (encrypted with your Report ID as password) to forward to:
                    </p>
                    <ul style="margin-left: 1.5rem; color: #856404; margin-bottom: 1rem;">
                        <li>Independent Corrupt Practices Commission (ICPC)</li>
                        <li>Economic and Financial Crimes Commission (EFCC)</li>
                        <li>Media Organizations</li>
                        <li>Civil Society Organizations</li>
                    </ul>
                    <form action="generate_escalation_pdf.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <input type="hidden" name="report_id" value="<?php echo htmlspecialchars($report['report_id']); ?>">
                        <button type="submit" class="escalate-button">Download Escalation Package</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin: 3rem 0; padding: 2rem; background: white; border-radius: 8px;">
            <h3 style="color: #1e3c72; margin-bottom: 1rem;">Case Lifetime Guarantee</h3>
            <p style="font-size: 1.05rem;">
                This case will never be deleted. Even if closed, it remains auditable.
                Report ID remains retrievable for 10 years.
            </p>
        </div>
    </div>

    <footer style="background: #1e3c72; color: white; text-align: center; padding: 2rem 0; margin-top: 2rem;">
        <p>&copy; <?php echo date('Y'); ?> Anti-Corruption Reporting System, Nigeria.</p>
        <p style="margin-top: 0.5rem; font-size: 0.9rem;">
            <a href="index.php" style="color: #ffc107; text-decoration: none;">Report Corruption</a> |
            <a href="public_dashboard.php" style="color: #ffc107; text-decoration: none;">Public Dashboard</a> |
            <a href="legal_protection.php" style="color: #ffc107; text-decoration: none;">Whistleblower Rights</a> |
            <a href="about.php" style="color: #ffc107; text-decoration: none;">About System</a>
        </p>
    </footer>
</body>
</html>
