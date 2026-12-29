<?php
/**
 * Bulk MCQ entry: paste a whole chapter's questions in plain text.
 * Accepted shape (blank line between questions, extra lines ignored):
 *
 *   1. Question text here?
 *   (A) option one
 *   (B) option two
 *   (C) option three
 *   (D) option four
 *   Ans: B
 *   Why: because ...
 *   Src: NEET 2019
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
$USER = require_admin();
$chapters = q_all('SELECT c.id, c.code, c.name, s.name sname FROM chapters c JOIN subjects s ON s.id = c.subject_id ORDER BY s.sort_order, c.sort_order');
$sel = (int) ($_POST['chapter_id'] ?? $_GET['chapter'] ?? 0);

// Repository-backed PYQ batches. Only files inside content/pyq-bank are exposed;
// the admin still chooses the destination chapter before importing.
$bankRoot = dirname(__DIR__, 2) . '/content/pyq-bank';
$batchFiles = glob($bankRoot . '/*/*.txt') ?: [];
$batchOptions = [];
$batchPayload = '';
$batchFile = basename((string) ($_GET['batch'] ?? ''));
foreach ($batchFiles as $path) {
    $name = basename($path);
    $batchOptions[$name] = substr($path, strlen($bankRoot) + 1);
    if ($batchFile !== '' && $name === $batchFile && realpath($path) && str_starts_with(realpath($path), realpath($bankRoot) . DIRECTORY_SEPARATOR)) {
        $batchPayload = (string) file_get_contents($path);
    }
}

$parsed = [];
$errors = [];
$made = 0;

/** Collapse whitespace so a pasted duplicate still matches the stored one. */
function norm_question(string $q): string
{
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $q) ?? ''));
}

function parse_questions(string $text): array
{
    $blocks = preg_split('/\n\s*\n/', $text);
    $out = [];
    foreach ($blocks as $b) {
        $b = trim($b);
        if ($b === '') { continue; }
        $lines = preg_split('/\r?\n/', $b);
        $q = ['question' => '', 'opts' => [], 'correct' => null, 'explanation' => '', 'source' => '', 'code' => '', 'difficulty' => 'Intermediate', 'importance' => 'Standard', 'verification' => 'Unverified', 'source_url' => ''];
        foreach ($lines as $ln) {
            $t = trim($ln);
            if ($t === '') { continue; }
            if (preg_match('/^\(?\s*([A-D])\s*\)?\s*[:.)]\s*(.+)$/iu', $t, $m)) {
                $q['opts'][strtoupper($m[1])] = trim($m[2]);
                continue;
            }
            if (preg_match('/^(ans|answer|correct|key)\s*[:.)]\s*([A-D1-4])\b/iu', $t, $m)) {
                $k = strtoupper($m[2]);
                $q['correct'] = ctype_digit($k) ? (int) $k : array_search($k, ['A', 'B', 'C', 'D'], true);
                continue;
            }
            if (preg_match('/^(why|explanation|sol|solution|exp)\s*[:.)]\s*(.+)$/iu', $t, $m)) {
                $q['explanation'] = trim($m[2]);
                continue;
            }
            if (preg_match('/^(diff|difficulty|level)\\s*[:.)]\\s*(easy|intermediate|medium|difficult|hard)\\b/iu', $t, $m)) {
                $level = strtolower($m[2]);
                $q['difficulty'] = $level === 'easy' ? 'Easy' : (in_array($level, ['difficult', 'hard'], true) ? 'Difficult' : 'Intermediate');
                continue;
            }
            if (preg_match('/^(importance|priority)\\s*[:.)]\\s*(high|medium|standard)\\b/iu', $t, $m)) { $q['importance'] = ucfirst(strtolower($m[2])); continue; }
            if (preg_match('/^(verify|verification|answercheck)\\s*[:.)]\\s*(official key|cross-checked|unverified)\\b/iu', $t, $m)) { $v = strtolower($m[2]); $q['verification'] = $v === 'official key' ? 'Official key' : ($v === 'cross-checked' ? 'Cross-checked' : 'Unverified'); continue; }
            if (preg_match('/^(url|sourceurl)\\s*[:.)]\\s*(https?:\\/\\/\\S+)/iu', $t, $m)) { $q['source_url'] = trim($m[2]); continue; }
            if (preg_match('/^(code|paper|booklet)\\s*[:.)]\\s*(.+)$/iu', $t, $m)) {
                $q['code'] = trim($m[2]);
                continue;
            }
            if (preg_match('/^(src|source|year|from)\s*[:.)]\s*(.+)$/iu', $t, $m)) {
                $q['source'] = trim($m[2]);
                continue;
            }
            if ($q['question'] === '') {
                $q['question'] = preg_replace('/^\d+[.)\s]+/', '', $t);
            } elseif (!$q['opts']) {
                $q['question'] .= ' ' . $t;
            }
        }
        if ($q['question'] !== '') { $out[] = $q; }
    }
    return $out;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sel = (int) ($_POST['chapter_id'] ?? 0);
    $raw = (string) ($_POST['payload'] ?? '');
    $parsed = parse_questions($raw);
    if (!$sel) { $errors[] = 'Choose the chapter these questions belong to.'; }
    if (!$parsed) { $errors[] = 'Nothing usable found. Each question needs a question line and A/B/C/D options.'; }
    $ch = q_one('SELECT * FROM chapters WHERE id = ?', [$sel]);
    if (!$errors && $ch) {
        foreach ($parsed as $i => $q) {
            $opts = $q['opts'];
            foreach (['A', 'B', 'C', 'D'] as $k) {
                if (!isset($opts[$k])) { $errors[] = 'Q' . ($i + 1) . ' is missing option ' . $k; }
            }
            if ($q['correct'] === null || $q['correct'] < 0 || $q['correct'] > 3) {
                $errors[] = 'Q' . ($i + 1) . ' has no valid "Ans: A/B/C/D" line';
            }
        }
        if (!$errors) {
            /* duplicate handling: 'skip' (default) ignores a question whose text
               already exists for this chapter; 'add' inserts it regardless. */
            $mode = ((string) ($_POST['dupe'] ?? 'skip') === 'add') ? 'add' : 'skip';
            $seen = [];
            foreach (q_all('SELECT question FROM questions WHERE chapter_id = ?', [$sel]) as $ex) {
                $seen[norm_question((string) $ex['question'])] = true;
            }
            $skipped = 0;
            foreach ($parsed as $q) {
                $k = norm_question($q['question']);
                if ($mode === 'skip' && isset($seen[$k])) { $skipped++; continue; }
                $seen[$k] = true;
                db_insert('questions', [
                    'chapter_id' => $sel, 'subject_id' => (int) $ch['subject_id'],
                    'question' => $q['question'],
                    'option_a' => $q['opts']['A'], 'option_b' => $q['opts']['B'],
                    'option_c' => $q['opts']['C'], 'option_d' => $q['opts']['D'],
                    'correct_option' => (int) $q['correct'], 'explanation' => $q['explanation'],
                    'pyq_year' => $q['source'] ?: 'Added by admin', 'pyq_code' => $q['code'],
                    'difficulty' => $q['difficulty'], 'importance' => $q['importance'],
                    'verification_status' => $q['verification'], 'source_url' => $q['source_url'], 'is_active' => 1, 'created_at' => now(),
                ]);
                $made++;
            }
            flash('ok', "$made questions added to " . $ch['name'] . '.'
                . ($skipped ? " $skipped duplicate" . ($skipped === 1 ? '' : 's') . ' skipped.' : ''));
            go('admin/manage.php?type=questions&by_chapter_id=' . $sel);
        }
    }
}

$sample = "1. Which of the following is the correct systematic IUPAC name for (CH3)2CH-CH2-OH?\n"
        . "(A) 2-methylpropan-1-ol\n(B) 1-hydroxy-2-methylpropane\n(C) butan-2-ol\n(D) 2-methylpropan-2-ol\n"
        . "Ans: A\nWhy: The -CH2OH carbon is C-1; the longest chain carrying it has 3 carbons with a methyl at C-2.\nSrc: Demo example\nDiff: Easy\nImportance: Standard\nVerify: Unverified\n\n"
        . "2. The pH of a 10^-8 M HCl solution is approximately:\n(A) 8\n(B) 7\n(C) 6.98\n(D) 2\n"
        . "Ans: C\nWhy: Water's own 10^-7 M H+ dominates at this dilution, so pH stays just below 7.\nSrc: NEET Pattern\nDiff: Intermediate\nImportance: Standard\nVerify: Unverified";

$ADMIN = ['type' => 'questions'];
require __DIR__ . '/_top.php';
?>
<div class="card-form">
  <div class="panel-head"><h3>Load a committed PYQ batch</h3></div>
  <form method="get" class="form" style="margin-bottom:18px">
    <label>Batch file
      <select class="field" name="batch" required>
        <option value="">— choose a repository batch —</option>
        <?php foreach ($batchOptions as $file => $relative): ?>
          <option value="<?= e($file) ?>" <?= $batchFile === $file ? 'selected' : '' ?>><?= e($relative) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <input type="hidden" name="chapter" value="<?= (int) $sel ?>">
    <button class="btn btn-ghost" type="submit">Load batch into editor</button>
    <div class="tiny muted">Loading only fills the editor. Nothing is added to the live question bank until you review the chapter and press “Parse and add”.</div>
  </form>
  <?php if ($batchPayload !== ''): ?><div class="alert ok">Batch loaded: <?= e($batchOptions[$batchFile] ?? $batchFile) ?>. Select the correct destination chapter below, review the questions, then import.</div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <div class="form-2">
      <label>Chapter
        <select class="field" name="chapter_id" required>
          <option value="">— choose a chapter —</option>
          <?php foreach ($chapters as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $sel === (int) $c['id'] ? 'selected' : '' ?>>
              <?= e($c['sname'] . ' ' . $c['code'] . ' — ' . $c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>What happens to duplicates
        <select class="field" name="dupe">
          <option value="skip" <?= (($_POST['dupe'] ?? 'skip') === 'skip' ? 'selected' : '') ?>>Skipped — text already exists</option>
          <option value="add" <?= (($_POST['dupe'] ?? '') === 'add' ? 'selected' : '') ?>>Added anyway</option>
        </select>
      </label>
    </div>
    <label>Paste your questions
      <textarea class="field" name="payload" rows="16" placeholder="<?= e($sample) ?>" style="min-height:320px;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13.5px"><?= e((string) ($_POST['payload'] ?? $batchPayload)) ?></textarea>
    </label>
    <div class="tiny muted">
      Separate questions with a blank line. Lines starting <b>(A)…(D)</b> are options, <b>Ans:</b> is the key,
      <b>Why:</b> is the explanation, <b>Src:</b> is the exam/year, <b>Code:</b> is the paper/booklet code, and <b>Diff:</b> is Easy/Intermediate/Difficult. <b>Importance:</b> High/Medium/Standard, <b>Verify:</b> Official key/Cross-checked/Unverified, and <b>URL:</b> original source link. Numbering is optional.
    </div>
    <?php if ($errors): ?><div class="alert err"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>
    <div class="row">
      <button class="btn btn-primary" type="submit"><?= icon('check', 17) ?> Parse and add</button>
      <button class="btn btn-ghost" type="button" onclick="document.querySelector('[name=payload]').value=document.getElementById('sample').value"><?= icon('spark', 17) ?> Load example</button>
      <a class="btn btn-ghost" href="manage.php?type=questions">Back to question list</a>
    </div>
  </form>
</div>

<div id="sample" class="note-body hide"><?= e($sample) ?></div>

<div class="panel">
  <div class="panel-head"><h3>Format at a glance</h3></div>
  <pre class="note-body" style="white-space:pre-wrap;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px"><?= e($sample) ?></pre>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
