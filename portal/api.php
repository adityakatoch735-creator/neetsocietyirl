<?php
/** JSON endpoints used by app.js. Every write path is CSRF-checked + prepared statements. */
require_once __DIR__ . '/../includes/bootstrap.php';
$U = current_user();
if (!$U) { json_out(['error' => 'not_logged_in'], 401); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$do = (string) ($_GET['do'] ?? '');

function subject_json(int $userId, int $subjectId, array $map): array
{
    $sp = subject_progress($subjectId, $map);
    $sp['subject_id'] = $subjectId;
    return $sp;
}

switch ($do) {
    /* ---------- mark / unmark a chapter done ---------- */
    case 'toggle-done': {
        $cid = (int) ($_POST['chapter_id'] ?? 0);
        $set = !empty((int) ($_POST['value'] ?? 0));
        $c = q_one('SELECT * FROM chapters WHERE id = ?', [$cid]);
        if (!$c) { json_out(['error' => 'no_chapter'], 404); }

        $p = progress_row((int) $U['id'], $cid);
        db_update('chapter_progress', (int) $p['id'], [
            'status' => $set ? 'done' : 'in_progress',
            'done_at' => $set ? now() : null,
            'updated_at' => now(),
        ]);
        log_activity((int) $U['id'], $set ? 'chapter_done' : 'chapter_undo', 0, $c['code']);

        $map = progress_map((int) $U['id']);
        $sp = subject_json((int) $U['id'], (int) $c['subject_id'], $map);
        json_out(['ok' => 1, 'status' => $set ? 'done' : 'in_progress'] + $sp);
    }

    /* ---------- "I watched the lecture" / "I read the notes" ---------- */
    case 'flag': {
        $cid = (int) ($_POST['chapter_id'] ?? 0);
        $field = (string) ($_POST['field'] ?? '');
        if (!in_array($field, ['lecture_seen', 'notes_read'], true)) { json_out(['error' => 'bad_field'], 422); }
        $c = q_one('SELECT * FROM chapters WHERE id = ?', [$cid]);
        if (!$c) { json_out(['error' => 'no_chapter'], 404); }
        $p = progress_row((int) $U['id'], $cid);
        $val = (int) !$p[$field];
        db_update('chapter_progress', (int) $p['id'], [$field => $val, 'updated_at' => now()]);
        if ($val) { log_activity((int) $U['id'], $field === 'lecture_seen' ? 'lecture' : 'notes', 20, $c['code']); }
        json_out(['ok' => 1, 'value' => $val]);
    }

    /* ---------- submit a practice attempt ---------- */
    case 'submit-attempt': {
        $cid = (int) ($_POST['chapter_id'] ?? 0);
        $ids = json_decode((string) ($_POST['ids'] ?? '[]'), true) ?: [];
        $ans = json_decode((string) ($_POST['answers'] ?? '{}'), true) ?: [];
        $secs = max(0, min(7200, (int) ($_POST['seconds'] ?? 0)));
        $c = q_one('SELECT * FROM chapters WHERE id = ?', [$cid]);
        if (!$c || !$ids) { json_out(['error' => 'bad_request'], 422); }

        $qs = [];
        foreach (q_all('SELECT * FROM questions WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')') as $q) {
            $qs[(int) $q['id']] = $q;
        }
        $correct = $wrong = $skipped = 0;
        $detail = [];
        foreach ($ids as $i => $qid) {
            $q = $qs[(int) $qid] ?? null;
            if (!$q) { continue; }
            $chosen = $ans[$i] ?? $ans[(string) $i] ?? null;
            $chosen = $chosen === null ? null : (int) $chosen;
            if ($chosen === null) { $skipped++; $ok = 0; }
            elseif ($chosen === (int) $q['correct_option']) { $correct++; $ok = 1; }
            else { $wrong++; $ok = 0; }
            $detail[] = [(int) $qid, $chosen, $ok];
        }
        $total = count($ids);
        $score = $total ? (int) round($correct / $total * 100) : 0;

        $aid = db_insert('practice_attempts', [
            'user_id' => (int) $U['id'], 'chapter_id' => $cid, 'total' => $total,
            'correct' => $correct, 'wrong' => $wrong, 'skipped' => $skipped,
            'score_pct' => $score, 'duration_secs' => $secs, 'mode' => 'chapter', 'created_at' => now(),
        ]);
        foreach ($detail as $d) {
            db_insert('practice_answers', ['attempt_id' => $aid, 'question_id' => $d[0], 'chosen' => $d[1], 'correct' => $d[2]]);
        }

        $p = progress_row((int) $U['id'], $cid);
        $best = max((int) $p['best_score_pct'], $score);
        $attempts = (int) $p['attempts'] + 1;
        $status = $p['status'];
        if ($score >= 70 && $status !== 'done') { $status = 'done'; }
        elseif ($status === 'not_started') { $status = 'in_progress'; }
        db_update('chapter_progress', (int) $p['id'], [
            'best_score_pct' => $best, 'attempts' => $attempts, 'status' => $status,
            'done_at' => $status === 'done' ? ($p['done_at'] ?: now()) : $p['done_at'],
            'updated_at' => now(),
        ]);
        log_activity((int) $U['id'], 'practice', max(1, (int) round($secs / 60)), $c['code']);
        unset($_SESSION['quiz_' . $U['id'] . '_' . $cid]);

        json_out(['ok' => 1, 'score' => $score, 'correct' => $correct, 'wrong' => $wrong, 'skipped' => $skipped,
                  'redirect' => url('portal/quiz.php?chapter=' . $cid . '&review=1')]);
    }

    /* ---------- quick note on study time ---------- */
    case 'log-minutes': {
        $mins = max(0, min(600, (int) ($_POST['minutes'] ?? 0)));
        $cid = (int) ($_POST['chapter_id'] ?? 0);
        if ($mins > 0) {
            $c = q_one('SELECT code FROM chapters WHERE id = ?', [$cid]);
            log_activity((int) $U['id'], 'manual', $mins, $c['code'] ?? '');
        }
        json_out(['ok' => 1, 'total' => total_minutes((int) $U['id'])]);
    }

    /* ---------- delete my account data ---------- */
    case 'reset-progress': {
        $uid = (int) $U['id'];
        foreach (['practice_answers', 'practice_attempts', 'chapter_progress', 'study_log', 'bookmarks'] as $t) {
            if ($t === 'practice_answers') {
                q('DELETE FROM practice_answers WHERE attempt_id IN (SELECT id FROM practice_attempts WHERE user_id = ?)', [$uid]);
            } else {
                q('DELETE FROM ' . quote_ident($t) . ' WHERE user_id = ?', [$uid]);
            }
        }
        json_out(['ok' => 1, 'redirect' => url('portal/roadmap.php')]);
    }

    default:
        json_out(['error' => 'unknown_endpoint', 'hint' => 'do= toggle-done | flag | submit-attempt | log-minutes | reset-progress'], 404);
}
