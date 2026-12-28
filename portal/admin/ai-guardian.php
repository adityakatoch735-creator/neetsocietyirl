<?php
/** Stage 1: read-only website and chapter-resource health scanner. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
$ADMIN_USER = require_admin();

$manifestPath = dirname(__DIR__, 2) . '/content/curriculum/neet-ug-2027-manifest.json';
$manifestRaw = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
$manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
$chapters = [];
foreach (($manifest['official_units'] ?? []) as $unit) {
    foreach (($unit['app_chapters'] ?? []) as $chapter) {
        foreach (($chapter['app_subjects'] ?? []) as $subject) {
            $chapters[] = [
                'key' => (string) ($chapter['key'] ?? ''),
                'name' => (string) ($chapter['name'] ?? 'Unnamed chapter'),
                'subject' => (string) $subject,
                'unit' => (string) ($unit['official_unit_name'] ?? ''),
            ];
        }
    }
}

$expected = [
    'study_material' => 'Study Material',
    'lectures' => 'Lectures',
    'practice' => 'Practice',
    'revision' => 'Revision',
];
$findings = [];
$summary = ['chapters' => count($chapters), 'resources' => 0, 'empty_chapters' => 0, 'missing_sections' => 0, 'invalid_links' => 0, 'duplicate_links' => 0, 'inactive' => 0];
$tableReady = table_exists('chapter_resources');
$resourceRows = [];
if ($tableReady) {
    try {
        $resourceRows = q_all('SELECT id, chapter_key, subject_slug, category, resource_type, title, resource_url, resource_kind, is_active FROM chapter_resources ORDER BY subject_slug, chapter_key, category, id');
    } catch (Throwable $e) {
        error_log('AI Guardian Stage 1 scan failed: ' . $e->getMessage());
        $tableReady = false;
    }
}
$byChapter = [];
$seenUrls = [];
if ($tableReady) {
    foreach ($resourceRows as $row) {
        $summary['resources']++;
        if (!(int) ($row['is_active'] ?? 0)) $summary['inactive']++;
        $key = (string) $row['subject_slug'] . '|' . (string) $row['chapter_key'];
        $byChapter[$key][] = $row;
        $url = trim((string) ($row['resource_url'] ?? ''));
        if ($url === '' || str_starts_with($url, 'b2://')) continue;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $valid = filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array($scheme, ['https', 'http'], true)
            && $host !== '';
        if ($valid && in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'], true)) {
            $valid = (bool) preg_match('~(youtu\.be/|youtube\.com/(watch\?v=|embed/|shorts/|playlist\?list=))~i', $url);
        }
        if (!$valid) {
            $summary['invalid_links']++;
            $findings[] = ['level' => 'error', 'title' => 'Invalid resource URL', 'detail' => (string) $row['title'] . ' · ' . $url, 'chapter' => $key, 'id' => (int) $row['id']];
        } elseif ($scheme !== 'https') {
            $findings[] = ['level' => 'warning', 'title' => 'Non-HTTPS resource URL', 'detail' => (string) $row['title'] . ' uses HTTP.', 'chapter' => $key, 'id' => (int) $row['id']];
        }
        $normalized = strtolower(rtrim($url, '/'));
        if (isset($seenUrls[$normalized])) {
            $summary['duplicate_links']++;
            $findings[] = ['level' => 'warning', 'title' => 'Duplicate resource URL', 'detail' => (string) $row['title'] . ' shares a URL with resource #' . $seenUrls[$normalized] . '.', 'chapter' => $key, 'id' => (int) $row['id']];
        } else {
            $seenUrls[$normalized] = (int) $row['id'];
        }
    }
    foreach ($chapters as $chapter) {
        $key = $chapter['subject'] . '|' . $chapter['key'];
        $rows = $byChapter[$key] ?? [];
        $activeCategories = [];
        foreach ($rows as $row) {
            if ((int) ($row['is_active'] ?? 0) === 1) $activeCategories[(string) $row['category']] = true;
        }
        if (!$activeCategories) {
            $summary['empty_chapters']++;
            $findings[] = ['level' => 'error', 'title' => 'Chapter has no active resources', 'detail' => $chapter['subject'] . ' · ' . $chapter['name'], 'chapter' => $key, 'id' => 0];
        }
        foreach ($expected as $category => $label) {
            if (!isset($activeCategories[$category])) {
                $summary['missing_sections']++;
                $findings[] = ['level' => 'info', 'title' => 'Empty ' . $label . ' section', 'detail' => $chapter['subject'] . ' · ' . $chapter['name'], 'chapter' => $key, 'id' => 0];
            }
        }
    }
}
$PAGE_TITLE = 'AI Website Guardian · Admin';
$ADMIN = ['type' => 'guardian'];
require __DIR__ . '/_top.php';
?>
<div class="panel">
  <div class="panel-head"><h3>Website Guardian · Stage 1</h3><span class="pill pill-grey">READ-ONLY SCAN</span></div>
  <p class="muted">Scans the curriculum manifest and chapter resource records for empty chapters, missing resource sections, malformed URLs and duplicate links. This stage does not edit, hide, delete or publish anything.</p>
  <?php if (!$manifest || !$chapters): ?><div class="alert err">The curriculum manifest could not be read. No scan was performed.</div>
  <?php elseif (!$tableReady): ?><div class="alert err">The chapter_resources table is unavailable. Apply and verify the chapter-resource migration before scanning database resources.</div>
  <?php else: ?>
  <div class="dash-grid" style="grid-template-columns:repeat(auto-fit,minmax(145px,1fr))">
    <div class="kpi"><div class="eyebrow">Curriculum chapters</div><div class="k-val"><?= (int) $summary['chapters'] ?></div></div>
    <div class="kpi"><div class="eyebrow">Resource records</div><div class="k-val"><?= (int) $summary['resources'] ?></div></div>
    <div class="kpi"><div class="eyebrow">Empty chapters</div><div class="k-val"><?= (int) $summary['empty_chapters'] ?></div></div>
    <div class="kpi"><div class="eyebrow">Missing sections</div><div class="k-val"><?= (int) $summary['missing_sections'] ?></div></div>
    <div class="kpi"><div class="eyebrow">Invalid URLs</div><div class="k-val"><?= (int) $summary['invalid_links'] ?></div></div>
    <div class="kpi"><div class="eyebrow">Duplicate URLs</div><div class="k-val"><?= (int) $summary['duplicate_links'] ?></div></div>
  </div>
  <div class="row gap-s" style="flex-wrap:wrap;margin-top:14px">
    <span class="pill pill-grey"><?= (int) $summary['inactive'] ?> inactive records excluded from student view</span>
    <span class="pill pill-grey">External link reachability is not asserted</span>
  </div>
  <?php endif; ?>
</div>
<?php if ($tableReady && $manifest && $chapters): ?>
<div class="panel">
  <div class="panel-head"><h3>Scan findings</h3><span class="badge-count"><?= count($findings) ?> findings</span></div>
  <?php if (!$findings): ?><div class="empty">No structural resource issues were detected.</div>
  <?php else: foreach ($findings as $finding): ?>
    <div class="acc-row" style="align-items:flex-start;gap:12px">
      <span class="pill <?= $finding['level'] === 'error' ? 'pill-red' : ($finding['level'] === 'warning' ? 'pill-gold' : 'pill-grey') ?>"><?= e(strtoupper($finding['level'])) ?></span>
      <span class="nm"><strong><?= e($finding['title']) ?></strong><small class="muted" style="display:block;white-space:normal"><?= e($finding['detail']) ?></small></span>
      <?php if ($finding['id']): ?><span class="tiny muted">#<?= (int) $finding['id'] ?></span><?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</div>
<div class="panel">
  <div class="panel-head"><h3>Scanner limitations</h3></div>
  <ul class="muted">
    <li>URL checks validate structure and supported YouTube URL patterns; they do not prove a video is playable or chapter-relevant.</li>
    <li>Some categories may intentionally be empty. Findings are review prompts, not instructions to fill every section.</li>
    <li>Legacy playlist links embedded in the chapter page are not yet checked by this database scanner.</li>
  </ul>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
