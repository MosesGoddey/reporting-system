<?php
/**
 * System Settings - Configure application parameters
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

// Handle form submissions
$error = null;
$success = null;
$activeTab = $_GET['tab'] ?? 'general';

// Get current settings
$settings = [];
$result = $db->fetchAll("SELECT setting_key, setting_value FROM system_settings");
foreach ($result as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $tab = $_POST['tab'] ?? 'general';
        
        if ($tab === 'general') {
            // General settings
            $maintenanceMode = isset($_POST['maintenance_mode']) ? 1 : 0;
            $registrationEnabled = isset($_POST['registration_enabled']) ? 1 : 0;
            $patternDetectionEnabled = isset($_POST['pattern_detection_enabled']) ? 1 : 0;
            $autoEscalationEnabled = isset($_POST['auto_escalation_enabled']) ? 1 : 0;
            
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'maintenance_mode'", [$maintenanceMode]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'registration_enabled'", [$registrationEnabled]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'pattern_detection_enabled'", [$patternDetectionEnabled]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'auto_escalation_enabled'", [$autoEscalationEnabled]);
            
            logAudit("Updated general system settings");
            $success = "General settings updated successfully!";
            
        } elseif ($tab === 'sla') {
            // SLA settings
            $ackHours = (int)$_POST['sla_acknowledgement_hours'];
            $interimDays = (int)$_POST['sla_interim_days'];
            $finalDays = (int)$_POST['sla_final_days'];
            
            if ($ackHours < 1 || $ackHours > 168) throw new Exception('Invalid acknowledgement hours');
            if ($interimDays < 1 || $interimDays > 60) throw new Exception('Invalid interim days');
            if ($finalDays < 1 || $finalDays > 90) throw new Exception('Invalid final days');
            
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'sla_acknowledgement_hours'", [$ackHours]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'sla_interim_days'", [$interimDays]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'sla_final_days'", [$finalDays]);
            
            // Update constants for current session
            define('SLA_ACKNOWLEDGEMENT_HOURS', $ackHours);
            define('SLA_INTERIM_DAYS', $interimDays);
            define('SLA_FINAL_DAYS', $finalDays);
            
            logAudit("Updated SLA settings - Ack:{$ackHours}h, Interim:{$interimDays}d, Final:{$finalDays}d");
            $success = "SLA settings updated successfully!";
            
        } elseif ($tab === 'security') {
            // Security settings
            $sessionLifetime = (int)$_POST['session_lifetime'];
            $maxLoginAttempts = (int)$_POST['max_login_attempts'];
            $lockoutMinutes = (int)$_POST['lockout_minutes'];
            $maxReportsPerDay = (int)$_POST['max_reports_per_day'];
            
            if ($sessionLifetime < 15 || $sessionLifetime > 480) throw new Exception('Session lifetime must be between 15 and 480 minutes');
            if ($maxLoginAttempts < 3 || $maxLoginAttempts > 20) throw new Exception('Max login attempts must be between 3 and 20');
            if ($lockoutMinutes < 5 || $lockoutMinutes > 120) throw new Exception('Lockout minutes must be between 5 and 120');
            if ($maxReportsPerDay < 1 || $maxReportsPerDay > 50) throw new Exception('Max reports per day must be between 1 and 50');
            
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'session_lifetime'", [$sessionLifetime]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'max_login_attempts'", [$maxLoginAttempts]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'lockout_minutes'", [$lockoutMinutes]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'max_reports_per_day'", [$maxReportsPerDay]);
            
            logAudit("Updated security settings");
            $success = "Security settings updated successfully!";
            
        } elseif ($tab === 'email') {
            // Email settings
            $smtpEnabled = isset($_POST['smtp_enabled']) ? 1 : 0;
            $smtpHost = trim($_POST['smtp_host']);
            $smtpPort = (int)$_POST['smtp_port'];
            $smtpUsername = trim($_POST['smtp_username']);
            $smtpPassword = trim($_POST['smtp_password']);
            $smtpEncryption = $_POST['smtp_encryption'];
            $oversightEmail = trim($_POST['oversight_email']);
            
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'smtp_enabled'", [$smtpEnabled]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'smtp_host'", [$smtpHost]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'smtp_port'", [$smtpPort]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'smtp_username'", [$smtpUsername]);
            if (!empty($smtpPassword)) {
                $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'smtp_password'", [Security::encrypt($smtpPassword)]);
            }
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'smtp_encryption'", [$smtpEncryption]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'oversight_email'", [$oversightEmail]);
            
            logAudit("Updated email settings");
            $success = "Email settings updated successfully!";
            
        } elseif ($tab === 'backup') {
            // Backup settings
            $backupEnabled = isset($_POST['backup_enabled']) ? 1 : 0;
            $backupTime = $_POST['backup_time'];
            $backupRetention = (int)$_POST['backup_retention'];
            
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'backup_enabled'", [$backupEnabled]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'backup_time'", [$backupTime]);
            $db->execute("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'backup_retention'", [$backupRetention]);
            
            logAudit("Updated backup settings");
            $success = "Backup settings updated successfully!";
        }
        
        // Refresh settings after update
        $result = $db->fetchAll("SELECT setting_key, setting_value FROM system_settings");
        $settings = [];
        foreach ($result as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle backup actions
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'backup' && isset($_GET['csrf_token']) && verifyCSRFToken($_GET['csrf_token'])) {
        try {
            // Create database backup
            $backupFile = BACKUP_DIR . '/backup_' . date('Y-m-d_H-i-s') . '.sql';
            
            // Ensure backup directory exists
            if (!is_dir(BACKUP_DIR)) {
                mkdir(BACKUP_DIR, 0755, true);
            }
            
            $command = sprintf(
                'mysqldump -h %s -u %s %s > %s',
                escapeshellarg(DB_HOST),
                escapeshellarg(DB_USER),
                escapeshellarg(DB_NAME),
                escapeshellarg($backupFile)
            );
            
            if (DB_PASS) {
                $command = sprintf(
                    'mysqldump -h %s -u %s -p%s %s > %s',
                    escapeshellarg(DB_HOST),
                    escapeshellarg(DB_USER),
                    escapeshellarg(DB_PASS),
                    escapeshellarg(DB_NAME),
                    escapeshellarg($backupFile)
                );
            }
            
            exec($command);
            
            if (file_exists($backupFile)) {
                logAudit("Manual database backup created");
                $success = "Database backup created successfully! File: " . basename($backupFile);
            } else {
                throw new Exception('Backup creation failed');
            }
            
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'System Settings | NPF Integrity';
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
    .settings-card { background: white; border-radius: 16px; border: 1px solid #e5e7eb; overflow: hidden; }
    .settings-header { padding: 20px 24px; border-bottom: 1px solid #e5e7eb; background: #f8fafc; }
    .settings-body { padding: 24px; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-weight: 600; font-size: 13px; color: #374151; margin-bottom: 6px; }
    .form-group input, .form-group select { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; }
    .form-group input:focus, .form-group select:focus { outline: none; border-color: #0a2647; ring: 2px solid #0a2647; }
    .help-text { font-size: 11px; color: #6b7280; margin-top: 4px; display: block; }
    .btn-primary { background: #0a2647; color: white; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; transition: background 0.2s; }
    .btn-primary:hover { background: #144272; }
    .btn-secondary { background: #9ca3af; color: white; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; }
    .btn-danger { background: #dc2626; color: white; padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; }
    .alert-success { background: #d1fae5; color: #059669; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #059669; display: flex; align-items: center; gap: 8px; }
    .alert-error { background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc2626; display: flex; align-items: center; gap: 8px; }
    .tab-nav { display: flex; gap: 4px; background: white; padding: 8px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e5e7eb; }
    .tab-btn { padding: 10px 20px; border-radius: 8px; font-weight: 500; font-size: 14px; cursor: pointer; transition: all 0.2s; background: transparent; border: none; }
    .tab-btn.active { background: #0a2647; color: white; }
    .tab-pane { display: none; }
    .tab-pane.active { display: block; }
    .switch { position: relative; display: inline-block; width: 44px; height: 24px; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: 0.3s; border-radius: 24px; }
    .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: 0.3s; border-radius: 50%; }
    input:checked + .slider { background-color: #059669; }
    input:checked + .slider:before { transform: translateX(20px); }
</style>
</head>
<body>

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
        <a href="../patterns/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">query_stats</span>
            <span class="font-sans text-sm tracking-wide">Pattern Detection</span>
        </a>
        <a href="../enforcement/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">gavel</span>
            <span class="font-sans text-sm tracking-wide">Enforcement</span>
        </a>
        <a href="../users/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">manage_accounts</span>
            <span class="font-sans text-sm tracking-wide">User Management</span>
        </a>
        <a href="../audit/index.php" class="flex items-center gap-3 px-6 py-3 text-slate-600 hover:bg-slate-200 hover:text-primary transition-colors">
            <span class="material-symbols-outlined">history</span>
            <span class="font-sans text-sm tracking-wide">Audit Logs</span>
        </a>
        <a href="index.php" class="flex items-center gap-3 px-6 py-3 bg-blue-50 text-primary font-bold border-r-4 border-primary transition-all">
            <span class="material-symbols-outlined">settings</span>
            <span class="font-sans text-sm tracking-wide">Settings</span>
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
    <h1 class="text-xl font-bold text-primary">System Settings</h1>
    <img src="<?php echo $userAvatar; ?>" class="w-10 h-10 rounded-full">
</header>

<!-- Main Content -->
<main class="ml-64 pt-20 min-h-screen pb-16">
    <div class="max-w-[1000px] mx-auto px-6">
        
        <div class="settings-card">
            <div class="settings-header">
                <h2 class="text-lg font-bold text-primary">Configuration Panel</h2>
                <p class="text-sm text-slate-500 mt-1">Manage system parameters and operational settings</p>
            </div>
            
            <div class="settings-body">
                <?php if ($success): ?>
                    <div class="alert-success">
                        <span class="material-symbols-outlined">check_circle</span>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert-error">
                        <span class="material-symbols-outlined">error</span>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Tab Navigation -->
                <div class="tab-nav">
                    <button class="tab-btn <?php echo $activeTab === 'general' ? 'active' : ''; ?>" onclick="switchTab('general')">
                        <span class="material-symbols-outlined text-sm align-middle">settings</span> General
                    </button>
                    <button class="tab-btn <?php echo $activeTab === 'sla' ? 'active' : ''; ?>" onclick="switchTab('sla')">
                        <span class="material-symbols-outlined text-sm align-middle">schedule</span> SLA Timeline
                    </button>
                    <button class="tab-btn <?php echo $activeTab === 'security' ? 'active' : ''; ?>" onclick="switchTab('security')">
                        <span class="material-symbols-outlined text-sm align-middle">security</span> Security
                    </button>
                    <button class="tab-btn <?php echo $activeTab === 'email' ? 'active' : ''; ?>" onclick="switchTab('email')">
                        <span class="material-symbols-outlined text-sm align-middle">mail</span> Email
                    </button>
                    <button class="tab-btn <?php echo $activeTab === 'backup' ? 'active' : ''; ?>" onclick="switchTab('backup')">
                        <span class="material-symbols-outlined text-sm align-middle">backup</span> Backup
                    </button>
                </div>
                
                <!-- General Settings Tab -->
                <div id="tab-general" class="tab-pane <?php echo $activeTab === 'general' ? 'active' : ''; ?>">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="tab" value="general">
                        
                        <div class="form-group">
                            <label class="flex items-center justify-between">
                                <span>Maintenance Mode</span>
                                <label class="switch">
                                    <input type="checkbox" name="maintenance_mode" <?php echo ($settings['maintenance_mode'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </label>
                            <p class="help-text">When enabled, only admins can access the system. Public users see maintenance page.</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="flex items-center justify-between">
                                <span>Self Registration Enabled</span>
                                <label class="switch">
                                    <input type="checkbox" name="registration_enabled" <?php echo ($settings['registration_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </label>
                            <p class="help-text">Allow new users to register themselves via the public registration page.</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="flex items-center justify-between">
                                <span>Pattern Detection Enabled</span>
                                <label class="switch">
                                    <input type="checkbox" name="pattern_detection_enabled" <?php echo ($settings['pattern_detection_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </label>
                            <p class="help-text">Automatically detect repeat offenders, hotspots, and systemic failures.</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="flex items-center justify-between">
                                <span>Auto Escalation Enabled</span>
                                <label class="switch">
                                    <input type="checkbox" name="auto_escalation_enabled" <?php echo ($settings['auto_escalation_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </label>
                            <p class="help-text">Automatically escalate reports to oversight bodies when SLA deadlines are missed.</p>
                        </div>
                        
                        <button type="submit" class="btn-primary">Save General Settings</button>
                    </form>
                </div>
                
                <!-- SLA Settings Tab -->
                <div id="tab-sla" class="tab-pane <?php echo $activeTab === 'sla' ? 'active' : ''; ?>">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="tab" value="sla">
                        
                        <div class="form-group">
                            <label>Acknowledgement Deadline (Hours)</label>
                            <input type="number" name="sla_acknowledgement_hours" value="<?php echo $settings['sla_acknowledgement_hours'] ?? SLA_ACKNOWLEDGEMENT_HOURS; ?>" min="1" max="168" required>
                            <p class="help-text">Time allowed for agencies to acknowledge report receipt. Default: 48 hours.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Interim Finding Deadline (Days)</label>
                            <input type="number" name="sla_interim_days" value="<?php echo $settings['sla_interim_days'] ?? SLA_INTERIM_DAYS; ?>" min="1" max="60" required>
                            <p class="help-text">Time allowed for agencies to submit preliminary findings. Default: 14 days.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Final Disposition Deadline (Days)</label>
                            <input type="number" name="sla_final_days" value="<?php echo $settings['sla_final_days'] ?? SLA_FINAL_DAYS; ?>" min="1" max="90" required>
                            <p class="help-text">Time allowed for agencies to submit final action taken. Default: 30 days.</p>
                        </div>
                        
                        <div class="bg-slate-50 p-4 rounded-lg mt-4">
                            <p class="text-sm font-semibold mb-2">SLA Enforcement Timeline</p>
                            <div class="flex items-center gap-2 text-xs">
                                <span class="px-2 py-1 bg-green-100 rounded">Start</span>
                                <span>→</span>
                                <span class="px-2 py-1 bg-yellow-100 rounded">Warning 1</span>
                                <span>→</span>
                                <span class="px-2 py-1 bg-orange-100 rounded">Warning 2</span>
                                <span>→</span>
                                <span class="px-2 py-1 bg-red-100 rounded">Escalation</span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary mt-4">Save SLA Settings</button>
                    </form>
                </div>
                
                <!-- Security Settings Tab -->
                <div id="tab-security" class="tab-pane <?php echo $activeTab === 'security' ? 'active' : ''; ?>">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="tab" value="security">
                        
                        <div class="form-group">
                            <label>Session Lifetime (Minutes)</label>
                            <input type="number" name="session_lifetime" value="<?php echo $settings['session_lifetime'] ?? SESSION_LIFETIME; ?>" min="15" max="480" required>
                            <p class="help-text">How long before inactive users are automatically logged out. Default: 60 minutes.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Max Login Attempts</label>
                            <input type="number" name="max_login_attempts" value="<?php echo $settings['max_login_attempts'] ?? MAX_LOGIN_ATTEMPTS; ?>" min="3" max="20" required>
                            <p class="help-text">Number of failed login attempts before account lockout. Default: 5 attempts.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Account Lockout Duration (Minutes)</label>
                            <input type="number" name="lockout_minutes" value="<?php echo $settings['lockout_minutes'] ?? LOGIN_LOCKOUT_MINUTES; ?>" min="5" max="120" required>
                            <p class="help-text">How long accounts remain locked after max failed attempts. Default: 30 minutes.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Max Reports Per Day (Per User)</label>
                            <input type="number" name="max_reports_per_day" value="<?php echo $settings['max_reports_per_day'] ?? MAX_REPORTS_PER_DAY; ?>" min="1" max="50" required>
                            <p class="help-text">Maximum number of reports a single user can submit in 24 hours. Default: 5 reports.</p>
                        </div>
                        
                        <button type="submit" class="btn-primary">Save Security Settings</button>
                    </form>
                </div>
                
                <!-- Email Settings Tab -->
                <div id="tab-email" class="tab-pane <?php echo $activeTab === 'email' ? 'active' : ''; ?>">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="tab" value="email">
                        
                        <div class="form-group">
                            <label class="flex items-center justify-between">
                                <span>SMTP Enabled</span>
                                <label class="switch">
                                    <input type="checkbox" name="smtp_enabled" <?php echo ($settings['smtp_enabled'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </label>
                            <p class="help-text">Enable email notifications for escalations and alerts.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Host</label>
                            <input type="text" name="smtp_host" value="<?php echo $settings['smtp_host'] ?? ''; ?>" placeholder="smtp.gmail.com">
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Port</label>
                            <input type="number" name="smtp_port" value="<?php echo $settings['smtp_port'] ?? '587'; ?>" placeholder="587">
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Username</label>
                            <input type="text" name="smtp_username" value="<?php echo $settings['smtp_username'] ?? ''; ?>" placeholder="noreply@npf.gov.ng">
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Password</label>
                            <input type="password" name="smtp_password" placeholder="Leave blank to keep current">
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Encryption</label>
                            <select name="smtp_encryption">
                                <option value="tls" <?php echo ($settings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                <option value="ssl" <?php echo ($settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                <option value="none" <?php echo ($settings['smtp_encryption'] ?? '') === 'none' ? 'selected' : ''; ?>>None</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Oversight Body Email</label>
                            <input type="email" name="oversight_email" value="<?php echo $settings['oversight_email'] ?? 'icpc@nigeria.gov.ng'; ?>" placeholder="icpc@nigeria.gov.ng">
                            <p class="help-text">Email address where escalation notifications are sent.</p>
                        </div>
                        
                        <button type="submit" class="btn-primary">Save Email Settings</button>
                    </form>
                </div>
                
                <!-- Backup Settings Tab -->
                <div id="tab-backup" class="tab-pane <?php echo $activeTab === 'backup' ? 'active' : ''; ?>">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="tab" value="backup">
                        
                        <div class="form-group">
                            <label class="flex items-center justify-between">
                                <span>Automatic Backups Enabled</span>
                                <label class="switch">
                                    <input type="checkbox" name="backup_enabled" <?php echo ($settings['backup_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </label>
                            <p class="help-text">Automatically backup database daily.</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Backup Time (UTC)</label>
                            <input type="time" name="backup_time" value="<?php echo $settings['backup_time'] ?? '02:00'; ?>">
                            <p class="help-text">Daily backup execution time (24-hour format).</p>
                        </div>
                        
                        <div class="form-group">
                            <label>Backup Retention (Days)</label>
                            <input type="number" name="backup_retention" value="<?php echo $settings['backup_retention'] ?? '30'; ?>" min="1" max="365">
                            <p class="help-text">How long to keep backup files before automatic deletion.</p>
                        </div>
                        
                        <button type="submit" class="btn-primary">Save Backup Settings</button>
                    </form>
                    
                    <div class="mt-6 pt-6 border-t border-slate-200">
                        <h3 class="font-semibold text-slate-700 mb-3">Manual Backup</h3>
                        <a href="?action=backup&csrf_token=<?php echo generateCSRFToken(); ?>" class="btn-secondary" onclick="return confirm('Create a manual database backup?')">
                            <span class="material-symbols-outlined text-sm align-middle">backup</span> Create Backup Now
                        </a>
                        <p class="help-text mt-2">Creates an immediate SQL dump of the database.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- System Info Card -->
        <div class="mt-6 bg-white border border-slate-200 rounded-lg p-5">
            <h3 class="font-semibold text-primary mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined">info</span>
                System Information
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><span class="font-semibold">PHP Version:</span> <?php echo phpversion(); ?></div>
                <div><span class="font-semibold">MySQL Version:</span> <?php echo $db->getConnection()->getAttribute(PDO::ATTR_SERVER_VERSION); ?></div>
                <div><span class="font-semibold">System Uptime:</span> <?php echo shell_exec('uptime -p') ?: 'N/A'; ?></div>
                <div><span class="font-semibold">Last Cron Run:</span> <?php echo date('Y-m-d H:i:s'); ?></div>
            </div>
        </div>
    </div>
</main>

<script>
    function switchTab(tabId) {
        // Update URL without reload
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.pushState({}, '', url);
        
        // Update tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');
        
        // Update tab panes
        document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));
        document.getElementById(`tab-${tabId}`).classList.add('active');
    }
</script>

</body>
</html>