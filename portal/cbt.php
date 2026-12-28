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


/* Cohesive NEET Society exam experience */
.cbt-page{background:radial-gradient(ellipse at 50% 0%,#fff9ed 0%,#fff 56%,#fff7e8 100%);color:#321016;min-height:calc(100vh - 70px)}
.cbt-page .cbt-hero{background:linear-gradient(118deg,#350610 0%,#741226 58%,#3e0711 100%);border:1px solid #d6b15d;border-radius:22px;padding:clamp(22px,4vw,34px);box-shadow:0 14px 34px #5b0c1b20}
.cbt-page .cbt-card{background:#fff;border:1px solid #ead9b9;border-radius:17px;box-shadow:0 5px 18px #5d1a1510;color:#321016}
.cbt-page .cbt-card h3,.cbt-page .cbt-card h2{color:#4b0712}
.cbt-page .cbt-meta{color:#69545a}
.cbt-page .cbt-exam{transition:transform .16s ease,box-shadow .16s ease}
.cbt-page .cbt-exam:hover{transform:translateY(-2px);box-shadow:0 9px 24px #5d1a1518}
.cbt-page .cbt-result{background:linear-gradient(125deg,#390710,#781327 62%,#430811);border:1px solid #d8b15c;box-shadow:0 12px 28px #5d10201c}
.cbt-page .cbt-result .score{color:#ffe6a5}
.cbt-page .cbt-review-row{border-color:#ead9b9;box-shadow:0 4px 14px #5d1a150a}
.cbt-page .cbt-question{background:#fff;border-color:#ead9b9;box-shadow:0 8px 28px #5d1a1510}
.cbt-page .cbt-side{position:sticky;top:14px}
.cbt-page .cbt-tools{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin:0 0 12px;color:#59434b;font-size:13px}
.cbt-page .cbt-tools button{min-width:42px;min-height:40px;border:1px solid #d6bd84;border-radius:10px;background:#fff;color:#57101c;font-weight:800;padding:7px 12px;cursor:pointer}
.cbt-page .cbt-tools button[aria-pressed=true]{background:#4b0712;color:#fff4d8;border-color:#d6b15d}
.cbt-page .cbt-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:24px}
.cbt-page .cbt-palette button{min-width:38px;min-height:40px;cursor:pointer;transition:transform .12s ease,outline .12s ease}
.cbt-page .cbt-palette button:hover{transform:translateY(-1px)}
.cbt-page .cbt-palette button.not-visited{background:#f0eeea;border-color:#d5d0c8;color:#4a4240}
.cbt-page .cbt-palette button.skipped{background:#c92835;border-color:#a91523;color:#fff}
.cbt-page .cbt-palette button.marked{background:#f0d58a;border-color:#bf8b25;color:#4b0712;box-shadow:inset 0 -3px #b17c18}
.cbt-page .cbt-palette button.answered-marked{background:#287b4c;border-color:#1d633a;color:#fff;box-shadow:inset 0 -4px #e8bd58}
.cbt-page .cbt-palette button.answered{background:#287b4c;border-color:#1d633a;color:#fff}
.cbt-page .cbt-palette button.current{outline:3px solid #d2a43e;outline-offset:2px;z-index:1}
.cbt-page .cbt-legend{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px 12px;font-size:12px;color:#4f3d42}
.cbt-page .cbt-legend span{display:flex;align-items:center}
.cbt-page .cbt-dot{width:11px;height:11px;flex:0 0 11px;border-radius:3px}
.cbt-page .cbt-summary{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.cbt-page .cbt-summary div{background:#fff9ee;border:1px solid #ead9b9;border-radius:10px;padding:10px 6px}
.cbt-page .cbt-summary strong{font-size:21px;color:#4b0712}
.cbt-page .cbt-summary span{font-size:11px;color:#634d53}
.cbt-page button:focus-visible,.cbt-page a:focus-visible,.cbt-page select:focus-visible{outline:3px solid #b78321!important;outline-offset:3px!important}
.cbt-page .cbt-option{min-height:54px}
.cbt-page .cbt-option.selected{border:2px solid #86152a;background:#fff2ef!important;box-shadow:inset 4px 0 #86152a}
.cbt-page .cbt-clock{font-size:clamp(18px,2vw,23px);white-space:nowrap}
.cbt-page.cbt-high-contrast{background:#fff;color:#1b0a0e}
.cbt-page.cbt-high-contrast .cbt-question,.cbt-page.cbt-high-contrast .cbt-side,.cbt-page.cbt-high-contrast .cbt-card{border:2px solid #4b0712;box-shadow:none}
.cbt-page.cbt-high-contrast #questionText,.cbt-page.cbt-high-contrast .cbt-question,.cbt-page.cbt-high-contrast .cbt-side{color:#16070a!important}
@media(max-width:760px){.cbt-page .cbt-side{position:static}.cbt-page .cbt-layout{grid-template-columns:1fr}.cbt-page .cbt-palette{grid-template-columns:repeat(6,minmax(0,1fr))}.cbt-page .cbt-tools{justify-content:flex-start}.cbt-page .cbt-actions{align-items:stretch}.cbt-page .cbt-actions>button,.cbt-page .cbt-actions .row,.cbt-page .cbt-actions .row button{flex:1}.cbt-page .cbt-legend{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:420px){.cbt-page .cbt-palette{grid-template-columns:repeat(5,minmax(0,1fr))}.cbt-page .cbt-clock{font-size:17px}.cbt-page .cbt-summary strong{font-size:18px}}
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
    <div class="cbt-tools" role="toolbar" aria-label="Question display controls">
      <span>Display size</span><button type="button" id="fontDown" aria-label="Decrease question text size">A−</button><button type="button" id="fontUp" aria-label="Increase question text size">A+</button><button type="button" id="contrastBtn" aria-pressed="false">High contrast</button>
    </div>
    <div class="cbt-layout mt-m">
      <section>
        <div class="cbt-question">
          <div class="between"><span class="pill pill-grey" id="qLabel">Question 1 / <?= count($questions) ?></span><span class="tiny muted" id="saveState">All changes saved</span></div>
          <h2 id="questionText" style="font-size:clamp(19px,3vw,25px);margin:22px 0"></h2>
          <div id="optionList"></div>
          <div class="between mt-l" style="flex-wrap:wrap;gap:10px">
            <div class="cbt-actions">
              <div class="row gap-s" style="flex-wrap:wrap"><button class="btn btn-ghost" type="button" id="clearBtn">Clear response</button><button class="btn btn-ghost" type="button" id="markBtn">Mark for Review &amp; Next</button></div>
              <div class="row gap-s"><button class="btn btn-ghost" type="button" id="prevBtn">← Previous</button><button class="btn btn-primary" type="button" id="nextBtn">Save &amp; Next →</button></div>
            </div>
          </div>
        </div>
      </section>
      <aside class="cbt-card cbt-side">
        <div class="between"><b>Question palette</b><span class="tiny muted" id="answeredCount"></span></div>
        <div class="cbt-palette mt-m" id="palette"></div>
        <div class="cbt-legend mt-m" aria-label="Question status legend">
          <span><i class="cbt-dot" style="background:#287b4c"></i>Answered</span>
          <span><i class="cbt-dot" style="background:#c92835"></i>Not answered</span>
          <span><i class="cbt-dot" style="background:#f0d58a"></i>Marked for review</span>
          <span><i class="cbt-dot" style="background:#287b4c;border:2px solid #d2a43e"></i>Answered &amp; marked</span>
          <span><i class="cbt-dot" style="background:#d8d4ce"></i>Not visited</span>
        </div>
        <div class="cbt-summary">
          <div><strong id="attemptedCount">0</strong><span>Attempted</span></div>
          <div><strong id="skippedCount">0</strong><span>Not answered</span></div>
          <div><strong id="notVisitedCount">0</strong><span>Not visited</span></div>
          <div><strong id="markedCount">0</strong><span>For review</span></div>
        </div>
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
      let current = 0, busy = false, submitting = false, activeSection = 'A', fontSize = 24, autoSubmitStarted = false;
      const $ = id => document.getElementById(id);
      const post = async (action, data={}) => {
        const body = new URLSearchParams({csrf, action, attempt_id:String(attemptId), ...data});
        const r = await fetch(<?= json_encode(url('portal/cbt-api.php')) ?>,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},body});
        const raw = await r.text(); let j;
        try { j = JSON.parse(raw); }
        catch (_) {
          const type = r.headers.get('content-type') || '';
          const detail = type.includes('text/html') || /^\s*</.test(raw)
            ? 'The server returned an HTML page instead of CBT data. Your session may have expired, or the CBT service may have an internal error.'
            : 'The CBT server returned an unreadable response.';
          throw new Error(detail + ' (HTTP ' + r.status + ')');
        }
        if (!r.ok) {
          if (j.redirect) location.href=j.redirect;
          throw new Error(j.message || j.error || 'Request failed');
        }
        return j;
      };
      const answered = q => Number(q.chosen) >= 0;
      const sectionOf = q => {
        const n=(q.subject_name||'').toLowerCase();
        return n.includes('phys')?'A':(n.includes('chem')?'B':(n.includes('bio')?'C':'A'));
      };
      const sectionIndexes = key => questions.map((q,i)=>sectionOf(q)===key?i:-1).filter(i=>i>=0);
      const stateOf = q => answered(q) ? (q.marked ? 'answered-marked' : 'answered') : (q.marked ? 'marked' : (q.visited ? 'skipped' : 'not-visited'));
      function counts() {
        return {
          attempted:questions.filter(answered).length,
          skipped:questions.filter(q=>!answered(q)&&q.visited&&!q.marked).length,
          notVisited:questions.filter(q=>!q.visited).length,
          marked:questions.filter(q=>q.marked).length
        };
      }
      function draw() {
        const q=questions[current];
        if (!q) return;
        $('qLabel').textContent='Question '+(current+1)+' / '+questions.length;
        $('questionText').textContent=q.question;
        $('questionText').style.fontSize=fontSize+'px';
        document.querySelectorAll('.cbt-section').forEach(b=>{
          const ids=sectionIndexes(b.dataset.section);
          b.hidden=ids.length===0;
          b.classList.toggle('active',b.dataset.section===activeSection);
          const count=$('sectionCount'+b.dataset.section);
          if(count) count.textContent=ids.filter(i=>answered(questions[i])).length+'/'+ids.length;
        });
        $('optionList').innerHTML='';
        q.options.forEach((opt,i)=>{
          const b=document.createElement('button'); b.type='button';
          b.className='cbt-option'+(q.chosen===i?' selected':'');
          b.setAttribute('aria-pressed',q.chosen===i?'true':'false');
          b.setAttribute('aria-label','Option '+('ABCD'[i])+': '+opt);
          const letter=document.createElement('span'); letter.className='cbt-letter'; letter.textContent='ABCD'[i];
          const label=document.createElement('span'); label.textContent=opt;
          b.appendChild(letter); b.appendChild(label);
          b.addEventListener('click',()=>choose(i)); $('optionList').appendChild(b);
        });
        $('markBtn').textContent=q.marked?'Unmark & Next':'Mark for Review & Next';
        $('clearBtn').disabled=!answered(q);
        $('prevBtn').disabled=current===0;
        $('nextBtn').textContent=current===questions.length-1?'Review answers →':'Save & Next →';
        const c=counts();
        $('answeredCount').textContent=c.attempted+' / '+questions.length+' attempted';
        $('attemptedCount').textContent=c.attempted;
        $('skippedCount').textContent=c.skipped;
        $('notVisitedCount').textContent=c.notVisited;
        $('markedCount').textContent=c.marked;
        $('palette').innerHTML='';
        const ids=sectionIndexes(activeSection);
        ids.forEach(i=>{
          const item=questions[i],b=document.createElement('button'),state=stateOf(item);
          b.type='button'; b.textContent=i+1; b.className=state+(i===current?' current':'');
          b.title='Question '+(i+1)+': '+({answered:'Answered',skipped:'Not answered',marked:'Marked for review','answered-marked':'Answered and marked for review','not-visited':'Not visited'}[state]);
          b.setAttribute('aria-label',b.title);
          if(i===current)b.setAttribute('aria-current','step');
          b.addEventListener('click',()=>openQuestion(i));
          $('palette').appendChild(b);
        });
      }
      async function openQuestion(index) {
        if(index<0||index>=questions.length) return;
        current=index; activeSection=sectionOf(questions[index]); draw();
        const q=questions[index];
        if(!q.visited) {
          $('saveState').textContent='Saving question visit…';
          try {
            await post('visit_question',{question_id:String(q.id)});
            q.visited=1; $('saveState').textContent='Saved on server';
          } catch(e) {
            $('saveState').textContent='Visit not synced — check connection';
          }
          draw();
        }
      }
      async function choose(i) {
        if(busy||submitting)return;
        const q=questions[current],old=q.chosen;
        q.chosen=i; q.visited=1; busy=true; $('saveState').textContent='Saving answer…'; draw();
        try {
          await post('save_answer',{question_id:String(q.id),choice:String(i)});
          $('saveState').textContent='Answer saved securely';
        } catch(e) {
          q.chosen=old; $('saveState').textContent='Answer not saved — retry';
          draw(); alert('Answer could not be saved. Please check your connection and select it again.');
        } finally { busy=false; draw(); }
      }
      async function clearResponse() {
        if(busy||submitting)return;
        const q=questions[current]; if(!answered(q))return;
        const old=q.chosen; q.chosen=-1; q.visited=1; busy=true;
        $('saveState').textContent='Clearing response…'; draw();
        try {
          await post('clear_answer',{question_id:String(q.id)});
          $('saveState').textContent='Response cleared';
        } catch(e) {
          q.chosen=old; $('saveState').textContent='Could not clear — retry';
          alert('Your response could not be cleared. Please retry.');
        } finally { busy=false; draw(); }
      }
      async function markAndNext() {
        if(busy||submitting)return;
        const q=questions[current]; busy=true; $('saveState').textContent='Updating review status…';
        try {
          const j=await post('mark_review',{question_id:String(q.id)});
          q.marked=Number(j.marked); q.visited=1;
          $('saveState').textContent=q.marked?'Marked for review':'Review mark removed';
          const next=current<questions.length-1?current+1:current;
          busy=false; await openQuestion(next);
        } catch(e) {
          $('saveState').textContent='Review status not saved';
          alert('Could not update the review marker. Please retry.');
        } finally { busy=false; draw(); }
      }
      async function submit(automatic=false) {
        if(submitting)return;
        if(busy) {
          if(automatic) setTimeout(()=>submit(true),750);
          return;
        }
        const missing=questions.filter(q=>!answered(q)).length;
        if(!automatic&&!confirm('Submit this test now? '+missing+' question(s) are unanswered.'))return;
        submitting=true; $('submitBtn').disabled=true;
        if(automatic) $('saveState').textContent='Time expired — submitting examination…';
        try {
          await post('submit');
          location.href=<?= json_encode(url('portal/cbt.php?attempt='.(int)$attemptId)) ?>;
        } catch(e) {
          submitting=false; $('submitBtn').disabled=false;
          $('saveState').textContent=automatic?'Auto-submit could not connect. Retrying…':'Submission failed — please retry';
          if(automatic) setTimeout(()=>submit(true),2000);
          else alert('Submission failed. Your saved answers remain on the server. Please retry.');
        }
      }
      $('clearBtn').addEventListener('click',clearResponse);
      $('markBtn').addEventListener('click',markAndNext);
      $('prevBtn').addEventListener('click',()=>openQuestion(current-1));
      $('nextBtn').addEventListener('click',()=>openQuestion(Math.min(questions.length-1,current+1)));
      $('submitBtn').addEventListener('click',()=>submit(false));
      document.querySelectorAll('.cbt-section').forEach(b=>b.addEventListener('click',()=>{
        const ids=sectionIndexes(b.dataset.section);
        if(ids.length)openQuestion(ids[0]);
      }));
      $('fontDown').addEventListener('click',()=>{fontSize=Math.max(18,fontSize-2);draw()});
      $('fontUp').addEventListener('click',()=>{fontSize=Math.min(34,fontSize+2);draw()});
      $('contrastBtn').addEventListener('click',()=>{
        const on=document.querySelector('.cbt-page').classList.toggle('cbt-high-contrast');
        $('contrastBtn').setAttribute('aria-pressed',on?'true':'false');
      });
      document.addEventListener('visibilitychange',()=>{if(document.hidden)post('event',{event:'tab_hidden'}).catch(()=>{})});
      window.addEventListener('blur',()=>post('event',{event:'window_blur'}).catch(()=>{}));
      if(deadline) {
        const tick=()=>{
          const left=Math.max(0,Math.floor((deadline-Date.now())/1000));
          $('cbtClock').textContent=String(Math.floor(left/3600)).padStart(2,'0')+' hr '+String(Math.floor((left%3600)/60)).padStart(2,'0')+' min '+String(left%60).padStart(2,'0')+' sec';
          if(left<=0&&!autoSubmitStarted) {
            autoSubmitStarted=true;
            submit(true);
          }
        };
        tick(); setInterval(tick,1000);
      }
      draw();
      openQuestion(0);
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
