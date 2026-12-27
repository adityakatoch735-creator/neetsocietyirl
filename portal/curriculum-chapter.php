<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'roadmap';

$key = trim((string) ($_GET['key'] ?? ''));
$subjectSlug = trim((string) ($_GET['subject'] ?? ''));
if (!preg_match('/^[a-z0-9-]{3,100}$/', $key)) {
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
if (!$chapter || !in_array($subjectSlug, ['physics', 'chemistry', 'botany', 'zoology'], true)
    || !in_array($subjectSlug, $chapter['app_subjects'] ?? [], true)) {
    http_response_code(404);
    exit('Chapter not found.');
}

$subject = get_subject_by_slug($subjectSlug);
if (!$subject) {
    http_response_code(404);
    exit('Subject not found.');
}

function curriculum_inline(string $text): string
{
    $safe = e($text);
    $safe = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/`([^`]+)`/', '<code>$1</code>', $safe);
    return $safe;
}

function curriculum_markdown(string $source): string
{
    $lines = preg_split('/\r\n|\r|\n/', trim($source));
    $html = '';
    $paragraph = [];
    $listType = null;
    $tableRows = [];

    $flushParagraph = static function () use (&$html, &$paragraph): void {
        if ($paragraph) {
            $html .= '<p>' . implode(' ', array_map('curriculum_inline', $paragraph)) . '</p>';
            $paragraph = [];
        }
    };
    $flushList = static function () use (&$html, &$listType): void {
        if ($listType !== null) {
            $html .= '</' . $listType . '>';
            $listType = null;
        }
    };
    $flushTable = static function () use (&$html, &$tableRows): void {
        if (!$tableRows) return;
        $html .= '<div class="table-wrap"><table class="curriculum-table">';
        foreach ($tableRows as $index => $cells) {
            $tag = $index === 0 ? 'th' : 'td';
            $html .= '<tr>';
            foreach ($cells as $cell) $html .= '<' . $tag . '>' . curriculum_inline($cell) . '</' . $tag . '>';
            $html .= '</tr>';
        }
        $html .= '</table></div>';
        $tableRows = [];
    };

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '') {
            $flushParagraph(); $flushList(); $flushTable(); continue;
        }
        if (preg_match('/^\|?\s*:?-{3,}/', $trim)) continue;
        if (str_contains($trim, '|') && preg_match('/^\|.*\|$/', $trim)) {
            $flushParagraph(); $flushList();
            $cells = array_map('trim', explode('|', trim($trim, '|')));
            $tableRows[] = $cells;
            continue;
        }
        $flushTable();
        if (preg_match('/^(#{1,4})\s+(.+)$/', $trim, $m)) {
            $flushParagraph(); $flushList();
            $level = min(4, strlen($m[1]) + 1);
            $html .= '<h' . $level . '>' . curriculum_inline($m[2]) . '</h' . $level . '>';
        } elseif (preg_match('/^[-*]\s+(.+)$/', $trim, $m)) {
            $flushParagraph();
            if ($listType !== 'ul') { $flushList(); $html .= '<ul>'; $listType = 'ul'; }
            $html .= '<li>' . curriculum_inline($m[1]) . '</li>';
        } elseif (preg_match('/^\d+\.\s+(.+)$/', $trim, $m)) {
            $flushParagraph();
            if ($listType !== 'ol') { $flushList(); $html .= '<ol>'; $listType = 'ol'; }
            $html .= '<li>' . curriculum_inline($m[1]) . '</li>';
        } elseif (preg_match('/^---+$/', $trim)) {
            $flushParagraph(); $flushList(); $html .= '<hr>';
        } else {
            $flushList();
            if (preg_match('/^\*\*(.+?):\*\*\s*(.*)$/', $trim, $m)) {
                $flushParagraph();
                $html .= '<p><strong>' . e($m[1]) . ':</strong> ' . curriculum_inline($m[2]) . '</p>';
            } else {
                $paragraph[] = $trim;
            }
        }
    }
    $flushParagraph(); $flushList(); $flushTable();
    return $html;
}

$subjectPrefix = ['physics' => 'phy', 'chemistry' => 'che', 'botany' => 'bio', 'zoology' => 'bio'][$subjectSlug] ?? '';
$lessonFiles = [];
$lessonDirs = [$subjectSlug === 'botany' || $subjectSlug === 'zoology' ? 'biology' : $subjectSlug];
foreach ($lessonDirs as $dir) {
    $files = glob(dirname(__DIR__) . '/content/lecture-library/' . $dir . '/*.md') ?: [];
    foreach ($files as $file) {
        $lessonText = file_get_contents($file);
        if (!is_string($lessonText) || !preg_match('/^\*\*Chapter key:\*\*\s*' . preg_quote($key, '/') . '\s*$/m', $lessonText)) continue;
        preg_match('/^#\s+(.+)$/m', $lessonText, $titleMatch);
        preg_match('/^\*\*Content key:\*\*\s*(.+)$/m', $lessonText, $contentMatch);
        $lessonFiles[] = [
            'title' => trim($titleMatch[1] ?? basename($file, '.md')),
            'content_key' => trim($contentMatch[1] ?? ''),
            'body' => $lessonText,
        ];
    }
}
usort($lessonFiles, static fn($a, $b) => strcmp($a['content_key'], $b['content_key']));

$PAGE_TITLE = ($chapter['name'] ?? 'Chapter') . ' · ' . $subject['name'];
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px">
  <div class="wrap">
    <a class="back-link" href="<?= e(url('portal/subject.php?slug=' . rawurlencode($subjectSlug))) ?>"><?= icon('back', 18) ?> Back to <?= e($subject['name']) ?> roadmap</a>
    <div class="subject-top mt-m">
      <div class="icon-tile" style="background:<?= e($subject['tint'] ?? '#f5eeee') ?>;color:<?= e($subject['color'] ?? '#8b2635') ?>;margin:0"><?= icon($subject['icon'] ?? 'book', 30) ?></div>
      <div style="flex:1;min-width:200px">
        <div class="eyebrow"><?= e($unit['official_subject'] ?? $subject['name']) ?> · Unit <?= (int) ($unit['official_unit_number'] ?? 0) ?> · <?= e($unit['official_unit_name'] ?? '') ?></div>
        <h1 style="font-size:clamp(28px,5vw,42px)"><?= e($chapter['name'] ?? 'Chapter') ?></h1>
        <p class="muted" style="margin:6px 0 0">A focused workspace for this syllabus chapter. Work through the topic list and the available original lessons.</p>
      </div>
    </div>
    <section class="panel mt-m">
      <div class="panel-head"><h3>Topics in this chapter</h3><span class="pill pill-grey"><?= count($chapter['topics'] ?? []) ?> topics</span></div>
      <ol class="curriculum-topic-list">
        <?php foreach (($chapter['topics'] ?? []) as $topic): ?><li><?= e((string) $topic) ?></li><?php endforeach; ?>
      </ol>
    </section>
    <section class="panel mt-m">
      <div class="panel-head"><h3>Written lessons</h3><span class="pill pill-grey"><?= count($lessonFiles) ?> available</span></div>
      <?php if (!$lessonFiles): ?>
        <p class="muted">Lessons for this chapter have not been published yet. The topic outline above is the syllabus map; it is not a claim that lesson content is complete.</p>
      <?php else: ?>
        <?php foreach ($lessonFiles as $index => $lesson): ?>
          <details class="curriculum-lesson" <?= $index === 0 ? 'open' : '' ?>>
            <summary><span><b><?= e($lesson['title']) ?></b><small><?= e($lesson['content_key']) ?></small></span><span class="pill pill-green">Draft lesson</span></summary>
            <article class="curriculum-lesson-body"><?= curriculum_markdown($lesson['body']) ?></article>
          </details>
        <?php endforeach; ?>
        <p class="tiny muted">These are original draft lessons and still require subject-editor review before being treated as final.</p>
      <?php endif; ?>
    </section>
    <section class="mt-l" aria-labelledby="chapter-library-title">
      <div class="chapter-library-intro">
        <div><div class="eyebrow">Chapter learning library</div><h2 id="chapter-library-title">Everything for this chapter</h2></div>
        <p class="muted tiny">The sections are ready. Materials will appear here when added and reviewed.</p>
      </div>
      <?php
      $chapterLibrary = [
        ['title' => 'Study Material', 'icon' => 'book-open', 'description' => 'Read, understand and save your chapter resources.', 'items' => ['Complete Notes', 'Short Notes', 'NCERT Guide', 'Diagrams', 'Formula Sheet']],
        ['title' => 'Lectures', 'icon' => 'play-circle', 'description' => 'Learn the chapter topic by topic.', 'items' => ['Topic-wise Lectures', 'One-Shot Lecture', 'Full Chapter Course', 'PYQ Discussion']],
        ['title' => 'Practice', 'icon' => 'target', 'description' => 'Build accuracy and test your understanding.', 'items' => ['Daily Practice Problems (DPP)', 'NEET-level MCQs', 'Previous Year Questions (PYQs)', 'Chapter Test']],
        ['title' => 'Revision', 'icon' => 'refresh-cw', 'description' => 'Revise efficiently and revisit weak areas.', 'items' => ['Quick Revision', 'Flashcards', 'Important Questions', 'Mistake Book']],
      ];
      ?>
      <?php foreach ($chapterLibrary as $sectionIndex => $section): ?>
        <section class="chapter-section" aria-labelledby="chapter-section-<?= $sectionIndex ?>">
          <div class="chapter-section-head">
            <div class="chapter-section-icon"><?= icon($section['icon'], 22) ?></div>
            <div class="chapter-section-title">
              <h3 id="chapter-section-<?= $sectionIndex ?>"><?= e($section['title']) ?></h3>
              <span class="tiny muted"><?= e($section['description']) ?></span>
            </div>
            <span class="chapter-section-count"><?= count($section['items']) ?></span>
          </div>
          <div class="chapter-subsections">
            <?php foreach ($section['items'] as $item): ?>
              <div class="chapter-subsection"><span class="chapter-subsection-dot"></span><span><?= e($item) ?></span><span class="chapter-subsection-empty">Empty</span></div>
            <?php endforeach; ?>
          </div>
          <div class="chapter-empty-state">No resources added yet — this is an intentionally empty content slot.</div>
        </section>
      <?php endforeach; ?>
    </section>
    <div class="panel mt-m">
      <p class="muted" style="margin:0">Syllabus baseline: NEET UG 2026 official syllabus, provisional for NEET UG 2027. This is an app-level chapter grouping, not an additional official NTA unit.</p>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
