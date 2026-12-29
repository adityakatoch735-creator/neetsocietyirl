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

/* Flashcard mastery: use the newest saved status for each card for this student. */
$flashcardRows = q_all("SELECT day, action, meta FROM study_log WHERE user_id = ? AND action LIKE 'flashcard:%' ORDER BY day DESC, id DESC", [(int) $U['id']]);
$flashcardStatus = [];
$flashcardToday = [];
foreach ($flashcardRows as $flashRow) {
    $flashMeta = json_decode((string) ($flashRow['meta'] ?? ''), true);
    $flashId = (string) ($flashMeta['card_id'] ?? substr((string) $flashRow['action'], 10));
    if ($flashId === '') continue;
    $flashStatus = (string) ($flashMeta['status'] ?? 'seen');
    if (!isset($flashcardStatus[$flashId])) $flashcardStatus[$flashId] = $flashStatus;
    if (($flashRow['day'] ?? '') === today() && $flashStatus === 'known') $flashcardToday[$flashId] = true;
}
$flashMastered = count(array_filter($flashcardStatus, static fn($v) => $v === 'known'));
$flashReview = count(array_filter($flashcardStatus, static fn($v) => $v === 'review'));
$flashSeen = count($flashcardStatus);
$flashTotal = 12; // Current published starter deck; this will follow the expanded bank when it is published.
$flashPct = $flashTotal ? (int) round($flashMastered / $flashTotal * 100) : 0;
$flashSubjectTotals = ['physics'=>0,'chemistry'=>0,'botany'=>0,'zoology'=>0];
$flashSubjectMastered = $flashSubjectTotals;
foreach ($flashcardStatus as $cardId => $status) {
    $parts = explode('-', $cardId, 2); $subjectKey = $parts[0] ?? '';
    if (isset($flashSubjectTotals[$subjectKey])) {
        $flashSubjectTotals[$subjectKey]++;
        if ($status === 'known') $flashSubjectMastered[$subjectKey]++;
    }
}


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

<style id="neet-dashboard-cosmos">
body.lx{--dash-bg:#080e1d;--dash-card:#111d33;--dash-line:#293c5b;--dash-text:#edf4ff;--dash-muted:#9aacc7;background:radial-gradient(ellipse at 8% 0%,#17334b 0,transparent 34%),radial-gradient(ellipse at 92% 18%,#29204c 0,transparent 30%),linear-gradient(180deg,#080e1d,#0b1325 60%,#080e1b)!important;color:var(--dash-text)}
body.lx:before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;opacity:.28;background-image:radial-gradient(1px 1px at 12% 18%,#b8dcff 98%,transparent),radial-gradient(1px 1px at 78% 31%,#8debd5 98%,transparent),radial-gradient(1px 1px at 48% 76%,#b8dcff 98%,transparent),radial-gradient(1.5px 1.5px at 88% 82%,#a99aff 98%,transparent);background-size:240px 220px,310px 270px,280px 240px,360px 300px;animation:dash-stars 34s linear infinite}
@keyframes dash-stars{to{background-position:240px 220px,-310px 270px,280px -240px,-360px 300px}}
body.lx .appbar{position:sticky;top:0;z-index:30;background:#080f1ddd;border-bottom:1px solid #263957;backdrop-filter:blur(18px);box-shadow:0 8px 30px #0003}
body.lx .appbar .logo{color:#f1f6ff}body.lx .appbar .mark{background:linear-gradient(135deg,#64e6c1,#7ba9ff);color:#071321;box-shadow:0 0 24px #65e7c044}
body.lx .avatar{background:linear-gradient(135deg,#183c4b,#29234d);color:#9bf3dc;border:1px solid #5a9eaa66}
body.lx .page{position:relative;z-index:1;padding-bottom:70px!important}
body.lx .page>.wrap{max-width:1180px}
body.lx .dashboard-hero{display:flex;align-items:center;justify-content:space-between;gap:25px;padding:clamp(24px,4vw,42px);min-height:190px;border:1px solid #52769b66;border-radius:25px;background:radial-gradient(ellipse at 85% 10%,#28536a,#172641 54%,#111a30);box-shadow:0 25px 70px #0004;overflow:hidden;position:relative}
body.lx .dashboard-hero:after{content:"";position:absolute;width:260px;height:260px;right:15%;top:-150px;border:1px solid #8dddc52b;border-radius:50%;box-shadow:0 0 0 28px #8dddc510,0 0 0 58px #8dddc508;pointer-events:none}
body.lx .dashboard-hero>*{position:relative;z-index:1}
body.lx .dashboard-hero .eyebrow{color:#75eac8;letter-spacing:.16em}
body.lx .dashboard-hero h2{font-size:clamp(24px,3.5vw,36px);letter-spacing:-.05em;color:#f4f8ff;margin:10px 0}
body.lx .dashboard-hero p{color:#b4c4da;max-width:570px;font-size:13px;line-height:1.7}
body.lx .dashboard-hero .btn{background:linear-gradient(110deg,#67e8c4,#85aaff);color:#071522;border:0;border-radius:12px;font-weight:800;box-shadow:0 9px 30px #5ee5c02b;white-space:nowrap}
body.lx .between{align-items:center;margin:30px 0 20px;gap:20px}
body.lx .greet{color:#75eac8;text-transform:uppercase;font-size:10px;font-weight:800;letter-spacing:.18em}
body.lx .between h1{color:#f1f6ff;letter-spacing:-.06em;margin:7px 0}
body.lx .muted,body.lx .tiny.muted{color:var(--dash-muted)!important}
body.lx .ring{background:conic-gradient(#70e8c7 calc(var(--p)*1%),#273b59 0);box-shadow:0 0 35px #5de6c022}
body.lx .ring>div{background:#101c32;color:#effaff;border:1px solid #41637e}
body.lx .panel,body.lx .kpi,body.lx .lx-glass{background:linear-gradient(145deg,#14223aeb,#0e192deb)!important;border:1px solid var(--dash-line)!important;border-radius:20px!important;color:var(--dash-text);box-shadow:0 17px 45px #0002!important;backdrop-filter:blur(14px)}
body.lx .panel{padding:clamp(17px,2.6vw,25px);margin-top:16px}
body.lx .panel-head h3,body.lx .panel h3{color:#f0f5ff;letter-spacing:-.035em}
body.lx .panel .eyebrow{color:#8fead1}
body.lx .panel p{color:#a8b9d0}
body.lx .mini-link{color:#7cebd0;font-weight:750}
body.lx .dash-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:16px 0}
body.lx .kpi{padding:20px!important;min-width:0}
body.lx .k-top{color:#9fb2cc}
body.lx .k-top svg{color:#75eac8}
body.lx .k-val{color:#f4f8ff;font-size:clamp(28px,4vw,39px);letter-spacing:-.06em;margin:13px 0 5px}
body.lx .k-sub{color:#93a7c2;font-size:11px;line-height:1.5}
body.lx .dashboard-glass .panel-head{margin-bottom:18px}
body.lx .split-bar{height:12px;border-radius:99px;background:#263a58;overflow:hidden}
body.lx .split-bar i{font-size:8px;line-height:12px}
body.lx .acc-row{color:#e8f1ff;border-bottom:1px solid #263955;padding:12px 0}
body.lx .acc-row:last-child{border-bottom:0}
body.lx .acc-row .nm{color:#e5efff}
body.lx .mini-bar{background:#263a58;border-radius:99px;overflow:hidden}
body.lx .mini-bar i{background:linear-gradient(90deg,var(--c),#7fe9cf);border-radius:99px}
body.lx .chap-row{width:100%;background:#101e34;border:1px solid #2a3e5e;color:#eef4ff;border-radius:13px;margin:7px 0;padding:12px;transition:.2s}
body.lx .chap-row:hover{background:#182b46;border-color:#64dcbf;transform:translateY(-1px)}
body.lx .chap-row .nm b{color:#f1f6ff}body.lx .chap-row .nm span{color:#9aacc7}
body.lx .weight-tag{background:#1b3549;color:#82e9d0;border:1px solid #4a8b7c55;border-radius:8px}
body.lx .empty{background:#101d32;border:1px dashed #344c6e;border-radius:13px;padding:18px;color:#9aacc7}
body.lx .week>div{background:#1c2c46;color:#a8b9d0;border:1px solid #2b405f}
body.lx .week>div.on{background:#1d665c;color:#e1fff6;border-color:#4ad9b2}
body.lx .week>div.today{outline:2px solid #78aaff;outline-offset:2px}
body.lx .btn-ghost{border:1px solid #354c6b;color:#d9e7f8;background:#15243b;border-radius:10px}
body.lx .btn-ghost:hover{border-color:#68dfc2;color:#80efd3}
body.lx .chip{background:#14243b;color:#d9e8fa;border:1px solid #2e4667;border-radius:99px}
body.lx .flash-progress-dashboard{border-color:#50668b55;box-shadow:0 22px 60px #0004}
body.lx .drawer .panel{background:#0e192c!important;border:1px solid #2b4161!important;color:#eef4ff}
body.lx .drawer .navlink{color:#b8c8df}body.lx .drawer .navlink.on{background:#163a40;color:#83f0d1}body.lx .drawer .dhead{border-color:#2b4161}
body.lx .drawer .brand-line{color:#f1f6ff}body.lx .drawer .muted{color:#9aacc7!important}
body.lx .page a:not(.btn):hover{color:#86efd3}
body.lx .page button:focus-visible,body.lx .page a:focus-visible{outline:2px solid #7be9ce;outline-offset:3px}
@media(max-width:760px){body.lx .dash-grid{grid-template-columns:1fr 1fr}body.lx .dashboard-hero{align-items:flex-start;flex-direction:column}body.lx .dashboard-hero .btn{align-self:flex-start}}
@media(max-width:520px){body.lx .dash-grid{grid-template-columns:1fr}body.lx .between{align-items:flex-start}body.lx .ring{width:88px!important;height:88px!important;flex:0 0 88px}body.lx .ring>div{width:68px!important;height:68px!important;font-size:19px!important}body.lx .acc-row{gap:8px;flex-wrap:wrap}body.lx .acc-row .mini-bar{min-width:100%;order:5}}
@media(prefers-reduced-motion:no-preference){body.lx .panel,body.lx .kpi{transition:transform .25s ease,border-color .25s ease,box-shadow .25s ease}body.lx .kpi:hover,body.lx .panel:hover{border-color:#416785!important;box-shadow:0 22px 55px #0004!important}body.lx .dashboard-hero:after{animation:dash-orbit 15s ease-in-out infinite alternate}}
@keyframes dash-orbit{to{transform:translate(-35px,35px) rotate(25deg)}}
</style>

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

    <section class="panel flash-progress-dashboard mt-m">
      <div class="flash-progress-top">
        <div><div class="eyebrow">VISUAL FLASHCARDS</div><h2>Your recall progress</h2><p>Based on cards you have marked as mastered or needing revision.</p></div>
        <div class="flash-progress-score"><b><?= $flashPct ?>%</b><span>mastered</span></div>
      </div>
      <div class="flash-progress-track"><i style="width:<?= $flashPct ?>%"></i></div>
      <div class="flash-progress-kpis">
        <div><b><?= $flashMastered ?></b><span>Mastered</span></div>
        <div><b><?= $flashReview ?></b><span>Revise again</span></div>
        <div><b><?= max(0,$flashTotal-$flashMastered) ?></b><span>Still to master</span></div>
        <div><b><?= min(10,count($flashcardToday)) ?>/10</b><span>Today's target</span></div>
      </div>
      <div class="flash-progress-subjects">
        <?php foreach (['physics'=>'Physics','chemistry'=>'Chemistry','botany'=>'Botany','zoology'=>'Zoology'] as $fs=>$fn): $fden=max(1,$flashSubjectTotals[$fs]); $fpct=(int)round($flashSubjectMastered[$fs]/$fden*100); ?>
          <div><div><span><?= e($fn) ?></span><b><?= $flashSubjectMastered[$fs] ?>/<?= $flashSubjectTotals[$fs] ?></b></div><i><b style="width:<?= $fpct ?>%"></b></i></div>
        <?php endforeach; ?>
      </div>
      <div class="flash-progress-foot"><span><?= $flashSeen ?> cards have saved activity</span><a href="<?= e(url('portal/flashcards.php')) ?>">Continue flashcards <?= icon('arrow',15) ?></a></div>
    </section>
    <style>
    .flash-progress-dashboard{padding:clamp(18px,3vw,28px);border-radius:24px;background:linear-gradient(135deg,#111b30,#202d49 70%,#342c4d);color:#f5f7ff;border:1px solid #ffffff12;box-shadow:0 22px 55px #11182720}.flash-progress-top{display:flex;justify-content:space-between;align-items:center;gap:18px}.flash-progress-top .eyebrow{color:#a99bf5;letter-spacing:.16em}.flash-progress-top h2{font-size:23px;margin:7px 0}.flash-progress-top p{color:#b7c2d8;font-size:12px;margin:0}.flash-progress-score{width:78px;height:78px;flex:0 0 78px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;border:4px solid #8b78ed;background:#19233a}.flash-progress-score b{font-size:21px}.flash-progress-score span{font-size:9px;color:#b9c4dc;text-transform:uppercase}.flash-progress-track{height:8px;background:#ffffff18;border-radius:99px;overflow:hidden;margin:20px 0 14px}.flash-progress-track i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#8c7bff,#55d5c2)}.flash-progress-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:9px}.flash-progress-kpis>div{background:#ffffff0c;border:1px solid #ffffff0d;border-radius:13px;padding:12px;display:flex;flex-direction:column;gap:4px}.flash-progress-kpis b{font-size:22px}.flash-progress-kpis span,.flash-progress-subjects span{font-size:10px;color:#b7c2d8}.flash-progress-subjects{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:20px}.flash-progress-subjects>div>div{display:flex;justify-content:space-between;gap:6px;margin-bottom:7px}.flash-progress-subjects>div>div b{font-size:10px;color:#dfe5f5}.flash-progress-subjects i{display:block;height:6px;background:#ffffff18;border-radius:99px;overflow:hidden}.flash-progress-subjects i b{display:block;height:100%;background:#9b8bff;border-radius:99px}.flash-progress-foot{display:flex;justify-content:space-between;gap:10px;align-items:center;border-top:1px solid #ffffff19;margin-top:18px;padding-top:14px;font-size:11px;color:#b7c2d8}.flash-progress-foot a{color:#d9d2ff;font-weight:800;text-decoration:none}@media(max-width:650px){.flash-progress-kpis{grid-template-columns:repeat(2,1fr)}.flash-progress-subjects{grid-template-columns:repeat(2,1fr)}.flash-progress-top h2{font-size:20px}}
    </style>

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
