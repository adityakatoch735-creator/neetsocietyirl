<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'roadmap';

$map = progress_map((int) $U['id']);
$subjects = get_subjects();

/* per-subject unit completion (for the dots) */
$unitMaps = [];
foreach ($subjects as $s) {
    $unitMaps[(int) $s['id']] = unit_done_counts((int) $s['id'], $map);
}
$overall = ['done' => 0, 'total' => 0];
foreach ($subjects as $s) {
    $sp = subject_progress((int) $s['id'], $map);
    $overall['done'] += $sp['done'];
    $overall['total'] += $sp['total'];
}
$overallPct = $overall['total'] ? (int) round($overall['done'] / $overall['total'] * 100) : 0;
$streak = study_streak((int) $U['id']);
$anns = q_all('SELECT * FROM announcements WHERE is_public = 1 ORDER BY created_at DESC LIMIT 2');
$hero = (string) public_stat('hero_title', "Start your journey\nto become a Doctor");
$lead = (string) public_stat('hero_sub', 'Pick a subject and clear it chapter by chapter. Every chapter you finish moves the whole NEET syllabus forward.');

$PAGE_TITLE = 'Roadmap';
$BODY_CLASS = 'lx';
$EXTRA_HEAD = '<link rel="stylesheet" href="' . e(url('assets/css/liquid-glass.css')) . '?v=2">';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page">
  <div class="wrap">
    <div class="page-head lx-glass lx-raise lx-stagger">
      <div class="greet"><?= e(date('H') < 12 ? 'Good morning' : (date('H') < 17 ? 'Good afternoon' : 'Good evening')) ?>, <?= e(explode(' ', $U['name'])[0]) ?> · NEET <?= e($U['target_year']) ?></div>
      <h1><?= multiline($hero) ?></h1>
      <p class="lead"><?= e($lead) ?></p>

      <div class="row gap-s mt-m">
        <span class="chip lx-chip"><?= icon('layers', 16) ?> <?= $overall['done'] ?>/<?= $overall['total'] ?> chapters done</span>
        <span class="chip"><?= icon('flame', 16) ?> <?= $streak ?> day<?= $streak === 1 ? '' : 's' ?> streak</span>
        <span class="chip"><?= icon('chart', 16) ?> <?= $overallPct ?>% of syllabus</span>
        <span class="chip"><?= icon('clock', 16) ?> <?= fmt_minutes(total_minutes((int) $U['id'])) ?> logged</span>
      </div>
    </div>

    <div class="panel lx-glass lx-raise mt-m"><div class="between"><div><div class="eyebrow">Official syllabus map</div><h3>NEET 2027 curriculum</h3><p class="muted">Browse the updated Physics, Chemistry, Botany and Zoology chapter structure.</p></div><a class="btn btn-gold" href="<?= e(url('portal/curriculum.php')) ?>">Browse curriculum <?= icon('arrow', 16) ?></a></div></div>

    <?= announcement_block($anns) ?>

    <div class="road-grid lx-stagger">
      <?php foreach ($subjects as $s): ?>
        <?= roadmap_card($s, $unitMaps[(int) $s['id']], $map) ?>
      <?php endforeach; ?>
    </div>

    <div class="panel lx-glass lx-raise mt-m">
      <div class="panel-head">
        <h3>Do this next</h3>
        <a class="mini-link" href="<?= e(url('portal/dashboard.php')) ?>">Full analytics <?= icon('arrow', 15) ?></a>
      </div>
      <p class="muted" style="margin-top:-6px">Ordered by the weightage these chapters actually carry in NEET.</p>
      <div>
        <?php foreach (recommended_chapters($map, 5) as $c): ?>
          <?= chapter_row($c, $map[(int) $c['id']] ?? null) ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
