# Putting NEETSociety on Vercel (free Hobby plan) — one admin, one student

Target setup:

```
student's phone ── https://neetsociety.vercel.app ──► Vercel edge (TLS + CDN, region iad1)
                                                        │  port 80
                                                        ▼
                              Container image: php:8.3-apache + pdo_mysql  (Dockerfile.vercel)
                                                        │  TLS, port 4000
                                                        ▼
                              TiDB Cloud Starter  (free, MySQL-compatible, keeps all data)
```

Because the data lives in TiDB and not in the container, **nothing is lost when you
redeploy** — progress, accounts, questions and admin edits all survive. The portal stays
online 24/7 with your phone and computer switched off.

Do **not** use Termux, an Android phone as a server, or a Cloudflare Tunnel for this: they
go offline when the device sleeps and they are not reachable when you are away.

---

## 0. Read this if you already uploaded the project to Vercel

Your current deployment (`dpl_9hk4qafuRzESEtkGcgqsYtR8e9Bv` on
https://neetsociety.vercel.app) is a **static** upload. Vercel has no PHP runtime, so it is
not running your files — it is handing them out as text. Verified with plain `curl`, no
login:

```
/neet-portal/index.php             → 200  prints "<?php require_once …"
/neet-portal/config/config.php     → 200  your database credentials file
/neet-portal/storage/portal.sqlite → 200  376,832 bytes = the whole database
/                                  → 404  (the error you saw)
```

Do this first:

1. Vercel dashboard → project **neetsociety** → **Settings → General** → scroll to
   **Delete Project** (or Deployments → the production one → ⋯ → Remove).
2. Change the admin password for whatever account was in that database.
3. Keep `config/config.php` and `storage/` out of every future upload. This repo now has
   `.dockerignore` + `.vercelignore` that exclude them (checked by the test suite).

## 1. Create the free database (TiDB Cloud Starter)

TiDB speaks the MySQL protocol, so `schema.sql` and every query in the app work unchanged.

1. <https://tidbcloud.com> → sign up (Google works, no credit card).
2. **Create** → tier **Starter (free)** → region **AWS us-east-1** (Vercel Hobby runs all
   containers in `iad1`, so keep the database near it; a Singapore DB would add ~200 ms to
   every query for an India-based visitor anyway).
3. In TiDB's **SQL Editor**: `CREATE DATABASE neetportal;`
4. Open the instance → **Connect** → *Connect With* = **General** → **Generate Password**.
   Copy the four values: Host (`gateway01.us-east-1.prod.aws.tidbcloud.com`), Port
   **4000**, User (`something.root` — the prefix is mandatory), Password.
5. TiDB requires TLS. The container is Debian, so setting `NEET_DB_SSL_MODE=required` makes
   PHP use `/etc/ssl/certs/ca-certificates.crt` automatically. If a handshake still fails,
   add `NEET_DB_SSL_VERIFY=0`, or paste the CA link from the Connect dialog into
   `NEET_DB_SSL_CA` (the app downloads it once into `/tmp`).

Free allowance (TiDB docs, checked 2026): **5 GiB row storage + 50 million request units per
month**, and up to 5 such instances per organisation. This portal uses a few megabytes.

## 2. Get the code to Vercel

The project root **must be the folder that contains `index.php` and `Dockerfile.vercel`** —
that is `neet-portal/`. Uploading its parent folder is what produced the `/neet-portal/…`
URL prefix and the 404 at `/`.

### Option A — GitHub (recommended: every future edit is a push)

1. github.com → **New repository** → name `neetsociety` → **Public or Private** (Private is
   fine, Vercel reads it) → tick *Add a README*? **No** — leave it empty. **Create**.
2. On your computer, inside the project folder:

   ```bash
   git init -b main
   git add -A
   git commit -m "NEETSociety portal"
   git remote add origin https://github.com/YOUR-USERNAME/neetsociety.git
   git push -u origin main
   ```

   Before pushing, confirm nothing secret is staged:

   ```bash
   git status --short | grep -E "config.php|sqlite|storage/"   # must print nothing
   ```

   `config/config.php` and `storage/portal.sqlite` are listed in `.gitignore`, and
   `.dockerignore` keeps them out of the image as well.
3. vercel.com → **Add New → Project** → **Import** that repository.
4. Framework Preset: **Other**. The repo ships `vercel.json` with
   `"framework": "container"`, and `Dockerfile.vercel` takes precedence over autodetection,
   so Vercel builds the image and routes every request to it. If a build log ever shows no
   mention of building/pushing an image, force it once:
   `vercel project update --framework container --yes`

### Option B — no GitHub: deploy the folder with the Vercel CLI

Unzip the project, then from **inside** the unzipped `neet-portal` folder:

```bash
npx vercel login
npx vercel          # answer the prompts; it uploads this folder and builds the image
npx vercel --prod   # promote to production
```

This uploads the directory (respecting `.vercelignore`) instead of cloning a repo. It is the
closest thing to "upload the ZIP", and it is how you can iterate quickly. Not every
container-build behaviour is identical between CLI upload and Git import; if it misbehaves,
use Option A.

### Root directory (this is what broke last time)

Vercel settings → **General → Root Directory** must be `.` for a repo whose top level is the
app, or `neet-portal` if you pushed the whole workspace folder. If it is wrong you get exactly
what you saw: `/` → `404 NOT_FOUND`, and the app reachable only under `/neet-portal/...`.

## 3. Environment variables (Project → Settings → Environment Variables)

Add all of these to **Production** (and Preview if you want), then redeploy.

| Name | Value for this portal | Why |
| --- | --- | --- |
| `NEET_APP_URL` | `https://neetsociety.vercel.app` | absolute links, og:image, redirects |
| `NEET_DB_HOST` | TiDB host | database |
| `NEET_DB_PORT` | `4000` | TiDB's MySQL port, **not** 3306 |
| `NEET_DB_NAME` | `neetportal` | |
| `NEET_DB_USER` | `prefix.root` | |
| `NEET_DB_PASS` | your TiDB password | mark it **Sensitive** |
| `NEET_DB_SSL_MODE` | `required` | TiDB refuses non-TLS |
| `NEET_OPEN_SIGNUP` | `0` | **no public registration — admin creates accounts** |
| `NEET_GOOGLE_SIGNUP` | `0` | Google login cannot *create* accounts; existing users may still link/sign in |
| `NEET_MAX_STUDENTS` | `1` | hard cap: a second student account cannot be made |
| `NEET_REQUIRE_VERIFY` | `0` | no email verification (Vercel containers cannot send mail) |
| `NEET_FREE_ACCESS` | `1` | every chapter open; set `0` to show the premium/locked UI |
| `NEET_HEALTH_TOKEN` | any long random string | only that URL can read diagnostics |
| `NEET_INSTALL_TOKEN` | any long random string | **temporary** — remove after step 4 |
| `NEET_DEBUG` | `1` while setting up, then `0` | error detail on/off |

Optional branding: `NEET_SUPPORT_EMAIL`. For anything deeper (brand wording, hero copy) edit
`config/config.sample.php` in the repo — the image uses it because `config/config.php` is
deliberately excluded.

## 4. Install the schema, once, securely

Containers are immutable, so "delete install.php after installing" doesn't apply; the token
plus a `settings.install_lock` database row do the locking (a file lock would be thrown away
on the next instance anyway).

1. Open `https://neetsociety.vercel.app/install.php?token=<NEET_INSTALL_TOKEN>`
2. Enter your name, your admin email and a strong admin password. Nothing is pre-filled and
   no default password exists anywhere in the code.
3. That creates the 16 tables, then seeds the full syllabus: **4 subjects, 24 units, 96
   chapters, 288 lectures, 96 short notes, 194 practice questions**.
4. **Delete `NEET_INSTALL_TOKEN`, set `NEET_DEBUG=0`, redeploy.** Skipping this leaves the
   installer reachable to anyone.

Never run the installer from the container's start command: several instances can boot at
once and race on the same `CREATE TABLE`.

## 5. Turn off Vercel's own login wall

Your project has Deployment Protection on (`all_except_custom_domains`), which means every
visitor to the `.vercel.app` URL is asked to sign in to Vercel first. Go to
**Settings → Deployment Protection → Vercel Authentication → Off** (leave *Password
Protection* off too). Otherwise Kanika gets a Vercel page, not your portal.

## 6. Create Kanika's account and check it

1. Sign in as admin: `https://neetsociety.vercel.app/portal/login.php` →
   menu → **Admin** → **Students**.
2. Open **Add a student account** (it is already expanded while signup is closed) → name
   `Kanika`, her email, a password you choose, target year, class → **Create account**.
   Passwords are hashed with bcrypt; they are never stored, mailed or printed by the app.
3. Hand her the URL + credentials over a channel you trust. Then verify from a logged-out
   browser (or her phone):
   * `/portal/signup.php` shows **"This portal is invite-only"**, with **no** form;
   * landing page CTAs point at **Sign in**, not Sign up;
   * she signs in → lands on the **Roadmap** (that is the student home in this design; the
     progress **Dashboard** is in the menu), opens a chapter, watches/opens a lecture,
     marks it done, passes a quiz;
   * close the browser fully, reopen, sign in again → the chapter is still marked done.
     That round trip is the real test that sessions and data live in TiDB, not on a device.
4. Later, to change her password: **Admin → Students → Reset password** on her row. That
   immediately invalidates her open session, so a lost phone is not a lost account.

For local or VPS installs there is also `php tools/make-student.php "Name" email pass` (it
takes the password as an argument or env var; nothing is hard-coded). On Vercel you have no
shell in the container, so use the admin screen.

## 7. Check the deployment

```bash
BASE=https://neetsociety.vercel.app timeout 400 bash tools/smoke.sh
#   == summary: 108 passed, 0 failed ==
curl -s "https://neetsociety.vercel.app/health.php?token=<NEET_HEALTH_TOKEN>"
#   "driver":"mysql", "sessions":"database", "installed":true, "storage_writable":true,
#   db:{users, subjects:4, units:24, chapters:96, lectures:288, notes:96, questions:194}
timeout 300 node tools/check-contrast.mjs https://neetsociety.vercel.app
timeout 120 node tools/verify-style.mjs  https://neetsociety.vercel.app
```

Anonymous `/health.php` must return **403** — that is the point, not a fault.

## 8. Custom domain

**Settings → Domains → Add** `neetsociety.in` (and `www`). Add the DNS records Vercel shows
at your registrar, wait for the certificate, then change `NEET_APP_URL` and redeploy. A
custom domain is also what lifts the Vercel Authentication restriction if you ever turn it
back on.

### Self-audit of the deployment files

| Item you asked to verify | Where it lives | What it says |
| --- | --- | --- |
| `Dockerfile.vercel` | repo root | `php:8.3-apache`, `docker-php-ext-install pdo_mysql opcache`, docroot `/var/www/html`, `EXPOSE 80`, `CMD ["apache2-foreground"]` |
| `vercel.json` | repo root | `"framework": "container"` + security/cache headers (Apache sets the same ones, so it works on any host) |
| Container port | `Dockerfile.vercel` | Apache listens on 80; `PORT=80` env is set too. Vercel routes to 80 unless you change `PORT` in project settings |
| Startup | `Dockerfile.vercel` | no migrations at boot (instances would race); install is step 4 |
| Apache config | `Dockerfile.vercel` | `AllowOverride All` so `.htaccess` applies, `TraceEnable Off`, `ServerTokens Prod`, deny `*.sqlite/*.lock/*.sql/*.md/*.json`, 404 `/storage /config /includes /partials /tools /shots /node_modules /.git` |
| `.htaccess` | repo root | same denials for cPanel/Apache hosts, `-Indexes`, nosniff/X-Frame/Referrer headers |
| `.dockerignore` / `.vercelignore` | repo root | exclude `config/config.php`, `storage/*`, `*.sqlite*`, `shots/`, `node_modules`, `tools/*` (except the two seeders + `lectures.json`) |
| PHP settings | `Dockerfile.vercel` + `php.ini` | `display_errors=Off`, `expose_php=Off`, session cookie HttpOnly + SameSite=Lax + Secure over https, `session.use_strict_mode=1`, opcache with `validate_timestamps=0` |
| Env config | `includes/config.php` → `env_overrides()` | every key has an env twin; `DATABASE_URL` (mysql://) also accepted |
| DB TLS | `includes/db.php` → `db_tls_options()` | `NEET_DB_SSL_CA` (path **or** https URL, downloaded once to `/tmp`), `NEET_DB_SSL_MODE`, `NEET_DB_SSL_VERIFY=0` escape hatch |
| Sessions | `includes/session.php` | `sessions` table, driver-aware upsert, `gc()`, destroyed on logout and on password reset |
| Homepage | routing | all traffic → container → Apache `DirectoryIndex index.php`, so `/` serves the landing page instead of 404 |

## 9. Keeping the data safe

* **Backups.** TiDB dashboard → **Export** is the reliable route. The equivalent CLI run is
  `mysqldump -h <host> -P 4000 -u <user> -p --ssl-mode=REQUIRED --no-tablespaces neetportal > backup.sql`
  (TiDB is not real MySQL, so add `--no-tablespaces`; restore with `mysql < backup.sql`).
* **Redeploys do not touch TiDB.** Only the code image is replaced.
* **Do not** put `install.php` + the token in a public repo, and never commit
  `config/config.php`, `storage/`, database dumps or screenshots of student data.
* Sessions accumulate rows in the `sessions` table; `php tools/prune-sessions.php` clears
  expired ones (harmless either way — a row per active login).

## 10. Cost, limits, and what will bite

Everything here is **₹0/month**: Vercel Hobby + TiDB Starter. Know the edges:

* **Hobby is for personal, non-commercial use** (Vercel's terms). A portal that charges
  students for premium access is commercial and needs Pro ($20/month). Keep
  `NEET_FREE_ACCESS=1` (a free study resource for your own student) and you are inside the
  intent of the plan; if you later sell access, move to Pro or to a ₹150/month PHP host.
* **4 hours of Active CPU per month** is the real ceiling. A dynamic PHP page costs roughly
  20–60 ms of CPU, so budget ~100–200k renders/month. One student is nowhere near it; a
  cohort gets close. Exceed it and functions pause until the 30-day window rolls over — no
  bill, just a stopped site. Watch Project → **Usage**.
* 100 GB transfer, 1M function invocations, 5,000 image transforms, 1 GB Blob per month;
  request/response bodies 4.5 MB; one function region (`iad1`); containers are **in beta**.
* **Cold starts.** Instances stop after ~5 idle minutes, so the first visitor after a gap
  waits ~1–2 s. If that matters, add a Vercel Cron (Hobby: once a day max) hitting
  `/health.php?token=…`.
* **TiDB free quota** — 5 GiB / 50M RUs/month; past it the instance denies new connections
  until the month resets. This app's footprint is ~1–2 MB plus a handful of RUs per page.
* **No mail sending.** There is no `mail()` in a Vercel container, so `forgot.php` cannot
  email a reset link. Keep `NEET_REQUIRE_VERIFY=0` and use admin password resets, as above.
* **Latency from India**: ~180–250 ms extra per uncached HTML request because of `iad1`.
  YouTube thumbnails and the lecture videos load straight from Google's CDN, so the heavy
  part is unaffected.

## 11. If you outgrow it

Move the same code to any cPanel/shared host or VPS — `DEPLOY.md` has those steps and the
app needs no changes (file sessions and the file install lock still work as fallbacks).
Rollback is just deleting `NEET_OPEN_SIGNUP`/`NEET_MAX_STUDENTS`, which returns the portal to
open registration.

---

## Verified facts about the container (checked 2026-12-26)

There is **no container runtime in this workspace** (no `docker`, `podman`, `buildah`, `kaniko`,
`nerdctl`; `apt` has no podman package; rootless builds need `/usr/bin/newuidmap`, which is
absent), so **`docker build` has never been run here**. That is reported as "not done", never as
passing. Everything else about the image *was* checked against the real base image: it was pulled
from Docker Hub by digest and its own binaries were executed against this codebase —
`php:8.3-apache` -> `sha256:f09435151844f537f1a1effbd2168fa455c16e1033fa7699871d917915cb28c8`.

| Fact | Result |
| --- | --- |
| Base tag / OS | `8.3.38-apache-trixie` (Debian 13), image created 2026-12-19 |
| PHP | **8.3.38**, Zend 4.3.38, NTS, cli + mod_php |
| Apache | **2.4.72** (prefork), reports `Server: Apache` |
| Size | 176.6 MB compressed, 15 layers, largest 117.8 MB -> inside 2 GB/layer and 15 GB limits |
| Runtime contract | image declares `ExposedPorts 80/tcp`, `Entrypoint docker-php-entrypoint`, `CMD ["apache2-foreground"]`, `WorkingDir /var/www/html` |
| `pdo_mysql` | **NOT prebuilt** — `PDO::getAvailableDrivers()` returned `[sqlite]`. The compile step is mandatory; the Dockerfile now aborts the build if it fails to load |
| Already present | `mysqlnd` ("core SSL => supported / extended SSL => supported"), `openssl`, `PDO`, `pdo_sqlite`, `sqlite3`, `sodium`, `opcache.so` |
| Toolchain in image | `docker-php-ext-install`, `phpize`, `gcc`, `make`, `pkg-config`, `re2c`, `autoconf`, `/usr/src/php.tar.xz` (so no `docker-php-source` step is needed) |
| **`pdo_mysql` compile** | reproduced outside Docker against this image: the image's `phpize` + `./configure --with-pdo-mysql=mysqlnd` + `make` built `pdo_mysql.so` (237 KB) from `/usr/src/php.tar.xz`, and the image's PHP then reported **`PDO drivers: sqlite,mysql`** — no `-dev` packages required, because PHP was configured `--with-openssl` and already links `-lssl -lcrypto` |
| `a2enmod` | `/usr/sbin/a2enmod` exists, `/usr/bin/a2enmod` does **not**; `/usr/sbin` is on the image PATH, so `a2enmod rewrite headers` resolves |
| Apache directives | the exact `conf-available/neet.conf` text plus the docroot rewrite passed `apache2 -t` -> *Syntax OK* |
| Serving test | Apache 2.4.72 + mod_php 8.3.38 serving this app: `/` 200 rendered HTML (`<?php` count 0, brand present), `/index.php` 200, `/portal/login.php` 200, `/assets/css/style.css` 200 `text/css`, `/assets/img/favicon.svg` 200 `image/svg+xml`; a real CSRF login POST returned the roadmap page and wrote a row to the `sessions` table |
| Non-downloadable test | `/config/config.php` **404**, `/config/config.sample.php` 404, `/storage/portal.sqlite` **404**, `/storage/installed.lock` 404, `/includes/db.php` 404, `/tools/seed.php` 404, `/tools/lectures.json` 404, `/.git/config` 404, `/schema.sql` **403**, `/README.md` 403, `/DEPLOY-VERCEL.md` 403, `/install.php` **403**, `/health.php` **403** with `{"ok":false,"error":"sign in as an admin to read diagnostics"}` |
| Headers from `.htaccess` | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` |

**Serving test of the actual deployment ZIP** (`neet-society-deployment.zip` -> unzip -> image
Apache + mod_php, config supplied only by environment variables, no `config/config.php`):
`/` 200 (18,229 b rendered HTML), `/index.php` 200, `/portal/login.php` 200,
`/assets/css/style.css` 200; and **zero readable** among `/config`, `/config/config.php`,
`/config/config.sample.php`, `/storage`, `/storage/portal.sqlite`, `/includes/db.php`,
`/includes/auth.php`, `/tools/seed.php`, `/tools/smoke.sh`, `/tools/lectures.json`,
`/.git/config` (all **404**) plus `/schema.sql`, `/README.md`, `/DEPLOY-VERCEL.md`, `/.htaccess`,
`/.gitignore`, `/.dockerignore`, `/.vercelignore`, `/Dockerfile.vercel`, `/vercel.json`,
`/install.php`, `/health.php` (all **403**). A student login through that stack succeeded and the
saved progress ("1 of 30") was read back from the database.

Two of those leaks were found *by* this test: `Dockerfile.vercel`, `.dockerignore` and
`.gitignore` were readable, because the base image's `apache2.conf` only denies `^\.ht`
(line 195). The Dockerfile's `neet.conf` and the app's `.htaccess` now deny `^\.` and
`^(Dockerfile|docker-compose)` as well, and the sweep was re-run clean.

### Installer verified end-to-end on the container stack (not just in dev)

The freshly unzipped ZIP was served by the image's Apache 2.4.72 + mod_php 8.3.38 against an
empty database, with only environment variables for configuration:

1. `GET /install.php` (no token) -> 200 but **0 admin-form inputs**, page reads
   *"This installer is token-protected."*
2. `GET /install.php?token=<wrong>` -> same refusal, form still absent.
3. `GET /install.php?token=$NEET_INSTALL_TOKEN` -> form with `name` / `email` / `password`.
4. `POST` with the right token -> `Installed.` + log `created users / subjects / units / …`,
   database written, then `settings.install_lock` = the install timestamp.
5. Counts from that container-installed database: **4 subjects, 24 units, 96 chapters,
   288 lectures, 96 notes, 194 questions, 1 admin** (hash prefix `$2y$`), 16 app tables.
6. Admin login through the same stack -> roadmap renders, **no signup link anywhere** (private
   mode holds under mod_php).

One caveat this test exposed, worth knowing because it is container-specific: the installer also
honours a `storage/installed.lock` file, and on a container `storage/` maps to
`NEET_STORAGE_PATH` (`/tmp/...`) which is **per-instance and ephemeral**. A stale lock left in one
instance's `/tmp` can make a *fresh* database look installed. The durable gate is the
`settings.install_lock` row plus the token; if you re-provision a database and the installer says
"Installed", clear `/tmp/neet-portal/installed.lock` (or use a new `NEET_STORAGE_PATH`).

Relatedly, the app's `.htaccess` used to 403 `/install.php` unless an admin cookie was present.
That looks like defence in depth and is actually a lockout: on a real Apache deploy nobody has an
admin cookie yet, so the installer can never be reached. It was removed; the installer is gated by
`NEET_INSTALL_TOKEN` + the DB lock instead, and `tools/smoke.sh` now asserts the rule stays out.

**Remaining unexercised risk:** the image ships `libssl3` runtime libraries but no
`usr/include/openssl/ssl.h` and no `libssl.so`/`libcrypto.so` dev symlinks. If the
`docker-php-ext-install pdo_mysql` step fails on an OpenSSL check, put this in its place:

```dockerfile
RUN apt-get update && apt-get install -y --no-install-recommends libssl-dev \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql opcache \
 && docker-php-ext-enable opcache \
 && apt-get purge -y --auto-remove libssl-dev && rm -rf /var/lib/apt/lists/*
```

## Incident: the first deployment leaked the app (2026-12-26)

Read this before re-using anything from `https://neetsociety.vercel.app`.

The first project upload was a **static upload** (`source: "drop"`, `region: "hnd1"`,
`builds: []`), so Vercel served the repository as files instead of running PHP. For about an hour
these answered **HTTP 200 to anonymous requests**:

* `/neet-portal/config/config.php` — 2,038 bytes of PHP source (dev sqlite path, `'pass' => 'change-me'` placeholder)
* `/neet-portal/storage/portal.sqlite` — the whole database, 376,832 bytes
* `/neet-portal/portal/admin/users.php`, `/neet-portal/install.php`, and every other `.php` file

Evidence from the downloaded database: 16 tables, **1 admin account and 0 student accounts**,
`chapter_progress` / `practice_attempts` / `bookmarks` = 0 rows, `study_log` = 2 rows. So no
student learning data existed to leak. **Whether anyone else fetched these URLs is unknown** — no
Vercel access logs were obtained, Hobby keeps runtime logs for one hour, and a static upload
writes none, so it cannot be claimed either way.

Containment performed: `pause_project` (deployment `dpl_9hk4qafuRzESEtkGcgqsYtR8e9Bv` ->
`PAUSED`). Re-tested afterwards: all five URLs return **503 `DEPLOYMENT_PAUSED`**, including a
ranged `GET` of the sqlite file. Nothing was deleted — deletion needs your explicit yes.

**Mandatory before the next deploy.** The leaked bcrypt hash verifies against the documented
default password (`password_verify` -> true, cost 10), so treat that password as public:

1. Set a **new admin password** (in-app, or a fresh `NEET_ADMIN_PASS` at install time).
2. Re-issue **`NEET_INSTALL_TOKEN`** and **`NEET_HEALTH_TOKEN`**.
3. Re-issue any Google OAuth **client secret**, SMTP password or API key that was ever in
   `config/config.php` or in an uploaded git history. In the leaked file the OAuth fields were
   empty strings and the db password was the `change-me` placeholder — verify, then rotate what is real.
4. Rotate the GitHub token that was used from this workspace, and keep the repository private.
5. `vercel env add ... --sensitive` for `NEET_DB_PASS`, `NEET_INSTALL_TOKEN`, `NEET_HEALTH_TOKEN`.
6. Delete the paused deployment once it is no longer needed as evidence.

The container configuration above (404s for `config/`, `storage/`, `includes/`, `tools/`,
`.git`; 403s for `.sql`, `.md`, `.sqlite`, `.lock`; PHP executed rather than dumped) is what
prevents a repeat — and it was verified on the real image stack, not only reasoned about.

---

## What has and has not been tested

### Tested here, and green

* `tools/smoke.sh` -> **133 assertions, 0 failures** (PHP 8.3.32 cli server, sqlite driver):
  homepage/roadmap content, student + admin login, logout, CSRF rejection (419), lecture and
  question loading, progress tracking and persistence, admin account creation, password reset
  with old-password rejection + session invalidation, hashed storage in the DB, closed signup,
  `NEET_MAX_STUDENTS` cap enforced on **admin-created** accounts too, Google auto-provisioning
  off by default and opt-in only, diagnostics 403 for anonymous / JSON with token / HTML for the
  logged-in admin, protected files 404, no session files written to disk, plus content checks on
  `Dockerfile.vercel`, `.env.example` and `.gitignore`.
* `php -l` on every PHP file; `tools/verify-style.mjs`; `tools/check-contrast.mjs` (0 low-contrast
  pairs over 15 pages).
* The **real base image**: pulled by digest and its Apache 2.4.72 / PHP 8.3.38 binaries used to
  serve this app on 127.0.0.1:8099 — routing, session-backed login, `pdo_mysql` absence,
  `apache2 -t`, the non-downloadable path sweep and the `.htaccess` headers (tables above).

### Not tested — do not treat as passing

* **`docker build` has never run here.** No container runtime exists in this sandbox. The Dockerfile
  was validated against the real base image's files and binaries, which is not the same as a build.
* **No live TiDB / MySQL integration test.** No credentials were provided, so schema creation via
  `install.php`, TLS to port 4000, and progress persistence across a redeploy are documented as
  unverified. The app's MySQL path is exercised only through sqlite here.
* **Production URL not re-tested**, because the deployment is paused and the new container deploy
  has not been made yet (needs the steps in sections 1-6 plus the rotations above).

