<?php
/**
 * Update Report Status - Staff Portal
 * Update status of assigned reports with notes and timeline tracking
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
require_once __DIR__ . '/../includes/Report.php';

$reportId = $_GET['id'] ?? '';
if (empty($reportId)) {
    header('Location: reports.php');
    exit;
}

$db = Database::getInstance();
$reportModel = new Report();
$report = $reportModel->getByReportId($reportId);

if (!$report || $report['assigned_to'] != $_SESSION['user_id']) {
    header('Location: reports.php?error=unauthorized');
    exit;
}

$error = null;
$success = null;

// Get status update history
$statusHistory = $db->fetchAll("
    SELECT status, note, created_by, created_at
    FROM report_timeline 
    WHERE report_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
", [$reportId]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $newStatus = $_POST['status'] ?? '';
        $note = trim($_POST['note'] ?? '');
        $isPublic = isset($_POST['is_public']) ? 1 : 0;
        
        $validStatuses = ['Pending', 'Under_Review', 'Investigation', 'Awaiting_Agency_Response', 'Closed'];
        if (!in_array($newStatus, $validStatuses)) {
            throw new Exception('Invalid status selected');
        }
        
        // Add public/private flag to note
        if ($isPublic) {
            $note = "[PUBLIC NOTE] " . $note;
        }
        
        $reportModel->updateStatus($reportId, $newStatus, $note, $_SESSION['username']);
        
        // Log the update
        logAudit("Updated status of report {$reportId} to {$newStatus}", $reportId);
        
        $success = "Report status updated successfully!";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userRank = $_SESSION['rank'] ?? 'Staff Investigator';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
$daysOpen = floor((time() - strtotime($report['submitted_at'])) / 86400);
$isOverdue = $daysOpen > 7 && $report['status'] != 'Closed';

$pageTitle = 'Update Status | NPF Staff';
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
                        "warning": "#f59e0b",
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
        .status-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #d97706; }
        .status-Under_Review { background: #dbeafe; color: #2563eb; }
        .status-Investigation { background: #e0e7ff; color: #4f46e5; }
        .status-Awaiting_Agency_Response { background: #fef3c7; color: #d97706; }
        .status-Closed { background: #d1fae5; color: #059669; }
        .timeline-item { position: relative; padding-bottom: 16px; border-left: 2px solid #e5e7eb; margin-left: 20px; padding-left: 24px; }
        .timeline-item::before { content: ''; position: absolute; left: -6px; top: 0; width: 12px; height: 12px; background: #003178; border-radius: 50%; border: 2px solid white; }
        .timeline-item.public::before { background: #059669; }
        .form-card { transition: all 0.2s; }
        .form-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    </style>
</head>
<body class="font-body-md text-on-surface">

<!-- SideNavBar Component -->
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
        <a href="update_status.php" class="flex items-center gap-3 px-3 py-2.5 bg-blue-100 text-primary font-semibold border-r-4 border-primary transition-all duration-200">
            <span class="material-symbols-outlined">update</span>
            <span class="font-body-sm">Update Status</span>
        </a>
        <a href="credibility.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
            <span class="material-symbols-outlined">analytics</span>
            <span class="font-body-sm">Credibility Scores</span>
        </a>
        <a href="profile.php" class="flex items-center gap-3 px-3 py-2.5 text-slate-600 hover:bg-slate-100 hover:pl-4 transition-all duration-200">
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
            <h1 class="text-xl font-bold text-primary">Update Report Status</h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right">
                <p class="font-body-sm font-semibold text-on-surface"><?php echo htmlspecialchars($userName); ?></p>
                <p class="text-[10px] uppercase font-bold text-slate-500"><?php echo htmlspecialchars($userRank); ?></p>
            </div>
            <img class="w-10 h-10 rounded-full object-cover border border-slate-200" src="<?php echo $userAvatar; ?>" alt="Profile">
        </div>
    </header>

    <div class="p-8 max-w-[1400px] mx-auto space-y-8">
        
        <!-- Page Header -->
        <div>
            <h2 class="font-h1 text-primary">Update Case Status</h2>
            <p class="font-body-lg text-on-surface-variant">Change the status of your assigned report and add progress notes</p>
        </div>

        <!-- Success/Error Message -->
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

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- Main Form Column -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Report Information Card -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden form-card">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">info</span>
                            Case Information
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <p class="text-xs text-slate-500">Report ID</p>
                                <p class="font-mono text-lg font-bold text-primary"><?php echo htmlspecialchars($report['report_id']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Current Status</p>
                                <p><span class="status-badge status-<?php echo $report['status']; ?>"><?php echo str_replace('_', ' ', $report['status']); ?></span></p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-slate-500">Category</p>
                                <p class="font-semibold"><?php echo str_replace('_', ' ', $report['category']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Location</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($report['location']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Days Open</p>
                                <p class="font-semibold <?php echo $isOverdue ? 'text-red-600' : 'text-slate-700'; ?>">
                                    <?php echo $daysOpen; ?> days
                                    <?php if ($isOverdue): ?>
                                        <span class="text-xs text-red-500 ml-1">(Overdue)</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Credibility Score</p>
                                <p class="font-semibold"><?php echo $report['report_credibility_score'] ?? 'N/A'; ?>/100</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Update Status Form -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden form-card">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">edit_note</span>
                            Update Status
                        </h3>
                    </div>
                    <div class="p-6">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="mb-5">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">New Status</label>
                                <select name="status" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                    <option value="Pending" <?php echo $report['status'] == 'Pending' ? 'selected' : ''; ?>>📋 Pending - Awaiting initial review</option>
                                    <option value="Under_Review" <?php echo $report['status'] == 'Under_Review' ? 'selected' : ''; ?>>🔍 Under Review - Being examined</option>
                                    <option value="Investigation" <?php echo $report['status'] == 'Investigation' ? 'selected' : ''; ?>>🕵️ Investigation - Active inquiry</option>
                                    <option value="Awaiting_Agency_Response" <?php echo $report['status'] == 'Awaiting_Agency_Response' ? 'selected' : ''; ?>>⏳ Awaiting Agency Response</option>
                                    <option value="Closed" <?php echo $report['status'] == 'Closed' ? 'selected' : ''; ?>>✅ Closed - Case resolved</option>
                                </select>
                            </div>
                            
                            <div class="mb-5">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Status Note / Update</label>
                                <textarea name="note" rows="4" class="w-full p-3 border border-slate-200 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Describe the reason for status change, actions taken, or any relevant updates..."></textarea>
                                <p class="text-xs text-slate-400 mt-1">Add details about this update (e.g., "Evidence reviewed, witnesses contacted")</p>
                            </div>
                            
                            <div class="mb-6">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input type="checkbox" name="is_public" class="w-4 h-4 text-primary rounded border-slate-300 focus:ring-primary">
                                    <span class="text-sm text-slate-600">Make this note visible to the complainant (public tracking page)</span>
                                </label>
                            </div>
                            
                            <div class="flex gap-3">
                                <button type="submit" class="flex-1 bg-primary text-white px-6 py-3 rounded-lg font-semibold hover:bg-primary/90 transition-colors flex items-center justify-center gap-2">
                                    <span class="material-symbols-outlined">save</span>
                                    Update Status
                                </button>
                                <a href="view_report.php?id=<?php echo urlencode($reportId); ?>" class="px-6 py-3 border border-slate-300 text-slate-600 rounded-lg font-semibold hover:bg-slate-50 transition-colors flex items-center gap-2">
                                    <span class="material-symbols-outlined">cancel</span>
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sidebar Column -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Status Timeline -->
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                        <h3 class="font-bold text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined">timeline</span>
                            Status Timeline
                        </h3>
                    </div>
                    <div class="p-6 max-h-96 overflow-y-auto">
                        <?php if (empty($statusHistory)): ?>
                            <div class="text-center py-8 text-slate-500">
                                <span class="material-symbols-outlined text-4xl mb-2">schedule</span>
                                <p>No status updates yet</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($statusHistory as $history): ?>
                                <?php 
                                    $isPublicNote = strpos($history['note'], '[PUBLIC NOTE]') !== false;
                                    $displayNote = str_replace('[PUBLIC NOTE]', '', $history['note']);
                                ?>
                                <div class="timeline-item <?php echo $isPublicNote ? 'public' : ''; ?>">
                                    <div class="flex justify-between items-start flex-wrap gap-2 mb-1">
                                        <span class="font-semibold text-sm"><?php echo str_replace('_', ' ', $history['status']); ?></span>
                                        <span class="text-xs text-slate-400"><?php echo timeAgo($history['created_at']); ?></span>
                                    </div>
                                    <?php if ($displayNote): ?>
                                        <p class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($displayNote); ?></p>
                                        <?php if ($isPublicNote): ?>
                                            <p class="text-xs text-green-600 mt-1 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-xs">public</span>
                                                Visible to complainant
                                            </p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <p class="text-xs text-slate-400 mt-1">by <?php echo htmlspecialchars($history['created_by'] ?? 'System'); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Status Flow Guide -->
                <div class="bg-blue-50 rounded-xl border border-blue-200 p-5">
                    <h4 class="font-semibold text-primary mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined">account_tree</span>
                        Status Flow Guide
                    </h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-yellow-500"></div><span class="text-slate-600"><strong class="text-yellow-700">Pending</strong> → Initial receipt, awaiting review</span></div>
                        <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-blue-500"></div><span class="text-slate-600"><strong class="text-blue-700">Under Review</strong> → Being examined by staff</span></div>
                        <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-purple-500"></div><span class="text-slate-600"><strong class="text-purple-700">Investigation</strong> → Active inquiry in progress</span></div>
                        <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-orange-500"></div><span class="text-slate-600"><strong class="text-orange-700">Awaiting Response</strong> → Waiting for agency feedback</span></div>
                        <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-green-500"></div><span class="text-slate-600"><strong class="text-green-700">Closed</strong> → Case resolved and archived</span></div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-blue-200">
                        <p class="text-xs text-slate-500 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">info</span>
                            Public notes are visible on the tracking page. Internal notes are staff-only.
                        </p>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <h4 class="font-semibold text-primary mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined">bolt</span>
                        Quick Actions
                    </h4>
                    <div class="space-y-2">
                        <a href="view_report.php?id=<?php echo urlencode($reportId); ?>" class="flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition-colors">
                            <span class="text-sm">View Full Report</span>
                            <span class="material-symbols-outlined text-sm">visibility</span>
                        </a>
                        <a href="credibility.php" class="flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition-colors">
                            <span class="text-sm">View Credibility Analysis</span>
                            <span class="material-symbols-outlined text-sm">analytics</span>
                        </a>
                        <a href="reports.php" class="flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition-colors">
                            <span class="text-sm">Back to My Reports</span>
                            <span class="material-symbols-outlined text-sm">arrow_back</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="w-full border-t border-slate-200 bg-white mt-8">
        <div class="flex flex-col md:flex-row justify-between items-center py-6 px-8 max-w-[1400px] mx-auto gap-4">
            <p class="text-xs text-slate-500">© <?php echo date('Y'); ?> NPF Integrity Commission • Staff Portal</p>
            <div class="flex gap-6">
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Privacy Policy</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Security Commitment</a>
                <a class="text-xs text-slate-500 hover:text-blue-600" href="#">Contact Support</a>
            </div>
        </div>
    </footer>
</main>

</body>
</html>