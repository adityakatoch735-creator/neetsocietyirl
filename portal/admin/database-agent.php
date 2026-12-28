<?php
/**
 * Student Database Agent — Stage 1.
 * Read-only integrity checks. Never selects passwords, tokens, emails or names,
 * and never writes to student records.
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
$USER = require_admin();

$checks = [
    [
        'title' => 'Student accounts missing a name',
        'description' => 'Student records whose display name is blank.',
        'sql' => "SELECT COUNT(*) FROM users WHERE role = 'student' AND (name IS NULL OR TRIM(name) = '')",
    ],
    [
        'title' => 'Student accounts missing an email',
        'description' => 'Student records without an email address.',
        'sql' => "SELECT COUNT(*) FROM users WHERE role = 'student' AND (email IS NULL OR TRIM(email) = '')",
    ],
    [
        'title' => 'Unexpected account roles',
        'description' => 'Accounts whose role is not student or admin.',
        'sql' => "SELECT COUNT(*) FROM users WHERE role IS NULL OR role NOT IN ('student', 'admin')",
    ],
    [
        'title' => 'Unexpected account statuses',
        'description' => 'Accounts whose status is not active, blocked or pending.',
        'sql' => "SELECT COUNT(*) FROM users WHERE status IS NULL OR status NOT IN ('active', 'blocked', 'pending')",
    ],
    [
        'title' => 'Progress rows with no matching student',
        'description' => 'Chapter progress referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM chapter_progress p LEFT JOIN users u ON u.id = p.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Practice attempts with no matching student',
        'description' => 'Practice attempts referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM practice_attempts a LEFT JOIN users u ON u.id = a.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Bookmarks with no matching student',
        'description' => 'Bookmarks referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM bookmarks b LEFT JOIN users u ON u.id = b.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Study log rows with no matching student',
        'description' => 'Study activity referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM study_log l LEFT JOIN users u ON u.id = l.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Practice answers with no matching attempt',
        'description' => 'Answer rows referring to an attempt that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM practice_answers a LEFT JOIN practice_attempts p ON p.id = a.attempt_id WHERE p.id IS NULL',
    ],
    [
        'title' => 'Practice scores outside 0–100%',
        'description' => 'Attempts whose stored percentage is outside the expected range.',
        'sql' => 'SELECT COUNT(*) FROM practice_attempts WHERE score_pct < 0 OR score_pct > 100',
    ],
];

$results = [];
$totalIssues = 0;
foreach ($checks as $check) {
    $count = (int) q_val($check['sql']);
    $results[] = $check + ['count' => $count];
    $totalIssues += $count;
}

$ADMIN = ['type' => 'database-agent'];
require __DIR__ . '/_top.php';
?>
<div class="panel">
  <div class="panel-head">
    <div>
      <h3>Student Database Agent</h3>
      <p class="tiny muted">Stage 1 · Read-only integrity scan</p>
    </div>
    <span class="pill pill-grey">No changes made</span>
  </div>
  <p class="muted">This scanner checks student-account fields and links between student activity tables. It only reads aggregate counts; it does not display personal student details, passwords or authentication tokens.</p>
  <div class="dash-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-top:16px">
    <div class="kpi">
      <div class="k-top"><span class="eyebrow">Checks completed</span></div>
      <div class="k-val"><?= count($results) ?></div>
    </div>
    <div class="kpi">
      <div class="k-top"><span class="eyebrow">Potential issues</span></div>
      <div class="k-val"><?= $totalIssues ?></div>
      <div class="k-sub">Across all checks</div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Database integrity results</h3><span class="tiny muted">Scanned <?= e(date('d M Y, H:i')) ?></span></div>
  <?php foreach ($results as $r): ?>
    <div class="acc-row">
      <span class="status-dot <?= $r['count'] === 0 ? 'done' : 'progress' ?>"><?= icon($r['count'] === 0 ? 'check' : 'flag', 14) ?></span>
      <span class="nm">
        <b><?= e($r['title']) ?></b>
        <span class="tiny muted" style="display:block"><?= e($r['description']) ?></span>
      </span>
      <span class="badge-count"><?= (int) $r['count'] ?> found</span>
    </div>
  <?php endforeach; ?>
  <?php if ($totalIssues === 0): ?>
    <p class="tiny muted mt-m">No issues were detected by these checks. This does not prove every record is correct; it means these specific integrity checks passed.</p>
  <?php else: ?>
    <p class="tiny muted mt-m">These are potential issues, not automatic diagnoses. Review them before deciding whether any correction is appropriate.</p>
  <?php endif; ?>
</div>
<div class="panel">
  <div class="panel-head"><h3>Next stage</h3><span class="pill pill-gold">AI diagnosis not connected yet</span></div>
  <p class="muted">The next stage can add a locally hosted model to explain scan findings and draft repair plans. Any write operation will remain disabled until an admin reviews and approves a specific repair.</p>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
