<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();

$key = trim((string) ($_GET['key'] ?? ''));
$subjectSlug = trim((string) ($_GET['subject'] ?? ''));
if (!preg_match('/^[a-z0-9-]{3,100}$/', $key)
    || !in_array($subjectSlug, ['physics', 'chemistry', 'botany', 'zoology'], true)) {
    http_response_code(404);
    exit('Chapter not found.');
}

$manifestPath = dirname(__DIR__) . '/content/curriculum/neet-ug-2027-manifest.json';
$raw = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
$manifest = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($manifest) || !is_array($manifest['official_units'] ?? null)) {
    http_response_code(503);
    exit('The curriculum is temporarily unavailable.');
}

$chapter = $unit = null;
foreach ($manifest['official_units'] as $candidateUnit) {
    foreach (($candidateUnit['app_chapters'] ?? []) as $candidateChapter) {
        if (($candidateChapter['key'] ?? '') === $key) {
            $unit = $candidateUnit;
            $chapter = $candidateChapter;
            break 2;
        }
    }
}
if (!$chapter || !in_array($subjectSlug, $chapter['app_subjects'] ?? [], true)) {
    http_response_code(404);
    exit('Chapter not found.');
}
$subject = get_subject_by_slug($subjectSlug);
if (!$subject) {
    http_response_code(404);
    exit('Subject not found.');
}

$lectureResources = [];
if ($subjectSlug === 'physics') {
    $resourcePath = dirname(__DIR__) . '/content/lectures/physics-youtube.json';
    $resourceRaw = is_file($resourcePath) ? file_get_contents($resourcePath) : false;
    $resourceData = is_string($resourceRaw) ? json_decode($resourceRaw, true) : null;
    $unitNumber = (string) (int) ($unit['official_unit_number'] ?? 0);
    if (is_array($resourceData) && isset($resourceData['units'][$unitNumber]) && is_array($resourceData['units'][$unitNumber])) {
        $lectureResources = $resourceData['units'][$unitNumber];
    }
}

$sections = [
    ['title' => 'Study Material', 'icon' => 'book', 'items' => ['Complete Notes', 'Short Notes', 'NCERT Guide', 'Diagrams', 'Formula Sheet']],
    ['title' => 'Lectures', 'icon' => 'play', 'items' => ['Topic-wise Lectures', 'One-Shot Lecture', 'Full Chapter Course', 'PYQ Discussion']],
    ['title' => 'Practice', 'icon' => 'target', 'items' => ['Daily Practice Problems (DPP)', 'NEET-level MCQs', 'Previous Year Questions (PYQs)', 'Chapter Test']],
    ['title' => 'Revision', 'icon' => 'layers', 'items' => ['Quick Revision', 'Flashcards', 'Important Questions', 'Mistake Book']],
];
?>
<div class="sheet" role="dialog" aria-modal="true" aria-label="<?= e($chapter['name'] ?? 'Chapter') ?>">
  <div class="sheet-head">
    <div style="flex:1;min-width:0">
      <div class="eyebrow"><?= e($unit['official_subject'] ?? $subject['name']) ?> · Unit <?= (int) ($unit['official_unit_number'] ?? 0) ?> · <?= e($unit['official_unit_name'] ?? '') ?></div>
      <h2><?= e($chapter['name'] ?? 'Chapter') ?></h2>
      <p class="tiny muted" style="margin:8px 0 0">Chapter workspace · <?= e($subject['name']) ?></p>
    </div>
    <button class="icon-btn" data-close-sheet aria-label="Close"><?= icon('x', 22) ?></button>
  </div>
  <div class="sheet-body">
    <div class="chapter-library-intro">
      <span class="pill pill-grey">Chapter learning library</span>
      <p class="tiny muted">Choose a section. Resources will appear here when added and reviewed.</p>
    </div>
    <?php foreach ($sections as $sectionIndex => $section): ?>
      <section class="chapter-section" aria-labelledby="curriculum-section-<?= $sectionIndex ?>">
        <div class="chapter-section-head">
          <div class="chapter-section-icon"><?= icon($section['icon'], 20) ?></div>
          <div class="chapter-section-title">
            <h3 id="curriculum-section-<?= $sectionIndex ?>"><?= e($section['title']) ?></h3>
            <span class="tiny muted"><?= count($section['items']) ?> subsections · 0 resources</span>
          </div>
          <span class="chapter-section-count">0</span>
        </div>
        <div class="chapter-subsections">
          <?php foreach ($section['items'] as $item): ?>
            <?php $itemAvailable = $sectionIndex === 1 && (($item === 'Topic-wise Lectures' && (!empty($lectureResources['playlist']) || !empty($lectureResources['lecture_1']) || !empty($lectureResources['lecture_2']))) || ($item === 'Full Chapter Course' && !empty($lectureResources['playlist'])) || ($item === 'One-Shot Lecture' && (!empty($lectureResources['one_shot']) || !empty($lectureResources['one_shot_2'])))); ?>
            <div class="chapter-subsection"><span class="chapter-subsection-dot" aria-hidden="true"></span><span><?= e($item) ?></span><span class="chapter-subsection-empty"><?= $itemAvailable ? 'Available' : 'Empty' ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php if ($sectionIndex === 1 && $lectureResources): ?>
          <div class="chapter-video-links">
            <div class="eyebrow">NEET Society player · Physics</div>
            <div class="site-video-player" data-site-player hidden>
              <div class="site-video-player-frame"><iframe title="Physics lecture" data-site-video allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe></div>
              <div class="site-video-player-caption"><span data-site-video-title>Now playing</span><button type="button" class="site-video-close" data-stop-video>Close player</button></div>
            </div>
            <?php if (!empty($lectureResources['playlist'])): ?>
              <button type="button" class="chapter-video-link" data-play-video data-video-url="<?= e($lectureResources['playlist']) ?>"><span class="chapter-video-play"><?= icon('play', 17) ?></span><span><b>Full chapter playlist</b><small>Topic-wise classes · YouTube</small></span><?= icon('arrow', 15) ?></button>
            <?php endif; ?>
            <?php if (!empty($lectureResources['playlist_2'])): ?>
              <button type="button" class="chapter-video-link" data-play-video data-video-url="<?= e($lectureResources['playlist_2']) ?>"><span class="chapter-video-play"><?= icon('play', 17) ?></span><span><b>Additional lecture playlist</b><small>Topic-wise classes · YouTube</small></span><?= icon('arrow', 15) ?></button>
            <?php endif; ?>
            <?php foreach (['lecture_1' => 'Topic lecture 1', 'lecture_2' => 'Topic lecture 2'] as $lectureKey => $lectureLabel): ?>
              <?php if (!empty($lectureResources[$lectureKey])): ?>
                <button type="button" class="chapter-video-link" data-play-video data-video-url="<?= e($lectureResources[$lectureKey]) ?>"><span class="chapter-video-play"><?= icon('play', 17) ?></span><span><b><?= e($lectureLabel) ?></b><small>Topic-wise class · YouTube</small></span><?= icon('arrow', 15) ?></button>
              <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!empty($lectureResources['one_shot'])): ?>
              <button type="button" class="chapter-video-link" data-play-video data-video-url="<?= e($lectureResources['one_shot']) ?>"><span class="chapter-video-play"><?= icon('play', 17) ?></span><span><b>One-shot revision</b><small>Single-session revision · YouTube</small></span><?= icon('arrow', 15) ?></button>
            <?php endif; ?>
            <?php if (!empty($lectureResources['one_shot_2'])): ?>
              <button type="button" class="chapter-video-link" data-play-video data-video-url="<?= e($lectureResources['one_shot_2']) ?>"><span class="chapter-video-play"><?= icon('play', 17) ?></span><span><b>Additional one-shot revision</b><small>Single-session revision · YouTube</small></span><?= icon('arrow', 15) ?></button>
            <?php endif; ?>
            <p class="tiny muted">Videos play here inside NEET Society. The lesson opens in the embedded player; YouTube availability may change.</p>
          </div>
        <?php else: ?>
          <div class="chapter-empty-state">No resources added yet — this is an intentionally empty content slot.</div>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>

    <?php if (!empty($chapter['topics']) && is_array($chapter['topics'])): ?>
      <details class="faq" style="margin-top:18px">
        <summary>Chapter topics <span class="muted">+ </span></summary>
        <ul class="muted" style="padding:0 0 14px 20px;margin:0">
          <?php foreach ($chapter['topics'] as $topic): ?><li><?= e((string) $topic) ?></li><?php endforeach; ?>
        </ul>
      </details>
    <?php endif; ?>
    <a class="btn btn-ghost btn-block" href="<?= e(url('portal/curriculum-chapter.php?key=' . rawurlencode($key) . '&subject=' . rawurlencode($subjectSlug))) ?>">Open detailed chapter page <?= icon('arrow', 16) ?></a>
  </div>
</div>
