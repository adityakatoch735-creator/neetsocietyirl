#!/usr/bin/env bash
# End-to-end smoke test of the portal against the local dev server.
set -u
BASE=${BASE:-http://127.0.0.1:8080}
SRV=${SRV:-/home/user/neet-portal}
# php binary for the direct DB checks; override with PHP=/usr/bin/php8.2
if [ -z "${PHP:-}" ]; then
  if command -v php >/dev/null 2>&1; then PHP=php
  elif [ -x /home/user/tools/php ]; then PHP=/home/user/tools/php
  else echo "PHP binary not found - set PHP=/path/to/php" >&2; exit 2; fi
fi
# admin identity used by the suite. Defaults are LOCAL DEV ONLY (config/config.php on a
# real host never contains these; production credentials are created by install.php).
ADMIN_EMAIL=${ADMIN_EMAIL:-}
ADMIN_PASS=${ADMIN_PASS:-}
if [ -z "$ADMIN_EMAIL" ] || [ -z "$ADMIN_PASS" ]; then
  # developer-only convenience: tools/creds.local.sh is git-ignored and never shipped
  [ -f "$SRV/tools/creds.local.sh" ] && . "$SRV/tools/creds.local.sh"
fi
if [ -z "$ADMIN_EMAIL" ] || [ -z "$ADMIN_PASS" ]; then
  echo "set ADMIN_EMAIL and ADMIN_PASS (or create tools/creds.local.sh, git-ignored) - see tools/creds.local.example" >&2
  exit 2
fi
J=/tmp/cookies_$$.txt
PASS=0; FAIL=0
ok(){ echo "  PASS  $1"; PASS=$((PASS+1)); }
no(){ echo "  FAIL  $1"; FAIL=$((FAIL+1)); }
chk(){ if echo "$2" | grep -q -- "$3"; then ok "$1"; else no "$1 (missing: $3)"; echo "$2" | head -c 400; fi; }

tok(){ printf '%s' "$1" | grep -oE 'name="csrf" value="[a-f0-9]+"' | head -1 | sed 's/.*value="//;s/"//'        || true; }
tok2(){ printf '%s' "$1" | grep -oE 'name="csrf" value="[a-f0-9]+"' | head -1 | sed 's/.*value="//;s/"//';
        if [ -z "$(printf '%s' "$1" | grep -oE 'name="csrf" value="[a-f0-9]+"')" ]; then
          printf '%s' "$1" | grep -oE 'window.CSRF = "[a-f0-9]+"' | head -1 | sed 's/.*= "//;s/"//'; fi; }
count(){ printf '%s' "$1" | grep -o "$2" | wc -l | tr -d ' '; }
absnt(){ if echo "$2" | grep -q -- "$3"; then no "$1 (found: $3)"; else ok "$1"; fi; }

echo "== 1. landing =="
H=$(curl -sL "$BASE/index.php"); chk "landing renders" "$H" "Free NEET roadmap" ; chk "brand wordmark" "$H" "NEETSociety"
chk "subject strip" "$H" "Physics"
N=$(count "$H" "subject-strip"); echo "  info: landing content blocks=$N"


# URLs must never carry a hard-coded scheme+host: on an https visit the browser drops
# the stylesheet as mixed content and the whole page renders unstyled (real bug).
URLRE='https?://[^"<> ]+'
EXTRE='w3.org|schema.org|fonts.g|youtube|youtu.be|ytimg|googleapis|gstatic|google.com'
LEAK=$(printf "%s" "$H" | grep -oE "$URLRE" | grep -vE "$EXTRE" | sort -u)
if [ -z "$LEAK" ]; then ok "landing has no host-qualified internal URLs"; else no "landing leaks host URLs"; printf "%s\n" "$LEAK" | head -4; fi
chk "stylesheet link is scheme-free" "$H" 'href="/assets/css/style.css'

echo "== 2. gate: anonymous cannot see the roadmap =="
R=$(curl -s -o /dev/null -w '%{http_code}->%{redirect_url}' "$BASE/portal/roadmap.php")
case "$R" in *login.php*) ok "roadmap redirects to login";; *) no "roadmap should redirect (got $R)";; esac
A=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/portal/chapter-modal.php?id=1")
[ "$A" = "401" ] || [ "$A" = "302" ] && ok "modal blocks anonymous ($A)" || no "modal blocked anonymous (got $A)"

echo "== 3. signup =="
P=$(curl -sL -c $J "$BASE/portal/signup.php"); T=$(tok "$P")
C=$(curl -sL -b $J -c $J -w 'URL:%{url_effective}' --data-urlencode "csrf=$T" --data-urlencode "name=Test Student" \
    --data-urlencode "email=smoke$RANDOM@gmail.com" --data-urlencode "password=student1234" --data-urlencode "target_year=$(date +%Y)" \
    --data-urlencode "class=Class 12" --data-urlencode "city=Patna" "$BASE/portal/signup.php")
chk "signup lands on roadmap" "$C" "Physics Roadmap"

echo "== 4. roadmap content =="
chk "4 subject cards" "$(count "$C" 'class="road-card"')" "4"
chk "unit dots rendered" "$C" 'class="dots"'
chk "free flag on cards" "$C" 'FREE'
chk "progress starts at 0" "$C" '0 of 30 chapters done'
chk "do-this-next panel" "$C" "Do this next"

echo "== 5. subject page =="
S=$(curl -sL -b $J -c $J "$BASE/portal/subject.php?slug=physics")
chk "physics title" "$S" "Physics Roadmap"
CN=$(count "$S" 'data-open-chapter='); echo "  info: chapter rows on physics page=$CN"
[ "$CN" -ge 25 ] && ok "physics shows all chapters ($CN)" || no "physics chapter count low ($CN)"
CID=$(printf '%s' "$S" | grep -oE 'data-open-chapter="[0-9]+"' | head -1 | grep -oE '[0-9]+')
echo "  info: first chapter id=$CID"

echo "== 6. chapter modal =="
M=$(curl -sL -b $J -c $J "$BASE/portal/chapter-modal.php?id=$CID")
chk "modal has study material section" "$M" 'Study material'
chk "modal has lecture section" "$M" 'Lectures'
chk "modal has practice section" "$M" 'Practice'
chk "modal has revision section" "$M" 'Revision'
chk "modal has empty subsection labels" "$M" 'chapter-subsection-empty'
case "$M" in *"Start practice"*|*"No question set yet"*) no "legacy practice block is hidden";; *) ok "legacy practice block is hidden";; esac
chk "mark-as-done button" "$M" 'data-done='
THUMB=$(printf '%s' "$M" | grep -oE 'i\.ytimg\.com/vi/[A-Za-z0-9_-]{11}' | head -1)
echo "  info: hero thumbnail=$THUMB"
[ -n "$THUMB" ] && ok "real video thumbnail resolved" || no "thumbnail missing"

echo "== 7. mark as done (ajax) =="
T2=$(tok2 "$M")
D=$(curl -s -b $J -c $J --data-urlencode "csrf=$T2" --data-urlencode "chapter_id=$CID" --data-urlencode "value=1" "$BASE/portal/api.php?do=toggle-done")
chk "api returns progress json" "$D" '"pct"'
echo "  info: $D"
echo "$D" | grep -q '"done"' && ok "chapter marked done" || no "chapter marked done"

echo "== 8. quiz flow =="
# pick a chapter that actually has a question set (ask the DB directly)
CH=$(cd $SRV && "$PHP" -r 'require "includes/bootstrap.php"; echo (int)q_val("SELECT chapter_id FROM questions WHERE is_active=1 GROUP BY chapter_id HAVING COUNT(*)>=3 LIMIT 1");')
echo "  info: chapter with questions=$CH"
Q3=$(curl -s -b $J -c $J "$BASE/portal/chapter-modal.php?id=$CH")
chk "chapter sheet shows question count" "$Q3" 'question[s]*<'
if [ -n "$CH" ]; then
  QUIZ=$(curl -sL -b $J -c $J "$BASE/portal/quiz.php?chapter=$CH")
  QT=$(count "$QUIZ" 'class="q-item'); echo "  info: quiz questions=$QT"
  [ "$QT" -ge 1 ] && ok "quiz renders questions ($QT)" || no "quiz renders questions"
  IDS=$(printf '%s' "$QUIZ" | grep -oE 'data-ids="[^"]+"' | head -1 | sed 's/data-ids="//;s/"//;s/&quot;/\"/g')
  N=$(printf '%s' "$IDS" | grep -oE '[0-9]+' | wc -l | tr -d ' ')
  ANS="{"; for i in $(seq 0 $((N-1))); do [ $i -gt 0 ] && ANS="$ANS,"; ANS="$ANS\"$i\":0"; done; ANS="$ANS}"
  T3=$(tok2 "$QUIZ")
  RES=$(curl -s -b $J -c $J --data-urlencode "csrf=$T3" --data-urlencode "chapter_id=$CH" \
        --data-urlencode "answers=$ANS" --data-urlencode "ids=$IDS" --data-urlencode "seconds=240" "$BASE/portal/api.php?do=submit-attempt")
  echo "  info: submit -> $RES"
  chk "submit scored" "$RES" '"score"'
  REV=$(curl -sL -b $J -c $J "$BASE/portal/quiz.php?chapter=$CH&review=1")
  chk "review shows answer key" "$REV" 'Answer review'
  chk "review shows explanation" "$REV" 'Why:'
fi

echo "== 9. analytics pages =="
for p in dashboard practice notes profile; do
  X=$(curl -sL -b $J -c $J "$BASE/portal/$p.php")
  chk "$p page renders" "$X" "</main>"
done
DASH=$(curl -sL -b $J -c $J "$BASE/portal/dashboard.php")
chk "streak shown on roadmap" "$(curl -sL -b $J -c $J "$BASE/portal/roadmap.php")" "streak"
chk "weak/revise panel" "$DASH" "Revise these first"
PRA=$(curl -sL -b $J -c $J "$BASE/portal/practice.php?status=weak")
chk "practice filter works" "$PRA" "Needs practice"

echo "== 10. admin gate + panel =="
AD=$(curl -sL -b $J -c $J -o /dev/null -w '%{http_code}' "$BASE/portal/admin/index.php")
[ "$AD" = "403" ] && ok "student blocked from admin (403)" || no "admin should 403 for students (got $AD)"
AJ=/tmp/cookies_adm_$$.txt
P=$(curl -sL -c $AJ "$BASE/portal/login.php"); T=$(tok "$P")
L=$(curl -sL -b $AJ -c $AJ -w 'URL:%{url_effective}' --data-urlencode "csrf=$T" --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password=$ADMIN_PASS" "$BASE/portal/login.php")
chk "admin can log in" "$L" "Admin Panel"
for pg in index users settings bulk "manage.php?type=subjects" "manage.php?type=units" "manage.php?type=chapters" "manage.php?type=lectures" "manage.php?type=notes" "manage.php?type=questions" "manage.php?type=announcements"; do
  Y=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/$pg")
  chk "admin/$pg" "$Y" "</main>"
done
Q=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/manage.php?type=questions")
chk "questions manager lists rows" "$Q" "Practice questions"
chk "manager shows filters" "$Q" "by_chapter_id"

MG=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/manage.php?type=chapters&new=1")
MGQ=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/manage.php?type=questions&new=1")
MGN=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/manage.php?type=notes&new=1")
MGL=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/manage.php?type=lectures&new=1")
MGE=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/manage.php?type=chapters&edit=1")
chk "chapter editor renders code field" "$MG" 'name="code"'
chk "chapter editor renders weightage" "$MG" 'name="weightage"'
chk "chapter editor renders premium toggle" "$MG" 'name="is_premium"'
chk "question editor renders options" "$MGQ" 'name="option_a"'
chk "question editor renders answer key" "$MGQ" 'name="correct_option"'
chk "note editor renders body" "$MGN" 'name="body"'
chk "lecture editor renders url field" "$MGL" 'name="url"'
chk "editor prefills the edited row" "$MGE" 'value="P1"'

# duplicate unique values must fail politely, not with a 500 or a wiped form
DUP=$(curl -sL -b $AJ -c $AJ -w 'HTTP:%{http_code}' --data-urlencode "csrf=$(tok "$MG")" \
   --data-urlencode "do=save" --data-urlencode "id=0" --data-urlencode "subject_id=1" --data-urlencode "unit_id=1" \
   --data-urlencode "code=P1" --data-urlencode "name=DUPEMARKER" --data-urlencode "sort_order=99" \
   --data-urlencode "weightage=1" --data-urlencode "difficulty=easy" --data-urlencode "ncert_pages=1" \
   --data-urlencode "est_minutes=10" "$BASE/portal/admin/manage.php?type=chapters&new=1")
case "$DUP" in *"HTTP:200"*) ok "duplicate code returns 200 not 500";; *) no "duplicate code returned $(printf %s "$DUP" | grep -o 'HTTP:[0-9]*')";; esac
chk "duplicate shows friendly reason" "$DUP" "must be unique"
chk "duplicate keeps what you typed"  "$DUP" "DUPEMARKER"
absnt "no raw SQLSTATE leaked"      "$DUP" "SQLSTATE"
absnt "no php fatal leaked"         "$DUP" "Fatal error"


echo "== 11. bulk MCQ parser =="
# make this section repeatable: drop leftovers from a previous run first
CLEANED=$(cd $SRV && "$PHP" tools/clean-smoke.php)
echo "  info: cleared $CLEANED leftover smoke questions"
BEFORE=$(cd $SRV && "$PHP" -r 'require "includes/bootstrap.php"; echo (int)q_val("SELECT COUNT(*) FROM questions");')
BQ=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/bulk.php?chapter=$CH"); BT=$(tok2 "$BQ")

B=$(curl -sL -b $AJ -c $AJ --data-urlencode "csrf=$BT" --data-urlencode "chapter_id=$CH" --data-urlencode "dupe=Skipped — text already exists" \
   --data-urlencode "payload=1. Smoke-test question: what is 2+2?
(A) 3
(B) 4
(C) 5
(D) 22
Ans: B
Why: basic arithmetic.
Src: SMOKE TEST

2. Second question: which is a prime?
(A) 9
(B) 15
(C) 7
(D) 21
Ans: C
Why: 7 has exactly two divisors.
Src: SMOKE TEST" "$BASE/portal/admin/bulk.php")
chk "bulk add accepted" "$B" "questions added to"
AFTER=$(cd $SRV && "$PHP" -r 'require "includes/bootstrap.php"; echo (int)q_val("SELECT COUNT(*) FROM questions");')
echo "  info: bank $BEFORE -> $AFTER"
[ "$AFTER" -gt "$BEFORE" ] 2>/dev/null && ok "bank grew by $((AFTER-BEFORE)) via bulk" || no "bank should grow via bulk parser"

# re-paste the same block: duplicates must be skipped, not inserted
BJ=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/bulk.php?chapter=$CH"); BTJ=$(tok2 "$BJ")
B2=$(curl -sL -b $AJ -c $AJ --data-urlencode "csrf=$BTJ" --data-urlencode "chapter_id=$CH" --data-urlencode "dupe=skip" \
   --data-urlencode "payload=1. Smoke-test question: what is 2+2?
(A) 3
(B) 4
(C) 5
(D) 22
Ans: B
Why: basic arithmetic.
Src: SMOKE TEST" "$BASE/portal/admin/bulk.php")
chk "bulk reports duplicates" "$B2" "duplicate"
MID=$(cd $SRV && "$PHP" -r 'require "includes/bootstrap.php"; echo (int)q_val("SELECT COUNT(*) FROM questions");')
[ "$MID" = "$AFTER" ] && ok "bulk skip inserted nothing new" || no "bulk skip changed the bank ($AFTER -> $MID)"

echo "== 11b. admin delete cascades =="
# build a throwaway tree, delete the subject from the admin UI, nothing may survive
(cd $SRV && "$PHP" tools/make-cascade.php)
CSID=$(cd $SRV && "$PHP" -r 'require "includes/bootstrap.php"; echo (int)q_val("SELECT id FROM subjects WHERE slug=\"casc-smoke\"");')
SLIST=$(curl -sL -b $AJ -c $AJ "$BASE/portal/admin/manage.php?type=subjects")
CONF=$(printf '%s' "$SLIST" | tr '\n' ' ' | grep -oE 'data-confirm="Delete this permanently\? It also removes [0-9]+ linked records[^"]*"' | head -1)
[ -n "$CONF" ] && ok "delete warns about linked records" || no "delete button should warn about children"
DT=$(tok "$SLIST")
DEL=$(curl -sL -b $AJ -c $AJ -w 'HTTP:%{http_code}' --data-urlencode "csrf=$DT" --data-urlencode "do=delete" --data-urlencode "id=$CSID" "$BASE/portal/admin/manage.php?type=subjects")
chk "delete confirms what went with it" "$DEL" "Deleted (and"
ORPH=$(cd $SRV && "$PHP" tools/cascade-leftovers.php)
[ "$ORPH" = "0" ] && ok "no orphaned units/chapters/lectures/notes/questions" || no "cascade left $ORPH orphan rows"
SEEDOK=$(cd $SRV && "$PHP" -r 'require "includes/bootstrap.php"; echo ((int)q_val("SELECT COUNT(*) FROM subjects")===4 && (int)q_val("SELECT COUNT(*) FROM chapters")===96)?"ok":"broken";')
[ "$SEEDOK" = "ok" ] && ok "real syllabus untouched by the delete" || no "seed counts wrong after cascade: $SEEDOK"

echo "== 12. csrf + validation negatives =="
# guard: the suite must not lose its own student session (a past bug: cleanup deleted it mid-run)
STILL=$(curl -sL -b $J -c $J -o /dev/null -w '%{http_code}' "$BASE/portal/roadmap.php")
LOC=$(curl -sL -b $J -c $J "$BASE/portal/roadmap.php" | grep -c Roadmap || true)
if [ "$STILL" = "200" ] && [ "$LOC" -gt 0 ]; then ok "student session still valid before negative tests"; else no "student session lost mid-run (http $STILL)"; fi
BAD=$(curl -s -o /dev/null -w '%{http_code}' -b $J -c $J --data "csrf=bogus&chapter_id=$CID&value=1" "$BASE/portal/api.php?do=toggle-done")
[ "$BAD" = "419" ] && ok "bad csrf rejected (419)" || no "bad csrf should 419 (got $BAD)"
JF=/tmp/cookies_fresh_$$.txt
BADT=$(tok "$(curl -sL -c $JF "$BASE/portal/signup.php")")
BAD2=$(curl -sL -b $JF -c $JF --data-urlencode "csrf=$BADT" --data-urlencode "name=X" --data-urlencode "email=not-an-email" --data-urlencode "password=1" "$BASE/portal/signup.php"); rm -f $JF
chk "signup validates input" "$BAD2" "alert err"
XSS=$(curl -s -b $J -c $J --data-urlencode "csrf=$T2" --data-urlencode "chapter_id=99999" --data-urlencode "value=1" "$BASE/portal/api.php?do=toggle-done")
chk "unknown chapter handled" "$XSS" 'no_chapter'

echo "== 13. sql-injection-shaped input =="
INJ=$(curl -sL -b $J -c $J "$BASE/portal/notes.php?q=%27+OR+1%3D1+--+")
chk "search is parameterised" "$INJ" "note"

echo "== 14. serverless / container readiness =="
SID=$(grep -i neetportal "$J" | awk '{print $7}' | tail -1)
case "$SID" in ''|*[!a-zA-Z0-9,-]*) SID="";; esac
ROWS=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM sessions WHERE sid = '$SID'") | tr -dc '0-9' )
[ "$ROWS" = "1" ] && ok "login state lives in the sessions table" || no "session row missing in DB (rows=$ROWS)"
SF=$( { find "${TMPDIR:-/tmp}" -maxdepth 1 -name "sess_$SID" 2>/dev/null; find /var/lib/php/sessions -maxdepth 1 -name "sess_$SID" 2>/dev/null; } | wc -l | tr -d ' ')
[ "$SF" = "0" ] && ok "no php session file written (per-instance /tmp is not trusted)" || no "session file on disk -> a 2nd instance logs the user out"
L=$(curl -s -o /dev/null -w '%{http_code}' -b $J -c $J "$BASE/portal/logout.php")
AFTER=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM sessions WHERE sid = '$SID'") | tr -dc '0-9' )
[ "${AFTER:-x}" = "0" ] && ok "logout deletes the session row" || no "session row survived logout (rows=$AFTER)"
HN=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM sessions") | tr -dc '0-9' )
echo "  info: sessions rows after logout=$HN"

HD=$(mktemp); H1=$(curl -sL -b $HD -c $HD "$BASE/portal/login.php")
curl -sL -b $HD -c $HD -o /dev/null --data-urlencode "csrf=$(tok2 "$H1")" --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password=$ADMIN_PASS" "$BASE/portal/login.php"
HP=$(curl -sL -b $HD -c $HD "$BASE/health.php"); rm -f $HD
chk "health endpoint reports the driver" "$HP" '"driver"'
chk "health endpoint confirms database sessions" "$HP" '"sessions": "database"'
absnt "health endpoint leaks no credentials" "$HP" 'pass\|password_hash\|NEET_DB_PASS'

DI=$(cat "$SRV/.dockerignore" 2>/dev/null)
[ -n "$DI" ] && ok ".dockerignore exists" || no ".dockerignore missing"
chk "image excludes config/config.php" "$DI" 'config/config.php'
chk "image excludes the sqlite database" "$DI" '*.sqlite'
chk "image excludes storage/" "$DI" 'storage/*'
chk "image keeps the syllabus seeder" "$DI" '!tools/seed.php'

echo "== 15. admin-managed accounts (no public signup needed) =="
AD=$(mktemp)
AP=$(curl -s -c $AD "$BASE/portal/login.php"); AT=$(tok2 "$AP")
curl -s -b $AD -c $AD -o /dev/null --data-urlencode "csrf=$AT" --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password=$ADMIN_PASS" "$BASE/portal/login.php"
AG=$(curl -sL -b $AD -c $AD "$BASE/portal/admin/users.php"); AC=$(tok2 "$AG")
NEWMAIL="created$((RANDOM))@gmail.com"
chk "admin page offers an add-student form" "$AG" 'name="act" value="create"'
CR=$(curl -sL -b $AD -c $AD --data-urlencode "csrf=$AC" --data-urlencode "act=create" \
      --data-urlencode "name=Created Student" --data-urlencode "email=$NEWMAIL" \
      --data-urlencode "password=firstpass8" --data-urlencode "target_year=$(date +%Y)" \
      --data-urlencode "class=Class 12" "$BASE/portal/admin/users.php")
chk "admin can create a student account" "$CR" "can now sign in with the password"
CN=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM users WHERE email = '$NEWMAIL'") | tr -dc '0-9' )
[ "$CN" = "1" ] && ok "created row exists in users" || no "created row missing (rows=$CN)"
CH=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT SUBSTR(password_hash,1,7) FROM users WHERE email = '$NEWMAIL'") | tr -d '[:space:]' )
case "$CH" in '$2y$12$'*|'$2y$10$'*|'$2y$11$'*) ok "password stored as a bcrypt hash";; *) no "password not hashed (prefix: $CH)";; esac
absnt "no plain password in the database" "$CH" "firstpass8"

# the new account can actually sign in
NJ=$(mktemp); N1=$(curl -sL -b $NJ -c $NJ "$BASE/portal/login.php"); NT=$(tok2 "$N1")
N2=$(curl -sL -b $NJ -c $NJ --data-urlencode "csrf=$NT" --data-urlencode "email=$NEWMAIL" --data-urlencode "password=firstpass8" "$BASE/portal/login.php")
chk "created student can log in" "$N2" "Roadmap"
NID=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT id FROM users WHERE email = '$NEWMAIL'") | tr -dc '0-9' )
NSID=$(grep -i neetportal $NJ | awk '{print $7}' | tail -1)

# admin resets that password; old one must stop working immediately
AG2=$(curl -sL -b $AD -c $AD "$BASE/portal/admin/users.php"); AC2=$(tok2 "$AG2")
RS=$(curl -sL -b $AD -c $AD --data-urlencode "csrf=$AC2" --data-urlencode "act=resetpw" --data-urlencode "id=$NID" \
      --data-urlencode "password=secondpass9" "$BASE/portal/admin/users.php")
chk "admin can reset a student password" "$RS" "Password updated"
OLDJ=$(mktemp); O1=$(curl -sL -b $OLDJ -c $OLDJ "$BASE/portal/login.php"); O2=$(curl -sL -b $OLDJ -c $OLDJ --data-urlencode "csrf=$(tok2 "$O1")" --data-urlencode "email=$NEWMAIL" --data-urlencode "password=firstpass8" "$BASE/portal/login.php")
chk "old password is rejected after reset" "$O2" "incorrect"
NEWJ=$(mktemp); Q1=$(curl -sL -b $NEWJ -c $NEWJ "$BASE/portal/login.php"); Q2=$(curl -sL -b $NEWJ -c $NEWJ --data-urlencode "csrf=$(tok2 "$Q1")" --data-urlencode "email=$NEWMAIL" --data-urlencode "password=secondpass9" "$BASE/portal/login.php")
chk "new password works after reset" "$Q2" "Roadmap"
# the reset also killed the session that was already open
SESS=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM sessions WHERE sid = '$NSID'") | tr -dc '0-9' )
[ "${SESS:-x}" = "0" ] && ok "reset signed out that student's open session" || no "their session row survived the reset (sid=$NSID rows=$SESS)"
NEWHASH=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT SUBSTR(password_hash,1,4) FROM users WHERE id = '$NID'") | tr -dc 'a-zA-Z0-9$' )
[ "${NEWHASH:0:4}" = '$2y$' ] && ok "reset re-hashed the password" || no "hash prefix after reset: $NEWHASH"
rm -f $NJ $OLDJ $NEWJ

echo "== 16. private / single-student mode (NEET_OPEN_SIGNUP=0) =="
PPORT=${PPORT:-8123}
(cd $SRV && NEET_OPEN_SIGNUP=0 NEET_HEALTH_TOKEN=smoke-health-token "$PHP" -S 127.0.0.1:$PPORT -t . >/tmp/private_srv.log 2>&1 &)
PB=http://127.0.0.1:$PPORT
for i in $(seq 1 40); do curl -s -o /dev/null "$PB/index.php" && break; sleep 0.25; done
PS=$(curl -s "$PB/portal/signup.php")
chk "closed portal says invite-only" "$PS" "invite-only"
absnt "closed portal shows no registration form" "$PS" '<form method="post" class="form"'
PC=$(mktemp); PJ=$(curl -s -c $PC "$PB/portal/signup.php"); PT=$(tok2 "$PJ")
BEFORE=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM users") | tr -dc '0-9' )
curl -s -b $PC -c $PC -o /dev/null --data-urlencode "csrf=$PT" --data-urlencode "name=Sneaky" \
  --data-urlencode "email=sneaky$((RANDOM))@gmail.com" --data-urlencode "password=whatever12" "$PB/portal/signup.php"
AFTER=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM users") | tr -dc '0-9' )
[ "$BEFORE" = "$AFTER" ] && ok "POST to a closed signup creates nobody" || no "user count changed $BEFORE -> $AFTER"
LND=$(curl -s "$PB/index.php")
absnt "landing has no signup link when closed" "$LND" 'href="/portal/signup.php"'
chk "landing CTAs point at login when closed" "$LND" 'href="/portal/login.php"'
FOOT=$(curl -s "$PB/portal/login.php")
absnt "login page hides 'create a free account' when closed" "$FOOT" 'Create a free account'
H403=$(curl -s -o /tmp/h403.json -w '%{http_code}' "$PB/health.php")
[ "$H403" = "403" ] && ok "health.php is not world-readable ($H403)" || no "health.php answered $H403 to an anonymous call"
absnt "refused health body carries no table counts" "$(cat /tmp/h403.json)" '"chapters"'
H200=$(curl -s "$PB/health.php?token=smoke-health-token")
chk "health.php works with the token" "$H200" '"sessions": "database"'
# student cap: one student exists in this DB, so NEET_MAX_STUDENTS=1 must close the form
(cd $SRV && NEET_MAX_STUDENTS=1 "$PHP" -S 127.0.0.1:${CPORT:-8124} -t . >/tmp/cap_srv.log 2>&1 &)
CB=http://127.0.0.1:${CPORT:-8124}
for i in $(seq 1 40); do curl -s -o /dev/null "$CB/index.php" && break; sleep 0.25; done
CAP=$(curl -s "$CB/portal/signup.php")
NS=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM users WHERE role='student'") | tr -dc '0-9' )
if [ "${NS:-0}" -ge 1 ]; then
  absnt "NEET_MAX_STUDENTS=1 blocks a 2nd student (students=$NS)" "$CAP" '<form method="post" class="form"'
else
  chk "signup form is available while under the cap" "$CAP" 'name="password"'
fi
# the same cap must stop a SECOND admin-created student, not just public signup
CP=$(curl -s -b $AD -c $AD "$CB/portal/admin/users.php"); CC=$(tok2 "$CP")
NEW2="second$((RANDOM))@gmail.com"
CR2=$(curl -sL -b $AD -c $AD --data-urlencode "csrf=$CC" --data-urlencode "act=create" \
      --data-urlencode "name=Second Student" --data-urlencode "email=$NEW2" \
      --data-urlencode "password=firstpass8" "$CB/portal/admin/users.php")
chk "cap enforced for admin-created accounts too" "$CR2" "limited to"
CS=$( (cd $SRV && "$PHP" tools/db-query.php "SELECT COUNT(*) FROM users WHERE email = '$NEW2'") | tr -dc '0-9' )
[ "$CS" = "0" ] && ok "no second student row created (cap held)" || no "cap bypassed (rows=$CS)"
GA=$( (cd $SRV && "$PHP" tools/google-probe.php) | tr -d '[:space:]' )
[ "$GA" = "false" ] && ok "google auto-provisioning is off by default" || no "google provisioning=$GA"
GA2=$( (cd $SRV && NEET_GOOGLE_SIGNUP=1 NEET_MAX_STUDENTS=0 "$PHP" tools/google-probe.php) | tr -d '[:space:]' )
[ "$GA2" = "true" ] && ok "NEET_GOOGLE_SIGNUP=1 opts back in" || no "opt-in switch gave $GA2"
rm -f $AD
pkill -f "127.0.0.1:$PPORT" >/dev/null 2>&1; pkill -f "127.0.0.1:${CPORT:-8124}" >/dev/null 2>&1; wait >/dev/null 2>&1
rm -f $PC; sleep 0.3

echo "== 17. packaging, env handling and image recipe =="
DF=$(cat "$SRV/Dockerfile.vercel" 2>/dev/null)
chk "image pins amd64" "$DF" 'FROM --platform=linux/amd64 php:8.3-apache'
chk "image installs pdo_mysql" "$DF" 'docker-php-ext-install'
chk "image fails the build if pdo_mysql is missing" "$DF" 'BUILD FAIL: pdo_mysql not loaded'
chk "image enables Apache overrides" "$DF" 'AllowOverride All'
chk "image denies sqlite/lock/sql/md/json" "$DF" 'Require all denied'
chk "image 404s source dirs" "$DF" 'RedirectMatch 404'
chk "image serves on port 80" "$DF" 'EXPOSE 80'
chk "image denies dotfiles (.env/.gitignore/.dockerignore)" "$DF" 'FilesMatch "^\\."'
chk "image denies the container recipe itself" "$DF" 'Dockerfile|docker-compose'
chk "htaccess does NOT cookie-gate the installer" "$(cat "$SRV/.htaccess")" 'deliberately NO "block install.php'
if grep -qE '^\s*RewriteRule \^install' "$SRV/.htaccess"; then no "htaccess still 403s install.php for logged-out visitors"; else ok "installer reachable before the first install"; fi
chk "htaccess denies dotfiles too (shared hosting)" "$(cat "$SRV/.htaccess")" 'FilesMatch "^\\."'
chk "image default is single-student" "$DF" 'NEET_MAX_STUDENTS=1'
chk "image default disables signup" "$DF" 'NEET_OPEN_SIGNUP=0'

ENVX=$(cat "$SRV/.env.example" 2>/dev/null)
[ -n "$ENVX" ] && ok ".env.example present" || no ".env.example missing"
for k in NEET_DB_HOST NEET_DB_PASS NEET_OPEN_SIGNUP NEET_MAX_STUDENTS NEET_INSTALL_TOKEN NEET_HEALTH_TOKEN DATABASE_URL; do
  chk ".env.example documents $k" "$ENVX" "$k"
done
if echo "$ENVX" | grep -qE '^(NEET_DB_PASS|NEET_INSTALL_TOKEN|NEET_HEALTH_TOKEN)=[A-Za-z0-9]{12,}$'; then
  no ".env.example contains a literal secret"
else
  ok ".env.example holds placeholders only"
fi
chk ".gitignore ignores .env" "$(cat "$SRV/.gitignore")" '.env'

# the .env loader: file value used, real environment wins
printf 'NEET_STORAGE_PATH=/tmp/env-probe-storage\n' > "$SRV/.env.probe"
cp "$SRV/.env.probe" "$SRV/.env"
E1=$(cd $SRV && "$PHP" -r 'require "includes/config.php"; echo cfg("storage_path");')
E2=$(cd $SRV && NEET_STORAGE_PATH=/tmp/env-real "$PHP" -r 'require "includes/config.php"; echo cfg("storage_path");')
rm -f "$SRV/.env" "$SRV/.env.probe"
[ "$E1" = "/tmp/env-probe-storage" ] && ok ".env file is read locally" || no ".env ignored (got $E1)"
[ "$E2" = "/tmp/env-real" ] && ok "real environment overrides .env" || no "env precedence wrong (got $E2)"

# leave no residue behind: the next run must behave identically
(cd $SRV && "$PHP" tools/clean-smoke.php users >/dev/null)

echo "== summary: $PASS passed, $FAIL failed =="
rm -f $J $AJ
exit $([ $FAIL -eq 0 ] && echo 0 || echo 1)









