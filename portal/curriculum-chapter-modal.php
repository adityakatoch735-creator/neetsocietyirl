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

$chemistryExternalResources = [];
if ($subjectSlug === 'chemistry') {
    $chapterResource = $chemistryChapterMap[$key] ?? null;
    if (($chapterResource['special'] ?? '') === 'practical') {
        $chemistryExternalResources = [
            'study_material' => [
                ['title' => 'Principles Related to Practical Chemistry — NEET notes', 'description' => 'Prepzy · Unit 20 topic notes covering tests, preparations, titrations and salt analysis', 'url' => 'https://prepzy.ai/study-materials/neet/neet-ug/neet-chemistry/study-notes/principles-related-to-practical-chemistry'],
                ['title' => 'Official NEET practical chemistry syllabus', 'description' => 'NTA · prescribed experiments, functional-group tests and salt-analysis scope', 'url' => 'https://nta.gov.in/cms/uploads/neet_Information_Bulletin_2026_6aee60b758.pdf#page=76'],
                ['title' => 'Practical Chemistry topic notes', 'description' => 'ClearIITMedical · practical chemistry notes, part 1', 'url' => 'https://www.cleariitmedical.com/2019/04/chemistry-notes-principles-related-to-practical-chemistry-part-1.html'],
            ],
            'lectures' => [
                ['title' => 'Complete Practical Chemistry — NEET/JEE one-shot', 'description' => 'Govind NEET · video lesson covering practical chemistry and salt analysis', 'url' => 'https://www.youtube.com/watch?v=XsnM8pPmpKQ'],
            ],
            'practice' => [
                ['title' => 'Practical Chemistry topic-wise practice', 'description' => 'NEETIndia · free practice sets for functional-group tests, preparations, titrations and salt analysis', 'url' => 'https://neetindia.org/chemistry/principles-related-to-practical-chemistry/'],
                ['title' => 'Official NTA previous papers and answer keys', 'description' => 'NTA Downloads · select NEET (UG), year and paper', 'url' => 'https://nta.ac.in/Downloads'],
            ],
            'revision' => [
                ['title' => 'Practical Chemistry one-page cheat sheet', 'description' => 'ScoreChem · quick revision of tests, observations and titration facts', 'url' => 'https://scorechem.in/cheatsheets/neet-practical-chemistry.html'],
                ['title' => 'Official NEET practical chemistry syllabus', 'description' => 'NTA · use as the final checklist for Unit 20', 'url' => 'https://nta.gov.in/cms/uploads/neet_Information_Bulletin_2026_6aee60b758.pdf#page=76'],
            ],
        ];
    } elseif (is_array($chapterResource) && !empty($chapterResource['slug'])) {
        $slug = $chapterResource['slug'];
        $classNumber = (int) ($chapterResource['class'] ?? 11);
        $courseUrl = $classNumber === 12
            ? 'https://www.magnetbrains.com/course/neet-chemistry-class-12-full-course/'
            : 'https://www.magnetbrains.com/course/neet-chemistry-class-11-full-course/';
        $chapterPage = 'https://prepwiser.in/neet/revision-notes/' . rawurlencode($slug) . '/';
        $formulaPage = 'https://prepwiser.in/neet/formula-sheets/' . rawurlencode($slug) . '/';
        $pyqPage = 'https://prepwiser.in/neet/pyq-pdfs/' . rawurlencode($slug) . '/';
        $ncertPage = $classNumber === 12
            ? 'https://ncert.nic.in/textbook.php?lech1=0-8'
            : 'https://ncert.nic.in/textbook.php?kech1=0-8';
        $chemistryExternalResources = [
            'study_material' => [
                ['title' => $chapter['name'] . ' — chapter notes', 'description' => 'PrepWiser · direct chapter page; free to read online', 'url' => $chapterPage],
                ['title' => $chapter['name'] . ' — official NCERT textbook', 'description' => 'NCERT Class ' . $classNumber . ' Chemistry · official textbook chapter list', 'url' => $ncertPage],
            ],
            'lectures' => [
                ['title' => 'NEET Chemistry Class ' . $classNumber . ' — chapter lessons', 'description' => 'Magnet Brains · open the course and select this chapter; lesson and DPP availability varies by chapter', 'url' => $courseUrl],
            ],
            'practice' => [
                ['title' => $chapter['name'] . ' — NEET PYQs with answers', 'description' => 'PrepWiser · direct chapter-wise past-paper questions and answer key', 'url' => $pyqPage],
                ['title' => 'Chapter DPPs and solutions', 'description' => 'Magnet Brains · course index; use the matching chapter lesson where a DPP is provided', 'url' => $courseUrl],
                ['title' => 'Official NTA previous papers and answer keys', 'description' => 'NTA Downloads · select NEET (UG), year and paper', 'url' => 'https://nta.ac.in/Downloads'],
            ],
            'revision' => [
                ['title' => $chapter['name'] . ' — formula sheet', 'description' => 'PrepWiser · direct chapter formula sheet and application notes', 'url' => $formulaPage],
                ['title' => $chapter['name'] . ' — quick revision notes', 'description' => 'PrepWiser · chapter concepts and common mistakes', 'url' => $chapterPage],
            ],
        ];
        if (!empty($chapterResource['both_classes'])) {
            $chemistryExternalResources['lectures'][] = ['title' => 'NEET Chemistry Class 11 — chapter lessons', 'description' => 'Magnet Brains · use for the Class 11 portion of this unit', 'url' => 'https://www.magnetbrains.com/course/neet-chemistry-class-11-full-course/'];
        }
    }
}
$resourceGroups = [];
foreach ($chapterResourceRows as $resourceRow) {
    $resourceGroups[$resourceRow['category']][] = $resourceRow;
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
      <span class="pill pill-grey">Chapter learning library</span>
      <p class="tiny muted">Choose a section to explore its study resources. New materials are published by the NEET Society admin.</p>
      <?php if (is_admin()): ?><a class="mini-link" href="<?= e(url('portal/admin/resources.php?key=' . rawurlencode($key) . '&subject=' . rawurlencode($subjectSlug))) ?>">Manage chapter resources <?= icon('edit', 14) ?></a><?php endif; ?>
    </div>
    <?php foreach ($sections as $sectionIndex => $section): ?>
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
          $externalItems = $subjectSlug === 'chemistry' ? ($chemistryExternalResources[$sectionKey] ?? []) : [];
        ?>
        <?php if ($externalItems): ?>
          <div class="chapter-resource-list">
            <?php foreach ($externalItems as $externalItem): ?>
              <a class="chapter-resource-item" href="<?= e($externalItem['url']) ?>" target="_blank" rel="noopener noreferrer">
                <span class="chapter-resource-file"><?= icon('external', 17) ?></span>
                <span class="chapter-resource-copy"><b><?= e($externalItem['title']) ?></b><small><?= e($externalItem['description']) ?></small></span>
                <span class="chapter-resource-open">Open resource <?= icon('arrow', 14) ?></span>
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
            <div class="site-video-player" data-site-player hidden>
              <div class="site-video-player-frame"><iframe title="Chapter lecture" data-site-video allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe></div>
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
