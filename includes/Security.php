<?php
/**
 * Security Class - Encryption, CSRF, Validation, File Upload
 */

require_once __DIR__ . '/../config/config.php';

class Security {
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public static function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Encrypt data using AES-256-CBC
     */
    public static function encrypt($data) {
        try {
            $key = base64_decode(ENCRYPTION_KEY);
            $iv = random_bytes(16);
            $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
            return base64_encode($iv . $encrypted);
        } catch (Exception $e) {
            error_log("Encryption error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Decrypt sensitive data
     */
    public static function decrypt($data) {
        try {
            $key = base64_decode(ENCRYPTION_KEY);
            $decoded = base64_decode($data);
            
            if ($decoded === false || strlen($decoded) < 16) {
                return '[Invalid encrypted data]';
            }
            
            $iv = substr($decoded, 0, 16);
            $encrypted = substr($decoded, 16);
            $result = openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
            
            return $result !== false ? $result : '[Decryption failed]';
            
        } catch (Exception $e) {
            error_log("Decryption error: " . $e->getMessage());
            return '[Decryption error]';
        }
    }
    
    /**
     * Sanitize input
     */
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Generate unique Report ID
     */
    public static function generateReportID() {
        $prefix = 'RPT';
        $random = strtoupper(bin2hex(random_bytes(6)));
        return $prefix . '-' . substr($random, 0, 4) . '-' . substr($random, 4, 4) . '-' . substr($random, 8, 4);
    }
    
    /**
     * Validate file upload
     */
    public static function validateFile($file) {
        // Check if file was uploaded
        if ($file['error'] !== UPLOAD_ERR_OK) {
            if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                return ['valid' => true, 'errors' => []];
            }
            return ['valid' => false, 'errors' => ['File upload failed with error code: ' . $file['error']]];
        }
        
        $errors = [];
        
        // Check file size
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'File size exceeds ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB limit';
        }
        
        // Check file extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS)) {
            $errors[] = 'Invalid file type. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS);
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime, ALLOWED_MIME_TYPES)) {
            $errors[] = 'Invalid file format';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
    
    /**
     * Upload file securely - FIXED VERSION
     */
    public static function uploadFile($file, $prefix = 'file') {
        // Check if file was uploaded (no file is OK)
        if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['success' => true, 'path' => null];
        }
        
        // Validate file
        $validation = self::validateFile($file);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // Get uploads directory - ensure correct path
        $uploadDir = rtrim(UPLOAD_DIR, '/') . '/';
        
        // Create uploads directory if not exists
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                error_log("Failed to create uploads directory: " . $uploadDir);
                return ['success' => false, 'errors' => ['Failed to create uploads directory']];
            }
        }
        
        // Check if directory is writable
        if (!is_writable($uploadDir)) {
            error_log("Uploads directory is not writable: " . $uploadDir);
            return ['success' => false, 'errors' => ['Upload directory is not writable']];
        }
        
        // Generate unique filename
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $newFilename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $fileExt;
        $uploadPath = $uploadDir . $newFilename;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            error_log("File uploaded successfully: " . $newFilename);
            return ['success' => true, 'path' => $newFilename];
        }
        
        error_log("Failed to move uploaded file. Temp: " . $file['tmp_name'] . " -> Target: " . $uploadPath);
        return ['success' => false, 'errors' => ['Failed to save uploaded file']];
    }
    
    /**
     * Rate limiting
     */
    public static function checkRateLimit($action, $limit, $hours = 24) {
        $key = 'rate_limit_' . $action . '_' . session_id();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 1, 'start' => time()];
            return true;
        }
        
        $data = $_SESSION[$key];
        
        if (time() - $data['start'] > ($hours * 3600)) {
            $_SESSION[$key] = ['count' => 1, 'start' => time()];
            return true;
        }
        
        if ($data['count'] >= $limit) {
            return false;
        }
        
        $_SESSION[$key]['count']++;
        return true;
    }
    
    /**
     * Hash password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}
?>