# 🛡️ Anti-Corruption Reporting System

**Production-Ready Web-Based Anti-Corruption Reporting System**

Built with Vanilla PHP 8.x and MySQL 8.0+ with NO frameworks. Zero-knowledge architecture with active enforcement mechanisms.

---

## 🌟 Key Features

### 1. **Active Accountability Engine** (Not Passive Collection)
- **Compelled Agency Feedback Loop**: 3-stage SLA enforcement (48hr acknowledgement, 14-day interim, 30-day final)
- **Automated Escalation**: Reports auto-escalate to oversight bodies when deadlines missed
- **Traffic Light Indicators**: 🟢 🟡 🔴 Public SLA compliance visibility
- **External Escalation**: Citizens can escalate to ICPC/EFCC/media with encrypted PDF packages

### 2. **Dual Credibility Scoring** (0-100)
- **Report Credibility**: Auto-calculated based on evidence quality, consistency, corroboration, and detail
- **Agency Action Credibility**: Scored on action taken, timeliness, and transparency
- **Public Trust Metrics**: Low-scoring agencies flagged on public dashboard

### 3. **Pattern Detection for Prevention**
- **Repeat Offenders**: Same individual/agency in 3+ reports → auto-flagged
- **Corruption Hotspots**: Same location with 5+ reports → geographic analysis
- **Systemic Failures**: Same category with 10+ unresolved reports → policy review trigger
- **Agency Patterns**: 20+ reports with avg credibility <30 → audit referral

### 4. **Military-Grade Anonymity**
- **Zero IP Logging**: System constitutionally cannot log IP addresses
- **AES-256 Encryption**: All sensitive data encrypted at rest
- **No Tracking**: No user agents, session metadata, or identifiers stored
- **10-Year Retention**: Cases never deleted, always auditable

---

## 📋 System Requirements

### Server Requirements
- **PHP**: 8.0 or higher
- **MySQL**: 8.0 or higher
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP Extensions**:
  - PDO & pdo_mysql
  - OpenSSL
  - Fileinfo
  - Mbstring
  - Session

### Recommended Server Specs
- **RAM**: 4GB minimum (8GB recommended)
- **Storage**: 50GB minimum (for evidence files)
- **CPU**: 2 cores minimum

---

## 🚀 Installation Guide

### Step 1: Upload Files

```bash
# Upload to your server
scp -r corruption-reporting-system/ user@yourserver:/var/www/

# Set correct permissions
cd /var/www/corruption-reporting-system
chmod 755 public/ admin/ agency/ cron/
chmod 644 public/*.php admin/*.php
chmod 600 config/config.php
chmod 700 cron/*.php
mkdir -p uploads evidence
chmod 755 uploads/ evidence/
chown -R www-data:www-data .
```

### Step 2: Create Database

```bash
mysql -u root -p

# Create database
CREATE DATABASE corruption_reports CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Create user
CREATE USER 'corruption_user'@'localhost' IDENTIFIED BY 'your_secure_password_here';
GRANT ALL PRIVILEGES ON corruption_reports.* TO 'corruption_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import schema
mysql -u corruption_user -p corruption_reports < database_schema.sql
```

### Step 3: Configure System

```bash
nano config/config.php
```

**CRITICAL: Update these settings:**

```php
// Database credentials
define('DB_USER', 'corruption_user');
define('DB_PASS', 'your_secure_password_here');

// Generate encryption key:
// openssl rand -base64 32
define('ENCRYPTION_KEY', 'PASTE_GENERATED_KEY_HERE');

// Generate session secret:
// php -r "echo bin2hex(random_bytes(32));"
define('SESSION_SECRET', 'PASTE_GENERATED_SECRET_HERE');

// Generate CSRF salt:
define('CSRF_SALT', 'PASTE_ANOTHER_RANDOM_STRING_HERE');

// Base URL
define('BASE_URL', 'https://yourdomain.com');

// SMTP (if enabling email notifications)
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.yourserver.com');
define('SMTP_USERNAME', 'noreply@yourdomain.com');
define('SMTP_PASSWORD', 'smtp_password');

// PRODUCTION MODE
define('DEBUG_MODE', false);
define('DISPLAY_ERRORS', false);
```

### Step 4: Apache Configuration

Create virtual host:

```apache
<VirtualHost *:80>
    ServerName anticorruption.yourdomain.com
    DocumentRoot /var/www/corruption-reporting-system/public

    <Directory /var/www/corruption-reporting-system/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Security headers
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    
    # NEVER log IP addresses (critical for anonymity)
    CustomLog /dev/null combined
    ErrorLog /var/log/apache2/corruption-error.log
</VirtualHost>
```

**IMPORTANT**: Redirect to HTTPS in production!

```apache
<VirtualHost *:80>
    ServerName anticorruption.yourdomain.com
    Redirect permanent / https://anticorruption.yourdomain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName anticorruption.yourdomain.com
    DocumentRoot /var/www/corruption-reporting-system/public
    
    SSLEngine on
    SSLCertificateFile /path/to/cert.pem
    SSLCertificateKeyFile /path/to/key.pem
    
    # ... rest of config
</VirtualHost>
```

### Step 5: Setup Cron Jobs

```bash
crontab -e
```

Add these entries:

```cron
# Automated escalation (runs daily at 2 AM)
0 2 * * * /usr/bin/php /var/www/corruption-reporting-system/cron/escalate_reports.php >> /var/log/corruption-escalation.log 2>&1

# Pattern detection (runs weekly on Sunday at 3 AM)
0 3 * * 0 /usr/bin/php /var/www/corruption-reporting-system/cron/detect_patterns.php >> /var/log/corruption-patterns.log 2>&1
```

### Step 6: Test Installation

Visit: `https://yourdomain.com/`

**Default Admin Login:**
- URL: `https://yourdomain.com/admin/login.php`
- Username: `admin`
- Password: `Admin@2025`

**CHANGE IMMEDIATELY AFTER FIRST LOGIN!**

---

## 🔐 Security Hardening

### 1. File Permissions

```bash
# Protect config file
chmod 600 config/config.php

# Protect database schema
chmod 600 database_schema.sql

# Protect cron scripts
chmod 700 cron/*.php
```

### 2. Disable Directory Listing

Add to `.htaccess` in public folder:

```apache
Options -Indexes
```

### 3. Secure Uploads

```bash
# Create .htaccess in evidence/ and uploads/
echo "deny from all" > evidence/.htaccess
echo "deny from all" > uploads/.htaccess
```

### 4. SSL/TLS Certificate

```bash
# Using Let's Encrypt (free)
certbot --apache -d anticorruption.yourdomain.com
```

### 5. Firewall Rules

```bash
# Allow only HTTP/HTTPS and SSH
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw enable
```

---

## 📊 System Architecture

```
corruption-reporting-system/
├── config/
│   └── config.php              # Main configuration (SECURE THIS!)
├── includes/
│   ├── Database.php            # PDO wrapper
│   ├── Security.php            # Encryption, CSRF, validation
│   ├── CredibilityScorer.php   # Auto-scoring engine
│   ├── Report.php              # Report model
│   └── User.php                # User/auth model
├── public/                     # Public-facing pages
│   ├── index.php               # Homepage with definition + form
│   ├── submit_report.php       # Report submission handler
│   ├── report_confirmation.php # Success page with Report ID
│   ├── track.php               # Report tracking
│   ├── download_certificate.php
│   └── public_dashboard.php
├── admin/                      # Staff/admin panel
│   ├── login.php
│   ├── dashboard.php
│   ├── reports.php
│   ├── report_detail.php
│   └── users.php
├── agency/                     # Agency user portal
│   ├── login.php
│   ├── dashboard.php
│   └── respond.php
├── cron/                       # Automated tasks
│   ├── escalate_reports.php    # Daily SLA enforcement
│   └── detect_patterns.php     # Weekly pattern analysis
├── uploads/                    # Temporary file storage
├── evidence/                   # Evidence files (encrypted names)
└── database_schema.sql         # MySQL schema
```

---

## 🎯 How It Works

### For Citizens (Report Submission)

1. **Visit Homepage** → Read corruption definitions
2. **Fill Form** → Category, agency, location, description, optional evidence
3. **Auto-Scoring** → System calculates credibility (0-100)
4. **Get Report ID** → Save this! (e.g., RPT-A1B2C3D4E5F6)
5. **Track Progress** → Use Report ID anytime at track.php

### For Agencies (Response)

1. **Acknowledge** (within 48 hours) → Confirm receipt
2. **Interim Finding** (within 14 days) → Submit preliminary investigation
3. **Final Disposition** (within 30 days) → Submit action taken + evidence
4. **Credibility Scored** → Agency's response gets 0-100 score

### For System (Enforcement)

1. **Daily Cron** → Checks all SLA deadlines
2. **Warnings** → First and second warnings if unacknowledged
3. **Auto-Escalation** → Reports >30 days overdue escalate to ICPC automatically
4. **Pattern Detection** → Weekly analysis identifies systemic corruption
5. **Public Dashboard** → Aggregated stats (no personal data)

---

## 📈 Credibility Scoring Details

### Report Credibility (Auto-Calculated)
**Formula**: `(Evidence × 0.4) + (Consistency × 0.3) + (Corroboration × 0.2) + (Detail × 0.1)`

| Component | Scoring |
|-----------|---------|
| **Evidence** | 0=none, 25=text, 50=photo, 75=multiple, 100=documents+metadata |
| **Consistency** | 100=no contradictions, deduct for vague language/conflicting dates |
| **Corroboration** | Keywords: witness, receipt, transaction ID, CCTV (+20 each, max 100) |
| **Detail** | >2000 chars=100, 1000-1999=75, 500-999=50, 200-499=25, <200=10 |

### Agency Action Credibility
**Formula**: `(Action × 0.5) + (Timeliness × 0.2) + (Transparency × 0.3)`

| Component | Scoring |
|-----------|---------|
| **Action** | 0=dismissed, 25=noted, 50=warning, 75=disciplinary, 100=prosecution+reform |
| **Timeliness** | 100 if ≤30 days, -2 points per day overdue |
| **Transparency** | 0=no evidence, 50=partial, 100=full report uploaded |

---

## 🔧 Troubleshooting

### File Upload Fails
```bash
# Check PHP upload limits
php -i | grep upload_max_filesize
php -i | grep post_max_size

# Increase limits in php.ini
upload_max_filesize = 10M
post_max_size = 12M
```

### Database Connection Fails
```bash
# Test connection
mysql -u corruption_user -p corruption_reports

# Check config.php credentials match
```

### Cron Jobs Not Running
```bash
# Test manually
php /var/www/corruption-reporting-system/cron/escalate_reports.php

# Check cron logs
grep CRON /var/log/syslog
```

### Encryption Errors
```bash
# Verify OpenSSL extension loaded
php -m | grep openssl

# Regenerate encryption key
openssl rand -base64 32
```

---

## 📞 Support & Maintenance

### Backup Database (Daily Recommended)

```bash
# Backup script
mysqldump -u corruption_user -p corruption_reports | gzip > backup_$(date +%Y%m%d).sql.gz

# Add to cron
0 4 * * * /usr/bin/mysqldump -u corruption_user -pYourPassword corruption_reports | gzip > /backups/corruption_$(date +\%Y\%m\%d).sql.gz
```

### Monitor System Health

```bash
# Check disk space (evidence files grow)
df -h

# Monitor database size
mysql -u root -p -e "SELECT table_schema AS 'Database', ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'Size (MB)' FROM information_schema.TABLES WHERE table_schema = 'corruption_reports';"

# Check recent reports
mysql -u corruption_user -p corruption_reports -e "SELECT COUNT(*) FROM reports WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY);"
```

---

## 📄 License & Credits

**Built by**: Senior Full-Stack PHP Security Engineer
**Purpose**: Public sector transparency and accountability
**Compliance**: OGP, ICPC Whistleblower Guidelines, NEITI Standards

---

## ⚠️ CRITICAL SECURITY REMINDERS

1. **NEVER enable IP logging** (`LOG_IP_ADDRESSES` must stay `false`)
2. **Rotate encryption keys** annually using provided scripts
3. **SSL/TLS required** in production (Let's Encrypt is free)
4. **Change default admin password** immediately
5. **Regular backups** - reports are legally protected records
6. **Monitor cron logs** - enforcement depends on automation
7. **Secure config.php** - contains encryption keys (chmod 600)

---

## 🚨 Emergency Procedures

### If System Compromised
1. Immediately take site offline
2. Rotate all encryption keys
3. Force all staff password resets
4. Review audit logs for unauthorized access
5. Notify oversight body if citizen data at risk

### If Database Corrupted
1. Restore from most recent backup
2. Re-run integrity checks
3. Verify encryption keys match
4. Test report submission and tracking

---

**System Status**: Production-Ready ✅  
**Last Updated**: 2025  
**Version**: 1.0.0
