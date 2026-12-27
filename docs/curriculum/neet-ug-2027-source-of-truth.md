# NEET UG 2027 curriculum foundation

**Status:** Provisional foundation; not an official NEET UG 2027 syllabus.  
**Research date:** 27 December 2026  
**Authority:** National Medical Commission (NMC), Under Graduate Medical Education Board (UGMEB)

## Official-source status

As of 27 December 2026, the official NTA/NMC portals expose the NEET (UG)-2026 syllabus, finalized by UGMEB public notice dated 22 December 2025. No official NEET UG 2027 syllabus notification was located in this research pass.

Until NMC publishes the 2027 syllabus, this repository uses the 2026 syllabus as a **provisional planning baseline only**. Do not label this file or its content "official NEET 2027 syllabus". On release of the 2027 notice, compare every unit and topic, record additions/removals/wording changes, and update the source version before changing live curriculum.

Primary sources:
- NTA syllabus listing: https://neet.nta.nic.in/document/syllabus-for-neet-ug-2026-examination/
- Official NMC/UGMEB syllabus PDF: https://cdnbbsr.s3waas.gov.in/s37bc1ec1d9c3426357e69acd5bf320061/uploads/2026/01/202601081066816297.pdf
- NMC public notice (22 Dec 2025): https://nmc.org.in/whats-new/download/920#page=2
- NTA exam portal: https://neet.nta.nic.in/

## Data model rule

The official syllabus is grouped by Physics units, Chemistry units, and Biology units. NEET Society separately stores subjects, units, and chapters.

- Subjects: Physics, Chemistry, Botany, Zoology (the application's Biology split).
- Units: curriculum groupings linked to a subject.
- Chapters: independently identified learning/progress entities linked to a unit and subject.
- Lectures, notes, questions, chapter_progress, and practice_attempts reference chapters.

**Never use a unit ID as a chapter ID. Never rename or reparent an existing chapter ID if it may be referenced by progress or practice history.** Biology's official 10-unit syllabus must be represented across the app's Botany and Zoology subjects without claiming NMC publishes separate Botany and Zoology syllabi.

## Official unit index — Physics (20)

1. Physics and Measurement
2. Kinematics
3. Laws of Motion
4. Work, Energy, and Power
5. Rotational Motion
6. Gravitation
7. Properties of Solids and Liquids
8. Thermodynamics
9. Kinetic Theory of Gases
10. Oscillations and Waves
11. Electrostatics
12. Current Electricity
13. Magnetic Effects of Current and Magnetism
14. Electromagnetic Induction and Alternating Currents
15. Electromagnetic Waves
16. Optics
17. Dual Nature of Matter and Radiation
18. Atoms and Nuclei
19. Electronic Devices
20. Experimental Skills

## Official unit index — Chemistry (20)

### Physical Chemistry
1. Some Basic Concepts in Chemistry
2. Atomic Structure
3. Chemical Bonding and Molecular Structure
4. Chemical Thermodynamics
5. Solutions
6. Equilibrium
7. Redox Reactions and Electrochemistry
8. Chemical Kinetics

### Inorganic Chemistry
9. Classification of Elements and Periodicity in Properties
10. P-Block Elements
11. d- and f-Block Elements
12. Coordination Compounds

### Organic Chemistry
13. Purification and Characterisation of Organic Compounds
14. Some Basic Principles of Organic Chemistry
15. Hydrocarbons
16. Organic Compounds Containing Halogens
17. Organic Compounds Containing Oxygen
18. Organic Compounds Containing Nitrogen
19. Biomolecules
20. Principles Related to Practical Chemistry

## Official unit index — Biology (10)

1. Diversity in Living World
2. Structural Organisation in Animals and Plants
3. Cell Structure and Function
4. Plant Physiology
5. Human Physiology
6. Reproduction
7. Genetics and Evolution
8. Biology and Human Welfare
9. Biotechnology and Its Applications
10. Ecology and Environment

## Biology mapping policy

Confirm the production subject IDs before mapping. Keep the official NMC unit number and name as metadata on every derived app unit/chapter. A Biology source unit can yield Botany and Zoology chapters when topics are genuinely distinct. Assign shared concepts (cell biology, biomolecules, molecular genetics, evolution, ecology) one stable progress identity; use tags for cross-subject discovery rather than duplicate progress records.

Possible editorial ownership:
- Botany: plant diversity, plant morphology/anatomy, plant physiology, plant reproduction, plant-focused biotechnology.
- Zoology: animal diversity, animal structure/physiology, human physiology, human reproduction, human welfare, animal biotechnology.
- Shared Biology: cell biology, biomolecules, molecular genetics, evolution, ecology.

This is an application organisation convention, not an NMC-defined split.

## Legacy syllabus warning

The existing includes/seed-syllabus.php is a custom editorial grouping, not the official syllabus structure. It contains legacy/custom labels and must not be treated as a production migration. Weightage percentages in legacy data are not official NMC/NTA weightage and must not be presented as predictions.

Do not run the existing seed script against production. First reconcile schema, inspect existing IDs/references, and test in an isolated database.

## Validation before import

1. Confirm production schema for subjects, units, chapters, lectures, notes, questions, chapter_progress, practice_attempts, and practice_answers.
2. Export read-only ID/reference inventories for curriculum and history tables.
3. Define stable external keys independent of auto-increment IDs.
4. Validate every chapter's subject_id and unit_id.
5. Verify no existing chapter ID changes meaning.
6. Check references in progress, attempts, questions, lectures, and notes.
7. Test inserts and mappings in a disposable staging database.
8. Verify row counts and relationship counts before and after staging.
9. Take a fresh production backup immediately before any separately approved production migration.
10. Obtain explicit approval before any production write.

## Lesson quality policy

All lessons must be original explanatory writing aligned to the syllabus. Do not copy NCERT, coaching modules, paid notes, or question-bank explanations. Use NCERT for conceptual alignment and cite official syllabus sources.

Every lesson should include learning objectives, prerequisites, short concept sections, definitions, equations with symbol meanings and SI units, worked examples, misconceptions/exam traps, NCERT chapter/section references (not copied passages), original NEET-style practice questions, explained answer keys, quick revision, and source/version metadata.

Do not fabricate video URLs, teachers, or timestamps. A written lesson is not a recorded lecture; label it as an article until a real video asset exists.

## Release gates

- Official NEET 2027 syllabus: not located as of research date.
- PHP compatibility inspection: in progress.
- Production schema reconciliation: pending.
- Staging migration: not started.
- Production migration: not authorized.


## Current Biology app-chapter map

The source-controlled manifest now includes 33 editorial `app_chapters` across the 10 official Biology units. Each chapter has a stable curriculum key, a Botany/Zoology ownership list, and topic headings mapped to the official unit. Plant-focused chapters are assigned to Botany; animal and human physiology/reproduction chapters are assigned to Zoology; genuinely shared areas (cell biology, biomolecules, genetics, evolution, biotechnology, ecology, and selected human-welfare content) are visible in both app views under the same stable key. These are portal navigation groupings, not additional NMC syllabus units. Do not create duplicate progress identities for a shared key.

The subject page renders these app chapters under their official parent unit. Physics and Chemistry currently retain their 20 and 20 official unit headings respectively; detailed topic/chapter breakdown for those subjects remains future content work. The Biology topic headings are a concise mapping, not a verbatim full syllabus transcript; consult the official NTA bulletin for the complete scope.


## Physics and Chemistry app-chapter maps

The manifest now contains editorial `app_chapters` under all 20 official Physics units and all 20 official Chemistry units. These break the official unit topic scope into smaller portal chapters with stable keys and topic headings. They are application navigation/progress groupings, not new official NTA syllabus units. The Physics map includes the Experimental Skills unit as practical-oriented chapters; the Chemistry map includes the full Principles Related to Practical Chemistry scope, including titrimetric, qualitative-analysis, and experiment topics. Use the official bulletin as the authority for exact scope and wording.

Current source-manifest mapping totals: Physics 38 app chapters; Chemistry 44; Biology 33. Shared Biology chapters retain the same stable key across Botany and Zoology and must not create duplicate progress identities. The subject page renders the chapter groupings under their official parent units. This is a curriculum structure pass: written lesson coverage, questions, notes, and recorded lecture assets still need to be authored/added separately.
