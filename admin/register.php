<?php
/**
 * Staff/Admin Registration Page - Self Registration
 * Allows new staff and admin users to register themselves
 */

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// CORRECTED PATHS - Note the leading slash after __DIR__
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/User.php';

// Start session for registration
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$error = null;
$success = null;

// Check if registration is enabled
$registrationEnabled = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$registrationEnabled) {
            throw new Exception('New registrations are temporarily disabled. Please contact the system administrator.');
        }
        
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh the page and try again.');
        }
        
        // Validate inputs
        $username = sanitize($_POST['username']);
        $fullName = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone'] ?? '');
        $badgeNumber = sanitize($_POST['badge_number'] ?? '');
        $division = sanitize($_POST['division'] ?? '');
        $rank = sanitize($_POST['rank'] ?? '');
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        $role = sanitize($_POST['role']);
        
        // Validation
        if (empty($username) || empty($fullName) || empty($password) || empty($email)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        if (strlen($username) < 3) {
            throw new Exception('Username must be at least 3 characters.');
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            throw new Exception('Username can only contain letters, numbers, and underscores.');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        
        if (!empty($phone) && !preg_match('/^[0-9]{10,15}$/', $phone)) {
            throw new Exception('Phone number must be 10-15 digits.');
        }
        
        if (strlen($password) < 8) {
            throw new Exception('Password must be at least 8 characters.');
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            throw new Exception('Password must contain at least one uppercase letter.');
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            throw new Exception('Password must contain at least one number.');
        }
        
        if ($password !== $confirmPassword) {
            throw new Exception('Passwords do not match.');
        }
        
        if (!in_array($role, ['staff', 'admin'])) {
            throw new Exception('Invalid role selected.');
        }
        
        // Create user
        $user = new User();
        $result = $user->create([
            'username' => $username,
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'badge_number' => $badgeNumber,
            'division' => $division,
            'rank' => $rank,
            'password' => $password,
            'role' => $role,
            'is_active' => true
        ]);
        
        if (!$result['success']) {
            throw new Exception($result['message']);
        }
        
        // Log registration
        if (function_exists('logAudit')) {
            logAudit("New user registration: {$username} ({$role})");
        }
        
        $success = "Registration successful! You can now login with your credentials.";
        
        // Clear form after successful registration
        $_POST = [];
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Register | NPF Integrity Commission';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($pageTitle); ?></title>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Material Icons -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #0a2647 0%, #144272 100%);
    min-height: 100vh;
    padding: 40px 20px;
}

:root {
    --npf-blue: #0a2647;
    --npf-blue-light: #144272;
    --npf-blue-dark: #051a33;
    --npf-gold: #f59e0b;
    --npf-gold-light: #fbbf24;
    --npf-green: #059669;
    --npf-red: #dc2626;
    --white: #ffffff;
    --gray-50: #f9fafb;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --gray-600: #4b5563;
    --gray-700: #374151;
}

.register-container {
    max-width: 700px;
    margin: 0 auto;
}

.register-card {
    background: var(--white);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
}

.register-header {
    background: linear-gradient(135deg, var(--npf-blue), var(--npf-blue-light));
    padding: 32px;
    text-align: center;
    color: white;
}

.register-icon {
    width: 70px;
    height: 70px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
}

.register-icon .material-symbols-outlined {
    font-size: 36px;
    color: var(--npf-gold);
}

.register-header h1 {
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 8px;
}

.register-header p {
    font-size: 14px;
    opacity: 0.9;
}

.register-body {
    padding: 32px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full-width {
    grid-column: span 2;
}

.form-group label {
    display: block;
    font-weight: 600;
    font-size: 14px;
    color: var(--gray-700);
    margin-bottom: 8px;
}

.required {
    color: var(--npf-red);
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid var(--gray-300);
    border-radius: 12px;
    font-family: inherit;
    font-size: 14px;
    transition: all 0.2s;
    background: var(--gray-50);
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--npf-blue);
    box-shadow: 0 0 0 3px rgba(10, 38, 71, 0.1);
    background: white;
}

.help-text {
    font-size: 12px;
    color: var(--gray-400);
    margin-top: 6px;
    display: block;
}

/* Password Requirements */
.password-requirements {
    background: var(--gray-50);
    border-radius: 10px;
    padding: 12px;
    margin-top: 12px;
}

.password-requirements p {
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--gray-600);
}

.password-requirements ul {
    list-style: none;
    padding-left: 0;
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
}

.password-requirements li {
    font-size: 11px;
    color: var(--gray-500);
    display: flex;
    align-items: center;
    gap: 6px;
}

.requirement-met {
    color: var(--npf-green);
}

/* Role Cards */
.role-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 20px;
}

.role-card {
    border: 2px solid var(--gray-200);
    border-radius: 16px;
    padding: 20px;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
}

.role-card:hover {
    border-color: var(--npf-blue);
    background: var(--gray-50);
}

.role-card.selected {
    border-color: var(--npf-gold);
    background: rgba(245, 158, 11, 0.05);
}

.role-card .material-symbols-outlined {
    font-size: 32px;
    color: var(--npf-blue);
    margin-bottom: 8px;
}

.role-card h4 {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 4px;
}

.role-card p {
    font-size: 11px;
    color: var(--gray-500);
}

.role-radio {
    display: none;
}

/* Buttons */
.btn-submit {
    background: var(--npf-blue);
    color: white;
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 16px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.2s;
    margin-top: 10px;
}

.btn-submit:hover {
    background: var(--npf-blue-light);
    transform: translateY(-2px);
}

/* Alerts */
.alert-success {
    background: var(--npf-green);
    color: white;
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
}

.alert-error {
    background: #fee2e2;
    border-left: 4px solid var(--npf-red);
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 24px;
    color: #991b1b;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
}

/* Info Box */
.info-box {
    background: #e0f2fe;
    border-left: 4px solid var(--npf-blue);
    padding: 16px;
    border-radius: 12px;
    margin-top: 24px;
}

.info-box p {
    font-size: 13px;
    color: var(--npf-blue-dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.login-link {
    text-align: center;
    margin-top: 24px;
    padding-top: 24px;
    border-top: 1px solid var(--gray-200);
}

.login-link a {
    color: var(--npf-blue);
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.login-link a:hover {
    text-decoration: underline;
}

/* Responsive */
@media (max-width: 640px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }
    
    .form-group.full-width {
        grid-column: span 1;
    }
    
    .role-options {
        grid-template-columns: 1fr;
    }
    
    .register-header h1 {
        font-size: 22px;
    }
    
    .register-body {
        padding: 24px;
    }
    
    .password-requirements ul {
        flex-direction: column;
        gap: 8px;
    }
}
</style>
</head>
<body>

<div class="register-container">
    <div class="register-card">
        <div class="register-header">
            <div class="register-icon">
                <span class="material-symbols-outlined">local_police</span>
            </div>
            <h1>NPF Integrity Commission</h1>
            <p>Staff & Admin Registration Portal</p>
        </div>
        
        <div class="register-body">
            <?php if ($success): ?>
                <div class="alert-success">
                    <span class="material-symbols-outlined">check_circle</span>
                    <?php echo htmlspecialchars($success); ?>
                </div>
                <div class="login-link">
                    <a href="login.php">
                        <span class="material-symbols-outlined">login</span>
                        Click here to login
                    </a>
                </div>
            <?php else: ?>
                
                <?php if ($error): ?>
                    <div class="alert-error">
                        <span class="material-symbols-outlined">error</span>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$registrationEnabled): ?>
                    <div class="alert-error">
                        <span class="material-symbols-outlined">lock</span>
                        New registrations are currently disabled. Please contact the system administrator.
                    </div>
                <?php else: ?>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <!-- Role Selection -->
                    <div class="form-group">
                        <label>Select Role <span class="required">*</span></label>
                        <div class="role-options">
                            <label class="role-card <?php echo (!isset($_POST['role']) || $_POST['role'] === 'staff') ? 'selected' : ''; ?>" onclick="selectRole('staff')">
                                <input type="radio" name="role" value="staff" class="role-radio" <?php echo (!isset($_POST['role']) || $_POST['role'] === 'staff') ? 'checked' : ''; ?>>
                                <span class="material-symbols-outlined">badge</span>
                                <h4>Staff</h4>
                                <p>Access to view and update reports</p>
                            </label>
                            <label class="role-card <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>" onclick="selectRole('admin')">
                                <input type="radio" name="role" value="admin" class="role-radio" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'checked' : ''; ?>>
                                <span class="material-symbols-outlined">admin_panel_settings</span>
                                <h4>Admin</h4>
                                <p>Full system access and user management</p>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name <span class="required">*</span></label>
                            <input type="text" name="full_name" required placeholder="e.g., John O. Michael" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Username <span class="required">*</span></label>
                            <input type="text" name="username" required placeholder="e.g., jmichael" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                            <span class="help-text">Letters, numbers, underscores only</span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Address <span class="required">*</span></label>
                            <input type="email" name="email" required placeholder="e.g., john@npf.gov.ng" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" placeholder="e.g., 08012345678" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Badge/Service Number</label>
                            <input type="text" name="badge_number" placeholder="e.g., AP/12345" value="<?php echo htmlspecialchars($_POST['badge_number'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Division/Command</label>
                            <input type="text" name="division" placeholder="e.g., Force CID, Abuja" value="<?php echo htmlspecialchars($_POST['division'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <label>Rank</label>
                        <input type="text" name="rank" placeholder="e.g., Inspector, Assistant Commissioner" value="<?php echo htmlspecialchars($_POST['rank'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password <span class="required">*</span></label>
                            <input type="password" name="password" id="password" required onkeyup="checkPasswordStrength()">
                            <div class="password-requirements">
                                <p>Password Requirements:</p>
                                <ul id="passwordRequirements">
                                    <li id="reqLength"><span class="material-symbols-outlined">close</span> Minimum 8 characters</li>
                                    <li id="reqUpper"><span class="material-symbols-outlined">close</span> At least 1 uppercase letter</li>
                                    <li id="reqNumber"><span class="material-symbols-outlined">close</span> At least 1 number</li>
                                </ul>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password <span class="required">*</span></label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>
                    
                    <div class="info-box">
                        <p>
                            <span class="material-symbols-outlined">info</span>
                            By registering, you agree to comply with the NPF Code of Conduct and Data Protection policies. All activities are logged and audited.
                        </p>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <span class="material-symbols-outlined">how_to_reg</span>
                        Register Account
                    </button>
                </form>
                
                <div class="login-link">
                    <a href="login.php">
                        <span class="material-symbols-outlined">arrow_back</span>
                        Already have an account? Login here
                    </a>
                </div>
                
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Role selection
    function selectRole(role) {
        document.querySelectorAll('.role-card').forEach(card => {
            card.classList.remove('selected');
        });
        document.querySelector(`.role-card input[value="${role}"]`).closest('.role-card').classList.add('selected');
        document.querySelector(`input[name="role"][value="${role}"]`).checked = true;
    }
    
    // Password strength checker
    function checkPasswordStrength() {
        const password = document.getElementById('password').value;
        
        const reqLength = document.getElementById('reqLength');
        const reqUpper = document.getElementById('reqUpper');
        const reqNumber = document.getElementById('reqNumber');
        
        // Length check
        if (password.length >= 8) {
            reqLength.innerHTML = '<span class="material-symbols-outlined requirement-met">check_circle</span> Minimum 8 characters';
        } else {
            reqLength.innerHTML = '<span class="material-symbols-outlined">close</span> Minimum 8 characters';
        }
        
        // Uppercase check
        if (/[A-Z]/.test(password)) {
            reqUpper.innerHTML = '<span class="material-symbols-outlined requirement-met">check_circle</span> At least 1 uppercase letter';
        } else {
            reqUpper.innerHTML = '<span class="material-symbols-outlined">close</span> At least 1 uppercase letter';
        }
        
        // Number check
        if (/[0-9]/.test(password)) {
            reqNumber.innerHTML = '<span class="material-symbols-outlined requirement-met">check_circle</span> At least 1 number';
        } else {
            reqNumber.innerHTML = '<span class="material-symbols-outlined">close</span> At least 1 number';
        }
    }
</script>
</body>
</html>