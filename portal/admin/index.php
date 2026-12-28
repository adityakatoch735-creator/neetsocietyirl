<?php
/** Admin overview: content coverage, student activity, health checks. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_once dirname(__DIR__, 2) . '/includes/crud.php';
require_once dirname(__DIR__, 2) . '/includes/admin-types.php';
$USER = require_admin();

$counts = [];
foreach (['subjects', 'units', 'chapters', 'lectures', 'notes', 'questions', 'users', 'practice_attempts'] as $t) {
    $counts[$t] = (int) q_val('SELECT COUNT(*) FROM ' . quote_ident($t));
}
$students = (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'student'");
$active7 = (int) q_val('SELECT COUNT(DISTINCT user_id) FROM study_log WHERE day >= ?', [date('Y-m-d', strtotime('-7 day'))]);
$doneTotal = (int) q_val("SELECT COUNT(*) FROM chapter_progress WHERE status = 'done'");

/* content coverage gaps */
$noQ = q_all('SELECT c.id, c.code, c.name, s.name sname FROM chapters c JOIN subjects s ON s.id = c.subject_id
              WHERE c.id NOT IN (SELECT chapter_id FROM questions) ORDER BY c.weightage DESC LIMIT 8');
$noLec = (int) q_val('SELECT COUNT(*) FROM chapters WHERE id NOT IN (SELECT chapter_id FROM lectures)');
$noNote = (int) q_val('SELECT COUNT(*) FROM chapters WHERE id NOT IN (SELECT chapter_id FROM notes)');
$emptySheet = (int) q_val('SELECT COUNT(*) FROM chapters WHERE id NOT IN (SELECT chapter_id FROM lectures)
                            AND id NOT IN (SELECT chapter_id FROM notes) AND id NOT IN (SELECT chapter_id FROM questions)');
$noVideo = (int) q_val("SELECT COUNT(*) FROM lectures WHERE video_id = '' OR video_id IS NULL");
$avgW = (float) q_val('SELECT AVG(w) FROM (SELECT subject_id, SUM(weightage) AS w FROM chapters GROUP BY subject_id) AS wt');

/* top chapters by student demand */
$hot = q_all('SELECT c.name, c.code, COUNT(a.id) n, ROUND(AVG(a.score_pct)) AS avg_score
              FROM practice_attempts a JOIN chapters c ON c.id = a.chapter_id GROUP BY c.id, c.name, c.code
              ORDER BY n DESC LIMIT 6');
$recentUsers = q_all('SELECT * FROM users ORDER BY created_at DESC LIMIT 8');
$days = [];
for ($i = 13; $i >= 0; $i--) { $days[] = date('Y-m-d', strtotime("-$i day")); }
$byDay = [];
foreach (q_all('SELECT day, COUNT(DISTINCT user_id) u, SUM(minutes) m FROM study_log WHERE day >= ? GROUP BY day', [$days[0]]) as $r) {
    $byDay[$r['day']] = $r;
}
$maxU = 1;
foreach ($days as $d) { $maxU = max($maxU, (int) ($byDay[$d]['u'] ?? 0)); }
$installOk = install_locked();

$ADMIN = ['type' => ''];
require __DIR__ . '/_top.php';
?>
<div class="dash-grid">
  <div class="kpi"><div class="k-top"><span class="eyebrow">Students</span><?= icon('users', 20) ?></div>
    <div class="k-val"><?= $students ?></div><div class="k-sub"><?= $active7 ?> active in the last 7 days</div></div>
  <div class="kpi"><div class="k-top"><span class="eyebrow">Chapters</span><?= icon('book', 20) ?></div>
    <div class="k-val"><?= $counts['chapters'] ?></div><div class="k-sub"><?= $counts['units'] ?> units · <?= $counts['subjects'] ?> subjects</div></div>
  <div class="kpi"><div class="k-top"><span class="eyebrow">Content items</span><?= icon('layers', 20) ?></div>
    <div class="k-val"><?= $counts['lectures'] + $counts['notes'] + $counts['questions'] ?></div>
    <div class="k-sub"><?= $counts['lectures'] ?> lectures · <?= $counts['notes'] ?> notes · <?= $counts['questions'] ?> MCQs</div></div>
  <div class="kpi"><div class="k-top"><span class="eyebrow">Student chapters done</span><?= icon('checkc', 20) ?></div>
    <div class="k-val"><?= $doneTotal ?></div><div class="k-sub"><?= $counts['practice_attempts'] ?> practice attempts recorded</div></div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Content health</h3><span class="tiny muted">what a student would find missing</span></div>
  <?php
  $checks = [
      ['ok' => $noLec === 0, 't' => 'Chapters with at least one lecture', 'v' => ($counts['chapters'] - $noLec) . '/' . $counts['chapters'],
       'a' => $noLec ? '<a class="mini-link" href="manage.php?type=lectures&new=1">add lectures</a>' : ''],
      ['ok' => $noNote === 0, 't' => 'Chapters with short notes', 'v' => ($counts['chapters'] - $noNote) . '/' . $counts['chapters'],
       'a' => $noNote ? '<a class="mini-link" href="manage.php?type=notes&new=1">add notes</a>' : ''],
      ['ok' => count($noQ) === 0, 't' => 'Chapters with a practice set', 'v' => ($counts['chapters'] - count($noQ)) . '/' . $counts['chapters'],
       'a' => count($noQ) ? '<a class="mini-link" href="bulk.php">bulk paste MCQs</a>' : ''],
      ['ok' => $installOk, 't' => 'Installer locked (delete install.php on the server)', 'v' => $installOk ? 'locked' : 'not locked',
       'a' => $installOk ? '' : '<a class="mini-link danger" href="#">delete install.php now</a>'],
  ];
  foreach ($checks as $c): ?>
    <div class="acc-row">
      <span class="status-dot <?= $c['ok'] ? 'done' : 'progress' ?>"><?= icon($c['ok'] ? 'check' : 'flag', 14) ?></span>
      <span class="nm"><?= e($c['t']) ?></span>
      <b><?= e($c['v']) ?></b>
      <span><?= $c['a'] ?></span>
    </div>
  <?php endforeach; ?>
  <?php if ($noQ): ?>
    <p class="tiny muted mt-m">Highest-weightage chapters still without questions:
      <?php foreach ($noQ as $n): ?> <?= e($n['sname']) ?> <?= e($n['code']) ?>,<?php endforeach; ?>
    </p>
  <?php endif; ?>
  <?php if ($noVideo): ?><p class="tiny muted">Note: <?= $noVideo ?> lecture rows use a search link instead of a pinned video — open
     <a href="manage.php?type=lectures">Lectures</a> and paste the exact YouTube URL to get a thumbnail.</p><?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Active students · last 14 days</h3><span class="tiny muted">peak <?= $maxU ?>/day</span></div>
  <div style="display:flex;align-items:flex-end;gap:6px;height:120px">
    <?php foreach ($days as $d): $u = (int) ($byDay[$d]['u'] ?? 0); $h = $u ? max(6, round($u / $maxU * 100)) : 2; ?>
      <div style="flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:6px">
        <div title="<?= e($d) ?>: <?= $u ?> students, <?= (int) ($byDay[$d]['m'] ?? 0) ?> min"
             style="width:100%;height:<?= $h ?>%;background:<?= $u ? 'linear-gradient(180deg,#b91c1c,#7b2233)' : '#eee6d8' ?>;border-radius:7px 7px 3px 3px"></div>
        <span class="tiny muted" style="font-size:10px"><?= date('j', strtotime($d)) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="dash-grid" style="grid-template-columns:1fr">
  <div class="panel" style="margin:0">
    <div class="panel-head"><h3>Most practised chapters</h3></div>
    <?php if (!$hot): ?><div class="empty">No attempts yet.</div><?php else: ?>
      <?php foreach ($hot as $h): ?>
        <div class="acc-row"><span class="nm"><?= e($h['name']) ?> <span class="tiny muted"><?= e($h['code']) ?></span></span>
          <span class="badge-count"><?= (int) $h['n'] ?> attempts</span>
          <b style="min-width:50px;text-align:right"><?= (int) $h['avg_score'] ?>%</b></div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="panel" style="margin:0">
    <div class="panel-head"><h3>Newest accounts</h3><a class="mini-link" href="users.php">All students <?= icon('arrow', 15) ?></a></div>
    <?php foreach ($recentUsers as $u): ?>
      <div class="acc-row">
        <span class="avatar" style="width:32px;height:32px;font-size:13px"><?= e(strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <span class="nm"><?= e($u['name']) ?><span class="tiny muted" style="display:block"><?= e($u['email']) ?></span></span>
        <span class="pill <?= $u['role'] === 'admin' ? 'pill-red' : 'pill-grey' ?>"><?= e(strtoupper($u['role'])) ?></span>
        <span class="tiny muted"><?= e(time_ago($u['created_at'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Quick actions</h3></div>
  <div class="row gap-s">
    <a class="btn btn-primary" href="manage.php?type=chapters&new=1"><?= icon('plus', 17) ?> New chapter</a>
    <a class="btn btn-gold" href="resources-index.php"><?= icon('link', 17) ?> Manage resource links</a>
    <a class="btn btn-gold" href="ai-guardian.php"><?= icon('spark', 17) ?> AI Website Guardian</a>
    <a class="btn btn-gold" href="bulk.php"><?= icon('spark', 17) ?> Bulk add MCQs</a>
    <a class="btn btn-ghost" href="manage.php?type=lectures&new=1"><?= icon('play', 17) ?> Pin a lecture</a>
    <a class="btn btn-ghost" href="manage.php?type=notes&new=1"><?= icon('doc', 17) ?> Write notes</a>
    <a class="btn btn-ghost" href="manage.php?type=announcements&new=1"><?= icon('flag', 17) ?> Post announcement</a>
    <a class="btn btn-ghost" href="settings.php"><?= icon('cog', 17) ?> Portal settings</a>
  </div>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
