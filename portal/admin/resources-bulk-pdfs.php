<?php
/** Bulk manager for Chemistry and Physics PDF resource entries. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_admin();
if (!table_exists('chapter_resources')) { http_response_code(503); exit('The Chapter Resource Manager database migration has not been applied.'); }
function pdf_resource_where(): string { return "(resource_kind = 'file' OR resource_url LIKE 'b2://%' OR LOWER(resource_url) LIKE '%.pdf%')"; }
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 csrf_check(); $action = (string)($_POST['action'] ?? '');
 if ($action === 'hide_all') {
  db_exec("UPDATE chapter_resources SET is_active = 0, updated_at = ? WHERE subject_slug IN ('chemistry','physics') AND is_active = 1 AND " . pdf_resource_where(), [now()]);
  $notice = 'All active Chemistry and Physics PDF entries have been hidden.';
 } elseif ($action === 'restore_all') {
  db_exec("UPDATE chapter_resources SET is_active = 1, updated_at = ? WHERE subject_slug IN ('chemistry','physics') AND " . pdf_resource_where(), [now()]);
  $notice = 'All Chemistry and Physics PDF entries have been restored.';
 } elseif ($action === 'delete_all') {
  db_exec("DELETE FROM chapter_resources WHERE subject_slug IN ('chemistry','physics') AND " . pdf_resource_where());
  $notice = 'All Chemistry and Physics PDF entries have been deleted from the database. Stored B2 objects are not deleted.';
 }
}
$rows = q_all("SELECT id, subject_slug, chapter_key, resource_type, title, is_active FROM chapter_resources WHERE subject_slug IN ('chemistry','physics') AND " . pdf_resource_where() . " ORDER BY subject_slug, chapter_key, title");
$active = count(array_filter($rows, fn($r) => (int)$r['is_active'] === 1)); $hidden = count($rows) - $active;
$PAGE_TITLE = 'Bulk PDF Manager · Admin'; $ADMIN = ['type' => 'resource-links']; require __DIR__ . '/_top.php';
?>
<div class="panel">
 <div class="panel-head"><h3>Physics &amp; Chemistry PDF manager</h3><span class="pill pill-grey">BULK</span></div>
 <p class="muted">All PDF-type resource entries from Physics and Chemistry, across every chapter. Hide them together and restore them later, or delete their database entries.</p>
 <div class="dash-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="kpi"><div class="eyebrow">Total PDF entries</div><div class="k-val"><?= count($rows) ?></div></div>
  <div class="kpi"><div class="eyebrow">Visible to students</div><div class="k-val"><?= $active ?></div></div>
  <div class="kpi"><div class="eyebrow">Already hidden</div><div class="k-val"><?= $hidden ?></div></div>
 </div>
 <?php if ($notice): ?><div class="alert ok"><?= e($notice) ?></div><?php endif; ?>
 <div class="row gap-s" style="flex-wrap:wrap;margin-top:16px">
  <form method="post" onsubmit="return confirm('Hide EVERY Physics and Chemistry PDF entry from students? Records will be kept and can be restored.')"><?= csrf_field() ?><input type="hidden" name="action" value="hide_all"><button class="btn btn-primary" type="submit">Hide all PDFs</button></form>
  <form method="post" onsubmit="return confirm('Restore EVERY Physics and Chemistry PDF entry?')"><?= csrf_field() ?><input type="hidden" name="action" value="restore_all"><button class="btn btn-ghost" type="submit">Restore all PDFs</button></form>
  <form method="post" onsubmit="return confirm('Permanently delete ALL Physics and Chemistry PDF entries from the database? This cannot be undone. B2 files will remain stored.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_all"><button class="btn btn-ghost danger" type="submit">Delete all entries</button></form>
 </div>
</div>
<div class="panel"><div class="panel-head"><h3>All Physics and Chemistry PDF entries</h3><span class="badge-count"><?= count($rows) ?></span></div>
 <?php if (!$rows): ?><p class="muted">No Physics or Chemistry PDF resource entries found.</p><?php else: foreach ($rows as $row): ?>
 <div class="acc-row" style="align-items:center;gap:10px"><span class="nm"><?= e($row['title']) ?><small class="muted" style="display:block"><?= e(strtoupper($row['subject_slug'])) ?> · <?= e($row['chapter_key']) ?> · <?= e($row['resource_type']) ?></small></span><span class="pill <?= (int)$row['is_active'] ? 'pill-green' : 'pill-grey' ?>"><?= (int)$row['is_active'] ? 'VISIBLE' : 'HIDDEN' ?></span></div>
 <?php endforeach; endif; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>