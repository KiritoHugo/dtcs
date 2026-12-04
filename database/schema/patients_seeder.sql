-- ============================================================================
-- DTCS Hospital Management System — 10-Patient SQL Seeder
--
-- MySQL 8.x / 9.x & MariaDB 10.6+ Compatible · Standard SQL
--
-- PURPOSE:
--   Seeds 10 patients (5 Inpatients + 5 Outpatients) along with matching
--   active admission records for the 5 Inpatients.
--
-- PREREQUISITE:
--   database/schema/ditc_hms_schema.sql has been applied.
--
-- USAGE:
--   Run in MySQL Workbench / CLI against your target database, then verify:
--     SELECT id, patient_no, first_name, last_name, gender, patient_type, admission_status
--     FROM patients
--     WHERE patient_no BETWEEN 'PAT-2026-0101' AND 'PAT-2026-0110'
--     ORDER BY patient_no;
--
-- SAFE & IDEMPOTENT:
--   - Does NOT hardcode `id` primary keys (uses AUTO_INCREMENT cleanly).
--   - Uses non-conflicting patient numbers (`PAT-2026-0101`..`PAT-2026-0110`)
--     so it will not overwrite patients from `seader.sql` (`PAT-2026-0001`..`0030`).
--   - Uses INSERT ... ON DUPLICATE KEY UPDATE keyed on unique `patient_no`
--     and `admission_no`. Contains NO DROP, TRUNCATE, or DELETE statements.
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. PATIENTS (10 Records: 5 Inpatients + 5 Outpatients)
-- ----------------------------------------------------------------------------
INSERT INTO `patients` (
    `patient_no`, `user_id`, `first_name`, `last_name`, `middle_name`,
    `date_of_birth`, `gender`, `blood_type`, `address`, `phone`, `email`,
    `emergency_contact_name`, `emergency_contact_phone`,
    `patient_type`, `admission_status`, `admission_no`,
    `ward`, `bed_number`, `admitted_at`, `discharged_at`,
    `clinical_findings`, `created_at`, `updated_at`
) VALUES
-- Group 1: Inpatients (5)
(
    'PAT-2026-0101', NULL, 'Allen', 'Ansay', NULL,
    '2003-11-23', 'Male', 'O+', '18 Tomas Morato Ave, Diliman, Quezon City', '09175101001', 'allen.ansay@gmail.com',
    'Elena Ansay', '09185101001',
    'Inpatient', 'Admitted', 'ADM-2026-0101',
    'Medical Ward 2A', 'BED-201', NOW(), NULL,
    'Acute Febrile Illness with Mild Dehydration - Persistent fever for 3 days, generalized body malaise; for IV hydration and laboratory workup.',
    NOW(), NOW()
),
(
    'PAT-2026-0102', NULL, 'Anthony', 'Constantino', NULL,
    '2001-05-14', 'Male', 'A+', '42 Salcedo St, Legazpi Village, Makati City', '09175101002', 'anthony.constantino@gmail.com',
    'Marco Constantino', '09185101002',
    'Inpatient', 'Admitted', 'ADM-2026-0102',
    'Surgical Ward 1B', 'BED-114', NOW(), NULL,
    'Acute Appendicitis (Early) - Right lower quadrant abdominal pain, low-grade fever, anorexia; for surgical evaluation and CBC monitoring.',
    NOW(), NOW()
),
(
    'PAT-2026-0103', NULL, 'Bela', 'Arcal', NULL,
    '1998-09-08', 'Female', 'B+', '75 Katipunan Ave, Loyola Heights, Quezon City', '09175101003', 'bela.arcal@gmail.com',
    'Clarissa Arcal', '09185101003',
    'Inpatient', 'Admitted', 'ADM-2026-0103',
    'Medical Ward 3B', 'BED-305', NOW(), NULL,
    'Community-Acquired Pneumonia (Moderate Risk) - Productive cough, dyspnea on mild exertion, right lower lung field crackles.',
    NOW(), NOW()
),
(
    'PAT-2026-0104', NULL, 'Mikee', 'Quintos', NULL,
    '1997-12-18', 'Female', 'O+', '29 Shaw Blvd, Kapitolyo, Pasig City', '09175101004', 'mikee.quintos@gmail.com',
    'Eduardo Quintos', '09185101004',
    'Inpatient', 'Admitted', 'ADM-2026-0104',
    'Medical Ward 2A', 'BED-204', NOW(), NULL,
    'Acute Pyelonephritis - Right flank pain, dysuria, high-grade fever; started on empiric IV antibiotics pending urine culture.',
    NOW(), NOW()
),
(
    'PAT-2026-0105', NULL, 'Winwyn', 'Marquez', NULL,
    '1992-05-04', 'Female', 'A-', '61 Aguirre Ave, BF Homes, Parañaque City', '09175101005', 'winwyn.marquez@gmail.com',
    'Joey Marquez', '09185101005',
    'Inpatient', 'Admitted', 'ADM-2026-0105',
    'Surgical Ward 2A', 'BED-208', NOW(), NULL,
    'Symptomatic Cholelithiasis - Postprandial right upper quadrant biliary colic; admitted for pain control and pre-operative clearance.',
    NOW(), NOW()
),

-- Group 2: Outpatients (5)
(
    'PAT-2026-0106', NULL, 'Daniela', 'Stranner', NULL,
    '2002-02-09', 'Female', 'AB+', '114 McKinley Parkway, BGC, Taguig City', '09175101006', 'daniela.stranner@gmail.com',
    'Karen Stranner', '09185101006',
    'Outpatient', NULL, NULL,
    NULL, NULL, NULL, NULL,
    'Allergic Rhinitis & Mild Intermittent Asthma - Seasonal nasal congestion and nocturnal cough; routine outpatient consult.',
    NOW(), NOW()
),
(
    'PAT-2026-0107', NULL, 'Gehlee', 'Dangca', NULL,
    '2007-08-19', 'Female', 'O+', '83 Taft Ave, Malate, Manila', '09175101007', 'gehlee.dangca@gmail.com',
    'Marites Dangca', '09185101007',
    'Outpatient', NULL, NULL,
    NULL, NULL, NULL, NULL,
    'Routine Annual Physical Examination & Baseline Laboratory Screening - Asymptomatic, advised CBC and urinalysis.',
    NOW(), NOW()
),
(
    'PAT-2026-0108', NULL, 'Jeo', 'Ong', NULL,
    '1995-07-11', 'Male', 'B+', '54 Banawe St, Santa Mesa Heights, Quezon City', '09175101008', 'jeo.ong@gmail.com',
    'Grace Ong', '09185101008',
    'Outpatient', NULL, NULL,
    NULL, NULL, NULL, NULL,
    'Dyslipidemia & Pre-Hypertension Follow-up - For fasting lipid profile, fasting blood sugar, and dietary counseling.',
    NOW(), NOW()
),
(
    'PAT-2026-0109', NULL, 'Nathan', 'Garcia', NULL,
    '1999-03-27', 'Male', 'A+', '27 Ortigas Ave, Greenhills, San Juan City', '09175101009', 'nathan.garcia@gmail.com',
    'Lorna Garcia', '09185101009',
    'Outpatient', NULL, NULL,
    NULL, NULL, NULL, NULL,
    'Gastroesophageal Reflux Disease (GERD) - Intermittent retrosternal burning sensation after meals; prescribed PPI therapy.',
    NOW(), NOW()
),
(
    'PAT-2026-0110', NULL, 'Primo', 'Alterado', NULL,
    '1996-10-15', 'Male', 'O-', '90 Alabang-Zapote Rd, Ayala Alabang, Muntinlupa City', '09175101010', 'primo.alterado@gmail.com',
    'Ramon Alterado', '09185101010',
    'Outpatient', NULL, NULL,
    NULL, NULL, NULL, NULL,
    'Acute Upper Respiratory Tract Infection - Mild sore throat, rhinorrhea, and non-productive cough for 2 days; afebrile.',
    NOW(), NOW()
)
ON DUPLICATE KEY UPDATE
    `first_name`              = VALUES(`first_name`),
    `last_name`               = VALUES(`last_name`),
    `middle_name`             = VALUES(`middle_name`),
    `date_of_birth`           = VALUES(`date_of_birth`),
    `gender`                  = VALUES(`gender`),
    `blood_type`              = VALUES(`blood_type`),
    `address`                 = VALUES(`address`),
    `phone`                   = VALUES(`phone`),
    `email`                   = VALUES(`email`),
    `emergency_contact_name`  = VALUES(`emergency_contact_name`),
    `emergency_contact_phone` = VALUES(`emergency_contact_phone`),
    `patient_type`            = VALUES(`patient_type`),
    `admission_status`        = VALUES(`admission_status`),
    `admission_no`            = VALUES(`admission_no`),
    `ward`                    = VALUES(`ward`),
    `bed_number`              = VALUES(`bed_number`),
    `admitted_at`             = VALUES(`admitted_at`),
    `discharged_at`           = VALUES(`discharged_at`),
    `clinical_findings`       = VALUES(`clinical_findings`),
    `updated_at`              = NOW();

-- ----------------------------------------------------------------------------
-- 2. ACTIVE ADMISSION RECORDS (For the 5 Seeded Inpatients)
--    Keeps `patient_admissions` synchronized with `patients` for DNMS / SORS.
-- ----------------------------------------------------------------------------
INSERT INTO `patient_admissions` (
    `admission_no`, `patient_id`, `attending_doctor_id`,
    `ward`, `bed_number`, `status`, `admitted_at`, `discharged_at`,
    `notes`, `created_at`, `updated_at`
)
SELECT
    p.`admission_no`,
    p.`id`,
    NULL,
    p.`ward`,
    p.`bed_number`,
    'Admitted',
    COALESCE(p.`admitted_at`, NOW()),
    NULL,
    'Seeded active inpatient admission record.',
    NOW(),
    NOW()
FROM `patients` p
WHERE p.`patient_no` IN (
    'PAT-2026-0101',
    'PAT-2026-0102',
    'PAT-2026-0103',
    'PAT-2026-0104',
    'PAT-2026-0105'
)
AND p.`admission_no` IS NOT NULL
ON DUPLICATE KEY UPDATE
    `ward`       = VALUES(`ward`),
    `bed_number` = VALUES(`bed_number`),
    `status`     = VALUES(`status`),
    `updated_at` = NOW();
