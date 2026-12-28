-- One-time cleanup: remove legacy chapter resource assignments.
--
-- This intentionally empties chapter_resources so old PDF/link entries stop
-- appearing in chapter workspaces. It does not drop the table and does not
-- touch users, study progress, attempts, questions, or curriculum data.
--
-- IMPORTANT: take a database backup before applying this migration.
-- This DELETE is intentionally destructive and should be run once by an admin.
--
-- GitHub-hosted PDF files have already been removed from the repository.
-- This migration clears the separate database-backed resource source.

DELETE FROM `chapter_resources`;
