<?php
/**
 * Staff Registration Page - Self Registration for NPF Staff
 * WhistleTrack Nigeria - Staff Portal
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If staff is already logged in, go to staff dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'staff') {
    header('Location: index.php');
    exit;
}

// If admin is logged in, go to admin panel
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: ../staff/index.php');
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';

$error = null;
$success = null;

// NPF Divisions
$npfDivisions = [
    'Force Headquarters Abuja',
    'Force CID (FCID)',
    'Force Intelligence Bureau (FIB)',
    'Zone 1 Kano', 'Zone 2 Lagos', 'Zone 3 Yola', 'Zone 4 Makurdi',
    'Zone 5 Benin', 'Zone 6 Calabar', 'Zone 7 Abuja', 'Zone 8 Lokoja',
    'Zone 9 Umuahia', 'Zone 10 Sokoto', 'Zone 11 Osogbo', 'Zone 12 Bauchi',
    'Lagos State Command', 'Abuja FCT Command', 'Kano State Command',
    'Rivers State Command'
];

// NPF Ranks
$npfRanks = [
    'Police Constable', 'Police Constable I', 'Lance Corporal', 'Corporal',
    'Sergeant', 'Sergeant Major',
    'Assistant Inspector of Police (AIP)', 'Inspector of Police (IP)',
    'Senior Inspector of Police (SIP)', 'Chief Inspector of Police (CIP)',
    'Assistant Superintendent of Police (ASP)', 'Deputy Superintendent of Police (DSP)',
    'Superintendent of Police (SP)', 'Chief Superintendent of Police (CSP)',
    'Assistant Commissioner of Police (ACP)', 'Deputy Commissioner of Police (DCP)',
    'Commissioner of Police (CP)'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh the page.');
        }
        
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $badgeNumber = trim($_POST['badge_number'] ?? '');
        $division = trim($_POST['division'] ?? '');
        $rank = trim($_POST['rank'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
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
        
        if (strlen($password) < 6) {
            throw new Exception('Password must be at least 6 characters.');
        }
        
        if ($password !== $confirmPassword) {
            throw new Exception('Passwords do not match.');
        }
        
        $db = Database::getInstance();
        
        // Check if username exists
        $existing = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existing) {
            throw new Exception('Username already exists. Please choose another.');
        }
        
        // Check if email exists
        $existing = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            throw new Exception('Email already registered.');
        }
        
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user directly
        $sql = "INSERT INTO users (username, password_hash, full_name, email, phone, badge_number, division, `rank`, role, is_active, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'staff', 1, NOW())";
        
        $result = $db->execute($sql, [
            $username,
            $passwordHash,
            $fullName,
            $email,
            $phone,
            $badgeNumber,
            $division,
            $rank
        ]);
        
        if ($result === false) {
            throw new Exception('Registration failed. Please try again.');
        }
        
        $success = "Registration successful! You can now login with your credentials.";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Staff Registration | WhistleTrack Nigeria</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
<style>
    body { font-family: 'Inter', sans-serif; background: #f5f7fa; }
</style>
</head>
<body class="min-h-screen flex flex-col">

<main class="flex-grow flex items-center justify-center px-6 py-12">
    <div class="w-full max-w-[560px]">
        
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-8">
                <!-- Brand Identity -->
                <div class="text-center mb-6">
                    <div class="flex items-center justify-center gap-2 mb-2">
                        <span class="material-symbols-outlined text-primary text-3xl text-blue-900">shield_with_heart</span>
                        <span class="text-2xl font-bold text-blue-900">WhistleTrack Nigeria</span>
                    </div>
                    <h1 class="text-sm uppercase tracking-wider text-gray-500 font-semibold">Staff Registration</h1>
                    <p class="text-sm text-gray-500 mt-2">Create your staff account to access the portal</p>
                </div>
                
                <?php if ($success): ?>
                    <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg">
                        <p class="text-green-700 text-sm"><?php echo htmlspecialchars($success); ?></p>
                    </div>
                    <div class="text-center">
                        <a href="login.php" class="inline-flex items-center gap-2 px-6 py-3 bg-blue-900 text-white rounded-lg font-semibold hover:bg-blue-800 transition-colors">
                            <span class="material-symbols-outlined text-sm">login</span>
                            Proceed to Login
                        </a>
                    </div>
                <?php else: ?>
                    
                    <?php if ($error): ?>
                        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                            <p class="text-red-700 text-sm"><?php echo htmlspecialchars($error); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                                <input class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                       name="full_name" placeholder="John O. Michael" required type="text"
                                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
                                <input class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                       name="username" placeholder="jmichael" required type="text"
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                <p class="text-xs text-gray-400 mt-1">Letters, numbers, underscores only</p>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                                <input class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                       name="email" placeholder="john@npf.gov.ng" required type="email"
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                                <input class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                       name="phone" placeholder="08012345678" type="tel"
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Badge/Service Number</label>
                                <input class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                       name="badge_number" placeholder="AP/12345" type="text"
                                       value="<?php echo htmlspecialchars($_POST['badge_number'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Division / Command</label>
                                <select class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" 
                                        name="division">
                                    <option value="">-- Select Division --</option>
                                    <?php foreach ($npfDivisions as $div): ?>
                                        <option value="<?php echo htmlspecialchars($div); ?>" <?php echo (isset($_POST['division']) && $_POST['division'] === $div) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($div); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Rank</label>
                            <select class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" 
                                    name="rank">
                                <option value="">-- Select Rank --</option>
                                <?php foreach ($npfRanks as $r): ?>
                                    <option value="<?php echo htmlspecialchars($r); ?>" <?php echo (isset($_POST['rank']) && $_POST['rank'] === $r) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($r); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
                                <input class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                       name="password" placeholder="••••••••" required type="password">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
                                <input class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                       name="confirm_password" placeholder="••••••••" required type="password">
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3 py-2">
                            <input class="h-4 w-4 text-blue-600 border-gray-300 rounded mt-0.5" id="terms" name="terms" type="checkbox" required>
                            <label class="text-xs text-gray-600" for="terms">
                                I confirm that the information provided is accurate and I agree to comply with the 
                                <a href="#" class="text-blue-600 hover:underline">NPF Code of Conduct</a>.
                            </label>
                        </div>
                        
                        <button class="w-full bg-blue-900 text-white font-semibold py-3 rounded-lg hover:bg-blue-800 transition-all flex items-center justify-center gap-2 mt-4" type="submit">
                            <span class="material-symbols-outlined text-lg">how_to_reg</span>
                            Register Account
                        </button>
                    </form>
                    
                    <div class="mt-6 pt-4 border-t border-gray-200 text-center">
                        <p class="text-sm text-gray-500">
                            Already have an account? 
                            <a href="login.php" class="text-blue-600 font-medium hover:underline">Login here</a>
                        </p>
                        <p class="text-xs text-gray-400 mt-2">
                            <a href="../index.php" class="hover:text-blue-600">← Back to Public Portal</a>
                        </p>
                    </div>
                    
                <?php endif; ?>
            </div>
            
            <div class="bg-gray-50 px-8 py-4 border-t border-gray-200">
                <p class="text-[11px] text-gray-500">
                    <span class="font-bold">STAFF REGISTRATION NOTICE:</span> Only authorized NPF personnel may register. All registrations are verified and audited.
                </p>
            </div>
        </div>
    </div>
</main>

<footer class="w-full border-t border-gray-200 bg-white mt-auto">
    <div class="flex flex-col md:flex-row justify-between items-center py-8 px-8 max-w-[1200px] mx-auto gap-4">
        <p class="text-xs text-gray-500">© <?php echo date('Y'); ?> WhistleTrack Nigeria. Securing the future through transparency.</p>
        <div class="flex gap-6">
            <a class="text-xs text-gray-500 hover:text-blue-600" href="#">Privacy Policy</a>
            <a class="text-xs text-gray-500 hover:text-blue-600" href="#">Security Commitment</a>
            <a class="text-xs text-gray-500 hover:text-blue-600" href="#">Whistleblower Pledge</a>
            <a class="text-xs text-gray-500 hover:text-blue-600" href="#">Contact Support</a>
        </div>
    </div>
</footer>

</body>
</html>