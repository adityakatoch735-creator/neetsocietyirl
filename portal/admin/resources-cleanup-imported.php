<?php
/** Admin-only cleanup for repository-imported Chemistry PDF assignments. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_admin();

if (!table_exists('chapter_resources')) {
    http_response_code(503);
    exit('The chapter_resources table is not available.');
}
$root = dirname(__DIR__, 2);
$manifestFile = $root . '/content/resource-library/manifest.json';
$manifest = is_file($manifestFile) ? json_decode((string) file_get_contents($manifestFile), true) : null;
$items = is_array($manifest['items'] ?? null) ? $manifest['items'] : [];
$targets = [];
foreach ($items as $entry) {
    $subject = (string) ($entry['subject_slug'] ?? '');
    $chapterKey = (string) ($entry['chapter_key'] ?? '');
    $relative = (string) ($entry['file'] ?? '');
    if ($subject !== 'chemistry'
        || !preg_match('/^[a-z0-9-]{3,100}$/', $chapterKey)
        || !preg_match('#^chemistry/[a-z0-9-]{3,100}/[A-Za-z0-9._-]+\.pdf$#', $relative)) {
        continue;
    }
    $targets[] = [
        'chapter_key' => $chapterKey,
        'resource_url' => 'b2://resources/chemistry/' . $chapterKey . '/' . basename($relative),
        'title' => (string) ($entry['title'] ?? basename($relative)),
    ];
}
$targets = array_values(array_unique($targets, SORT_REGULAR));
$activeCount = 0;
foreach ($targets as $target) {
    $row = q_one(
        'SELECT id FROM chapter_resources WHERE subject_slug = ? AND chapter_key = ? AND resource_url = ? AND is_active = 1 LIMIT 1',
        ['chemistry', $target['chapter_key'], $target['resource_url']]
    );
    if ($row) $activeCount++;
}
$messages = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $removed = 0;
    foreach ($targets as $target) {
        $row = q_one(
            'SELECT id FROM chapter_resources WHERE subject_slug = ? AND chapter_key = ? AND resource_url = ? AND is_active = 1 LIMIT 1',
            ['chemistry', $target['chapter_key'], $target['resource_url']]
        );
        if ($row) {
            db_update('chapter_resources', (int) $row['id'], ['is_active' => 0, 'updated_at' => now()]);
            $removed++;
        }
    }
    $messages[] = $removed . ' repository-imported Chemistry PDF assignment(s) hidden from student chapter pages.';
    $activeCount = 0;
}
$PAGE_TITLE = 'Remove imported PDF assignments · Admin';
require __DIR__ . '/_top.php';
?>
<div class="panel">
 <div class="panel-head"><h3>Remove repository PDF assignments</h3><span class="pill pill-grey">ADMIN</span></div>
 <p class="muted">This hides only the Chemistry resource records created by the GitHub PDF importer, matching their exact Backblaze object paths. Other chapter resources are left untouched. The files in Backblaze and GitHub are not deleted.</p>
 <?php foreach ($messages as $message): ?><div class="alert ok"><?= e($message) ?></div><?php endforeach; ?>
 <div class="acc-row"><span class="nm"><b><?= (int) $activeCount ?> active imported assignments found</b><small class="muted"><?= count($targets) ?> manifest PDF entries checked</small></span></div>
 <?php if ($activeCount > 0): ?>
 <form method="post" class="form" onsubmit="return confirm('Hide all <?= (int) $activeCount ?> matching imported Chemistry PDF assignments from students?')">
  <?= csrf_field() ?>
  <button class="btn btn-danger" type="submit">Hide all imported PDF assignments</button>
 </form>
 <?php else: ?><p class="muted">No active matching imported assignments remain.</p><?php endif; ?>
 <p><a class="mini-link" href="<?= e(url('portal/admin/resources-index.php')) ?>">← Back to resource manager</a></p>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
