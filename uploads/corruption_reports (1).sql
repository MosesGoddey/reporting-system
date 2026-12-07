-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 12, 2026 at 06:01 PM
-- Server version: 10.4.25-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `corruption_reports`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `staff_username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `report_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `staff_username`, `action`, `report_id`, `ip_address_hash`, `user_agent_hash`, `created_at`) VALUES
(1, 'admin', 'Assigned report RPT-2BC4-6E45-BA22 to staff ID 3', 'RPT-2BC4-6E45-BA22', NULL, NULL, '2026-05-12 15:57:15'),
(2, 'admin', 'Adjusted credibility for report RPT-2BC4-6E45-BA22 from 50 to 86', 'RPT-2BC4-6E45-BA22', NULL, NULL, '2026-05-12 15:57:38');

-- --------------------------------------------------------

--
-- Table structure for table `credibility_audit`
--

CREATE TABLE `credibility_audit` (
  `id` int(11) NOT NULL,
  `report_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `score_type` enum('report','agency') COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_score` int(11) DEFAULT NULL,
  `new_score` int(11) NOT NULL,
  `justification` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `credibility_audit`
--

INSERT INTO `credibility_audit` (`id`, `report_id`, `score_type`, `previous_score`, `new_score`, `justification`, `changed_by`, `changed_at`) VALUES
(1, 'RPT-D379-6A88-C7', 'report', 50, 72, 'review', 'admin', '2026-04-26 18:03:50'),
(2, 'RPT-2BC4-6E45-BA22', 'report', 50, 86, 'Trusted', 'admin', '2026-05-12 15:57:38');

-- --------------------------------------------------------

--
-- Table structure for table `enforcement_log`
--

CREATE TABLE `enforcement_log` (
  `id` int(11) NOT NULL,
  `report_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action_type` enum('acknowledgement_warning','interim_overdue','final_overdue','escalated') COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_escalation_level` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_escalation_level` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notification_sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `escalated_reports`
--

CREATE TABLE `escalated_reports` (
  `id` int(11) NOT NULL,
  `report_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `escalation_reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `escalated_to_agency` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_case_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','accepted','rejected','investigating','closed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `escalated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pattern_alerts`
--

CREATE TABLE `pattern_alerts` (
  `id` int(11) NOT NULL,
  `pattern_type` enum('repeat_offender','hotspot','systemic_failure','agency_pattern') COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `report_count` int(11) NOT NULL,
  `first_report_date` date NOT NULL,
  `last_report_date` date NOT NULL,
  `severity` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci DEFAULT 'medium',
  `status` enum('active','investigating','resolved','dismissed') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `resolution_note` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `report_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` enum('Bribery','Embezzlement','Procurement_Fraud','Nepotism','Extortion','Police_Misconduct','Healthcare_Corruption','Education_Corruption','Land_Grabbing','Other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `agency_offender` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `evidence_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Pending','Under_Review','Investigation','Awaiting_Agency_Response','Overdue_Interim','Closed','Escalated') COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `report_credibility_score` int(11) DEFAULT NULL,
  `agency_action_credibility` int(11) DEFAULT NULL,
  `credibility_justification` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evidence_score` int(11) DEFAULT 0,
  `consistency_score` int(11) DEFAULT 0,
  `corroboration_score` int(11) DEFAULT 0,
  `detail_score` int(11) DEFAULT 0,
  `agency_acknowledged_at` timestamp NULL DEFAULT NULL,
  `agency_interim_finding` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agency_final_disposition` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agency_evidence_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enforcement_escalation_level` enum('None','First_Warning','Second_Warning','Escalated') COLLATE utf8mb4_unicode_ci DEFAULT 'None',
  `escalated_at` timestamp NULL DEFAULT NULL,
  `escalated_to` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `report_id`, `category`, `agency_offender`, `description`, `evidence_path`, `location`, `status`, `report_credibility_score`, `agency_action_credibility`, `credibility_justification`, `evidence_score`, `consistency_score`, `corroboration_score`, `detail_score`, `agency_acknowledged_at`, `agency_interim_finding`, `agency_final_disposition`, `agency_evidence_path`, `enforcement_escalation_level`, `escalated_at`, `escalated_to`, `assigned_to`, `assigned_by`, `assigned_at`, `submitted_at`, `updated_at`) VALUES
(1, 'RPT-F31D-4D45-A17C', 'Land_Grabbing', 'Nigerian Police', 'For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.', NULL, 'Anyigba', 'Pending', 50, NULL, NULL, 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, NULL, NULL, NULL, '2026-05-12 13:48:30', '2026-05-12 13:48:30'),
(2, 'RPT-928C-44C5-EC0C', 'Extortion', 'Nigeria Police', 'For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.', NULL, 'Nigeria', 'Pending', 50, NULL, NULL, 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:10:06', '2026-05-12 15:10:06'),
(3, 'RPT-DA18-8298-828B', 'Extortion', 'Nigeria Police', 'For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.', NULL, 'Nigeria', 'Pending', 50, NULL, NULL, 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:16:47', '2026-05-12 15:16:47'),
(4, 'RPT-9DE6-D0C3-55DC', 'Extortion', 'Nigeria Police', 'For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.', NULL, 'Nigeria', 'Pending', 50, NULL, NULL, 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:18:23', '2026-05-12 15:18:23'),
(5, 'RPT-AF70-EF98-94D6', 'Nepotism', 'Nigeria Police', 'For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.', NULL, 'Nigeria', 'Pending', 50, NULL, NULL, 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:24:29', '2026-05-12 15:24:29'),
(6, 'RPT-21FA-9D06-18A9', 'Education_Corruption', 'NPF', 'Stop consuming random content. Start building real results.\r\n\r\nThis is your all-access pass to a structured wealth-building system from the Stephen Akintayo Foundation.\r\n\r\nFor a limited time, you get access to a powerful library designed to help you think better, act smarter, and grow your income.\r\n\r\nInside, you’ll discover:\r\n\r\n📘 Dr. Stephen Akintayo’s complete e-book collection covering real estate, entrepreneurship, sales, investing, visa strategies, and more\r\n\r\n🎤 Exclusive recorded sessions with global experts like Les Brown, Grant Cardone, Robert Kiyosaki, and other high-level speakers\r\n\r\n🤝 Access to a community of serious, growth-driven entrepreneurs\r\n\r\nThis isn’t just about learning, it’s about positioning yourself for your next level.\r\n\r\nAll for a one-time investment of $100.\r\n\r\n⏳ This special offer closes on April 30, 2026.\r\n\r\nIf you’re ready to stop guessing and start building with the right knowledge and direction…\r\n\r\n👉 Secure your access now: www.books.stephenakintayo.com/\r\n\r\nNeed help or have questions?\r\n📧 📞 +234 816 790 1719 | +234 818 000 0618', NULL, 'Anyigba', 'Pending', 50, NULL, NULL, 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:31:09', '2026-05-12 15:31:09'),
(7, 'RPT-4A25-F4C9-57DF', 'Embezzlement', 'NPF', 'For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.', NULL, 'Gaming Arena', 'Pending', 50, NULL, NULL, 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:38:41', '2026-05-12 15:38:41'),
(8, 'RPT-2BC4-6E45-BA22', 'Procurement_Fraud', 'NPPLD', 'For a successful investigation, try to include dates, times, and specific department names. If you have physical evidence, you will be able to upload it in the next step.', 'report_20260512_165240_88d941a27758de22.jpeg', 'Kogi, Nigeria', 'Investigation', 86, NULL, 'nyydIoJnT+B97SARhb7IHERDWmQvS0Vid1RaaEo1ZUFDWmczd1E9PQ==', 20, 10, 10, 10, NULL, NULL, NULL, NULL, 'None', NULL, NULL, 3, 1, '2026-05-12 15:57:15', '2026-05-12 15:52:40', '2026-05-12 15:57:37');

-- --------------------------------------------------------

--
-- Table structure for table `report_timeline`
--

CREATE TABLE `report_timeline` (
  `id` int(11) NOT NULL,
  `report_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note_type` enum('system','staff','agency_response','escalation') COLLATE utf8mb4_unicode_ci DEFAULT 'staff',
  `created_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `report_timeline`
--

INSERT INTO `report_timeline` (`id`, `report_id`, `status`, `note`, `note_type`, `created_by`, `created_at`) VALUES
(1, 'RPT-F31D-4D45-A17C', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 13:48:30'),
(2, 'RPT-928C-44C5-EC0C', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 15:10:06'),
(3, 'RPT-DA18-8298-828B', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 15:16:47'),
(4, 'RPT-9DE6-D0C3-55DC', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 15:18:23'),
(5, 'RPT-AF70-EF98-94D6', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 15:24:29'),
(6, 'RPT-21FA-9D06-18A9', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 15:31:09'),
(7, 'RPT-4A25-F4C9-57DF', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 15:38:41'),
(8, 'RPT-2BC4-6E45-BA22', 'Pending', 'Report submitted successfully', 'system', 'Anonymous', '2026-05-12 15:52:40'),
(9, 'RPT-2BC4-6E45-BA22', 'Investigation', '', 'staff', 'admin', '2026-05-12 15:57:08'),
(10, 'RPT-2BC4-6E45-BA22', 'Investigation', 'Assigned to ACHIMUGU ACHILE', 'staff', 'admin', '2026-05-12 15:57:15'),
(11, 'RPT-2BC4-6E45-BA22', 'Investigation', 'Credibility score adjusted from 50 to 86', 'staff', 'admin', '2026-05-12 15:57:38');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'sla_acknowledgement_hours', '48', '2026-04-20 22:02:31'),
(2, 'sla_interim_days', '14', '2026-04-20 22:02:31'),
(3, 'sla_final_days', '30', '2026-04-20 22:02:31'),
(4, 'encryption_key', '', '2026-04-20 22:02:31'),
(5, 'encryption_key_rotated_at', '', '2026-04-20 22:02:31'),
(6, 'maintenance_mode', '0', '2026-04-20 22:02:31'),
(7, 'pattern_detection_enabled', '1', '2026-04-20 22:02:31'),
(8, 'auto_escalation_enabled', '1', '2026-04-20 22:02:31'),
(9, 'oversight_body_email', 'icpc@nigeria.gov.ng', '2026-04-20 22:02:31'),
(10, 'system_email', 'noreply@anticorruption.gov.ng', '2026-04-20 22:02:31'),
(11, 'smtp_host', 'localhost', '2026-04-20 22:02:31'),
(12, 'smtp_port', '587', '2026-04-20 22:02:31'),
(13, 'smtp_username', '', '2026-04-20 22:02:31'),
(14, 'smtp_password', '', '2026-04-20 22:02:31'),
(15, 'smtp_encryption', 'tls', '2026-04-20 22:02:31'),
(16, 'registration_enabled', '1', '2026-04-27 09:54:53'),
(17, 'session_lifetime', '60', '2026-04-27 09:54:53'),
(18, 'max_login_attempts', '18', '2026-04-27 09:55:46'),
(19, 'lockout_minutes', '30', '2026-04-27 09:54:53'),
(20, 'max_reports_per_day', '48', '2026-04-27 09:55:46'),
(21, 'smtp_enabled', '0', '2026-04-27 09:54:53'),
(22, 'oversight_email', 'icpc@nigeria.gov.ng', '2026-04-27 09:54:53'),
(23, 'backup_enabled', '1', '2026-04-27 09:54:53'),
(24, 'backup_time', '02:00', '2026-04-27 09:54:53'),
(25, 'backup_retention', '30', '2026-04-27 09:54:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `badge_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `division` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rank` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('staff','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `email`, `phone`, `badge_number`, `division`, `rank`, `role`, `is_active`, `requires_approval`, `approved_by`, `approved_at`, `last_login`, `login_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@npf.gov.ng', '08067984560', 'ADMIN001', 'Force Headquarters Abuja', 'Assistant Superintendent of Police (ASP)', 'admin', 1, 0, NULL, NULL, '2026-05-12 12:21:38', 0, NULL, '2026-04-26 17:45:12', '2026-05-12 12:21:38'),
(2, 'staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staff User', 'staff@npf.gov.ng', NULL, 'STAFF001', 'Force CID Abuja', 'Superintendent of Police (SP)', 'staff', 1, 0, NULL, NULL, '2026-04-27 14:03:51', 0, NULL, '2026-04-26 17:45:12', '2026-04-27 14:03:51'),
(3, 'staff001', '$2y$10$chX1immfX1omY2Cq7XpqAO2oWeSWmKVMY148C/oRU5rOSE5PrO.oO', 'ACHIMUGU ACHILE', 'staff001@gmail.com', '08067984560', 'staff001', 'Zone 3 Yola', 'Commissioner of Police (CP)', 'staff', 1, 0, NULL, NULL, '2026-05-01 13:05:17', 1, NULL, '2026-04-27 20:48:57', '2026-05-12 12:21:25');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_staff` (`staff_username`),
  ADD KEY `idx_report` (`report_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `credibility_audit`
--
ALTER TABLE `credibility_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report` (`report_id`),
  ADD KEY `idx_changed_at` (`changed_at`);

--
-- Indexes for table `enforcement_log`
--
ALTER TABLE `enforcement_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_id` (`report_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `escalated_reports`
--
ALTER TABLE `escalated_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_id` (`report_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `pattern_alerts`
--
ALTER TABLE `pattern_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_pattern_type` (`pattern_type`),
  ADD KEY `idx_severity` (`severity`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `report_id` (`report_id`),
  ADD UNIQUE KEY `report_id_2` (`report_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_assigned_to` (`assigned_to`),
  ADD KEY `idx_escalation` (`enforcement_escalation_level`),
  ADD KEY `idx_submitted` (`submitted_at`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_report_id_idx` (`report_id`);

--
-- Indexes for table `report_timeline`
--
ALTER TABLE `report_timeline`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_report_id` (`report_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_badge_number` (`badge_number`),
  ADD KEY `idx_division` (`division`),
  ADD KEY `idx_rank` (`rank`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `credibility_audit`
--
ALTER TABLE `credibility_audit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `enforcement_log`
--
ALTER TABLE `enforcement_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `escalated_reports`
--
ALTER TABLE `escalated_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pattern_alerts`
--
ALTER TABLE `pattern_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `report_timeline`
--
ALTER TABLE `report_timeline`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `escalated_reports`
--
ALTER TABLE `escalated_reports`
  ADD CONSTRAINT `escalated_reports_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE;

--
-- Constraints for table `report_timeline`
--
ALTER TABLE `report_timeline`
  ADD CONSTRAINT `report_timeline_ibfk_1` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
