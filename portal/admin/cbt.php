<?php
require_once dirname(__DIR__, 2) . '/includes/cbt.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
$USER = require_admin();
cbt_ensure_schema();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $count = max(1, min(200, (int) ($_POST['question_count'] ?? 45)));
        $minutes = max(1, min(240, (int) ($_POST['duration_minutes'] ?? 60)));
        $attempts = max(1, min(5, (int) ($_POST['max_attempts'] ?? 1)));
        $subject = $subjectId === 0 ? ['id' => 0] : q_one('SELECT id FROM subjects WHERE id = ?', [$subjectId]);
        $available = $subjectId === 0 ? (int) q_val('SELECT COUNT(*) FROM questions WHERE is_active = 1', [], 0) : (int) q_val('SELECT COUNT(*) FROM questions WHERE subject_id = ? AND is_active = 1', [$subjectId], 0);
        if (mb_strlen($title) < 4) $error = 'Enter an examination title with at least 4 characters.';
        elseif (!$subject) $error = 'Choose a valid subject.';
        elseif ($available < $count) $error = 'This subject currently has only ' . $available . ' active questions; add more before publishing a ' . $count . '-question examination.';
        else {
            db_insert('cbt_exams', [
                'title' => $title, 'subject_id' => $subjectId, 'question_count' => $count,
                'duration_secs' => $minutes * 60, 'max_attempts' => $attempts,
                'marks_correct' => 4, 'marks_wrong' => -1, 'is_active' => 1,
                'created_by' => (int) $USER['id'], 'created_at' => now(),
            ]);
            flash('ok', 'Examination published. Students can now see it in CBT 2.0.');
            redirect('portal/admin/cbt.php');
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['exam_id'] ?? 0);
        $exam = q_one('SELECT id, is_active FROM cbt_exams WHERE id = ?', [$id]);
        if ($exam) q('UPDATE cbt_exams SET is_active = ? WHERE id = ?', [(int) !$exam['is_active'], $id]);
        flash('ok', 'Examination availability updated.');
        redirect('portal/admin/cbt.php');
    }
}
$subjects = get_subjects();
$exams = q_all("SELECT e.*, COALESCE(s.name, 'Full NEET · Mixed') AS subject_name FROM cbt_exams e LEFT JOIN subjects s ON s.id = e.subject_id ORDER BY e.id DESC");
$ADMIN = ['type' => 'cbt'];
require __DIR__ . '/_top.php';
?>
<style>
.cbt-admin-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px}
.cbt-admin-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:20px}
@media(max-width:760px){.cbt-admin-grid{grid-template-columns:1fr}}
</style>
<?= flash_out('ok') ?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<div class="cbt-admin-grid">
  <section class="cbt-admin-card">
    <div class="eyebrow red">EXAM BUILDER</div><h2>Publish a timed examination</h2>
    <p class="muted">Questions are drawn randomly from the active subject bank when a student begins. Each attempt gets a fixed question and option order.</p>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <label>Examination title<input class="field" name="title" required minlength="4" maxlength="180" placeholder="e.g. NEET Biology Unit Test 01"></label>
      <label>Subject<select class="field" name="subject_id" required><option value="">Choose subject</option><option value="0">Full NEET · All subjects</option><?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?> · <?= (int) q_val('SELECT COUNT(*) FROM questions WHERE subject_id = ? AND is_active = 1', [(int) $s['id']], 0) ?> active questions</option><?php endforeach; ?></select></label>
      <div class="form-2">
        <label>Questions<input class="field" type="number" name="question_count" value="180" min="1" max="200" required></label>
        <label>Duration (minutes)<input class="field" type="number" name="duration_minutes" value="200" min="1" max="240" required></label>
      </div>
      <label>Allowed attempts<select class="field" name="max_attempts"><option value="1">1 attempt</option><option value="2">2 attempts</option><option value="3">3 attempts</option><option value="5">5 attempts</option></select></label>
      <div class="tiny muted">Marking is fixed at +4 / −1 / 0. The timer and grading are enforced by the server.</div>
      <button class="btn btn-primary btn-block" type="submit">Publish examination →</button>
    </form>
  </section>
  <section class="cbt-admin-card">
    <div class="eyebrow">INTEGRITY &amp; DATA</div><h2>What CBT 2.0 enforces</h2>
    <ul class="muted" style="padding-left:20px;line-height:1.8">
      <li>Existing student login and account IDs.</li>
      <li>Question selection and option order fixed per attempt.</li>
      <li>Answer changes saved to the server immediately.</li>
      <li>Server deadline and automatic submission on expiry.</li>
      <li>Correct answers hidden until submission.</li>
      <li>One active attempt per student per examination.</li>
      <li>Attempt events recorded for audit review.</li>
    </ul>
    <p class="tiny muted">Tab-switch signals are advisory only; an unsupervised browser test cannot prove that a student did not use another device or receive outside help.</p>
  </section>
</div>
<section class="panel mt-l">
  <div class="panel-head"><h3>Published examinations</h3><span class="tiny muted"><?= count($exams) ?> total</span></div>
  <?php if (!$exams): ?><div class="empty">No examinations created yet.</div><?php else: ?>
    <?php foreach ($exams as $ex):
      $attempts = (int) q_val('SELECT COUNT(*) FROM cbt_attempts WHERE exam_id = ?', [(int) $ex['id']], 0);
      $students = (int) q_val('SELECT COUNT(DISTINCT user_id) FROM cbt_attempts WHERE exam_id = ?', [(int) $ex['id']], 0); ?>
      <div class="acc-row" style="flex-wrap:wrap">
        <span class="status-dot <?= $ex['is_active'] ? 'done' : '' ?>"><?= $ex['is_active'] ? '✓' : '–' ?></span>
        <span class="nm"><b><?= e($ex['title']) ?></b><span class="tiny muted"><?= e($ex['subject_name']) ?> · <?= (int) $ex['question_count'] ?> questions · <?= (int) round($ex['duration_secs']/60) ?> min · <?= $students ?> students · <?= $attempts ?> attempts</span></span>
        <span class="pill <?= $ex['is_active'] ? 'pill-green' : 'pill-grey' ?>"><?= $ex['is_active'] ? 'PUBLISHED' : 'HIDDEN' ?></span>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="exam_id" value="<?= (int) $ex['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $ex['is_active'] ? 'Unpublish' : 'Publish' ?></button></form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php
$recentAttempts = q_all("SELECT a.*, u.name AS student_name, u.email, COALESCE(e.title, 'Daily Practice') AS exam_title,
  (SELECT COUNT(*) FROM cbt_audit_logs l WHERE l.attempt_id = a.id AND l.event IN ('tab_hidden','window_blur')) AS focus_events
  FROM cbt_attempts a JOIN users u ON u.id = a.user_id LEFT JOIN cbt_exams e ON e.id = a.exam_id
  ORDER BY a.id DESC LIMIT 25");
?>
<section class="panel mt-l">
  <div class="panel-head"><h3>Recent student attempts</h3><span class="tiny muted">Latest 25 · tab/window signals are advisory</span></div>
  <?php if (!$recentAttempts): ?><div class="empty">No student attempts yet.</div><?php else: ?>
    <?php foreach ($recentAttempts as $a): ?>
      <div class="acc-row" style="flex-wrap:wrap">
        <span class="nm"><b><?= e($a['student_name']) ?></b><span class="tiny muted"><?= e($a['email']) ?> · <?= e($a['exam_title']) ?> · <?= e($a['started_at']) ?></span></span>
        <span class="pill <?= $a['status'] === 'submitted' ? 'pill-green' : 'pill-grey' ?>"><?= e(strtoupper($a['status'])) ?></span>
        <?php if ($a['status'] === 'submitted'): ?><b><?= (int) $a['score'] ?>/<?= (int) $a['max_score'] ?></b><?php endif; ?>
        <span class="tiny muted"><?= (int) $a['focus_events'] ?> focus/tab signal(s)</span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
