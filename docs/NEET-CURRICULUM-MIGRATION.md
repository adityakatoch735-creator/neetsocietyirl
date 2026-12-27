# NEET curriculum migration — implementation brief

## Status

Planning/audit only. This branch must not change the live database or trigger a deployment by itself.

## Exam-year source of truth

As of 27 December 2026, the NTA website currently exposes the official **NEET (UG)-2026** syllabus. No official NEET (UG)-2027 syllabus was found on the NTA page during this audit. Therefore:

- Build the first curriculum dataset against the latest published official syllabus (NEET UG 2026).
- Label it clearly as a provisional NEET 2027 preparation baseline, not as an officially released 2027 syllabus.
- When NMC/NTA publishes the 2027 syllabus, compare it topic-by-topic and issue a versioned update; do not silently overwrite the 2026 baseline.

Official sources:
- NTA syllabus listing: https://neet.nta.nic.in/document/syllabus-for-neet-ug-2026-examination/
- Official NMC syllabus PDF (NEET UG 2026): https://cdnbbsr.s3waas.gov.in/s37bc1ec1d9c3426357e69acd5bf320061/uploads/2026/01/202601081066816297.pdf

The official 2026 PDF specifies 20 Physics units, 20 Chemistry units, and 10 integrated Biology units. Biology's official units should remain traceable to the single Biology syllabus even if the portal presents content through Botany and Zoology tabs.

## Repository audit findings

- Current main commit at audit: `2b463b8d73232bb7d57d56664b906c560da7c40c`.
- Current seeded database baseline from the project handoff: 4 subjects, 24 units, 96 chapters, 288 lectures, 96 notes, and 194 questions.
- `includes/seed-syllabus.php` is a legacy chapter-oriented syllabus representation, not a faithful transcription of the current official unit structure.
- `tools/seed.php` matches subjects by slug, units by subject/name, and chapters by generated subject-prefixed codes. It updates matched chapter rows in place. Reusing this seeder with reordered/restructured chapters can therefore attach existing chapter-progress records to the wrong content.
- `portal/admin/reset-content.php` deletes rows from `lectures`, `notes`, and `questions`. It is intentionally not part of this migration and must not be run as a setup step.
- Student progress is stored against chapter IDs. Existing IDs must not be repurposed for semantically different topics.

## Non-destructive migration requirements

1. Never run `tools/seed.php`, `tools/seed-questions.php`, `includes/seed-syllabus.php`, or the admin reset as part of deployment.
2. Do not delete or rewrite users, sessions, settings, stats, study logs, practice attempts/answers, or chapter-progress rows.
3. Add stable, explicit curriculum keys. Do not derive identity from chapter order or display names.
4. Preserve legacy curriculum rows and their IDs. If a legacy chapter has no defensible one-to-one match, keep it archived/read-only with its progress intact.
5. Build a dry-run migration report first: proposed inserts, updates, archives, key collisions, and progress mappings.
6. Require an explicit, separate apply step after reviewing the dry-run report. Use a transaction and verify row counts and foreign-key relationships after applying.
7. Keep a rollback path that restores the pre-migration curriculum state without deleting student history.
8. Keep the four portal subject areas (Physics, Chemistry, Botany, Zoology), but retain the official Biology unit/topic provenance so splitting Biology for navigation does not change the official syllabus.

## Next implementation sequence

1. Transcribe the official 2026 syllabus into a versioned, machine-readable dataset, retaining every listed topic and practical-skill item.
2. Create an explicit mapping from official syllabus topics to portal learning chapters and Botany/Zoology presentation groups.
3. Add stable curriculum keys and active/archive handling without changing existing student records.
4. Implement and test a read-only dry-run migration report against a copy of the verified backup.
5. Review mapping exceptions and test old progress continuity.
6. Only then prepare a separately reviewed database apply procedure and deployment plan.

## Acceptance checks

- Every official unit/topic appears exactly once in the versioned source dataset, except where the official syllabus itself explicitly places a topic in multiple contexts.
- Physics and Chemistry each retain 20 official units; Biology retains 10 official units.
- No duplicate stable keys.
- Every legacy chapter with progress is either mapped to a demonstrably equivalent new topic or retained in the archived curriculum.
- Existing users, progress, practice history, and study logs are unchanged in the dry-run and apply tests.
- The app shows the selected curriculum version and does not claim the 2027 syllabus is official before NMC/NTA publishes it.
