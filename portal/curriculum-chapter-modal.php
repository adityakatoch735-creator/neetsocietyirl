<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
require_once __DIR__ . '/../includes/b2-storage.php';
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

$chapterResourceRows = [];
try {
    $chapterResourceRows = q_all(
        'SELECT id, category, resource_type, title, description, resource_url, resource_kind
         FROM chapter_resources
         WHERE chapter_key = ? AND subject_slug = ? AND is_active = 1
         ORDER BY category, sort_order, id',
        [$key, $subjectSlug]
    );
} catch (Throwable $e) {
    // The additive migration has not been applied yet; keep the chapter sheet usable.
    error_log('Chapter resource table is not ready: ' . $e->getMessage());
}
$resourceLabels = [
    'study_material' => 'Study Material',
    'lectures' => 'Lectures',
    'practice' => 'Practice',
    'revision' => 'Revision',
];
// Chapter-specific external Chemistry resources. Each app chapter maps to the matching NEET unit page.
$chemistryChapterMap = [
    'che-u01-matter-atomic-theory' => ['slug' => 'some-basic-concepts-of-chemistry', 'class' => 11],
    'che-u01-mole-stoichiometry' => ['slug' => 'some-basic-concepts-of-chemistry', 'class' => 11],
    'che-u02-radiation-bohr' => ['slug' => 'structure-of-atom', 'class' => 11],
    'che-u02-quantum-model' => ['slug' => 'structure-of-atom', 'class' => 11],
    'che-u03-ionic-bonding' => ['slug' => 'chemical-bonding-and-molecular-structure', 'class' => 11],
    'che-u03-covalent-vbt' => ['slug' => 'chemical-bonding-and-molecular-structure', 'class' => 11],
    'che-u03-molecular-orbital' => ['slug' => 'chemical-bonding-and-molecular-structure', 'class' => 11],
    'che-u04-thermo-basics' => ['slug' => 'chemical-thermodynamics', 'class' => 11],
    'che-u04-enthalpy-spontaneity' => ['slug' => 'chemical-thermodynamics', 'class' => 11],
    'che-u05-concentration' => ['slug' => 'solutions', 'class' => 12],
    'che-u05-colligative' => ['slug' => 'solutions', 'class' => 12],
    'che-u06-physical-equilibrium' => ['slug' => 'equilibrium', 'class' => 11],
    'che-u06-chemical-equilibrium' => ['slug' => 'equilibrium', 'class' => 11],
    'che-u06-ionic-equilibrium' => ['slug' => 'equilibrium', 'class' => 11],
    'che-u07-redox' => ['slug' => 'redox-reactions', 'class' => 11],
    'che-u07-conductance' => ['slug' => 'electrochemistry', 'class' => 12],
    'che-u07-electrochemical-cells' => ['slug' => 'electrochemistry', 'class' => 12],
    'che-u08-rate-laws' => ['slug' => 'chemical-kinetics', 'class' => 12],
    'che-u08-temperature-collision' => ['slug' => 'chemical-kinetics', 'class' => 12],
    'che-u09-periodic-table' => ['slug' => 'classification-of-elements-and-periodicity-in-properties', 'class' => 11],
    'che-u10-pblock' => ['slug' => 'p-block-elements', 'class' => 12, 'both_classes' => true],
    'che-u11-transition' => ['slug' => 'the-d-and-f-block-elements', 'class' => 12],
    'che-u11-inner-transition' => ['slug' => 'the-d-and-f-block-elements', 'class' => 12],
    'che-u12-coordination-basics' => ['slug' => 'coordination-compounds', 'class' => 12],
    'che-u12-coordination-bonding' => ['slug' => 'coordination-compounds', 'class' => 12],
    'che-u13-purification' => ['slug' => 'organic-chemistry-some-basic-principles-and-techniques', 'class' => 11],
    'che-u13-analysis' => ['slug' => 'organic-chemistry-some-basic-principles-and-techniques', 'class' => 11],
    'che-u14-structure-nomenclature' => ['slug' => 'organic-chemistry-some-basic-principles-and-techniques', 'class' => 11],
    'che-u14-reaction-mechanisms' => ['slug' => 'organic-chemistry-some-basic-principles-and-techniques', 'class' => 11],
    'che-u15-alkanes' => ['slug' => 'hydrocarbons', 'class' => 11],
    'che-u15-alkenes-alkynes' => ['slug' => 'hydrocarbons', 'class' => 11],
    'che-u15-aromatics' => ['slug' => 'hydrocarbons', 'class' => 11],
    'che-u16-haloalkanes' => ['slug' => 'haloalkanes-and-haloarenes', 'class' => 12],
    'che-u17-alcohols-phenols-ethers' => ['slug' => 'alcohols-phenols-and-ethers', 'class' => 12],
    'che-u17-carbonyl' => ['slug' => 'aldehydes-ketones-and-carboxylic-acids', 'class' => 12],
    'che-u17-carboxylic-acids' => ['slug' => 'aldehydes-ketones-and-carboxylic-acids', 'class' => 12],
    'che-u18-amines' => ['slug' => 'amines', 'class' => 12],
    'che-u18-diazonium' => ['slug' => 'amines', 'class' => 12],
    'che-u19-carbohydrates' => ['slug' => 'biomolecules-chemistry', 'class' => 12],
    'che-u19-proteins-enzymes' => ['slug' => 'biomolecules-chemistry', 'class' => 12],
    'che-u19-vitamins-nucleic' => ['slug' => 'biomolecules-chemistry', 'class' => 12],
    'che-u20-functional-group-tests' => ['special' => 'practical'],
    'che-u20-preparations' => ['special' => 'practical'],
    'che-u20-salt-analysis-experiments' => ['special' => 'practical'],
];

// Keep Chemistry's chapter-mapped YouTube playlists; all non-YouTube built-in links are cleared.
if ($subjectSlug === 'chemistry') {
    $chapterResource = $chemistryChapterMap[$key] ?? null;
    $chemistryClass = (int) ($chapterResource['class'] ?? 11);
    $chemistryPlaylist = $chemistryClass === 12
        ? 'https://www.youtube.com/playlist?list=PLVLoWQFkZbhV5bQjRcjQxDh_ekf6xB3'
        : 'https://www.youtube.com/playlist?list=PLJz-qWiTZc9aG4kDkbXDg23SKPC7zGBpx';
    $lectureResources = ['playlist' => $chemistryPlaylist];
}
$notesChapterNumber = [
 'che-u01-matter-atomic-theory'=>1,'che-u01-mole-stoichiometry'=>1,
 'che-u02-radiation-bohr'=>2,'che-u02-quantum-model'=>2,'che-u09-periodic-table'=>3,
 'che-u03-ionic-bonding'=>4,'che-u03-covalent-vbt'=>4,'che-u03-molecular-orbital'=>4,
 'che-u04-thermo-basics'=>5,'che-u04-enthalpy-spontaneity'=>5,
 'che-u06-physical-equilibrium'=>6,'che-u06-chemical-equilibrium'=>6,'che-u06-ionic-equilibrium'=>6,
 'che-u07-redox'=>7,'che-u14-purification'=>8,'che-u14-analysis'=>8,
 'che-u14-structure-nomenclature'=>8,'che-u14-reaction-mechanisms'=>8,
 'che-u15-alkanes'=>9,'che-u15-alkenes-alkynes'=>9,'che-u15-aromatics'=>9
][$key] ?? 0;
$notesLibraryUrl = url('portal/notes.php?subject=' . rawurlencode($subjectSlug) . ($notesChapterNumber ? '&chapter=' . $notesChapterNumber : '&chapter_key=' . rawurlencode($key)));
$resourceGroups = [];
foreach ($chapterResourceRows as $resourceRow) {
    $storedResourceUrl = (string) ($resourceRow['resource_url'] ?? '');
    $isPrivateB2File = str_starts_with($storedResourceUrl, 'b2://');
    // Keep private B2 files, YouTube links, and official NCERT Guide links.
    // NCERT links are intentionally external: the portal opens the PDF on ncert.nic.in.
    if (!$isPrivateB2File) {
        $resourceHost = strtolower((string) parse_url($storedResourceUrl, PHP_URL_HOST));
        $isYoutube = in_array($resourceHost, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'], true);
        $isOfficialNcertGuide = ($resourceRow['resource_type'] ?? '') === 'ncert_guide'
            && $resourceHost === 'ncert.nic.in'
            && strtolower((string) parse_url($storedResourceUrl, PHP_URL_SCHEME)) === 'https';
        if (!$isYoutube && !$isOfficialNcertGuide) {
            continue;
        }
    }
    // Private B2 objects are exposed only through short-lived signed download URLs.
    if ($isPrivateB2File) {
        $objectKey = substr((string) $resourceRow['resource_url'], 5);
        try {
            $resourceRow['resource_url'] = b2_presigned_get_url($objectKey, 3600);
        } catch (Throwable $e) {
            error_log('Could not create B2 download URL for chapter resource ' . (int) $resourceRow['id'] . ': ' . $e->getMessage());
            $resourceRow['resource_url'] = '';
        }
    }
    if ($resourceRow['resource_url'] !== '') {
        $resourceGroups[$resourceRow['category']][] = $resourceRow;
    }
}
$resourceTypeLabels = [
    'complete_notes' => 'Complete Notes', 'short_notes' => 'Short Notes',
    'ncert_guide' => 'NCERT Guide', 'diagrams' => 'Diagrams', 'formula_sheet' => 'Formula Sheet',
    'topic_lecture' => 'Topic-wise Lectures', 'one_shot' => 'One-Shot', 'full_course' => 'Full Chapter Course',
    'dpp' => 'DPP', 'neet_mcqs' => 'NEET MCQs', 'chapter_test' => 'Chapter Tests',
    'quick_revision' => 'Quick Revision', 'flashcards' => 'Flashcards',
    'important_questions' => 'Important Questions', 'mistake_book' => 'Mistake Book',
];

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
      <span class="pill pill-grey">Chapter lecture workspace</span>
      <p class="tiny muted">This chapter view is dedicated to lectures. Open the Notes library for chapter PDFs, complete notes and revision files.</p>
      <a class="mini-link" href="<?= e($notesLibraryUrl) ?>"><?= icon('book', 15) ?> Open this chapter in Notes</a>
      <?php if (is_admin()): ?><a class="mini-link" href="<?= e(url('portal/admin/resources.php?resource_chapter_key=' . rawurlencode($key) . '&resource_subject=' . rawurlencode($subjectSlug))) ?>">Manage chapter resources <?= icon('edit', 14) ?></a><?php endif; ?>
    </div>
    <?php foreach ($sections as $sectionIndex => $section): ?>
      <?php if ($sectionIndex !== 1) { continue; } // Keep chapter modal focused on lectures only. ?>
      <section class="chapter-section" aria-labelledby="curriculum-section-<?= $sectionIndex ?>">
        <div class="chapter-section-head">
          <div class="chapter-section-icon"><?= icon($section['icon'], 20) ?></div>
          <div class="chapter-section-title">
            <h3 id="curriculum-section-<?= $sectionIndex ?>"><?= e($section['title']) ?></h3>
            <?php $sectionCategory = $sectionIndex === 0 ? 'study_material' : ($sectionIndex === 1 ? 'lectures' : ($sectionIndex === 2 ? 'practice' : 'revision')); $sectionResources = $resourceGroups[$sectionCategory] ?? []; ?>
            <span class="tiny muted"><?= count($section['items']) ?> subsections · <?= count($sectionResources) ?> resources</span>
          </div>
          <span class="chapter-section-count"><?= count($sectionResources) ?></span>
        </div>
        <div class="chapter-subsections">
          <?php
          $sectionKey = $sectionIndex === 0 ? 'study_material' : ($sectionIndex === 1 ? 'lectures' : ($sectionIndex === 2 ? 'practice' : 'revision'));
          // Legacy non-YouTube external defaults are intentionally cleared; YouTube lecture links remain below.
          $externalItems = [];
        ?>
        <?php if ($externalItems): ?>
          <div class="chapter-resource-list">
            <?php foreach ($externalItems as $externalItem): ?>
              <a class="chapter-resource-item" href="<?= e($externalItem['url']) ?>" target="_blank" rel="noopener noreferrer">
                <span class="chapter-resource-file"><?= icon(in_array($sectionKey, ['study_material', 'revision'], true) ? 'doc' : 'external', 17) ?></span>
                <span class="chapter-resource-copy"><b><?= e($externalItem['title']) ?></b><small><?= e($externalItem['description']) ?></small></span>
                <span class="chapter-resource-open"><?= in_array($sectionKey, ['study_material', 'revision'], true) ? 'View notes / PDF' : 'Open resource' ?> <?= icon('arrow', 14) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php foreach ($section['items'] as $item): ?>
            <?php
              $typeForItem = [
                'Complete Notes' => 'complete_notes', 'Short Notes' => 'short_notes', 'NCERT Guide' => 'ncert_guide',
                'Diagrams' => 'diagrams', 'Formula Sheet' => 'formula_sheet',
                'Topic-wise Lectures' => 'topic_lecture', 'One-Shot Lecture' => 'one_shot', 'Full Chapter Course' => 'full_course',
                'Daily Practice Problems (DPP)' => 'dpp', 'NEET-level MCQs' => 'neet_mcqs', 'Chapter Test' => 'chapter_test',
                'Quick Revision' => 'quick_revision', 'Flashcards' => 'flashcards', 'Important Questions' => 'important_questions', 'Mistake Book' => 'mistake_book',
              ];
              $itemCount = 0;
              foreach ($sectionResources as $sectionResource) {
                  if (($sectionResource['resource_type'] ?? '') === ($typeForItem[$item] ?? '')) $itemCount++;
              }
              $itemAvailable = (!empty($externalItems)) || $itemCount > 0 || ($sectionIndex === 1 && (($item === 'Topic-wise Lectures' && (!empty($lectureResources['playlist']) || !empty($lectureResources['lecture_1']) || !empty($lectureResources['lecture_2']))) || ($item === 'Full Chapter Course' && !empty($lectureResources['playlist'])) || ($item === 'One-Shot Lecture' && (!empty($lectureResources['one_shot']) || !empty($lectureResources['one_shot_2'])))));
            ?>
            <div class="chapter-subsection"><span class="chapter-subsection-dot" aria-hidden="true"></span><span><?= e($item) ?></span><span class="chapter-subsection-empty"><?= $itemAvailable ? 'Available' . ($itemCount ? ' · ' . $itemCount : '') : 'Empty' ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php if (!empty($resourceGroups[$sectionIndex === 0 ? 'study_material' : ($sectionIndex === 1 ? 'lectures' : ($sectionIndex === 2 ? 'practice' : 'revision'))])): ?>
          <div class="chapter-resource-list">
            <?php foreach ($resourceGroups[$sectionIndex === 0 ? 'study_material' : ($sectionIndex === 1 ? 'lectures' : ($sectionIndex === 2 ? 'practice' : 'revision'))] as $resource): ?>
              <a class="chapter-resource-item" href="<?= e($resource['resource_url']) ?>" target="_blank" rel="noopener noreferrer">
                <span class="chapter-resource-file"><?= icon($resource['resource_kind'] === 'file' ? 'doc' : 'external', 17) ?></span>
                <span class="chapter-resource-copy"><b><?= e($resource['title']) ?></b><small><?= e($resourceTypeLabels[$resource['resource_type']] ?? 'Learning resource') ?><?= !empty($resource['description']) ? ' · ' . e($resource['description']) : '' ?></small></span>
                <span class="chapter-resource-open"><?= $resource['resource_kind'] === 'file' ? 'Open file' : 'Open link' ?> <?= icon('arrow', 14) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($sectionIndex === 1 && $lectureResources): ?>
          <div class="chapter-video-links">
            <div class="eyebrow">NEET Society chapter player</div>
            <div class="site-video-player ns-cinema-player" data-site-player hidden>
              <div class="site-video-player-frame ns-cinema-frame">
                <div data-site-video-host><iframe title="Chapter lecture" data-site-video allow="autoplay; encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe></div>
                <div class="ns-video-shade"></div>
                <div class="ns-video-top"><span class="ns-live-mark">NEET SOCIETY</span><div class="ns-top-actions">
                  <details class="ns-settings"><summary aria-label="Player settings">⋮</summary><div class="ns-settings-menu">
                    <label>Volume <input data-ns-volume type="range" min="0" max="100" value="80"></label>
                    <label>Playback speed <select data-ns-speed><option>0.5</option><option>0.75</option><option selected>1</option><option>1.25</option><option>1.5</option><option>1.75</option><option>2</option></select></label>
                    <button type="button" data-ns-mute>Mute / unmute</button>
                  </div></details>
                  <button type="button" data-ns-fullscreen aria-label="Fullscreen">⛶</button>
                </div></div>
                <div class="ns-center-controls">
                  <button type="button" data-ns-back aria-label="Back 15 seconds">↶<small>15</small></button>
                  <button type="button" class="ns-main-play" data-ns-play aria-label="Play or pause">▶</button>
                  <button type="button" data-ns-forward aria-label="Forward 15 seconds">↷<small>15</small></button>
                </div>
                <div class="ns-video-bottom">
                  <div class="ns-video-meta"><strong data-site-video-title>Now playing</strong><span data-ns-time>0:00 / 0:00</span></div>
                  <input class="ns-progress" data-ns-seek type="range" min="0" max="1000" value="0" aria-label="Seek video">
                </div>
              </div>
              <button type="button" class="site-video-close ns-close-player" data-stop-video>Close player</button>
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
        <?php elseif ($sectionIndex === 1): ?>
          <div class="chapter-empty-state">No lecture links have been added yet. The admin can publish verified chapter lectures here.</div>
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
