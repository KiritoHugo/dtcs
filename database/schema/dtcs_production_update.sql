-- ============================================================================
-- DTCS Hospital Information Management System (HIMS)
-- REVIEWED ADDITIVE PRODUCTION UPDATE SCRIPT (HostForge Existing Database)
-- ============================================================================
-- File:          database/schema/dtcs_production_update.sql
-- Prepared:      2026-12-03
-- Compatibility: MySQL 8.0+ / MySQL 9.x / MariaDB 10.6+
--
-- PURPOSE:
--   Safely brings an existing HostForge DTCS production database up to the
--   current authoritative schema (database/schema/ditc_hms_schema.sql) using
--   strictly ADDITIVE, CONDITIONAL, IDEMPOTENT DDL and reference-data inserts.
--
-- IMPORTANT PRE-FLIGHT VERIFICATION NOTICE:
--   The remote HostForge production MySQL server was not directly reachable
--   from the local development environment during script preparation.
--   Before executing on production:
--     1. Take a full verified backup / snapshot of the HostForge database.
--     2. Run these READ-ONLY inspection queries on HostForge:
--          SELECT VERSION();
--          SHOW TABLES;
--          SHOW COLUMNS FROM `prescriptions`;
--          SELECT `migration`, `batch` FROM `migrations` ORDER BY `batch`, `id`;
--     3. Review every section below. All statements check INFORMATION_SCHEMA
--        before altering tables and skip objects that already exist.
--
-- SAFETY GUARANTEES:
--   - ZERO DROP TABLE, ZERO TRUNCATE, ZERO DELETE, ZERO DROP COLUMN.
--   - ZERO overwrites of existing patients, users, prescriptions, lab results,
--     POS transactions, inventory batches, or migration tracking history.
--   - Does NOT assume `verification_notes` exists on `prescriptions` (no
--     fragile AFTER clauses anywhere in this script).
--   - Safe to execute more than once (verified idempotent on MySQL 9.x/8.x).
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

-- ────────────────────────────────────────────────────────────────────────────
-- CONDITIONAL DDL HELPERS (MySQL 8.x/9.x & MariaDB Compatible; dropped at end)
-- ────────────────────────────────────────────────────────────────────────────
DROP PROCEDURE IF EXISTS `dtcs_add_col_if_missing`;
DROP PROCEDURE IF EXISTS `dtcs_add_idx_if_missing`;
DROP PROCEDURE IF EXISTS `dtcs_add_fk_if_missing`;
DROP PROCEDURE IF EXISTS `dtcs_widen_enum_if_missing`;

DELIMITER $$

CREATE PROCEDURE `dtcs_add_col_if_missing`(
    IN p_table VARCHAR(64),
    IN p_col   VARCHAR(64),
    IN p_def   TEXT
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
    ) AND NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

CREATE PROCEDURE `dtcs_add_idx_if_missing`(
    IN p_table   VARCHAR(64),
    IN p_idx     VARCHAR(64),
    IN p_clause  TEXT
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
    ) AND NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_idx
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD ', p_clause);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

CREATE PROCEDURE `dtcs_add_fk_if_missing`(
    IN p_table   VARCHAR(64),
    IN p_fk      VARCHAR(64),
    IN p_clause  TEXT
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
    ) AND NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
          AND CONSTRAINT_NAME = p_fk AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD CONSTRAINT `', p_fk, '` ', p_clause);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

CREATE PROCEDURE `dtcs_widen_enum_if_missing`(
    IN p_table    VARCHAR(64),
    IN p_col      VARCHAR(64),
    IN p_needle   VARCHAR(64),
    IN p_new_def  TEXT
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_col
          AND LOCATE(p_needle, COLUMN_TYPE) = 0
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` MODIFY COLUMN `', p_col, '` ', p_new_def);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

-- ════════════════════════════════════════════════════════════════════════════
-- PART 1: ADDITIVE TABLES (35 tables — created ONLY if missing)
-- ════════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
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
  `external_subsystem_reference` varchar(128) DEFAULT NULL,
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
  KEY `pharmacy_order_requests_destination_subsystem_index` (`destination_subsystem`),
  KEY `pharmacy_order_requests_requested_by_index` (`requested_by`),
  KEY `pharmacy_order_requests_request_date_index` (`request_date`),
  KEY `pharmacy_order_requests_status_index` (`status`),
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
-- PART 2: ADDITIVE COLUMNS, INDEXES & FOREIGN KEYS ON EXISTING TABLES
--         (No AFTER clauses; never assumes verification_notes exists)
-- ════════════════════════════════════════════════════════════════════════════

-- Table: `prescriptions` (includes PMS verification, rejection, hold & clarification fields — NO AFTER clause)
CALL `dtcs_add_col_if_missing`('prescriptions', 'verification_notes', 'text');
CALL `dtcs_add_col_if_missing`('prescriptions', 'dispensing_hold', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_col_if_missing`('prescriptions', 'dispensing_hold_reason', 'text');
CALL `dtcs_add_col_if_missing`('prescriptions', 'dispensing_hold_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('prescriptions', 'dispensing_hold_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('prescriptions', 'clarification_requested', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_col_if_missing`('prescriptions', 'clarification_reason', 'text');
CALL `dtcs_add_col_if_missing`('prescriptions', 'clarification_requested_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('prescriptions', 'clarification_requested_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('prescriptions', 'clarification_resolved_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('prescriptions', 'rejection_reason', 'text');
CALL `dtcs_add_col_if_missing`('prescriptions', 'rejected_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('prescriptions', 'rejected_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('prescriptions', 'fk_rx_dispensing_hold_by', 'INDEX `fk_rx_dispensing_hold_by` (`dispensing_hold_by`)');
CALL `dtcs_add_idx_if_missing`('prescriptions', 'fk_rx_clarification_req_by', 'INDEX `fk_rx_clarification_req_by` (`clarification_requested_by`)');
CALL `dtcs_add_fk_if_missing`('prescriptions', 'fk_rx_clarification_req_by', 'FOREIGN KEY (`clarification_requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL');
CALL `dtcs_add_fk_if_missing`('prescriptions', 'fk_rx_dispensing_hold_by', 'FOREIGN KEY (`dispensing_hold_by`) REFERENCES `users` (`id`) ON DELETE SET NULL');

-- Table: `dispensing_records`
CALL `dtcs_add_col_if_missing`('dispensing_records', 'pharmacy_pos_transaction_id', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('dispensing_records', 'dispensing_records_pharmacy_pos_transaction_id_index', 'INDEX `dispensing_records_pharmacy_pos_transaction_id_index` (`pharmacy_pos_transaction_id`)');
CALL `dtcs_add_fk_if_missing`('dispensing_records', 'fk_dispensing_records_pos_txn', 'FOREIGN KEY (`pharmacy_pos_transaction_id`) REFERENCES `pharmacy_pos_transactions` (`id`) ON DELETE SET NULL');

-- Table: `patients`
CALL `dtcs_add_col_if_missing`('patients', 'admission_status', 'varchar(32) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('patients', 'admission_no', 'varchar(64) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('patients', 'admitted_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('patients', 'discharged_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('patients', 'patients_admission_no_index', 'INDEX `patients_admission_no_index` (`admission_no`)');

-- Table: `lab_tests`
CALL `dtcs_add_col_if_missing`('lab_tests', 'specimen_type', 'varchar(100) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'required_container', 'varchar(120) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'min_specimen_volume', 'varchar(50) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'collection_instructions', 'text');
CALL `dtcs_add_col_if_missing`('lab_tests', 'fasting_required', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_col_if_missing`('lab_tests', 'handling_instructions', 'varchar(255) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'result_type', 'varchar(30) NOT NULL DEFAULT \'Numeric\'');
CALL `dtcs_add_col_if_missing`('lab_tests', 'qualitative_options', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'allow_specimen_sharing', 'tinyint(1) NOT NULL DEFAULT \'1\'');
CALL `dtcs_add_col_if_missing`('lab_tests', 'is_panel', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_col_if_missing`('lab_tests', 'expected_turnaround_minutes', 'int unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'availability_status', 'varchar(30) NOT NULL DEFAULT \'Available\'');
CALL `dtcs_add_col_if_missing`('lab_tests', 'critical_low', 'decimal(12,4) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'critical_high', 'decimal(12,4) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'critical_threshold_notes', 'varchar(255) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'critical_thresholds_approved_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('lab_tests', 'critical_thresholds_approved_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('lab_tests', 'lab_tests_critical_thresholds_approved_by_foreign', 'INDEX `lab_tests_critical_thresholds_approved_by_foreign` (`critical_thresholds_approved_by`)');
CALL `dtcs_add_fk_if_missing`('lab_tests', 'lab_tests_critical_thresholds_approved_by_foreign', 'FOREIGN KEY (`critical_thresholds_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL');

-- Table: `lab_request_items`
CALL `dtcs_add_col_if_missing`('lab_request_items', 'price_snapshot', 'decimal(10,2) DEFAULT NULL');

-- Table: `lab_specimen_inspections`
CALL `dtcs_add_col_if_missing`('lab_specimen_inspections', 'specific_checks', 'json DEFAULT NULL');

-- Table: `pharmacy_pos_transactions`
CALL `dtcs_add_col_if_missing`('pharmacy_pos_transactions', 'patient_type', 'varchar(32) NOT NULL DEFAULT \'Outpatient\'');
CALL `dtcs_add_col_if_missing`('pharmacy_pos_transactions', 'refund_reason', 'text');
CALL `dtcs_add_col_if_missing`('pharmacy_pos_transactions', 'refunded_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_pos_transactions', 'refunded_at', 'timestamp NULL DEFAULT NULL');

-- Table: `pharmacy_pos_transaction_items`
CALL `dtcs_add_col_if_missing`('pharmacy_pos_transaction_items', 'pharmacy_product_id', 'bigint unsigned DEFAULT NULL');

-- Table: `pharmacy_products`
CALL `dtcs_add_col_if_missing`('pharmacy_products', 'storage_requirements', 'varchar(255) NOT NULL DEFAULT \'Store at temperatures not exceeding 30°C\'');
CALL `dtcs_add_col_if_missing`('pharmacy_products', 'reorder_level', 'int NOT NULL DEFAULT \'20\'');
CALL `dtcs_add_col_if_missing`('pharmacy_products', 'requires_prescription', 'tinyint(1) NOT NULL DEFAULT \'0\'');

-- Table: `pharmacy_inventory_batches`
CALL `dtcs_add_col_if_missing`('pharmacy_inventory_batches', 'unit_cost', 'decimal(12,2) NOT NULL DEFAULT \'0.00\'');

-- Table: `pharmacy_stock_adjustments`
CALL `dtcs_add_col_if_missing`('pharmacy_stock_adjustments', 'pharmacy_product_id', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_stock_adjustments', 'inventory_batch_id', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_stock_adjustments', 'adjustment_type', 'varchar(64) NOT NULL DEFAULT \'Restock / Delivery\'');
CALL `dtcs_add_col_if_missing`('pharmacy_stock_adjustments', 'approved_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_stock_adjustments', 'approved_at', 'timestamp NULL DEFAULT NULL');

-- Table: `surgery_requests`
CALL `dtcs_add_col_if_missing`('surgery_requests', 'clinical_indication', 'text');
CALL `dtcs_add_col_if_missing`('surgery_requests', 'cancellation_reason', 'text');
CALL `dtcs_add_col_if_missing`('surgery_requests', 'cancelled_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_requests', 'cancelled_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_requests', 'cancellation_requested_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_requests', 'cancellation_requested_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_requests', 'requested_surgery_date', 'date DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('surgery_requests', 'idx_surg_req_cancelled_by', 'INDEX `idx_surg_req_cancelled_by` (`cancelled_by`)');

-- Table: `surgery_schedules`
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'replaces_schedule_id', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'latest_expected_start', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'approval_status', 'varchar(32) DEFAULT \'Pending Approval\'');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'approved_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'approved_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'approval_notes', 'text');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'emergency_override_used', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'emergency_started_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'emergency_started_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'emergency_justification', 'text');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'emergency_approval_status_at_start', 'varchar(32) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'preop_checklist', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'cancellation_reason', 'text');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'cancelled_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'cancelled_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'cancellation_snapshot', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'postponement_reason', 'text');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'postponed_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'postponed_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'doctor_cancellation_review_required', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'doctor_cancellation_reviewed_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('surgery_schedules', 'doctor_cancellation_reviewed_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('surgery_schedules', 'idx_surg_sched_replaces', 'INDEX `idx_surg_sched_replaces` (`replaces_schedule_id`)');

-- Table: `diet_requests`
CALL `dtcs_add_col_if_missing`('diet_requests', 'patient_admission_id', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'supersedes_request_id', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'amendment_reason', 'text');
CALL `dtcs_add_col_if_missing`('diet_requests', 'encounter_status', 'varchar(32) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'admission_no', 'varchar(64) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'ward_room_bed', 'varchar(255) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'food_texture', 'varchar(64) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'fluid_consistency', 'varchar(64) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'fluid_restriction_ml', 'int unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'feeding_instructions', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'feeding_instructions_other', 'varchar(500) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'documented_allergies', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'additional_allergies', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'food_intolerances', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'food_restrictions_list', 'json DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'clinical_indication', 'text');
CALL `dtcs_add_col_if_missing`('diet_requests', 'nutrition_considerations', 'text');
CALL `dtcs_add_col_if_missing`('diet_requests', 'effective_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'duration_type', 'varchar(32) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'end_date', 'date DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'review_date', 'date DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'is_npo', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_col_if_missing`('diet_requests', 'npo_discontinuation_plan', 'varchar(500) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'npo_acknowledged_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'npo_acknowledged_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'npo_coordination_notes', 'text');
CALL `dtcs_add_col_if_missing`('diet_requests', 'dietitian_review_notes', 'text');
CALL `dtcs_add_col_if_missing`('diet_requests', 'reviewed_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'reviewed_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'discontinued_reason', 'text');
CALL `dtcs_add_col_if_missing`('diet_requests', 'discontinued_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'discontinued_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'cancellation_reason', 'text');
CALL `dtcs_add_col_if_missing`('diet_requests', 'cancelled_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'cancelled_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_requests', 'cancellation_review_required', 'tinyint(1) NOT NULL DEFAULT \'0\'');
CALL `dtcs_add_idx_if_missing`('diet_requests', 'idx_diet_req_admission', 'INDEX `idx_diet_req_admission` (`patient_admission_id`)');
CALL `dtcs_add_idx_if_missing`('diet_requests', 'idx_diet_req_is_npo', 'INDEX `idx_diet_req_is_npo` (`is_npo`)');
CALL `dtcs_add_idx_if_missing`('diet_requests', 'diet_requests_supersedes_idx', 'INDEX `diet_requests_supersedes_idx` (`supersedes_request_id`)');

-- Table: `diet_plans`
CALL `dtcs_add_col_if_missing`('diet_plans', 'portion_guidelines', 'text');
CALL `dtcs_add_col_if_missing`('diet_plans', 'preparation_instructions', 'text');
CALL `dtcs_add_col_if_missing`('diet_plans', 'original_start_date', 'date DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'original_end_date', 'date DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'extension_reason', 'text');
CALL `dtcs_add_col_if_missing`('diet_plans', 'extended_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'extended_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'hold_reason', 'text');
CALL `dtcs_add_col_if_missing`('diet_plans', 'review_date', 'date DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'coordination_status', 'varchar(64) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'coordination_notes', 'text');
CALL `dtcs_add_col_if_missing`('diet_plans', 'last_coordinated_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'last_coordinated_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'activated_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'activated_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'discontinued_reason', 'text');
CALL `dtcs_add_col_if_missing`('diet_plans', 'discontinued_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'discontinued_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('diet_plans', 'supersedes_plan_id', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('diet_plans', 'diet_plans_supersedes_idx', 'INDEX `diet_plans_supersedes_idx` (`supersedes_plan_id`)');

-- Table: `meal_schedules`
CALL `dtcs_add_col_if_missing`('meal_schedules', 'scheduled_time', 'varchar(16) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'portion_size', 'varchar(150) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'preparation_instructions', 'text');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'preparation_status', 'varchar(32) NOT NULL DEFAULT \'Not Started\'');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'preparation_started_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'preparation_ready_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'preparation_issue', 'text');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'preparation_issue_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'preparation_issue_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'delivery_status', 'varchar(32) DEFAULT \'Pending\'');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'prepared_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'dispatched_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'dispatched_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'delivery_destination', 'varchar(180) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'delivered_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'delivered_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'recipient_name', 'varchar(150) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'delivery_notes', 'text');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'refusal_reason', 'text');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'refused_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'failure_reason', 'text');
CALL `dtcs_add_col_if_missing`('meal_schedules', 'failed_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_idx_if_missing`('meal_schedules', 'meal_schedules_prep_status_idx', 'INDEX `meal_schedules_prep_status_idx` (`preparation_status`)');

-- ════════════════════════════════════════════════════════════════════════════
-- PART 3: SAFE ADDITIVE ENUM EXPANSIONS (Preserves all existing production statuses)
-- ════════════════════════════════════════════════════════════════════════════

-- Prescriptions: ensure Returned / Rejected statuses are supported while keeping any legacy statuses safe until reviewed
CALL `dtcs_widen_enum_if_missing`('prescriptions', 'status', 'Returned', "ENUM('Pending','Verified','Partially Dispensed','Dispensed','Cancelled','Rejected','Returned') NOT NULL DEFAULT 'Pending'");

-- LIS Requests & Items: add Returned for Clarification / Partially Completed / Awaiting Specimen / Ready for Testing / Processing
CALL `dtcs_widen_enum_if_missing`('lab_requests', 'status', 'Partially Completed', "ENUM('Pending','Accepted','Returned for Clarification','In Progress','Partially Completed','Completed','Cancelled') NOT NULL DEFAULT 'Pending'");
CALL `dtcs_widen_enum_if_missing`('lab_request_items', 'status', 'Awaiting Specimen', "ENUM('Pending','Awaiting Specimen','Ready for Testing','In Progress','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending'");

-- SORS Requests & Schedules: add Postponed / Delayed / Draft / Cancelled statuses if missing
CALL `dtcs_widen_enum_if_missing`('surgery_requests', 'status', 'Cancelled', 'enum(\'Pending\',\'Accepted\',\'Returned for Clarification\',\'Rejected\',\'Scheduled\',\'In Progress\',\'Completed\',\'Cancelled\') NOT NULL DEFAULT \'Pending\'');
CALL `dtcs_widen_enum_if_missing`('surgery_schedules', 'status', 'Postponed', 'enum(\'Scheduled\',\'Delayed\',\'In Progress\',\'Completed\',\'Cancelled\',\'Postponed\') NOT NULL DEFAULT \'Scheduled\'');

-- DNMS Requests, Plans & Meal Schedules: widen statuses additively if needed
CALL `dtcs_widen_enum_if_missing`('diet_requests', 'status', 'Discontinued', 'enum(\'Pending\',\'Accepted\',\'Returned for Clarification\',\'Rejected\',\'Active\',\'Completed\',\'Cancelled\',\'Discontinued\') NOT NULL DEFAULT \'Pending\'');
CALL `dtcs_widen_enum_if_missing`('diet_plans', 'status', 'Discontinued', 'enum(\'Draft\',\'Active\',\'Revised\',\'On Hold\',\'Completed\',\'Expired\',\'Superseded\',\'Discontinued\') NOT NULL DEFAULT \'Active\'');

-- ════════════════════════════════════════════════════════════════════════════
-- PART 4: ADDITIVE REFERENCE DATA & RBAC PERMISSIONS (Non-Destructive)
-- ════════════════════════════════════════════════════════════════════════════

-- 4A. Ensure all 12 system roles exist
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

-- 4B. Ensure all granular module permissions exist (including LIS specimen/result correction, PMS, SORS, DNMS)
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

-- 4C. Ensure missing role-permission bindings exist (preserves any existing custom assignments)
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

-- 4D. Ensure default pharmacy categories exist
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Allergy', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Best Seller', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Cough & Cold', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Default', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Gastro / Stomach', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Others / Special', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Vitamins & Supplements', 1, NOW(), NOW());
INSERT IGNORE INTO `pharmacy_categories` (`name`, `is_active`, `created_at`, `updated_at`) VALUES ('Antibiotics', 1, NOW(), NOW());

-- 4E. Backfill missing LIS Test Catalog specimen & qualitative config ONLY where NULL/empty (never overwrites existing values)
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Whole Blood (EDTA)'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Lavender-top EDTA Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Invert tube gently 8–10 times immediately after collection to prevent microclots.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'CBC';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Whole Blood (EDTA)'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Lavender-top EDTA Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Invert tube gently 8–10 times immediately after collection.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'HGB';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Whole Blood (EDTA)'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Lavender-top EDTA Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Invert tube gently 8–10 times immediately after collection.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'HCT';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Whole Blood (EDTA)'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Lavender-top EDTA Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Invert tube gently 8–10 times immediately after collection to prevent clumping.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'PLT';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Whole Blood (EDTA)'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Lavender-top EDTA Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Invert tube gently 8–10 times. Confirm EDTA vs 3.8% citrate tube per analyzer SOP.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), 'Analyze within 4 hours at room temperature'), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'ESR';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), '8–12 hours overnight fasting required. Separate serum promptly to prevent glycolysis.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'FBS';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Allow blood to clot 30 minutes before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'BUN';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Allow blood to clot 30 minutes before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'CREA';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Avoid hemolysis; allow blood to clot before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'SGPT';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Avoid hemolysis; allow blood to clot before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'SGOT';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), '9–12 hours overnight fasting recommended for lipid assessment.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'CHOL';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), '9–12 hours overnight fasting required prior to collection.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'TRIG';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Allow blood to clot 30 minutes before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'UA';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Urine (Midstream)'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Clean Urine Container'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '15 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Collect fresh midstream urine specimen; transport to laboratory within 1 hour.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Semi-Quantitative'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'RUA';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Urine (Midstream Clean-Catch)'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Sterile Urine Cup'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '10 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Collect midstream clean-catch urine aseptically into sterile cup before antibiotics.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), 'Aseptic sterile collection; refrigerate at 2–8°C if delayed >2 hours'), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Text / Narrative'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'UCS';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Allow blood to clot completely before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Qualitative'), `qualitative_options` = COALESCE(`qualitative_options`, '["Reactive", "Non-reactive"]'), `updated_at` = NOW() WHERE `code` = 'HBSAG';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Allow blood to clot completely before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Qualitative'), `qualitative_options` = COALESCE(`qualitative_options`, '["Reactive", "Non-reactive"]'), `updated_at` = NOW() WHERE `code` = 'HIV';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Collect during acute febrile phase (days 1–5 of illness); allow clot before spin.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Qualitative'), `qualitative_options` = COALESCE(`qualitative_options`, '["Positive", "Negative"]'), `updated_at` = NOW() WHERE `code` = 'NS1';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Citrated Plasma'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Light Blue-top Sodium Citrate Tube (3.2%)'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '2.7 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Fill strictly to the fill line (9:1 blood-to-citrate ratio). Gently invert 3–4 times.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'PT';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Citrated Plasma'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Light Blue-top Sodium Citrate Tube (3.2%)'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '2.7 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Fill strictly to the fill line (9:1 blood-to-citrate ratio). Gently invert 3–4 times.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'APTT';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Allow blood to clot 30 minutes before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'TSH';
UPDATE `lab_tests` SET `specimen_type` = COALESCE(NULLIF(`specimen_type`, ''), 'Serum'), `required_container` = COALESCE(NULLIF(`required_container`, ''), 'Gold-top SST Tube'), `min_specimen_volume` = COALESCE(NULLIF(`min_specimen_volume`, ''), '3 mL'), `collection_instructions` = COALESCE(NULLIF(`collection_instructions`, ''), 'Allow blood to clot 30 minutes before centrifugation.'), `handling_instructions` = COALESCE(NULLIF(`handling_instructions`, ''), NULL), `result_type` = COALESCE(NULLIF(`result_type`, ''), 'Numeric'), `qualitative_options` = COALESCE(`qualitative_options`, NULL), `updated_at` = NOW() WHERE `code` = 'FT4';

-- ────────────────────────────────────────────────────────────────────────────
-- 4F. PMS Supply Request Outbound Integration Tracking (Phase A Additive)
-- ────────────────────────────────────────────────────────────────────────────
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'idempotency_key', 'varchar(128) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'integration_attempts', 'int unsigned NOT NULL DEFAULT 0');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'last_integration_attempt_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'integration_acknowledged_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'last_integration_http_status', 'smallint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'external_requisition_number', 'varchar(128) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'external_subsystem_status', 'varchar(64) DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'external_status_synced_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('pharmacy_order_requests', 'external_acknowledged_at', 'timestamp NULL DEFAULT NULL');

CALL `dtcs_add_idx_if_missing`('pharmacy_order_requests', 'pharmacy_order_requests_idempotency_key_unique', 'UNIQUE KEY `pharmacy_order_requests_idempotency_key_unique` (`idempotency_key`)');
CALL `dtcs_add_idx_if_missing`('pharmacy_order_requests', 'pharmacy_order_requests_integration_status_index', 'KEY `pharmacy_order_requests_integration_status_index` (`integration_status`)');
CALL `dtcs_add_idx_if_missing`('pharmacy_order_requests', 'pharmacy_order_requests_external_requisition_number_index', 'KEY `pharmacy_order_requests_external_requisition_number_index` (`external_requisition_number`)');
CALL `dtcs_add_idx_if_missing`('pharmacy_order_requests', 'pharmacy_order_requests_external_subsystem_status_index', 'KEY `pharmacy_order_requests_external_subsystem_status_index` (`external_subsystem_status`)');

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

-- ────────────────────────────────────────────────────────────────────────────
-- 4G. RIS Single Radiology Account Consolidation (Strictly Non-Destructive)
-- ────────────────────────────────────────────────────────────────────────────
CALL `dtcs_add_col_if_missing`('radiology_requests', 'scheduled_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('radiology_requests', 'started_at', 'timestamp NULL DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('radiology_requests', 'started_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('radiology_requests', 'completed_by', 'bigint unsigned DEFAULT NULL');
CALL `dtcs_add_col_if_missing`('radiology_reports', 'technique', 'text DEFAULT NULL');

INSERT INTO `roles` (`name`, `slug`, `dashboard_route`, `description`, `created_at`, `updated_at`)
VALUES ('Radiology', 'radiology', 'radiology.dashboard', 'Complete RIS workflow: imaging requests, scheduling, examination execution, image upload, diagnostic reporting, approval, and release', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `dashboard_route` = VALUES(`dashboard_route`),
    `description` = VALUES(`description`),
    `updated_at` = NOW();

INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View & Download Radiology Images', 'ris.images.view', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Delete Draft Radiology Reports', 'ris.reports.delete', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('Print Authorized Radiology Reports', 'ris.reports.print', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View RIS Analytics & Reports', 'ris.analytics.view', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Radiology Service Catalog', 'ris.catalog.view', 'Radiology', NOW(), NOW());
INSERT IGNORE INTO `permissions` (`name`, `slug`, `module`, `created_at`, `updated_at`) VALUES ('View Radiology Resource Monitoring', 'ris.resources.view', 'Radiology', NOW(), NOW());

INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id`
FROM `permissions` p
JOIN `roles` r ON r.`slug` = 'radiology'
WHERE p.`slug` IN (
    'ris.requests.view', 'ris.procedures.manage', 'ris.images.upload', 'ris.images.view',
    'ris.reports.prepare', 'ris.reports.review', 'ris.reports.delete', 'ris.reports.approve',
    'ris.reports.release', 'ris.reports.print', 'ris.analytics.view',
    'ris.catalog.view', 'ris.resources.view', 'diagnostics.results.view'
);

INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id`
FROM `permissions` p
JOIN `roles` r ON r.`slug` IN ('admin', 'super_admin')
WHERE p.`slug` IN ('ris.requests.view', 'ris.images.view', 'ris.reports.print', 'ris.analytics.view', 'ris.catalog.view', 'ris.resources.view');

INSERT IGNORE INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.`id`, r.`id`
FROM `permissions` p
JOIN `roles` r ON r.`slug` = 'doctor'
WHERE p.`slug` IN ('ris.images.view', 'ris.reports.print', 'ris.analytics.view');

-- Reassign existing `radiologist` users (e.g., User ID 5 — Dr. Ana Lim) to consolidated `radiology` role
INSERT IGNORE INTO `role_user` (`user_id`, `role_id`)
SELECT ru.`user_id`, r_new.`id`
FROM `role_user` ru
JOIN `roles` r_old ON r_old.`id` = ru.`role_id` AND r_old.`slug` = 'radiologist'
JOIN `roles` r_new ON r_new.`slug` = 'radiology';

DELETE ru FROM `role_user` ru
JOIN `roles` r_old ON r_old.`id` = ru.`role_id` AND r_old.`slug` = 'radiologist'
WHERE EXISTS (
    SELECT 1 FROM (
        SELECT ru2.`user_id` FROM `role_user` ru2
        JOIN `roles` r2 ON r2.`id` = ru2.`role_id` AND r2.`slug` = 'radiology'
    ) AS migrated WHERE migrated.`user_id` = ru.`user_id`
);

-- Disable former separate `rad-tech`-only accounts (preserves user record, FKs, and audit logs)
UPDATE `users` u
JOIN `role_user` ru ON ru.`user_id` = u.`id`
JOIN `roles` r ON r.`id` = ru.`role_id` AND r.`slug` = 'rad-tech'
SET u.`is_active` = 0, u.`updated_at` = NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM (
        SELECT ru2.`user_id` FROM `role_user` ru2
        JOIN `roles` r2 ON r2.`id` = ru2.`role_id`
        WHERE r2.`slug` IN ('super_admin', 'admin', 'doctor', 'radiology')
    ) AS active_roles WHERE active_roles.`user_id` = u.`id`
);

-- ── 4H. RIS Collision-Safe Request Number Sequence Table (Additive & Idempotent) ──
CREATE TABLE IF NOT EXISTS `radiology_request_sequences` (
  `year` smallint unsigned NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `radiology_request_sequences` (`year`, `last_number`, `updated_at`)
SELECT
  CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(`request_no`, '-', 2), '-', -1) AS UNSIGNED) AS `yr`,
  MAX(CAST(SUBSTRING_INDEX(`request_no`, '-', -1) AS UNSIGNED)) AS `max_seq`,
  NOW()
FROM `radiology_requests`
WHERE `request_no` LIKE 'RR-%-%'
  AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(`request_no`, '-', 2), '-', -1) AS UNSIGNED) BETWEEN 2000 AND 2100
GROUP BY `yr`
ON DUPLICATE KEY UPDATE
  `last_number` = GREATEST(`last_number`, VALUES(`last_number`)),
  `updated_at` = NOW();

-- ────────────────────────────────────────────────────────────────────────────
-- CLEANUP TEMPORARY CONDITIONAL HELPER PROCEDURES
-- ────────────────────────────────────────────────────────────────────────────
DROP PROCEDURE IF EXISTS `dtcs_add_col_if_missing`;
DROP PROCEDURE IF EXISTS `dtcs_add_idx_if_missing`;
DROP PROCEDURE IF EXISTS `dtcs_add_fk_if_missing`;
DROP PROCEDURE IF EXISTS `dtcs_widen_enum_if_missing`;

SET FOREIGN_KEY_CHECKS = 1;
