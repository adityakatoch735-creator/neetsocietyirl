<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'curriculum';
$manifestPath = dirname(__DIR__) . '/content/curriculum/neet-ug-2027-manifest.json';
$raw = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
$manifest = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($manifest) || !isset($manifest['official_units']) || !is_array($manifest['official_units'])) {
    http_response_code(503);
    exit('The curriculum is temporarily unavailable.');
}
$subjects = get_subjects();
$counts = [];
foreach (['physics','chemistry','botany','zoology'] as $slug) {
    $units = array_filter($manifest['official_units'], static fn($u) => in_array($slug, $u['app_subjects'] ?? [], true));
    $chapters = [];
    foreach ($units as $unit) {
        foreach ($unit['app_chapters'] ?? [] as $chapter) {
            if (in_array($slug, $chapter['app_subjects'] ?? [], true)) $chapters[$chapter['key']] = true;
        }
    }
    $counts[$slug] = ['units' => count($units), 'chapters' => count($chapters)];
}
$PAGE_TITLE = 'NEET 2027 Curriculum';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px"><div class="wrap">
  <a class="back-link" href="<?= e(url('portal/roadmap.php')) ?>"><?= icon('back', 18) ?> Progress roadmap</a>
  <div class="page-head mt-m">
    <div class="greet">Syllabus workspace · provisional 2027 map</div>
    <h1>NEET curriculum</h1>
    <p class="lead">Explore the official unit structure and the portal's study chapters for each subject. The 2027 map currently uses the published 2026 syllabus baseline and is marked provisional until the 2027 syllabus is officially released.</p>
  </div>
  <div class="road-grid">
  <?php foreach ($subjects as $s): $slug = $s['slug']; if (!isset($counts[$slug])) continue; ?>
    <article class="road-card" style="--c:<?= e($s['color']) ?>">
      <div class="icon-tile" style="background:<?= e($s['tint']) ?>;color:<?= e($s['color']) ?>"><?= icon($s['icon'], 30) ?></div>
      <h3><?= e($s['name']) ?></h3>
      <p class="blurb">Study the mapped NEET syllabus topics in a focused chapter-by-chapter structure.</p>
      <div class="row gap-s mt-m"><span class="chip"><?= $counts[$slug]['units'] ?> official units</span><span class="chip"><?= $counts[$slug]['chapters'] ?> study chapters</span></div>
      <div class="row mt-m"><a class="btn btn-blue" href="<?= e(url('portal/subject.php?slug=' . $slug)) ?>">Open <?= e($s['name']) ?> <?= icon('arrow', 16) ?></a></div>
    </article>
  <?php endforeach; ?>
  </div>
  <p class="tiny muted mt-l">This is a curriculum navigation map, not a claim that all lessons, notes, videos or practice questions have been populated. Existing progress records remain unchanged.</p>
</div></main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
