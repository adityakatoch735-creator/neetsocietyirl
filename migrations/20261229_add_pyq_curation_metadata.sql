-- Add PYQ curation metadata to individual CBT questions.
-- Portable additive migration for MySQL and SQLite; existing rows receive safe defaults.
ALTER TABLE questions ADD COLUMN importance VARCHAR(20) NOT NULL DEFAULT 'Standard';
ALTER TABLE questions ADD COLUMN verification_status VARCHAR(24) NOT NULL DEFAULT 'Unverified';
ALTER TABLE questions ADD COLUMN source_url TEXT;
