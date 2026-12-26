<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'roadmap';

$slug = (string) ($_GET['slug'] ?? '');
$S = $slug ? get_subject_by_slug($slug) : null;
if (!$S) { redirect('portal/roadmap.php'); }

$units = subject_tree((int) $S['id']);
$map = progress_map((int) $U['id']);
$sp = subject_progress((int) $S['id'], $map, null);
$unitDone = unit_done_counts((int) $S['id'], $map);
$notesCount = (int) q_val('SELECT COUNT(*) FROM notes n JOIN chapters c ON c.id = n.chapter_id WHERE c.subject_id = ?', [$S['id']], 0);
$qCount = (int) q_val('SELECT COUNT(*) FROM questions WHERE subject_id = ? AND is_active = 1', [$S['id']], 0);

$PAGE_TITLE = $S['name'] . ' Roadmap';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px">
  <div class="wrap">
    <a class="back-link" href="<?= e(url('portal/roadmap.php')) ?>"><?= icon('back', 18) ?> All subject roadmaps</a>

    <div class="subject-top mt-m">
      <div class="icon-tile" style="background:<?= e($S['tint']) ?>;color:<?= e($S['color']) ?>;margin:0"><?= icon($S['icon'], 30) ?></div>
      <div style="flex:1;min-width:200px">
        <h1 style="font-size:clamp(30px,6vw,46px)"><?= e($S['name']) ?> Roadmap</h1>
        <p class="muted" style="margin:6px 0 0"><?= e($S['blurb']) ?></p>
      </div>
      <div class="ring" style="--p:<?= $sp['pct'] ?>;--c:<?= e($S['color']) ?>"><div><?= $sp['pct'] ?>%</div></div>
    </div>

    <div class="row gap-s mt-m">
      <span class="chip"><?= icon('layers', 16) ?> <?= count($units) ?> units</span>
      <span class="chip"><?= icon('book', 16) ?> <?= $sp['total'] ?> chapters</span>
      <span class="chip"><?= icon('checkc', 16) ?> <?= $sp['done'] ?> completed</span>
      <span class="chip"><?= icon('target', 16) ?> <?= $qCount ?> practice MCQs</span>
      <span class="chip"><?= icon('flask', 16) ?> <?= $notesCount ?> note sets</span>
    </div>
    <div class="bar mt-m" style="--c:<?= e($S['color']) ?>"><i style="width:<?= $sp['pct'] ?>%"></i></div>

    <?php foreach ($units as $i => $u): ?>
      <?php
        $st = $unitDone[(int) $u['id']] ?? ['total' => 0, 'done' => 0];
        $pct = $st['total'] ? round($st['done'] / $st['total'] * 100) : 0;
        $uW = array_sum(array_map(fn($c) => (float) $c['weightage'], $u['chapters']));
      ?>
      <section class="unit-block" id="unit-<?= (int) $u['id'] ?>">
        <div class="unit-head">
          <div style="flex:1">
            <div class="eyebrow">Unit <?= $i + 1 ?> · <?= e($u['code'] ?: 'U' . ($i + 1)) ?></div>
            <h3><?= e($u['name']) ?></h3>
          </div>
          <div style="text-align:right">
            <b style="font-family:var(--f-display);font-size:19px"><?= $pct ?>%</b>
            <div class="tiny muted"><?= (int) $st['done'] ?>/<?= (int) $st['total'] ?> done · ~<?= round($uW) ?>% of paper</div>
          </div>
        </div>
        <?php foreach ($u['chapters'] as $c): ?>
          <?= chapter_row($c, $map[(int) $c['id']] ?? null) ?>
        <?php endforeach; ?>
      </section>
    <?php endforeach; ?>

    <div class="panel">
      <div class="panel-head"><h3>Finish this subject</h3></div>
      <p class="muted" style="margin-top:-6px">
        A chapter only counts as done when you have watched the lecture, read the notes <em>and</em> scored 70%+ in its practice set.
        That rule is what keeps "done" honest.
      </p>
      <div class="row">
        <a class="btn btn-ghost" href="<?= e(url('portal/practice.php?subject=' . $S['slug'])) ?>"><?= icon('target', 18) ?> Practice <?= e($S['name']) ?></a>
        <a class="btn btn-ghost" href="<?= e(url('portal/notes.php?subject=' . $S['slug'])) ?>"><?= icon('book', 18) ?> <?= e($S['name']) ?> notes</a>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
