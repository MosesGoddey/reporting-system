<?php
require_once __DIR__ . '/../config/config.php';

// Start session securely
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$pageTitle = 'Report Corruption Anonymously';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Anti-Corruption Reporting System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f4f4f4;
        }
        
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 2rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .anonymity-pledge {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 4px;
        }
        
        .anonymity-pledge h3 {
            color: #856404;
            margin-bottom: 0.5rem;
        }
        
        .anonymity-pledge p {
            color: #856404;
            font-weight: 500;
        }
        
        .definition-section {
            background: white;
            padding: 3rem 2rem;
            margin: 2rem 0;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .definition-section h2 {
            color: #1e3c72;
            margin-bottom: 1.5rem;
            font-size: 2rem;
        }
        
        .definition-box {
            background: #f8f9fa;
            border-left: 4px solid #1e3c72;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-radius: 4px;
        }
        
        .definition-box h3 {
            color: #1e3c72;
            margin-bottom: 1rem;
        }
        
        .definition-box p {
            font-size: 1.05rem;
            line-height: 1.8;
        }
        
        .report-form {
            background: white;
            padding: 3rem 2rem;
            margin: 2rem 0;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .required {
            color: #dc3545;
        }
        
        .form-group input[type="text"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        .form-group textarea {
            min-height: 200px;
            resize: vertical;
        }
        
        .form-group input[type="file"] {
            width: 100%;
            padding: 0.5rem;
            border: 2px dashed #ddd;
            border-radius: 4px;
            background: #f8f9fa;
        }
        
        .help-text {
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.25rem;
        }
        
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: #1e3c72;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #2a5298;
        }
        
        .btn-secondary {
            background: #6c757d;
            margin-left: 1rem;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .trust-badges {
            background: #e9ecef;
            padding: 2rem;
            text-align: center;
            margin: 2rem 0;
            border-radius: 8px;
        }
        
        .trust-badges h3 {
            margin-bottom: 1rem;
            color: #1e3c72;
        }
        
        .badges {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 2rem;
        }
        
        .badge {
            background: white;
            padding: 1rem;
            border-radius: 4px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .footer {
            background: #1e3c72;
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }
        
        .footer a {
            color: #ffc107;
            text-decoration: none;
        }
        
        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🛡️ Anti-Corruption Reporting System</h1>
            <p>Report bribery, embezzlement, procurement fraud, healthcare corruption, education corruption,
            land grabbing, and all other forms of public sector abuse — safely and anonymously.</p>
        </div>
    </div>
    
    <div class="container">
        <div class="anonymity-pledge">
            <h3>🔒 Our Anonymity Guarantee</h3>
            <p>We do not log IP addresses. We do not track you. We do not store any identifying information. 
            Your identity is mathematically impossible to recover. All sensitive data is encrypted with military-grade AES-256 encryption.</p>
        </div>
        
        <div class="definition-section">
            <h2>What Can You Report?</h2>
            <p style="color:#666; margin-bottom:2rem; font-size:1.05rem;">
                This system handles <strong>all forms of corruption</strong> — in government offices, hospitals, schools,
                courts, procurement processes, land registries, and public utilities. You do not need to have witnessed
                a crime by police officers. Any public official or institution abusing power can be reported here.
            </p>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1.25rem; margin-bottom:2rem;">
                <div class="definition-box" style="margin-bottom:0;">
                    <h3>💰 Bribery &amp; Extortion</h3>
                    <p>A tax official demands money before processing your company registration. A passport officer refuses
                    to issue your document without an unofficial "processing fee." A customs officer extorts cash at the border.</p>
                    <p style="margin-top:0.75rem; font-size:0.9rem; color:#555;"><em>Report as: Bribery or Extortion</em></p>
                </div>
                <div class="definition-box" style="margin-bottom:0;">
                    <h3>🏗️ Procurement Fraud</h3>
                    <p>A local government chairman awards a road construction contract to his relative's company at three times
                    the market rate. The contractor collects payment but abandons the project after two weeks.</p>
                    <p style="margin-top:0.75rem; font-size:0.9rem; color:#555;"><em>Report as: Procurement Fraud</em></p>
                </div>
                <div class="definition-box" style="margin-bottom:0;">
                    <h3>🏥 Healthcare Corruption</h3>
                    <p>A hospital staff member diverts government-supplied drugs and vaccines to a private pharmacy for personal
                    profit. Patients are told drugs are "out of stock" but they are available elsewhere for a price.</p>
                    <p style="margin-top:0.75rem; font-size:0.9rem; color:#555;"><em>Report as: Healthcare Corruption</em></p>
                </div>
                <div class="definition-box" style="margin-bottom:0;">
                    <h3>🎓 Education Corruption</h3>
                    <p>A school principal collects UBEC or SUBEB funds meant for building renovation but does no work.
                    A university lecturer demands money or sexual favors in exchange for passing grades.</p>
                    <p style="margin-top:0.75rem; font-size:0.9rem; color:#555;"><em>Report as: Education Corruption</em></p>
                </div>
                <div class="definition-box" style="margin-bottom:0;">
                    <h3>💸 Embezzlement of Public Funds</h3>
                    <p>A state pension board official steals from retirees' pension funds. A ministry accountant
                    creates ghost workers on the payroll and collects their salaries. Federal allocations disappear.</p>
                    <p style="margin-top:0.75rem; font-size:0.9rem; color:#555;"><em>Report as: Embezzlement</em></p>
                </div>
                <div class="definition-box" style="margin-bottom:0;">
                    <h3>🏠 Land Grabbing &amp; Nepotism</h3>
                    <p>A land registry official fraudulently transfers community land to a connected individual.
                    A government agency director hires only family members for positions requiring open competition.</p>
                    <p style="margin-top:0.75rem; font-size:0.9rem; color:#555;"><em>Report as: Land Grabbing or Nepotism</em></p>
                </div>
            </div>

            <div style="background:#e8f4fd; border-left:4px solid #1e3c72; padding:1.25rem; border-radius:4px;">
                <strong style="color:#1e3c72;">Any other abuse of public office?</strong>
                <span style="color:#333;"> Use the <em>"Other"</em> category.
                If a public official used their position to harm you, cheat you, or steal from you or from the public —
                it belongs here. This platform covers EFCC, ICPC, and CCB mandates.</span>
            </div>
        </div>
        
        <div class="report-form">
            <h2>Submit a Corruption Report</h2>
            <p style="margin-bottom: 0.75rem; color: #666;">
                All fields marked with <span class="required">*</span> are required.
                You can report corruption in <strong>any government ministry, department, agency, public institution,
                school, hospital, court, or utility company</strong> — not limited to law enforcement.
            </p>
            <p style="margin-bottom: 2rem; color: #666;">
                Provide as much detail as possible. Your report is fully anonymous — we do not store your identity.
            </p>
            
            <form action="submit_report.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="category">Type of Corruption <span class="required">*</span></label>
                    <select name="category" id="category" required>
                        <option value="">-- Select the Type of Corruption --</option>
                        <option value="Bribery">Bribery (demanding or paying unofficial fees)</option>
                        <option value="Embezzlement">Embezzlement (stealing public/government funds)</option>
                        <option value="Procurement_Fraud">Procurement Fraud (inflated or fake contracts)</option>
                        <option value="Extortion">Extortion (threats or pressure to pay money)</option>
                        <option value="Nepotism">Nepotism (favoritism in hiring or appointments)</option>
                        <option value="Healthcare_Corruption">Healthcare Corruption (diverted drugs, fake services)</option>
                        <option value="Education_Corruption">Education Corruption (stolen school funds, exam fraud)</option>
                        <option value="Land_Grabbing">Land Grabbing (fraudulent land allocation)</option>
                        <option value="Police_Misconduct">Police / Security Agency Misconduct</option>
                        <option value="Other">Other Corruption (describe in detail below)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="agency_offender">Agency/Individual Involved <span class="required">*</span></label>
                    <input type="text" name="agency_offender" id="agency_offender" required
                           placeholder="e.g., Kogi State Universal Basic Education Board, Dr. Aminu Bello">
                    <small class="help-text">Name of the ministry, agency, department, company, or individual responsible for the corrupt act</small>
                </div>
                
                <div class="form-group">
                    <label for="location">Location <span class="required">*</span></label>
                    <input type="text" name="location" id="location" required
                           placeholder="e.g., Abuja, Lagos, Kano">
                    <small class="help-text">City or state where the incident occurred</small>
                </div>
                
                <div class="form-group">
                    <label for="description">Detailed Description <span class="required">*</span></label>
                    <textarea name="description" id="description" required
                              placeholder="Example: On 14th June 2025, I visited the State Ministry of Works in Lokoja to collect payment for a completed contract worth ₦2.5 million. The director (name: Emmanuel Obi) demanded I pay 20% of the contract value before releasing the payment voucher. He mentioned the money was for 'processing.' I have a voice recording of this conversation..."></textarea>
                    <small class="help-text">
                        <strong>Tip:</strong> Include specific details like exact dates, amounts in Naira, full names of persons involved,
                        location of the incident, and reference numbers (contract numbers, receipt numbers, case files).
                        More detail increases your report's credibility score and helps investigators act faster.
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="evidence">Upload Evidence (Optional but Recommended)</label>
                    <input type="file" name="evidence" id="evidence" accept="<?php echo implode(',', array_map(function($ext) { return '.' . $ext; }, ALLOWED_EXTENSIONS)); ?>">
                    <small class="help-text">
                        Supported: Images (JPG, PNG), Documents (PDF, DOC, DOCX, XLS, XLSX), Videos (MP4, MOV, AVI). 
                        Max 10MB. <strong>Evidence significantly increases credibility score.</strong>
                    </small>
                </div>
                
                <div style="margin-top: 2rem;">
                    <button type="submit" class="btn">Submit Report Anonymously</button>
                    <a href="track.php" class="btn btn-secondary">Track Existing Report</a>
                </div>
            </form>
        </div>
        
        <div class="trust-badges">
            <h3>Recognized Standards & Compliance</h3>
            <div class="badges">
                <div class="badge">✓ Open Government Partnership (OGP) Compliant</div>
                <div class="badge">✓ ICPC Whistleblower Protection Guidelines</div>
                <div class="badge">✓ NEITI Transparency Standards Reference</div>
                <div class="badge">✓ AES-256 Military-Grade Encryption</div>
                <div class="badge">✓ EFCC / ICPC / CCB Integration</div>
                <div class="badge">✓ Civil Society Monitoring Enabled</div>
            </div>
        </div>

        <!-- Portal Access Links -->
        <div style="background: white; padding: 2rem; margin: 2rem 0; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
            <h3 style="color: #1e3c72; margin-bottom: 1.5rem; font-size: 1.5rem;">System Portals</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <a href="../agency/login.php" style="display:block; padding:1.25rem; background:#f0fdf4; border: 2px solid #bbf7d0; border-radius:8px; text-decoration:none; color:#166534; font-weight:600;">
                    🏛️ Agency Portal<br><span style="font-size:0.8rem; font-weight:400; color:#4ade80;">EFCC · ICPC · CCB · Oversight Bodies</span>
                </a>
                <a href="../cso/login.php" style="display:block; padding:1.25rem; background:#faf5ff; border: 2px solid #e9d5ff; border-radius:8px; text-decoration:none; color:#6b21a8; font-weight:600;">
                    🤝 CSO Portal<br><span style="font-size:0.8rem; font-weight:400; color:#a855f7;">Civil Society Monitoring</span>
                </a>
                <a href="legal_protection.php" style="display:block; padding:1.25rem; background:#eff6ff; border: 2px solid #bfdbfe; border-radius:8px; text-decoration:none; color:#1e40af; font-weight:600;">
                    🛡️ Whistleblower Rights<br><span style="font-size:0.8rem; font-weight:400; color:#60a5fa;">Legal protection information</span>
                </a>
                <a href="about.php" style="display:block; padding:1.25rem; background:#f8fafc; border: 2px solid #e2e8f0; border-radius:8px; text-decoration:none; color:#334155; font-weight:600;">
                    ℹ️ About This System<br><span style="font-size:0.8rem; font-weight:400; color:#94a3b8;">Features & objectives</span>
                </a>
            </div>
        </div>
    </div>

    <div class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Anti-Corruption Reporting System, Nigeria. All reports are kept for 10 years minimum.</p>
            <p style="margin-top: 0.5rem;">
                <a href="track.php">Track Report</a> |
                <a href="public_dashboard.php">Public Dashboard</a> |
                <a href="legal_protection.php">Whistleblower Rights</a> |
                <a href="about.php">About</a> |
                <a href="../agency/login.php">Agency Portal</a> |
                <a href="../cso/login.php">CSO Portal</a> |
                <a href="/admin/login.php">Staff Login</a>
            </p>
        </div>
    </div>
</body>
</html>
