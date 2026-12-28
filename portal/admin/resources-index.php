<?php
/** Central admin launcher for chapter resource links. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_admin();

$manifestPath = dirname(__DIR__, 2) . '/content/curriculum/neet-ug-2027-manifest.json';
$raw = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
$manifest = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($manifest) || !is_array($manifest['official_units'] ?? null)) {
    http_response_code(503);
    exit('The curriculum list is temporarily unavailable.');
}
$chapters = [];
foreach ($manifest['official_units'] as $unit) {
    foreach (($unit['app_chapters'] ?? []) as $chapter) {
        // Include subjects inherited from the parent unit as well as chapter-level mappings.
        $chapterSubjects = array_unique(array_merge(
            is_array($chapter['app_subjects'] ?? null) ? $chapter['app_subjects'] : [],
            is_array($unit['app_subjects'] ?? null) ? $unit['app_subjects'] : []
        ));
        foreach ($chapterSubjects as $slug) {
            if (!in_array($slug, ['physics', 'chemistry', 'botany', 'zoology'], true)) continue;
            $chapters[$slug][] = [
                'key' => (string) ($chapter['key'] ?? ''),
                'name' => (string) ($chapter['name'] ?? 'Untitled chapter'),
                'unit' => (string) ($unit['official_unit_name'] ?? ''),
            ];
        }
    }
}
$subjectLabels = ['physics' => 'Physics', 'chemistry' => 'Chemistry', 'botany' => 'Botany', 'zoology' => 'Zoology'];
$PAGE_TITLE = 'Resource Links · Admin';
$ADMIN = ['type' => 'resource-links'];
require __DIR__ . '/_top.php';
?>
<div class="panel">
 <div class="panel-head"><h3>Manage chapter resource links</h3><span class="pill pill-grey">ADMIN</span></div>
 <p class="muted">Choose a subject and chapter to add, edit, reorder, or hide the links students see in that chapter. You can paste direct PDF, YouTube, Google Drive, or website URLs.</p>
 <form method="get" action="<?= e(url('portal/admin/resources.php')) ?>" class="form">
  <label>Subject
   <select class="field" id="resource-subject" required>
    <option value="">Choose subject</option>
    <?php foreach ($subjectLabels as $slug => $label): ?>
     <option value="<?= e($slug) ?>"><?= e($label) ?></option>
    <?php endforeach; ?>
   </select>
  </label>
  <label>Chapter
   <select class="field" id="resource-chapter" name="resource_chapter_key" required disabled>
    <option value="">Choose a subject first</option>
   </select>
  </label>
  <input type="hidden" name="resource_subject" id="resource-subject-hidden" value="">
  <button class="btn btn-primary" type="submit"><?= icon('link', 17) ?> Open link manager</button>
 </form>
</div>
<div class="panel">
 <div class="panel-head"><h3>Bulk Physics &amp; Chemistry PDF manager</h3><span class="pill pill-grey">BULK</span></div>
 <p class="muted">View every Physics and Chemistry PDF resource across all chapters, then hide all, restore all, or delete all database entries in one action.</p>
 <a class="btn btn-primary" href="<?= e(url("portal/admin/resources-bulk-pdfs.php")) ?>">Open bulk PDF manager</a>
</div>
<div class="panel">
 <div class="panel-head"><h3>Repository PDF importer</h3><span class="pill pill-grey">ONE-CLICK</span></div>
 <p class="muted">After PDF files are committed to the GitHub resource library, click below to let Render copy them into Backblaze and assign them to the matching chapters. No phone upload required.</p>
 <a class="btn btn-primary" href="<?= e(url("portal/admin/resources-import.php")) ?>">Import PDFs from GitHub</a>
 <p><a class="mini-link danger" href="<?= e(url("portal/admin/resources-cleanup-imported.php")) ?>">Remove imported Chemistry PDF assignments</a></p>
</div>
<div class="panel">
 <div class="panel-head"><h3>How link management works</h3></div>
 <div class="acc-row"><span class="nm"><b>Add a link</b><small class="muted">Choose its section, title, URL and display order.</small></span></div>
 <div class="acc-row"><span class="nm"><b>Replace a destination</b><small class="muted">Edit the existing resource and paste the final PDF or lecture URL.</small></span></div>
 <div class="acc-row"><span class="nm"><b>Hide or restore visibility</b><small class="muted">Hide a link without deleting its record.</small></span></div>
</div>
<script>
(function () {
 const chapters = <?= json_encode($chapters, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
 const subject = document.getElementById('resource-subject');
 const chapter = document.getElementById('resource-chapter');
 const hidden = document.getElementById('resource-subject-hidden');
 subject.addEventListener('change', function () {
   const slug = this.value;
   hidden.value = slug;
   chapter.innerHTML = '<option value="">Choose chapter</option>';
   (chapters[slug] || []).forEach(function (item) {
     const option = document.createElement('option');
     option.value = item.key;
     option.textContent = item.name;
     chapter.appendChild(option);
   });
   chapter.disabled = !slug || !(chapters[slug] || []).length;
 });
})();
</script>
<?php require __DIR__ . '/_bottom.php'; ?>
