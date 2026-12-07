<?php
// test_upload.php - Run this to test file upload
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';

echo "<h2>File Upload Test</h2>";

// Display current settings
echo "<h3>Configuration:</h3>";
echo "<p>UPLOAD_DIR: " . UPLOAD_DIR . "</p>";
echo "<p>Real path: " . realpath(UPLOAD_DIR) . "</p>";

// Check if uploads directory exists
if (is_dir(UPLOAD_DIR)) {
    echo "<p style='color:green'>✓ Uploads directory exists</p>";
} else {
    echo "<p style='color:red'>✗ Uploads directory does NOT exist</p>";
    echo "<p>Creating directory...</p>";
    mkdir(UPLOAD_DIR, 0755, true);
    if (is_dir(UPLOAD_DIR)) {
        echo "<p style='color:green'>✓ Uploads directory created successfully</p>";
    } else {
        echo "<p style='color:red'>✗ Failed to create uploads directory</p>";
    }
}

// Check if directory is writable
if (is_writable(UPLOAD_DIR)) {
    echo "<p style='color:green'>✓ Uploads directory is writable</p>";
} else {
    echo "<p style='color:red'>✗ Uploads directory is NOT writable</p>";
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    echo "<h3>Upload Result:</h3>";
    echo "<pre>";
    print_r($_FILES['test_file']);
    echo "</pre>";
    
    $file = $_FILES['test_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $filename = time() . '_' . basename($file['name']);
        $destination = UPLOAD_DIR . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            echo "<p style='color:green'>✓ File uploaded successfully to: " . $destination . "</p>";
            echo "<p>Filename: " . $filename . "</p>";
        } else {
            echo "<p style='color:red'>✗ Failed to move uploaded file</p>";
            echo "<p>Check permissions on: " . UPLOAD_DIR . "</p>";
        }
    } else {
        echo "<p style='color:red'>✗ Upload error code: " . $file['error'] . "</p>";
    }
}
?>

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="test_file" required>
    <button type="submit">Test Upload</button>
</form>