-- Add PYQ curation metadata to individual CBT questions.
-- Safe additive migration; existing question rows remain valid and default to Standard/Unverified.
ALTER TABLE `questions`
  ADD COLUMN `importance` VARCHAR(20) NOT NULL DEFAULT 'Standard' AFTER `difficulty`,
  ADD COLUMN `verification_status` VARCHAR(24) NOT NULL DEFAULT 'Unverified' AFTER `importance`,
  ADD COLUMN `source_url` TEXT NULL AFTER `verification_status`;
