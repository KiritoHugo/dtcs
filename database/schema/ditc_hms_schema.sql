-- ============================================================================
-- DTCS Hospital Information Management System (HIMS)
-- AUTHORITATIVE CONSOLIDATED DATABASE SCHEMA (Fresh Installation Master)
-- ============================================================================
-- File:          database/schema/ditc_hms_schema.sql
-- Consolidated:  2026-12-03
-- Tables:        89 authoritative tables covering all DTCS modules
-- Compatibility: MySQL 8.0+ / MySQL 9.x / MariaDB 10.6+ (InnoDB, utf8mb4)
--
-- PURPOSE:
--   Authoritative database structure for FRESH, EMPTY database installations.
--   Contains complete DDL (tables, columns, primary keys, unique constraints,
--   indexes, foreign keys) plus ONLY essential static reference/configuration
--   data (roles, permissions, role bindings, clinical code systems, laboratory
--   test catalog, pharmacy categories, and historical migration baselines).
--
-- EXCLUSIONS:
--   Contains ZERO production users, passwords, patients, prescriptions,
--   laboratory requests/results, POS transactions, inventory batches, or logs.
--   Contains ZERO server-specific GTID, SQL_LOG_BIN, LOCK TABLES, or DROP TABLE.
--
-- WARNING:
--   DO NOT import this file as a replacement over an existing populated
--   production database. For existing HostForge production updates, review
--   and execute database/schema/dtcs_production_update.sql instead.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

-- ════════════════════════════════════════════════════════════════════════════
-- FRAMEWORK, AUTHENTICATION & SECURITY
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `employee_id` varchar(255) DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL,
  `patient_id` bigint unsigned DEFAULT NULL COMMENT 'Optional link to patient profile for Patient Portal users',
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `login_token` varchar(512) DEFAULT NULL,
  `active_session_id` varchar(255) DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `failed_attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `locked_at` timestamp NULL DEFAULT NULL,
  `lockout_until` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_employee_id_unique` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `otp_verifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `purpose` varchar(50) NOT NULL DEFAULT 'login' COMMENT 'Intended use of this OTP (e.g. login, password_reset)',
  `otp_hash` varchar(255) NOT NULL COMMENT 'Bcrypt hash of the plaintext OTP — never store the OTP itself',
  `attempts` tinyint unsigned NOT NULL DEFAULT '0' COMMENT 'Number of failed verification attempts against this OTP',
  `last_sent_at` timestamp NULL DEFAULT NULL COMMENT 'Timestamp of last OTP generation/resend for cooldown enforcement',
  `expires_at` timestamp NOT NULL COMMENT 'Absolute expiry of this OTP — expired OTPs must never be accepted',
  `verified_at` timestamp NULL DEFAULT NULL COMMENT 'Set when OTP is successfully verified — prevents replay',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_user_purpose` (`user_id`,`purpose`),
  KEY `idx_otp_expires` (`expires_at`),
  CONSTRAINT `otp_verifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- RBAC, GOVERNANCE & AUDIT TRAIL
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `dashboard_route` varchar(100) DEFAULT NULL COMMENT 'Named route to redirect after login',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_user` (
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `role_user_role_id_foreign` (`role_id`),
  CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permission_role` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `permission_role_role_id_foreign` (`role_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `privileged_access_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_type` varchar(40) NOT NULL COMMENT 'doctor_provisioning',
  `payload` longtext COMMENT 'JSON, non-secret',
  `status` enum('pending','approved','rejected','failed') NOT NULL DEFAULT 'pending',
  `requested_by` bigint unsigned DEFAULT NULL,
  `requested_reason` varchar(500) DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_reason` varchar(500) DEFAULT NULL,
  `result_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `privileged_access_requests_status_index` (`status`,`created_at`),
  KEY `par_requested_by_foreign` (`requested_by`),
  KEY `par_decided_by_foreign` (`decided_by`),
  KEY `par_result_user_id_foreign` (`result_user_id`),
  CONSTRAINT `par_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `par_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `par_result_user_id_foreign` FOREIGN KEY (`result_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `scope` varchar(20) NOT NULL COMMENT 'super_admin | admin',
  `value` longtext COMMENT 'JSON-encoded typed value. Never a secret.',
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`setting_key`),
  KEY `system_settings_updated_by_index` (`updated_by`),
  CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `setting_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `scope` varchar(20) NOT NULL,
  `old_value` longtext,
  `new_value` longtext,
  `changed_by` bigint unsigned DEFAULT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `setting_histories_key_index` (`setting_key`,`created_at`),
  KEY `setting_histories_changed_by_index` (`changed_by`),
  CONSTRAINT `setting_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `backup_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `trigger_type` enum('manual','scheduled','cli') NOT NULL DEFAULT 'manual',
  `status` enum('queued','running','success','failed') NOT NULL DEFAULT 'queued',
  `file_path` varchar(500) DEFAULT NULL COMMENT 'Relative to the private local disk. Not web-accessible.',
  `file_size` bigint unsigned DEFAULT NULL,
  `checksum_sha256` char(64) DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `error_summary` varchar(1000) DEFAULT NULL,
  `pruned_at` timestamp NULL DEFAULT NULL,
  `triggered_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `backup_runs_status_index` (`status`,`created_at`),
  KEY `backup_runs_triggered_by_foreign` (`triggered_by`),
  CONSTRAINT `backup_runs_triggered_by_foreign` FOREIGN KEY (`triggered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `description` text,
  `loggable_type` varchar(255) DEFAULT NULL,
  `loggable_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `severity` varchar(20) NOT NULL DEFAULT 'INFO',
  `result` varchar(20) DEFAULT NULL,
  `logged_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_loggable_type_loggable_id_index` (`loggable_type`,`loggable_id`),
  KEY `idx_activity_user_created` (`user_id`,`created_at`),
  KEY `idx_activity_module_severity` (`module`,`severity`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- NOTIFICATIONS, MESSAGING & QUEUING
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'general',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `module` varchar(50) NOT NULL DEFAULT 'clinical',
  `target_url` varchar(255) DEFAULT NULL,
  `priority` enum('normal','urgent','critical') NOT NULL DEFAULT 'normal',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_is_read_created_at_index` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `conversations_created_by_foreign` (`created_by`),
  CONSTRAINT `conversations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversation_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `last_read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `conversation_participants_conversation_id_user_id_unique` (`conversation_id`,`user_id`),
  KEY `conversation_participants_user_id_foreign` (`user_id`),
  CONSTRAINT `conversation_participants_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `conversation_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_conversation_id_created_at_index` (`conversation_id`,`created_at`),
  KEY `messages_sender_id_foreign` (`sender_id`),
  CONSTRAINT `messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `queue_sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue_type` varchar(20) NOT NULL COMMENT 'diagnostic | treatment',
  `ticket_date` date NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `queue_sequences_type_date_unique` (`queue_type`,`ticket_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `queue_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue_type` varchar(20) NOT NULL,
  `ticket_date` date NOT NULL,
  `sequence` int unsigned NOT NULL,
  `prefix` varchar(10) NOT NULL COMMENT 'Prefix as issued; later prefix changes never rewrite this',
  `ticket_no` varchar(32) NOT NULL,
  `issued_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `queue_tickets_type_date_seq_unique` (`queue_type`,`ticket_date`,`sequence`),
  UNIQUE KEY `queue_tickets_date_no_unique` (`ticket_date`,`ticket_no`),
  KEY `queue_tickets_issued_by_foreign` (`issued_by`),
  CONSTRAINT `queue_tickets_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- PATIENT DIRECTORY, ADMISSIONS, APPOINTMENTS & BILLING
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `patients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_no` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL COMMENT 'Optional link to portal user account',
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `blood_type` varchar(5) DEFAULT NULL,
  `address` text,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `emergency_contact_name` varchar(255) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `patient_type` enum('Inpatient','Outpatient') NOT NULL DEFAULT 'Outpatient',
  `admission_status` varchar(32) DEFAULT NULL,
  `admission_no` varchar(64) DEFAULT NULL,
  `ward` varchar(255) DEFAULT NULL,
  `bed_number` varchar(255) DEFAULT NULL,
  `admitted_at` timestamp NULL DEFAULT NULL,
  `discharged_at` timestamp NULL DEFAULT NULL,
  `clinical_findings` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patients_patient_no_unique` (`patient_no`),
  KEY `patients_admission_no_index` (`admission_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patient_admissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admission_no` varchar(64) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `attending_doctor_id` bigint unsigned DEFAULT NULL,
  `ward` varchar(128) DEFAULT NULL,
  `bed_number` varchar(64) DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'Admitted',
  `admitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `discharged_at` timestamp NULL DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_admissions_admission_no_unique` (`admission_no`),
  KEY `patient_admissions_patient_id_index` (`patient_id`),
  KEY `patient_admissions_attending_doctor_id_index` (`attending_doctor_id`),
  KEY `patient_admissions_status_index` (`status`),
  KEY `patient_admissions_admitted_at_index` (`admitted_at`),
  CONSTRAINT `fk_pa_attending_doctor_id` FOREIGN KEY (`attending_doctor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pa_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appointments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_no` varchar(64) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `department` varchar(128) DEFAULT NULL,
  `scheduled_at` datetime NOT NULL,
  `duration_minutes` int unsigned NOT NULL DEFAULT '30',
  `type` varchar(64) NOT NULL DEFAULT 'In-Person Consultation',
  `reason` text,
  `notes` text,
  `status` enum('Requested','Confirmed','CheckedIn','In Consultation','Completed','Cancelled','No Show') NOT NULL DEFAULT 'Requested',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_no` (`appointment_no`),
  KEY `idx_appointments_patient` (`patient_id`),
  KEY `idx_appointments_doctor` (`doctor_id`),
  KEY `idx_appointments_schedule` (`scheduled_at`,`status`),
  CONSTRAINT `fk_appointments_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_appointments_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(64) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('Unpaid','Partially Paid','Paid','Voided') NOT NULL DEFAULT 'Unpaid',
  `payment_method` varchar(64) DEFAULT NULL,
  `payment_reference` varchar(128) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  KEY `idx_invoices_patient` (`patient_id`),
  KEY `idx_invoices_status` (`status`),
  KEY `fk_invoices_appointment` (`appointment_id`),
  CONSTRAINT `fk_invoices_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_invoices_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- SUPER ADMIN MASTER CATALOG, CLINICAL CODING & FINANCIAL RULES
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `catalog_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(255) NOT NULL,
  `module` enum('LIS','RIS','PMS','SORS','DNMS') NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text,
  `base_price` decimal(12,2) DEFAULT NULL,
  `status` enum('draft','active','inactive','retired') NOT NULL DEFAULT 'draft',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_services_code_unique` (`code`),
  KEY `catalog_services_module_status_index` (`module`,`status`),
  KEY `catalog_services_created_by_foreign` (`created_by`),
  KEY `catalog_services_updated_by_foreign` (`updated_by`),
  CONSTRAINT `catalog_services_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `catalog_services_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `catalog_item_states` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(30) NOT NULL COMMENT 'lab_test',
  `entity_id` bigint unsigned NOT NULL,
  `status` enum('active','inactive','retired') NOT NULL DEFAULT 'active',
  `description` text,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `retired_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_item_states_entity_unique` (`entity_type`,`entity_id`),
  KEY `catalog_item_states_updated_by_foreign` (`updated_by`),
  CONSTRAINT `catalog_item_states_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `catalog_change_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(30) NOT NULL COMMENT 'lab_test | service',
  `entity_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `action` varchar(30) NOT NULL COMMENT 'created | updated | activated | deactivated | retired',
  `before_snapshot` longtext,
  `after_snapshot` longtext,
  `reason` varchar(500) DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `catalog_change_histories_entity_index` (`entity_type`,`entity_id`,`version`),
  KEY `catalog_change_histories_changed_by_foreign` (`changed_by`),
  CONSTRAINT `catalog_change_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clinical_code_systems` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `system_key` varchar(20) NOT NULL COMMENT 'ICD-11 | CPT | LOINC',
  `name` varchar(150) NOT NULL,
  `kind` enum('diagnosis','procedure','observation') NOT NULL,
  `license_status` enum('unverified','verified') NOT NULL DEFAULT 'unverified',
  `license_reference` varchar(255) DEFAULT NULL,
  `license_notes` text,
  `jurisdiction` varchar(100) DEFAULT NULL,
  `license_verified_by` bigint unsigned DEFAULT NULL,
  `license_verified_at` timestamp NULL DEFAULT NULL,
  `active_version_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinical_code_systems_key_unique` (`system_key`),
  KEY `clinical_code_systems_verified_by_foreign` (`license_verified_by`),
  CONSTRAINT `clinical_code_systems_verified_by_foreign` FOREIGN KEY (`license_verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clinical_code_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `system_id` bigint unsigned NOT NULL,
  `version_label` varchar(50) NOT NULL,
  `effective_date` date DEFAULT NULL,
  `status` enum('staged','published','superseded','rolled_back') NOT NULL DEFAULT 'staged',
  `source_filename` varchar(255) NOT NULL,
  `source_sha256` char(64) NOT NULL,
  `total_rows` int unsigned NOT NULL DEFAULT '0',
  `valid_rows` int unsigned NOT NULL DEFAULT '0',
  `invalid_rows` int unsigned NOT NULL DEFAULT '0',
  `duplicate_rows` int unsigned NOT NULL DEFAULT '0',
  `validation_report` longtext,
  `imported_by` bigint unsigned DEFAULT NULL,
  `published_by` bigint unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `rolled_back_at` timestamp NULL DEFAULT NULL,
  `rollback_reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinical_code_versions_system_label_unique` (`system_id`,`version_label`),
  KEY `clinical_code_versions_sha_index` (`system_id`,`source_sha256`),
  KEY `clinical_code_versions_imported_by_foreign` (`imported_by`),
  KEY `clinical_code_versions_published_by_foreign` (`published_by`),
  CONSTRAINT `clinical_code_versions_imported_by_foreign` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `clinical_code_versions_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `clinical_code_versions_system_id_foreign` FOREIGN KEY (`system_id`) REFERENCES `clinical_code_systems` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clinical_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version_id` bigint unsigned NOT NULL,
  `system_id` bigint unsigned NOT NULL,
  `code` varchar(40) NOT NULL,
  `display` varchar(500) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinical_codes_version_code_unique` (`version_id`,`code`),
  KEY `clinical_codes_system_code_index` (`system_id`,`code`),
  CONSTRAINT `clinical_codes_system_id_foreign` FOREIGN KEY (`system_id`) REFERENCES `clinical_code_systems` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `clinical_codes_version_id_foreign` FOREIGN KEY (`version_id`) REFERENCES `clinical_code_versions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `currency_code` char(3) NOT NULL,
  `currency_symbol` varchar(8) NOT NULL,
  `tax_name` varchar(60) DEFAULT NULL,
  `tax_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `service_charge_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `applies_to` enum('none','selected_services') NOT NULL DEFAULT 'none',
  `notes` varchar(500) DEFAULT NULL,
  `effective_from` date NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `financial_rules_effective_from_index` (`effective_from`),
  KEY `financial_rules_created_by_foreign` (`created_by`),
  CONSTRAINT `financial_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- LABORATORY INFORMATION SYSTEM (LIS)
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `lab_test_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_test_categories_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_tests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_test_category_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `normal_range` varchar(255) DEFAULT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `method` varchar(255) DEFAULT NULL,
  `specimen_type` varchar(100) DEFAULT NULL,
  `required_container` varchar(120) DEFAULT NULL,
  `min_specimen_volume` varchar(50) DEFAULT NULL,
  `collection_instructions` text,
  `fasting_required` tinyint(1) NOT NULL DEFAULT '0',
  `handling_instructions` varchar(255) DEFAULT NULL,
  `result_type` varchar(30) NOT NULL DEFAULT 'Numeric',
  `qualitative_options` json DEFAULT NULL,
  `allow_specimen_sharing` tinyint(1) NOT NULL DEFAULT '1',
  `is_panel` tinyint(1) NOT NULL DEFAULT '0',
  `expected_turnaround_minutes` int unsigned DEFAULT NULL,
  `price` decimal(8,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `availability_status` varchar(30) NOT NULL DEFAULT 'Available',
  `critical_low` decimal(12,4) DEFAULT NULL,
  `critical_high` decimal(12,4) DEFAULT NULL,
  `critical_threshold_notes` varchar(255) DEFAULT NULL,
  `critical_thresholds_approved_by` bigint unsigned DEFAULT NULL,
  `critical_thresholds_approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_tests_code_unique` (`code`),
  KEY `lab_tests_lab_test_category_id_foreign` (`lab_test_category_id`),
  KEY `lab_tests_critical_thresholds_approved_by_foreign` (`critical_thresholds_approved_by`),
  CONSTRAINT `lab_tests_critical_thresholds_approved_by_foreign` FOREIGN KEY (`critical_thresholds_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_tests_lab_test_category_id_foreign` FOREIGN KEY (`lab_test_category_id`) REFERENCES `lab_test_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_test_panel_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `panel_test_id` bigint unsigned NOT NULL,
  `component_test_id` bigint unsigned NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_panel_component` (`panel_test_id`,`component_test_id`),
  KEY `lab_test_panel_items_component_test_id_foreign` (`component_test_id`),
  CONSTRAINT `lab_test_panel_items_component_test_id_foreign` FOREIGN KEY (`component_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_test_panel_items_panel_test_id_foreign` FOREIGN KEY (`panel_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_test_reference_ranges` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_test_id` bigint unsigned NOT NULL,
  `age_group` varchar(60) NOT NULL DEFAULT 'Adult',
  `age_min_years` smallint unsigned DEFAULT NULL,
  `age_max_years` smallint unsigned DEFAULT NULL,
  `sex` varchar(20) NOT NULL DEFAULT 'All',
  `population_label` varchar(100) DEFAULT NULL,
  `range_low` decimal(12,4) DEFAULT NULL,
  `range_high` decimal(12,4) DEFAULT NULL,
  `range_text` varchar(150) NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `method_or_analyzer` varchar(120) DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `effective_date` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_test_reference_ranges_approved_by_foreign` (`approved_by`),
  KEY `idx_lab_ref_ranges_test_active` (`lab_test_id`,`is_active`),
  CONSTRAINT `lab_test_reference_ranges_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_test_reference_ranges_lab_test_id_foreign` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `priority` enum('Routine','Urgent','STAT') NOT NULL DEFAULT 'Routine',
  `status` enum('Pending','Accepted','Returned for Clarification','In Progress','Partially Completed','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `clinical_notes` text,
  `specimen_type` varchar(255) DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `received_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_requests_request_no_unique` (`request_no`),
  KEY `lab_requests_patient_id_foreign` (`patient_id`),
  KEY `lab_requests_doctor_id_foreign` (`doctor_id`),
  KEY `lab_requests_status_index` (`status`),
  KEY `idx_lab_req_doctor_status` (`doctor_id`,`status`),
  CONSTRAINT `lab_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `lab_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_request_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_request_id` bigint unsigned NOT NULL,
  `lab_test_id` bigint unsigned NOT NULL,
  `status` enum('Pending','Awaiting Specimen','Ready for Testing','In Progress','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `price_snapshot` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_request_items_lab_request_id_foreign` (`lab_request_id`),
  KEY `lab_request_items_lab_test_id_foreign` (`lab_test_id`),
  KEY `lab_request_items_status_index` (`status`),
  CONSTRAINT `lab_request_items_lab_request_id_foreign` FOREIGN KEY (`lab_request_id`) REFERENCES `lab_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `lab_request_items_lab_test_id_foreign` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_specimens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `specimen_no` varchar(40) NOT NULL,
  `lab_request_id` bigint unsigned NOT NULL,
  `lab_request_item_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `specimen_type` varchar(100) NOT NULL,
  `container_type` varchar(120) DEFAULT NULL,
  `collection_source` varchar(40) DEFAULT NULL,
  `collected_at` timestamp NULL DEFAULT NULL,
  `collected_by_name` varchar(120) DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `received_by` bigint unsigned DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Awaiting Specimen',
  `acceptance_status` varchar(20) NOT NULL DEFAULT 'Pending',
  `accepted_by` bigint unsigned DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `rejected_by` bigint unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text,
  `processing_started_by` bigint unsigned DEFAULT NULL,
  `processing_started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `replaced_specimen_id` bigint unsigned DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_specimens_specimen_no_unique` (`specimen_no`),
  KEY `lab_specimens_patient_id_foreign` (`patient_id`),
  KEY `lab_specimens_received_by_foreign` (`received_by`),
  KEY `lab_specimens_accepted_by_foreign` (`accepted_by`),
  KEY `lab_specimens_rejected_by_foreign` (`rejected_by`),
  KEY `lab_specimens_processing_started_by_foreign` (`processing_started_by`),
  KEY `lab_specimens_replaced_specimen_id_foreign` (`replaced_specimen_id`),
  KEY `idx_lab_specimens_req_status` (`lab_request_id`,`status`),
  KEY `idx_lab_specimens_item_acc` (`lab_request_item_id`,`acceptance_status`),
  KEY `idx_lab_specimens_status` (`status`),
  KEY `idx_lab_specimens_acceptance` (`acceptance_status`),
  CONSTRAINT `lab_specimens_accepted_by_foreign` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_lab_request_id_foreign` FOREIGN KEY (`lab_request_id`) REFERENCES `lab_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_specimens_lab_request_item_id_foreign` FOREIGN KEY (`lab_request_item_id`) REFERENCES `lab_request_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_specimens_processing_started_by_foreign` FOREIGN KEY (`processing_started_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimens_replaced_specimen_id_foreign` FOREIGN KEY (`replaced_specimen_id`) REFERENCES `lab_specimens` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `specimen_requested_test` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `specimen_id` bigint unsigned NOT NULL,
  `requested_test_id` bigint unsigned NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '1',
  `active_flag` tinyint unsigned DEFAULT '1',
  `assigned_at` timestamp NULL DEFAULT NULL,
  `assigned_by` bigint unsigned DEFAULT NULL,
  `replaced_at` timestamp NULL DEFAULT NULL,
  `replacement_reason` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_srt_specimen_test` (`specimen_id`,`requested_test_id`),
  UNIQUE KEY `uq_srt_one_current_per_test` (`requested_test_id`,`active_flag`),
  KEY `specimen_requested_test_assigned_by_foreign` (`assigned_by`),
  KEY `idx_srt_specimen_current` (`specimen_id`,`is_current`),
  KEY `idx_srt_test_current` (`requested_test_id`,`is_current`),
  CONSTRAINT `specimen_requested_test_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `specimen_requested_test_requested_test_id_foreign` FOREIGN KEY (`requested_test_id`) REFERENCES `lab_request_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `specimen_requested_test_specimen_id_foreign` FOREIGN KEY (`specimen_id`) REFERENCES `lab_specimens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_specimen_inspections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_specimen_id` bigint unsigned NOT NULL,
  `inspected_by` bigint unsigned NOT NULL,
  `patient_identity_verified` tinyint(1) NOT NULL DEFAULT '0',
  `specimen_type_verified` tinyint(1) NOT NULL DEFAULT '0',
  `labeling_verified` tinyint(1) NOT NULL DEFAULT '0',
  `container_suitable` tinyint(1) NOT NULL DEFAULT '0',
  `quantity_sufficient` tinyint(1) NOT NULL DEFAULT '0',
  `condition_acceptable` tinyint(1) NOT NULL DEFAULT '0',
  `specific_checks` json DEFAULT NULL,
  `issues_noted` text,
  `decision` varchar(20) NOT NULL DEFAULT 'Pending',
  `inspected_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_specimen_inspections_inspected_by_foreign` (`inspected_by`),
  KEY `idx_lab_spec_insp_spec` (`lab_specimen_id`),
  CONSTRAINT `lab_specimen_inspections_inspected_by_foreign` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_specimen_inspections_lab_specimen_id_foreign` FOREIGN KEY (`lab_specimen_id`) REFERENCES `lab_specimens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_specimen_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_specimen_id` bigint unsigned NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `notes` text,
  `changed_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_specimen_status_histories_changed_by_foreign` (`changed_by`),
  KEY `idx_lab_spec_hist_spec_time` (`lab_specimen_id`,`changed_at`),
  CONSTRAINT `lab_specimen_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_specimen_status_histories_lab_specimen_id_foreign` FOREIGN KEY (`lab_specimen_id`) REFERENCES `lab_specimens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_results` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_request_item_id` bigint unsigned NOT NULL,
  `technologist_id` bigint unsigned DEFAULT NULL,
  `result_value` varchar(255) DEFAULT NULL,
  `remarks` text,
  `status` enum('Pending','Encoded','Validated','Released') NOT NULL DEFAULT 'Pending',
  `validated_by` bigint unsigned DEFAULT NULL,
  `released_by` bigint unsigned DEFAULT NULL,
  `validated_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_results_lab_request_item_id_foreign` (`lab_request_item_id`),
  KEY `lab_results_technologist_id_index` (`technologist_id`),
  KEY `lab_results_validated_by_index` (`validated_by`),
  KEY `lab_results_released_by_index` (`released_by`),
  CONSTRAINT `lab_results_lab_request_item_id_foreign` FOREIGN KEY (`lab_request_item_id`) REFERENCES `lab_request_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `lab_results_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `lab_results_technologist_id_foreign` FOREIGN KEY (`technologist_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `lab_results_validated_by_foreign` FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_result_corrections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_result_id` bigint unsigned NOT NULL,
  `original_value` varchar(255) DEFAULT NULL,
  `original_remarks` text,
  `original_status` varchar(20) DEFAULT NULL,
  `original_validated_by` bigint unsigned DEFAULT NULL,
  `original_validated_at` timestamp NULL DEFAULT NULL,
  `original_released_by` bigint unsigned DEFAULT NULL,
  `original_released_at` timestamp NULL DEFAULT NULL,
  `corrected_value` varchar(255) DEFAULT NULL,
  `corrected_remarks` text,
  `reason` text NOT NULL,
  `corrected_by` bigint unsigned NOT NULL,
  `corrected_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_result_corrections_original_validated_by_foreign` (`original_validated_by`),
  KEY `lab_result_corrections_original_released_by_foreign` (`original_released_by`),
  KEY `lab_result_corrections_corrected_by_foreign` (`corrected_by`),
  KEY `idx_lab_result_corr_result_time` (`lab_result_id`,`corrected_at`),
  CONSTRAINT `lab_result_corrections_corrected_by_foreign` FOREIGN KEY (`corrected_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `lab_result_corrections_lab_result_id_foreign` FOREIGN KEY (`lab_result_id`) REFERENCES `lab_results` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_result_corrections_original_released_by_foreign` FOREIGN KEY (`original_released_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_result_corrections_original_validated_by_foreign` FOREIGN KEY (`original_validated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_critical_alerts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `alert_no` varchar(40) NOT NULL,
  `lab_result_id` bigint unsigned NOT NULL,
  `lab_request_id` bigint unsigned NOT NULL,
  `lab_test_id` bigint unsigned NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `result_value` varchar(120) NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `critical_threshold` varchar(120) NOT NULL,
  `alert_level` varchar(30) NOT NULL,
  `verification_status` varchar(20) NOT NULL DEFAULT 'Pending',
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `notification_status` varchar(25) NOT NULL DEFAULT 'Pending',
  `notified_by` bigint unsigned DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `acknowledged_by` bigint unsigned DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `detected_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_crit_alert_result_level` (`lab_result_id`,`alert_level`),
  UNIQUE KEY `lab_critical_alerts_alert_no_unique` (`alert_no`),
  KEY `lab_critical_alerts_lab_request_id_foreign` (`lab_request_id`),
  KEY `lab_critical_alerts_lab_test_id_foreign` (`lab_test_id`),
  KEY `lab_critical_alerts_patient_id_foreign` (`patient_id`),
  KEY `lab_critical_alerts_verified_by_foreign` (`verified_by`),
  KEY `lab_critical_alerts_notified_by_foreign` (`notified_by`),
  KEY `lab_critical_alerts_acknowledged_by_foreign` (`acknowledged_by`),
  KEY `idx_lab_crit_alert_status` (`notification_status`,`verification_status`),
  KEY `idx_lab_crit_alert_detected` (`detected_at`),
  CONSTRAINT `lab_critical_alerts_acknowledged_by_foreign` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_critical_alerts_lab_request_id_foreign` FOREIGN KEY (`lab_request_id`) REFERENCES `lab_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_lab_result_id_foreign` FOREIGN KEY (`lab_result_id`) REFERENCES `lab_results` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_lab_test_id_foreign` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_notified_by_foreign` FOREIGN KEY (`notified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_critical_alerts_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alerts_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_critical_alert_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_critical_alert_id` bigint unsigned NOT NULL,
  `action_type` varchar(30) NOT NULL,
  `notified_recipient_id` bigint unsigned DEFAULT NULL,
  `notified_recipient_name` varchar(120) DEFAULT NULL,
  `channel` varchar(50) DEFAULT NULL,
  `read_back_confirmed` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text,
  `recorded_by` bigint unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_critical_alert_notifications_notified_recipient_id_foreign` (`notified_recipient_id`),
  KEY `lab_critical_alert_notifications_recorded_by_foreign` (`recorded_by`),
  KEY `idx_lab_crit_notif_alert` (`lab_critical_alert_id`),
  CONSTRAINT `lab_critical_alert_notifications_lab_critical_alert_id_foreign` FOREIGN KEY (`lab_critical_alert_id`) REFERENCES `lab_critical_alerts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_critical_alert_notifications_notified_recipient_id_foreign` FOREIGN KEY (`notified_recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_critical_alert_notifications_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_resources` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `resource_code` varchar(40) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(80) NOT NULL,
  `available_quantity` decimal(12,2) NOT NULL DEFAULT '0.00',
  `reorder_level` decimal(12,2) NOT NULL DEFAULT '10.00',
  `unit` varchar(40) NOT NULL,
  `lot_number` varchar(80) DEFAULT NULL,
  `expiration_date` date DEFAULT NULL,
  `storage_location` varchar(120) DEFAULT NULL,
  `supply_reference` varchar(100) DEFAULT NULL,
  `notes` text,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_resources_resource_code_unique` (`resource_code`),
  KEY `idx_lab_resources_cat_active` (`category`,`is_active`),
  KEY `idx_lab_resources_expiry` (`expiration_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- RADIOLOGY INFORMATION SYSTEM (RIS)
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `radiology_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `modality` varchar(255) NOT NULL,
  `body_part` varchar(255) NOT NULL,
  `clinical_information` text,
  `priority` enum('Routine','Urgent','STAT') NOT NULL DEFAULT 'Routine',
  `status` enum('Pending','Scheduled','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `scheduled_at` timestamp NULL DEFAULT NULL,
  `scheduled_by` bigint unsigned DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `started_by` bigint unsigned DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `radiology_requests_request_no_unique` (`request_no`),
  KEY `radiology_requests_patient_id_foreign` (`patient_id`),
  KEY `radiology_requests_doctor_id_foreign` (`doctor_id`),
  KEY `radiology_requests_status_index` (`status`),
  KEY `idx_rad_req_doctor_status` (`doctor_id`,`status`),
  CONSTRAINT `radiology_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `radiology_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `radiology_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `radiology_request_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_type` varchar(20) DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `uploaded_by` bigint unsigned NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `radiology_images_radiology_request_id_foreign` (`radiology_request_id`),
  KEY `radiology_images_uploaded_by_index` (`uploaded_by`),
  CONSTRAINT `radiology_images_radiology_request_id_foreign` FOREIGN KEY (`radiology_request_id`) REFERENCES `radiology_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `radiology_images_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `radiology_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `radiology_request_id` bigint unsigned NOT NULL,
  `radiologist_id` bigint unsigned NOT NULL,
  `technique` text,
  `findings` text NOT NULL,
  `impression` text NOT NULL,
  `recommendations` text,
  `status` enum('Draft','Approved','Released') NOT NULL DEFAULT 'Draft',
  `approved_by` bigint unsigned DEFAULT NULL,
  `released_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `radiology_reports_radiology_request_id_unique` (`radiology_request_id`),
  KEY `radiology_reports_radiologist_id_index` (`radiologist_id`),
  KEY `radiology_reports_approved_by_index` (`approved_by`),
  KEY `radiology_reports_released_by_index` (`released_by`),
  CONSTRAINT `radiology_reports_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `radiology_reports_radiologist_id_foreign` FOREIGN KEY (`radiologist_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `radiology_reports_radiology_request_id_foreign` FOREIGN KEY (`radiology_request_id`) REFERENCES `radiology_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `radiology_reports_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `radiology_request_sequences` (
  `year` smallint unsigned NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- PHARMACY MANAGEMENT SYSTEM (PMS)
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `pharmacy_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_categories_name_unique` (`name`),
  KEY `pharmacy_categories_is_active_index` (`is_active`),
  KEY `pharmacy_categories_created_by_index` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(64) NOT NULL,
  `medication_name` varchar(255) NOT NULL,
  `generic_name` varchar(255) NOT NULL,
  `brand_name` varchar(255) DEFAULT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'Default',
  `barcode` varchar(100) DEFAULT NULL,
  `manufacturer` varchar(255) DEFAULT NULL,
  `supplier` varchar(255) DEFAULT NULL,
  `fda_registration_no` varchar(128) DEFAULT NULL,
  `fda_verification_status` varchar(64) NOT NULL DEFAULT 'Unverified',
  `fda_verification_ref` varchar(255) DEFAULT NULL,
  `fda_verified_by` bigint unsigned DEFAULT NULL,
  `fda_verified_at` timestamp NULL DEFAULT NULL,
  `strength` varchar(100) DEFAULT NULL,
  `dosage_form` varchar(100) NOT NULL DEFAULT 'Tablet',
  `route_of_administration` varchar(100) NOT NULL DEFAULT 'Oral',
  `unit` varchar(50) NOT NULL DEFAULT 'tablet',
  `packaging_type` varchar(100) NOT NULL DEFAULT 'Blister Pack / Box',
  `pack_size` varchar(100) NOT NULL DEFAULT '100s',
  `description` text,
  `storage_requirements` varchar(255) NOT NULL DEFAULT 'Store at temperatures not exceeding 30°C',
  `min_stock_level` int NOT NULL DEFAULT '10',
  `reorder_level` int NOT NULL DEFAULT '20',
  `stock_tracking_unit` varchar(50) NOT NULL DEFAULT 'unit',
  `requires_batch_tracking` tinyint(1) NOT NULL DEFAULT '1',
  `requires_expiration_tracking` tinyint(1) NOT NULL DEFAULT '1',
  `requires_prescription` tinyint(1) NOT NULL DEFAULT '0',
  `regulatory_classification_status` varchar(64) NOT NULL DEFAULT 'Flagged for Pharmacist Review',
  `is_discount_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `proposed_selling_price` decimal(12,2) DEFAULT NULL,
  `approved_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `price_effective_date` date DEFAULT NULL,
  `pricing_status` varchar(64) NOT NULL DEFAULT 'Approved',
  `status` varchar(64) NOT NULL DEFAULT 'Draft',
  `is_base_catalog` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `activated_by` bigint unsigned DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `deactivated_by` bigint unsigned DEFAULT NULL,
  `deactivated_at` timestamp NULL DEFAULT NULL,
  `deactivation_reason` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_products_sku_unique` (`sku`),
  UNIQUE KEY `pharmacy_products_barcode_unique` (`barcode`),
  KEY `pharmacy_products_medication_name_index` (`medication_name`),
  KEY `pharmacy_products_generic_name_index` (`generic_name`),
  KEY `pharmacy_products_category_index` (`category`),
  KEY `pharmacy_products_fda_registration_no_index` (`fda_registration_no`),
  KEY `pharmacy_products_fda_verification_status_index` (`fda_verification_status`),
  KEY `pharmacy_products_pricing_status_index` (`pricing_status`),
  KEY `pharmacy_products_status_index` (`status`),
  KEY `pharmacy_products_requires_prescription_index` (`requires_prescription`),
  KEY `pharmacy_products_is_discount_eligible_index` (`is_discount_eligible`),
  KEY `pharmacy_products_regulatory_classification_status_index` (`regulatory_classification_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_inventory_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_product_id` bigint unsigned NOT NULL,
  `medicine_code` varchar(64) NOT NULL,
  `medication_name` varchar(255) NOT NULL,
  `lot_number` varchar(100) NOT NULL,
  `expiry_date` date NOT NULL,
  `quantity_received` int NOT NULL DEFAULT '0',
  `quantity_on_hand` int NOT NULL DEFAULT '0',
  `unit_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `supplier_reference` varchar(255) DEFAULT NULL,
  `receiving_date` date NOT NULL,
  `batch_status` varchar(64) NOT NULL DEFAULT 'Active',
  `reconciliation_status` varchar(64) NOT NULL DEFAULT 'Pending Physical Reconciliation',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_inventory_batches_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_inventory_batches_medicine_code_index` (`medicine_code`),
  KEY `pharmacy_inventory_batches_lot_number_index` (`lot_number`),
  KEY `pharmacy_inventory_batches_expiry_date_index` (`expiry_date`),
  KEY `pharmacy_inventory_batches_batch_status_index` (`batch_status`),
  KEY `pharmacy_inventory_batches_reconciliation_status_index` (`reconciliation_status`),
  CONSTRAINT `fk_pib_product_id` FOREIGN KEY (`pharmacy_product_id`) REFERENCES `pharmacy_products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `movement_no` varchar(64) NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `inventory_batch_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) NOT NULL,
  `medication_name` varchar(255) NOT NULL,
  `lot_number` varchar(100) DEFAULT NULL,
  `movement_type` varchar(64) NOT NULL,
  `quantity` int NOT NULL,
  `previous_quantity` int NOT NULL DEFAULT '0',
  `new_quantity` int NOT NULL DEFAULT '0',
  `reference_type` varchar(128) DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `performed_by` bigint unsigned DEFAULT NULL,
  `movement_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reason` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_stock_movements_movement_no_unique` (`movement_no`),
  KEY `pharmacy_stock_movements_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_stock_movements_inventory_batch_id_index` (`inventory_batch_id`),
  KEY `pharmacy_stock_movements_medicine_code_index` (`medicine_code`),
  KEY `pharmacy_stock_movements_movement_type_index` (`movement_type`),
  KEY `pharmacy_stock_movements_reference_no_index` (`reference_no`),
  KEY `pharmacy_stock_movements_performed_by_index` (`performed_by`),
  KEY `pharmacy_stock_movements_movement_date_index` (`movement_date`),
  CONSTRAINT `fk_psm_batch_id` FOREIGN KEY (`inventory_batch_id`) REFERENCES `pharmacy_inventory_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_psm_performed_by` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_psm_product_id` FOREIGN KEY (`pharmacy_product_id`) REFERENCES `pharmacy_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_stock_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `adjustment_no` varchar(64) NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `inventory_batch_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) DEFAULT NULL,
  `medication_name` varchar(255) NOT NULL,
  `lot_number` varchar(100) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `adjustment_type` varchar(64) NOT NULL DEFAULT 'Restock / Delivery',
  `quantity_delta` int NOT NULL,
  `previous_quantity` int DEFAULT NULL,
  `new_quantity` int DEFAULT NULL,
  `reason` text,
  `status` varchar(40) NOT NULL DEFAULT 'Completed',
  `supporting_document_ref` varchar(180) DEFAULT NULL,
  `inventory_count_id` bigint unsigned DEFAULT NULL,
  `adjusted_by` bigint unsigned DEFAULT NULL,
  `adjusted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_stock_adjustments_adjustment_no_unique` (`adjustment_no`),
  KEY `pharmacy_stock_adjustments_medicine_code_index` (`medicine_code`),
  KEY `pharmacy_stock_adjustments_medication_name_index` (`medication_name`),
  KEY `pharmacy_stock_adjustments_adjusted_by_index` (`adjusted_by`),
  KEY `pharmacy_stock_adjustments_adjusted_at_index` (`adjusted_at`),
  KEY `pharmacy_stock_adjustments_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_stock_adjustments_inventory_batch_id_index` (`inventory_batch_id`),
  KEY `pharmacy_stock_adjustments_status_index` (`status`),
  KEY `pharmacy_stock_adjustments_inventory_count_id_index` (`inventory_count_id`),
  KEY `pharmacy_stock_adjustments_reviewed_by_index` (`reviewed_by`),
  KEY `pharmacy_stock_adjustments_approved_by_index` (`approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_inventory_counts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `count_no` varchar(64) NOT NULL,
  `title` varchar(180) NOT NULL,
  `category_scope` varchar(100) DEFAULT NULL,
  `count_date` date NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'Draft',
  `counted_by` bigint unsigned NOT NULL,
  `counted_at` timestamp NULL DEFAULT NULL,
  `submitted_by` bigint unsigned DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `remarks` text,
  `review_notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_inventory_counts_count_no_unique` (`count_no`),
  KEY `pharmacy_inventory_counts_category_scope_index` (`category_scope`),
  KEY `pharmacy_inventory_counts_count_date_index` (`count_date`),
  KEY `pharmacy_inventory_counts_status_index` (`status`),
  KEY `pharmacy_inventory_counts_counted_by_index` (`counted_by`),
  KEY `pharmacy_inventory_counts_submitted_by_index` (`submitted_by`),
  KEY `pharmacy_inventory_counts_reviewed_by_index` (`reviewed_by`),
  KEY `pharmacy_inventory_counts_approved_by_index` (`approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_inventory_count_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_inventory_count_id` bigint unsigned NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) DEFAULT NULL,
  `medication_name` varchar(255) NOT NULL,
  `lot_number` varchar(100) DEFAULT NULL,
  `unit` varchar(50) NOT NULL DEFAULT 'unit',
  `system_quantity` int NOT NULL DEFAULT '0',
  `physical_quantity` int DEFAULT NULL,
  `variance` int DEFAULT NULL,
  `pharmacy_stock_adjustment_id` bigint unsigned DEFAULT NULL,
  `remarks` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_inventory_count_items_pharmacy_inventory_count_id_index` (`pharmacy_inventory_count_id`),
  KEY `pharmacy_inventory_count_items_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_inventory_count_items_medicine_code_index` (`medicine_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_supply_receivings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `receiving_no` varchar(64) NOT NULL,
  `pharmacy_order_request_id` bigint unsigned NOT NULL,
  `supplying_department` varchar(150) NOT NULL,
  `delivery_reference` varchar(128) NOT NULL,
  `received_date` date NOT NULL,
  `received_by` bigint unsigned NOT NULL,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `status` varchar(64) NOT NULL DEFAULT 'Pending Receipt',
  `idempotency_key` varchar(128) DEFAULT NULL,
  `remarks` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_supply_receivings_receiving_no_unique` (`receiving_no`),
  UNIQUE KEY `pharmacy_supply_receivings_idempotency_key_unique` (`idempotency_key`),
  KEY `pharmacy_supply_receivings_pharmacy_order_request_id_index` (`pharmacy_order_request_id`),
  KEY `pharmacy_supply_receivings_supplying_department_index` (`supplying_department`),
  KEY `pharmacy_supply_receivings_delivery_reference_index` (`delivery_reference`),
  KEY `pharmacy_supply_receivings_received_date_index` (`received_date`),
  KEY `pharmacy_supply_receivings_received_by_index` (`received_by`),
  KEY `pharmacy_supply_receivings_confirmed_by_index` (`confirmed_by`),
  KEY `pharmacy_supply_receivings_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_supply_receiving_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_supply_receiving_id` bigint unsigned NOT NULL,
  `pharmacy_order_request_item_id` bigint unsigned DEFAULT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) DEFAULT NULL,
  `medication_name` varchar(255) NOT NULL,
  `unit` varchar(50) NOT NULL DEFAULT 'unit',
  `requested_quantity` int NOT NULL DEFAULT '0',
  `delivered_quantity` int NOT NULL DEFAULT '0',
  `accepted_quantity` int NOT NULL DEFAULT '0',
  `rejected_quantity` int NOT NULL DEFAULT '0',
  `lot_number` varchar(100) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `rejection_reason` text,
  `inventory_batch_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pms_rcv_items_rcv_id_idx` (`pharmacy_supply_receiving_id`),
  KEY `pms_rcv_items_req_item_idx` (`pharmacy_order_request_item_id`),
  KEY `pms_rcv_items_prod_id_idx` (`pharmacy_product_id`),
  KEY `pms_rcv_items_batch_id_idx` (`inventory_batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_price_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `change_ref_no` varchar(64) NOT NULL,
  `pharmacy_product_id` bigint unsigned NOT NULL,
  `pharmacy_price_adjustment_id` bigint unsigned DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `sku` varchar(64) NOT NULL,
  `adjustment_type` varchar(64) NOT NULL DEFAULT 'Price Correction',
  `previous_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `previous_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `price_difference` decimal(12,2) NOT NULL DEFAULT '0.00',
  `percentage_change` decimal(8,2) NOT NULL DEFAULT '0.00',
  `change_reason` text NOT NULL,
  `approval_reference` varchar(128) DEFAULT NULL,
  `approved_by_name` varchar(255) DEFAULT NULL,
  `approved_by_position` varchar(255) DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `implemented_by_user_id` bigint unsigned DEFAULT NULL,
  `adjusted_by` bigint unsigned DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `effective_date` date NOT NULL,
  `adjusted_at` timestamp NULL DEFAULT NULL,
  `change_status` varchar(64) NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_price_histories_change_ref_no_unique` (`change_ref_no`),
  KEY `pharmacy_price_histories_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_price_histories_pharmacy_price_adjustment_id_index` (`pharmacy_price_adjustment_id`),
  KEY `pharmacy_price_histories_sku_index` (`sku`),
  KEY `pharmacy_price_histories_effective_date_index` (`effective_date`),
  KEY `pharmacy_price_histories_change_status_index` (`change_status`),
  KEY `pharmacy_price_histories_adjustment_type_index` (`adjustment_type`),
  KEY `pharmacy_price_histories_adjusted_by_index` (`adjusted_by`),
  KEY `pharmacy_price_histories_adjusted_at_index` (`adjusted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_price_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(64) NOT NULL,
  `pharmacy_product_id` bigint unsigned NOT NULL,
  `adjustment_type` varchar(64) NOT NULL DEFAULT 'Price Correction',
  `current_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `proposed_acquisition_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `current_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `proposed_selling_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `price_difference` decimal(12,2) NOT NULL DEFAULT '0.00',
  `percentage_change` decimal(8,2) NOT NULL DEFAULT '0.00',
  `reason` text NOT NULL,
  `supporting_document_ref` varchar(255) DEFAULT NULL,
  `requested_effective_date` date NOT NULL,
  `requested_by` bigint unsigned NOT NULL,
  `adjusted_by` bigint unsigned DEFAULT NULL,
  `requested_at` timestamp NULL DEFAULT NULL,
  `adjusted_at` timestamp NULL DEFAULT NULL,
  `approval_reference_no` varchar(128) DEFAULT NULL,
  `approver_name` varchar(255) DEFAULT NULL,
  `approver_position` varchar(255) DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `approval_document_ref` varchar(255) DEFAULT NULL,
  `approval_remarks` text,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `implemented_by` bigint unsigned DEFAULT NULL,
  `implemented_at` timestamp NULL DEFAULT NULL,
  `implementation_remarks` text,
  `status` varchar(64) NOT NULL DEFAULT 'Pending Approval',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_price_adjustments_request_no_unique` (`request_no`),
  KEY `pharmacy_price_adjustments_pharmacy_product_id_index` (`pharmacy_product_id`),
  KEY `pharmacy_price_adjustments_requested_by_index` (`requested_by`),
  KEY `pharmacy_price_adjustments_approval_reference_no_index` (`approval_reference_no`),
  KEY `pharmacy_price_adjustments_effective_date_index` (`effective_date`),
  KEY `pharmacy_price_adjustments_status_index` (`status`),
  KEY `pharmacy_price_adjustments_adjustment_type_index` (`adjustment_type`),
  KEY `pharmacy_price_adjustments_adjusted_by_index` (`adjusted_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_discount_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `adjustment_no` varchar(64) NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `patient_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(64) NOT NULL DEFAULT 'Discount Applied',
  `previous_discount_type` varchar(64) DEFAULT NULL,
  `new_discount_type` varchar(64) NOT NULL,
  `previous_discount_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `new_discount_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `gross_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vatable_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_exempt_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `previous_discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `previous_net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `new_net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_reference` varchar(128) DEFAULT NULL,
  `approval_status` varchar(64) NOT NULL DEFAULT 'Approved',
  `reason` text,
  `applied_by` bigint unsigned NOT NULL,
  `authorized_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_discount_adjustments_adjustment_no_unique` (`adjustment_no`),
  KEY `pharmacy_discount_adjustments_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_discount_adjustments_patient_id_index` (`patient_id`),
  KEY `pharmacy_discount_adjustments_approval_status_index` (`approval_status`),
  KEY `pharmacy_discount_adjustments_applied_by_index` (`applied_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_order_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_reference` varchar(64) NOT NULL,
  `requesting_department` varchar(150) NOT NULL DEFAULT 'Central Hospital Pharmacy (PMS)',
  `destination_subsystem` varchar(150) NOT NULL,
  `priority` varchar(32) NOT NULL DEFAULT 'Normal',
  `requested_by` bigint unsigned NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reason` text NOT NULL,
  `remarks` text,
  `status` varchar(64) NOT NULL DEFAULT 'Draft',
  `integration_status` varchar(64) NOT NULL DEFAULT 'Pending Subsystem Integration',
  `idempotency_key` varchar(128) DEFAULT NULL,
  `integration_attempts` int unsigned NOT NULL DEFAULT '0',
  `last_integration_attempt_at` timestamp NULL DEFAULT NULL,
  `integration_acknowledged_at` timestamp NULL DEFAULT NULL,
  `last_integration_http_status` smallint unsigned DEFAULT NULL,
  `external_subsystem_reference` varchar(128) DEFAULT NULL,
  `external_requisition_number` varchar(128) DEFAULT NULL,
  `external_subsystem_status` varchar(64) DEFAULT NULL,
  `external_status_synced_at` timestamp NULL DEFAULT NULL,
  `external_acknowledged_at` timestamp NULL DEFAULT NULL,
  `integration_error` text,
  `approved_by_name` varchar(150) DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_notes` text,
  `fulfilled_by_name` varchar(150) DEFAULT NULL,
  `fulfilled_by_user_id` bigint unsigned DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `fulfillment_notes` text,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancellation_reason` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_order_requests_order_reference_unique` (`order_reference`),
  UNIQUE KEY `pharmacy_order_requests_idempotency_key_unique` (`idempotency_key`),
  KEY `pharmacy_order_requests_destination_subsystem_index` (`destination_subsystem`),
  KEY `pharmacy_order_requests_requested_by_index` (`requested_by`),
  KEY `pharmacy_order_requests_request_date_index` (`request_date`),
  KEY `pharmacy_order_requests_status_index` (`status`),
  KEY `pharmacy_order_requests_integration_status_index` (`integration_status`),
  KEY `pharmacy_order_requests_external_requisition_number_index` (`external_requisition_number`),
  KEY `pharmacy_order_requests_external_subsystem_status_index` (`external_subsystem_status`),
  KEY `pharmacy_order_requests_priority_index` (`priority`),
  KEY `pharmacy_order_requests_cancelled_by_index` (`cancelled_by`),
  CONSTRAINT `fk_por_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_order_request_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_order_request_id` bigint unsigned NOT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `generic_name` varchar(255) DEFAULT NULL,
  `brand_name` varchar(255) DEFAULT NULL,
  `strength` varchar(100) DEFAULT NULL,
  `dosage_form` varchar(100) DEFAULT NULL,
  `unit` varchar(50) NOT NULL DEFAULT 'unit',
  `current_stock` int NOT NULL DEFAULT '0',
  `quantity_requested` int NOT NULL,
  `quantity_fulfilled` int NOT NULL DEFAULT '0',
  `specifications` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_order_request_items_pharmacy_order_request_id_index` (`pharmacy_order_request_id`),
  KEY `pharmacy_order_request_items_pharmacy_product_id_index` (`pharmacy_product_id`),
  CONSTRAINT `fk_pori_order_id` FOREIGN KEY (`pharmacy_order_request_id`) REFERENCES `pharmacy_order_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pori_product_id` FOREIGN KEY (`pharmacy_product_id`) REFERENCES `pharmacy_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_supply_catalog_mappings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_product_id` bigint unsigned NOT NULL,
  `pms_medicine_code` varchar(64) NOT NULL,
  `receiver_sku` varchar(128) NOT NULL,
  `receiver_item_id` varchar(128) DEFAULT NULL,
  `receiver_product_name` varchar(255) DEFAULT NULL,
  `receiver_unit` varchar(64) DEFAULT NULL,
  `mapping_source` varchar(32) NOT NULL DEFAULT 'manual',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `mapped_by` bigint unsigned DEFAULT NULL,
  `last_verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pms_supply_catalog_mappings_product_unique` (`pharmacy_product_id`),
  KEY `pms_supply_catalog_mappings_pms_code_index` (`pms_medicine_code`),
  KEY `pms_supply_catalog_mappings_receiver_sku_index` (`receiver_sku`),
  CONSTRAINT `fk_pscm_product_id` FOREIGN KEY (`pharmacy_product_id`) REFERENCES `pharmacy_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pscm_mapped_by` FOREIGN KEY (`mapped_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_replenishment_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(64) NOT NULL,
  `pharmacist_id` bigint unsigned NOT NULL,
  `requesting_department` varchar(150) NOT NULL DEFAULT 'Central Pharmacy (PMS)',
  `target_subsystem` varchar(150) NOT NULL DEFAULT 'Inventory / Supply Chain Subsystem (Demo Boundary)',
  `items_payload` longtext NOT NULL,
  `total_items` int unsigned NOT NULL DEFAULT '0',
  `total_units_requested` int unsigned NOT NULL DEFAULT '0',
  `remarks` text,
  `demo_status` varchar(64) NOT NULL DEFAULT 'Draft',
  `is_demo` tinyint(1) NOT NULL DEFAULT '1',
  `submitted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_replenishment_requests_request_no_unique` (`request_no`),
  KEY `pharmacy_replenishment_requests_pharmacist_id_index` (`pharmacist_id`),
  KEY `pharmacy_replenishment_requests_demo_status_index` (`demo_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prescriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_no` varchar(255) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `status` enum('Pending','Dispensed','Cancelled','Rejected','Returned') NOT NULL DEFAULT 'Pending',
  `notes` text,
  `diagnosis` varchar(255) DEFAULT NULL,
  `prescribed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_notes` text,
  `dispensing_hold` tinyint(1) NOT NULL DEFAULT '0',
  `dispensing_hold_reason` text,
  `dispensing_hold_by` bigint unsigned DEFAULT NULL,
  `dispensing_hold_at` timestamp NULL DEFAULT NULL,
  `clarification_requested` tinyint(1) NOT NULL DEFAULT '0',
  `clarification_reason` text,
  `clarification_requested_by` bigint unsigned DEFAULT NULL,
  `clarification_requested_at` timestamp NULL DEFAULT NULL,
  `clarification_resolved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text,
  `rejected_by` bigint unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prescriptions_prescription_no_unique` (`prescription_no`),
  KEY `prescriptions_patient_id_foreign` (`patient_id`),
  KEY `prescriptions_doctor_id_foreign` (`doctor_id`),
  KEY `prescriptions_status_index` (`status`),
  KEY `prescriptions_verified_by_index` (`verified_by`),
  KEY `idx_rx_doctor_status` (`doctor_id`,`status`),
  KEY `fk_rx_dispensing_hold_by` (`dispensing_hold_by`),
  KEY `fk_rx_clarification_req_by` (`clarification_requested_by`),
  CONSTRAINT `fk_rx_clarification_req_by` FOREIGN KEY (`clarification_requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rx_dispensing_hold_by` FOREIGN KEY (`dispensing_hold_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prescriptions_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `prescriptions_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `prescriptions_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prescription_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_id` bigint unsigned NOT NULL,
  `medication_name` varchar(255) NOT NULL,
  `dosage` varchar(255) NOT NULL,
  `route` varchar(255) DEFAULT NULL,
  `frequency` varchar(255) NOT NULL,
  `duration` varchar(255) NOT NULL,
  `quantity` int NOT NULL,
  `instructions` text,
  `status` enum('Pending','Dispensed') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prescription_items_prescription_id_foreign` (`prescription_id`),
  KEY `prescription_items_status_index` (`status`),
  CONSTRAINT `prescription_items_prescription_id_foreign` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_pos_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_no` varchar(64) NOT NULL,
  `sale_type` varchar(32) NOT NULL DEFAULT 'walk_in',
  `patient_type` varchar(32) NOT NULL DEFAULT 'Outpatient',
  `prescription_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned DEFAULT NULL,
  `patient_admission_id` bigint unsigned DEFAULT NULL,
  `admission_no` varchar(64) DEFAULT NULL,
  `ward_room` varchar(128) DEFAULT NULL,
  `admission_status_snapshot` varchar(32) DEFAULT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `pharmacist_id` bigint unsigned NOT NULL,
  `terminal_id` varchar(64) NOT NULL DEFAULT 'POS-TERM-01',
  `store_code` varchar(64) NOT NULL DEFAULT 'DTCS-PHARM-MAIN',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_type` varchar(64) NOT NULL DEFAULT 'none',
  `discount_rate` decimal(7,4) NOT NULL DEFAULT '0.0000',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_reference` varchar(128) DEFAULT NULL,
  `patient_id_number` varchar(128) DEFAULT NULL,
  `discount_authorized_by` bigint unsigned DEFAULT NULL,
  `discount_approval_status` varchar(64) NOT NULL DEFAULT 'Approved',
  `vatable_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_exempt_sales` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_rate` decimal(7,4) NOT NULL DEFAULT '0.1200',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `grand_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(64) NOT NULL DEFAULT 'Cash',
  `amount_tendered` decimal(12,2) NOT NULL DEFAULT '0.00',
  `change_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_reference` varchar(128) DEFAULT NULL,
  `payment_status` varchar(64) DEFAULT NULL,
  `charge_status` varchar(64) DEFAULT NULL,
  `billing_forwarding_status` varchar(64) DEFAULT NULL,
  `receipt_type` varchar(64) DEFAULT NULL,
  `dispensing_status_snapshot` varchar(64) DEFAULT NULL,
  `status` varchar(32) DEFAULT NULL,
  `is_finalized` tinyint(1) NOT NULL DEFAULT '1',
  `posted_by` bigint unsigned DEFAULT NULL,
  `posted_at` timestamp NULL DEFAULT NULL,
  `voided_by` bigint unsigned DEFAULT NULL,
  `voided_at` timestamp NULL DEFAULT NULL,
  `void_reason` text,
  `refund_amount` decimal(12,2) DEFAULT NULL,
  `refund_type` varchar(32) DEFAULT NULL,
  `refund_reason` text,
  `refunded_by` bigint unsigned DEFAULT NULL,
  `refunded_at` timestamp NULL DEFAULT NULL,
  `idempotency_key` varchar(128) DEFAULT NULL,
  `notes` text,
  `transacted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_pos_transactions_transaction_no_unique` (`transaction_no`),
  UNIQUE KEY `pharmacy_pos_transactions_idempotency_key_unique` (`idempotency_key`),
  KEY `pharmacy_pos_transactions_prescription_id_index` (`prescription_id`),
  KEY `pharmacy_pos_transactions_patient_id_index` (`patient_id`),
  KEY `pharmacy_pos_transactions_pharmacist_id_index` (`pharmacist_id`),
  KEY `pharmacy_pos_transactions_status_index` (`status`),
  KEY `pharmacy_pos_transactions_transacted_at_index` (`transacted_at`),
  KEY `pharmacy_pos_transactions_payment_status_index` (`payment_status`),
  KEY `pharmacy_pos_transactions_charge_status_index` (`charge_status`),
  KEY `pharmacy_pos_transactions_admission_no_index` (`admission_no`),
  KEY `pharmacy_pos_transactions_patient_admission_id_index` (`patient_admission_id`),
  KEY `pharmacy_pos_transactions_billing_forwarding_status_index` (`billing_forwarding_status`),
  KEY `pharmacy_pos_transactions_refunded_by_index` (`refunded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_pos_transaction_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `prescription_item_id` bigint unsigned DEFAULT NULL,
  `pharmacy_product_id` bigint unsigned DEFAULT NULL,
  `medicine_code` varchar(64) DEFAULT NULL,
  `medication_name` varchar(255) NOT NULL,
  `generic_name` varchar(255) DEFAULT NULL,
  `brand_name` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `strength` varchar(100) DEFAULT NULL,
  `dosage_form` varchar(100) DEFAULT NULL,
  `unit` varchar(50) NOT NULL DEFAULT 'unit',
  `lot_number` varchar(100) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `original_selling_price` decimal(12,2) DEFAULT NULL,
  `line_subtotal` decimal(12,2) NOT NULL,
  `is_discount_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `requires_prescription` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_pos_transaction_items_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_pos_transaction_items_prescription_item_id_index` (`prescription_item_id`),
  KEY `pharmacy_pos_transaction_items_pharmacy_product_id_index` (`pharmacy_product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_pos_refunds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `refund_no` varchar(64) NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `refund_type` varchar(32) NOT NULL DEFAULT 'full',
  `refund_amount` decimal(12,2) NOT NULL,
  `refund_reason` text NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'Processed',
  `processed_by` bigint unsigned NOT NULL,
  `processed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `idempotency_key` varchar(128) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_pos_refunds_refund_no_unique` (`refund_no`),
  UNIQUE KEY `pharmacy_pos_refunds_idempotency_key_unique` (`idempotency_key`),
  KEY `pharmacy_pos_refunds_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_pos_refunds_refund_type_index` (`refund_type`),
  KEY `pharmacy_pos_refunds_status_index` (`status`),
  KEY `pharmacy_pos_refunds_processed_by_index` (`processed_by`),
  KEY `pharmacy_pos_refunds_processed_at_index` (`processed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pharmacy_billing_forwardings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `forwarding_no` varchar(64) NOT NULL,
  `idempotency_key` varchar(128) NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned NOT NULL,
  `transaction_reference` varchar(64) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `patient_admission_id` bigint unsigned DEFAULT NULL,
  `patient_reference` varchar(64) NOT NULL,
  `admission_reference` varchar(64) NOT NULL,
  `transaction_date` timestamp NOT NULL,
  `items_payload` longtext NOT NULL,
  `total_charge` decimal(12,2) NOT NULL DEFAULT '0.00',
  `pharmacy_department` varchar(150) NOT NULL DEFAULT 'Central Hospital Pharmacy (PMS)',
  `receiving_subsystem` varchar(150) NOT NULL DEFAULT 'Hospital Inpatient Billing Subsystem',
  `external_billing_reference` varchar(128) DEFAULT NULL,
  `reversal_reference` varchar(128) DEFAULT NULL,
  `status` varchar(64) NOT NULL DEFAULT 'Pending',
  `integration_mode` varchar(64) NOT NULL DEFAULT 'Pending External Billing Contract',
  `attempts` int unsigned NOT NULL DEFAULT '0',
  `forwarded_at` timestamp NULL DEFAULT NULL,
  `last_attempted_at` timestamp NULL DEFAULT NULL,
  `error_message` text,
  `forwarded_by` bigint unsigned DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_billing_forwardings_forwarding_no_unique` (`forwarding_no`),
  UNIQUE KEY `pharmacy_billing_forwardings_idempotency_key_unique` (`idempotency_key`),
  UNIQUE KEY `pharmacy_billing_forwardings_pharmacy_pos_transaction_id_unique` (`pharmacy_pos_transaction_id`),
  KEY `pharmacy_billing_forwardings_transaction_reference_index` (`transaction_reference`),
  KEY `pharmacy_billing_forwardings_patient_id_index` (`patient_id`),
  KEY `pharmacy_billing_forwardings_patient_admission_id_index` (`patient_admission_id`),
  KEY `pharmacy_billing_forwardings_patient_reference_index` (`patient_reference`),
  KEY `pharmacy_billing_forwardings_admission_reference_index` (`admission_reference`),
  KEY `pharmacy_billing_forwardings_transaction_date_index` (`transaction_date`),
  KEY `pharmacy_billing_forwardings_external_billing_reference_index` (`external_billing_reference`),
  KEY `pharmacy_billing_forwardings_status_index` (`status`),
  KEY `pharmacy_billing_forwardings_forwarded_by_index` (`forwarded_by`),
  KEY `pharmacy_billing_forwardings_cancelled_by_index` (`cancelled_by`),
  CONSTRAINT `fk_pbf_admission_id` FOREIGN KEY (`patient_admission_id`) REFERENCES `patient_admissions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pbf_patient_id` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pbf_pos_txn_id` FOREIGN KEY (`pharmacy_pos_transaction_id`) REFERENCES `pharmacy_pos_transactions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dispensing_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_item_id` bigint unsigned NOT NULL,
  `pharmacy_pos_transaction_id` bigint unsigned DEFAULT NULL,
  `pharmacist_id` bigint unsigned NOT NULL,
  `quantity_dispensed` int NOT NULL,
  `lot_number` varchar(255) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `notes` text,
  `dispensed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dispensing_records_prescription_item_id_foreign` (`prescription_item_id`),
  KEY `dispensing_records_pharmacist_id_index` (`pharmacist_id`),
  KEY `dispensing_records_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`),
  CONSTRAINT `dispensing_records_pharmacist_id_foreign` FOREIGN KEY (`pharmacist_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `dispensing_records_prescription_item_id_foreign` FOREIGN KEY (`prescription_item_id`) REFERENCES `prescription_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dispensing_records_pos_txn` FOREIGN KEY (`pharmacy_pos_transaction_id`) REFERENCES `pharmacy_pos_transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- SURGICAL & OPERATING ROOM SYSTEM (SORS)
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `operating_rooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `status` enum('Available','Occupied','Under Maintenance') NOT NULL DEFAULT 'Available',
  `equipment` text,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `operating_rooms_name_unique` (`name`),
  KEY `operating_rooms_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surgical_teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `surgeon_id` bigint unsigned NOT NULL,
  `notes` text,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `surgical_teams_surgeon_id_index` (`surgeon_id`),
  CONSTRAINT `surgical_teams_surgeon_id_foreign` FOREIGN KEY (`surgeon_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surgical_team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `surgical_team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `role_in_team` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surgical_team_members_team_user_unique` (`surgical_team_id`,`user_id`),
  KEY `surgical_team_members_user_id_foreign` (`user_id`),
  CONSTRAINT `surgical_team_members_surgical_team_id_foreign` FOREIGN KEY (`surgical_team_id`) REFERENCES `surgical_teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `surgical_team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surgery_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `procedure_name` varchar(255) NOT NULL,
  `diagnosis` varchar(255) DEFAULT NULL,
  `clinical_indication` text,
  `urgency` enum('Elective','Urgent','Emergency') NOT NULL DEFAULT 'Elective',
  `status` enum('Pending','Accepted','Returned for Clarification','Rejected','Scheduled','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `notes` text,
  `cancellation_reason` text,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_requested_by` bigint unsigned DEFAULT NULL,
  `cancellation_requested_at` timestamp NULL DEFAULT NULL,
  `anesthesia_type` varchar(255) DEFAULT NULL,
  `estimated_duration` int DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `requested_surgery_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surgery_requests_request_no_unique` (`request_no`),
  KEY `surgery_requests_patient_id_foreign` (`patient_id`),
  KEY `surgery_requests_doctor_id_foreign` (`doctor_id`),
  KEY `surgery_requests_status_index` (`status`),
  KEY `idx_surg_req_doctor_status` (`doctor_id`,`status`),
  KEY `idx_surg_req_cancelled_by` (`cancelled_by`),
  CONSTRAINT `surgery_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `surgery_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surgery_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `surgery_request_id` bigint unsigned NOT NULL,
  `replaces_schedule_id` bigint unsigned DEFAULT NULL,
  `operating_room_id` bigint unsigned NOT NULL,
  `surgical_team_id` bigint unsigned DEFAULT NULL,
  `scheduled_by` bigint unsigned NOT NULL,
  `scheduled_at` timestamp NOT NULL,
  `latest_expected_start` timestamp NULL DEFAULT NULL,
  `duration_minutes` int NOT NULL DEFAULT '60',
  `status` enum('Scheduled','Delayed','In Progress','Completed','Cancelled','Postponed') NOT NULL DEFAULT 'Scheduled',
  `approval_status` varchar(32) DEFAULT 'Pending Approval',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_notes` text,
  `emergency_override_used` tinyint(1) NOT NULL DEFAULT '0',
  `emergency_started_by` bigint unsigned DEFAULT NULL,
  `emergency_started_at` timestamp NULL DEFAULT NULL,
  `emergency_justification` text,
  `emergency_approval_status_at_start` varchar(32) DEFAULT NULL,
  `actual_start` timestamp NULL DEFAULT NULL,
  `actual_end` timestamp NULL DEFAULT NULL,
  `previous_readiness_status` varchar(32) DEFAULT NULL,
  `readiness_status` enum('Pending Prep','Preparing','Ready') NOT NULL DEFAULT 'Pending Prep',
  `readiness_notes` text,
  `preop_checklist` json DEFAULT NULL,
  `readiness_updated_by` bigint unsigned DEFAULT NULL,
  `readiness_updated_at` timestamp NULL DEFAULT NULL,
  `notes` text,
  `cancellation_reason` text,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_snapshot` json DEFAULT NULL,
  `postponement_reason` text,
  `postponed_by` bigint unsigned DEFAULT NULL,
  `postponed_at` timestamp NULL DEFAULT NULL,
  `doctor_cancellation_review_required` tinyint(1) NOT NULL DEFAULT '0',
  `doctor_cancellation_reviewed_by` bigint unsigned DEFAULT NULL,
  `doctor_cancellation_reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `surgery_schedules_surgery_request_id_foreign` (`surgery_request_id`),
  KEY `surgery_schedules_operating_room_id_foreign` (`operating_room_id`),
  KEY `surgery_schedules_surgical_team_id_foreign` (`surgical_team_id`),
  KEY `surgery_schedules_scheduled_by_index` (`scheduled_by`),
  KEY `surgery_schedules_status_index` (`status`),
  KEY `idx_surg_sched_at_status` (`scheduled_at`,`status`),
  KEY `idx_surg_sched_replaces` (`replaces_schedule_id`),
  CONSTRAINT `surgery_schedules_operating_room_id_foreign` FOREIGN KEY (`operating_room_id`) REFERENCES `operating_rooms` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `surgery_schedules_scheduled_by_foreign` FOREIGN KEY (`scheduled_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `surgery_schedules_surgery_request_id_foreign` FOREIGN KEY (`surgery_request_id`) REFERENCES `surgery_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `surgery_schedules_surgical_team_id_foreign` FOREIGN KEY (`surgical_team_id`) REFERENCES `surgical_teams` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `surgery_schedule_delays` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `surgery_schedule_id` bigint unsigned NOT NULL,
  `reported_by` bigint unsigned NOT NULL,
  `delay_reason` text NOT NULL,
  `original_scheduled_at` timestamp NOT NULL,
  `previous_expected_start` timestamp NULL DEFAULT NULL,
  `revised_expected_start` timestamp NOT NULL,
  `approval_status_at_report` varchar(32) DEFAULT NULL,
  `reported_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_surg_delay_sched_reported` (`surgery_schedule_id`,`reported_at`),
  KEY `fk_surg_delay_reporter` (`reported_by`),
  CONSTRAINT `fk_surg_delay_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_surg_delay_schedule` FOREIGN KEY (`surgery_schedule_id`) REFERENCES `surgery_schedules` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- DIETITIAN & NUTRITION MANAGEMENT SYSTEM (DNMS)
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `diet_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_no` varchar(255) NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `patient_admission_id` bigint unsigned DEFAULT NULL,
  `supersedes_request_id` bigint unsigned DEFAULT NULL,
  `amendment_reason` text,
  `encounter_status` varchar(32) DEFAULT NULL,
  `admission_no` varchar(64) DEFAULT NULL,
  `ward_room_bed` varchar(255) DEFAULT NULL,
  `diet_type` varchar(255) NOT NULL,
  `food_texture` varchar(64) DEFAULT NULL,
  `fluid_consistency` varchar(64) DEFAULT NULL,
  `fluid_restriction_ml` int unsigned DEFAULT NULL,
  `feeding_instructions` json DEFAULT NULL,
  `feeding_instructions_other` varchar(500) DEFAULT NULL,
  `allergies` text,
  `documented_allergies` json DEFAULT NULL,
  `additional_allergies` json DEFAULT NULL,
  `food_intolerances` json DEFAULT NULL,
  `food_restrictions` text,
  `food_restrictions_list` json DEFAULT NULL,
  `clinical_indication` text,
  `clinical_notes` text,
  `nutrition_considerations` text,
  `status` enum('Pending','Accepted','Returned for Clarification','Rejected','Active','Completed','Cancelled','Discontinued') NOT NULL DEFAULT 'Pending',
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `effective_at` timestamp NULL DEFAULT NULL,
  `duration_type` varchar(32) DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `is_npo` tinyint(1) NOT NULL DEFAULT '0',
  `npo_discontinuation_plan` varchar(500) DEFAULT NULL,
  `npo_acknowledged_by` bigint unsigned DEFAULT NULL,
  `npo_acknowledged_at` timestamp NULL DEFAULT NULL,
  `npo_coordination_notes` text,
  `dietitian_review_notes` text,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `discontinued_reason` text,
  `discontinued_by` bigint unsigned DEFAULT NULL,
  `discontinued_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_review_required` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diet_requests_request_no_unique` (`request_no`),
  KEY `diet_requests_patient_id_foreign` (`patient_id`),
  KEY `diet_requests_doctor_id_foreign` (`doctor_id`),
  KEY `diet_requests_status_index` (`status`),
  KEY `idx_diet_req_doctor_status` (`doctor_id`,`status`),
  KEY `idx_diet_req_admission` (`patient_admission_id`),
  KEY `idx_diet_req_is_npo` (`is_npo`),
  KEY `diet_requests_supersedes_idx` (`supersedes_request_id`),
  CONSTRAINT `diet_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `diet_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nutrition_assessments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `diet_request_id` bigint unsigned NOT NULL,
  `diet_plan_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `dietitian_id` bigint unsigned NOT NULL,
  `assessment_type` varchar(32) NOT NULL DEFAULT 'Initial',
  `medical_dietary_history` text,
  `weight_kg` decimal(6,2) DEFAULT NULL,
  `height_cm` decimal(6,2) DEFAULT NULL,
  `bmi` decimal(5,2) DEFAULT NULL,
  `nutritional_measurements` text,
  `nutritional_requirements` text,
  `nutrition_concerns` text,
  `assessment_findings` text NOT NULL,
  `recommendations` text NOT NULL,
  `assessed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nutrition_assessments_dietitian_id_foreign` (`dietitian_id`),
  KEY `na_request_assessed_idx` (`diet_request_id`,`assessed_at`),
  KEY `na_patient_assessed_idx` (`patient_id`,`assessed_at`),
  KEY `na_plan_assessed_idx` (`diet_plan_id`,`assessed_at`),
  CONSTRAINT `nutrition_assessments_diet_plan_id_foreign` FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `nutrition_assessments_diet_request_id_foreign` FOREIGN KEY (`diet_request_id`) REFERENCES `diet_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nutrition_assessments_dietitian_id_foreign` FOREIGN KEY (`dietitian_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nutrition_assessments_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `diet_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `diet_request_id` bigint unsigned NOT NULL,
  `dietitian_id` bigint unsigned NOT NULL,
  `plan_details` text NOT NULL,
  `portion_guidelines` text,
  `preparation_instructions` text,
  `assessment_notes` text,
  `total_calories` int DEFAULT NULL,
  `protein_grams` decimal(8,2) DEFAULT NULL,
  `carb_grams` decimal(8,2) DEFAULT NULL,
  `fat_grams` decimal(8,2) DEFAULT NULL,
  `start_date` date NOT NULL,
  `original_start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `original_end_date` date DEFAULT NULL,
  `extension_reason` text,
  `extended_by` bigint unsigned DEFAULT NULL,
  `extended_at` timestamp NULL DEFAULT NULL,
  `hold_reason` text,
  `review_date` date DEFAULT NULL,
  `status` enum('Draft','Active','Revised','On Hold','Completed','Expired','Superseded','Discontinued') NOT NULL DEFAULT 'Active',
  `notes` text,
  `coordination_status` varchar(64) DEFAULT NULL,
  `coordination_notes` text,
  `last_coordinated_at` timestamp NULL DEFAULT NULL,
  `last_coordinated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `activated_by` bigint unsigned DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint unsigned DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `discontinued_reason` text,
  `discontinued_by` bigint unsigned DEFAULT NULL,
  `discontinued_at` timestamp NULL DEFAULT NULL,
  `supersedes_plan_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diet_plans_diet_request_id_unique` (`diet_request_id`),
  KEY `diet_plans_dietitian_id_index` (`dietitian_id`),
  KEY `diet_plans_status_index` (`status`),
  KEY `diet_plans_supersedes_idx` (`supersedes_plan_id`),
  CONSTRAINT `diet_plans_diet_request_id_foreign` FOREIGN KEY (`diet_request_id`) REFERENCES `diet_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `diet_plans_dietitian_id_foreign` FOREIGN KEY (`dietitian_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `meal_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `diet_plan_id` bigint unsigned NOT NULL,
  `meal_type` enum('Breakfast','Mid-Morning Snack','Lunch','Afternoon Snack','Dinner','Bedtime Snack') NOT NULL,
  `meal_date` date NOT NULL,
  `scheduled_time` varchar(16) DEFAULT NULL,
  `menu` text NOT NULL,
  `portion_size` varchar(150) DEFAULT NULL,
  `preparation_instructions` text,
  `calories` int DEFAULT NULL,
  `is_served` tinyint(1) NOT NULL DEFAULT '0',
  `preparation_status` varchar(32) NOT NULL DEFAULT 'Not Started',
  `preparation_started_at` timestamp NULL DEFAULT NULL,
  `preparation_ready_at` timestamp NULL DEFAULT NULL,
  `preparation_issue` text,
  `preparation_issue_by` bigint unsigned DEFAULT NULL,
  `preparation_issue_at` timestamp NULL DEFAULT NULL,
  `delivery_status` varchar(32) DEFAULT 'Pending',
  `prepared_by` bigint unsigned DEFAULT NULL,
  `dispatched_by` bigint unsigned DEFAULT NULL,
  `dispatched_at` timestamp NULL DEFAULT NULL,
  `delivery_destination` varchar(180) DEFAULT NULL,
  `delivered_by` bigint unsigned DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `delivery_notes` text,
  `refusal_reason` text,
  `refused_at` timestamp NULL DEFAULT NULL,
  `failure_reason` text,
  `failed_at` timestamp NULL DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `meal_schedules_diet_plan_id_foreign` (`diet_plan_id`),
  KEY `meal_schedules_prep_status_idx` (`preparation_status`),
  CONSTRAINT `meal_schedules_diet_plan_id_foreign` FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `meal_delivery_delays` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `meal_schedule_id` bigint unsigned NOT NULL,
  `reported_by` bigint unsigned NOT NULL,
  `delay_reason` text NOT NULL,
  `original_scheduled_at` timestamp NULL DEFAULT NULL,
  `expected_delivery_at` timestamp NULL DEFAULT NULL,
  `notes` text,
  `reported_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `meal_delays_schedule_idx` (`meal_schedule_id`),
  KEY `meal_delays_reporter_idx` (`reported_by`),
  CONSTRAINT `meal_delivery_delays_meal_schedule_id_foreign` FOREIGN KEY (`meal_schedule_id`) REFERENCES `meal_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `meal_delivery_delays_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dietary_coordination_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `diet_plan_id` bigint unsigned DEFAULT NULL,
  `diet_request_id` bigint unsigned NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `dietitian_id` bigint unsigned NOT NULL,
  `coordination_status` varchar(64) NOT NULL DEFAULT 'Coordinated with Food Service',
  `food_service_notes` text NOT NULL,
  `special_instructions_summary` text,
  `effective_at` timestamp NULL DEFAULT NULL,
  `coordinated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dietary_coordination_logs_dietitian_id_foreign` (`dietitian_id`),
  KEY `dcl_request_coord_idx` (`diet_request_id`,`coordinated_at`),
  KEY `dcl_plan_coord_idx` (`diet_plan_id`,`coordinated_at`),
  KEY `dcl_patient_coord_idx` (`patient_id`,`coordinated_at`),
  CONSTRAINT `dietary_coordination_logs_diet_plan_id_foreign` FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dietary_coordination_logs_diet_request_id_foreign` FOREIGN KEY (`diet_request_id`) REFERENCES `diet_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dietary_coordination_logs_dietitian_id_foreign` FOREIGN KEY (`dietitian_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dietary_coordination_logs_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- VIRTUAL MEDISENSE AI
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `medisense_interactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned DEFAULT NULL,
  `task` varchar(100) NOT NULL,
  `provider` varchar(100) NOT NULL,
  `status` varchar(50) NOT NULL,
  `result_summary` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `logged_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_medisense_user` (`user_id`),
  KEY `idx_medisense_patient` (`patient_id`),
  KEY `idx_medisense_task` (`task`),
  CONSTRAINT `medisense_interactions_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medisense_interactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════════════
-- ESSENTIAL REFERENCE & CONFIGURATION DATA (NO PRODUCTION OPERATIONAL RECORDS)
-- ════════════════════════════════════════════════════════════════════════════

-- 1. System Roles (12 roles)
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('System Administrator', 'admin', 'admin.dashboard', 'Full access to all modules and system settings', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Doctor', 'doctor', 'doctor.dashboard', 'Order tests, prescriptions, surgeries, and diet requests', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Medical Technologist', 'med-tech', 'lab.dashboard', 'Receive and process laboratory requests, encode results', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Radiologic Technologist', 'rad-tech', 'radiology.dashboard', 'Perform imaging procedures and upload images', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Radiologist', 'radiologist', 'radiology.dashboard', 'Interpret imaging results and approve radiology reports', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Pharmacist', 'pharmacist', 'pharmacy.dashboard', 'Verify and dispense prescriptions', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Dietitian / Nutritionist', 'dietitian', 'diet.dashboard', 'Create and manage therapeutic diet plans', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('OR Coordinator', 'or-coordinator', 'surgery.dashboard', 'Manage surgery requests, schedule operations, assign operating rooms, and coordinate OR readiness', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Patient', 'patient', 'patient.dashboard', NULL, NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('Super Administrator', 'super_admin', 'super-admin.dashboard', 'Master system authority: governance, security, catalogs. No automatic clinical or patient-data access.', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('OR Staff', 'or-staff', 'surgery.dashboard', 'View assigned surgery schedules, update operating-room preparation/readiness, and record authorized operational updates', NOW(), NOW());
INSERT IGNORE INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`) VALUES ('DNMS Staff', 'dnms-staff', 'diet.meals.index', 'Dietary and Nutrition Management staff responsible for meal preparation, dispatch, delivery confirmation, and operational issue reporting.', NOW(), NOW());

-- 2. Granular RBAC Permissions (121 permissions)
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Doctor accounts', 'accounts.doctor.manage', 'Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Staff accounts', 'accounts.staff.manage', 'Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View operational monitoring', 'operations.monitor.view', 'Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage hospital branding and settings', 'settings.hospital.manage', 'Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Clinical Consultation', 'clinical.consultations.create', 'Clinical Care', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Sign Clinical Notes', 'clinical.notes.sign', 'Clinical Care', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Prescribe Medication', 'clinical.prescribe', 'Clinical Care', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Access Medical Records', 'clinical.records.view', 'Clinical Care', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Order Diagnostics', 'diagnostics.order', 'Clinical Care', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Diagnostic Results', 'diagnostics.results.view', 'Clinical Care', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Access MediSense AI', 'medisense.access', 'Clinical Care', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Nutrition Assessments', 'dnms.assessments.create', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Update Nutrition Assessments', 'dnms.assessments.update', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Confirm Meal Delivery Outcomes', 'dnms.meals.deliver', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Dispatch Prepared Meals', 'dnms.meals.dispatch', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Report Meal Prep & Delivery Issues', 'dnms.meals.issues.report', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Track Meal Preparation & Delivery', 'dnms.meals.manage', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Record Meal Preparation Progress', 'dnms.meals.prepare', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Meal Preparation Queue', 'dnms.meals.view', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Activate Therapeutic Diet Plans', 'dnms.plans.activate', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Complete Diet Plans', 'dnms.plans.complete', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Diet Plans', 'dnms.plans.create', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Discontinue Therapeutic Diet Plans', 'dnms.plans.discontinue', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Update Diet Plans', 'dnms.plans.update', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Diet Plans', 'dnms.plans.view', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Nutrition Reports', 'dnms.reports.view', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Diet Requests', 'dnms.requests.create', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Own Diet Requests', 'dnms.requests.manage', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Review Clinical Diet Requests', 'dnms.requests.review', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Diet Requests', 'dnms.requests.view', 'DNMS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Appointments', 'appointments.manage', 'Hospital Operations', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Acknowledge Critical Lab Alerts', 'lis.alerts.acknowledge', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Record Critical Alert Notifications', 'lis.alerts.manage', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Critical Lab Alerts', 'lis.alerts.view', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Approve Lab Ranges & Critical Limits', 'lis.catalog.approve_ranges', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Lab Test Technical Config', 'lis.catalog.manage', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Lab Test Catalog & Ranges', 'lis.catalog.view', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Lab Requests', 'lis.requests.create', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Lab Requests', 'lis.requests.view', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Monitor Lab Reagents & Consumables', 'lis.resources.view', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Correct Released Laboratory Results', 'lis.results.correct', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Enter Lab Results', 'lis.results.enter', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Release Lab Results', 'lis.results.release', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Verify Lab Results', 'lis.results.verify', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Receive & Manage Lab Specimens', 'lis.specimens.manage', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Process Lab Specimens', 'lis.specimens.process', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Laboratory Specimens', 'lis.specimens.view', 'Laboratory', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Access Patient Portal', 'patient.portal.access', 'Patient Portal', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Approve or Reject Stock Adjustments', 'pms.adjustments.approve', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Stock Adjustment Requests', 'pms.adjustments.create', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Forward & Retry Inpatient Billing Charges', 'pms.billing.forward', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Inpatient Billing Forwarding Records', 'pms.billing.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Inpatient Medication Charges', 'pms.charges.manage', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Perform Physical Inventory Counts', 'pms.counts.perform', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Review & Approve Inventory Counts', 'pms.counts.review', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Approve Custom Override Discounts', 'pms.discounts.custom_override', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Apply Institutional Employee Discounts', 'pms.discounts.institutional', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage & Adjust Pharmacy Discounts', 'pms.discounts.manage', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Dispense Medication', 'pms.dispense', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Pharmacy Inventory', 'pms.inventory.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Approve & Receive Subsystem Orders', 'pms.orders.approve', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Cancel or Reject Subsystem Orders', 'pms.orders.cancel', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Subsystem Order Requests', 'pms.orders.create', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Fulfill Subsystem Order Requests', 'pms.orders.fulfill', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create & Manage Subsystem Order Requests', 'pms.orders.manage', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Submit Subsystem Order Requests', 'pms.orders.submit', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Subsystem Order Requests & PDF', 'pms.orders.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Access Pharmacy POS & Process Sales', 'pms.pos.access', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Apply POS Discounts', 'pms.pos.discount', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Process POS Refunds & Voids', 'pms.pos.refund_void', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Verify Prescription', 'pms.prescriptions.verify', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Prescriptions', 'pms.prescriptions.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Record Paper Approval for Price Changes', 'pms.pricing.approve', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Product Price History', 'pms.pricing.history', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Encode & Implement Approved Price Changes', 'pms.pricing.implement', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Product Pricing', 'pms.pricing.manage', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Submit Proposed Price Adjustments', 'pms.pricing.request', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Pharmacy Price Management', 'pms.pricing.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Activate or Deactivate Pharmacy Products', 'pms.products.activate', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Add New Medicine to Product Catalog', 'pms.products.create', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Edit Pharmacy Product Details', 'pms.products.edit', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Update Pharmacy Product Information', 'pms.products.update', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Product Catalog', 'pms.products.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Confirm Supply Delivery Receipt', 'pms.receiving.confirm', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Record Supply Deliveries', 'pms.receiving.record', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Prepare Demo Replenishment Requests', 'pms.replenishment.demo', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Pharmacy Reports', 'pms.reports.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Pharmacy Sales & Transaction Records', 'pms.sales.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Stock Monitoring & Movements', 'pms.stock.view', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Internal Supply Requests', 'pms.supply_requests.create', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Submit Internal Supply Requests', 'pms.supply_requests.submit', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Track Internal Supply Requests', 'pms.supply_requests.track', 'Pharmacy', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Upload Radiology Images', 'ris.images.upload', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Imaging Procedures', 'ris.procedures.manage', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Approve Radiology Reports', 'ris.reports.approve', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Prepare Radiology Reports', 'ris.reports.prepare', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Release Radiology Report', 'ris.reports.release', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Review Radiology Reports', 'ris.reports.review', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Imaging Requests', 'ris.requests.create', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Imaging Requests', 'ris.requests.view', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Pre-Operative Checklists', 'sors.checklist.manage', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Execute OR Procedures', 'sors.procedures.execute', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Update OR Readiness', 'sors.readiness.update', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Surgery Reports', 'sors.reports.view', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Create Surgery Requests', 'sors.requests.create', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage Surgery Requests', 'sors.requests.manage', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Surgery Requests', 'sors.requests.view', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Approve OR Schedules', 'sors.schedules.approve', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage OR Schedules', 'sors.schedules.manage', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View OR Schedules', 'sors.schedules.view', 'SORS', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Review roles and access structure', 'access.roles.review', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage privileged Admin accounts', 'accounts.admin.manage', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Authorize Doctor account provisioning', 'accounts.doctor-provisioning.authorize', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Export protected audit vault', 'audit.vault.export', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View protected audit vault', 'audit.vault.view', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage master diagnostic/service catalog', 'catalog.master.manage', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage clinical code systems', 'clinical-codes.manage', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage database backups', 'settings.backup.manage', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage maintenance mode', 'settings.maintenance.manage', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Manage security settings', 'settings.security.manage', 'Super Admin', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Super Admin dashboard', 'superadmin.dashboard.view', 'Super Admin', NOW(), NOW());

-- 3. Default Role-Permission Bindings (slug-based, idempotent)
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'admin'
WHERE p.`slug` IN ('accounts.doctor.manage', 'accounts.staff.manage', 'dnms.meals.view', 'dnms.plans.view', 'dnms.reports.view', 'dnms.requests.view', 'lis.alerts.view', 'lis.catalog.view', 'lis.resources.view', 'lis.specimens.view', 'operations.monitor.view', 'pms.adjustments.approve', 'pms.adjustments.create', 'pms.billing.forward', 'pms.billing.view', 'pms.counts.perform', 'pms.counts.review', 'pms.discounts.custom_override', 'pms.discounts.institutional', 'pms.inventory.view', 'pms.orders.approve', 'pms.orders.cancel', 'pms.orders.create', 'pms.orders.fulfill', 'pms.orders.manage', 'pms.orders.submit', 'pms.orders.view', 'pms.prescriptions.view', 'pms.pricing.approve', 'pms.pricing.history', 'pms.pricing.manage', 'pms.pricing.view', 'pms.products.create', 'pms.products.edit', 'pms.products.view', 'pms.receiving.confirm', 'pms.receiving.record', 'pms.reports.view', 'pms.stock.view', 'pms.supply_requests.create', 'pms.supply_requests.submit', 'pms.supply_requests.track', 'settings.hospital.manage', 'sors.reports.view', 'sors.requests.view', 'sors.schedules.approve', 'sors.schedules.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'dietitian'
WHERE p.`slug` IN ('dnms.assessments.create', 'dnms.assessments.update', 'dnms.meals.manage', 'dnms.meals.view', 'dnms.plans.activate', 'dnms.plans.complete', 'dnms.plans.create', 'dnms.plans.discontinue', 'dnms.plans.update', 'dnms.plans.view', 'dnms.reports.view', 'dnms.requests.review', 'dnms.requests.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'dnms-staff'
WHERE p.`slug` IN ('dnms.meals.deliver', 'dnms.meals.dispatch', 'dnms.meals.issues.report', 'dnms.meals.prepare', 'dnms.meals.view', 'dnms.plans.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'doctor'
WHERE p.`slug` IN ('diagnostics.order', 'diagnostics.results.view', 'dnms.plans.view', 'dnms.requests.create', 'dnms.requests.manage', 'dnms.requests.view', 'lis.alerts.acknowledge', 'lis.alerts.view', 'lis.catalog.view', 'lis.requests.create', 'lis.requests.view', 'pms.inventory.view', 'pms.prescriptions.view', 'pms.reports.view', 'ris.requests.create', 'ris.requests.view', 'sors.requests.create', 'sors.requests.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'med-tech'
WHERE p.`slug` IN ('lis.alerts.acknowledge', 'lis.alerts.manage', 'lis.alerts.view', 'lis.catalog.manage', 'lis.catalog.view', 'lis.requests.view', 'lis.resources.view', 'lis.results.correct', 'lis.results.enter', 'lis.results.release', 'lis.results.verify', 'lis.specimens.manage', 'lis.specimens.process', 'lis.specimens.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'or-coordinator'
WHERE p.`slug` IN ('sors.checklist.manage', 'sors.procedures.execute', 'sors.readiness.update', 'sors.reports.view', 'sors.requests.manage', 'sors.requests.view', 'sors.schedules.manage', 'sors.schedules.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'or-staff'
WHERE p.`slug` IN ('sors.checklist.manage', 'sors.readiness.update', 'sors.requests.view', 'sors.schedules.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'pharmacist'
WHERE p.`slug` IN ('pms.adjustments.create', 'pms.billing.forward', 'pms.billing.view', 'pms.charges.manage', 'pms.counts.perform', 'pms.discounts.institutional', 'pms.discounts.manage', 'pms.dispense', 'pms.inventory.view', 'pms.orders.approve', 'pms.orders.cancel', 'pms.orders.create', 'pms.orders.fulfill', 'pms.orders.manage', 'pms.orders.submit', 'pms.orders.view', 'pms.pos.access', 'pms.pos.discount', 'pms.pos.refund_void', 'pms.prescriptions.verify', 'pms.prescriptions.view', 'pms.pricing.approve', 'pms.pricing.history', 'pms.pricing.manage', 'pms.pricing.request', 'pms.pricing.view', 'pms.products.activate', 'pms.products.create', 'pms.products.edit', 'pms.products.update', 'pms.products.view', 'pms.receiving.confirm', 'pms.receiving.record', 'pms.replenishment.demo', 'pms.reports.view', 'pms.sales.view', 'pms.stock.view', 'pms.supply_requests.create', 'pms.supply_requests.submit', 'pms.supply_requests.track');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'rad-tech'
WHERE p.`slug` IN ('ris.images.upload', 'ris.procedures.manage', 'ris.reports.prepare', 'ris.requests.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'radiologist'
WHERE p.`slug` IN ('diagnostics.results.view', 'ris.reports.approve', 'ris.reports.release', 'ris.reports.review', 'ris.requests.view');
INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id` FROM `permissions` p JOIN `roles` r ON r.`slug` = 'super_admin'
WHERE p.`slug` IN ('access.roles.review', 'accounts.admin.manage', 'accounts.doctor-provisioning.authorize', 'audit.vault.export', 'audit.vault.view', 'catalog.master.manage', 'clinical-codes.manage', 'dnms.plans.view', 'dnms.reports.view', 'dnms.requests.view', 'lis.alerts.view', 'lis.catalog.approve_ranges', 'lis.catalog.manage', 'lis.catalog.view', 'lis.resources.view', 'lis.specimens.view', 'pms.adjustments.approve', 'pms.adjustments.create', 'pms.billing.forward', 'pms.billing.view', 'pms.counts.perform', 'pms.counts.review', 'pms.discounts.custom_override', 'pms.discounts.institutional', 'pms.orders.approve', 'pms.orders.cancel', 'pms.orders.create', 'pms.orders.fulfill', 'pms.orders.manage', 'pms.orders.submit', 'pms.orders.view', 'pms.pricing.history', 'pms.pricing.implement', 'pms.pricing.manage', 'pms.pricing.view', 'pms.products.create', 'pms.products.edit', 'pms.products.view', 'pms.receiving.confirm', 'pms.receiving.record', 'pms.stock.view', 'pms.supply_requests.create', 'pms.supply_requests.submit', 'pms.supply_requests.track', 'settings.backup.manage', 'settings.maintenance.manage', 'settings.security.manage', 'sors.reports.view', 'sors.requests.view', 'sors.schedules.view', 'superadmin.dashboard.view');

-- 4. Clinical Coding Systems (ICD-11, CPT, LOINC)
INSERT IGNORE INTO `clinical_code_systems` (`system_key`, `name`, `kind`, `license_status`, `created_at`, `updated_at`) VALUES ('ICD-11', 'ICD-11 (WHO) — diagnosis classification', 'diagnosis', 'unverified', NOW(), NOW());
INSERT IGNORE INTO `clinical_code_systems` (`system_key`, `name`, `kind`, `license_status`, `created_at`, `updated_at`) VALUES ('CPT', 'CPT (AMA) — procedure codes', 'procedure', 'unverified', NOW(), NOW());
INSERT IGNORE INTO `clinical_code_systems` (`system_key`, `name`, `kind`, `license_status`, `created_at`, `updated_at`) VALUES ('LOINC', 'LOINC (Regenstrief) — laboratory observations', 'observation', 'unverified', NOW(), NOW());

-- 5. Laboratory Test Categories (8 categories)
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (1, 'Hematology', 'HEM', 'Blood cell counts and related tests', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (2, 'Clinical Chemistry', 'CHEM', 'Biochemical analysis of blood and serum', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (3, 'Microbiology', 'MICRO', 'Culture and sensitivity tests', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (4, 'Urinalysis', 'URI', 'Urine analysis and microscopy', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (5, 'Serology / Immunology', 'SERO', 'Antibody and antigen tests', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (6, 'Coagulation', 'COAG', 'Clotting and bleeding time tests', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (7, 'Hormones / Endocrine', 'ENDO', 'Thyroid, hormonal panels', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();
INSERT INTO `lab_test_categories` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES (8, 'Blood Banking', 'BB', 'Blood type, crossmatch and transfusion tests', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `is_active` = VALUES(`is_active`), `updated_at` = NOW();

-- 6. Laboratory Test Catalog (22 tests with verified specimen & result configurations)
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (1, 1, 'Complete Blood Count (CBC)', 'CBC', '4.5–11.0', 'x10³/µL', 'Automated', 'Whole Blood (EDTA)', 'Lavender-top EDTA Tube', '3 mL', 'Invert tube gently 8–10 times immediately after collection to prevent microclots.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '250.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (2, 1, 'Hemoglobin', 'HGB', '12.0–17.5', 'g/dL', 'Automated', 'Whole Blood (EDTA)', 'Lavender-top EDTA Tube', '3 mL', 'Invert tube gently 8–10 times immediately after collection.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '150.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (3, 1, 'Hematocrit', 'HCT', '36–50', '%', 'Automated', 'Whole Blood (EDTA)', 'Lavender-top EDTA Tube', '3 mL', 'Invert tube gently 8–10 times immediately after collection.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '150.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (4, 1, 'Platelet Count', 'PLT', '150–400', 'x10³/µL', 'Automated', 'Whole Blood (EDTA)', 'Lavender-top EDTA Tube', '3 mL', 'Invert tube gently 8–10 times immediately after collection to prevent clumping.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '200.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (5, 1, 'Erythrocyte Sedimentation Rate', 'ESR', '0–20', 'mm/hr', 'Automated', 'Whole Blood (EDTA)', 'Lavender-top EDTA Tube', '3 mL', 'Invert tube gently 8–10 times. Confirm EDTA vs 3.8% citrate tube per analyzer SOP.', 0, 'Analyze within 4 hours at room temperature', 'Numeric', NULL, 1, 0, NULL, '180.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (6, 2, 'Fasting Blood Sugar (FBS)', 'FBS', '70–99', 'mg/dL', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', '8–12 hours overnight fasting required. Separate serum promptly to prevent glycolysis.', 1, NULL, 'Numeric', NULL, 1, 0, NULL, '150.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (7, 2, 'Blood Urea Nitrogen (BUN)', 'BUN', '7–20', 'mg/dL', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Allow blood to clot 30 minutes before centrifugation.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '200.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (8, 2, 'Serum Creatinine', 'CREA', '0.7–1.2', 'mg/dL', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Allow blood to clot 30 minutes before centrifugation.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '200.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (9, 2, 'SGPT (ALT)', 'SGPT', '7–56', 'U/L', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Avoid hemolysis; allow blood to clot before centrifugation.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '250.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (10, 2, 'SGOT (AST)', 'SGOT', '10–40', 'U/L', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Avoid hemolysis; allow blood to clot before centrifugation.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '250.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (11, 2, 'Total Cholesterol', 'CHOL', '<200', 'mg/dL', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', '9–12 hours overnight fasting recommended for lipid assessment.', 1, NULL, 'Numeric', NULL, 1, 0, NULL, '280.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (12, 2, 'Triglycerides', 'TRIG', '<150', 'mg/dL', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', '9–12 hours overnight fasting required prior to collection.', 1, NULL, 'Numeric', NULL, 1, 0, NULL, '280.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (13, 2, 'Uric Acid', 'UA', '3.5–7.2', 'mg/dL', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Allow blood to clot 30 minutes before centrifugation.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '200.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (14, 4, 'Routine Urinalysis', 'RUA', 'Refer to form', '', 'Automated', 'Urine (Midstream)', 'Clean Urine Container', '15 mL', 'Collect fresh midstream urine specimen; transport to laboratory within 1 hour.', 0, NULL, 'Semi-Quantitative', NULL, 1, 0, NULL, '120.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (15, 4, 'Urine Culture & Sensitivity', 'UCS', 'No growth', '', 'Automated', 'Urine (Midstream Clean-Catch)', 'Sterile Urine Cup', '10 mL', 'Collect midstream clean-catch urine aseptically into sterile cup before antibiotics.', 0, 'Aseptic sterile collection; refrigerate at 2–8°C if delayed >2 hours', 'Text / Narrative', NULL, 0, 0, NULL, '450.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (16, 5, 'Hepatitis B Surface Antigen (HBsAg)', 'HBSAG', 'Non-reactive', '', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Allow blood to clot completely before centrifugation.', 0, NULL, 'Qualitative', '["Reactive", "Non-reactive"]', 1, 0, NULL, '350.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (17, 5, 'Anti-HIV', 'HIV', 'Non-reactive', '', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Allow blood to clot completely before centrifugation.', 0, NULL, 'Qualitative', '["Reactive", "Non-reactive"]', 1, 0, NULL, '450.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (18, 5, 'Dengue NS1 Antigen', 'NS1', 'Negative', '', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Collect during acute febrile phase (days 1–5 of illness); allow clot before spin.', 0, NULL, 'Qualitative', '["Positive", "Negative"]', 1, 0, NULL, '600.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (19, 6, 'Prothrombin Time (PT)', 'PT', '11–13', 'seconds', 'Automated', 'Citrated Plasma', 'Light Blue-top Sodium Citrate Tube (3.2%)', '2.7 mL', 'Fill strictly to the fill line (9:1 blood-to-citrate ratio). Gently invert 3–4 times.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '300.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (20, 6, 'Activated Partial Thromboplastin Time', 'APTT', '25–35', 'seconds', 'Automated', 'Citrated Plasma', 'Light Blue-top Sodium Citrate Tube (3.2%)', '2.7 mL', 'Fill strictly to the fill line (9:1 blood-to-citrate ratio). Gently invert 3–4 times.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '300.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (21, 7, 'Thyroid Stimulating Hormone (TSH)', 'TSH', '0.4–4.0', 'mIU/L', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Allow blood to clot 30 minutes before centrifugation.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '550.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();
INSERT INTO `lab_tests` (`id`, `lab_test_category_id`, `name`, `code`, `normal_range`, `unit`, `method`, `specimen_type`, `required_container`, `min_specimen_volume`, `collection_instructions`, `fasting_required`, `handling_instructions`, `result_type`, `qualitative_options`, `allow_specimen_sharing`, `is_panel`, `expected_turnaround_minutes`, `price`, `is_active`, `availability_status`, `created_at`, `updated_at`) VALUES (22, 7, 'Free T4 (FT4)', 'FT4', '0.8–1.8', 'ng/dL', 'Automated', 'Serum', 'Gold-top SST Tube', '3 mL', 'Allow blood to clot 30 minutes before centrifugation.', 0, NULL, 'Numeric', NULL, 1, 0, NULL, '550.00', 1, 'Available', NOW(), NOW()) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), VALUES(`specimen_type`)), `required_container` = COALESCE(NULLIF(`required_container`, ''), VALUES(`required_container`)), `result_type` = VALUES(`result_type`), `qualitative_options` = COALESCE(`qualitative_options`, VALUES(`qualitative_options`)), `updated_at` = NOW();

-- 7. Default Pharmacy Categories (8 categories)
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Allergy', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Best Seller', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Cough & Cold', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Default', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Gastro / Stomach', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Others / Special', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Vitamins & Supplements', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Antibiotics', 1, NOW(), NOW());

-- 8. Historical Laravel Migration Baseline Markers (29 consolidated migrations)
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_06_000001_sors_role_workflow_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_06_000001_sors_role_workflow_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_09_30_000001_create_otp_verifications_table', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_09_30_000001_create_otp_verifications_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_06_000002_dnms_role_workflow_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_06_000002_dnms_role_workflow_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_06_000003_dnms_doctor_managed_workflow', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_06_000003_dnms_doctor_managed_workflow');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_08_000001_pms_pos_and_workflow_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_08_000001_pms_pos_and_workflow_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_09_000001_add_patient_type_to_pharmacy_pos_transactions', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_09_000001_add_patient_type_to_pharmacy_pos_transactions');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_13_000001_create_pharmacy_stock_adjustments_table', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_13_000001_create_pharmacy_stock_adjustments_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_15_000001_pms_sales_transactions_and_discounts_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_15_000001_pms_sales_transactions_and_discounts_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_15_000002_create_pms_product_catalog_and_pricing_tables', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_15_000002_create_pms_product_catalog_and_pricing_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_18_000001_pms_pos_decision_billing_pricing_orders_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_18_000001_pms_pos_decision_billing_pricing_orders_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_18_000002_pms_remediation_inventory_batches_movements_and_fks_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_18_000002_pms_remediation_inventory_batches_movements_and_fks_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_22_000001_simplify_prescription_workflow_statuses', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_22_000001_simplify_prescription_workflow_statuses');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_22_000002_add_pos_transaction_id_to_dispensing_records', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_22_000002_add_pos_transaction_id_to_dispensing_records');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_22_000003_add_pharmacy_hold_and_clarification_to_prescriptions', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_22_000003_add_pharmacy_hold_and_clarification_to_prescriptions');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_22_000004_add_three_status_lifecycle_and_refund_audit_to_pharmacy_pos', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_22_000004_add_three_status_lifecycle_and_refund_audit_to_pharmacy_pos');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_22_000005_pharmacy_inventory_restructuring_counts_adjustments_receiving_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_22_000005_pharmacy_inventory_restructuring_counts_adjustments_receiving_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_22_000006_create_pharmacy_categories_table_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_22_000006_create_pharmacy_categories_table_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_29_000001_lis_unified_workflow_modules_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_29_000001_lis_unified_workflow_modules_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_01_000001_separate_sors_dnms_from_doctor_rbac_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_01_000001_separate_sors_dnms_from_doctor_rbac_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_01_000002_add_clinical_indication_and_requested_date_to_surgery_requests', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_01_000002_add_clinical_indication_and_requested_date_to_surgery_requests');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_01_000003_add_emergency_start_audit_fields_to_surgery_schedules', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_01_000003_add_emergency_start_audit_fields_to_surgery_schedules');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_01_000004_add_sors_cancellation_postponement_and_delay_management', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_01_000004_add_sors_cancellation_postponement_and_delay_management');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_01_000005_upgrade_diet_requests_clinical_standards', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_01_000005_upgrade_diet_requests_clinical_standards');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_01_000006_complete_dnms_workflow_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_01_000006_complete_dnms_workflow_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_02_000001_add_nutrition_assessments_and_dietary_coordination', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_02_000001_add_nutrition_assessments_and_dietary_coordination');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_02_000002_add_diet_plan_lifecycle_and_extension_fields', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_02_000002_add_diet_plan_lifecycle_and_extension_fields');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_03_000001_lis_multi_specimen_pivot_and_catalog_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_03_000001_lis_multi_specimen_pivot_and_catalog_additive');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_03_000002_add_specific_checks_to_lab_specimen_inspections', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_03_000002_add_specific_checks_to_lab_specimen_inspections');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_03_000003_lis_result_formats_and_result_corrections_additive', 1 WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_03_000003_lis_result_formats_and_result_corrections_additive');

SET FOREIGN_KEY_CHECKS = 1;
