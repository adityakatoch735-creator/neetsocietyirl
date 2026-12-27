# Deploying the NEET Society portal


> **Deploying to Vercel?** Read **[DEPLOY-VERCEL.md](DEPLOY-VERCEL.md)** first. Uploading this
> folder as-is does not work and is unsafe: Vercel has no PHP runtime, so `/` answers
> **404 NOT_FOUND** while `/portal/signup.php` serves your source code as plain text — and
> `config/config.php` and `storage/portal.sqlite` become public downloads. The container
> route in that guide runs the same PHP app on Vercel's free Hobby plan.

Same stack as jeesociety.in: **PHP 8.1+ and MySQL**, no framework, no build step.
Any shared host in the ₹100–300/month range (Hostinger, BigRock, Namecheap, MilesWeb,
DigitalOcean droplet, or a plain VPS with `apt install php8.2-mysql`) runs it.

> Vercel/Netlify cannot host this — they do not run PHP with a persistent filesystem or MySQL.

---

## 1. Requirements

| Need | Detail |
|---|---|
| PHP | 8.1 or newer. Extensions: `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `curl`, `openssl`, `json` |
| Database | MySQL 5.7+ / MariaDB 10.3+ **or** SQLite (zero-config, good for a pilot) |
| Web server | Apache with `.htaccess` allowed (mod_rewrite optional), or Nginx + php-fpm |
| HTTPS | Required for Google sign-in and for the `Secure` cookie flag to apply |

Check what your host gives you:

```bash
php -v
php -m | grep -Ei 'pdo_mysql|pdo_sqlite|mbstring|curl|openssl'
```

---

## 2. Upload

Copy the whole project folder into your web root — usually `public_html/` (Apache)
or `/var/www/yoursite/`. The layout stays as-is:

```
index.php              landing page
install.php            one-time setup (delete after use)
portal/                student + admin app (roadmap, quiz, notes, admin/*)
includes/              bootstrap, db, auth, content, helpers, icons, views, crud, seeds
config/                config.php (you create this)
assets/                css, js, img, uploads/
partials/              head, header, footer
storage/               sqlite db + installed.lock (must be writable; never public)
tools/                 seeders + smoke test + schema generator
```

If your host serves only `public_html/`, either point the vhost at the project folder or
upload the *contents* of the project into `public_html/`. Keep `storage/` and `config/`
outside anything browsers can fetch when you can.

---

## 3. Configure

```bash
cp config/config.sample.php config/config.php
```

Edit `config/config.php`:

```php
'driver'      => 'mysql',            // or 'sqlite' for a zero-config start
'db' => [
    'host' => 'localhost',
    'name' => 'neet_portal',         // create this DB in cPanel / phpMyAdmin first
    'user' => 'neet_user',
    'pass' => 'a strong password',
    'port' => 3306,
],
'app_url'     => 'https://neetsociety.in',   // no trailing slash; used for every url()
    //            Leave it '' to auto-detect: links are then emitted as plain paths
    //            (/assets/…), which is correct over http or https and behind any
    //            proxy. Set it only for a real domain — a hard-coded http:// here
    //            on an https site makes the browser drop the stylesheet.
'support_email' => 'help@neetsociety.in',
'brand'       => ['name' => 'NEET', 'suffix' => 'Society'],
'free_access' => true,               // keep the portal free for students
'debug'       => false,              // true only while troubleshooting
'session_name' => 'NEETPORTAL',
'google'      => [ /* leave empty until you create OAuth credentials */ ],
```

### Google sign-in (optional)

1. Google Cloud Console → *Credentials* → *OAuth client ID* → **Web application**.
2. Authorised redirect URI: `https://yourdomain.in/portal/auth/google-callback.php`.
3. Paste the client id + secret into `config.php` under `google.client_id` /
   `google.client_secret`. `google.redirect_uri` defaults to the right URL.
4. `portal/auth/google-start.php` is already linked from the login page; it stays
   hidden until a client id exists.

The callback verifies the ID token's RS256 signature against Google's JWKS, so a forged
token cannot create a session.

---

## 4. Install

Permissions first (paths differ per host):

```bash
chmod 775 storage assets/uploads
chmod 664 storage/* 2>/dev/null || true
```

Then open **`https://yourdomain.in/install.php`** in a browser and create the admin
account. That single request:

1. creates all 15 tables (`install_schema()`),
2. writes your admin user with `password_hash()`,
3. seeds the full NTA syllabus — **4 subjects, 24 units, 96 chapters, 288 lectures,
   96 short notes, 194 practice questions** (idempotent: re-running adds nothing twice),
4. writes `storage/installed.lock`, after which `install.php` refuses to run again.

**Delete `install.php` from the server when it finishes.** (The lock is a safety net, not
a substitute.)

### Prefer SQL import instead?

```sql
CREATE DATABASE neet_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Import `schema.sql` in phpMyAdmin (generated from the same definition `install.php` uses —
regenerate with `php tools/gen-schema.php`). Then still run `install.php` once to seed the
syllabus and create the admin; existing tables are skipped, not recreated.

---

## 5. Verify

From your machine, against the live domain:

```bash
BASE=https://yourdomain.in SRV=/path/to/this/project PHP=/usr/bin/php bash tools/smoke.sh
```

(`SRV` is where the project lives on the machine running the script — it is used to open the
database directly for a few assertions. `tools/clean-smoke.php` runs at the end so a second
run behaves identically.)

The suite makes **74 assertions over real HTTP** and checks the things that actually matter:
anonymous users cannot read the roadmap, signup lands on the roadmap, the chapter sheet
carries lecture links + notes + a practice count, marking done and submitting a quiz return
correct JSON, the answer review shows the key and explanations, a student hitting
`/portal/admin/` gets **403**, a bad CSRF token gets **419**, the bulk MCQ parser inserts
exactly the right rows and skips duplicates, the admin editor renders every field, an
admin delete cascades to children without touching the syllabus, and injection-shaped
search parameters are parameterised. Exit code is non-zero on any failure.

Expected tail:

```
== summary: 74 passed, 0 failed ==
```

---

## 6. Daily operation

| Task | Where |
|---|---|
| Add/edit a subject, unit, chapter, lecture, note, question, announcement | `/portal/admin/manage.php?type=…` |
| Paste a whole chapter's MCQs at once | `/portal/admin/bulk.php` (format shown on the page: `(A)…(D)`, `Ans:`, `Why:`, `Src:`; duplicates skipped or added, your choice) |
| Block a student, promote a co-teacher to admin | `/portal/admin/users.php` |
| Change headline copy, price tag, batch label | `/portal/admin/settings.php` (`\n` in a textarea becomes a line break) |
| Upload a diagram/PDF | `assets/uploads/` (git-ignored except `.gitkeep`) |

The admin account is whatever you typed into `/install.php` — no credential is stored in
this repository, and none is printed in the docs. If a shared/demo password ever reached a
screenshot or a chat, change it on the profile page or in `/portal/admin/users.php`
(setting a password there also clears that user's sessions).

### Progress rules the code enforces

- roadmap % = chapters marked done ÷ chapters in subject
- mastery = 60% for finishing the chapter + up to 40% from your best quiz score
- a chapter counts as **done by practice** at ≥70% (NEET-ish threshold)
- streak = consecutive days with a `study_log` row
- recommended "do this next" = highest NTA weightage among not-done chapters

---

## 7. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| Blank page, no error | `debug` is false (correct for production). Temporarily set it true, or read the PHP error log |
| `SQLSTATE[HY000] [1045] access denied` | wrong `db` credentials, or the DB user isn't granted on that host (`localhost` vs `127.0.0.1`) |
| `could not find driver` | install the PHP driver: `php8.2-mysql` or `php8.2-sqlite3` |
| Signup works, then everything 404s | pages must be served under `/portal/` — `app.js` uses relative URLs. Don't move `portal/` to a different path without updating `url()`/`app_url` |
| "Security token expired" on every form | cookies blocked: check `session_name` isn't colliding with another app on the domain, and that the host clock is sane |
| `install.php` says Installed but nothing works | `storage/` not writable — with SQLite the DB file lives there |
| Google button does nothing | `google.client_id` empty, or the redirect URI in Cloud Console doesn't match `app_url` exactly (scheme + www + trailing slash all matter) |
| Mail links don't arrive | the host blocks PHP `mail()`; the forgot-password/verify flows fall back to printing the link when `debug` is true |
| Page loads with **no styling** (serif text, plain blue links) | The stylesheet was refused as mixed content: an `http://` asset URL on an `https://` visit. `url()` now emits scheme-free paths, so this only comes back if you hard-code `app_url` with `http://` while serving https — either leave `app_url` empty or use `https://` |
| Links jump from https to http | same cause; set `app_url` to the `https://` origin |
| Import of `schema.sql` fails halfway | it's wrapped in a transaction; fix the reported line and re-run. All identifiers are backtick-quoted, no TEXT column is indexed, largest index is 760 bytes |

---

## 8. Backup / move

```bash
# SQLite
cp storage/portal.sqlite /backups/portal-$(date +%F).sqlite

# MySQL
mysqldump -u neet_user -p neet_portal > /backups/portal-$(date +%F).sql

# switching sqlite -> mysql: dump via phpMyAdmin export, import the schema,
# then re-run install.php on the empty MySQL DB (it reseeds the syllabus) and
# re-add any content you created in the admin panel
```

Everything the portal knows lives in that one database plus `assets/uploads/`.

---

## 9. Known limits (stated plainly)

- **MySQL was never executed in this sandbox** — no server is installable here, so local
  testing used SQLite. The MySQL DDL is generated from the same definition as the SQLite
  DDL and has been statically audited (identifier quoting, TEXT-in-index, key length,
  AUTO_INCREMENT/PK rules), but run `tools/smoke.sh` against your real MySQL host before
  announcing the site.
- Lecture links were scraped from public YouTube search results (`tools/lectures.json`,
  193 real videos covering 96/96 chapters). Re-point them at your own videos from the admin
  panel; keep the `video_id` column empty and paste full URLs if you prefer.
- Weightage figures are approximate/study-based and the footer says so. This portal is not
  affiliated with NTA.
- `install.php` self-locks but does not delete itself — remove it manually.
- No rate limiting on the bulk parser or the login page beyond the 6-fails/5-minutes
  lockout in `attempt_login()`; add ModSecurity/Cloudflare rules if you expect abuse.
