<?php
/** Imports repository-hosted original PDFs into private B2 and assigns them to chapters. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_once dirname(__DIR__, 2) . '/includes/b2-storage.php';
$ADMIN_USER = require_admin();

$root = dirname(__DIR__, 2);
$manifestFile = $root . '/content/resource-library/manifest.json';
$manifest = is_file($manifestFile) ? json_decode((string) file_get_contents($manifestFile), true) : null;
$items = is_array($manifest['items'] ?? null) ? $manifest['items'] : [];
$errors = [];
$messages = [];
$batchSize = 8;
$offset = max(0, (int) ($_GET['offset'] ?? 0));
$autoImport = (($_POST['auto'] ?? '0') === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $offset = max(0, (int) ($_POST['offset'] ?? 0));
    if (!table_exists('chapter_resources')) {
        $errors[] = 'The chapter_resources table is not available. Apply the chapter resources migration first.';
    } elseif (!$items) {
        $errors[] = 'The repository manifest has no PDF entries yet.';
    } else {
        $batch = array_slice($items, $offset, $batchSize);
        foreach ($batch as $entry) {
            $subject = (string) ($entry['subject_slug'] ?? '');
            $chapterKey = (string) ($entry['chapter_key'] ?? '');
            $category = (string) ($entry['category'] ?? '');
            $type = (string) ($entry['resource_type'] ?? '');
            $title = trim((string) ($entry['title'] ?? ''));
            $description = trim((string) ($entry['description'] ?? ''));
            $relative = (string) ($entry['file'] ?? '');
            $externalUrl = trim((string) ($entry['url'] ?? ''));
            $isExternalLink = $externalUrl !== '';
            if (!in_array($subject, ['chemistry'], true)
                || !preg_match('/^[a-z0-9-]{3,100}$/', $chapterKey)
                || !in_array($category, ['study_material','practice','revision'], true)
                || !preg_match('/^[a-z0-9_-]{2,60}$/', $type)
                || $title === '' || mb_strlen($title) > 180) {
                $errors[] = 'Skipped an invalid manifest entry: ' . htmlspecialchars($title ?: $relative, ENT_QUOTES, 'UTF-8');
                continue;
            }
            if ($isExternalLink) {
                if ($relative !== '' || !filter_var($externalUrl, FILTER_VALIDATE_URL)
                    || strtolower((string) parse_url($externalUrl, PHP_URL_SCHEME)) !== 'https'
                    || !in_array($type, ['ncert_guide'], true)) {
                    $errors[] = 'Skipped an invalid external resource link: ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                    continue;
                }
            } else {
                $isLibraryFile = (bool) preg_match('#^chemistry/[a-z0-9-]{3,100}/[A-Za-z0-9._ -]+\\.pdf$#', $relative);
                $isRootStudyPdf = (bool) preg_match('#^NEET_Society_Chemistry_Chapter[0-9]+_(Complete_Study_Pack|Short_Notes)\\.pdf$#', $relative);
                if (!$isLibraryFile && !$isRootStudyPdf) {
                    $errors[] = 'Skipped an invalid PDF manifest entry: ' . htmlspecialchars($title ?: $relative, ENT_QUOTES, 'UTF-8');
                    continue;
                }
                $fullPath = $isLibraryFile
                    ? $root . '/content/resource-library/' . $relative
                    : $root . '/' . $relative;
                $allowedRoot = realpath($isLibraryFile ? $root . '/content/resource-library/chemistry' : $root);
                $realFile = realpath($fullPath);
                if (!$allowedRoot || !$realFile || !str_starts_with($realFile, $allowedRoot . DIRECTORY_SEPARATOR)
                    || !is_file($realFile) || !is_readable($realFile)) {
                    $errors[] = 'Missing or unsafe repository file: ' . $relative;
                    continue;
                }
                if (filesize($realFile) < 8 || filesize($realFile) > 20 * 1024 * 1024) {
                    $errors[] = 'File size invalid (maximum 20 MB): ' . $relative;
                    continue;
                }
                $fh = fopen($realFile, 'rb');
                $signature = $fh ? fread($fh, 5) : '';
                if ($fh) fclose($fh);
                if ($signature !== '%PDF-') {
                    $errors[] = 'File is not a valid PDF: ' . $relative;
                    continue;
                }
            }
            try {
                if ($isExternalLink) {
                    $storedUrl = $externalUrl;
                    $resourceKind = 'link';
                } else {
                    $objectKey = 'resources/chemistry/' . $chapterKey . '/' . basename($relative);
                    b2_upload_pdf($realFile, $objectKey);
                    $storedUrl = 'b2://' . $objectKey;
                    $resourceKind = 'file';
                }
                $existing = q_one('SELECT id FROM chapter_resources WHERE chapter_key = ? AND subject_slug = ? AND title = ? LIMIT 1', [$chapterKey, $subject, $title]);
                $values = [
                    'chapter_key' => $chapterKey, 'subject_slug' => $subject,
                    'category' => $category, 'resource_type' => $type,
                    'title' => $title, 'description' => $description,
                    'resource_url' => $storedUrl, 'resource_kind' => $resourceKind,
                    'sort_order' => max(0, (int) ($entry['sort_order'] ?? 10)),
                    'is_active' => 1, 'updated_at' => now(),
                ];
                if ($existing) {
                    db_update('chapter_resources', (int) $existing['id'], $values);
                    $messages[] = 'Updated: ' . $title;
                } else {
                    $values['created_by'] = (int) ($ADMIN_USER['id'] ?? 0);
                    $values['created_at'] = now();
                    db_insert('chapter_resources', $values);
                    $messages[] = 'Assigned: ' . $title;
                }
            } catch (Throwable $e) {
                error_log('Repository PDF import failed for ' . $relative . ': ' . $e->getMessage());
                $detail = preg_replace('/[\\r\\n\\t]+/', ' ', $e->getMessage());
                $errors[] = 'Upload failed for ' . $title . ' — ' . substr((string) $detail, 0, 400);
            }
        }
        $offset += count($batch);
    }
}
$total = count($items);
$done = min($offset, $total);
$hasMore = $done < $total;
$PAGE_TITLE = 'Import repository PDFs · Admin';
require __DIR__ . '/_top.php';
?>
<div class="panel">
 <div class="panel-head"><h3>Import Chemistry PDF library</h3><span class="pill pill-grey">GITHUB → B2</span></div>
 <p class="muted">PDFs committed under <code>content/resource-library/</code> are copied by Render directly into your private Backblaze bucket and assigned to the chapter named in the repository manifest. Nothing is uploaded from your phone.</p>
 <div class="acc-row"><span class="nm"><b><?= (int) $total ?> PDFs in repository manifest</b><small class="muted"><?= (int) $done ?> processed in this import run · batches of <?= (int) $batchSize ?></small></span></div>
 <?php if ($errors): ?><div class="alert err"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
 <?php if ($messages): ?><div class="alert ok"><?php foreach ($messages as $message): ?><div><?= e($message) ?></div><?php endforeach; ?></div><?php endif; ?>
 <?php if ($hasMore): ?>
 <form method="post" class="form" id="repository-import-form">
  <?= csrf_field() ?>
  <input type="hidden" name="offset" value="<?= (int) $offset ?>">
  <input type="hidden" name="auto" value="1">
  <button class="btn btn-primary" type="submit"><?= $autoImport ? 'Continue importing…' : 'Start full PDF import' ?> (next <?= (int) min($batchSize, $total - $done) ?>)</button>
 </form>
 <?php elseif ($total > 0): ?>
 <p class="muted">All manifest entries have been processed. You can click the import button again after adding more PDFs to GitHub; existing entries are updated rather than duplicated.</p>
 <?php else: ?>
 <p class="muted">No PDFs are listed yet. Once the PDF files and manifest are committed to GitHub, they will appear here automatically after the next Render deployment.</p>
 <?php endif; ?>
 <?php if ($autoImport && $hasMore && !$errors): ?>
 <p class="muted">Import is continuing automatically in small batches. Keep this page open until it finishes.</p>
 <script>window.setTimeout(function(){var f=document.getElementById('repository-import-form');if(f)f.requestSubmit();},900);</script>
 <?php endif; ?>
 <p><a class="mini-link" href="<?= e(url('portal/admin/resources-index.php')) ?>">← Back to resource manager</a></p>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
