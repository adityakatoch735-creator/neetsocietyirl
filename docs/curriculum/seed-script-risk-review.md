# Curriculum seeder risk review

**Reviewed:** 27 December 2026  
**Branch:** feat/neet-2027-curriculum-foundation  
**Scope:** static source inspection only; no production connection or execution.

## Finding: tools/seed.php is not safe as a production import

The script is described as idempotent, but idempotency does not mean non-destructive to existing meaning or history.

Static inspection confirms that a non-dry run:
- Updates existing subject display metadata by subject slug.
- Updates existing unit codes and sort order by subject ID and unit name.
- Finds chapters by generated code and updates their name, summary, weightage, difficulty, NCERT page label, unit_id, subject_id, and sort_order.
- Creates missing chapters.
- Updates existing lecture title, URL, video ID, provider, and duration.
- Creates missing lectures.
- Creates missing short-note rows using generated stub content.

The chapter update is especially sensitive: progress and practice history refer to chapter IDs. Reusing an existing chapter code for a different syllabus meaning can silently relabel the historical chapter without changing its ID. Moving a chapter to a different unit also changes the displayed hierarchy for existing student history.

The seeder can also attach external lecture metadata from tools/lectures.json. Those URLs and video IDs require independent verification; they must not be assumed accurate or appropriate merely because they are present in a JSON file.

## Schema findings

The authoritative schema is defined in includes/db.php by schema_tables() and emitted by build_schema_sql(). install_schema() only creates tables that do not exist; it skips existing tables rather than applying column migrations.

The schema definition uses indexes and unique indexes, but build_schema_sql() does not emit SQL FOREIGN KEY constraints. The application relies on logical IDs and query conventions, so referential integrity must be checked explicitly by validation queries.

The application hierarchy is real: units have subject_id; chapters have both subject_id and unit_id; subject_tree() loads units and places chapters into them by matching chapters.unit_id. chapter_detail() joins chapters to both subjects and units. A chapter with a missing or mismatched unit will not display correctly in the tree.

## Required controls

- Do not run tools/seed.php on production for the new syllabus.
- Do not use old chapter codes as permanent external identities.
- Build a source-controlled manifest with stable curriculum keys.
- Keep a mapping from old chapter IDs to old meanings for history preservation.
- Introduce new chapters with new IDs where syllabus meaning changes.
- Stage and verify all inserts in a disposable database.
- Compare all relevant row counts and orphan references before and after.
- Obtain explicit approval and a fresh backup before any production write.
