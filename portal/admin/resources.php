<?php
/** Admin-only chapter resource manager. Supports external links and private B2 PDF uploads. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_once dirname(__DIR__, 2) . '/includes/b2-storage.php';
$ADMIN_USER = require_admin();

$groups = [
    'study_material' => ['label' => 'Study Material', 'types' => [
        'complete_notes' => 'Complete Notes', 'short_notes' => 'Short Notes',
        'ncert_guide' => 'NCERT Guide', 'diagrams' => 'Diagrams', 'formula_sheet' => 'Formula Sheet',
    ]],
    'lectures' => ['label' => 'Lectures', 'types' => [
        'topic_lecture' => 'Topic-wise Lectures', 'one_shot' => 'One-Shot',
        'full_course' => 'Full Chapter Course',
    ]],
    'practice' => ['label' => 'Practice', 'types' => [
        'dpp' => 'DPP', 'neet_mcqs' => 'NEET MCQs', 'chapter_test' => 'Chapter Tests',
    ]],
    'revision' => ['label' => 'Revision', 'types' => [
        'quick_revision' => 'Quick Revision', 'flashcards' => 'Flashcards',
        'important_questions' => 'Important Questions', 'mistake_book' => 'Mistake Book',
    ]],
];

$chapterKey = trim((string) ($_GET['resource_chapter_key'] ?? $_POST['resource_chapter_key'] ?? $_GET['chapter_key'] ?? $_POST['chapter_key'] ?? ''));
$subjectSlug = trim((string) ($_GET['resource_subject'] ?? $_POST['resource_subject'] ?? $_GET['subject'] ?? $_POST['subject_slug'] ?? ''));
if (!preg_match('/^[a-z0-9-]{3,100}$/', $chapterKey)
    || !in_array($subjectSlug, ['physics', 'chemistry', 'botany', 'zoology'], true)) {
    http_response_code(400); exit('A valid chapter and subject are required.');
}
$manifestPath = dirname(__DIR__, 2) . '/content/curriculum/neet-ug-2027-manifest.json';
$manifestRaw = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
$manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
$chapter = null;
foreach (($manifest['official_units'] ?? []) as $unit) {
    foreach (($unit['app_chapters'] ?? []) as $candidate) {
        // Chapter keys are globally unique. Resolve by key first; subject mappings
        // can differ between chapter-level and parent-unit curriculum definitions.
        if (($candidate['key'] ?? '') === $chapterKey) {
            $chapter = $candidate;
            break 2;
        }
    }
}
if (!$chapter) { http_response_code(404); exit('Chapter not found.'); }

if (!table_exists('chapter_resources')) {
    http_response_code(503);
    exit('The Chapter Resource Manager database migration has not been applied yet. Ask the administrator to review and approve migrations/20261227_add_chapter_resources.sql before enabling this page.');
}
$errors = [];
$editId = (int) ($_GET['edit'] ?? 0);
$editor = null;
if ($editId) {
    $editor = q_one('SELECT * FROM chapter_resources WHERE id = ? AND chapter_key = ? AND subject_slug = ?', [$editId, $chapterKey, $subjectSlug]);
    if (!$editor) { http_response_code(404); exit('Resource not found.'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? 'save');
    $id = (int) ($_POST['id'] ?? 0);
    $existing = $id ? q_one('SELECT * FROM chapter_resources WHERE id = ? AND chapter_key = ? AND subject_slug = ?', [$id, $chapterKey, $subjectSlug]) : null;
    if ($action === 'deactivate') {
        if ($existing) {
            db_update('chapter_resources', $id, ['is_active' => 0, 'updated_at' => now()]);
            flash('ok', 'Resource removed from the student chapter view.');
        }
        redirect('portal/admin/resources.php?resource_chapter_key=' . rawurlencode($chapterKey) . '&resource_subject=' . rawurlencode($subjectSlug));
    }
    $category = (string) ($_POST['category'] ?? '');
    $type = (string) ($_POST['resource_type'] ?? '');
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $url = trim((string) ($_POST['resource_url'] ?? ''));
    $kind = (string) ($_POST['resource_kind'] ?? 'link');
    $pdfUpload = $_FILES['resource_pdf'] ?? null;
    $hasPdfUpload = is_array($pdfUpload) && (int) ($pdfUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $sort = max(0, (int) ($_POST['sort_order'] ?? 0));
    if (!isset($groups[$category]) || !isset($groups[$category]['types'][$type])) $errors[] = 'Choose a valid category and resource type.';
    if ($title === '' || mb_strlen($title) > 180) $errors[] = 'Enter a title (up to 180 characters).';
    if (mb_strlen($description) > 1000) $errors[] = 'Description must be 1,000 characters or fewer.';
    if ($hasPdfUpload) {
        if ((int) ($pdfUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) $errors[] = 'The PDF upload did not complete. Please try again.';
        elseif ((int) ($pdfUpload['size'] ?? 0) < 1 || (int) $pdfUpload['size'] > 20 * 1024 * 1024) $errors[] = 'PDF files must be 20 MB or smaller.';
        elseif (!is_uploaded_file((string) ($pdfUpload['tmp_name'] ?? ''))) $errors[] = 'The uploaded file could not be verified.';
        else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo ? finfo_file($finfo, (string) $pdfUpload['tmp_name']) : '';
            if ($finfo) finfo_close($finfo);
            if ($detectedMime !== 'application/pdf') $errors[] = 'Only genuine PDF files are accepted.';
        }
        if ($url !== '') $errors[] = 'Choose either a PDF upload or an external URL, not both.';
    } elseif ($url === '' && !$existing) {
        $errors[] = 'Upload a PDF or enter an external resource URL.';
    } elseif ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true))) {
        $errors[] = 'Enter a valid HTTPS or HTTP resource URL.';
    } elseif ($url === '' && $existing) {
        $url = (string) ($existing['resource_url'] ?? '');
    }
    if (!in_array($kind, ['link', 'file'], true)) $errors[] = 'Choose Link or File.';
    if ($id && !$existing) $errors[] = 'The resource could not be found for this chapter.';
    if (!$errors && $hasPdfUpload) {
        try {
            $originalName = basename((string) ($pdfUpload['name'] ?? 'notes.pdf'));
            $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $originalName);
            $objectKey = 'resources/' . $subjectSlug . '/' . $chapterKey . '/' . bin2hex(random_bytes(12)) . '-' . trim((string) $safeName, '-');
            b2_upload_pdf((string) $pdfUpload['tmp_name'], $objectKey);
            $url = 'b2://' . $objectKey;
            $kind = 'file';
        } catch (Throwable $e) {
            error_log('Chapter PDF upload failed: ' . $e->getMessage());
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'The PDF could not be uploaded. Please try again.';
        }
    }
    if (!$errors) {
        $values = [
            'chapter_key' => $chapterKey, 'subject_slug' => $subjectSlug, 'category' => $category,
            'resource_type' => $type, 'title' => $title, 'description' => $description,
            'resource_url' => $url, 'resource_kind' => $kind, 'sort_order' => $sort,
            'is_active' => 1, 'updated_at' => now(),
        ];
        if ($existing) db_update('chapter_resources', $id, $values);
        else {
            $values['created_by'] = (int) $ADMIN_USER['id'];
            $values['created_at'] = now();
            db_insert('chapter_resources', $values);
        }
        flash('ok', $existing ? 'Resource updated.' : 'Resource added to this chapter.');
        redirect('portal/admin/resources.php?resource_chapter_key=' . rawurlencode($chapterKey) . '&resource_subject=' . rawurlencode($subjectSlug));
    }
    $editor = $_POST;
    $editId = $id;
}
$rows = q_all('SELECT * FROM chapter_resources WHERE chapter_key = ? AND subject_slug = ? ORDER BY is_active DESC, category, sort_order, id', [$chapterKey, $subjectSlug]);
$PAGE_TITLE = 'Chapter resources · Admin';
require __DIR__ . '/_top.php';
?>
<div class="panel">
  <div class="panel-head"><h3><?= e($chapter['name']) ?></h3><span class="pill pill-grey"><?= e(strtoupper($subjectSlug)) ?></span></div>
  <p class="muted">Manage resources shown inside this chapter's existing opening window. Changes affect only this chapter's resource list.</p>
  <a class="mini-link" href="<?= e(url('portal/admin/resources.php?resource_chapter_key=' . rawurlencode($chapterKey) . '&resource_subject=' . rawurlencode($subjectSlug) . '&new=1')) ?>">+ Add resource</a>
</div>
<?= flash_out('ok') ?>
<?php if ($errors): ?><div class="alert err"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($editId || isset($_GET['new']) || $editor !== null): ?>
<div class="card-form" style="margin-bottom:22px">
 <h3><?= $editId ? 'Edit resource' : 'Add chapter resource' ?></h3>
 <form method="post" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $editId ?>">
  <input type="hidden" name="chapter_key" value="<?= e($chapterKey) ?>"><input type="hidden" name="subject_slug" value="<?= e($subjectSlug) ?>">
  <label>Category<select class="field" name="category" required><?php foreach ($groups as $gk => $g): ?><option value="<?= e($gk) ?>" <?= ($editor['category'] ?? '') === $gk ? 'selected' : '' ?>><?= e($g['label']) ?></option><?php endforeach; ?></select></label>
  <label>Resource type<select class="field" name="resource_type" required><?php foreach ($groups as $gk => $g): ?><optgroup label="<?= e($g['label']) ?>"><?php foreach ($g['types'] as $tk => $tl): ?><option value="<?= e($tk) ?>" <?= ($editor['resource_type'] ?? '') === $tk ? 'selected' : '' ?>><?= e($tl) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
  <label>Title<input class="field" name="title" maxlength="180" required value="<?= e($editor['title'] ?? '') ?>" placeholder="e.g. Complete chapter notes"></label>
  <label>Description (optional)<textarea class="field" name="description" rows="2" maxlength="1000"><?= e($editor['description'] ?? '') ?></textarea></label>
  <label>Upload your own PDF (max 20 MB)<input class="field" name="resource_pdf" type="file" accept="application/pdf,.pdf"></label>
  <label>OR external resource URL<input class="field" name="resource_url" type="url" value="<?= e(str_starts_with((string) ($editor['resource_url'] ?? ''), 'b2://') ? '' : ($editor['resource_url'] ?? '')) ?>" placeholder="https://..."></label>
  <label>Resource kind<select class="field" name="resource_kind"><option value="link" <?= ($editor['resource_kind'] ?? 'link') === 'link' ? 'selected' : '' ?>>External link</option><option value="file" <?= ($editor['resource_kind'] ?? '') === 'file' ? 'selected' : '' ?>>File (opens directly)</option></select></label>
  <label>Display order<input class="field" name="sort_order" type="number" min="0" value="<?= (int) ($editor['sort_order'] ?? 0) ?>"></label>
  <p class="tiny muted">Upload a PDF directly to your private Backblaze bucket, or paste an external link. Uploaded PDFs are shown to signed-in students through temporary secure links. When editing, leave both fields empty to keep the current resource file.</p>
  <div class="row"><button class="btn btn-primary" type="submit">Save resource</button><a class="btn btn-ghost" href="<?= e(url('portal/admin/resources.php?resource_chapter_key=' . rawurlencode($chapterKey) . '&resource_subject=' . rawurlencode($subjectSlug))) ?>">Cancel</a></div>
 </form>
</div>
<?php endif; ?>
<div class="panel">
 <div class="panel-head"><h3>Resources for this chapter</h3><span class="badge-count"><?= count($rows) ?></span></div>
 <?php if (!$rows): ?><p class="muted">No resources have been added yet.</p><?php endif; ?>
 <?php foreach ($rows as $row): ?>
 <div class="acc-row" style="align-items:center;gap:12px">
  <span class="nm"><?= e($row['title']) ?><small class="muted" style="display:block"><?= e($groups[$row['category']]['label'] ?? $row['category']) ?> · <?= e($groups[$row['category']]['types'][$row['resource_type']] ?? $row['resource_type']) ?> · <?= e($row['resource_kind']) ?></small></span>
  <span class="pill <?= (int) $row['is_active'] ? 'pill-green' : 'pill-grey' ?>"><?= (int) $row['is_active'] ? 'LIVE' : 'HIDDEN' ?></span>
  <a class="mini-link" href="<?= e(url('portal/admin/resources.php?resource_chapter_key=' . rawurlencode($chapterKey) . '&resource_subject=' . rawurlencode($subjectSlug) . '&edit=' . (int) $row['id'])) ?>">Edit</a>
  <?php if ((int) $row['is_active']): ?><form method="post" onsubmit="return confirm('Hide this resource from students?')"><?= csrf_field() ?><input type="hidden" name="action" value="deactivate"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><input type="hidden" name="chapter_key" value="<?= e($chapterKey) ?>"><input type="hidden" name="subject_slug" value="<?= e($subjectSlug) ?>"><button class="mini-link danger" type="submit">Hide</button></form><?php endif; ?>
 </div>
 <?php endforeach; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
