<?php
/** Personal mistake book: incorrect and skipped practice + CBT questions. */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'mistakes';
$uid = (int) $U['id'];
$practice = q_all(
    "SELECT q.id question_id, q.chapter_id, q.question, q.option_a, q.option_b, q.option_c, q.option_d,
            q.correct_option, q.explanation, q.pyq_year, q.difficulty, c.name chapter_name,
            s.name subject_name, a.chosen, a.correct, a.id answer_id, a.attempt_id, p.created_at
     FROM practice_answers a JOIN practice_attempts p ON p.id = a.attempt_id
     JOIN questions q ON q.id = a.question_id
     LEFT JOIN chapters c ON c.id = q.chapter_id LEFT JOIN subjects s ON s.id = q.subject_id
     WHERE p.user_id = ? AND a.correct = 0
     ORDER BY p.created_at DESC, a.id DESC LIMIT 150", [$uid]
);
$cbt = [];
try {
    $cbt = q_all(
        "SELECT q.id question_id, q.chapter_id, q.question, q.option_a, q.option_b, q.option_c, q.option_d,
                q.correct_option, q.explanation, q.pyq_year, q.difficulty, c.name chapter_name,
                s.name subject_name, aq.chosen, a.id attempt_id, a.submitted_at created_at
         FROM cbt_attempt_questions aq JOIN cbt_attempts a ON a.id = aq.attempt_id
         JOIN questions q ON q.id = aq.question_id
         LEFT JOIN chapters c ON c.id = q.chapter_id LEFT JOIN subjects s ON s.id = q.subject_id
         WHERE a.user_id = ? AND a.status = 'submitted' AND aq.chosen <> q.correct_option
         ORDER BY a.submitted_at DESC, aq.id DESC LIMIT 150", [$uid]
    );
} catch (Throwable $e) { $cbt = []; }
$items = [];
foreach ($practice as $r) { $r['origin'] = 'Chapter practice'; $items[] = $r; }
foreach ($cbt as $r) { $r['origin'] = 'CBT'; $items[] = $r; }
usort($items, static fn($a,$b) => strcmp((string)($b['created_at'] ?? ''),(string)($a['created_at'] ?? '')));
$PAGE_TITLE = 'Mistake Book';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px"><div class="wrap">
  <div class="between" style="align-items:end;gap:16px;flex-wrap:wrap">
    <div><div class="eyebrow">Improve with every attempt</div><h1 style="font-size:clamp(30px,6vw,46px)">Your Mistake Book</h1>
      <p class="muted mt-s" style="max-width:65ch">Incorrect and skipped questions from chapter practice and submitted CBTs, collected in one place for revision.</p></div>
    <span class="pill pill-red"><?= count($items) ?> items to review</span>
  </div>
  <div class="panel mt-m" style="padding:16px 18px"><b>How to use this page</b><p class="muted tiny mt-s">Retry each question mentally, identify the concept behind the error, then read the explanation. Revisit the chapter and attempt another set to check your understanding.</p></div>
  <?php if (!$items): ?><div class="empty mt-m"><h3>Your mistake book is clear</h3><p class="muted">After you complete practice sets or CBTs, incorrect and skipped questions will appear here.</p><a class="btn btn-primary mt-m" href="<?= e(url('portal/practice.php')) ?>">Go to practice</a></div><?php endif; ?>
  <?php foreach ($items as $i => $r): $opts=[$r['option_a'],$r['option_b'],$r['option_c'],$r['option_d']]; $chosen=isset($r['chosen']) ? (int)$r['chosen'] : -1; ?>
    <article class="q-card mt-m">
      <div class="q-num"><span class="chip">Review <?= $i+1 ?></span><span class="pill pill-red"><?= $chosen < 0 ? 'Skipped' : 'Incorrect' ?></span>
        <span class="pill pill-grey"><?= e($r['origin']) ?></span>
        <?php if (!empty($r['pyq_year'])): ?><span class="pill pill-grey"><?= e($r['pyq_year']) ?></span><?php endif; ?>
        <?php if (!empty($r['difficulty'])): ?><span class="pill pill-grey"><?= e(ucfirst((string)$r['difficulty'])) ?></span><?php endif; ?>
      </div>
      <div class="tiny muted"><?= e(($r['subject_name'] ?? 'Subject') . ' · ' . ($r['chapter_name'] ?? 'Chapter not assigned')) ?></div>
      <div class="q-text"><?= e($r['question']) ?></div>
      <div class="opts"><?php foreach ($opts as $oi=>$txt): ?><div class="opt <?= $oi === (int)$r['correct_option'] ? 'right' : ($oi === $chosen ? 'wrong' : '') ?>"><span class="k"><?= 'ABCD'[$oi] ?></span><span><?= e($txt) ?></span></div><?php endforeach; ?></div>
      <?php if (!empty($r['explanation'])): ?><div class="review"><b><?= icon('bulb',15) ?> Explanation:</b> <?= e($r['explanation']) ?></div><?php endif; ?>
      <?php if (!empty($r['chapter_id'])): ?><a class="mini-link" href="<?= e(url('portal/quiz.php?chapter='.(int)$r['chapter_id'])) ?>">Practise this chapter <?= icon('arrow',14) ?></a><?php endif; ?>
    </article>
  <?php endforeach; ?>
</div></main>
<?php require __DIR__ . '/../partials/footer.php'; ?>