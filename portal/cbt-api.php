<?php
require_once __DIR__ . '/../includes/cbt.php';
// Every API exit must be JSON, including expired sessions and schema/CSRF failures.
header('Content-Type: application/json; charset=utf-8');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'method_not_allowed'], 405);
    $U = current_user();
    if (!$U) json_out(['error' => 'session_expired', 'redirect' => url('portal/login.php')], 401);
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        json_out(['error' => 'csrf_expired', 'message' => 'Security token expired. Refresh the CBT page and try again.'], 419);
    }
    cbt_ensure_schema();
} catch (Throwable $e) {
    error_log('CBT API bootstrap error: ' . $e->getMessage());
    json_out(['error' => 'server_error', 'message' => 'The CBT service could not initialize. Please retry shortly.'], 500);
}
$uid = (int) $U['id'];
$action = (string) ($_POST['action'] ?? '');

function cbt_json_attempt(int $id, int $uid): array
{
    $a = cbt_owned_attempt($id, $uid);
    if (!$a) json_out(['error' => 'attempt_not_found'], 404);
    if ($a['status'] === 'in_progress' && cbt_expired($a)) {
        $a = cbt_submit($id, $uid, true);
    }
    return $a;
}

try {
    switch ($action) {
        case 'start_practice':
        case 'start_exam': {
            $mode = $action === 'start_exam' ? 'exam' : 'practice';
            $exam = null;
            if ($mode === 'exam') {
                $examId = (int) ($_POST['exam_id'] ?? 0);
                $exam = q_one('SELECT * FROM cbt_exams WHERE id = ? AND is_active = 1', [$examId]);
                if (!$exam) json_out(['error' => 'exam_unavailable'], 404);
                $subjectId = (int) $exam['subject_id'];
                $limit = max(1, min(200, (int) $exam['question_count']));
                $duration = max(60, min(14400, (int) $exam['duration_secs']));
                $maxAttempts = max(1, (int) $exam['max_attempts']);
                $used = (int) q_val("SELECT COUNT(*) FROM cbt_attempts WHERE user_id = ? AND exam_id = ? AND status = 'submitted'", [$uid, $examId], 0);
                if ($used >= $maxAttempts) json_out(['error' => 'attempt_limit_reached'], 409);
                $active = q_one("SELECT id FROM cbt_attempts WHERE user_id = ? AND exam_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1", [$uid, $examId]);
                if ($active) json_out(['ok' => 1, 'attempt_id' => (int) $active['id'], 'resumed' => 1]);
            } else {
                $subjectId = (int) ($_POST['subject_id'] ?? 0);
                $limit = 10;
                $duration = 0;
                $examId = 0;
                $active = q_one("SELECT id FROM cbt_attempts WHERE user_id = ? AND mode = 'practice' AND status = 'in_progress' ORDER BY id DESC LIMIT 1", [$uid]);
                if ($active) json_out(['ok' => 1, 'attempt_id' => (int) $active['id'], 'resumed' => 1]);
            }
            $sql = 'SELECT id FROM questions WHERE is_active = 1';
            $params = [];
            if ($subjectId > 0) { $sql .= ' AND subject_id = ?'; $params[] = $subjectId; }
            $pool = array_map('intval', array_column(q_all($sql, $params), 'id'));
            if (count($pool) < $limit) {
                if ($mode === 'exam') json_out(['error' => 'question_bank_too_small', 'available' => count($pool), 'required' => $limit], 422);
                if (!$pool) json_out(['error' => 'no_questions_available'], 422);
                $limit = min($limit, count($pool));
            }
            shuffle($pool);
            $selected = array_slice($pool, 0, $limit);
            $started = now();
            $deadline = $duration > 0 ? date('Y-m-d H:i:s', time() + $duration) : null;
            $attemptId = db_insert('cbt_attempts', [
                'user_id' => $uid, 'exam_id' => $mode === 'exam' ? (int) $exam['id'] : 0,
                'mode' => $mode, 'status' => 'in_progress', 'started_at' => $started,
                'deadline_at' => $deadline, 'created_at' => $started,
            ]);
            foreach ($selected as $position => $qid) {
                $optionOrder = [0,1,2,3];
                shuffle($optionOrder);
                db_insert('cbt_attempt_questions', [
                    'attempt_id' => $attemptId, 'question_id' => $qid, 'position' => $position,
                    'option_order' => json_encode($optionOrder), 'chosen' => -1, 'marked' => 0,
                ]);
            }
            cbt_audit($attemptId, $uid, 'attempt_started', ['mode' => $mode, 'total' => count($selected)]);
            json_out(['ok' => 1, 'attempt_id' => $attemptId, 'resumed' => 0]);
        }

        case 'save_answer': {
            $attemptId = (int) ($_POST['attempt_id'] ?? 0);
            $attempt = cbt_json_attempt($attemptId, $uid);
            if ($attempt['status'] !== 'in_progress') json_out(['error' => 'attempt_closed'], 409);
            if (cbt_expired($attempt)) {
                cbt_submit($attemptId, $uid, true);
                json_out(['error' => 'time_expired', 'redirect' => url('portal/cbt.php?attempt=' . $attemptId)], 409);
            }
            $questionId = (int) ($_POST['question_id'] ?? 0);
            $displayChoice = filter_var($_POST['choice'] ?? null, FILTER_VALIDATE_INT);
            if ($displayChoice === false || $displayChoice < 0 || $displayChoice > 3) json_out(['error' => 'invalid_choice'], 422);
            $row = q_one('SELECT * FROM cbt_attempt_questions WHERE attempt_id = ? AND question_id = ?', [$attemptId, $questionId]);
            if (!$row) json_out(['error' => 'question_not_in_attempt'], 403);
            $order = json_decode((string) $row['option_order'], true);
            $canonical = (int) ($order[$displayChoice] ?? -1);
            if ($canonical < 0 || $canonical > 3) json_out(['error' => 'invalid_option_order'], 422);
            q('UPDATE cbt_attempt_questions SET chosen = ?, visited = 1, saved_at = ? WHERE id = ?', [$canonical, now(), $row['id']]);
            cbt_audit($attemptId, $uid, 'answer_saved', ['question_id' => $questionId]);
            json_out(['ok' => 1, 'saved_at' => now()]);
        }

        case 'visit_question': {
            $attemptId = (int) ($_POST['attempt_id'] ?? 0);
            $attempt = cbt_json_attempt($attemptId, $uid);
            if ($attempt['status'] !== 'in_progress') json_out(['error' => 'attempt_closed'], 409);
            $questionId = (int) ($_POST['question_id'] ?? 0);
            $row = q_one('SELECT id FROM cbt_attempt_questions WHERE attempt_id = ? AND question_id = ?', [$attemptId, $questionId]);
            if (!$row) json_out(['error' => 'question_not_in_attempt'], 403);
            q('UPDATE cbt_attempt_questions SET visited = 1 WHERE id = ?', [$row['id']]);
            json_out(['ok' => 1, 'visited' => 1]);
        }

        case 'clear_answer': {
            $attemptId = (int) ($_POST['attempt_id'] ?? 0);
            $attempt = cbt_json_attempt($attemptId, $uid);
            if ($attempt['status'] !== 'in_progress') json_out(['error' => 'attempt_closed'], 409);
            if (cbt_expired($attempt)) {
                cbt_submit($attemptId, $uid, true);
                json_out(['error' => 'time_expired', 'redirect' => url('portal/cbt.php?attempt=' . $attemptId)], 409);
            }
            $questionId = (int) ($_POST['question_id'] ?? 0);
            $row = q_one('SELECT id FROM cbt_attempt_questions WHERE attempt_id = ? AND question_id = ?', [$attemptId, $questionId]);
            if (!$row) json_out(['error' => 'question_not_in_attempt'], 403);
            q('UPDATE cbt_attempt_questions SET chosen = -1, visited = 1, saved_at = ? WHERE id = ?', [now(), $row['id']]);
            cbt_audit($attemptId, $uid, 'answer_cleared', ['question_id' => $questionId]);
            json_out(['ok' => 1, 'cleared' => 1]);
        }

        case 'mark_review': {
            $attemptId = (int) ($_POST['attempt_id'] ?? 0);
            $attempt = cbt_json_attempt($attemptId, $uid);
            if ($attempt['status'] !== 'in_progress') json_out(['error' => 'attempt_closed'], 409);
            if (cbt_expired($attempt)) {
                cbt_submit($attemptId, $uid, true);
                json_out(['error' => 'time_expired'], 409);
            }
            $questionId = (int) ($_POST['question_id'] ?? 0);
            $row = q_one('SELECT id, marked FROM cbt_attempt_questions WHERE attempt_id = ? AND question_id = ?', [$attemptId, $questionId]);
            if (!$row) json_out(['error' => 'question_not_in_attempt'], 403);
            $marked = (int) !$row['marked'];
            q('UPDATE cbt_attempt_questions SET marked = ?, visited = 1 WHERE id = ?', [$marked, $row['id']]);
            cbt_audit($attemptId, $uid, 'review_flag_changed', ['question_id' => $questionId, 'marked' => $marked]);
            json_out(['ok' => 1, 'marked' => $marked]);
        }

        case 'event': {
            $attemptId = (int) ($_POST['attempt_id'] ?? 0);
            $attempt = cbt_json_attempt($attemptId, $uid);
            if ($attempt['status'] !== 'in_progress') json_out(['ok' => 1, 'ignored' => 1]);
            $event = (string) ($_POST['event'] ?? '');
            if (!in_array($event, ['tab_hidden', 'window_blur'], true)) json_out(['error' => 'invalid_event'], 422);
            $recent = (int) q_val('SELECT COUNT(*) FROM cbt_audit_logs WHERE attempt_id = ? AND user_id = ? AND event = ? AND created_at >= ?',
                [$attemptId, $uid, $event, date('Y-m-d H:i:s', time() - 3)], 0);
            if ($recent === 0) cbt_audit($attemptId, $uid, $event);
            json_out(['ok' => 1]);
        }

        case 'submit': {
            $attemptId = (int) ($_POST['attempt_id'] ?? 0);
            $attempt = cbt_owned_attempt($attemptId, $uid);
            if (!$attempt) json_out(['error' => 'attempt_not_found'], 404);
            $result = cbt_submit($attemptId, $uid, cbt_expired($attempt));
            json_out(['ok' => 1, 'redirect' => url('portal/cbt.php?attempt=' . $attemptId), 'score' => (int) $result['score']]);
        }

        default:
            json_out(['error' => 'unknown_action'], 404);
    }
} catch (Throwable $e) {
    error_log('CBT API error: ' . $e->getMessage());
    json_out(['error' => 'server_error', 'message' => 'The CBT request could not be completed. Please retry.'], 500);
}
