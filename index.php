<?php
require_once __DIR__ . '/includes/bootstrap.php';
touch_site_stat();
if (is_logged_in()) { /* returning students go straight in */ }

$subjects = get_subjects();
$totCh = (int) q_val('SELECT COUNT(*) FROM chapters');
$totLec = (int) q_val('SELECT COUNT(*) FROM lectures');
$totQ = (int) q_val('SELECT COUNT(*) FROM questions');
$totU = (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'student'");
$ch1 = (int) date('Y') + 1;
$PAGE_TITLE = 'Free NEET roadmap, lectures and practice';
$BODY_CLASS = 'dark-canvas';
require __DIR__ . '/partials/head.php';
?>
<div class="maroon-bg">
  <header style="padding:18px 0;position:relative;z-index:2">
    <div class="wrap row between">
      <a class="logo" href="<?= e(url('index.php')) ?>" style="color:#fff">
        <span class="mark"><?= icon('heart', 24) ?></span>
        <span><b style="color:#fff"><?= e(cfg('brand.name')) ?></b><span class="red"><?= e(cfg('brand.suffix')) ?></span></span>
      </a>
      <div class="row gap-s">
        <a class="btn btn-ghost btn-sm" style="background:transparent;border-color:rgba(255,255,255,.28);color:#fff"
           href="<?= e(url('portal/login.php')) ?>">Sign in</a>
        <a class="btn btn-gold btn-sm" href="<?= e(signup_href()) ?>"><?= registration_open() ? 'Start free' : 'Sign in' ?></a>
      </div>
    </div>
  </header>

  <section class="wrap hero">
    <div class="hero-grid">
      <div>
        <span class="hero-badge"><?= icon('spark', 16) ?> <?= e(public_stat('price_tag', 'FREE FOREVER')) ?></span>
        <h1 style="margin-top:18px"><?= multiline(public_stat('landing_h1', "Our system will make you feel\nNEET is the simplest exam.")) ?></h1>
        <p class="lead" style="margin-top:18px"><?= e(public_stat('landing_sub', 'A complete, free chapter-wise system for NEET aspirants — roadmap, one-shot lectures, short notes and PYQ practice.')) ?></p>
        <div class="hero-cta">
          <a class="btn btn-gold btn-lg" href="<?= e(signup_href()) ?>"><?= registration_open() ? 'Open my roadmap' : 'Open my roadmap' ?> <?= icon('arrow', 19) ?></a>
          <a class="btn btn-ghost btn-lg" style="background:transparent;border-color:rgba(255,255,255,.3);color:#fff"
             href="#features">What is inside</a>
        </div>
        <div class="tiny mt-m" style="color:#c8b6ab">
          <?= e(public_stat('cta_note', 'No fees. No upsell. Just the syllabus, finished.')) ?>
        </div>
      </div>

      <div style="position:relative">
        <div class="preview-card" style="background:linear-gradient(165deg,#fffdf8,#f4ecdd);border-radius:30px;padding:22px;box-shadow:0 30px 80px rgba(0,0,0,.5)">
          <div class="eyebrow" style="color:#8a6100">Physics Roadmap · preview</div>
          <h3 style="font-size:26px;margin-top:6px">Every chapter has a job</h3>
          <div class="bar" style="--c:var(--red);margin:16px 0"><i style="width:43%"></i></div>
          <?php foreach (q_all('SELECT c.*, s.color FROM chapters c JOIN subjects s ON s.id=c.subject_id ORDER BY c.weightage DESC LIMIT 4') as $c): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px dashed #e7ddca">
              <span class="status-dot" style="border-color:<?= e($c['color']) ?>"></span>
              <b style="flex:1;font-size:15px"><?= e($c['name']) ?></b>
              <span class="weight-tag">~<?= round((float) $c['weightage'], 1) ?>%</span>
            </div>
          <?php endforeach; ?>
          <div class="row between mt-m">
            <span class="tiny muted"><?= $totCh ?> chapters mapped</span>
            <a class="btn btn-primary btn-sm" href="<?= e(signup_href()) ?>"><?= registration_open() ? 'Claim your plan' : 'Sign in' ?></a>
          </div>
        </div>
      </div>
    </div>

    <div class="stat-row">
      <div class="stat"><b><?= number_format($totCh) ?></b><span>NEET chapters mapped</span></div>
      <div class="stat"><b><?= number_format($totLec) ?></b><span>curated lectures</span></div>
      <div class="stat"><b><?= number_format($totQ) ?></b><span>PYQ-style MCQs</span></div>
      <div class="stat"><b>₹0</b><span>forever, for every student</span></div>
    </div>
  </section>
</div>

<section class="section" id="features">
  <div class="wrap">
    <div class="section-head reveal on-dark">
      <div class="eyebrow">The problem</div>
      <h2>Two aspirants.<br>Same effort. Different scores.</h2>
      <p>Most students do not lose marks to inability — they lose them to an unordered syllabus, 6-hour lectures chosen at random and notes they never revise.
         This portal fixes the order first.</p>
    </div>
    <div class="feat-grid">
      <div class="feat reveal">
        <div class="tile" style="background:#fdeaea;color:var(--red)"><?= icon('layers', 26) ?></div>
        <h3>Chapter-by-chapter roadmap</h3>
        <p>All <?= $totCh ?> NEET chapters split into 24 units with the marks each one actually carries. Finish a chapter, watch the subject move.</p>
      </div>
      <div class="feat reveal">
        <div class="tile" style="background:var(--blue-soft);color:var(--blue)"><?= icon('play', 26) ?></div>
        <h3>One-shots, not chaos</h3>
        <p>Every chapter opens with a curated lecture list — one-shot, NCERT line-by-line and a PYQ marathon — instead of a 40-tab YouTube mess.</p>
      </div>
      <div class="feat reveal">
        <div class="tile" style="background:#e3f6e6;color:var(--leaf)"><?= icon('book', 26) ?></div>
        <h3>Short notes you can finish</h3>
        <p>One note per chapter, built for the last week before the exam — searchable, filterable, and yours to expand in the admin panel.</p>
      </div>
      <div class="feat reveal">
        <div class="tile" style="background:#fdf3d8;color:#8a6100"><?= icon('target', 26) ?></div>
        <h3>Practice that unlocks nothing</h3>
        <p>Every set is open from day one. Score on the NEET +4 / −1 scheme and the dashboard tells you which chapters are still weak.</p>
      </div>
    </div>
  </div>
</section>

<section class="section light" style="background:#fffdf6;border-block:1px solid var(--line)">
  <div class="wrap">
    <div class="section-head reveal">
      <div class="eyebrow">Four roadmaps</div>
      <h2>Pick a subject and start today</h2>
      <p>Physics, Chemistry, Botany and Zoology — each with units, chapters, lectures, notes and a practice set.</p>
    </div>
    <div class="subject-strip">
      <?php foreach ($subjects as $s):
        $n = (int) q_val('SELECT COUNT(*) FROM chapters WHERE subject_id = ?', [$s['id']]);
        $nn = (int) q_val('SELECT COUNT(*) FROM units WHERE subject_id = ?', [$s['id']]); ?>
        <a class="s reveal" href="<?= e(url('portal/subject.php?slug=' . $s['slug'])) ?>">
          <div class="ic-tile" style="background:<?= e($s['tint']) ?>;color:<?= e($s['color']) ?>"><?= icon($s['icon'], 28) ?></div>
          <b><?= e($s['name']) ?></b>
          <span><?= $nn ?> units · <?= $n ?> chapters</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="hero-grid">
      <div class="reveal on-dark">
        <div class="eyebrow">Why it is free</div>
        <h2 style="margin-top:10px">Paid roadmaps keep<br>students hungry.</h2>
        <p class="muted mt-m">Paid apps lock practice sets behind a plan and stamp “premium” on the concept videos that teach the chapter.
           Preparation is not the product — your work is. So here nothing is locked: not the lectures, not the notes, not the questions.</p>
        <div class="list-tight mt-l">
          <div class="row gap-s"><?= icon('checkc', 19) ?><b>Every chapter, every practice set, open</b></div>
          <div class="row gap-s"><?= icon('checkc', 19) ?><b>Progress saved to your account, on our server</b></div>
          <div class="row gap-s"><?= icon('checkc', 19) ?><b>No ads, no payment gateway, no upsell emails</b></div>
          <div class="row gap-s"><?= icon('checkc', 19) ?><b>Admin panel so your school or cohort can add its own content</b></div>
        </div>
      </div>
      <div class="reveal">
        <div class="cta-band">
          <div class="eyebrow" style="color:#e9c98f"><?= e(public_stat('batch_label', 'NEET ' . $ch1 . ' · Free Batch')) ?></div>
          <h2 style="margin-top:10px">Create your account<br>and start chapter one</h2>
          <p>Two minutes to register. The roadmap, lectures, notes and practice are waiting on the other side.</p>
          <?php if (registration_open()): ?>
          <a class="btn btn-gold btn-lg" href="<?= e(url('portal/signup.php')) ?>">Sign up free <?= icon('arrow', 19) ?></a>
          <?php else: ?>
          <a class="btn btn-gold btn-lg" href="<?= e(url('portal/login.php')) ?>">Sign in <?= icon('arrow', 19) ?></a>
          <?php endif; ?>
          <div class="tiny mt-m" style="color:#e0cbc2">Already registered? <a href="<?= e(url('portal/login.php')) ?>" style="text-decoration:underline">Sign in →</a></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="narrow">
    <h2 class="on-dark" style="margin-bottom:20px">Questions students ask</h2>
    <?php
    $faq = [
        ['Is anything behind a paywall?', 'No. Practice sets were the thing usually sold — here they are open for every chapter from day one.'],
        ['Which syllabus is this based on?', 'The NTA NEET syllabus (classes 11 and 12), split into 24 units and ' . $totCh . ' chapters. Weightage figures are approximate and the admin can edit any of them.'],
        ['Where do the lectures come from?', 'Each chapter lists curated YouTube lectures. The admin panel lets you pin your own links or upload your own notes and PDFs.'],
        ['Is my progress private?', 'Your attempts and completed chapters are tied to your account. Only an administrator of this installation can see the aggregate.'],
        ['Can a coaching centre run this for its own students?', 'Yes — deploy a copy, log in as admin, and add your own chapters, lectures, notes and question sets in the panel.'],
    ];
    foreach ($faq as [$t, $b]): ?>
      <details class="faq"><summary><?= e($t) ?> <?= icon('arrow', 18) ?></summary><p><?= e($b) ?></p></details>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
