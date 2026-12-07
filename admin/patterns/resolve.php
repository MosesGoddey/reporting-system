<?php
/**
 * Resolve Pattern Alert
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

requireLogin();

$patternId = (int)($_GET['id'] ?? 0);
if (!$patternId) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance();
$pattern = $db->fetchOne("SELECT * FROM pattern_alerts WHERE id = ?", [$patternId]);

if (!$pattern) {
    header('Location: index.php?error=notfound');
    exit;
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token');
        }
        
        $resolutionNotes = trim($_POST['resolution_notes']);
        
        if (empty($resolutionNotes)) {
            throw new Exception('Please provide resolution notes');
        }
        
        $db->execute(
            "UPDATE pattern_alerts SET status = 'resolved', resolution_note = CONCAT(IFNULL(resolution_note, ''), ?), resolved_at = NOW(), updated_at = NOW() WHERE id = ?",
            ["\n[Resolved: " . date('Y-m-d H:i:s') . " by " . $_SESSION['username'] . "]\n" . $resolutionNotes, $patternId]
        );
        
        logAudit("Resolved pattern alert #{$patternId}");
        $success = "Pattern alert resolved successfully!";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Resolve Pattern | ' . ucwords(str_replace('_', ' ', $pattern['pattern_type']));
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Officer';
$userAvatar = "https://ui-avatars.com/api/?background=0a2647&color=f59e0b&name=" . urlencode($userName);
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
    body { background: #f9f9f9; }
    .form-card { background: white; border-radius: 16px; border: 1px solid #e5e7eb; max-width: 600px; margin: 0 auto; }
    .btn-primary { background: #059669; color: white; padding: 12px 24px; border-radius: 8px; font-weight: 600; width: 100%; }
</style>
</head>
<body>

<aside class="h-screen w-64 fixed left-0 top-0 border-r border-slate-200 bg-slate-50 flex flex-col py-6 z-50">
    <div class="px-6 mb-8"><h1 class="text-2xl font-black text-primary">NPF Integrity</h1></div>
</aside>

<header class="fixed top-0 right-0 left-64 h-16 bg-white border-b border-slate-200 z-40 flex justify-between items-center px-8">
    <h1 class="text-xl font-bold text-primary">Resolve Pattern Alert</h1>
    <a href="view.php?id=<?php echo $patternId; ?>" class="text-slate-500">← Back to Pattern</a>
</header>

<main class="ml-64 pt-20 min-h-screen pb-16">
    <div class="max-w-[600px] mx-auto px-6">
        <div class="form-card overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-[#059669] to-[#047857]">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-white text-3xl">check_circle</span>
                    <div>
                        <h1 class="text-xl font-bold text-white">Resolve Pattern Alert</h1>
                        <p class="text-xs text-white/70"><?php echo htmlspecialchars($pattern['entity_name']); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <?php if ($success): ?>
                    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded mb-6">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-green-500">check_circle</span>
                            <?php echo $success; ?>
                        </div>
                    </div>
                    <a href="view.php?id=<?php echo $patternId; ?>" class="block w-full text-center py-3 bg-primary text-white rounded-lg">← Back to Pattern</a>
                <?php else: ?>
                    
                    <?php if ($error): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded mb-6">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-4 p-3 bg-slate-50 rounded-lg">
                        <p class="text-sm"><strong>Pattern Type:</strong> <?php echo ucwords(str_replace('_', ' ', $pattern['pattern_type'])); ?></p>
                        <p class="text-sm mt-1"><strong>Entity:</strong> <?php echo htmlspecialchars($pattern['entity_name']); ?></p>
                        <p class="text-sm mt-1"><strong>Total Reports:</strong> <?php echo $pattern['report_count']; ?></p>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-5">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Resolution Notes <span class="text-red-500">*</span></label>
                            <textarea name="resolution_notes" rows="5" class="w-full p-3 border border-slate-300 rounded-lg" placeholder="Document the actions taken, outcomes, and any recommendations..." required></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary hover:bg-[#047857] transition-colors">Resolve Pattern Alert</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

</body>
</html>