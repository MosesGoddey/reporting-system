<?php
require_once __DIR__ . '/../config/config.php';

// Start session
session_start();

// Require login
User::requireLogin();

$userModel = new User();
$reportModel = new Report();

// Get dashboard statistics
$stats = $reportModel->getDashboardStats();

// Get recent reports
$recentReports = $reportModel->getAll(['limit' => 10]);

// Get enforcement alerts
$db = Database::getInstance();
$overdueReports = $db->fetchAll(
    "SELECT report_id, category, location, submitted_at, enforcement_escalation_level 
     FROM reports 
     WHERE (agency_acknowledged_at IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 48 HOUR))
     OR (agency_interim_finding IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 14 DAY))
     OR (agency_final_disposition IS NULL AND submitted_at < DATE_SUB(NOW(), INTERVAL 30 DAY))
     AND status NOT IN ('Closed', 'Escalated')
     ORDER BY submitted_at ASC
     LIMIT 20"
);

// Get active pattern alerts
$patternAlerts = $db->fetchAll(
    "SELECT * FROM pattern_alerts WHERE status = 'active' ORDER BY severity DESC, created_at DESC LIMIT 10"
);

$pageTitle = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin Portal</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f4f4; }
        
        .header { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white; padding: 1rem 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .header .container { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 1.5rem; }
        .header .user-info { display: flex; gap: 2rem; align-items: center; }
        .header .user-info span { font-size: 0.95rem; }
        .header .user-info a { color: white; text-decoration: none; font-weight: 600; }
        
        .nav { background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 2rem; }
        .nav .container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        .nav ul { list-style: none; display: flex; gap: 2rem; }
        .nav li a { display: block; padding: 1rem 0; color: #333; text-decoration: none; font-weight: 600; border-bottom: 3px solid transparent; transition: all 0.3s; }
        .nav li a:hover, .nav li a.active { color: #1e3c72; border-bottom-color: #1e3c72; }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 4px solid #1e3c72; }
        .stat-card h3 { font-size: 0.9rem; color: #666; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .value { font-size: 2.5rem; font-weight: bold; color: #1e3c72; }
        .stat-card.warning { border-left-color: #ffc107; }
        .stat-card.warning .value { color: #ffc107; }
        .stat-card.danger { border-left-color: #dc3545; }
        .stat-card.danger .value { color: #dc3545; }
        .stat-card.success { border-left-color: #28a745; }
        .stat-card.success .value { color: #28a745; }
        
        .section { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 2rem; }
        .section h2 { color: #1e3c72; margin-bottom: 1.5rem; font-size: 1.5rem; }
        
        table { width: 100%; border-collapse: collapse; }
        table th { background: #f8f9fa; padding: 1rem; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #dee2e6; }
        table td { padding: 1rem; border-bottom: 1px solid #dee2e6; }
        table tr:hover { background: #f8f9fa; }
        
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.85rem; font-weight: 600; }
        .badge-pending { background: #ffc107; color: #333; }
        .badge-review { background: #17a2b8; color: white; }
        .badge-escalated { background: #dc3545; color: white; }
        .badge-closed { background: #28a745; color: white; }
        
        .severity-critical { color: #dc3545; font-weight: bold; }
        .severity-high { color: #fd7e14; font-weight: bold; }
        .severity-medium { color: #ffc107; font-weight: bold; }
        .severity-low { color: #6c757d; }
        
        .btn { display: inline-block; padding: 0.5rem 1rem; background: #1e3c72; color: white; text-decoration: none; border-radius: 4px; font-weight: 600; transition: background 0.3s; }
        .btn:hover { background: #2a5298; }
        .btn-sm { padding: 0.25rem 0.75rem; font-size: 0.85rem; }
        
        .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .alert-warning { background: #fff3cd; border-left: 4px solid #ffc107; color: #856404; }
        .alert-danger { background: #f8d7da; border-left: 4px solid #dc3545; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🛡️ Anti-Corruption Admin Portal</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="nav">
        <div class="container">
            <ul>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="reports.php">All Reports</a></li>
                <li><a href="patterns.php">Pattern Alerts</a></li>
                <?php if (User::hasRole('admin')): ?>
                    <li><a href="users.php">User Management</a></li>
                    <li><a href="settings.php">System Settings</a></li>
                <?php endif; ?>
                <li><a href="../public/index.php" target="_blank">Public Portal →</a></li>
            </ul>
        </div>
    </div>
    
    <div class="container">
        <?php if (count($overdueReports) > 0): ?>
        <div class="alert alert-danger">
            <strong>⚠️ Enforcement Alert:</strong> <?php echo count($overdueReports); ?> report(s) have missed SLA deadlines and require immediate attention.
        </div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Reports</h3>
                <div class="value"><?php echo number_format($stats['total_reports']); ?></div>
            </div>
            
            <div class="stat-card warning">
                <h3>Pending Review</h3>
                <div class="value"><?php echo number_format($stats['pending']); ?></div>
            </div>
            
            <div class="stat-card danger">
                <h3>Escalated</h3>
                <div class="value"><?php echo number_format($stats['escalated']); ?></div>
            </div>
            
            <div class="stat-card success">
                <h3>Avg Report Credibility</h3>
                <div class="value"><?php echo $stats['avg_report_credibility']; ?>/100</div>
            </div>
        </div>
        
        <?php if (count($overdueReports) > 0): ?>
        <div class="section">
            <h2>🚨 SLA Violations - Require Immediate Action</h2>
            <table>
                <thead>
                    <tr>
                        <th>Report ID</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Submitted</th>
                        <th>Days Overdue</th>
                        <th>Escalation Level</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($overdueReports as $report): 
                        $daysOverdue = floor((time() - strtotime($report['submitted_at'])) / 86400);
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($report['report_id']); ?></strong></td>
                        <td><?php echo str_replace('_', ' ', $report['category']); ?></td>
                        <td><?php echo htmlspecialchars($report['location']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                        <td><span class="severity-critical"><?php echo $daysOverdue; ?> days</span></td>
                        <td><?php echo str_replace('_', ' ', $report['enforcement_escalation_level']); ?></td>
                        <td><a href="report_detail.php?id=<?php echo urlencode($report['report_id']); ?>" class="btn btn-sm">Review</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <?php if (count($patternAlerts) > 0): ?>
        <div class="section">
            <h2>🔍 Active Pattern Alerts</h2>
            <table>
                <thead>
                    <tr>
                        <th>Pattern Type</th>
                        <th>Entity</th>
                        <th>Report Count</th>
                        <th>Severity</th>
                        <th>First/Last Report</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patternAlerts as $alert): ?>
                    <tr>
                        <td><strong><?php echo str_replace('_', ' ', ucwords($alert['pattern_type'])); ?></strong></td>
                        <td><?php echo htmlspecialchars($alert['entity_name']); ?></td>
                        <td><?php echo $alert['report_count']; ?></td>
                        <td><span class="severity-<?php echo $alert['severity']; ?>"><?php echo ucfirst($alert['severity']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($alert['first_report_date'])); ?> - <?php echo date('M d, Y', strtotime($alert['last_report_date'])); ?></td>
                        <td><a href="pattern_detail.php?id=<?php echo $alert['id']; ?>" class="btn btn-sm">Investigate</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>📋 Recent Reports</h2>
            <table>
                <thead>
                    <tr>
                        <th>Report ID</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Credibility</th>
                        <th>Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReports as $report): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($report['report_id']); ?></strong></td>
                        <td><?php echo str_replace('_', ' ', $report['category']); ?></td>
                        <td><span class="badge badge-<?php echo strtolower(explode('_', $report['status'])[0]); ?>"><?php echo str_replace('_', ' ', $report['status']); ?></span></td>
                        <td><?php echo $report['report_credibility_score']; ?>/100</td>
                        <td><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                        <td><a href="report_detail.php?id=<?php echo urlencode($report['report_id']); ?>" class="btn btn-sm">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
