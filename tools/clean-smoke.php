<?php
/** Remove the rows the smoke suite inserts, so every run starts from the same state. */
require __DIR__ . '/../includes/bootstrap.php';
$n = 0;
foreach (q_all("SELECT id FROM questions WHERE pyq_year = 'SMOKE TEST'") as $r) {
    db_delete('questions', (int) $r['id']);
    $n++;
}
$u = 0;
$alsoUsers = in_array('users', $argv ?? [], true);   // only at the very end of a run: the suite signs up 'smoke…' accounts
if ($alsoUsers) {
foreach (q_all("SELECT id FROM users WHERE email LIKE 'created%' OR email LIKE 'sneaky%' OR email LIKE 'smoke%' OR email LIKE 'verify%' OR email LIKE 'pv%' OR email LIKE 'shoot%' OR email LIKE 'contrast%'") as $r) {
    $uid = (int) $r['id'];
    q('DELETE FROM practice_answers WHERE attempt_id IN (SELECT id FROM practice_attempts WHERE user_id = ?)', [$uid]);
    foreach (['practice_attempts', 'chapter_progress', 'study_log', 'bookmarks'] as $t) {
        q('DELETE FROM ' . quote_ident($t) . ' WHERE user_id = ?', [$uid]);
    }
    db_delete('users', $uid);
    $u++;
}
}
echo $n . "\n";