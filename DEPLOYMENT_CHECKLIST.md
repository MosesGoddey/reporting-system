# 🚀 PRODUCTION DEPLOYMENT CHECKLIST

This checklist ensures your Anti-Corruption Reporting System is securely deployed and fully operational.

---

## PRE-DEPLOYMENT (Development/Staging)

### ✅ System Configuration
- [ ] Update `config/config.php` with production database credentials
- [ ] Generate new encryption key: `openssl rand -base64 32`
- [ ] Generate new session secret: `php -r "echo bin2hex(random_bytes(32));"`
- [ ] Generate new CSRF salt (random string)
- [ ] Set `DEBUG_MODE` to `false`
- [ ] Set `DISPLAY_ERRORS` to `false`
- [ ] Update `BASE_URL` to production domain
- [ ] Configure SMTP settings (if using email notifications)

### ✅ Database Setup
- [ ] Create production database with UTF8MB4 encoding
- [ ] Create dedicated database user with strong password
- [ ] Import `database_schema.sql`
- [ ] Verify all tables created successfully
- [ ] Test database connection from PHP

### ✅ File System Security
- [ ] Set `config/config.php` permissions to `600`
- [ ] Set `database_schema.sql` permissions to `600`
- [ ] Set `uploads/` directory permissions to `755`
- [ ] Set `evidence/` directory permissions to `755`
- [ ] Set cron scripts to `700` (executable)
- [ ] Verify web server user owns all files
- [ ] Create `.htaccess` in `uploads/` with `deny from all`
- [ ] Create `.htaccess` in `evidence/` with `deny from all`

### ✅ SSL/TLS Certificate
- [ ] Obtain SSL certificate (Let's Encrypt recommended)
- [ ] Install certificate on web server
- [ ] Configure forced HTTPS redirect
- [ ] Test SSL configuration (use SSL Labs)
- [ ] Enable HSTS header in `.htaccess`

### ✅ Web Server Configuration
- [ ] Configure virtual host for production domain
- [ ] Disable directory listing
- [ ] Enable security headers (X-Frame-Options, CSP, etc.)
- [ ] Configure custom error pages
- [ ] **CRITICAL**: Disable access logs OR configure to NOT log IP addresses
- [ ] Test Apache/Nginx configuration syntax

### ✅ PHP Configuration
- [ ] Verify PHP 8.0+ installed
- [ ] Check all required extensions loaded
- [ ] Set `upload_max_filesize = 10M`
- [ ] Set `post_max_size = 12M`
- [ ] Set `max_execution_time = 30`
- [ ] Disable dangerous functions: `exec`, `shell_exec`, `system`
- [ ] Enable `open_basedir` restriction
- [ ] Configure `session.cookie_secure = On`
- [ ] Configure `session.cookie_httponly = On`

---

## DEPLOYMENT

### ✅ File Upload
- [ ] Upload all files via secure FTP/SFTP
- [ ] Verify directory structure intact
- [ ] Check file permissions after upload
- [ ] Verify `.htaccess` files uploaded

### ✅ Run Installation Check
```bash
php install_check.php
```
- [ ] All checks pass (green)
- [ ] Address any warnings
- [ ] Fix all errors before proceeding

### ✅ Initial Testing
- [ ] Access homepage: `https://yourdomain.com/`
- [ ] Submit test report (use dummy data)
- [ ] Verify report ID generated
- [ ] Track test report
- [ ] Access admin login: `https://yourdomain.com/admin/login.php`
- [ ] Login with default credentials: `admin` / `Admin@2025`
- [ ] Verify admin dashboard loads

---

## POST-DEPLOYMENT

### ✅ Security Hardening
- [ ] **IMMEDIATELY** change default admin password
- [ ] Create additional staff users
- [ ] Test account lockout (5 failed logins)
- [ ] Verify CSRF protection working
- [ ] Test file upload restrictions
- [ ] Attempt SQL injection (should fail)
- [ ] Test XSS protection
- [ ] Verify encryption working (check database - data should be encrypted)

### ✅ Cron Job Setup
```bash
crontab -e
```

Add these lines:
```
# Daily escalation at 2 AM
0 2 * * * /usr/bin/php /var/www/corruption-reporting-system/cron/escalate_reports.php >> /var/log/corruption-escalation.log 2>&1

# Weekly pattern detection on Sunday at 3 AM
0 3 * * 0 /usr/bin/php /var/www/corruption-reporting-system/cron/detect_patterns.php >> /var/log/corruption-patterns.log 2>&1
```

- [ ] Test cron scripts manually first
- [ ] Verify cron jobs added to crontab
- [ ] Check cron logs after first automated run
- [ ] Monitor `/var/log/corruption-escalation.log`
- [ ] Monitor `/var/log/corruption-patterns.log`

### ✅ Backup System
Create automated daily backups:

```bash
#!/bin/bash
# /usr/local/bin/backup-corruption-db.sh

BACKUP_DIR="/backups/corruption-system"
DATE=$(date +%Y%m%d_%H%M%S)
DB_USER="corruption_user"
DB_PASS="your_password"
DB_NAME="corruption_reports"

mkdir -p $BACKUP_DIR
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Keep only last 30 days
find $BACKUP_DIR -name "db_*.sql.gz" -mtime +30 -delete
```

- [ ] Create backup script
- [ ] Test backup script manually
- [ ] Add to crontab: `0 4 * * * /usr/local/bin/backup-corruption-db.sh`
- [ ] Verify backups being created
- [ ] Test database restore from backup

### ✅ Monitoring Setup
- [ ] Set up uptime monitoring (e.g., UptimeRobot)
- [ ] Configure disk space alerts (evidence files grow)
- [ ] Monitor database size weekly
- [ ] Set up error log monitoring
- [ ] Configure email alerts for critical errors

### ✅ Performance Optimization
- [ ] Enable OPcache for PHP
- [ ] Configure MySQL query caching
- [ ] Enable gzip compression
- [ ] Optimize database indexes
- [ ] Set up CDN for static assets (optional)

---

## OPERATIONAL CHECKS (Weekly)

### ✅ System Health
- [ ] Check disk space: `df -h`
- [ ] Review error logs
- [ ] Check database size
- [ ] Verify backup files exist
- [ ] Test report submission
- [ ] Test report tracking
- [ ] Verify cron jobs running

### ✅ Security Audit
- [ ] Review audit logs
- [ ] Check for unusual login activity
- [ ] Verify no unauthorized users created
- [ ] Check file integrity (no modified core files)
- [ ] Review failed login attempts

### ✅ Data Quality
- [ ] Review credibility score distribution
- [ ] Check for duplicate reports
- [ ] Verify pattern detection accuracy
- [ ] Review escalation statistics

---

## INCIDENT RESPONSE PLAN

### 🚨 If System Compromised
1. **Immediate Actions**:
   - Take site offline immediately
   - Disconnect database
   - Preserve logs for forensic analysis

2. **Investigation**:
   - Review access logs
   - Check for unauthorized database modifications
   - Scan for malware/backdoors
   - Identify attack vector

3. **Recovery**:
   - Restore from clean backup
   - Rotate all encryption keys
   - Force password reset for all users
   - Patch vulnerability
   - Test thoroughly before going live

4. **Notification**:
   - Notify oversight body if citizen data at risk
   - Document incident
   - Update security procedures

### 🔥 If Database Corrupted
1. Stop all services accessing database
2. Restore from most recent backup
3. Run integrity checks
4. Verify encryption keys match
5. Test report submission and tracking
6. Resume services

---

## COMPLIANCE VERIFICATION

### ✅ Anonymity Guarantee
- [ ] Verify `LOG_IP_ADDRESSES = false` in config
- [ ] Check Apache/Nginx logs are disabled or anonymized
- [ ] Verify no session metadata stored
- [ ] Test: Submit report and verify no IP in database
- [ ] Audit code: Search for any IP logging functions

### ✅ Data Protection
- [ ] Verify all sensitive fields encrypted in database
- [ ] Test encryption/decryption functions
- [ ] Confirm HTTPS enforced site-wide
- [ ] Verify secure cookie flags set
- [ ] Test CSRF protection on all forms

### ✅ Enforcement Mechanisms
- [ ] Manually trigger escalation cron
- [ ] Verify SLA tracking working
- [ ] Test traffic light indicators on tracking page
- [ ] Confirm pattern detection running weekly
- [ ] Verify audit logs being created

---

## LAUNCH CHECKLIST

### ✅ Final Pre-Launch
- [ ] All above sections completed
- [ ] Stakeholders briefed
- [ ] Support procedures documented
- [ ] Contact information for technical support established
- [ ] Media/PR team ready (if applicable)

### ✅ Go-Live
- [ ] Remove "under maintenance" page (if any)
- [ ] Announce launch to target audience
- [ ] Monitor system closely for first 48 hours
- [ ] Be ready for increased load
- [ ] Have rollback plan ready

### ✅ Post-Launch (First Week)
- [ ] Monitor submission volume
- [ ] Check system performance
- [ ] Review user feedback
- [ ] Address any bugs immediately
- [ ] Document lessons learned

---

## SUPPORT CONTACTS

**Technical Issues**:
- Server Administrator: _____________
- Database Administrator: _____________
- PHP Developer: _____________

**Security Issues**:
- Security Team Lead: _____________
- Incident Response: _____________

**Operational Issues**:
- System Owner: _____________
- Oversight Body Contact: _____________

---

## REGULAR MAINTENANCE SCHEDULE

### Daily
- Review error logs
- Check cron job execution
- Monitor disk space

### Weekly
- Review escalation statistics
- Check pattern detection results
- Test backup restore

### Monthly
- Security audit
- Performance review
- Update dependencies
- Review user access

### Quarterly
- Encryption key rotation
- Full security penetration test
- Compliance audit
- Disaster recovery drill

### Annually
- System architecture review
- Capacity planning
- Technology stack updates
- Legal compliance review

---

**DEPLOYMENT STATUS**: ☐ Not Started | ☐ In Progress | ☐ Completed

**GO-LIVE DATE**: _______________

**DEPLOYED BY**: _______________

**REVIEWED BY**: _______________
