<?php
/** Progress analytics: syllabus coverage, accuracy, streak, weak chapters, activity. */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'dashboard';

$map = progress_map((int) $U['id']);
$subjects = get_subjects();
$rows = [];
$td = $tt = 0;
foreach ($subjects as $s) {
    $sp = subject_progress((int) $s['id'], $map);
    $rows[$s['slug']] = $sp + ['s' => $s];
    $td += $sp['done']; $tt += $sp['total'];
}
$pct = $tt ? (int) round($td / $tt * 100) : 0;
$mastery = $tt ? (int) round(array_sum(array_map(fn($r) => $r['mastery'] * $r['total'], $rows)) / $tt) : 0;
$acc = accuracy_by_subject((int) $U['id']);
$weak = weak_chapters((int) $U['id'], 6);
$streak = study_streak((int) $U['id']);
$mins = total_minutes((int) $U['id']);
$att = q_one('SELECT COUNT(*) n, AVG(score_pct) avg, SUM(correct) c, SUM(total) t FROM practice_attempts WHERE user_id = ?', [$U['id']]);
$overallAcc = ($att && (int) $att['t']) ? (int) round($att['c'] / $att['t'] * 100) : 0;

/* last 14 days activity strip */
$days = [];
for ($i = 13; $i >= 0; $i--) { $days[] = date('Y-m-d', strtotime("-$i day")); }
$active = [];
foreach (q_all('SELECT DISTINCT day FROM study_log WHERE user_id = ? AND day >= ?', [$U['id'], $days[0]]) as $r) {
    $active[$r['day']] = true;
}
$perDay = [];
foreach (q_all('SELECT day, SUM(minutes) m FROM study_log WHERE user_id = ? AND day >= ? GROUP BY day', [$U['id'], $days[0]]) as $r) {
    $perDay[$r['day']] = (int) $r['m'];
}
$recent = q_all(
    "SELECT c.id, c.name, c.code, s.name subject_name, s.slug subject_slug, p.done_at
     FROM chapter_progress p JOIN chapters c ON c.id = p.chapter_id JOIN subjects s ON s.id = c.subject_id
     WHERE p.user_id = ? AND p.status = 'done' ORDER BY p.done_at DESC LIMIT 6", [$U['id']]
);
$colors = [];
foreach ($subjects as $s) { $colors[$s['slug']] = $s['color']; }

$PAGE_TITLE = 'My progress';
$BODY_CLASS = 'lx';
$EXTRA_HEAD = '<link rel="stylesheet" href="' . e(url('assets/css/liquid-glass.css')) . '?v=1">';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px">
  <div class="wrap">
    <section class="dashboard-hero glass-panel lx-glass lx-raise">
      <div><div class="eyebrow">Quick start · NEET <?= e($U['target_year']) ?></div><h2>Ready for your next Physics session?</h2><p>Pick up from the first chapter or explore the complete Physics learning path.</p></div>
      <a class="btn btn-gold" href="<?= e(url('portal/subject.php?slug=physics')) ?>">Start Physics <?= icon('arrow', 17) ?></a>
    </section>

    <div class="between">
      <div>
        <div class="greet">Progress report</div>
        <h1 style="font-size:clamp(30px,6vw,48px)"><?= e($U['name']) ?></h1>
        <p class="muted mt-s">NEET <?= e($U['target_year']) ?> · <?= e($U['class'] ?: 'Aspirant') ?><?= $U['city'] ? ' · ' . e($U['city']) : '' ?></p>
      </div>
      <div class="ring" style="--p:<?= $pct ?>;--c:var(--wine);width:112px;height:112px"><div style="width:88px;height:88px;font-size:24px"><?= $pct ?>%</div></div>
    </div>

    <div class="panel dashboard-glass lx-glass mt-m"><div class="eyebrow">Curriculum update</div><p class="muted">The 2027 syllabus map is available separately. This progress report still reflects chapter records currently stored in the legacy progress database; no student history has been remapped or reset.</p><a class="mini-link" href="<?= e(url('portal/curriculum.php')) ?>">Open updated curriculum <?= icon('arrow', 15) ?></a></div>

    <div class="dash-grid">
      <div class="kpi lx-glass lx-raise">
        <div class="k-top"><span class="eyebrow">Chapters cleared</span><?= icon('checkc', 20) ?></div>
        <div class="k-val"><?= $td ?><span class="muted" style="font-size:20px">/<?= $tt ?></span></div>
        <div class="k-sub">Syllabus finished · mastery score <?= $mastery ?>%</div>
      </div>
      <div class="kpi">
        <div class="k-top"><span class="eyebrow">Practice accuracy</span><?= icon('target', 20) ?></div>
        <div class="k-val"><?= $overallAcc ?>%</div>
        <div class="k-sub"><?= (int) ($att['n'] ?? 0) ?> sets · <?= (int) ($att['c'] ?? 0) ?> correct answers</div>
      </div>
      <div class="kpi">
        <div class="k-top"><span class="eyebrow">Consistency</span><?= icon('flame', 20) ?></div>
        <div class="k-val"><?= $streak ?><span style="font-size:18px" class="muted"> days</span></div>
        <div class="k-sub"><?= fmt_minutes($mins) ?> logged in the dashboard</div>
      </div>
    </div>

    <div class="panel dashboard-glass lx-glass">
      <div class="panel-head"><h3>Syllabus coverage by subject</h3><span class="tiny muted">bar = chapters done</span></div>
      <div class="split-bar">
        <?php foreach ($rows as $slug => $r): $w = $tt ? $r['total'] / $tt * 100 : 0; ?>
          <i style="width:<?= round($w, 2) ?>%;background:<?= e($r['s']['color']) ?>" title="<?= e($r['s']['name']) ?>: <?= $r['done'] ?>/<?= $r['total'] ?>"><?= $r['total'] >= 14 ? e(mb_substr($r['s']['name'], 0, 3)) : '' ?></i>
        <?php endforeach; ?>
      </div>
      <div class="mt-m">
        <?php foreach ($rows as $slug => $r): ?>
          <div class="acc-row">
            <span style="width:11px;height:11px;border-radius:4px;background:<?= e($r['s']['color']) ?>"></span>
            <a class="nm" href="<?= e(url('portal/subject.php?slug=' . $slug)) ?>"><?= e($r['s']['name']) ?>
              <span class="tiny muted"> · <?= $r['done'] ?>/<?= $r['total'] ?> chapters</span></a>
            <div class="mini-bar" style="--c:<?= e($r['s']['color']) ?>"><i style="width:<?= $r['pct'] ?>%"></i></div>
            <b style="min-width:44px;text-align:right"><?= $r['pct'] ?>%</b>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="panel dashboard-glass">
      <div class="panel-head"><h3>Accuracy per subject</h3><span class="tiny muted">from your attempts</span></div>
      <?php if (!$acc): ?>
        <div class="empty">No attempts yet. Open any chapter and clear its practice set — this is where you will see what is actually weak.</div>
      <?php else: foreach ($acc as $a): ?>
        <div class="acc-row">
          <span style="width:11px;height:11px;border-radius:4px;background:<?= e($a['color']) ?>"></span>
          <span class="nm"><?= e($a['name']) ?> <span class="tiny muted">· <?= (int) $a['correct'] ?>/<?= (int) $a['total'] ?> correct</span></span>
          <div class="mini-bar" style="--c:<?= e($a['color']) ?>"><i style="width:<?= (int) $a['acc'] ?>%"></i></div>
          <b style="min-width:46px;text-align:right"><?= (int) $a['acc'] ?>%</b>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="panel dashboard-glass">
      <div class="panel-head">
        <h3>Revise these first</h3>
        <a class="mini-link" href="<?= e(url('portal/practice.php?status=weak')) ?>">All weak chapters <?= icon('arrow', 15) ?></a>
      </div>
      <?php if (!$weak): ?><div class="empty">Nothing flagged yet — attempt a few sets and the weakest chapters will show up here.</div>
      <?php else: foreach ($weak as $w): ?>
        <button class="chap-row" data-open-chapter="<?= (int) $w['id'] ?>">
          <span class="status-dot <?= (int) $w['best'] >= 70 ? 'done' : 'progress' ?>"><?= icon((int) $w['best'] >= 70 ? 'check' : 'play', 14) ?></span>
          <span class="code"><?= e($w['code']) ?></span>
          <span class="nm"><b><?= e($w['name']) ?></b><span><?= e($w['subject_name']) ?> · <?= (int) $w['tries'] ?> attempt<?= $w['tries'] == 1 ? '' : 's' ?></span></span>
          <span class="weight-tag">best <?= (int) $w['best'] ?>%</span>
        </button>
      <?php endforeach; endif; ?>
    </div>

    <div class="panel dashboard-glass">
      <div class="panel-head"><h3>Last two weeks</h3><span class="tiny muted"><?= array_sum($perDay) ?> minutes logged</span></div>
      <div class="week">
        <?php foreach ($days as $d): ?>
          <div class="<?= isset($active[$d]) ? 'on' : '' ?> <?= $d === today() ? 'today' : '' ?>" title="<?= e($d) ?>: <?= $perDay[$d] ?? 0 ?> min"><?= (int) date('j', strtotime($d)) ?></div>
        <?php endforeach; ?>
      </div>
      <div class="row gap-s mt-m">
        <button class="btn btn-ghost btn-sm" onclick="JS_logMinutes()"><?= icon('plus', 16) ?> Log study time</button>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('portal/roadmap.php')) ?>"><?= icon('layers', 16) ?> Back to roadmap</a>
      </div>
    </div>

    <?php if ($recent): ?>
    <div class="panel dashboard-glass">
      <div class="panel-head"><h3>Recently completed</h3></div>
      <div class="row gap-s">
        <?php foreach ($recent as $r): ?>
          <button class="chip" data-open-chapter="<?= (int) $r['id'] ?>">
            <?= icon('check', 14) ?> <?= e($r['name']) ?> · <span class="muted"><?= e(time_ago($r['done_at'])) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</main>
<script>
function JS_logMinutes(){
  const m = prompt('How many minutes do you want to add for today?','60');
  if(!m) return;
  fetch('api.php?do=log-minutes',{method:'POST',credentials:'same-origin',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'csrf='+encodeURIComponent(window.CSRF)+'&minutes='+encodeURIComponent(m)+'&chapter_id=0'})
   .then(r=>r.json()).then(()=>location.reload());
}
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
