-- Chapter-wise Resource Manager
-- Safe additive migration. Creates only the new resource metadata table.
-- Does not alter students, progress, attempts, or existing content.

CREATE TABLE IF NOT EXISTS `chapter_resources` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `chapter_key` VARCHAR(100) NOT NULL,
  `subject_slug` VARCHAR(20) NOT NULL,
  `category` VARCHAR(30) NOT NULL,
  `resource_type` VARCHAR(60) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT,
  `resource_url` TEXT NOT NULL,
  `resource_kind` VARCHAR(16) NOT NULL DEFAULT 'link',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` INT NOT NULL DEFAULT 1,
  `created_by` INT NOT NULL DEFAULT 0,
  `created_at` TEXT,
  `updated_at` TEXT,
  KEY `ix_chres_chapter_key` (`chapter_key`),
  KEY `ix_chres_subject_slug` (`subject_slug`),
  KEY `ix_chres_is_active` (`is_active`),
  KEY `ix_chres_category` (`category`),
  KEY `ix_chres_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed original-source links for NEET UG 2027 Physics: Units, Dimensions and Measurement.
-- These rows point to the publishers' original files/pages; no third-party PDF is rehosted.
-- The NOT EXISTS checks make this seed safe to re-run without duplicating these titles.
INSERT INTO `chapter_resources`
  (`chapter_key`, `subject_slug`, `category`, `resource_type`, `title`, `description`, `resource_url`, `resource_kind`, `sort_order`, `is_active`, `created_by`, `created_at`, `updated_at`)
SELECT seed.`chapter_key`, seed.`subject_slug`, seed.`category`, seed.`resource_type`, seed.`title`, seed.`description`, seed.`resource_url`, seed.`resource_kind`, seed.`sort_order`, 1, 0, NOW(), NOW()
FROM (
  SELECT 'phy-u01-measurements' AS `chapter_key`, 'physics' AS `subject_slug`, 'study_material' AS `category`, 'ncert_guide' AS `resource_type`, 'NCERT Class 11 Physics – Units and Measurement' AS `title`, 'Official NCERT textbook chapter; use as the primary source for concepts and definitions.' AS `description`, 'https://ncert.nic.in/textbook/pdf/keph101.pdf' AS `resource_url`, 'file' AS `resource_kind`, 10 AS `sort_order`
  UNION ALL SELECT 'phy-u01-measurements', 'physics', 'study_material', 'short_notes', 'Units and Measurements – Class 11 Short Notes (NotesShala)', 'Supplementary chapter notes covering units, significant figures, dimensions and errors.', 'https://notesshala.in/free-pdf/en/class-11-physics-ch-01-units-and-measurements.pdf', 'file', 20
  UNION ALL SELECT 'phy-u01-measurements', 'physics', 'study_material', 'short_notes', 'Units and Measurement – Short Notes (Physics Induction)', 'Concise revision notes and formulas for the chapter.', 'https://physicsinduction.com/wp-content/uploads/2024/11/Class-11-2-NOTES-Units-and-Measurement.pdf', 'file', 30
  UNION ALL SELECT 'phy-u01-measurements', 'physics', 'study_material', 'complete_notes', 'Class 11 Physics – Dimensions and Measurement (Delhi Govt Support Material)', 'Government of NCT Delhi support material; the chapter begins on PDF page 23.', 'https://edustud.nic.in/edu/SupportMaterial202526/11/Class11_2025_2026_Physics_englisg_Medium.pdf#page=23', 'file', 40
  UNION ALL SELECT 'phy-u01-measurements', 'physics', 'revision', 'quick_revision', 'NEET UG Class 11 Physics Revision Notes – Units and Measurements (AcceleratePhysics)', 'Formula-focused revision section; Units and Measurements appears around PDF page 14.', 'https://acceleratephysics.in/wp-content/uploads/2026/11/AcceleratePhysics-NEET-UG-Class-11-Physics-Revision-Notes.pdf#page=14', 'file', 10
  UNION ALL SELECT 'phy-u01-measurements', 'physics', 'practice', 'dpp', 'NEET Physics DPP – Units and Measurements (Physics Wallah)', 'Chapter practice worksheet with questions and answer key.', 'https://static.pw.live/5eb393ee95fab7468a79d189/ADMIN/fb16a0c6-4174-4115-b791-2ab2082be38c.pdf', 'file', 10
  UNION ALL SELECT 'phy-u01-measurements', 'physics', 'practice', 'dpp', 'Class 11 Physics DPP 1 – Units and Measurements (M.R. Samarth Educare)', 'Additional practice problems on units, dimensions and measurement errors.', 'https://samarthneetjee.com/wp-content/uploads/2023/downloads-pdf/class%2011/DPP-1%20phy.pdf', 'file', 20
) AS seed
LEFT JOIN `chapter_resources` existing
 ON existing.`chapter_key` COLLATE utf8mb4_unicode_ci
   = seed.`chapter_key` COLLATE utf8mb4_unicode_ci
AND existing.`subject_slug` COLLATE utf8mb4_unicode_ci
   = seed.`subject_slug` COLLATE utf8mb4_unicode_ci
AND existing.`title` COLLATE utf8mb4_unicode_ci
   = seed.`title` COLLATE utf8mb4_unicode_ci
