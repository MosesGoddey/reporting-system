<?php
/**
 * Edit User Information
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

$userId = (int)($_GET['id'] ?? 0);
if (!$userId) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance();
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);

if (!$user) {
    header('Location: index.php?error=notfound');
    exit;
}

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

$npfRanks = [
    'Police Constable', 'Police Constable I', 'Lance Corporal', 'Corporal', 'Sergeant', 'Sergeant Major',
    'Assistant Inspector of Police (AIP)', 'Inspector of Police (IP)', 'Senior Inspector of Police (SIP)',
    'Chief Inspector of Police (CIP)', 'Principal Inspector of Police (PIP)',
    'Assistant Superintendent of Police (ASP)', 'Deputy Superintendent of Police (DSP)',
    'Superintendent of Police (SP)', 'Chief Superintendent of Police (CSP)', 
    'Assistant Commissioner of Police (ACP)', 'Deputy Commissioner of Police (DCP)',
    'Commissioner of Police (CP)', 'Assistant Inspector General (AIG)',
    'Deputy Inspector General (DIG)', 'Inspector General (IGP)'
];

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $fullName = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone'] ?? '');
        $badgeNumber = trim($_POST['badge_number'] ?? '');
        $division = trim($_POST['division'] ?? '');
        $rank = trim($_POST['rank'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $role = $_POST['role'];
        
        if (empty($fullName) || empty($email)) {
            throw new Exception('Please fill in all required fields');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email address');
        }
        
        if (!in_array($role, ['staff', 'admin'])) {
            throw new Exception('Invalid role selected');
        }
        
        $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, badge_number = ?, division = ?, rank = ?, is_active = ?, role = ? WHERE id = ?";
        $db->execute($sql, [$fullName, $email, $phone, $badgeNumber, $division, $rank, $isActive, $role, $userId]);
        
        logAudit("Updated user ID {$userId}");
        $success = "User information updated successfully!";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Edit User | ' . $user['username'];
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
    .btn-secondary { background: #9ca3af; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; text-align: center; }
    .alert-success { background: #d1fae5; color: #059669; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #059669; display: flex; align-items: center; gap: 8px; }
    .alert-error { background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc2626; display: flex; align-items: center; gap: 8px; }
    .info-card { background: #f8fafc; border-radius: 10px; padding: 12px; margin-bottom: 16px; }
</style>
</head>
<body class="font-body-md text-on-surface">

<!-- Sidebar Navigation -->
<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8">
        <div class="flex items-center gap-2 mb-2">
            <span class="material-symbols-outlined text-3xl text-primary">local_police</span>
            <h1 class="text-2xl font-black text-primary">NPF Integrity</h1>
        </div>
        <p class="text-xs font-medium tracking-widest text-slate-500 uppercase">Nigeria Police Force</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a href="../index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">dashboard</span>
            <span class="font-sans text-sm tracking-wide">Overview</span>
        </a>
        <a href="../reports/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">description</span>
            <span class="font-sans text-sm tracking-wide">All Reports</span>
        </a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
            <span class="material-symbols-outlined">manage_accounts</span>
            <span class="font-sans text-sm tracking-wide">User Management</span>
        </a>
    </nav>
    <div class="px-6 mt-auto">
        <a href="../logout.php" class="w-full py-3 bg-error text-white font-button text-sm rounded flex items-center justify-center gap-2 hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined text-sm">logout</span>
            Logout
        </a>
        <div class="mt-4 pt-4 border-t border-slate-200">
            <div class="flex items-center gap-3">
                <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
                <div>
                    <p class="text-xs font-bold text-primary"><?php echo htmlspecialchars($userName); ?></p>
                    <p class="text-[10px] text-slate-500"><?php echo strtoupper($userRole); ?></p>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Top Bar -->
<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <div>
        <h1 class="text-xl font-bold text-primary">Edit User</h1>
        <p class="text-xs text-slate-500"><?php echo htmlspecialchars($user['username']); ?></p>
    </div>
    <div class="flex items-center gap-4">
        <a href="view.php?id=<?php echo $userId; ?>" class="text-slate-500 hover:text-primary transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Profile
        </a>
        <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
    </div>
</header>

<!-- Main Content -->
<main class="ml-64 pt-20 min-h-screen pb-16">
    <div class="max-w-[700px] mx-auto px-6">
        
        <div class="form-card overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-[#0a2647] to-[#144272]">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-[#f59e0b] text-3xl">edit</span>
                    <div>
                        <h1 class="text-xl font-bold text-white">Edit User Information</h1>
                        <p class="text-xs text-white/70">Update user details and permissions</p>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <?php if ($success): ?>
                    <div class="alert-success">
                        <span class="material-symbols-outlined">check_circle</span>
                        <?php echo $success; ?>
                    </div>
                    <div class="flex gap-3 mt-4">
                        <a href="view.php?id=<?php echo $userId; ?>" class="btn-secondary flex-1 text-center">View Profile</a>
                        <a href="index.php" class="btn-secondary flex-1 text-center">Back to Users</a>
                    </div>
                <?php else: ?>
                    
                    <?php if ($error): ?>
                        <div class="alert-error">
                            <span class="material-symbols-outlined">error</span>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="info-card">
                            <p class="text-xs text-slate-500 mb-2">Account Information</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="full_name" required class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($user['full_name']); ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Username</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled class="w-full p-2.5 border border-slate-300 rounded-lg bg-slate-50">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Email <span class="text-red-500">*</span></label>
                                    <input type="email" name="email" required class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($user['email']); ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Phone</label>
                                    <input type="tel" name="phone" class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <p class="text-xs text-slate-500 mb-2">NPF Service Information</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Badge/Service Number</label>
                                    <input type="text" name="badge_number" class="w-full p-2.5 border border-slate-300 rounded-lg" value="<?php echo htmlspecialchars($user['badge_number'] ?? ''); ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Division / Command</label>
                                    <select name="division" class="w-full p-2.5 border border-slate-300 rounded-lg">
                                        <option value="">-- Select Division --</option>
                                        <?php foreach ($npfDivisions as $div): ?>
                                            <option value="<?php echo htmlspecialchars($div); ?>" <?php echo ($user['division'] ?? '') === $div ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($div); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Rank</label>
                                    <select name="rank" class="w-full p-2.5 border border-slate-300 rounded-lg">
                                        <option value="">-- Select Rank --</option>
                                        <?php foreach ($npfRanks as $r): ?>
                                            <option value="<?php echo htmlspecialchars($r); ?>" <?php echo ($user['rank'] ?? '') === $r ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($r); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Role <span class="text-red-500">*</span></label>
                                    <select name="role" required class="w-full p-2.5 border border-slate-300 rounded-lg">
                                        <option value="staff" <?php echo $user['role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <p class="text-xs text-slate-500 mb-2">Account Status</p>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="is_active" <?php echo $user['is_active'] ? 'checked' : ''; ?> class="w-4 h-4">
                                <span class="text-sm">Account Active (user can login)</span>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-primary hover:bg-primary/90 transition-colors mt-2">Save Changes</button>
                        <a href="view.php?id=<?php echo $userId; ?>" class="block text-center text-slate-500 hover:text-slate-700 mt-3 text-sm">Cancel</a>
                    </form>
                    
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

</body>
</html>