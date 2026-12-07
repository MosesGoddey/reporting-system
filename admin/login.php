<?php
/**
 * Staff Login Page - NPF Staff Portal
 * WhistleTrack Nigeria Staff Authentication
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in as staff
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Redirect admin to admin panel
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: ../admin/index.php');
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/User.php';

$error = null;
$message = null;

// Check for logout message
if (isset($_GET['message']) && $_GET['message'] === 'loggedout') {
    $message = 'You have been successfully logged out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh the page.');
        }
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember_me']) ? true : false;
        
        if (empty($username) || empty($password)) {
            throw new Exception('Please enter username and password');
        }
        
        $db = Database::getInstance();
        
        // Get user from database
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE username = ? AND is_active = 1",
            [$username]
        );
        
        if (!$user) {
            throw new Exception('Invalid username or password');
        }
        
        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $minutes = ceil((strtotime($user['locked_until']) - time()) / 60);
            throw new Exception("Account locked. Try again in {$minutes} minutes.");
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $attempts = ($user['login_attempts'] ?? 0) + 1;
            
            if ($attempts >= 5) {
                $lockUntil = date('Y-m-d H:i:s', strtotime('+30 minutes'));
                $db->execute(
                    "UPDATE users SET login_attempts = ?, locked_until = ? WHERE id = ?",
                    [$attempts, $lockUntil, $user['id']]
                );
                throw new Exception('Too many failed attempts. Account locked for 30 minutes.');
            } else {
                $db->execute(
                    "UPDATE users SET login_attempts = ? WHERE id = ?",
                    [$attempts, $user['id']]
                );
            }
            throw new Exception('Invalid username or password');
        }
        
        // Reset login attempts and update last login
        $db->execute(
            "UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?",
            [$user['id']]
        );
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Set remember me cookie (30 days)
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expiry = time() + (86400 * 30);
            setcookie('remember_token', $token, $expiry, '/', '', false, true);
            // Store token in database (optional)
            $db->execute("UPDATE users SET remember_token = ? WHERE id = ?", [password_hash($token, PASSWORD_DEFAULT), $user['id']]);
        }
        
        // Log audit
        $db->execute(
            "INSERT INTO audit_logs (staff_username, action, created_at) VALUES (?, 'Staff logged in', NOW())",
            [$user['username']]
        );
        
        // Redirect based on role
        if ($user['role'] === 'admin') {
            header('Location: ../admin/index.php');
        } else {
            header('Location: index.php');
        }
        exit;
        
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
<title>Staff Login | WhistleTrack Nigeria</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-error-container": "#93000a",
                        "tertiary": "#003f0b",
                        "on-primary-fixed": "#001945",
                        "tertiary-fixed": "#a3f69c",
                        "surface-container": "#eeeeee",
                        "secondary": "#005db7",
                        "inverse-surface": "#2f3131",
                        "inverse-primary": "#b0c6ff",
                        "primary-fixed-dim": "#b0c6ff",
                        "outline": "#737783",
                        "on-tertiary-fixed-variant": "#005312",
                        "error-container": "#ffdad6",
                        "secondary-container": "#64a1ff",
                        "outline-variant": "#c3c6d4",
                        "on-background": "#1a1c1c",
                        "on-error": "#ffffff",
                        "on-tertiary": "#ffffff",
                        "on-primary-fixed-variant": "#00429c",
                        "surface-container-lowest": "#ffffff",
                        "surface": "#f9f9f9",
                        "primary-container": "#0d47a1",
                        "on-secondary-container": "#003670",
                        "on-secondary-fixed-variant": "#00468c",
                        "secondary-fixed": "#d6e3ff",
                        "tertiary-fixed-dim": "#88d982",
                        "surface-tint": "#2b5bb5",
                        "primary": "#003178",
                        "on-secondary": "#ffffff",
                        "surface-dim": "#dadada",
                        "tertiary-container": "#005914",
                        "secondary-fixed-dim": "#a9c7ff",
                        "error": "#ba1a1a",
                        "background": "#f9f9f9",
                        "primary-fixed": "#d9e2ff",
                        "on-tertiary-fixed": "#002204",
                        "surface-variant": "#e2e2e2",
                        "on-primary-container": "#a1bbff",
                        "surface-container-high": "#e8e8e8",
                        "surface-container-highest": "#e2e2e2",
                        "surface-container-low": "#f3f3f3",
                        "inverse-on-surface": "#f1f1f1",
                        "surface-bright": "#f9f9f9",
                        "on-surface-variant": "#434652",
                        "on-secondary-fixed": "#001b3d",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-tertiary-container": "#7ecf79"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "container-max": "1200px",
                        "unit": "8px",
                        "md": "24px",
                        "lg": "40px",
                        "sm": "12px",
                        "xs": "4px",
                        "xl": "64px",
                        "gutter": "24px"
                    },
                    "fontFamily": {
                        "caption": ["Inter"],
                        "h2": ["Poppins"],
                        "body-lg": ["Inter"],
                        "h3": ["Poppins"],
                        "label-mono": ["JetBrains Mono"],
                        "body-sm": ["Inter"],
                        "h1": ["Poppins"],
                        "button": ["Inter"],
                        "body-md": ["Inter"]
                    },
                    "fontSize": {
                        "caption": ["12px", {"lineHeight": "1.2", "letterSpacing": "0.05em", "fontWeight": "500"}],
                        "h2": ["32px", {"lineHeight": "1.3", "fontWeight": "600"}],
                        "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                        "h3": ["24px", {"lineHeight": "1.4", "fontWeight": "600"}],
                        "label-mono": ["14px", {"lineHeight": "1.2", "fontWeight": "500"}],
                        "body-sm": ["14px", {"lineHeight": "1.5", "fontWeight": "400"}],
                        "h1": ["40px", {"lineHeight": "1.2", "fontWeight": "700"}],
                        "button": ["16px", {"lineHeight": "1", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}]
                    }
                },
            },
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .login-card-shadow {
            box-shadow: 0 12px 32px -8px rgba(0, 0, 0, 0.08);
        }
        .password-toggle {
            transition: all 0.2s ease;
        }
    </style>
</head>
<body class="bg-background font-body-md text-on-surface flex flex-col min-h-screen">

<!-- TopNavBar Suppression: Page is Transactional/Login -->
<main class="flex-grow flex items-center justify-center px-6 py-12">
    <div class="w-full max-w-[440px]">
        
        <?php if ($message): ?>
            <div class="mb-4 p-3 bg-green-50 border-l-4 border-green-500 rounded-lg">
                <p class="text-green-700 text-sm"><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mb-4 p-3 bg-red-50 border-l-4 border-red-500 rounded-lg">
                <p class="text-red-700 text-sm"><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Login Card -->
        <div class="bg-surface-container-lowest login-card-shadow border border-outline-variant rounded-xl overflow-hidden">
            <div class="p-8">
                <!-- Brand Identity -->
                <div class="flex flex-col items-center mb-8">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="material-symbols-outlined text-primary text-3xl" style="font-variation-settings: 'FILL' 1;">shield_with_heart</span>
                        <span class="font-h2 text-h3 text-primary tracking-tight">WhistleTrack Nigeria</span>
                    </div>
                    <h1 class="font-body-md text-body-sm uppercase tracking-[0.2em] text-outline font-semibold">Staff Portal</h1>
                </div>
                
                <form method="POST" class="space-y-5">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <!-- Username Field -->
                    <div class="space-y-2">
                        <label class="font-caption text-caption text-on-surface-variant ml-1" for="username">Staff ID / Username</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <span class="material-symbols-outlined text-outline group-focus-within:text-primary">person</span>
                            </div>
                            <input class="block w-full pl-10 pr-3 py-3 bg-surface border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-all font-body-md placeholder:text-outline-variant" 
                                   id="username" 
                                   name="username" 
                                   placeholder="Enter your credentials" 
                                   required 
                                   type="text"
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="space-y-2">
                        <div class="flex justify-between items-center px-1">
                            <label class="font-caption text-caption text-on-surface-variant" for="password">Secure Password</label>
                            <a class="font-caption text-caption text-primary hover:underline decoration-primary/30" href="forgot_password.php">Forgot password?</a>
                        </div>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <span class="material-symbols-outlined text-outline group-focus-within:text-primary" style="font-variation-settings: 'FILL' 1;">lock</span>
                            </div>
                            <input class="block w-full pl-10 pr-10 py-3 bg-surface border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-all font-body-md placeholder:text-outline-variant" 
                                   id="password" 
                                   name="password" 
                                   placeholder="••••••••" 
                                   required 
                                   type="password">
                            <button class="password-toggle absolute inset-y-0 right-0 pr-3 flex items-center text-outline hover:text-primary transition-colors" 
                                    type="button" 
                                    onclick="togglePassword()">
                                <span class="material-symbols-outlined">visibility</span>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Options -->
                    <div class="flex items-center py-2">
                        <input class="h-4 w-4 text-primary focus:ring-primary border-outline-variant rounded" 
                               id="remember_me" 
                               name="remember_me" 
                               type="checkbox">
                        <label class="ml-2 block font-body-sm text-on-surface-variant" for="remember_me">
                            Remember this workstation
                        </label>
                    </div>
                    
                    <!-- Submit Button -->
                    <button class="w-full bg-primary text-on-primary font-button text-button py-4 rounded-lg hover:bg-primary-container hover:text-on-primary-container transition-all flex items-center justify-center gap-2 shadow-sm active:scale-[0.98]" 
                            type="submit">
                        <span class="material-symbols-outlined text-xl">login</span>
                        Secure Login
                    </button>
                </form>
            </div>
            
            <!-- Security Notice -->
            <div class="bg-surface-container px-8 py-4 border-t border-outline-variant flex items-start gap-3">
                <span class="material-symbols-outlined text-error text-xl mt-0.5">gavel</span>
                <p class="font-caption text-[11px] leading-relaxed text-on-surface-variant">
                    <span class="font-bold text-on-surface">STAFF SECURITY NOTICE:</span> All actions performed within this portal are logged and monitored. Unauthorized access or abuse of whistleblower data leads to immediate prosecution under the Anti-Corruption Act.
                </p>
            </div>
        </div>
        
        <!-- Support Link -->
        <div class="mt-6 text-center">
            <p class="font-body-sm text-outline">
                Trouble logging in? 
                <a class="text-primary font-medium hover:underline" href="#" onclick="return false;">Contact System Admin</a>
            </p>
            <p class="font-body-sm text-outline mt-2">
                <a href="../index.php" class="text-primary hover:underline">← Back to Public Portal</a>
            </p>
        </div>
    </div>
</main>

<!-- Shared Footer -->
<footer class="w-full border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 mt-auto">
    <div class="flex flex-col md:flex-row justify-between items-center py-8 px-8 max-w-[1200px] mx-auto gap-4">
        <p class="font-sans text-xs text-slate-500">
            © <?php echo date('Y'); ?> WhistleTrack Nigeria. Securing the future through transparency.
        </p>
        <div class="flex gap-6">
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Privacy Policy</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Security Commitment</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Whistleblower Pledge</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 transition-colors underline decoration-blue-500/30 underline-offset-4" href="#">Contact Support</a>
        </div>
    </div>
</footer>

<script>
    // Toggle password visibility
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleButton = document.querySelector('.password-toggle .material-symbols-outlined');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleButton.textContent = 'visibility_off';
        } else {
            passwordInput.type = 'password';
            toggleButton.textContent = 'visibility';
        }
    }
    
    // Add focus styles to inputs
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('ring-2', 'ring-primary/20');
        });
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('ring-2', 'ring-primary/20');
        });
    });
</script>
</body>
</html>