<?php
/**
 * The practice quiz. Loads one chapter's active MCQs, stores the question-id order
 * and the running answers in the session, then posts to api.php?do=submit-attempt.
 * ?review=1 shows the answer key for the last attempt instead of a fresh run.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'practice';

$cid = (int) ($_GET['chapter'] ?? 0);
$C = chapter_detail($cid);
if (!$C) { redirect('portal/practice.php'); }

start_session();
$key = 'quiz_' . $U['id'] . '_' . $cid;

/* ---------- review mode ---------- */
if (!empty($_GET['review'])) {
    $att = q_one('SELECT * FROM practice_attempts WHERE user_id = ? AND chapter_id = ? ORDER BY created_at DESC LIMIT 1', [$U['id'], $cid]);
    if (!$att) { redirect('portal/quiz.php?chapter=' . $cid); }
    $rows = q_all(
        'SELECT q.*, a.chosen, a.correct FROM practice_answers a
         JOIN questions q ON q.id = a.question_id
         WHERE a.attempt_id = ? ORDER BY a.id', [$att['id']]
    );
    $PAGE_TITLE = 'Review · ' . $C['name'];
    require __DIR__ . '/../partials/head.php';
    require __DIR__ . '/../partials/header.php';
    ?>
    <main class="page" style="padding-top:20px"><div class="wrap quiz-wrap">
      <a class="back-link" href="<?= e(url('portal/practice.php')) ?>"><?= icon('back', 18) ?> All practice sets</a>
      <div class="score-hero mt-m">
        <div class="eyebrow" style="color:#e9c98f">Answer review</div>
        <div class="big"><?= (int) $att['score_pct'] ?>%</div>
        <div style="font-size:16px;font-weight:600"><?= e($C['name']) ?> · <?= e($C['code']) ?></div>
        <div class="result-grid">
          <div class="rg"><b><?= (int) $att['correct'] ?></b><span>correct</span></div>
          <div class="rg"><b><?= (int) $att['wrong'] ?></b><span>wrong</span></div>
          <div class="rg"><b><?= (int) $att['skipped'] ?></b><span>skipped</span></div>
          <div class="rg"><b><?= gmdate('i:m', max(0, (int) $att['duration_secs'])) ?></b><span>minutes</span></div>
        </div>
      </div>
      <p class="muted mt-m">Read every explanation below — the mistakes you understand today are the marks you keep in the exam.</p>
      <?php foreach ($rows as $i => $r):
        $opts = [$r['option_a'], $r['option_b'], $r['option_c'], $r['option_d']]; ?>
        <div class="q-card mt-m">
          <div class="q-num">
            <span class="chip">Q<?= $i + 1 ?></span>
            <span class="pill <?= (int) $r['correct'] ? 'pill-green' : (($r['chosen'] === null || $r['chosen'] === '') ? 'pill-grey' : 'pill-red') ?>">
              <?= (int) $r['correct'] ? 'Correct' : (($r['chosen'] === null || $r['chosen'] === '') ? 'Skipped' : 'Wrong') ?>
            </span>
            <?php if ($r['pyq_year']): ?><span class="pill pill-grey"><?= e($r['pyq_year']) ?></span><?php endif; ?>
          </div>
          <div class="q-text"><?= e($r['question']) ?></div>
          <div class="opts">
            <?php foreach ($opts as $oi => $otxt):
              $cls = '';
              if ($oi === (int) $r['correct_option']) $cls = 'right';
              elseif ((int) $r['chosen'] === $oi) $cls = 'wrong';
              ?>
              <div class="opt <?= $cls ?>"><span class="k"><?= 'ABCD'[$oi] ?></span><span><?= e($otxt) ?></span></div>
            <?php endforeach; ?>
          </div>
          <?php if ($r['explanation']): ?>
            <div class="review"><b><?= icon('bulb', 15) ?> Why:</b> <?= e($r['explanation']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <div class="row mt-l">
        <a class="btn btn-primary" href="<?= e(url('portal/quiz.php?chapter=' . $cid)) ?>"><?= icon('edit', 18) ?> Take the set again</a>
        <a class="btn btn-ghost" href="<?= e(url('portal/subject.php?slug=' . $C['subject_slug'])) ?>">Back to roadmap</a>
      </div>
    </div></main>
    <?php require __DIR__ . '/../partials/footer.php'; exit;
}

/* ---------- fresh attempt ---------- */
$ids = array_map('intval', array_column(q_all('SELECT id FROM questions WHERE chapter_id = ? AND is_active = 1', [$cid]), 'id'));
if (!$ids) {
    $PAGE_TITLE = 'No questions yet';
    require __DIR__ . '/../partials/head.php';
    require __DIR__ . '/../partials/header.php';
    echo '<main class="page"><div class="narrow"><div class="empty"><h3>No question set for ' . e($C['name']) . ' yet</h3>'
       . '<p class="muted">This chapter has no MCQs in the bank. The admin panel can add them, or paste a link to an external set.</p>'
       . '<a class="btn btn-ghost mt-m" href="' . e(url('portal/practice.php')) . '">Back to practice</a></div></div></main>';
    require __DIR__ . '/../partials/footer.php';
    exit;
}
if (empty($_SESSION[$key]['ids']) || $_SESSION[$key]['ids'] !== $ids) {
    $_SESSION[$key] = ['ids' => $ids, 'answers' => [], 'start' => time()];
}
$qs = q_all('SELECT * FROM questions WHERE id IN (' . implode(',', $ids) . ')');
$byId = [];
foreach ($qs as $q) { $byId[(int) $q['id']] = $q; }
$order = $_SESSION[$key]['ids'];
$answers = $_SESSION[$key]['answers'];

$PAGE_TITLE = 'Practice · ' . $C['name'];
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:18px">
  <div class="wrap quiz-wrap">
    <div class="between">
      <div>
        <a class="back-link" href="<?= e(url('portal/practice.php')) ?>"><?= icon('back', 18) ?> Practice</a>
        <h1 style="font-size:clamp(24px,5vw,36px);margin-top:8px"><?= e($C['name']) ?></h1>
        <div class="tiny muted"><?= e($C['subject_name']) ?> · <?= e($C['code']) ?> · NEET marking: +4 / −1</div>
      </div>
      <span class="pill pill-free" style="background:var(--ink);color:var(--amber)">FREE SET</span>
    </div>

    <div class="quiz-top">
      <div class="quiz-meta">
        <span id="qpos">1 / <?= count($order) ?></span>
        <span>Answered: <b id="qcount"><?= count($answers) ?></b>/<?= count($order) ?></span>
      </div>
      <div class="bar" style="--c:var(--wine);margin:8px 0 0"><i id="qbar" style="width:<?= 100 / max(1, count($order)) ?>%"></i></div>
    </div>

    <form id="quiz" data-total="<?= count($order) ?>" data-chapter="<?= $cid ?>" data-csrf="<?= e(csrf_token()) ?>"
          data-answers="<?= e(json_encode($answers)) ?>" data-ids="<?= e(json_encode($order)) ?>" data-start="0">
      <?php foreach ($order as $i => $qid): $q = $byId[$qid] ?? null; if (!$q) { continue; }
        $opts = [$q['option_a'], $q['option_b'], $q['option_c'], $q['option_d']]; ?>
        <div class="q-item <?= $i === 0 ? '' : 'hide' ?>">
          <div class="q-card">
            <div class="q-num">
              <span class="chip">Question <?= $i + 1 ?></span>
              <?php if (!empty($q['pyq_year'])): ?><span class="pill pill-grey"><?= e($q['pyq_year']) ?></span><?php endif; ?>
              <span class="pill pill-grey"><?= e(ucfirst((string) $q['difficulty'])) ?></span>
            </div>
            <div class="q-text"><?= e($q['question']) ?></div>
            <div class="opts">
              <?php foreach ($opts as $oi => $otxt): ?>
                <button type="button" class="opt <?= ($answers[$i] ?? null) === $oi ? 'sel' : '' ?>" data-i="<?= $oi ?>">
                  <span class="k"><?= 'ABCD'[$oi] ?></span><span><?= e($otxt) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </form>

    <div class="qgrid">
      <?php foreach ($order as $i => $qid): ?>
        <button data-jump="<?= $i ?>"><?= $i + 1 ?></button>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="quiz-foot">
    <div class="wrap row between" style="gap:12px">
      <button class="btn btn-ghost" id="prevBtn"><?= icon('back', 17) ?> Previous</button>
      <div class="row gap-s" style="flex:1;justify-content:flex-end">
        <button class="btn btn-ghost" id="nextBtn">Save &amp; next <?= icon('arrow', 17) ?></button>
        <button class="btn btn-primary hide" id="submitQuiz"><?= icon('check', 17) ?> Submit — see score</button>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
