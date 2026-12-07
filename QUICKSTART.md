# ⚡ QUICK START GUIDE

Get the Anti-Corruption Reporting System running in **15 minutes**.

---

## 🎯 Prerequisites

- Linux server (Ubuntu 20.04+ recommended)
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache or Nginx web server
- SSL certificate (Let's Encrypt free)
- SSH access to server

---

## 📦 Step 1: Upload Files (2 minutes)

```bash
# Upload via SCP
scp -r corruption-reporting-system/ user@yourserver:/var/www/

# Or upload via FTP/SFTP using FileZilla
```

---

## 🗄️ Step 2: Create Database (3 minutes)

```bash
# Login to MySQL
mysql -u root -p

# Run these commands:
CREATE DATABASE corruption_reports CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'corruption_user'@'localhost' IDENTIFIED BY 'YourSecurePassword123!';
GRANT ALL PRIVILEGES ON corruption_reports.* TO 'corruption_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import schema
cd /var/www/corruption-reporting-system
mysql -u corruption_user -p corruption_reports < database_schema.sql
```

---

## ⚙️ Step 3: Configure System (5 minutes)

```bash
# Edit config file
nano config/config.php
```

**Update these critical values:**

```php
// Database
define('DB_USER', 'corruption_user');
define('DB_PASS', 'YourSecurePassword123!');

// Security - Generate new keys!
define('ENCRYPTION_KEY', '<?php echo base64_encode(random_bytes(32)); ?>');
define('SESSION_SECRET', '<?php echo bin2hex(random_bytes(32)); ?>');
define('CSRF_SALT', '<?php echo bin2hex(random_bytes(16)); ?>');

// Production mode
define('DEBUG_MODE', false);
define('DISPLAY_ERRORS', false);

// Your domain
define('BASE_URL', 'https://yourdomain.com');
```

Save and exit (`Ctrl+X`, then `Y`, then `Enter`).

---

## 🔒 Step 4: Set Permissions (2 minutes)

```bash
cd /var/www/corruption-reporting-system

# File ownership
chown -R www-data:www-data .

# Directory permissions
chmod 755 public/ admin/ agency/ cron/
chmod 755 uploads/ evidence/

# Secure config
chmod 600 config/config.php
chmod 600 database_schema.sql

# Cron scripts
chmod 700 cron/*.php

# Protect uploads
echo "deny from all" > uploads/.htaccess
echo "deny from all" > evidence/.htaccess
```

---

## 🌐 Step 5: Configure Apache (3 minutes)

```bash
# Create virtual host
nano /etc/apache2/sites-available/anticorruption.conf
```

Paste this configuration:

```apache
<VirtualHost *:80>
    ServerName anticorruption.yourdomain.com
    DocumentRoot /var/www/corruption-reporting-system/public

    <Directory /var/www/corruption-reporting-system/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/corruption-error.log
    CustomLog /dev/null combined  # CRITICAL: No IP logging
</VirtualHost>
```

Enable site and modules:

```bash
a2ensite anticorruption
a2enmod rewrite headers
systemctl restart apache2
```

---

## 🔐 Step 6: Install SSL Certificate (FREE with Let's Encrypt)

```bash
# Install Certbot
apt-get update
apt-get install certbot python3-certbot-apache

# Get certificate (automatic)
certbot --apache -d anticorruption.yourdomain.com

# Follow prompts, select "Redirect HTTP to HTTPS"
```

---

## ⏰ Step 7: Setup Cron Jobs (1 minute)

```bash
crontab -e
```

Add these two lines:

```cron
0 2 * * * /usr/bin/php /var/www/corruption-reporting-system/cron/escalate_reports.php >> /var/log/corruption-escalation.log 2>&1
0 3 * * 0 /usr/bin/php /var/www/corruption-reporting-system/cron/detect_patterns.php >> /var/log/corruption-patterns.log 2>&1
```

---

## ✅ Step 8: Test System (2 minutes)

```bash
# Run installation check
cd /var/www/corruption-reporting-system
php install_check.php
```

**All checks should pass!**

Then test in browser:

1. Visit: `https://anticorruption.yourdomain.com/`
2. Submit a test report
3. Track the report using Report ID
4. Login to admin: `/admin/login.php`
   - Username: `admin`
   - Password: `Admin@2025`
5. **CHANGE PASSWORD IMMEDIATELY!**

---

## 🎉 You're Live!

Your system is now operational. Next steps:

### Immediate (do now):
1. ✅ Change admin password
2. ✅ Create additional staff users
3. ✅ Test report submission end-to-end
4. ✅ Verify cron jobs will run tonight

### Within 24 hours:
1. Set up automated backups
2. Configure monitoring (UptimeRobot)
3. Test escalation workflow
4. Review security settings

### Within 1 week:
1. Train staff on system usage
2. Announce system to public
3. Monitor initial submissions
4. Address any issues

---

## 🆘 Troubleshooting

### Database connection fails
```bash
# Test connection
mysql -u corruption_user -p corruption_reports

# If fails, check config.php credentials match
```

### File uploads fail
```bash
# Check permissions
ls -la uploads/ evidence/

# Should be: drwxr-xr-x www-data www-data

# Increase PHP limits
nano /etc/php/8.1/apache2/php.ini
# Set: upload_max_filesize = 10M
# Set: post_max_size = 12M
systemctl restart apache2
```

### Page shows blank/white
```bash
# Check PHP errors
tail -f /var/log/apache2/corruption-error.log

# Enable debugging temporarily
nano config/config.php
# Set: define('DEBUG_MODE', true);
# Set: define('DISPLAY_ERRORS', true);
# REMEMBER TO DISABLE AFTER FIXING!
```

### Cron jobs not running
```bash
# Test manually
php /var/www/corruption-reporting-system/cron/escalate_reports.php

# Check cron logs
grep CRON /var/log/syslog
```

---

## 📞 Need Help?

**Documentation**: See `README.md` for full details  
**Deployment**: See `DEPLOYMENT_CHECKLIST.md`  
**Security**: All settings in `config/config.php`

---

## 🔥 Production Hardening (After Basic Setup)

Before announcing to public, harden security:

```bash
# Install firewall
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw enable

# Disable directory listing
# Already done via .htaccess

# Enable ModSecurity (optional but recommended)
apt-get install libapache2-mod-security2
a2enmod security2
systemctl restart apache2

# Install Fail2Ban (prevents brute force)
apt-get install fail2ban
systemctl enable fail2ban
systemctl start fail2ban
```

---

**System Ready!** 🚀

Your Anti-Corruption Reporting System is now live and protecting whistleblowers.
