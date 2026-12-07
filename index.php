<?php
/**
 * Public Homepage - Report Corruption Anonymously
 * Nigeria Police Force - Integrity & Transparency Commission
 */

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log errors to file
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_error.log');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/includes/Report.php';

$pageTitle = 'Anti-Corruption Reporting System | Nigeria';
$error = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_report') {
    try {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception('Invalid security token. Please refresh the page and try again.');
        }
        
        if (!Security::checkRateLimit('submit_report', MAX_REPORTS_PER_DAY, 24)) {
            throw new Exception('You have reached the daily limit of ' . MAX_REPORTS_PER_DAY . ' reports.');
        }
        
        $required = ['category', 'agency_offender', 'location', 'description'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception('Please fill in all required fields.');
            }
        }
        
        $category = sanitize($_POST['category']);
        $agencyOffender = sanitize($_POST['agency_offender']);
        $location = sanitize($_POST['location']);
        $description = sanitize($_POST['description']);
        
        $validCategories = ['Bribery', 'Embezzlement', 'Procurement_Fraud', 'Nepotism', 'Extortion', 
                            'Police_Misconduct', 'Healthcare_Corruption', 'Education_Corruption', 
                            'Land_Grabbing', 'Other'];
        
        if (!in_array($category, $validCategories)) {
            throw new Exception('Invalid category selected.');
        }
        
        if (strlen($description) < 50) {
            throw new Exception('Please provide more detail (minimum 50 characters).');
        }
        
        $evidencePath = null;
        if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = Security::uploadFile($_FILES['evidence'], 'temp');
            if (!$upload['success']) {
                throw new Exception('File upload failed: ' . implode(', ', $upload['errors']));
            }
            $evidencePath = $upload['path'];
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
        $_SESSION['credibility_score'] = $result['credibility'];
        
        header('Location: report_confirmation.php');
        exit;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get live stats from database
$db = Database::getInstance();
$stats = [];

$result = $db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE MONTH(submitted_at) = MONTH(NOW()) AND YEAR(submitted_at) = YEAR(NOW())");
$stats['this_month'] = number_format($result['total']) ?: '0';

$result = $db->fetchOne("SELECT COUNT(*) as total FROM reports WHERE status = 'Closed'");
$stats['resolved'] = number_format($result['total']) ?: '0';

$result = $db->fetchOne("SELECT COUNT(DISTINCT agency_offender) as total FROM reports");
$stats['agencies'] = number_format($result['total']) ?: '0';

$result = $db->fetchOne("SELECT AVG(DATEDIFF(updated_at, submitted_at)) as avg_days FROM reports WHERE status = 'Closed' AND updated_at IS NOT NULL");
$stats['avg_resolution'] = round($result['avg_days'] ?? 0);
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
/* ============================================
   ANTI-CORRUPTION REPORTING SYSTEM - NIGERIA
   COMPLETE STYLESHEET
   ============================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: #f5f7fa;
    color: #1a202c;
    line-height: 1.6;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* Theme Colors */
:root {
    --npf-blue: #0a2647;
    --npf-blue-light: #144272;
    --npf-blue-dark: #051a33;
    --npf-gold: #f59e0b;
    --npf-gold-light: #fbbf24;
    --npf-gold-dark: #d97706;
    --npf-green: #059669;
    --npf-green-light: #d1fae5;
    --npf-red: #dc2626;
    --npf-red-light: #fee2e2;
    --white: #ffffff;
    --gray-50: #f9fafb;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --gray-600: #4b5563;
    --gray-700: #374151;
    --gray-800: #1f2937;
    --gray-900: #111827;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* ============================================
   HEADER & NAVIGATION
   ============================================ */

.navbar {
    background: var(--white);
    border-bottom: 1px solid var(--gray-200);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    height: 70px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.nav-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}

.logo-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--npf-blue), var(--npf-blue-light));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.logo-icon .material-symbols-outlined {
    color: var(--npf-gold);
    font-size: 24px;
}

.logo-text h1 {
    font-size: 18px;
    font-weight: 800;
    color: var(--npf-blue);
}

.logo-text p {
    font-size: 10px;
    color: var(--npf-gold);
    font-weight: 600;
}

.nav-menu {
    display: flex;
    align-items: center;
    gap: 28px;
    list-style: none;
}

.nav-menu a {
    color: var(--gray-600);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: color 0.2s;
}

.nav-menu a:hover {
    color: var(--npf-blue);
}

.nav-btn {
    border: 2px solid var(--npf-blue);
    color: var(--npf-blue);
    padding: 8px 20px;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.2s;
}

.nav-btn:hover {
    background: var(--npf-blue);
    color: white;
}

.menu-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    color: var(--npf-blue);
}

/* Desktop Navigation */
.nav-logo {
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.nav-logo-icon {
    font-size: 28px;
    color: var(--npf-blue);
}

.nav-logo-text {
    font-size: 18px;
    font-weight: 800;
    color: var(--npf-blue);
}

.nav-logo-text span {
    color: var(--npf-gold);
}

.nav-desktop {
    display: flex;
    align-items: center;
    gap: 32px;
}

.nav-link {
    font-size: 14px;
    font-weight: 500;
    color: var(--gray-600);
    text-decoration: none;
    transition: color 0.2s;
    padding: 8px 0;
}

.nav-link:hover {
    color: var(--npf-blue);
}

.nav-link.active {
    color: var(--npf-blue);
    font-weight: 600;
    border-bottom: 2px solid var(--npf-blue);
}

.nav-login-btn {
    background: linear-gradient(135deg, var(--npf-blue), var(--npf-blue-dark));
    color: white;
    padding: 8px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s;
}

.nav-login-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 49, 120, 0.3);
}

/* Mobile Menu */
.mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    color: var(--npf-blue);
}

.nav-mobile {
    display: none;
    background: var(--white);
    border-top: 1px solid var(--gray-200);
}

.nav-mobile.open {
    display: block;
}

.nav-mobile-items {
    display: flex;
    flex-direction: column;
    padding: 16px;
    gap: 8px;
}

.nav-mobile-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 12px;
    color: var(--gray-600);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
}

.nav-mobile-link:hover {
    background: var(--gray-50);
    color: var(--npf-blue);
}

.nav-mobile-link.active {
    background: rgba(10, 38, 71, 0.05);
    color: var(--npf-blue);
}

.nav-mobile-divider {
    height: 1px;
    background: var(--gray-200);
    margin: 12px 0;
}

.nav-mobile-login {
    background: var(--npf-blue);
    color: white !important;
    justify-content: center;
}

.nav-mobile-login:hover {
    background: var(--npf-blue-dark);
}

/* Hero Section */
.hero {
    background: linear-gradient(135deg, var(--npf-blue) 0%, var(--npf-blue-light) 100%);
    padding: 120px 0 80px;
    position: relative;
    overflow: hidden;
    margin-top: 70px;
}

.hero-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
    position: relative;
    z-index: 1;
}

.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(245, 158, 11, 0.15);
    color: var(--npf-gold-light);
    padding: 8px 20px;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 24px;
}

.hero-title {
    color: white;
    font-size: 48px;
    font-weight: 800;
    line-height: 1.15;
    margin-bottom: 20px;
}

.hero-title .highlight {
    color: var(--npf-gold-light);
}

.hero-subtitle {
    color: rgba(255,255,255,0.9);
    font-size: 18px;
    margin-bottom: 32px;
    max-width: 500px;
}

.hero-actions {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
}

.btn-primary {
    background: var(--npf-gold);
    color: var(--npf-blue-dark);
    padding: 14px 32px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 15px;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
}

.btn-primary:hover {
    background: var(--npf-gold-dark);
    transform: translateY(-2px);
}

.btn-secondary {
    background: transparent;
    border: 2px solid var(--npf-gold-light);
    color: var(--npf-gold-light);
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    transition: all 0.3s;
}

.btn-secondary:hover {
    background: rgba(245, 158, 11, 0.1);
    transform: translateY(-2px);
}

.hero-visual {
    position: relative;
}

.hero-visual img {
    width: 100%;
    border-radius: 16px;
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.4);
}

.encryption-tag {
    position: absolute;
    bottom: -20px;
    left: -20px;
    background: var(--white);
    padding: 14px 20px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 12px;
}

.encryption-icon {
    width: 44px;
    height: 44px;
    background: var(--npf-green-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.encryption-strong {
    font-size: 13px;
    font-weight: 700;
    color: var(--npf-blue);
}

/* Trust Strip */
.trust-strip {
    background: var(--white);
    border-bottom: 1px solid var(--gray-200);
    padding: 16px 0;
}

.trust-items {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 40px;
}

.trust-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 600;
    color: var(--gray-700);
}

.trust-check {
    color: var(--npf-green);
    font-weight: 700;
}

.trust-badge {
    font-size: 10px;
    font-weight: 700;
    background: var(--npf-green-light);
    color: var(--npf-green);
    padding: 3px 8px;
    border-radius: 4px;
    margin-left: 6px;
}

/* Pledge Section */
.pledge-section {
    padding: 28px 0;
    background: #f0fdf4;
}

.pledge-card {
    background: var(--white);
    border-radius: 16px;
    padding: 28px 32px;
    display: flex;
    align-items: center;
    gap: 24px;
    border-left: 5px solid var(--npf-gold);
}

.pledge-icon {
    width: 60px;
    height: 60px;
    background: var(--npf-green-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.pledge-icon .material-symbols-outlined {
    font-size: 32px;
    color: var(--npf-green);
}

.pledge-title {
    color: var(--npf-blue);
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 6px;
}

.pledge-desc {
    color: var(--gray-600);
    font-size: 14px;
    line-height: 1.7;
}

/* Definitions */
.definitions {
    padding: 70px 0;
}

.section-header {
    text-align: center;
    margin-bottom: 48px;
}

.section-header h2 {
    font-size: 34px;
    font-weight: 800;
    color: var(--npf-blue);
}

.section-header .divider {
    width: 60px;
    height: 4px;
    background: var(--npf-gold);
    margin: 16px auto 0;
}

.def-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
}

.def-card {
    background: var(--white);
    border-radius: 20px;
    padding: 32px;
    border: 1px solid var(--gray-200);
    display: flex;
    gap: 24px;
    transition: all 0.3s;
}

.def-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.1);
}

.def-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.def-icon.victim {
    background: rgba(10, 38, 71, 0.1);
}

.def-icon.beneficiary {
    background: rgba(5, 150, 105, 0.1);
}

.def-icon .material-symbols-outlined {
    font-size: 32px;
}

.def-card h3 {
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 12px;
}

.def-card.victim h3 {
    color: var(--npf-blue);
}

.def-card.beneficiary h3 {
    color: var(--npf-green);
}

.def-card p {
    color: var(--gray-600);
    font-size: 15px;
    line-height: 1.7;
    margin-bottom: 12px;
}

/* How It Works */
.how-it-works {
    background: var(--gray-50);
    padding: 70px 0;
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 40px;
}

.step-card {
    text-align: center;
    padding: 24px;
}

.step-circle {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--npf-blue), var(--npf-blue-light));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    color: white;
}

.step-circle .material-symbols-outlined {
    font-size: 36px;
}

.step-card h4 {
    font-size: 20px;
    font-weight: 700;
    color: var(--gray-800);
    margin-bottom: 12px;
}

.step-card p {
    color: var(--gray-500);
    font-size: 14px;
}

/* Stats Section */
.stats-section {
    background: linear-gradient(135deg, var(--npf-blue), var(--npf-blue-dark));
    padding: 60px 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
    text-align: center;
}

.stat-number {
    font-size: 44px;
    font-weight: 800;
    color: var(--npf-gold-light);
    margin-bottom: 8px;
}

.stat-label {
    font-size: 13px;
    color: rgba(255,255,255,0.7);
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* CTA Section */
.cta-section {
    padding: 70px 0;
    text-align: center;
    background: #f0fdf4;
}

.cta-section h2 {
    font-size: 34px;
    font-weight: 800;
    color: var(--npf-blue);
    margin-bottom: 16px;
}

.cta-section p {
    color: var(--gray-600);
    font-size: 18px;
    margin-bottom: 32px;
}

.btn-cta {
    background: var(--npf-blue);
    color: white;
    padding: 14px 36px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 16px;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
}

.btn-cta:hover {
    background: var(--npf-blue-light);
    transform: translateY(-2px);
}

/* Footer */
.footer {
    background: var(--gray-900);
    color: white;
    padding: 48px 0 32px;
    margin-top: auto;
}

.footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 48px;
    margin-bottom: 40px;
}

.footer-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
}

.footer-brand .material-symbols-outlined {
    font-size: 28px;
    color: var(--npf-gold);
}

.footer-brand span {
    font-size: 18px;
    font-weight: 700;
}

.footer-about {
    color: var(--gray-400);
    font-size: 14px;
    line-height: 1.7;
}

.footer h5 {
    color: var(--npf-gold-light);
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    margin-bottom: 20px;
}

.footer ul {
    list-style: none;
}

.footer ul li {
    margin-bottom: 12px;
}

.footer ul li a {
    color: var(--gray-400);
    text-decoration: none;
    font-size: 14px;
    transition: color 0.2s;
}

.footer ul li a:hover {
    color: white;
}

.footer-bottom {
    border-top: 1px solid rgba(255,255,255,0.1);
    padding-top: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--gray-500);
    font-size: 13px;
}

.footer-social {
    display: flex;
    gap: 20px;
}

.footer-social .material-symbols-outlined {
    cursor: pointer;
    transition: color 0.2s;
}

.footer-social .material-symbols-outlined:hover {
    color: var(--npf-gold-light);
}

/* Modal */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.6);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(4px);
}

.modal-overlay.active {
    display: flex;
}

.modal-box {
    background: var(--white);
    border-radius: 20px;
    width: 90%;
    max-width: 640px;
    max-height: 85vh;
    overflow-y: auto;
    animation: modalIn 0.3s ease;
}

@keyframes modalIn {
    from {
        transform: translateY(-30px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    background: var(--npf-blue);
    color: white;
    padding: 20px 28px;
    border-radius: 20px 20px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 20px;
    font-weight: 700;
}

.modal-close {
    background: none;
    border: none;
    color: white;
    font-size: 28px;
    cursor: pointer;
}

.modal-body {
    padding: 28px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-weight: 600;
    font-size: 14px;
    color: var(--gray-700);
    margin-bottom: 8px;
}

.required-star {
    color: var(--npf-red);
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid var(--gray-300);
    border-radius: 10px;
    font-family: inherit;
    font-size: 14px;
    background: var(--gray-50);
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--npf-blue);
    box-shadow: 0 0 0 3px rgba(10, 38, 71, 0.1);
    background: white;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.help-text {
    font-size: 12px;
    color: var(--gray-400);
    margin-top: 6px;
    display: block;
}

.checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 24px 0;
}

.btn-submit {
    background: var(--npf-blue);
    color: white;
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-submit:hover {
    background: var(--npf-blue-light);
}

.alert-error {
    background: var(--npf-red-light);
    border-left: 4px solid var(--npf-red);
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 24px;
    color: #991b1b;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Responsive */
@media (max-width: 968px) {
    .hero-grid {
        grid-template-columns: 1fr;
        text-align: center;
    }
    .hero-subtitle {
        margin-left: auto;
        margin-right: auto;
    }
    .hero-actions {
        justify-content: center;
    }
    .def-grid {
        grid-template-columns: 1fr;
    }
    .steps-grid {
        grid-template-columns: 1fr;
    }
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 32px;
    }
}

@media (max-width: 640px) {
    .menu-toggle,
    .mobile-menu-btn {
        display: block;
    }
    .nav-menu,
    .nav-desktop {
        display: none;
    }
    .hero-title {
        font-size: 32px;
    }
    .stats-grid {
        grid-template-columns: 1fr;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
    .pledge-card {
        flex-direction: column;
        text-align: center;
    }
    .def-card {
        flex-direction: column;
        text-align: center;
    }
    .encryption-tag {
        left: 50%;
        transform: translateX(-50%);
        bottom: -25px;
        white-space: nowrap;
    }
    .footer-bottom {
        flex-direction: column;
        gap: 16px;
        text-align: center;
    }
}
</style>
</head>
<body>

<?php include 'includes/navbar.php' ?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <div class="hero-grid">
            <div class="hero-text">
                <div class="hero-badge">
                    <span class="material-symbols-outlined">verified</span>
                    Official Anti-Corruption Reporting Portal
                </div>
                <h1 class="hero-title">Report Corruption<br><span class="highlight">in Any Sector</span><br>Anonymously</h1>
                <p class="hero-subtitle">Fight bribery, embezzlement, procurement fraud, healthcare theft, education corruption, and all other abuses of public office — safely and anonymously.</p>
                <div class="hero-actions">
                    <button class="btn-primary"> <a href="report.php" style="color: inherit; text-decoration: none;">Report Now</a>
                    
                        <span class="material-symbols-outlined">arrow_forward</span>
                    </button>
                    <a href="track.php" class="btn-secondary">
                        <span class="material-symbols-outlined">search</span>
                        Track Report
                    </a>
                </div>
            </div>
            <div class="hero-visual">
                <div style="width:100%; height:400px; border-radius:16px; background:linear-gradient(135deg,#0d2f5e 0%,#1a4a8a 50%,#0d7a3e 100%); display:flex; flex-direction:column; align-items:center; justify-content:center; gap:20px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.4);">
                    <div style="display:flex; gap:16px; flex-wrap:wrap; justify-content:center; padding:0 20px;">
                        <div style="background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:12px; padding:16px 20px; text-align:center; min-width:120px;">
                            <div style="font-size:2rem; color:#fbbf24; font-weight:800;">EFCC</div>
                            <div style="font-size:11px; color:rgba(255,255,255,0.7); margin-top:4px;">Integrated</div>
                        </div>
                        <div style="background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:12px; padding:16px 20px; text-align:center; min-width:120px;">
                            <div style="font-size:2rem; color:#fbbf24; font-weight:800;">ICPC</div>
                            <div style="font-size:11px; color:rgba(255,255,255,0.7); margin-top:4px;">Connected</div>
                        </div>
                        <div style="background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:12px; padding:16px 20px; text-align:center; min-width:120px;">
                            <div style="font-size:2rem; color:#fbbf24; font-weight:800;">CCB</div>
                            <div style="font-size:11px; color:rgba(255,255,255,0.7); margin-top:4px;">Monitored</div>
                        </div>
                    </div>
                    <p style="color:rgba(255,255,255,0.8); font-size:13px; text-align:center; padding:0 24px;">Nigeria's three anti-corruption agencies receive and respond to escalated reports</p>
                </div>
                <div class="encryption-tag">
                    <div class="encryption-icon">
                        <span class="material-symbols-outlined">verified_user</span>
                    </div>
                    <div>
                        <div class="encryption-text">Secure Anti-Corruption Portal</div>
                        <div class="encryption-strong">AES-256 ENCRYPTED</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Trust Strip -->
<div class="trust-strip">
    <div class="container">
        <div class="trust-items">
            <div class="trust-item"><span class="trust-check">✓</span> EFCC Mandate <span class="trust-badge">INTEGRATED</span></div>
            <div class="trust-item"><span class="trust-check">✓</span> ICPC Compliant <span class="trust-badge">APPROVED</span></div>
            <div class="trust-item"><span class="trust-check">✓</span> CCB Oversight <span class="trust-badge">MONITORED</span></div>
            <div class="trust-item"><span class="trust-check">✓</span> Whistleblower Policy 2016 <span class="trust-badge">PROTECTED</span></div>
        </div>
    </div>
</div>

<!-- Pledge Section -->
<div class="pledge-section">
    <div class="container">
        <div class="pledge-card">
            <div class="pledge-icon">
                <span class="material-symbols-outlined">security</span>
            </div>
            <div>
                <div class="pledge-title">🔒 Whistleblower Protection Pledge</div>
                <p class="pledge-desc">We do not log IP addresses. We do not track you. Your identity is mathematically impossible to recover. All reports are encrypted with AES-256 military-grade encryption. You are protected under the ICPC Act 2000, EFCC Act 2004, and the Federal Government Whistleblower Policy 2016.</p>
            </div>
        </div>
    </div>
</div>

<!-- Definition Cards -->
<section class="definitions">
    <div class="container">
        <div class="section-header">
            <h2>What Can You Report?</h2>
            <div class="divider"></div>
            <p>Any abuse of public office — in any ministry, agency, school, hospital, or government institution</p>
        </div>
        <div class="def-grid">
            <div class="def-card victim">
                <div class="def-icon victim">
                    <span class="material-symbols-outlined">person</span>
                </div>
                <div>
                    <h3>For Victims (Citizens)</h3>
                    <p>Have you paid a bribe to a civil servant? Been denied healthcare because you refused to "tip" staff? Lost a contract to a politically connected company? Watched public funds get stolen? Your identity is fully protected while you report it.</p>
                    <span class="note">⚠️ Examples: bribery in government offices, embezzlement, nepotism in hiring, procurement fraud, land grabbing</span>
                </div>
            </div>
            <div class="def-card beneficiary">
                <div class="def-icon beneficiary">
                    <span class="material-symbols-outlined">groups</span>
                </div>
                <div>
                    <h3>For Society (Beneficiaries)</h3>
                    <p>A corruption-free government means public funds reach schools, hospitals, and roads — not private pockets. Every report filed here creates an auditable, permanent record that anti-corruption agencies can act on.</p>
                    <span class="note">✅ Benefits: better public services, accountable officials, EFCC/ICPC prosecution of offenders</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="how-it-works">
    <div class="container">
        <div class="section-header">
            <h2>How the System Works</h2>
            <div class="divider"></div>
            <p>From anonymous submission to agency investigation and public accountability</p>
        </div>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-circle">
                    <span class="material-symbols-outlined">description</span>
                </div>
                <h4>1. Submit Your Report</h4>
                <p>Describe the corruption, name the agency or individual, and upload any evidence. Your identity is never recorded — no IP addresses, no names.</p>
            </div>
            <div class="step-card">
                <div class="step-circle">
                    <span class="material-symbols-outlined">account_balance</span>
                </div>
                <h4>2. Agency Investigation</h4>
                <p>The relevant agency (EFCC, ICPC, or CCB) is formally notified and must acknowledge within 48 hours, file interim findings within 14 days, and submit a final report within 30 days.</p>
            </div>
            <div class="step-card">
                <div class="step-circle">
                    <span class="material-symbols-outlined">trending_up</span>
                </div>
                <h4>3. Track & Escalate</h4>
                <p>Monitor progress using your Case ID. If the agency fails to respond, the system automatically escalates and flags the delay on the public transparency dashboard.</p>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['this_month']; ?></div>
                <div class="stat-label">Reports This Month</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['resolved']; ?></div>
                <div class="stat-label">Cases Resolved</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($stats['avg_resolution']); ?>d</div>
                <div class="stat-label">Avg Resolution Time</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['agencies']; ?></div>
                <div class="stat-label">Agencies Monitored</div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<div class="cta-section">
    <div class="container">
        <h2>Join the Fight Against Corruption in Nigeria</h2>
        <p>Every anonymous report you file creates a permanent, auditable record that holds public officials accountable.</p>
        <button class="btn-cta">
            <span class="material-symbols-outlined">edit</span>
        <a href="report.php" style="color: inherit; text-decoration: none;">Submit Reports</a>        </button>
        
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="footer-brand">
                    <span class="material-symbols-outlined">gavel</span>
                    <span>Anti-Corruption Reporting System</span>
                </div>
                <p class="footer-about">A Web-Based Anti-Corruption Reporting Platform for Nigeria. Integrating EFCC, ICPC, and CCB oversight to ensure public sector accountability and whistleblower protection.</p>
                <div class="footer-contact">
                    <span class="material-symbols-outlined" style="font-size: 16px;">location_on</span>
                    Federal Republic of Nigeria
                </div>
            </div>
            <div>
                <h5>Quick Links</h5>
                <ul>
                    <li><a href="report.php">Report Corruption</a></li>
                    <li><a href="track.php">Track Your Report</a></li>
                    <li><a href="public/public_dashboard.php">Public Dashboard</a></li>
                    <li><a href="public/legal_protection.php">Whistleblower Rights</a></li>
                    <li><a href="public/about.php">About This System</a></li>
                </ul>
            </div>
            <div>
                <h5>Portals</h5>
                <ul>
                    <li><a href="agency/login.php">Agency Portal (EFCC/ICPC/CCB)</a></li>
                    <li><a href="cso/login.php">CSO Monitoring Portal</a></li>
                    <li><a href="admin/login.php">Admin Portal</a></li>
                    <li><a href="staff/login.php">Staff Portal</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?php echo date('Y'); ?> Anti-Corruption Reporting System, Nigeria. All reports retained for 10 years minimum.</span>
            <div class="footer-social">
                <span class="material-symbols-outlined">facebook</span>
                <span class="material-symbols-outlined">share</span>
                <span class="material-symbols-outlined">mail</span>
            </div>
        </div>
    </div>
</footer>

<!-- Report Modal -->
<div class="modal-overlay" id="reportModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>
                <span class="material-symbols-outlined">flag</span>
                Submit Corruption Report
            </h3>
            <button class="modal-close" onclick="closeReportForm()">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="submit_report">
            <div class="modal-body">
                <?php if ($error): ?>
                    <div class="alert-error">
                        <span class="material-symbols-outlined">error</span>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Type of Corruption <span class="required-star">*</span></label>
                        <select name="category" required>
                            <option value="">-- Select Category --</option>
                            <option value="Bribery">Bribery (unofficial fee demands)</option>
                            <option value="Embezzlement">Embezzlement (stolen public funds)</option>
                            <option value="Procurement_Fraud">Procurement Fraud (inflated contracts)</option>
                            <option value="Extortion">Extortion (threats to pay money)</option>
                            <option value="Nepotism">Nepotism (favoritism in appointments)</option>
                            <option value="Healthcare_Corruption">Healthcare Corruption</option>
                            <option value="Education_Corruption">Education Corruption</option>
                            <option value="Land_Grabbing">Land Grabbing</option>
                            <option value="Police_Misconduct">Police / Security Agency Misconduct</option>
                            <option value="Other">Other Corruption</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Agency / Individual Involved <span class="required-star">*</span></label>
                        <input type="text" name="agency_offender" placeholder="e.g., Ministry of Finance, Dr. Emeka Okafor" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Location of Incident <span class="required-star">*</span></label>
                        <input type="text" name="location" placeholder="e.g., Lagos, Abuja, Port Harcourt" required>
                    </div>
                    <div class="form-group">
                        <label>Upload Evidence</label>
                        <input type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        <span class="help-text">Photos, videos, documents (Max 10MB)</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Detailed Description <span class="required-star">*</span></label>
                    <textarea name="description" rows="6" placeholder="Provide a detailed account: date, time, location, who was involved, what happened, any amounts of money, witnesses. More detail increases your report's credibility score." required></textarea>
                    <span class="help-text">Minimum 50 characters. More detail = higher credibility score</span>
                </div>
                
                <div class="checkbox-wrap">
                    <input type="checkbox" id="truthCheck" required>
                    <label for="truthCheck">I confirm that this report is truthful to the best of my knowledge.</label>
                </div>
                
                <button type="submit" class="btn-submit">
                    <span class="material-symbols-outlined">send</span>
                    Submit Anonymous Report
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let reportModal;
    
    function openReportForm() {
        reportModal = document.getElementById('reportModal');
        reportModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeReportForm() {
        reportModal.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    function toggleMenu() {
        const mobileMenu = document.getElementById('mobileMenuPanel');
        if (mobileMenu) {
            mobileMenu.classList.toggle('open');
        }
    }
    
    window.onclick = function(e) {
        if (e.target === reportModal) {
            closeReportForm();
        }
    }
    
    <?php if ($error): ?>
    document.addEventListener('DOMContentLoaded', function() {
        openReportForm();
    });
    <?php endif; ?>
</script>
</body>
</html>