<?php
/** Chapter list with question counts + best scores. Filters by subject / status. */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'practice';

$subjects = get_subjects();
$fSubject = (string) ($_GET['subject'] ?? '');
$fStatus = (string) ($_GET['status'] ?? '');

$sql = 'SELECT c.*, s.name AS subject_name, s.slug AS subject_slug, s.color AS subject_color
        FROM chapters c JOIN subjects s ON s.id = c.subject_id WHERE 1=1';
$pr = [];
if ($fSubject) { $sql .= ' AND s.slug = ?'; $pr[] = $fSubject; }
$rows = q_all($sql . ' ORDER BY s.sort_order, c.sort_order', $pr);
$map = progress_map((int) $U['id']);
$qCount = [];
foreach (q_all('SELECT chapter_id, COUNT(*) n FROM questions WHERE is_active = 1 GROUP BY chapter_id') as $r) {
    $qCount[(int) $r['chapter_id']] = (int) $r['n'];
}

$out = [];
foreach ($rows as $c) {
    $p = $map[(int) $c['id']] ?? null;
    $status = $p['status'] ?? 'not_started';
    $has = ($qCount[(int) $c['id']] ?? 0) > 0;
    $best = $p ? (int) $p['best_score_pct'] : 0;
    if ($fStatus === 'todo' && ($status === 'done' && $best >= 70)) continue;
    if ($fStatus === 'weak' && !($best > 0 && $best < 70)) continue;
    if ($fStatus === 'done' && $status !== 'done') continue;
    if ($fStatus === 'nq' && $has) continue;
    $out[] = ['c' => $c, 'p' => $p, 'has' => $has, 'best' => $best, 'n' => $qCount[(int) $c['id']] ?? 0];
}

$totals = [
    'sets' => count($qCount),
    'qs' => array_sum($qCount),
    'attempted' => (int) q_val('SELECT COUNT(DISTINCT chapter_id) FROM practice_attempts WHERE user_id = ?', [$U['id']], 0),
    'strong' => (int) q_val('SELECT COUNT(DISTINCT chapter_id) FROM practice_attempts WHERE user_id = ? AND score_pct >= 80', [$U['id']], 0),
];

$PAGE_TITLE = 'Practice';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px">
  <div class="wrap">
    <h1 style="font-size:clamp(30px,6.4vw,50px)">PYQ practice</h1>
    <p class="lead muted mt-s" style="max-width:60ch">
      Chapter-wise sets, scored on the NEET scheme (+4 / −1). Under the old rules practice was locked behind a plan —
      here every set is open from day one.
    </p>

    <div class="panel mt-m"><div class="eyebrow">Updated syllabus</div><p class="muted">The chapter list below reflects question sets currently stored in the database. Browse the new NEET curriculum map for the updated chapter structure; new syllabus chapters will appear in practice after a separately tested content migration.</p><a class="mini-link" href="<?= e(url('portal/curriculum.php')) ?>">Browse updated chapter map <?= icon('arrow', 15) ?></a></div>

    <div class="dash-grid">
      <div class="kpi"><div class="k-top"><span class="eyebrow">Sets available</span><?= icon('target', 20) ?></div>
        <div class="k-val"><?= $totals['sets'] ?></div><div class="k-sub">across <?= count($subjects) ?> subjects</div></div>
      <div class="kpi"><div class="k-top"><span class="eyebrow">Questions</span><?= icon('layers', 20) ?></div>
        <div class="k-val"><?= $totals['qs'] ?></div><div class="k-sub">NEET-pattern MCQs with explanations</div></div>
      <div class="kpi"><div class="k-top"><span class="eyebrow">You are strong in</span><?= icon('flame', 20) ?></div>
        <div class="k-val"><?= $totals['strong'] ?></div>
        <div class="k-sub">chapters at 80%+ · <?= $totals['attempted'] ?> chapters attempted</div></div>
    </div>

    <div class="tabs">
      <a class="<?= $fStatus === '' ? 'on' : '' ?>" href="?">All chapters</a>
      <a class="<?= $fStatus === 'todo' ? 'on' : '' ?>" href="?status=todo">Needs practice</a>
      <a class="<?= $fStatus === 'weak' ? 'on' : '' ?>" href="?status=weak">Weak (&lt;70%)</a>
      <a class="<?= $fStatus === 'done' ? 'on' : '' ?>" href="?status=done">Completed</a>
      <a class="<?= $fStatus === 'nq' ? 'on' : '' ?>" href="?status=nq">No set yet</a>
    </div>
    <div class="tabs" style="margin-top:-10px">
      <a class="<?= $fSubject === '' ? 'on' : '' ?>" href="<?= e(url('portal/practice.php')) ?><?= $fStatus ? '?status=' . $fStatus : '' ?>">All subjects</a>
      <?php foreach ($subjects as $s): ?>
        <a class="<?= $fSubject === $s['slug'] ? 'on' : '' ?>"
           href="?subject=<?= e($s['slug']) ?><?= $fStatus ? '&status=' . $fStatus : '' ?>"><?= e($s['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="list-tight mt-m">
      <?php foreach ($out as $r): $c = $r['c']; $p = $r['p']; ?>
        <div class="panel" style="margin:0;padding:16px 18px;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
          <span class="pill" style="background:<?= e($c['subject_color']) ?>18;color:<?= e(accent_text($c['subject_color'])) ?>><?= e($c['subject_name']) ?></span>
          <div style="flex:1;min-width:180px">
            <b><?= e($c['name']) ?></b>
            <div class="tiny muted"><?= e($c['code']) ?> · <?= $r['n'] ?> questions
              <?php if ($r['best']): ?> · best <?= $r['best'] ?>% · <?= (int) $p['attempts'] ?> attempt<?= $p['attempts'] == 1 ? '' : 's' ?><?php endif; ?>
            </div>
          </div>
          <?php if ($r['n']): ?>
            <a class="btn <?= $r['best'] >= 70 ? 'btn-ghost' : 'btn-gold' ?> btn-sm" href="<?= e(url('portal/quiz.php?chapter=' . $c['id'])) ?>">
              <?= $r['best'] ? icon('edit', 15) . ' Retake' : icon('play', 15) . ' Start' ?>
            </a>
          <?php else: ?>
            <span class="pill pill-grey">NO SET</span>
          <?php endif; ?>
          <button class="mini-link" data-open-chapter="<?= (int) $c['id'] ?>">Chapter →</button>
        </div>
      <?php endforeach; ?>
      <?php if (!$out): ?><div class="empty">No chapters match this filter.</div><?php endif; ?>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
