<?php
require_once __DIR__ . '/../includes/cbt.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
cbt_ensure_schema();
$ACTIVE = 'cbt';
$attemptId = (int) ($_GET['attempt'] ?? 0);
$attempt = null;
$questions = [];
$examTitle = '';
if ($attemptId) {
    $attempt = cbt_owned_attempt($attemptId, (int) $U['id']);
    if (!$attempt) { http_response_code(404); exit('CBT attempt not found.'); }
    if ($attempt['status'] === 'in_progress' && cbt_expired($attempt)) {
        $attempt = cbt_submit($attemptId, (int) $U['id'], true);
    }
    if ((int) $attempt['exam_id'] > 0) {
        $examTitle = (string) q_val('SELECT title FROM cbt_exams WHERE id = ?', [(int) $attempt['exam_id']], 'NEET Mock Test');
    } else {
        $examTitle = 'Daily Practice';
    }
    $rows = q_all('SELECT * FROM cbt_attempt_questions WHERE attempt_id = ? ORDER BY position', [$attemptId]);
    foreach ($rows as $row) {
        $pub = cbt_public_question($attemptId, $row, $attempt['status'] === 'submitted');
        $order = json_decode((string) $row['option_order'], true);
        $pub['chosen'] = (int) $row['chosen'] < 0 ? -1 : (int) array_search((int) $row['chosen'], is_array($order) ? $order : [0,1,2,3], true);
        $questions[] = $pub;
    }
}
$subjects = get_subjects();
$exams = q_all("SELECT e.*, COALESCE(s.name, 'Full NEET · Mixed') AS subject_name, s.slug AS subject_slug
                FROM cbt_exams e LEFT JOIN subjects s ON s.id = e.subject_id
                WHERE e.is_active = 1 ORDER BY e.created_at DESC, e.id DESC");
$PAGE_TITLE = 'CBT 2.0';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<style>
.cbt-hero{background:linear-gradient(130deg,#151d31,#29243b);color:#fff;border-radius:24px;padding:26px;margin:8px 0 22px;position:relative;overflow:hidden}
.cbt-hero:after{content:"";position:absolute;width:220px;height:220px;border:1px solid #ffffff20;border-radius:50%;right:-50px;top:-100px;box-shadow:0 0 0 28px #ffffff08,0 0 0 58px #ffffff06}
.cbt-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.cbt-card{background:var(--paper,#fff);border:1px solid var(--line);border-radius:18px;padding:20px}
.cbt-card h3{margin:4px 0 8px}
.cbt-meta{display:flex;gap:8px;flex-wrap:wrap;color:var(--muted);font-size:12px}
.cbt-exam{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.cbt-layout{display:grid;grid-template-columns:minmax(0,1fr) 260px;gap:18px}
.cbt-question{background:var(--paper,#fff);border:1px solid var(--line);border-radius:20px;padding:clamp(18px,3vw,30px);min-height:300px}
.cbt-option{width:100%;display:flex;align-items:flex-start;gap:12px;text-align:left;padding:14px;border:1px solid var(--line);background:#fff;border-radius:13px;margin-top:10px;color:var(--ink);cursor:pointer}
.cbt-option.selected{border-color:#b42336;background:#fff5f5;box-shadow:0 0 0 2px #b4233610}
.cbt-option.correct{border-color:#16865b;background:#edfff6}.cbt-option.incorrect{border-color:#b42336;background:#fff1f1}
.cbt-letter{width:28px;height:28px;flex:0 0 28px;border-radius:9px;background:#f1f2f5;display:grid;place-items:center;font-weight:800}
.cbt-palette{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}
.cbt-palette button{height:40px;border:1px solid var(--line);background:#fff;border-radius:10px;font-weight:700;color:var(--ink)}
.cbt-palette button.answered{background:#e7f6ef;border-color:#83c8a8}.cbt-palette button.marked{background:#fff4d8;border-color:#e4bd58}.cbt-palette button.current{outline:2px solid #b42336;outline-offset:1px}
.cbt-status{font-size:12px;color:var(--muted);min-height:18px}
.cbt-clock{font-variant-numeric:tabular-nums;font-weight:850;font-size:23px;letter-spacing:.04em}
.cbt-result{background:#172033;color:white;border-radius:22px;padding:26px}
.cbt-result .score{font-size:clamp(42px,8vw,64px);font-weight:900;line-height:1.1}
.cbt-review-row{padding:18px;border:1px solid var(--line);border-radius:16px;margin-top:14px;background:#fff}
.cbt-legend{display:flex;gap:12px;flex-wrap:wrap;font-size:11px;color:var(--muted)}
.cbt-dot{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:4px}
@media(max-width:760px){.cbt-grid,.cbt-layout{grid-template-columns:1fr}.cbt-side{order:-1}.cbt-palette{grid-template-columns:repeat(8,1fr)}}

/* NEET Society premium CBT: maroon, pure gold and warm white */
.cbt-page:has(#questionText){background:radial-gradient(ellipse at 50% 0%,#fff9ed 0%,#fff 55%,#fff7e8 100%);color:#321016;min-height:calc(100vh - 70px)}
.cbt-page:has(#questionText) .wrap{max-width:1480px}
.cbt-page:has(#questionText) .between:first-child{background:linear-gradient(110deg,#3b0710,#720d1c 58%,#3c0710);color:#fff;padding:17px 22px;border:1px solid #d6a94b;border-radius:15px;margin-bottom:14px;box-shadow:0 5px 20px #8b5b2630}
.cbt-page:has(#questionText) .between:first-child h1{color:#fff;font-size:24px;margin:3px 0}
.cbt-page:has(#questionText) .between:first-child .eyebrow,.cbt-page:has(#questionText) .between:first-child .muted{color:#f5dfad}
.cbt-page:has(#questionText) .cbt-clock{color:#ffdf80;text-shadow:0 0 12px #ffd45a88}
.cbt-page:has(#questionText) .cbt-layout{grid-template-columns:minmax(0,1fr) 300px;gap:15px;align-items:start}
.cbt-page:has(#questionText) .cbt-question,.cbt-page:has(#questionText) .cbt-side{background:#fff;border:1px solid #ead9b9;border-radius:15px;box-shadow:0 5px 18px #5d1a1510}
.cbt-page:has(#questionText) .cbt-question{padding:24px;min-height:410px}
.cbt-page:has(#questionText) #qLabel{background:#f8eadb;color:#781626;border:1px solid #e8c77d;border-radius:20px;padding:7px 13px}
.cbt-page:has(#questionText) #questionText{color:#321016;font-size:clamp(19px,2.4vw,24px)!important;line-height:1.55;margin:24px 0}
.cbt-page:has(#questionText) .cbt-option{border:1px solid #eadfcf;border-radius:12px;padding:14px 15px;background:#fff;color:#321016;margin-top:10px;transition:.15s}
.cbt-page:has(#questionText) .cbt-option:hover{border-color:#c99b3c;background:#fffaf0}
.cbt-page:has(#questionText) .cbt-option.selected{border:1.5px solid #8c1426;background:#fff3f0;box-shadow:inset 4px 0 #8c1426}
.cbt-page:has(#questionText) .cbt-letter{background:linear-gradient(145deg,#8b1426,#4b0712);color:#ffdf8b;border-radius:50%}
.cbt-page:has(#questionText) .cbt-side{padding:16px}
.cbt-page:has(#questionText) .cbt-side b{color:#4b0b15}
.cbt-page:has(#questionText) .cbt-palette{grid-template-columns:repeat(5,minmax(0,1fr));gap:7px}
.cbt-page:has(#questionText) .cbt-palette button{height:38px;border-radius:9px;border:1px solid #e4d5bd;background:#fff;color:#40121a}
.cbt-page:has(#questionText) .cbt-palette button.answered{background:#287b4c;border-color:#287b4c;color:white}
.cbt-page:has(#questionText) .cbt-palette button.skipped{background:#dc2626;border-color:#dc2626;color:white}
.cbt-page:has(#questionText) .cbt-palette button.marked{box-shadow:inset 0 -3px #e4b64c}
.cbt-page:has(#questionText) .cbt-palette button.current{outline:2px solid #d4a63e;outline-offset:2px}
.cbt-page:has(#questionText) .btn{border-radius:24px;box-shadow:none}
.cbt-page:has(#questionText) .btn-primary{background:linear-gradient(110deg,#4b0712,#8d1428);border:1px solid #e4bd62;color:#fff8e8;box-shadow:0 0 12px #d7a84340}
.cbt-page:has(#questionText) .btn-ghost{background:#fff;border:1px solid #d6b86e;color:#651020}
.cbt-page:has(#questionText) .cbt-sections{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:0 0 14px}
.cbt-page:has(#questionText) .cbt-section{border:1px solid #dfcda9;background:#fff;border-radius:13px;padding:13px 16px;color:#4a1119;font-weight:800;display:flex;justify-content:space-between;align-items:center;cursor:pointer}
.cbt-page:has(#questionText) .cbt-section.active{background:linear-gradient(120deg,#4b0712,#8c1428);color:#fff4d4;border-color:#e6bd61;box-shadow:0 0 15px #d8ad5345}
.cbt-page:has(#questionText) .cbt-section small{font-size:11px;opacity:.8}
.cbt-page:has(#questionText) .cbt-summary{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin-top:13px}
.cbt-page:has(#questionText) .cbt-summary div{background:#fff9ee;border:1px solid #efdfc0;border-radius:9px;padding:9px 5px;text-align:center}
.cbt-page:has(#questionText) .cbt-summary strong{display:block;font-size:20px;color:#4b0712}
.cbt-page:has(#questionText) .cbt-summary span{font-size:10px;color:#765c51}
.cbt-page:has(#questionText) .cbt-legend{color:#654c45}
.cbt-page:has(#questionText) .cbt-dot{border-radius:50%}
/* CBT readability and exam timer refinements */
.cbt-page:has(#questionText) .cbt-question,
.cbt-page:has(#questionText) .cbt-side{color:#291017}
.cbt-page:has(#questionText) .cbt-question h2,
.cbt-page:has(#questionText) .cbt-side h2,
.cbt-page:has(#questionText) .cbt-side b,
.cbt-page:has(#questionText) #questionText{color:#291017!important}
.cbt-page:has(#questionText) .muted,
.cbt-page:has(#questionText) .tiny,
.cbt-page:has(#questionText) .cbt-status{color:#66515a!important;opacity:1}
.cbt-page:has(#questionText) #saveState{font-weight:700;color:#5b2632!important}
.cbt-page:has(#questionText) .cbt-option{color:#291017!important;background:#fff!important}
.cbt-page:has(#questionText) .cbt-option .cbt-letter{color:#fff!important}
.cbt-page:has(#questionText) .cbt-option.selected{background:#fff1f1!important;color:#291017!important}
.cbt-page:has(#questionText) .cbt-section small{color:inherit!important}
.cbt-page:has(#questionText) .cbt-summary span{color:#624c54!important}
.cbt-page:has(#questionText) .cbt-legend{color:#59434b!important}
.cbt-page:has(#questionText) .cbt-clock{color:#ffe7a3!important;text-shadow:0 0 14px #ffd45aaa}
.cbt-page:has(#questionText) .cbt-side .btn{color:#fff!important}
.cbt-page:has(#questionText) .cbt-side .btn-ghost{color:#651020!important}
@media(max-width:760px){.cbt-page:has(#questionText) .cbt-layout{grid-template-columns:1fr}.cbt-page:has(#questionText) .cbt-side{order:0}.cbt-page:has(#questionText) .cbt-question{padding:17px;min-height:0}.cbt-page:has(#questionText) .cbt-palette{grid-template-columns:repeat(8,minmax(0,1fr))}.cbt-page:has(#questionText) .cbt-sections{gap:6px}.cbt-page:has(#questionText) .cbt-section{padding:11px 7px;display:block;text-align:center;font-size:12px}.cbt-page:has(#questionText) .cbt-section small{display:block}}
</style>
<main class="page cbt-page" style="padding-top:20px"><div class="wrap">
<?php if (!$attempt): ?>
  <section class="cbt-hero">
    <div class="eyebrow" style="color:#f4c9a0">NEET SOCIETY · CBT 2.0</div>
    <h1 style="font-size:clamp(28px,5vw,42px);margin:8px 0">Practice with purpose. Test under pressure.</h1>
    <p style="color:#d7d9e5;max-width:650px;margin:0">A question-by-question test experience with server-saved answers, shuffled options, review marking and reliable result records.</p>
  </section>
  <div class="cbt-grid">
    <section class="cbt-card">
      <span class="pill pill-green">PRACTICE MODE</span>
      <h3>Daily 10-question practice</h3>
      <p class="muted">Choose a subject or mix the question bank. No exam timer. Submit when ready and review explanations immediately.</p>
      <form method="post" action="<?= e(url('portal/cbt-api.php')) ?>" id="practiceStart">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="start_practice">
        <label class="tiny muted">Subject</label>
        <select class="field" name="subject_id"><option value="0">All subjects · mixed</option>
          <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-block mt-m" type="submit">Start daily practice →</button>
      </form>
    </section>
    <section class="cbt-card">
      <span class="pill pill-red">STRICT EXAM MODE</span>
      <h3>Timed NEET examinations</h3>
      <p class="muted">Server-controlled deadline, fixed attempt question set, one active attempt per exam, auto-submit on expiry and delayed answer-key disclosure.</p>
      <div class="tiny muted">Choose an examination below to begin.</div>
    </section>
  </div>
  <div class="between mt-l"><div><div class="eyebrow">EXAM SCHEDULE</div><h2>Available examinations</h2></div><span class="pill pill-grey"><?= count($exams) ?> active</span></div>
  <?php if (!$exams): ?><div class="empty mt-m">No timed examinations have been published yet. Your teacher can publish one from Admin → CBT Exams.</div><?php else: ?>
    <div class="list-tight mt-m">
    <?php foreach ($exams as $ex):
      $used = (int) q_val("SELECT COUNT(*) FROM cbt_attempts WHERE user_id = ? AND exam_id = ? AND status = 'submitted'", [(int) $U['id'], (int) $ex['id']], 0);
      $left = max(0, (int) $ex['max_attempts'] - $used); ?>
      <article class="cbt-card cbt-exam">
        <div><span class="eyebrow"><?= e($ex['subject_name']) ?> · TIMED CBT</span><h3><?= e($ex['title']) ?></h3>
          <div class="cbt-meta"><span><?= (int) $ex['question_count'] ?> questions</span><span>·</span><span><?= (int) round($ex['duration_secs']/60) ?> min</span><span>·</span><span>+<?= (int) $ex['marks_correct'] ?> / <?= (int) $ex['marks_wrong'] ?></span><span>·</span><span><?= $left ?> attempts left</span></div>
        </div>
        <?php if ($left > 0): ?><form method="post" action="<?= e(url('portal/cbt-api.php')) ?>" class="start-exam">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="start_exam"><input type="hidden" name="exam_id" value="<?= (int) $ex['id'] ?>">
          <button class="btn btn-primary" type="submit">Begin examination →</button>
        </form><?php else: ?><span class="pill pill-grey">ATTEMPTS USED</span><?php endif; ?>
      </article>
    <?php endforeach; ?></div>
  <?php endif; ?>
  <?php
  $history = q_all("SELECT a.*, e.title AS exam_title FROM cbt_attempts a LEFT JOIN cbt_exams e ON e.id = a.exam_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 8", [(int) $U['id']]);
  ?>
  <?php if ($history): ?>
    <div class="between mt-l"><div><div class="eyebrow">YOUR RECORD</div><h2>Recent CBT attempts</h2></div></div>
    <div class="list-tight mt-m">
      <?php foreach ($history as $h): ?>
        <a class="cbt-card cbt-exam" style="display:flex;text-decoration:none;color:inherit" href="<?= e(url('portal/cbt.php?attempt=' . (int) $h['id'])) ?>">
          <div><b><?= e($h['exam_title'] ?: 'Daily Practice') ?></b><div class="cbt-meta"><?= e(ucfirst($h['mode'])) ?> · <?= e($h['started_at']) ?> · <?= (int) $h['total'] ?> questions</div></div>
          <span class="pill <?= $h['status'] === 'submitted' ? 'pill-green' : 'pill-grey' ?>"><?= $h['status'] === 'submitted' ? ((int) $h['score'] . ' marks') : 'IN PROGRESS' ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php else: ?>
  <?php if ($attempt['status'] === 'submitted'): ?>
    <div class="between"><div><div class="eyebrow">CBT 2.0 · RESULT</div><h1><?= e($examTitle) ?></h1></div><a class="btn btn-ghost" href="<?= e(url('portal/cbt.php')) ?>">Back to CBT</a></div>
    <section class="cbt-result mt-m">
      <div class="eyebrow" style="color:#f4c9a0">EXAMINATION COMPLETED</div>
      <div class="score"><?= (int) $attempt['score'] ?> <span style="font-size:18px;color:#c7ccda">/ <?= (int) $attempt['max_score'] ?> marks</span></div>
      <p style="color:#d7d9e5">NEET marking: +4 correct · −1 incorrect · 0 unanswered</p>
      <div class="row gap-m mt-m" style="flex-wrap:wrap"><span><?= (int) $attempt['correct'] ?> correct</span><span><?= (int) $attempt['wrong'] ?> incorrect</span><span><?= (int) $attempt['skipped'] ?> unanswered</span></div>
    </section>
    <h2 class="mt-l">Answer review</h2><p class="muted">Correct options and explanations are shown only after submission.</p>
    <?php foreach ($questions as $i => $q): ?>
      <article class="cbt-review-row">
        <div class="between"><b>Question <?= $i+1 ?></b><span class="pill <?= $q['chosen'] === $q['correct_display'] ? 'pill-green' : ($q['chosen'] < 0 ? 'pill-grey' : 'pill-red') ?>"><?= $q['chosen'] === $q['correct_display'] ? 'Correct' : ($q['chosen'] < 0 ? 'Skipped' : 'Incorrect') ?></span></div>
        <p style="font-weight:650;margin:12px 0"><?= e($q['question']) ?></p>
        <?php foreach ($q['options'] as $oi => $opt): ?><div class="cbt-option <?= $oi === $q['correct_display'] ? 'correct' : ($oi === $q['chosen'] ? 'incorrect' : '') ?>"><span class="cbt-letter"><?= 'ABCD'[$oi] ?></span><span><?= e($opt) ?></span></div><?php endforeach; ?>
        <?php if ($q['explanation']): ?><p class="muted mt-m"><b>Explanation:</b> <?= e($q['explanation']) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="between" style="align-items:flex-start;gap:16px;flex-wrap:wrap">
      <div><div class="eyebrow">CBT 2.0 · <?= strtoupper(e($attempt['mode'])) ?></div><h1><?= e($examTitle) ?></h1><p class="muted">Attempt #<?= (int) $attemptId ?> · Answers save automatically to your account.</p></div>
      <div class="cbt-card" style="min-width:150px;padding:14px 18px"><div class="tiny muted">TIME REMAINING</div><div class="cbt-clock" id="cbtClock"><?= $attempt['deadline_at'] ? '...' : 'PRACTICE' ?></div></div>
    </div>
    <nav class="cbt-sections" aria-label="Subject sections">
      <button type="button" class="cbt-section active" data-section="A"><span>⚛ Physics <small>(A)</small></span><small id="sectionCountA"></small></button>
      <button type="button" class="cbt-section" data-section="B"><span>⚗ Chemistry <small>(B)</small></span><small id="sectionCountB"></small></button>
      <button type="button" class="cbt-section" data-section="C"><span>❧ Biology <small>(C)</small></span><small id="sectionCountC"></small></button>
    </nav>
    <div class="cbt-layout mt-m">
      <section>
        <div class="cbt-question">
          <div class="between"><span class="pill pill-grey" id="qLabel">Question 1 / <?= count($questions) ?></span><span class="tiny muted" id="saveState">All changes saved</span></div>
          <h2 id="questionText" style="font-size:clamp(19px,3vw,25px);margin:22px 0"></h2>
          <div id="optionList"></div>
          <div class="between mt-l" style="flex-wrap:wrap;gap:10px">
            <button class="btn btn-ghost" type="button" id="markBtn">☆ Mark for review</button>
            <div class="row gap-s"><button class="btn btn-ghost" type="button" id="prevBtn">← Previous</button><button class="btn btn-primary" type="button" id="nextBtn">Save &amp; next →</button></div>
          </div>
        </div>
      </section>
      <aside class="cbt-card cbt-side">
        <div class="between"><b>Question palette</b><span class="tiny muted" id="answeredCount"></span></div>
        <div class="cbt-palette mt-m" id="palette"></div>
        <div class="cbt-legend mt-m"><span><i class="cbt-dot" style="background:#287b4c"></i>Attempted</span><span><i class="cbt-dot" style="background:#dc2626"></i>Skipped</span><span><i class="cbt-dot" style="background:#d4a63e"></i>Review</span><span><i class="cbt-dot" style="background:#d8d4ce"></i>Not visited</span></div>
        <div class="cbt-summary"><div><strong id="attemptedCount">0</strong><span>Attempted</span></div><div><strong id="skippedCount">0</strong><span>Skipped</span></div><div><strong id="remainingCount">0</strong><span>Remaining</span></div></div>
        <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
        <p class="tiny muted">Your answers are saved on the server as you select them. Reconnecting will restore the last confirmed answers.</p>
        <button class="btn btn-primary btn-block mt-m" type="button" id="submitBtn">Submit examination</button>
        <p class="tiny muted mt-s">Switching tabs may be recorded as an integrity signal. It is not proof of cheating.</p>
      </aside>
    </div>
    <script>
    (() => {
      const attemptId = <?= (int) $attemptId ?>, csrf = <?= json_encode(csrf_token()) ?>;
      const questions = <?= json_encode($questions, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
      const deadline = <?= $attempt['deadline_at'] ? json_encode(strtotime($attempt['deadline_at'])*1000) : 'null' ?>;
      let current = 0, busy = false, activeSection = 'A'; const visited = new Set();
      const $ = id => document.getElementById(id);
      const post = async (action, data={}) => {
        const body = new URLSearchParams({csrf, action, attempt_id:String(attemptId), ...data});
        const r = await fetch(<?= json_encode(url('portal/cbt-api.php')) ?>,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},body});
        const raw = await r.text();
        let j;
        try { j = JSON.parse(raw); }
        catch (_) {
          const type = r.headers.get('content-type') || '';
          const detail = type.includes('text/html') || /^\\s*</.test(raw)
            ? 'The server returned an HTML page instead of CBT data. Your session may have expired, or the CBT service may have an internal error.'
            : 'The CBT server returned an unreadable response.';
          throw new Error(detail + ' (HTTP ' + r.status + ')');
        }
        if (!r.ok) { if (j.redirect) location.href=j.redirect; throw new Error(j.message || j.error || 'Request failed'); }
        return j;
      };
      const answered = q => q.chosen >= 0;
      const sectionOf = q => { const n=(q.subject_name||'').toLowerCase(); return n.includes('phys')?'A':(n.includes('chem')?'B':(n.includes('bio')?'C':'A')); };
      const sectionIndexes = key => questions.map((q,i)=>sectionOf(q)===key?i:-1).filter(i=>i>=0);
      function counts(){const attempted=questions.filter(answered).length, skipped=questions.filter((q,i)=>!answered(q)&&visited.has(i)&&i!==current).length;return {attempted,skipped,remaining:questions.length-attempted-skipped};}
      function draw(){
        const q=questions[current]; $('qLabel').textContent='Question '+(current+1)+' / '+questions.length;
        $('questionText').textContent=q.question;
        document.querySelectorAll('.cbt-section').forEach(b=>b.classList.toggle('active',b.dataset.section===activeSection));
        ['A','B','C'].forEach(k=>{const el=$('sectionCount'+k);if(el){const ids=sectionIndexes(k);el.textContent=ids.filter(i=>answered(questions[i])).length+'/'+ids.length;}});
        $('optionList').innerHTML='';
        q.options.forEach((opt,i)=>{
          const b=document.createElement('button'); b.type='button'; b.className='cbt-option'+(q.chosen===i?' selected':'');
          b.innerHTML='<span class="cbt-letter">'+('ABCD'[i])+'</span><span></span>'; b.querySelector('span:last-child').textContent=opt;
          b.addEventListener('click',()=>choose(i)); $('optionList').appendChild(b);
        });
        $('markBtn').textContent=q.marked?'★ Marked for review':'☆ Mark for review';
        $('prevBtn').disabled=current===0; $('nextBtn').textContent=current===questions.length-1?'Review answers →':'Save & next →';
        const c=counts(); $('answeredCount').textContent=c.attempted+' / '+questions.length+' attempted';
        $('attemptedCount').textContent=c.attempted;$('skippedCount').textContent=c.skipped;$('remainingCount').textContent=c.remaining;
        $('palette').innerHTML='';
        const ids=sectionIndexes(activeSection);
        ids.forEach(i=>{const item=questions[i],b=document.createElement('button');b.textContent=i+1;b.className=(answered(item)?'answered ':(visited.has(i)&&i!==current?'skipped ':''))+(item.marked?'marked ':'')+(i===current?'current':'');b.addEventListener('click',()=>{if(current!==i&&!answered(questions[current]))visited.add(current);current=i;visited.add(i);draw()});$('palette').appendChild(b)});
      }
      async function choose(i){
        if(busy)return; const q=questions[current],old=q.chosen; q.chosen=i; busy=true; $('saveState').textContent='Saving…'; draw();
        try{await post('save_answer',{question_id:String(q.id),choice:String(i)});$('saveState').textContent='Saved securely';}
        catch(e){q.chosen=old;$('saveState').textContent='Not saved — retry your answer';draw();alert('Answer could not be saved. Please check your connection and select it again.');}
        finally{busy=false;draw()}
      }
      $('markBtn').addEventListener('click',async()=>{const q=questions[current];try{const j=await post('mark_review',{question_id:String(q.id)});q.marked=j.marked;draw()}catch(e){alert('Could not update review marker.')}});
      document.querySelectorAll('.cbt-section').forEach(b=>b.addEventListener('click',()=>{if(current>=0&&!answered(questions[current]))visited.add(current);activeSection=b.dataset.section;const ids=sectionIndexes(activeSection);if(ids.length){current=ids[0];visited.add(current)}draw()}));
      $('prevBtn').addEventListener('click',()=>{if(!answered(questions[current]))visited.add(current);current=Math.max(0,current-1);activeSection=sectionOf(questions[current]);draw()});
      $('nextBtn').addEventListener('click',()=>{if(!answered(questions[current]))visited.add(current);current=Math.min(questions.length-1,current+1);visited.add(current);activeSection=sectionOf(questions[current]);draw()});
      async function submit(){if(busy)return;const missing=questions.filter(q=>!answered(q)).length;if(!confirm('Submit this test now? '+missing+' question(s) are unanswered.'))return;busy=true;$('submitBtn').disabled=true;try{await post('submit');location.href=<?= json_encode(url('portal/cbt.php?attempt='.(int)$attemptId)) ?>}catch(e){alert('Submission failed. Please retry; your saved answers remain on the server.');$('submitBtn').disabled=false;busy=false}}
      $('submitBtn').addEventListener('click',submit);
      document.addEventListener('visibilitychange',()=>{if(document.hidden)post('event',{event:'tab_hidden'}).catch(()=>{})});
      window.addEventListener('blur',()=>post('event',{event:'window_blur'}).catch(()=>{}));
      if(deadline){const tick=()=>{const left=Math.max(0,Math.floor((deadline-Date.now())/1000));$('cbtClock').textContent=String(Math.floor(left/3600)).padStart(2,'0')+' hr '+String(Math.floor((left%3600)/60)).padStart(2,'0')+' min '+String(left%60).padStart(2,'0')+' sec';if(left<=0){$('cbtClock').textContent='00:00';submit()} };tick();setInterval(tick,1000)}
      draw();
    })();
    </script>
  <?php endif; ?>
<?php endif; ?>
</div></main>
<script>
document.querySelectorAll('#practiceStart,.start-exam').forEach(form=>form.addEventListener('submit',async ev=>{
 ev.preventDefault();const btn=form.querySelector('button');btn.disabled=true;btn.textContent='Preparing your test…';
 try{
   const r=await fetch(form.getAttribute('action'),{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json'},body:new FormData(form)});
   const raw=await r.text();let j;
   try{j=JSON.parse(raw)}catch(_){
     const type=r.headers.get('content-type')||'';
     const detail=type.includes('text/html')||/^\\s*</.test(raw)
       ?'The server returned an HTML page instead of CBT data. Your session may have expired, or the CBT service may have an internal error.'
       :'The CBT server returned an unreadable response.';
     throw new Error(detail+' (HTTP '+r.status+')');
   }
   if(!r.ok){if(j.redirect){location.href=j.redirect;return}
     throw new Error(j.message||(j.error==='question_bank_too_small'?'Not enough active questions for this exam yet.':(j.error||'Unable to start test')))}
   if(!j.attempt_id)throw new Error('The server did not return an attempt ID. Please retry.');
   location.href=<?= json_encode(url('portal/cbt.php?attempt=')) ?>+j.attempt_id
 }
 catch(e){alert(e.message);btn.disabled=false;btn.textContent='Try again'}
}));
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
