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
  KEY `ix_chapter_resources_chapter_key_subject_slug_is_active_sort_order`
    (`chapter_key`, `subject_slug`, `is_active`, `sort_order`),
  KEY `ix_chapter_resources_category` (`category`),
  KEY `ix_chapter_resources_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
