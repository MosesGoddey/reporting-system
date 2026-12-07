<?php
/**
 * Create New User - Admin only
 */

// UNIVERSAL ADMIN CHECK - Copy this to ALL admin sub-pages
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../../staff/index.php');
    exit;
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../includes/Security.php';
require_once __DIR__ . '/../../includes/User.php';

requireAdmin();

$db = Database::getInstance();

// NPF Divisions
$npfDivisions = [
    'Force Headquarters Abuja', 'Force CID (FCID)', 'Force Intelligence Bureau (FIB)',
    'Force Operations Department', 'Force Administration Department', 'Force Logistics',
    'Zone 1 Kano', 'Zone 2 Lagos', 'Zone 3 Yola', 'Zone 4 Makurdi', 'Zone 5 Benin',
    'Zone 6 Calabar', 'Zone 7 Abuja', 'Zone 8 Lokoja', 'Zone 9 Umuahia', 'Zone 10 Sokoto',
    'Zone 11 Osogbo', 'Zone 12 Bauchi', 'Lagos State Command', 'Abuja FCT Command',
    'Kano State Command', 'Rivers State Command', 'Special Anti-Robbery Squad (SARS)',
    'Intelligence Response Team (IRT)', 'Police Mobile Force (PMF)', 'Police Academy Wudil'
];

// NPF Ranks
$npfRanks = [
    'Police Constable', 'Police Constable I', 'Lance Corporal', 'Corporal', 'Sergeant', 'Sergeant Major',
    'Assistant Inspector of Police (AIP)', 'Inspector of Police (IP)', 'Senior Inspector of Police (SIP)',
    'Chief Inspector of Police (CIP)', 'Assistant Superintendent of Police (ASP)', 'Deputy Superintendent of Police (DSP)',
    'Superintendent of Police (SP)', 'Chief Superintendent of Police (CSP)', 'Assistant Commissioner of Police (ACP)',
    'Deputy Commissioner of Police (DCP)', 'Commissioner of Police (CP)', 'Assistant Inspector General (AIG)',
    'Deputy Inspector General (DIG)', 'Inspector General (IGP)'
];

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $username = trim($_POST['username']);
        $fullName = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone'] ?? '');
        $badgeNumber = trim($_POST['badge_number'] ?? '');
        $division = trim($_POST['division'] ?? '');
        $rank = trim($_POST['rank'] ?? '');
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        $role = $_POST['role'];
        
        if (empty($username) || empty($fullName) || empty($password) || empty($email)) {
            throw new Exception('Please fill in all required fields');
        }
        
        if (strlen($username) < 3) {
            throw new Exception('Username must be at least 3 characters');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email address');
        }
        
        if (strlen($password) < 6) {
            throw new Exception('Password must be at least 6 characters');
        }
        
        if ($password !== $confirmPassword) {
            throw new Exception('Passwords do not match');
        }
        
        if (!in_array($role, ['staff', 'admin'])) {
            throw new Exception('Invalid role selected');
        }
        
        // Check if username exists
        $existing = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existing) {
            throw new Exception('Username already exists');
        }
        
        if ($existing) {
            throw new Exception('Email already exists');
        }
        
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
        
        logAudit("Created new user: {$username} ({$role})");
        $success = "User '{$username}' created successfully!";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Create User | NPF Integrity';
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$userRole = $_SESSION['user_role'] ?? 'staff';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<style>
    body { background: #f9f9f9; font-family: 'Inter', sans-serif; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .form-card { background: white; border-radius: 16px; border: 1px solid #e5e7eb; max-width: 700px; margin: 0 auto; }
    .btn-primary { background: #0a2647; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; }
    .alert-success { background: #d1fae5; color: #059669; padding: 12px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #059669; }
    .alert-error { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc2626; }
</style>
</head>
<body class="bg-[#f9f9f9]">

<!-- Sidebar (simplified for create page) -->
<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="text-2xl font-black text-primary">NPF Integrity</h1>
        </div>
    </div>
    <nav class="flex-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200">📊 Dashboard</a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200">📋 Reports</a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary">👥 Users</a>
    </nav>
    <div class="px-6 mt-auto">
        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
            <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
            <div>
                <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] text-slate-500"><?php echo strtoupper($userRole); ?></p>
            </div>
        </div>
    </div>
</aside>

<!-- Main Content -->
<main class="ml-64 pt-8 min-h-screen pb-16">
    <div class="max-w-[700px] mx-auto px-6">
        
        <div class="mb-6">
            <a href="index.php" class="text-slate-500 hover:text-primary flex items-center gap-1">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Users
            </a>
        </div>
        
        <div class="form-card overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-[#0a2647] to-[#144272]">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-[#f59e0b] text-3xl">person_add</span>
                    <div>
                        <h1 class="text-xl font-bold text-white">Create New User</h1>
                        <p class="text-xs text-white/70">Add a new staff or admin account</p>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <?php if ($success): ?>
                    <div class="alert-success">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined">check_circle</span>
                            <?php echo $success; ?>
                        </div>
                    </div>
                    <a href="index.php" class="block w-full text-center py-3 bg-primary text-white rounded-lg font-semibold">← Back to Users</a>
                <?php else: ?>
                    
                    <?php if ($error): ?>
                        <div class="alert-error mb-6">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined">error</span>
                                <?php echo $error; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                                <input type="text" name="full_name" required class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Username <span class="text-red-500">*</span></label>
                                <input type="text" name="username" required class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Email <span class="text-red-500">*</span></label>
                                <input type="email" name="email" required class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Phone</label>
                                <input type="tel" name="phone" class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Badge Number</label>
                                <input type="text" name="badge_number" class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($_POST['badge_number'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Role <span class="text-red-500">*</span></label>
                                <select name="role" required class="w-full p-2.5 border border-slate-300 rounded-lg">
                                    <option value="staff">Staff</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Division</label>
                                <select name="division" class="w-full p-2.5 border border-slate-300 rounded-lg">
                                    <option value="">-- Select Division --</option>
                                    <?php foreach ($npfDivisions as $div): ?>
                                        <option value="<?php echo htmlspecialchars($div); ?>"><?php echo htmlspecialchars($div); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Rank</label>
                                <select name="rank" class="w-full p-2.5 border border-slate-300 rounded-lg">
                                    <option value="">-- Select Rank --</option>
                                    <?php foreach ($npfRanks as $r): ?>
                                        <option value="<?php echo htmlspecialchars($r); ?>"><?php echo htmlspecialchars($r); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Password <span class="text-red-500">*</span></label>
                                <input type="password" name="password" required class="w-full p-2.5 border border-slate-300 rounded-lg">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
                                <input type="password" name="confirm_password" required class="w-full p-2.5 border border-slate-300 rounded-lg">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary hover:bg-primary/90 transition-colors">Create User Account</button>
                    </form>
                    
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

</body>
</html>