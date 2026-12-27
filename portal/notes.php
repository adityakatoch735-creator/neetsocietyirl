<?php
/** All short notes in one place — the "last 3 days before the exam" library. */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'notes';

$q = trim((string) ($_GET['q'] ?? ''));
$sub = (string) ($_GET['subject'] ?? '');
$onlyDone = !empty($_GET['done']);

$sql = 'SELECT n.*, c.name chap, c.code, c.subject_id, c.weightage, s.name sname, s.slug sslug, s.color scolor, s.icon sicon
        FROM notes n JOIN chapters c ON c.id = n.chapter_id JOIN subjects s ON s.id = c.subject_id WHERE 1=1';
$pr = [];
if ($sub) { $sql .= ' AND s.slug = ?'; $pr[] = $sub; }
if ($q !== '') { $sql .= ' AND (n.title LIKE ? OR n.body LIKE ? OR c.name LIKE ?)'; $pr = array_merge($pr, ["%$q%", "%$q%", "%$q%"]); }
$sql .= ' ORDER BY s.sort_order, c.sort_order';
$rows = q_all($sql, $pr);
$map = progress_map((int) $U['id']);
if ($onlyDone) {
    $rows = array_values(array_filter($rows, fn($r) => ($map[(int) $r['chapter_id']]['status'] ?? '') === 'done'));
}
$subjects = get_subjects();

$PAGE_TITLE = 'Short notes';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px">
  <div class="wrap">
    <h1 style="font-size:clamp(30px,6.4vw,50px)">Short notes</h1>
    <p class="lead muted mt-s" style="max-width:60ch">
      One note per chapter, written for the last week before the exam. Read the note, then the NCERT line you got wrong — not the whole chapter again.
    </p>

    <div class="panel mt-m"><div class="eyebrow">Updated syllabus</div><p class="muted">This library shows notes currently stored against existing database chapters. Browse the new NEET curriculum map for the updated syllabus structure; notes will be connected chapter-by-chapter after content review.</p><a class="mini-link" href="<?= e(url('portal/curriculum.php')) ?>">Browse updated chapter map <?= icon('arrow', 15) ?></a></div>

    <form method="get" class="row mt-l" style="gap:10px">
      <input class="field" name="q" value="<?= e($q) ?>" placeholder="Search: photosynthesis, buffer, SN1…" style="max-width:340px">
      <select class="field" name="subject" style="max-width:190px" data-autosubmit>
        <option value="">All subjects</option>
        <?php foreach ($subjects as $s): ?><option value="<?= e($s['slug']) ?>" <?= $sub === $s['slug'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
      </select>
      <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:14px;font-weight:600;color:var(--muted)">
        <input type="checkbox" name="done" value="1" <?= $onlyDone ? 'checked' : '' ?>> Only chapters I finished
      </label>
      <button class="btn btn-dark btn-sm"><?= icon('search', 16) ?> Search</button>
      <?php if ($q !== '' || $sub || $onlyDone): ?><a class="mini-link" href="?">Clear filters</a><?php endif; ?>
    </form>

    <p class="tiny muted mt-m"><?= count($rows) ?> note<?= count($rows) === 1 ? '' : 's' ?> found.</p>

    <?php foreach ($rows as $r): $nid = 'n' . (int) $r['id']; ?>
      <div class="panel" style="margin-top:14px">
        <div class="between" style="align-items:flex-start">
          <div style="flex:1;min-width:200px">
            <div class="row gap-s" style="margin-bottom:6px">
              <span class="pill" style="background:<?= e($r['scolor']) ?>18;color:<?= e(accent_text($r['scolor'])) ?>><?= e($r['sname']) ?></span>
              <span class="eyebrow"><?= e($r['code']) ?></span>
              <?php if (($map[(int) $r['chapter_id']]['status'] ?? '') === 'done'): ?>
                <span class="pill pill-green"><?= icon('check', 12) ?> DONE</span>
              <?php endif; ?>
            </div>
            <h3 style="font-size:20px"><?= e($r['title']) ?></h3>
            <div class="tiny muted"><?= e($r['chap']) ?><?php if (!empty($r['weightage'])): ?> · ~<?= round((float) $r['weightage'], 1) ?>% of the paper<?php endif; ?></div>
          </div>
          <div class="row gap-s">
            <?php if ($r['url']): ?><a class="btn btn-ghost btn-sm" href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><?= icon('external', 15) ?> PDF</a><?php endif; ?>
            <button class="btn btn-ghost btn-sm" data-note-open="<?= e($nid) ?>"><?= icon('book', 15) ?> Read</button>
            <button class="mini-link" data-open-chapter="<?= (int) $r['chapter_id'] ?>">Chapter →</button>
          </div>
        </div>
        <div id="<?= e($nid) ?>" class="note-body hide mt-m"><?= nl2br(e($r['body'])) ?></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><div class="empty mt-l">Nothing matches that search.</div><?php endif; ?>
  </div>
</main>
<script>
document.addEventListener('click', function (e) {
  const b = e.target.closest('[data-note-open]');
  if (!b) return;
  const el = document.getElementById(b.dataset.noteOpen);
  if (!el) return;
  el.classList.toggle('hide');
  b.innerHTML = el.classList.contains('hide') ? '<?= icon('book', 15) ?> Read' : '<?= icon('x', 15) ?> Hide';
});
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
