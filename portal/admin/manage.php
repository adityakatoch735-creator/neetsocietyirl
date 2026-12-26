<?php
/** Generic content manager: list + create/edit/delete for subjects, units, chapters, lectures, notes, questions, announcements. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_once dirname(__DIR__, 2) . '/includes/crud.php';
require_once dirname(__DIR__, 2) . '/includes/admin-types.php';
require_admin();

$type = (string) ($_GET['type'] ?? 'subjects');
$cfgAll = admin_types();
if (!isset($cfgAll[$type])) { redirect('portal/admin/index.php'); }
$CFG = $cfgAll[$type];
$TABLE = $CFG['table'];

$edit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$showNew = isset($_GET['new']);
$errors = [];

/* ---------- writes ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string) ($_POST['do'] ?? 'save');
    $id = (int) ($_POST['id'] ?? 0);
    if ($do === 'delete') {
        $done = $id ? cascade_delete($TABLE, $id) : [];
        flash('ok', 'Deleted' . cascade_label($done) . '.');
        redirect('portal/admin/manage.php?type=' . $type);
    }
    if ($do === 'duplicate') {
        $row = q_one('SELECT * FROM ' . quote_ident($TABLE) . ' WHERE id = ?', [$id]);
        if ($row) {
            unset($row['id']);
            foreach (['created_at', 'updated_at'] as $k) { if (isset($row[$k])) { $row[$k] = now(); } }
            if (isset($row['code'])) { $row['code'] = $row['code'] . '-copy'; }
            if (isset($row['title'])) { $row['title'] = $row['title'] . ' (copy)'; }
            if (isset($row['name'])) { $row['name'] = $row['name'] . ' (copy)'; }
            if ($TABLE === 'questions') { $row['subject_id'] = (int) q_val('SELECT subject_id FROM chapters WHERE id = ?', [$row['chapter_id']], 0); }
            db_insert($TABLE, $row);
            flash('ok', 'Duplicated.');
        }
        redirect('portal/admin/manage.php?type=' . $type);
    }
    $res = crud_apply($TABLE, $CFG['fields'], $_POST, $id ?: null, '');
    if (!$res['ok']) {
        $errors = $res['errors'];
        $edit = $edit ?: (int) ($_POST['id'] ?? 0);
        if (!$edit) { $showNew = true; }   // keep the create form open so the reason is visible
    } else {
        flash('ok', $TABLE === 'questions' ? 'Question saved.' : 'Saved.');
        redirect('portal/admin/manage.php?type=' . $type);
    }
}

/* ---------- filters ---------- */
$FILTER_LABELS = ['subject_id' => 'Subject', 'unit_id' => 'Unit', 'chapter_id' => 'Chapter', 'kind' => 'Kind'];
$where = '1=1';
$pr = [];
foreach ($CFG['filter'] ?? [] as $col => $opts) {
    $v = (int) ($_GET['by_' . $col] ?? 0);
    if ($v) { $where .= " AND $col = ?"; $pr[] = $v; }
}
$cap = 400;
$rows = q_all('SELECT * FROM ' . quote_ident($TABLE) . " WHERE $where ORDER BY {$CFG['order']} LIMIT $cap", $pr);

/* counts of child records, e.g. chapters per unit */
$counts = [];
foreach ($CFG['count'] ?? [] as $childTable => $childCol) {
    foreach (q_all("SELECT $childCol k, COUNT(*) n FROM " . quote_ident($childTable) . " GROUP BY $childCol") as $r) {
        $counts[$childTable][(int) $r['k']] = (int) $r['n'];
    }
}
$rowById = [];
foreach ($rows as $r) { $rowById[(int) $r['id']] = $r; }
$editor = $edit && isset($rowById[$edit]) ? $rowById[$edit] : ($showNew ? [] : null);
if ($errors && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // keep whatever the admin just typed in the fields instead of wiping the form
    $post = $_POST;
    unset($post['csrf'], $post['do']);
    $editor = array_merge(is_array($editor) ? $editor : [], $post);
}
$chSubject = [];
foreach (q_all('SELECT id, subject_id FROM chapters') as $c) { $chSubject[(int) $c['id']] = (int) $c['subject_id']; }

$ADMIN = ['type' => $type];
require __DIR__ . '/_top.php';
?>
<div class="toolbar">
  <div class="row gap-s">
    <?php foreach ($CFG['filter'] ?? [] as $col => $opts):
      $cur = (int) ($_GET['by_' . $col] ?? 0); ?>
      <form method="get" class="row gap-s">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <label style="text-transform:none;letter-spacing:0;font-size:13px;font-weight:700;color:var(--muted)"><?= e($FILTER_LABELS[$col] ?? ucfirst(str_replace('_', ' ', $col))) ?></label>
        <select class="field" name="by_<?= e($col) ?>" style="max-width:280px" data-autosubmit onchange="this.form.submit()">
          <option value="0">All</option>
          <?php foreach ($opts as $k => $l): ?><option value="<?= (int) $k ?>" <?= $cur === (int) $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </form>
    <?php endforeach; ?>
    <span class="badge-count"><?= count($rows) ?> shown<?= count($rows) >= 400 ? ' (first 400)' : '' ?></span>
  </div>
  <a class="btn btn-primary" href="?type=<?= e($type) ?>&new=1"><?= icon('plus', 17) ?> Add new</a>
</div>

<?= flash_out('ok') ?>

<?php if ($editor !== null): ?>
  <div class="card-form" style="margin-bottom:22px;border:1.5px solid var(--wine);background:linear-gradient(180deg,#fff,#fffaf6)">
    <div class="between" style="margin-bottom:14px">
      <h3 style="font-size:20px"><?= $edit ? 'Edit ' . strtolower($CFG['single'] ?? rtrim(strtolower($CFG['title']), 's')) . ' #' . (int) $edit : 'Add new ' . strtolower($CFG['single'] ?? rtrim(strtolower($CFG['title']), 's')) ?></h3>
      <a class="mini-link" href="?type=<?= e($type) ?>"><?= icon('x', 15) ?> close</a>
    </div>
    <?php if ($errors): ?><div class="alert err"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="save">
      <input type="hidden" name="id" value="<?= (int) $edit ?>">
      <?= crud_form_fields($CFG['fields'], $editor) ?>
      <div class="row">
        <button class="btn btn-primary" type="submit"><?= icon('check', 17) ?> <?= $edit ? 'Save changes' : 'Create' ?></button>
        <a class="btn btn-ghost" href="?type=<?= e($type) ?>">Cancel</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="tbl-scroll">
  <table class="tbl">
    <thead>
      <tr>
        <?php if (!empty($CFG['filter']['subject_id']) || $type === 'chapters'): ?><th>Subject</th><?php endif; ?>
        <?php foreach ($CFG['list'] as $k => $l): ?><th><?= e($l) ?></th><?php endforeach; ?>
        <?php foreach ($CFG['count'] ?? [] as $ct => $cc): ?><th><?= e(ucfirst($ct)) ?></th><?php endforeach; ?>
        <th style="text-align:right">Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <?php if (in_array($type, ['chapters', 'lectures', 'notes', 'questions'], true)):
          $sid = (int) ($r['subject_id'] ?? $chSubject[(int) $r['chapter_id']] ?? 0);
          $sname = $sid ? (string) q_val('SELECT name FROM subjects WHERE id = ?', [$sid]) : '—'; ?>
          <td><span class="pill pill-grey"><?= e($sname) ?></span></td>
        <?php endif; ?>
        <?php foreach (array_keys($CFG['list']) as $k):
          $v = (string) ($r[$k] ?? '');
          if ($k === 'is_active' || $k === 'is_public' || $k === 'is_premium') {
              echo '<td>' . ((int) $v ? '<span class="pill pill-green">YES</span>' : '<span class="pill pill-grey">no</span>') . '</td>';
          } elseif ($k === 'created_at') {
              echo '<td class="tiny muted">' . e(time_ago($v)) . '</td>';
          } else {
              $short = mb_strlen($v) > 74 ? mb_substr($v, 0, 74) . '…' : $v;
              echo '<td' . ($k === 'question' || $k === 'name' || $k === 'title' ? ' style="font-weight:600"' : '') . '>'
                 . ($k === 'correct_option' ? '<b>' . e('ABCD'[(int) $v] ?? '?') . '</b>' : e($short)) . '</td>';
          }
        endforeach; ?>
        <?php foreach ($CFG['count'] ?? [] as $ct => $cc): ?>
          <td><span class="badge-count"><?= $counts[$ct][(int) $r['id']] ?? 0 ?></span></td>
        <?php endforeach; ?>
        <td>
          <div class="table-actions" style="justify-content:flex-end">
            <a class="mini-link" href="?type=<?= e($type) ?>&edit=<?= (int) $r['id'] ?>"><?= icon('edit', 14) ?> Edit</a>
            <?php if ($type === 'chapters'): ?>
              <a class="mini-link" href="?type=lectures&by_chapter_id=<?= (int) $r['id'] ?>">Videos</a>
              <a class="mini-link" href="?type=questions&by_chapter_id=<?= (int) $r['id'] ?>">MCQs</a>
            <?php endif; ?>
            <?php if ($type === 'questions'): ?>
              <a class="mini-link" href="bulk.php?chapter=<?= (int) $r['chapter_id'] ?>">Bulk add</a>
            <?php endif; ?>
            <?= crud_delete_button('manage.php?type=' . $type, (int) $r['id'], 'Delete', cascade_count($TABLE, (int) $r['id'])) ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="9"><div class="empty">Nothing here yet<?= !empty($_GET['by_subject_id']) || !empty($_GET['by_chapter_id']) ? ' for this filter' : '' ?>.</div></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($type === 'questions'): ?>
  <div class="panel">
    <div class="panel-head"><h3>Add many questions at once</h3><a class="btn btn-gold btn-sm" href="bulk.php"><?= icon('plus', 16) ?> Bulk paste tool</a></div>
    <p class="muted" style="margin-top:-6px">Paste a whole chapter's question set in plain text instead of filling 30 forms.</p>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
