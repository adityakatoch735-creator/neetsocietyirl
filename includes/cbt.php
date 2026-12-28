<?php
/** NEET Society CBT 2.0 — additive schema and server-side exam engine. */
require_once __DIR__ . '/bootstrap.php';

function cbt_ensure_schema(): void
{
    $mysql = !is_sqlite();
    $id = $mysql ? 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $int = $mysql ? 'INT' : 'INTEGER';
    $text = $mysql ? 'TEXT' : 'TEXT';
    $varchar = $mysql ? 'VARCHAR(40)' : 'TEXT';
    $tables = [
        'cbt_exams' => "CREATE TABLE IF NOT EXISTS cbt_exams (
            id $id, title VARCHAR(180) NOT NULL, subject_id $int NOT NULL,
            question_count $int NOT NULL DEFAULT 10, duration_secs $int NOT NULL DEFAULT 1800,
            max_attempts $int NOT NULL DEFAULT 1, marks_correct $int NOT NULL DEFAULT 4,
            marks_wrong $int NOT NULL DEFAULT -1, is_active $int NOT NULL DEFAULT 1,
            created_by $int NOT NULL, created_at $text
        )" . ($mysql ? " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci" : ""),
        'cbt_attempts' => "CREATE TABLE IF NOT EXISTS cbt_attempts (
            id $id, user_id $int NOT NULL, exam_id $int NOT NULL DEFAULT 0,
            mode $varchar NOT NULL, status $varchar NOT NULL DEFAULT 'in_progress',
            started_at $text, deadline_at $text, submitted_at $text,
            total $int NOT NULL DEFAULT 0, correct $int NOT NULL DEFAULT 0,
            wrong $int NOT NULL DEFAULT 0, skipped $int NOT NULL DEFAULT 0,
            score $int NOT NULL DEFAULT 0, max_score $int NOT NULL DEFAULT 0,
            created_at $text" . ($mysql ? ", KEY ix_cbt_attempts_user_exam_status (user_id, exam_id, status), KEY ix_cbt_attempts_user_id (user_id)" : "") . "
        )" . ($mysql ? " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci" : ""),
        'cbt_attempt_questions' => "CREATE TABLE IF NOT EXISTS cbt_attempt_questions (
            id $id, attempt_id $int NOT NULL, question_id $int NOT NULL,
            position $int NOT NULL, option_order $text NOT NULL,
            chosen $int NOT NULL DEFAULT -1, marked $int NOT NULL DEFAULT 0,
            visited $int NOT NULL DEFAULT 0, saved_at $text, UNIQUE (attempt_id, question_id)" . ($mysql ? ", KEY ix_cbt_questions_attempt_position (attempt_id, position)" : "") . "
        )" . ($mysql ? " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci" : ""),
        'cbt_audit_logs' => "CREATE TABLE IF NOT EXISTS cbt_audit_logs (
            id $id, attempt_id $int NOT NULL, user_id $int NOT NULL,
            event $varchar NOT NULL, meta $text, created_at $text" . ($mysql ? ", KEY ix_cbt_audit_attempt_event (attempt_id, event), KEY ix_cbt_audit_user (user_id)" : "") . "
        )" . ($mysql ? " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci" : ""),
    ];
    foreach ($tables as $name => $sql) {
        if (!table_exists($name)) {
            db()->exec($sql);
        }
    }

    // Additive migration: preserve existing attempts while persisting question visits.
    if (!cbt_column_exists('cbt_attempt_questions', 'visited')) {
        try {
            db()->exec('ALTER TABLE ' . quote_ident('cbt_attempt_questions') . ' ADD COLUMN ' . quote_ident('visited') . ' ' . ($mysql ? 'INT' : 'INTEGER') . ' NOT NULL DEFAULT 0');
        } catch (Throwable $e) {
            // Another request may have completed this same first-run migration.
            if (!cbt_column_exists('cbt_attempt_questions', 'visited')) throw $e;
        }
    }
}

function cbt_column_exists(string $table, string $column): bool
{
    if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) {
        return false;
    }
    if (is_sqlite()) {
        $columns = q_all('PRAGMA table_info(' . quote_ident($table) . ')');
        foreach ($columns as $item) {
            if ((string) ($item['name'] ?? '') === $column) return true;
        }
        return false;
    }
    $columns = q_all('SHOW COLUMNS FROM ' . quote_ident($table));
    foreach ($columns as $item) {
        if ((string) ($item['Field'] ?? '') === $column) return true;
    }
    return false;
}

function cbt_audit(int $attemptId, int $userId, string $event, array $meta = []): void
{
    db_insert('cbt_audit_logs', [
        'attempt_id' => $attemptId, 'user_id' => $userId, 'event' => $event,
        'meta' => json_encode($meta, JSON_UNESCAPED_SLASHES), 'created_at' => now(),
    ]);
}

function cbt_owned_attempt(int $attemptId, int $userId): ?array
{
    return q_one('SELECT * FROM cbt_attempts WHERE id = ? AND user_id = ?', [$attemptId, $userId]);
}

/** Grade only on the server. A submitted attempt is immutable and idempotent. */
function cbt_submit(int $attemptId, int $userId, bool $timeout = false): array
{
    $attempt = cbt_owned_attempt($attemptId, $userId);
    if (!$attempt) {
        throw new RuntimeException('Attempt not found.');
    }
    if ($attempt['status'] === 'submitted') {
        return $attempt;
    }
    $rows = q_all(
        'SELECT aq.chosen, q.correct_option FROM cbt_attempt_questions aq
         JOIN questions q ON q.id = aq.question_id
         WHERE aq.attempt_id = ? ORDER BY aq.position',
        [$attemptId]
    );
    $correct = $wrong = $skipped = 0;
    foreach ($rows as $row) {
        $chosen = (int) $row['chosen'];
        if ($chosen < 0) {
            $skipped++;
        } elseif ($chosen === (int) $row['correct_option']) {
            $correct++;
        } else {
            $wrong++;
        }
    }
    $total = count($rows);
    $maxScore = $total * 4;
    $score = ($correct * 4) - $wrong;
    db()->beginTransaction();
    try {
        q('UPDATE cbt_attempts SET status = ?, submitted_at = ?, total = ?, correct = ?, wrong = ?, skipped = ?, score = ?, max_score = ? WHERE id = ? AND user_id = ? AND status = ?',
            ['submitted', now(), $total, $correct, $wrong, $skipped, $score, $maxScore, $attemptId, $userId, 'in_progress']);
        cbt_audit($attemptId, $userId, $timeout ? 'auto_submitted_timeout' : 'submitted',
            ['correct' => $correct, 'wrong' => $wrong, 'skipped' => $skipped]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
    return cbt_owned_attempt($attemptId, $userId) ?: $attempt;
}

function cbt_expired(array $attempt): bool
{
    return !empty($attempt['deadline_at']) && strtotime((string) $attempt['deadline_at']) <= time();
}

function cbt_public_question(int $attemptId, array $row, bool $review = false): array
{
    $q = q_one('SELECT q.id, q.subject_id, s.name AS subject_name, q.question, q.option_a, q.option_b, q.option_c, q.option_d, q.explanation, q.correct_option, q.difficulty, q.pyq_year FROM questions q LEFT JOIN subjects s ON s.id = q.subject_id WHERE q.id = ?', [(int) $row['question_id']]);
    if (!$q) return [];
    $order = json_decode((string) $row['option_order'], true);
    if (!is_array($order) || count($order) !== 4) $order = [0,1,2,3];
    $opts = [$q['option_a'], $q['option_b'], $q['option_c'], $q['option_d']];
    $display = [];
    foreach ($order as $original) $display[] = $opts[(int) $original] ?? '';
    $out = [
        'id' => (int) $q['id'], 'subject_id' => (int) $q['subject_id'], 'subject_name' => (string) ($q['subject_name'] ?? ''), 'position' => (int) $row['position'],
        'question' => $q['question'], 'options' => $display,
        'chosen' => (int) $row['chosen'], 'marked' => (int) $row['marked'],
        'visited' => (int) ($row['visited'] ?? 0),
        'difficulty' => $q['difficulty'], 'pyq_year' => $q['pyq_year'],
    ];
    if ($review) {
        $out['correct_display'] = array_search((int) $q['correct_option'], $order, true);
        $out['explanation'] = $q['explanation'];
    }
    return $out;
}
