<?php
/** Portal settings: hero text, brand strings, announcement, data tools. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$USER = require_admin();

$FIELDS = [
    'landing_h1' => ['Landing page headline', 'textarea', "Use \\n style line breaks"],
    'landing_sub' => ['Landing page sub-text', 'textarea', ''],
    'hero_title' => ['Roadmap headline (student home)', 'textarea', ''],
    'hero_sub' => ['Roadmap intro paragraph', 'textarea', ''],
    'price_tag' => ['Hero badge', 'text', ''],
    'cta_note' => ['Small note under the hero button', 'text', ''],
    'batch_label' => ['CTA band label', 'text', ''],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['act'] ?? '') === 'reseed') {
        require_once dirname(__DIR__, 2) . '/tools/seed.php';
        require_once dirname(__DIR__, 2) . '/tools/seed-questions.php';
        $log = [];
        seed_syllabus(false, $log);
        seed_questions(false, $log);
        $_SESSION['reseed_log'] = $log;
        flash('ok', 'Reseed finished — log shown below.');
        go('admin/settings.php');
    }
    if (($_POST['act'] ?? '') === 'save') {
        foreach (array_keys($FIELDS) as $k) {
            $v = (string) ($_POST[$k] ?? '');
            if (q_one('SELECT key_name FROM settings WHERE key_name = ?', [$k])) {
                q('UPDATE settings SET value = ? WHERE key_name = ?', [$v, $k]);
            } else {
                db_insert('settings', ['key_name' => $k, 'value' => $v]);
            }
        }
        flash('ok', 'Settings saved.');
        go('admin/settings.php');
    }
}
$vals = [];
foreach (q_all('SELECT * FROM settings') as $s) { $vals[$s['key_name']] = $s['value']; }
$counts = [];
foreach (['subjects', 'units', 'chapters', 'lectures', 'notes', 'questions', 'users'] as $t) {
    $counts[$t] = (int) q_val('SELECT COUNT(*) FROM ' . quote_ident($t));
}

$ADMIN = ['type' => ''];
require __DIR__ . '/_top.php';
?>
<div class="card-form">
  <h3 style="font-size:20px;margin-bottom:4px">Portal text</h3>
  <p class="muted tiny" style="margin-bottom:16px">The student-facing wording. Brand name and colours live in <code>config/config.php</code>.</p>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="act" value="save">
    <?php foreach ($FIELDS as $k => [$label, $type, $hint]): ?>
      <label><?= e($label) ?>
        <?php if ($type === 'textarea'): ?>
          <textarea class="field" name="<?= e($k) ?>" rows="3"><?= e($vals[$k] ?? '') ?></textarea>
        <?php else: ?>
          <input class="field" name="<?= e($k) ?>" value="<?= e($vals[$k] ?? '') ?>">
        <?php endif; ?>
        <?php if ($hint): ?><span class="tiny muted"><?= e($hint) ?></span><?php endif; ?>
      </label>
    <?php endforeach; ?>
    <div><button class="btn btn-primary" type="submit"><?= icon('check', 17) ?> Save text</button></div>
  </form>
</div>

<?= flash_out('ok', 'ok mt-m') ?>

<div class="panel">
  <div class="panel-head"><h3>Deployment notes</h3></div>
  <ul class="muted" style="margin:0;padding-left:20px;line-height:1.9">
    <li>Brand name, colours and support email: edit <code>config/config.php</code> → <b>brand</b> and <b>support_email</b>.</li>
    <li>Database credentials live in the same file (<b>db</b> block). Create the DB + user in cPanel first.</li>
    <li>Delete <code>install.php</code> from the server once the portal is set up. The lock file is
        <code>settings.install_lock</code> (<?= install_locked() ? 'present' : 'missing' ?>).</li>
    <li><code>storage/</code> and <code>assets/uploads/</code> must be writable (755, or 775 if the host needs it).</li>
    <li>Google sign-in: set <b>google.client_id</b> / <b>client_secret</b> and add the redirect URI
        <code><?= e(url('portal/auth/google-callback.php')) ?></code> in Google Cloud Console.</li>
  </ul>
</div>

<div class="panel">
  <div class="panel-head"><h3>Content inventory</h3></div>
  <div class="dash-grid">
    <?php foreach ($counts as $t => $n): ?>
      <div class="kpi" style="padding:16px 18px">
        <div class="k-top"><span class="eyebrow"><?= e(ucfirst($t)) ?></span><?= icon('layers', 18) ?></div>
        <div class="k-val" style="font-size:30px"><?= $n ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Reseed from the built-in NEET syllabus</h3></div>
  <p class="muted" style="margin-top:-6px">
    Adds any subject / unit / chapter / lecture / note that is missing from the shipped syllabus.
    It never deletes your edits — existing rows are only updated with fresh titles and links.
  </p>
  <form method="post" data-confirm="Add any missing syllabus rows? Your own edits are kept.">
    <?= csrf_field() ?><input type="hidden" name="act" value="reseed">
    <button class="btn btn-gold" type="submit"><?= icon('spark', 17) ?> Run syllabus reseed</button>
  </form>
  <?php if (isset($_SESSION['reseed_log'])): ?>
    <pre class="note-body" style="margin-top:14px;font-size:12.5px"><?= e(implode("\n", $_SESSION['reseed_log'])) ?></pre>
    <?php unset($_SESSION['reseed_log']); endif; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
