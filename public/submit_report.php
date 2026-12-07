<?php
require_once __DIR__ . '/../config/config.php';

// Start session securely
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        // Rate limiting check
        if (!Security::checkRateLimit('submit_report', MAX_REPORTS_PER_DAY, 24)) {
            throw new Exception('You have reached the daily report submission limit. Please try again tomorrow.');
        }
        
        // Validate required fields
        $required = ['category', 'agency_offender', 'location', 'description'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields: " . ucfirst(str_replace('_', ' ', $field)));
            }
        }
        
        // Sanitize inputs
        $category = Security::sanitizeInput($_POST['category']);
        $agencyOffender = Security::sanitizeInput($_POST['agency_offender']);
        $location = Security::sanitizeInput($_POST['location']);
        $description = Security::sanitizeInput($_POST['description']);
        
        // Validate category
        $validCategories = [
            'Bribery', 'Embezzlement', 'Procurement_Fraud', 'Extortion',
            'Nepotism', 'Healthcare_Corruption', 'Education_Corruption',
            'Land_Grabbing', 'Police_Misconduct', 'Other'
        ];
        
        if (!in_array($category, $validCategories)) {
            throw new Exception('Invalid category selected.');
        }
        
        // Minimum description length
        if (strlen($description) < 50) {
            throw new Exception('Description must be at least 50 characters long.');
        }
        
        // Handle file upload
        $evidencePath = null;
        if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Generate temporary report ID for file naming
            $tempReportId = Security::generateReportID();
            
            $uploadResult = Security::uploadFile($_FILES['evidence'], $tempReportId);
            
            if (!$uploadResult['success']) {
                throw new Exception('File upload failed: ' . implode(', ', $uploadResult['errors']));
            }
            
            $evidencePath = $uploadResult['path'];
        }
        
        // Create report
        $reportModel = new Report();
        
        $reportData = [
            'category' => $category,
            'agency_offender' => $agencyOffender,
            'location' => $location,
            'description' => $description,
            'evidence_file' => $_FILES['evidence'] ?? null,
            'evidence_path' => $evidencePath
        ];
        
        $reportId = $reportModel->create($reportData);
        
        // Success - redirect to confirmation page
        $_SESSION['new_report_id'] = $reportId;
        header('Location: report_confirmation.php');
        exit;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// If we get here, there was an error
$pageTitle = 'Report Submission Error';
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
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 2rem 0;
            text-align: center;
        }
        
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        
        .error-box {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 4px;
        }
        
        .error-box h2 {
            color: #721c24;
            margin-bottom: 1rem;
        }
        
        .error-box p {
            color: #721c24;
            font-size: 1.05rem;
        }
        
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: #1e3c72;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
            margin-top: 1rem;
        }
        
        .btn:hover {
            background: #2a5298;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Report Submission Error</h1>
    </div>
    
    <div class="container">
        <div class="error-box">
            <h2>⚠️ Submission Failed</h2>
            <p><?php echo htmlspecialchars($error ?? 'An unknown error occurred.'); ?></p>
            <a href="index.php" class="btn">← Go Back to Form</a>
        </div>
    </div>
</body>
</html>
