<?php
/**
 * Secure File Download Handler
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Unauthorized. Please login to download files.');
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/Security.php';

$fileName = $_GET['file'] ?? '';
$reportId = $_GET['report'] ?? '';

if (empty($fileName) || empty($reportId)) {
    die('Invalid request. Missing file or report ID.');
}

// Clean the filename (prevent directory traversal)
$fileName = basename($fileName);
$filePath = UPLOAD_DIR . $fileName;

if (!file_exists($filePath)) {
    die('File not found. Path: ' . $filePath);
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? 'staff';

// Verify user has access to this report
if ($userRole === 'admin') {
    // Admin can access any report
    $report = $db->fetchOne("SELECT report_id FROM reports WHERE report_id = ?", [$reportId]);
} else {
    // Staff can only access reports assigned to them
    $report = $db->fetchOne("SELECT report_id FROM reports WHERE report_id = ? AND assigned_to = ?", [$reportId, $userId]);
}

if (!$report) {
    die('Access denied. You do not have permission to download this file.');
}

// Get file extension and set appropriate content type
$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$contentTypes = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'txt' => 'text/plain',
];

$contentType = $contentTypes[$ext] ?? 'application/octet-stream';

// Serve the file
header('Content-Type: ' . $contentType);
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

readfile($filePath);
exit;
?>