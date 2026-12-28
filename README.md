# NEET Society — free student portal

A chapter-first study portal for NEET (Physics, Chemistry, Botany, Zoology): roadmap
cards per subject, a bottom-sheet for every chapter with one-shot lectures, short notes
and a PYQ-style practice set, plus progress, streaks, weak-chapter revision and a full
admin content editor. **Everything is free to students** — no paywall, no upsell.

Plain **PHP 8.1+ / MySQL**, no framework, no build step. Written to run on a ₹100–300/mo
shared host. See **[DEPLOY.md](DEPLOY.md)** for setup, and the same file for troubleshooting.

## Try it locally

```bash
cp config/config.sample.php config/config.php     # then set 'driver' => 'sqlite'
php tools/seed.php && php tools/seed-questions.php   # or just open install.php
php -S 0.0.0.0:8080 -t .
```

Open <http://127.0.0.1:8080/> and run `/install.php?token=...` (the token comes from
`NEET_INSTALL_TOKEN`) — it asks you to choose the admin email and password. Nothing in
this repo carries a credential: the sample config uses `change-me` placeholders and
`config/config.php` is git-ignored. The test scripts read `ADMIN_EMAIL` / `ADMIN_PASS`
from the environment, or from `tools/creds.local.sh` (git-ignored, never shipped).

```bash
bash tools/smoke.sh      # 74 end-to-end assertions over HTTP; exits non-zero on failure
```

## Layout

| Path | What it is |
|---|---|
| `index.php` | public landing page |
| `portal/roadmap.php` | student home: subject cards, streak, "do this next" |
| `portal/subject.php?slug=physics` | unit sections + every chapter with a tick circle |
| `portal/chapter-modal.php?id=` | the chapter sheet: lectures, notes, practice, mark done |
| `portal/quiz.php?chapter=` · `practice.php` · `dashboard.php` · `notes.php` · `profile.php` | practice sets, answer review, analytics, notes, account |
| `portal/api.php?do=` | JSON writes: `toggle-done`, `flag`, `log-minutes`, `submit-attempt`, `reset-progress` |
| `portal/admin/` | content editor (`manage.php`), bulk MCQ paste (`bulk.php`), users, settings |
| `includes/` | bootstrap, db (PDO + schema), auth, content queries, helpers, icons, views, crud |
| `install.php` | one-time: create tables, seed the syllabus, make the admin, self-lock |
| `schema.sql` | MySQL DDL generated from the same definition (`php tools/gen-schema.php`) |
| `tools/` | seeders, lecture scraper, smoke suite, screenshot scripts |

## Content already in the box

NTA syllabus structure — 4 subjects, 24 units, 96 chapters with weightage, difficulty,
NCERT page ranges and time estimates; **288 lecture rows carrying 193 real YouTube links**
(one-shot / NCERT / PYQ per chapter, scraped by `tools/fetch-lectures.mjs`); a short-note
stub per chapter; 194 MCQs with explanations and source years. Replace any of it from the
admin panel — the seeders are idempotent and will not overwrite your edits.

## Data model

`users · subjects · units · chapters · lectures · notes · questions · chapter_progress ·
practice_attempts · practice_answers · bookmarks · study_log · announcements · settings · stats`

Deleting a subject/unit/chapter from the admin cascades to its children (the delete button
tells you how many rows will go). Deleting a user removes their progress, attempts and
answers.

## How progress is scored

- roadmap % = chapters done ÷ chapters in the subject
- mastery = 60 points for finishing a chapter + up to 40 from your best quiz score
- a chapter counts as done by practice at **≥70%** (NEET marking: +4 / −1)
- streak = consecutive days with an activity row in `study_log`
- "Do this next" = highest remaining NTA weightage

## Not affiliated with NTA

Weightage figures are approximate and study-based; the footer says so. Lecture links point
at publicly listed YouTube videos — swap in your own from **Admin → Lectures**.

## Hosting

* **Shared hosting / cPanel / VPS (MySQL)** — see [DEPLOY.md](DEPLOY.md). This is the
  zero-change path: upload, create a database, open `install.php`.
* **Vercel free (Hobby)** — see [DEPLOY-VERCEL.md](DEPLOY-VERCEL.md). Vercel has no PHP
  runtime, so the repo ships `Dockerfile.vercel`: Vercel builds a `php:8.3-apache` image and
  routes traffic to it, with the data in a free MySQL-compatible TiDB Cloud Starter
  instance. Sessions and the install lock live in SQL because serverless filesystems are
  per-instance and read-only.
* **Local preview, no MySQL** — `php tools/seed.php`, then
  `php -S 0.0.0.0:8080 -t .` and open `http://localhost:8080`.

Check any deployment with `BASE=https://yourdomain bash tools/smoke.sh` (87 assertions) and
`curl -s https://yourdomain/health.php`.

## Private single-student mode (Kanika)

For a private deployment, set `NEET_KANIKA_ONLY=1` in the host environment (for example Render). This mode forcibly closes public registration, disables Google auto-provisioning, limits the portal to one student account, and requires student account creation to use the display name `Kanika`. Admin accounts remain separate. Existing student rows are not renamed or deleted automatically; verify the intended account in the database/admin before enabling this mode. Do not use a hard-coded auto-login or remove authentication.


## AI Website Guardian (Gemini)

The admin-only Guardian page can send the current read-only scan findings to the Google Gemini Developer API for an advisory diagnosis. Gemini explains likely causes and suggests safe manual checks; it does not change database records, links, GitHub branches, or deployments.

Configure these as **server environment variables** in Render:

- `GEMINI_API_KEY` — secret Gemini API key. Never put it in source code, a committed config file, browser JavaScript, or a GitHub commit.
- `GEMINI_MODEL` — optional model ID override; defaults to `gemini-3.8-flash`.

The PHP runtime must have the cURL extension enabled and outbound HTTPS access to `generativelanguage.googleapis.com`. If the key is not configured, Stage 1 scanning remains available and the Gemini diagnosis button stays disabled. The app sends only a bounded list of scanner findings (up to 60); do not add student data or secrets to these findings. AI suggestions are untrusted recommendations: admins must independently verify every source and proposed repair. Guardian remains read-only and has no apply, delete, hide, merge, or deploy action.


## CBT 2.0

Students open **CBT Examinations** from the portal navigation. Daily Practice creates a 10-question mixed or subject-specific session with immediate post-submit explanations. Timed examinations are published by an admin from **Admin → CBT Exams**; the builder supports a full mixed-subject NEET mock or a single-subject test, configurable question count, duration, and attempt limit.

CBT 2.0 reuses the existing login/session/CSRF system. Its schema is created additively on first CBT/admin access; it does not alter or delete users, legacy practice attempts, answers, chapter progress, or flashcard history. Each attempt gets a server-selected question set and shuffled option order. Answer selections and review flags are saved server-side, grading is performed server-side using NEET +4/−1/0 marking, and timed attempts use a server deadline with automatic submission when the deadline is reached. Answer keys and explanations are withheld until submission.

The admin CBT page shows recent attempt results and advisory tab/window-focus events. Those events are not proof of misconduct; an unsupervised browser exam cannot prevent help from another device or person. For high-stakes proctored exams, use an approved invigilation setup.

A GitHub Actions workflow lints PHP files and checks that the four CBT tables can be created in an isolated SQLite database. Production data is not used by this smoke test.
