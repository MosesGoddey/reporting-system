-- =====================================================
-- ANTI-CORRUPTION REPORTING SYSTEM - DATABASE SCHEMA
-- Zero-Knowledge Architecture with Active Enforcement
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables if exists (for clean install)
DROP TABLE IF EXISTS escalated_reports;
DROP TABLE IF EXISTS pattern_alerts;
DROP TABLE IF EXISTS credibility_audit;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS report_timeline;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS enforcement_log;

-- =====================================================
-- CORE REPORTS TABLE
-- =====================================================
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(16) UNIQUE NOT NULL,
    category ENUM(
        'Bribery', 
        'Embezzlement', 
        'Procurement_Fraud', 
        'Nepotism', 
        'Extortion', 
        'Police_Misconduct', 
        'Healthcare_Corruption', 
        'Education_Corruption', 
        'Land_Grabbing', 
        'Other'
    ) NOT NULL,
    agency_offender TEXT NOT NULL,
    description LONGTEXT NOT NULL,
    evidence_path VARCHAR(255),
    location VARCHAR(255),
    status ENUM(
        'Pending', 
        'Under_Review', 
        'Investigation', 
        'Awaiting_Agency_Response', 
        'Overdue_Interim', 
        'Closed', 
        'Escalated'
    ) DEFAULT 'Pending',
    
    -- Credibility scores
    report_credibility_score INT DEFAULT NULL,
    agency_action_credibility INT DEFAULT NULL,
    credibility_justification TEXT,
    
    -- Evidence scoring components (for transparency)
    evidence_score INT DEFAULT 0,
    consistency_score INT DEFAULT 0,
    corroboration_score INT DEFAULT 0,
    detail_score INT DEFAULT 0,
    
    -- Enforcement tracking
    agency_acknowledged_at TIMESTAMP NULL,
    agency_interim_finding LONGTEXT NULL,
    agency_final_disposition LONGTEXT NULL,
    agency_evidence_path VARCHAR(255) NULL,
    enforcement_escalation_level ENUM('None', 'First_Warning', 'Second_Warning', 'Escalated') DEFAULT 'None',
    escalated_at TIMESTAMP NULL,
    escalated_to VARCHAR(255) NULL,
    
    -- Assignment
    assigned_to INT NULL,
    assigned_by INT NULL,
    assigned_at TIMESTAMP NULL,
    
    -- Timestamps
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for performance
    INDEX idx_status (status),
    INDEX idx_assigned_to (assigned_to),
    INDEX idx_escalation (enforcement_escalation_level),
    INDEX idx_submitted (submitted_at),
    INDEX idx_category (category),
    INDEX idx_report_id_idx (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- REPORT TIMELINE (Audit Trail)
-- =====================================================
CREATE TABLE report_timeline (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(16) NOT NULL,
    status VARCHAR(50) NOT NULL,
    note TEXT,
    note_type ENUM('system', 'staff', 'agency_response', 'escalation') DEFAULT 'staff',
    created_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    INDEX idx_report_id (report_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USERS (Staff, Admins, Agency Representatives)
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    badge_number VARCHAR(50) NULL,
    rank VARCHAR(100) NULL,
    agency_name VARCHAR(255),
    role ENUM('staff', 'admin', 'agency_user', 'cso') DEFAULT 'staff',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- AUDIT LOGS (Staff Actions - Hashed Metadata)
-- =====================================================
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_username VARCHAR(100) NOT NULL,
    action VARCHAR(255) NOT NULL,
    report_id VARCHAR(16) NULL,
    ip_address_hash VARCHAR(64),
    user_agent_hash VARCHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_staff (staff_username),
    INDEX idx_report (report_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CREDIBILITY AUDIT (Score Changes Tracking)
-- =====================================================
CREATE TABLE credibility_audit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(16) NOT NULL,
    score_type ENUM('report', 'agency') NOT NULL,
    previous_score INT,
    new_score INT NOT NULL,
    justification TEXT,
    changed_by VARCHAR(100) NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_report (report_id),
    INDEX idx_changed_at (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- PATTERN ALERTS (Automated Pattern Detection)
-- =====================================================
CREATE TABLE pattern_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pattern_type ENUM('repeat_offender', 'hotspot', 'systemic_failure', 'agency_pattern') NOT NULL,
    entity_name VARCHAR(255) NOT NULL,
    entity_type VARCHAR(50),
    report_count INT NOT NULL,
    first_report_date DATE NOT NULL,
    last_report_date DATE NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('active', 'investigating', 'resolved', 'dismissed') DEFAULT 'active',
    resolution_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    INDEX idx_status (status),
    INDEX idx_pattern_type (pattern_type),
    INDEX idx_severity (severity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ESCALATED REPORTS (External Oversight Tracking)
-- =====================================================
CREATE TABLE escalated_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(16) NOT NULL,
    escalation_reason VARCHAR(255) NOT NULL,
    escalated_to_agency VARCHAR(255),
    external_case_number VARCHAR(100),
    status ENUM('pending', 'accepted', 'rejected', 'investigating', 'closed') DEFAULT 'pending',
    escalated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    INDEX idx_report_id (report_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ENFORCEMENT LOG (Automated Actions)
-- =====================================================
CREATE TABLE enforcement_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(16) NOT NULL,
    action_type ENUM('acknowledgement_warning', 'interim_overdue', 'final_overdue', 'escalated') NOT NULL,
    previous_escalation_level VARCHAR(50),
    new_escalation_level VARCHAR(50),
    notification_sent BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_report_id (report_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- AGENCY NOTIFICATIONS (Formal compulsion mechanism)
-- =====================================================
CREATE TABLE agency_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(16) NOT NULL,
    agency_name VARCHAR(255) NOT NULL,
    notification_type ENUM('new_escalation', 'acknowledgement_overdue', 'interim_overdue', 'final_overdue', 'reminder') NOT NULL,
    message TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    acknowledged_at TIMESTAMP NULL,
    response_due_by TIMESTAMP NULL,
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    INDEX idx_report_id (report_id),
    INDEX idx_agency (agency_name),
    INDEX idx_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CSO OBSERVATIONS (Civil Society Monitoring)
-- =====================================================
CREATE TABLE cso_observations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cso_user_id INT NOT NULL,
    report_id VARCHAR(16) NULL,
    observation_type ENUM('systemic', 'case_specific', 'agency_performance', 'trend_analysis') NOT NULL,
    observation_text TEXT NOT NULL,
    recommendation TEXT NULL,
    is_public BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cso_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_cso_user (cso_user_id),
    INDEX idx_report_id (report_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SYSTEM SETTINGS
-- =====================================================
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO system_settings (setting_key, setting_value) VALUES
('sla_acknowledgement_hours', '48'),
('sla_interim_days', '14'),
('sla_final_days', '30'),
('encryption_key', ''),
('encryption_key_rotated_at', ''),
('maintenance_mode', '0'),
('pattern_detection_enabled', '1'),
('auto_escalation_enabled', '1'),
('oversight_body_email', 'icpc@nigeria.gov.ng'),
('system_email', 'noreply@anticorruption.gov.ng'),
('smtp_host', 'localhost'),
('smtp_port', '587'),
('smtp_username', ''),
('smtp_password', ''),
('smtp_encryption', 'tls'),
('efcc_email', 'reports@efcc.gov.ng'),
('icpc_email', 'reports@icpc.gov.ng'),
('ccb_email', 'reports@ccb.gov.ng'),
('agency_notification_enabled', '1'),
('cso_portal_enabled', '1');

-- =====================================================
-- DEFAULT USERS
-- ALL passwords are: Admin@2025
-- Hash: password_hash('Admin@2025', PASSWORD_BCRYPT, ['cost'=>12])
-- =====================================================

-- Admin user
INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES
('admin', '$2y$12$LKzP3rY4XqZ9nJ8wV7fHOOX.GhD7K9vN2mP1sQ6tR8uW3xY5zA7bC', 'System Administrator', 'admin', TRUE);

-- Default staff user
INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES
('staff', '$2y$12$LKzP3rY4XqZ9nJ8wV7fHOOX.GhD7K9vN2mP1sQ6tR8uW3xY5zA7bC', 'Staff Officer', 'staff', TRUE);

-- Agency users (EFCC, ICPC, CCB)
INSERT INTO users (username, password_hash, full_name, email, agency_name, role, is_active) VALUES
('efcc_user', '$2y$12$LKzP3rY4XqZ9nJ8wV7fHOOX.GhD7K9vN2mP1sQ6tR8uW3xY5zA7bC', 'EFCC Representative', 'reports@efcc.gov.ng', 'EFCC - Economic and Financial Crimes Commission', 'agency_user', TRUE),
('icpc_user', '$2y$12$LKzP3rY4XqZ9nJ8wV7fHOOX.GhD7K9vN2mP1sQ6tR8uW3xY5zA7bC', 'ICPC Representative', 'reports@icpc.gov.ng', 'ICPC - Independent Corrupt Practices Commission', 'agency_user', TRUE),
('ccb_user', '$2y$12$LKzP3rY4XqZ9nJ8wV7fHOOX.GhD7K9vN2mP1sQ6tR8uW3xY5zA7bC', 'CCB Representative', 'reports@ccb.gov.ng', 'CCB - Code of Conduct Bureau', 'agency_user', TRUE);

-- CSO user
INSERT INTO users (username, password_hash, full_name, email, agency_name, role, is_active) VALUES
('cso_user', '$2y$12$LKzP3rY4XqZ9nJ8wV7fHOOX.GhD7K9vN2mP1sQ6tR8uW3xY5zA7bC', 'Civil Society Monitor', 'monitor@tinnigeria.org', 'Transparency International Nigeria', 'cso', TRUE);

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- MIGRATION: Run these if upgrading an existing database
-- (Safe to run even if columns already exist)
-- =====================================================
-- ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(255) NULL AFTER full_name;
-- ALTER TABLE users ADD COLUMN IF NOT EXISTS badge_number VARCHAR(50) NULL AFTER email;
-- ALTER TABLE users ADD COLUMN IF NOT EXISTS rank VARCHAR(100) NULL AFTER badge_number;
-- ALTER TABLE users MODIFY COLUMN role ENUM('staff', 'admin', 'agency_user', 'cso') DEFAULT 'staff';
-- ALTER TABLE users ADD INDEX IF NOT EXISTS idx_email (email);

-- =====================================================
-- VERIFICATION QUERIES
-- =====================================================
-- SELECT 'Database schema created successfully' AS status;
-- SHOW TABLES;
