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
$EXTRA_HEAD = <<<'HTML'
<style>
/* Roadmap follows the public homepage's warm paper + fresh green identity. */
body.app-body{background:linear-gradient(125deg,#f7f2e8 0%,#f1f3e7 48%,#f5efe4 100%);color:#20231d}
.appbar{background:rgba(247,243,234,.9);border-color:#e5dfd1}
.logo .mark{background:#1d9a57;color:#fff}
.logo b{color:#20231d}.logo span:not(.mark){color:#1d9a57}
.avatar{background:linear-gradient(140deg,#147443,#1d9a57)}
.icon-btn{color:#20231d}
.page{padding:clamp(28px,4.5vw,52px) 0 90px}
.page-head{max-width:790px}
.greet{color:#147443;letter-spacing:.13em;font-size:11px;font-weight:800}
.page-head h1{font-family:var(--f-display);font-size:clamp(43px,6.5vw,70px);line-height:.99;letter-spacing:-.065em;color:#20231d;max-width:760px}
.page-head .lead{font-size:clamp(15px,2vw,18px);line-height:1.75;color:#6d7168;max-width:590px;margin-top:17px}
.chip{background:rgba(255,253,248,.9);border:1px solid #e5dfd1;color:#45483f;padding:8px 14px;box-shadow:0 2px 8px rgba(35,40,28,.025)}
.chip svg{color:#18824b}
.panel{background:#fffdf8;border:1px solid #e5dfd1;border-radius:24px;box-shadow:0 12px 32px rgba(47,52,37,.055);padding:clamp(20px,3vw,28px)}
.panel h3{font-family:var(--f-display);color:#20231d;letter-spacing:-.045em}
.eyebrow{color:#147443;letter-spacing:.16em}
.btn-gold{background:#1d9a57;color:#fff;box-shadow:0 8px 20px rgba(29,154,87,.2);padding:14px 23px}
.btn-gold:hover{background:#147443}
.road-grid{gap:16px;margin-top:18px}
.road-card{background:#fffdf8;border:1px solid #e5dfd1;border-radius:22px;padding:clamp(20px,3vw,27px);box-shadow:0 8px 24px rgba(47,52,37,.045);transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease}
.road-card:hover{transform:translateY(-4px);box-shadow:0 17px 36px rgba(47,52,37,.09);border-color:#b9d9c0}
.road-card h3{font-size:clamp(25px,3.5vw,33px);letter-spacing:-.05em}
.road-card .blurb{color:#6d7168;line-height:1.65}
.road-card .icon-tile{border-radius:15px}
.road-card .free-flag{background:#e8f2e7;color:#147443}
.dots .seg{background:#e5dfd1}.dots .d{border-color:var(--c,#1d9a57)}
.dots .d.done{background:var(--c);box-shadow:0 0 0 4px color-mix(in srgb,var(--c) 13%,transparent)}
.bar{background:#e8e4d9}.road-meta{color:#6d7168}.road-meta b{color:#20231d}
.btn-blue{background:#1d9a57;box-shadow:0 8px 18px rgba(29,154,87,.17)}
.btn-blue:hover{background:#147443}
.mini-link{color:#147443;font-weight:750}
.chap-row{border-color:#eee9df;border-radius:12px}
.chap-row:hover{background:#f5f8ef}
.weight-tag{background:#edf3e9;color:#55715a}
.ann{border-color:#e5dfd1;background:#fffdf8;border-radius:17px}
.lx-glass{background:#fffdf8!important;border-color:#e5dfd1!important;box-shadow:0 12px 32px rgba(47,52,37,.055)!important}
@media(max-width:600px){
 .page{padding-top:30px}
 .page-head h1{font-size:44px}
 .road-grid{gap:13px}
 .road-card{border-radius:19px}
 .panel .between{align-items:flex-start;flex-direction:column;gap:17px}
 .panel .btn-gold{width:100%}
 .chip{font-size:11.5px;padding:7px 10px}
}
@media(prefers-reduced-motion:reduce){.road-card{transition:none}.road-card:hover{transform:none}}
</style>
HTML;
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page">
  <div class="wrap">
    <div class="page-head">
      <div class="greet"><?= e(date('H') < 12 ? 'Good morning' : (date('H') < 17 ? 'Good afternoon' : 'Good evening')) ?>, <?= e(explode(' ', $U['name'])[0]) ?> · NEET <?= e($U['target_year']) ?></div>
      <h1><?= multiline($hero) ?></h1>
      <p class="lead"><?= e($lead) ?></p>

      <div class="row gap-s mt-m">
        <span class="chip"><?= icon('layers', 16) ?> <?= $overall['done'] ?>/<?= $overall['total'] ?> chapters done</span>
        <span class="chip"><?= icon('flame', 16) ?> <?= $streak ?> day<?= $streak === 1 ? '' : 's' ?> streak</span>
        <span class="chip"><?= icon('chart', 16) ?> <?= $overallPct ?>% of syllabus</span>
        <span class="chip"><?= icon('clock', 16) ?> <?= fmt_minutes(total_minutes((int) $U['id'])) ?> logged</span>
      </div>
    </div>

    <div class="panel mt-m"><div class="between"><div><div class="eyebrow">Official syllabus map</div><h3>NEET 2027 curriculum</h3><p class="muted">Browse the updated Physics, Chemistry, Botany and Zoology chapter structure.</p></div><a class="btn btn-gold" href="<?= e(url('portal/curriculum.php')) ?>">Browse curriculum <?= icon('arrow', 16) ?></a></div></div>

    <?= announcement_block($anns) ?>

    <div class="road-grid">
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
