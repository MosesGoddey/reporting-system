<?php
/**
 * Staff Profile - View and edit own profile
 * Complete edit functionality with password change
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// If user is admin, redirect to admin dashboard
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: ../admin/index.php');
    exit;
}

// If user is not staff, redirect to login
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';

$userId = $_SESSION['user_id'];
$db = Database::getInstance();
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);

$error = null;
$success = null;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh the page.');
        }
        
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            
            if (empty($fullName) || empty($email)) {
                throw new Exception('Please fill in all required fields.');
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Please enter a valid email address.');
            }
            
            $db->execute(
                "UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?",
                [$fullName, $email, $phone, $userId]
            );
            
            $_SESSION['full_name'] = $fullName;
            $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
            $success = "Profile updated successfully!";
            
        } elseif ($action === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                throw new Exception('Please fill in all password fields.');
            }
            
            // Verify current password
            if (!password_verify($currentPassword, $user['password_hash'])) {
                throw new Exception('Current password is incorrect.');
            }
            
            if (strlen($newPassword) < 6) {
                throw new Exception('New password must be at least 6 characters.');
            }
            
            if ($newPassword !== $confirmPassword) {
                throw new Exception('New passwords do not match.');
            }
            
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [$passwordHash, $userId]);
            
            $success = "Password changed successfully!";
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userRank = $user['rank'] ?? 'Staff Investigator';
$userDivision = $user['division'] ?? 'Not Assigned';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$badgeNumber = $user['badge_number'] ?? 'Not Assigned';

$pageTitle = 'My Profile | NPF Staff';
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#003178",
                        "secondary": "#005db7",
                        "tertiary": "#003f0b",
                        "error": "#ba1a1a",
                        "background": "#f9f9f9",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-surface-variant": "#434652",
                        "outline-variant": "#c3c6d4"
                    },
                    "fontFamily": {
                        "h1": ["Poppins"],
                        "h2": ["Poppins"],
                        "h3": ["Poppins"],
                        "body-md": ["Inter"],
                        "caption": ["Inter"],
                        "label-mono": ["JetBrains Mono"]
                    }
                },
            },
        }
    </script>
<style>
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        body { background-color: #f9f9f9; }
        .info-card { background: #f8fafc; border-radius: 12px; padding: 16px; transition: all 0.2s; }
        .info-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .tab-active { border-bottom: 2px solid #003178; color: #003178; }
        .password-requirement { transition: all 0.2s; }
        .requirement-met { color: #059669; }
        .requirement-unmet { color: #dc2626; }
    </style>
</head>
<body class="font-body-md text-on-surface">

<!-- SideNavBar Component - Same as dashboard -->
<aside class="h-screen w-64 border-r fixed left-0 top-0 bg-slate-50 border-slate-200 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="font-h3 text-primary leading-tight">NPF Staff</h1>
        </div>
        <p class="font-caption text-slate-500 uppercase tracking-wider mt-1">Nigeria Police Force</p>
    </div>
    <nav class="flex-1 px-3 space-y-1">
        <a href="index.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-body-sm">Dashboard</span>
        </a>
        <a href="reports.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">assignment</span>
            <span class="font-body-sm">My Reports</span>
        </a>
        <a href="overdue.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">notification_important</span>
            <span class="font-body-sm">Overdue Alerts</span>
        </a>
        <a href="update_status.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">update</span>
            <span class="font-body-sm">Update Status</span>
        </a>
        <a href="credibility.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">analytics</span>
            <span class="font-body-sm">Credibility Scores</span>
        </a>
        <a href="profile.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-100 text-primary font-semibold border-r-4 border-primary transition-all duration-200">
            <span class="material-symbols-outlined">person</span>
            <span class="font-body-sm">Profile</span>
        </a>
    </nav>
    <div class="px-3 pt-6 border-t border-slate-200">
        <a href="logout.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">logout</span>
            <span class="font-body-sm">Logout</span>
        </a>
    </div>
</aside>

<!-- Main Content Area -->
<main class="ml-64 min-h-screen">
    <!-- Top Utility Bar -->
    <header class="h-16 flex items-center justify-between px-8 bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="flex items-center gap-4">
            <h1 class="text-xl font-bold text-primary">My Profile</h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right">
                <p class="font-body-sm font-semibold text-on-surface"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] uppercase font-bold text-slate-500"><?php echo htmlspecialchars($userRank); ?></p>
            </div>
            <img class="w-10 h-10 rounded-full object-cover border border-slate-200" src="<?php echo $userAvatar; ?>" alt="Profile">
        </div>
    </header>

    <div class="p-8 max-w-[1200px] mx-auto space-y-8">
        
        <!-- Profile Header -->
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="flex items-center gap-6 flex-wrap">
                <div class="w-24 h-24 rounded-full bg-gradient-to-br from-primary to-secondary flex items-center justify-center">
                    <span class="material-symbols-outlined text-white text-5xl">person</span>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 class="text-2xl font-bold text-primary"><?php echo htmlspecialchars($user['full_name']); ?></h2>
                        <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-semibold"><?php echo ucfirst($user['role']); ?></span>
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">Active</span>
                    </div>
                    <p class="text-slate-500 mt-1">@<?php echo htmlspecialchars($user['username']); ?></p>
                    <div class="flex gap-4 mt-3 text-sm">
                        <span class="text-slate-500">📋 Badge: <strong><?php echo htmlspecialchars($badgeNumber); ?></strong></span>
                        <span class="text-slate-500">🏛️ Division: <strong><?php echo htmlspecialchars($userDivision); ?></strong></span>
                        <span class="text-slate-500">⭐ Rank: <strong><?php echo htmlspecialchars($userRank); ?></strong></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success): ?>
            <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-lg">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-green-500">check_circle</span>
                    <span class="text-green-700"><?php echo htmlspecialchars($success); ?></span>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-red-500">error</span>
                    <span class="text-red-700"><?php echo htmlspecialchars($error); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Profile Settings Tabs -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="border-b border-slate-200">
                <div class="flex">
                    <button onclick="showTab('profile')" id="tabProfileBtn" class="px-6 py-3 text-sm font-semibold transition-colors border-b-2 border-primary text-primary">Profile Information</button>
                    <button onclick="showTab('password')" id="tabPasswordBtn" class="px-6 py-3 text-sm font-semibold transition-colors border-b-2 border-transparent text-slate-500 hover:text-primary">Change Password</button>
                </div>
            </div>

            <!-- Tab 1: Profile Information -->
            <div id="tabProfile" class="p-6">
                <form method="POST" class="max-w-2xl">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Username</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled class="w-full p-3 border border-slate-200 rounded-lg bg-slate-50 text-slate-500">
                            <p class="text-xs text-slate-400 mt-1">Username cannot be changed</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                            <input type="text" name="full_name" required value="<?php echo htmlspecialchars($user['full_name']); ?>" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                            <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Badge/Service Number</label>
                            <input type="text" value="<?php echo htmlspecialchars($badgeNumber); ?>" disabled class="w-full p-3 border border-slate-200 rounded-lg bg-slate-50 text-slate-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Division / Command</label>
                            <input type="text" value="<?php echo htmlspecialchars($userDivision); ?>" disabled class="w-full p-3 border border-slate-200 rounded-lg bg-slate-50 text-slate-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Rank</label>
                            <input type="text" value="<?php echo htmlspecialchars($userRank); ?>" disabled class="w-full p-3 border border-slate-200 rounded-lg bg-slate-50 text-slate-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Member Since</label>
                            <input type="text" value="<?php echo date('F d, Y', strtotime($user['created_at'])); ?>" disabled class="w-full p-3 border border-slate-200 rounded-lg bg-slate-50 text-slate-500">
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-4 border-t border-slate-200">
                        <button type="submit" class="px-6 py-3 bg-primary text-white rounded-lg font-semibold hover:bg-primary/90 transition-colors">
                            Save Profile Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab 2: Change Password -->
            <div id="tabPassword" class="p-6 hidden">
                <form method="POST" class="max-w-md" onsubmit="return validatePasswordForm()">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Current Password <span class="text-red-500">*</span></label>
                            <input type="password" name="current_password" id="current_password" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">New Password <span class="text-red-500">*</span></label>
                            <input type="password" name="new_password" id="new_password" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required onkeyup="checkPasswordStrength()">
                            <div class="mt-2 space-y-1 text-xs">
                                <p class="font-semibold mb-1">Password Requirements:</p>
                                <div id="reqLength" class="password-requirement requirement-unmet flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">close</span> Minimum 6 characters
                                </div>
                                <div id="reqUpper" class="password-requirement requirement-unmet flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">close</span> At least 1 uppercase letter
                                </div>
                                <div id="reqNumber" class="password-requirement requirement-unmet flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">close</span> At least 1 number
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Confirm New Password <span class="text-red-500">*</span></label>
                            <input type="password" name="confirm_password" id="confirm_password" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required onkeyup="checkPasswordMatch()">
                            <div id="matchStatus" class="mt-2 text-xs hidden"></div>
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-4 border-t border-slate-200">
                        <button type="submit" class="px-6 py-3 bg-primary text-white rounded-lg font-semibold hover:bg-primary/90 transition-colors">
                            Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Account Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center gap-3 mb-3">
                    <span class="material-symbols-outlined text-primary">assignment</span>
                    <h3 class="font-semibold">Assigned Reports</h3>
                </div>
                <?php
                $reportCount = $db->fetchOne("SELECT COUNT(*) as count FROM reports WHERE assigned_to = ?", [$userId]);
                ?>
                <p class="text-3xl font-bold text-primary"><?php echo $reportCount['count'] ?? 0; ?></p>
                <p class="text-xs text-slate-500 mt-1">Total reports assigned to you</p>
            </div>
            
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center gap-3 mb-3">
                    <span class="material-symbols-outlined text-green-600">check_circle</span>
                    <h3 class="font-semibold">Resolved Cases</h3>
                </div>
                <?php
                $resolvedCount = $db->fetchOne("SELECT COUNT(*) as count FROM reports WHERE assigned_to = ? AND status = 'Closed'", [$userId]);
                ?>
                <p class="text-3xl font-bold text-green-600"><?php echo $resolvedCount['count'] ?? 0; ?></p>
                <p class="text-xs text-slate-500 mt-1">Successfully closed cases</p>
            </div>
            
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center gap-3 mb-3">
                    <span class="material-symbols-outlined text-yellow-600">schedule</span>
                    <h3 class="font-semibold">Active Cases</h3>
                </div>
                <?php
                $activeCount = $db->fetchOne("SELECT COUNT(*) as count FROM reports WHERE assigned_to = ? AND status NOT IN ('Closed')", [$userId]);
                ?>
                <p class="text-3xl font-bold text-yellow-600"><?php echo $activeCount['count'] ?? 0; ?></p>
                <p class="text-xs text-slate-500 mt-1">Currently under review</p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="w-full border-t border-slate-200 bg-white mt-8">
        <div class="flex flex-col md:flex-row justify-between items-center py-6 px-8 max-w-[1200px] mx-auto gap-4">
            <p class="text-xs text-slate-500">© <?php echo date('Y'); ?> NPF Integrity Commission • Staff Portal</p>
            <div class="flex gap-6">
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Privacy Policy</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Security Commitment</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Contact Support</a>
            </div>
        </div>
    </footer>
</main>

<script>
    // Tab switching
    function showTab(tabName) {
        const profileTab = document.getElementById('tabProfile');
        const passwordTab = document.getElementById('tabPassword');
        const profileBtn = document.getElementById('tabProfileBtn');
        const passwordBtn = document.getElementById('tabPasswordBtn');
        
        if (tabName === 'profile') {
            profileTab.classList.remove('hidden');
            passwordTab.classList.add('hidden');
            profileBtn.classList.add('border-b-2', 'border-primary', 'text-primary');
            profileBtn.classList.remove('border-transparent', 'text-slate-500');
            passwordBtn.classList.remove('border-b-2', 'border-primary', 'text-primary');
            passwordBtn.classList.add('border-transparent', 'text-slate-500');
        } else {
            profileTab.classList.add('hidden');
            passwordTab.classList.remove('hidden');
            passwordBtn.classList.add('border-b-2', 'border-primary', 'text-primary');
            passwordBtn.classList.remove('border-transparent', 'text-slate-500');
            profileBtn.classList.remove('border-b-2', 'border-primary', 'text-primary');
            profileBtn.classList.add('border-transparent', 'text-slate-500');
        }
    }
    
    // Password strength checker
    function checkPasswordStrength() {
        const password = document.getElementById('new_password').value;
        
        const reqLength = document.getElementById('reqLength');
        const reqUpper = document.getElementById('reqUpper');
        const reqNumber = document.getElementById('reqNumber');
        
        if (password.length >= 6) {
            reqLength.innerHTML = '<span class="material-symbols-outlined text-sm">check_circle</span> Minimum 6 characters';
            reqLength.classList.add('requirement-met');
            reqLength.classList.remove('requirement-unmet');
        } else {
            reqLength.innerHTML = '<span class="material-symbols-outlined text-sm">close</span> Minimum 6 characters';
            reqLength.classList.add('requirement-unmet');
            reqLength.classList.remove('requirement-met');
        }
        
        if (/[A-Z]/.test(password)) {
            reqUpper.innerHTML = '<span class="material-symbols-outlined text-sm">check_circle</span> At least 1 uppercase letter';
            reqUpper.classList.add('requirement-met');
            reqUpper.classList.remove('requirement-unmet');
        } else {
            reqUpper.innerHTML = '<span class="material-symbols-outlined text-sm">close</span> At least 1 uppercase letter';
            reqUpper.classList.add('requirement-unmet');
            reqUpper.classList.remove('requirement-met');
        }
        
        if (/[0-9]/.test(password)) {
            reqNumber.innerHTML = '<span class="material-symbols-outlined text-sm">check_circle</span> At least 1 number';
            reqNumber.classList.add('requirement-met');
            reqNumber.classList.remove('requirement-unmet');
        } else {
            reqNumber.innerHTML = '<span class="material-symbols-outlined text-sm">close</span> At least 1 number';
            reqNumber.classList.add('requirement-unmet');
            reqNumber.classList.remove('requirement-met');
        }
        
        checkPasswordMatch();
    }
    
    // Password match checker
    function checkPasswordMatch() {
        const password = document.getElementById('new_password').value;
        const confirm = document.getElementById('confirm_password').value;
        const matchStatus = document.getElementById('matchStatus');
        
        if (confirm.length > 0) {
            matchStatus.classList.remove('hidden');
            if (password === confirm && password.length > 0) {
                matchStatus.innerHTML = '<span class="material-symbols-outlined text-sm text-green-600">check_circle</span> <span class="text-green-600">Passwords match</span>';
            } else {
                matchStatus.innerHTML = '<span class="material-symbols-outlined text-sm text-red-600">error</span> <span class="text-red-600">Passwords do not match</span>';
            }
        } else {
            matchStatus.classList.add('hidden');
        }
    }
    
    // Form validation before submit
    function validatePasswordForm() {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (newPassword.length < 6) {
            alert('Password must be at least 6 characters');
            return false;
        }
        
        if (!/[A-Z]/.test(newPassword)) {
            alert('Password must contain at least one uppercase letter');
            return false;
        }
        
        if (!/[0-9]/.test(newPassword)) {
            alert('Password must contain at least one number');
            return false;
        }
        
        if (newPassword !== confirmPassword) {
            alert('Passwords do not match');
            return false;
        }
        
        return true;
    }
</script>

</body>
</html>