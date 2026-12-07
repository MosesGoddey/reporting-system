<?php
/**
 * Report Corruption Page - Submit Anonymous Corruption Report
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_error.log');

session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/includes/Report.php';

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'submit_report') {
    try {

        if (!verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid CSRF token');
        }

        $category = sanitize($_POST['category']);
        $agencyOffender = sanitize($_POST['agency_offender']);
        $location = sanitize($_POST['location']);
        $description = sanitize($_POST['description']);

        if (!$category || !$agencyOffender || !$location || !$description) {
            throw new Exception('All required fields must be completed.');
        }

        $evidencePath = null;

        if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] !== UPLOAD_ERR_NO_FILE) {

            error_log("FILE RECEIVED: " . print_r($_FILES['evidence'], true));

            if ($_FILES['evidence']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Upload failed. Error code: ' . $_FILES['evidence']['error']);
            }

            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0777, true);
            }

            if (!is_writable(UPLOAD_DIR)) {
                throw new Exception('Upload directory is not writable');
            }

            error_log("==== FILE DEBUG ====");
error_log(print_r($_FILES, true));
error_log("UPLOAD DIR: " . UPLOAD_DIR);
error_log("DIR EXISTS: " . (is_dir(UPLOAD_DIR) ? 'YES' : 'NO'));
error_log("WRITABLE: " . (is_writable(UPLOAD_DIR) ? 'YES' : 'NO'));

            $upload = Security::uploadFile($_FILES['evidence'], 'report');

            if (!$upload['success']) {
                throw new Exception(implode(', ', $upload['errors']));
            }

            $evidencePath = $upload['path'];

            error_log("UPLOAD SUCCESS: " . $evidencePath);
        }

        $report = new Report();

        $result = $report->create([
            'category' => $category,
            'agency_offender' => $agencyOffender,
            'location' => $location,
            'description' => $description,
            'evidence_path' => $evidencePath
        ]);

        $_SESSION['new_report_id'] = $result['report_id'];

        header('Location: report_confirmation.php');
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
<title><?php echo $pageTitle; ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Poppins:wght@600;700&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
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
                }
            }
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .step-active {
            background-color: #003178;
            color: white;
        }
        .step-completed {
            background-color: #059669;
            color: white;
        }
        .file-drop-area {
            transition: all 0.3s ease;
        }
        .file-drop-area.drag-over {
            border-color: #003178;
            background-color: rgba(0,49,120,0.05);
        }
    </style>
</head>
<body class="bg-background font-body-md text-on-surface flex flex-col min-h-screen">

<?php include 'includes/navbar.php' ?>

<main class="flex-grow py-12">
    <div class="max-w-[1200px] mx-auto px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Main Form Section -->
            <div class="lg:col-span-8">
                <div class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 md:p-8 shadow-sm">
                    
                    <!-- Progress Stepper -->
                    <div class="mb-8">
                        <div class="flex items-center justify-between relative mb-3">
                            <div class="absolute top-1/2 left-0 w-full h-0.5 bg-surface-container z-0 -translate-y-1/2"></div>
                            <div id="step1Indicator" class="relative z-10 flex flex-col items-center w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center font-bold">1</div>
                            <div id="step2Indicator" class="relative z-10 flex flex-col items-center w-10 h-10 rounded-full bg-surface-container text-outline flex items-center justify-center font-bold border border-outline-variant">2</div>
                            <div id="step3Indicator" class="relative z-10 flex flex-col items-center w-10 h-10 rounded-full bg-surface-container text-outline flex items-center justify-center font-bold border border-outline-variant">3</div>
                        </div>
                        <div class="flex justify-between px-2">
                            <span id="step1Label" class="font-caption text-caption text-primary">Incident Details</span>
                            <span id="step2Label" class="font-caption text-caption text-outline">Evidence Upload</span>
                            <span id="step3Label" class="font-caption text-caption text-outline">Verification</span>
                        </div>
                    </div>
                    
                    <!-- Step 1: Incident Details -->
                    <div id="step1" class="step-content">
                        <div class="mb-6">
                            <h2 class="font-h2 text-h2 text-primary mb-2">Step 1: Incident Details</h2>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">Provide as much information as possible to help investigators understand the situation.</p>
                        </div>
                        
                        <div class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="font-label-mono text-label-mono text-on-surface flex items-center gap-2">
                                        <span class="material-symbols-outlined text-sm">category</span>
                                        Category of Misconduct <span class="text-red-500">*</span>
                                    </label>
                                    <select id="category" class="w-full bg-surface border border-outline-variant rounded-lg p-3 focus:border-primary focus:ring-1 focus:ring-primary outline-none text-body-md">
                                        <option value="">Select a category</option>
                                        <option value="Bribery">Bribery</option>
                                        <option value="Embezzlement">Embezzlement</option>
                                        <option value="Procurement_Fraud">Procurement Fraud</option>
                                        <option value="Nepotism">Nepotism</option>
                                        <option value="Extortion">Extortion</option>
                                        <option value="Police_Misconduct">Police Misconduct</option>
                                        <option value="Healthcare_Corruption">Healthcare Corruption</option>
                                        <option value="Education_Corruption">Education Corruption</option>
                                        <option value="Land_Grabbing">Land Grabbing</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="space-y-2">
                                    <label class="font-label-mono text-label-mono text-on-surface flex items-center gap-2">
                                        <span class="material-symbols-outlined text-sm">location_on</span>
                                        Location <span class="text-red-500">*</span>
                                    </label>
                                    <input id="location" type="text" class="w-full bg-surface border border-outline-variant rounded-lg p-3 focus:border-primary focus:ring-1 focus:ring-primary outline-none text-body-md" placeholder="City, State">
                                </div>
                            </div>
                            
                            <div class="space-y-2">
                                <label class="font-label-mono text-label-mono text-on-surface flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm">account_balance</span>
                                    Agency or Offender Name <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline">lock</span>
                                    <input id="agency_offender" type="text" class="w-full bg-surface border border-outline-variant rounded-lg p-3 pl-10 focus:border-primary focus:ring-1 focus:ring-primary outline-none text-body-md" placeholder="Ministry of Works, Lagos State">
                                </div>
                            </div>
                            
                            <div class="space-y-2">
                                <label class="font-label-mono text-label-mono text-on-surface flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm">description</span>
                                    Detailed Description <span class="text-red-500">*</span>
                                </label>
                                <textarea id="description" rows="8" class="w-full bg-surface border border-outline-variant rounded-lg p-3 focus:border-primary focus:ring-1 focus:ring-primary outline-none text-body-md resize-none" placeholder="What happened? Who was involved? If a financial transaction was involved, please state the amount. Include dates, times, and specific department names if possible."></textarea>
                                <p class="text-xs text-slate-400 mt-1">Minimum 50 characters. More detail = higher credibility score</p>
                            </div>
                            
                            <div class="flex justify-end pt-4">
                                <button type="button" onclick="validateAndNext()" class="bg-primary text-on-primary font-button text-button px-6 py-3 rounded-lg hover:bg-primary-container transition-all flex items-center gap-2">
                                    Next Step
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Step 2: Evidence Upload -->
                    <div id="step2" class="step-content" style="display: none;">
                        <div class="mb-6">
                            <h2 class="font-h2 text-h2 text-primary mb-2">Step 2: Evidence Upload</h2>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">Support your report with any relevant documents, photos, or videos.</p>
                        </div>
                        
                        <div class="space-y-6">
                            <div class="border-2 border-dashed border-outline-variant rounded-lg p-8 text-center file-drop-area transition-all cursor-pointer" id="fileDropArea">
                                <span class="material-symbols-outlined text-5xl text-outline mb-3">cloud_upload</span>
                                <p class="text-body-md mb-2">Click to upload or drag and drop</p>
                                <p class="text-caption text-outline">Supported formats: JPG, PNG, PDF, DOC, DOCX (Max 10MB)</p>
<input
    type="file"
    id="evidence"
    name="evidence"
    form="mainForm"
    class="hidden"
    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx"
    onchange="handleFileSelect(this)"
>                            </div>
                            <div id="fileInfo" class="hidden bg-surface-container-low p-3 rounded-lg">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-tertiary">attach_file</span>
                                        <span id="fileName" class="text-sm font-medium"></span>
                                        <span id="fileSize" class="text-xs text-outline"></span>
                                    </div>
                                    <button type="button" onclick="clearFile()" class="text-red-500 hover:text-red-700">
                                        <span class="material-symbols-outlined text-sm">delete</span>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="bg-surface-container-low p-4 rounded-lg">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="material-symbols-outlined text-tertiary">info</span>
                                    <span class="font-button text-button">Tip</span>
                                </div>
                                <p class="text-caption text-on-surface-variant">Evidence significantly increases your report's credibility score. Even without evidence, your report will still be processed.</p>
                            </div>
                            
                            <div class="flex justify-between pt-4">
                                <button type="button" onclick="goToStep(1)" class="bg-surface border border-outline-variant text-on-surface font-button text-button px-6 py-3 rounded-lg hover:bg-surface-container transition-all flex items-center gap-2">
                                    <span class="material-symbols-outlined">arrow_back</span>
                                    Back
                                </button>
                                <button type="button" onclick="goToStep(3)" class="bg-primary text-on-primary font-button text-button px-6 py-3 rounded-lg hover:bg-primary-container transition-all flex items-center gap-2">
                                    Next Step
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Step 3: Verification -->
                    <div id="step3" class="step-content" style="display: none;">
                        <div class="mb-6">
                            <h2 class="font-h2 text-h2 text-primary mb-2">Step 3: Verification</h2>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">Confirm your report details before submission.</p>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data" class="space-y-6" id="mainForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="submit_report">
                            <input type="hidden" name="category" id="final_category">
                            <input type="hidden" name="agency_offender" id="final_agency_offender">
                            <input type="hidden" name="location" id="final_location">
                            <input type="hidden" name="description" id="final_description">
                            
                            <?php if ($error): ?>
                                <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                                    <p class="text-red-700 text-sm"><?php echo htmlspecialchars($error); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="bg-surface-container-low p-4 rounded-lg space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-semibold">Category:</span>
                                    <span id="review_category" class="text-on-surface-variant">-</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-semibold">Location:</span>
                                    <span id="review_location" class="text-on-surface-variant">-</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-semibold">Agency/Offender:</span>
                                    <span id="review_agency" class="text-on-surface-variant">-</span>
                                </div>
                                <div class="pt-2">
                                    <span class="font-semibold">Description Preview:</span>
                                    <p id="review_description" class="text-on-surface-variant text-sm mt-1 line-clamp-3">-</p>
                                </div>
                            </div>
                            
                            <div class="bg-tertiary/10 p-4 rounded-lg">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="material-symbols-outlined text-tertiary">verified</span>
                                    <span class="font-button text-button">Anonymity Guarantee</span>
                                </div>
                                <p class="text-caption text-on-surface-variant">We do not log IP addresses or any identifying information. Your identity is mathematically impossible to recover.</p>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <input type="checkbox" id="truthCheck" class="w-5 h-5" required>
                                <label for="truthCheck" class="text-body-sm">I confirm that this report is truthful to the best of my knowledge.</label>
                            </div>
                            
                            <div class="flex justify-between pt-4">
                                <button type="button" onclick="goToStep(2)" class="bg-surface border border-outline-variant text-on-surface font-button text-button px-6 py-3 rounded-lg hover:bg-surface-container transition-all flex items-center gap-2">
                                    <span class="material-symbols-outlined">arrow_back</span>
                                    Back
                                </button>
                                <button type="submit" class="bg-tertiary text-on-primary font-button text-button px-8 py-3 rounded-lg hover:bg-tertiary/80 transition-all flex items-center gap-2">
                                    <span class="material-symbols-outlined">send</span>
                                    Submit Anonymously
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Side Panel -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Security Card -->
                <div class="bg-white border border-outline-variant rounded-xl p-6 overflow-hidden relative">
                    <div class="absolute top-0 left-0 w-1 bg-primary h-full"></div>
                    <div class="flex items-center gap-4 mb-3">
                        <div class="bg-primary-fixed w-12 h-12 rounded-lg flex items-center justify-center">
                            <span class="material-symbols-outlined text-primary" style="font-variation-settings: 'FILL' 1;">shield_person</span>
                        </div>
                        <h3 class="font-h3 text-h3 text-primary">Security &amp; Privacy</h3>
                    </div>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mb-4">
                        Your safety is our priority. Every report submitted through WhistleTrack Nigeria is protected by military-grade encryption.
                    </p>
                    <ul class="space-y-3">
                        <li class="flex items-start gap-2 font-body-sm text-body-sm">
                            <span class="material-symbols-outlined text-tertiary-container text-lg" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                            <span>Complete anonymity option available</span>
                        </li>
                        <li class="flex items-start gap-2 font-body-sm text-body-sm">
                            <span class="material-symbols-outlined text-tertiary-container text-lg" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                            <span>End-to-end encrypted submission</span>
                        </li>
                        <li class="flex items-start gap-2 font-body-sm text-body-sm">
                            <span class="material-symbols-outlined text-tertiary-container text-lg" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                            <span>Direct line to anti-corruption agents</span>
                        </li>
                    </ul>
                </div>
                
                <!-- Helpful Tips -->
                <div class="bg-surface-container-low rounded-xl p-6">
                    <div class="flex items-center gap-2 mb-3 text-on-surface">
                        <span class="material-symbols-outlined">lightbulb</span>
                        <span class="font-button text-button">Reporting Tips</span>
                    </div>
                    <p class="font-caption text-caption text-on-surface-variant mb-4 leading-relaxed">
                        For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.
                    </p>
                    <div class="relative h-32 rounded-lg overflow-hidden">
                        <img class="w-full h-full object-cover" alt="Government building transparency" src="images (2).jfif">
                        <div class="absolute inset-0 bg-primary/20"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="w-full border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 mt-auto">
    <div class="flex flex-col md:flex-row justify-between items-center py-8 px-8 max-w-[1200px] mx-auto gap-4">
        <div class="font-sans text-xs text-slate-500">
            © 2025 WhistleTrack Nigeria. Securing the future through transparency.
        </div>
        <div class="flex flex-wrap justify-center gap-6">
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Privacy Policy</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Security Commitment</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Whistleblower Pledge</a>
            <a class="font-sans text-xs text-slate-500 hover:text-blue-600 underline decoration-blue-500/30 underline-offset-4" href="#">Contact Support</a>
        </div>
    </div>
</footer>

<script>
    let currentStep = 1;
    
    // File upload handling
    const fileInput = document.getElementById('evidence');
    const fileDropArea = document.getElementById('fileDropArea');
    const fileInfo = document.getElementById('fileInfo');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    
    if (fileDropArea) {
        fileDropArea.addEventListener('click', () => fileInput.click());
        
        fileDropArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileDropArea.classList.add('drag-over');
        });
        
        fileDropArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            fileDropArea.classList.remove('drag-over');
        });
        
        fileDropArea.addEventListener('drop', (e) => {
            e.preventDefault();
            fileDropArea.classList.remove('drag-over');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                updateFileInfo(files[0]);
            }
        });
    }
    
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                updateFileInfo(this.files[0]);
            }
        });
    }
    
    function updateFileInfo(file) {
        const validTypes = ['image/jpeg', 'image/png', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        const maxSize = 10 * 1024 * 1024;
        
        if (!validTypes.includes(file.type)) {
            alert('Invalid file type. Please upload JPG, PNG, PDF, or DOC files.');
            fileInput.value = '';
            fileInfo.classList.add('hidden');
            return;
        }
        
        if (file.size > maxSize) {
            alert('File size exceeds 10MB limit.');
            fileInput.value = '';
            fileInfo.classList.add('hidden');
            return;
        }
        
        fileName.innerText = file.name;
        fileSize.innerText = '(' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        fileInfo.classList.remove('hidden');
    }
    
    function clearFile() {
        fileInput.value = '';
        fileInfo.classList.add('hidden');
    }
    
    function validateAndNext() {
        const category = document.getElementById('category').value;
        const location = document.getElementById('location').value;
        const agency = document.getElementById('agency_offender').value;
        const description = document.getElementById('description').value;
        
        if (!category) {
            alert('Please select a category.');
            return;
        }
        if (!location) {
            alert('Please enter a location.');
            return;
        }
        if (!agency) {
            alert('Please enter the agency or offender name.');
            return;
        }
        if (description.length < 50) {
            alert('Please provide more detail (minimum 50 characters).');
            return;
        }
        
        // Store values for review
        document.getElementById('final_category').value = category;
        document.getElementById('final_agency_offender').value = agency;
        document.getElementById('final_location').value = location;
        document.getElementById('final_description').value = description;
        
        // Update review section
        document.getElementById('review_category').innerText = category;
        document.getElementById('review_location').innerText = location;
        document.getElementById('review_agency').innerText = agency;
        document.getElementById('review_description').innerText = description.substring(0, 200) + (description.length > 200 ? '...' : '');
        
        goToStep(2);
    }
    
    function goToStep(step) {
        currentStep = step;
        
        // Hide all steps
        document.getElementById('step1').style.display = 'none';
        document.getElementById('step2').style.display = 'none';
        document.getElementById('step3').style.display = 'none';
        
        // Show current step
        document.getElementById('step' + currentStep).style.display = 'block';
        
        // Update step indicators
        for (let i = 1; i <= 3; i++) {
            const indicator = document.getElementById('step' + i + 'Indicator');
            const label = document.getElementById('step' + i + 'Label');
            
            indicator.classList.remove('bg-primary', 'text-white', 'bg-surface-container', 'text-outline', 'border', 'border-outline-variant', 'bg-tertiary');
            label.classList.remove('text-primary', 'text-outline', 'text-tertiary');
            
            if (i < currentStep) {
                indicator.innerHTML = '✓';
                indicator.classList.add('bg-tertiary', 'text-white');
                label.classList.add('text-tertiary');
            } else if (i === currentStep) {
                indicator.innerHTML = i;
                indicator.classList.add('bg-primary', 'text-white');
                label.classList.add('text-primary');
            } else {
                indicator.innerHTML = i;
                indicator.classList.add('bg-surface-container', 'text-outline', 'border', 'border-outline-variant');
                label.classList.add('text-outline');
            }
        }
        
        // Scroll to top of form
        document.querySelector('.bg-surface-container-lowest').scrollIntoView({ behavior: 'smooth' });
    }
    
    // Form submission validation - NO file manipulation needed
    document.getElementById('mainForm')?.addEventListener('submit', function(e) {
        const truthCheck = document.getElementById('truthCheck');
        if (!truthCheck.checked) {
            e.preventDefault();
            alert('Please confirm that your report is truthful.');
            return false;
        }
        return true;
    });
</script>
</body>
</html>