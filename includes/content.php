<?php
/** Content accessors used by every portal page. */
require_once __DIR__ . '/helpers.php';

function get_subjects(bool $onlyActive = true): array
{
    $sql = 'SELECT * FROM subjects';
    if ($onlyActive) {
        $sql .= ' WHERE is_active = 1';
    }
    return q_all($sql . ' ORDER BY sort_order, id');
}

function get_subject(int $id): ?array
{
    return q_one('SELECT * FROM subjects WHERE id = ?', [$id]);
}

function get_subject_by_slug(string $slug): ?array
{
    return q_one('SELECT * FROM subjects WHERE slug = ?', [$slug]);
}

function subject_tree(int $subjectId): array
{
    $units = q_all('SELECT * FROM units WHERE subject_id = ? ORDER BY sort_order, id', [$subjectId]);
    $chs = q_all('SELECT * FROM chapters WHERE subject_id = ? ORDER BY sort_order, id', [$subjectId]);
    foreach ($units as &$u) {
        $u['chapters'] = [];
    }
    unset($u);
    $byId = [];
    foreach ($units as $i => $u) {
        $byId[(int) $u['id']] = $i;
    }
    foreach ($chs as $c) {
        $uid = (int) $c['unit_id'];
        if (isset($byId[$uid])) {
            $units[$byId[$uid]]['chapters'][] = $c;
        }
    }
    return $units;
}

function chapter_detail(int $id): ?array
{
    $c = q_one(
        'SELECT c.*, s.name AS subject_name, s.slug AS subject_slug, s.color AS subject_color,
                u.name AS unit_name, u.id AS unit_ref
         FROM chapters c
         JOIN subjects s ON s.id = c.subject_id
         JOIN units u    ON u.id = c.unit_id
         WHERE c.id = ?',
        [$id]
    );
    if (!$c) {
        return null;
    }
    $c['lectures'] = q_all('SELECT * FROM lectures WHERE chapter_id = ? ORDER BY sort_order, id', [$id]);
    $c['notes']    = q_all('SELECT * FROM notes WHERE chapter_id = ? ORDER BY sort_order, id', [$id]);
    $c['q_count']  = (int) q_val('SELECT COUNT(*) FROM questions WHERE chapter_id = ? AND is_active = 1', [$id], 0);
    return $c;
}

/** First unfinished chapter of a subject — powers the "Start"/"Continue" button. */
function next_chapter(int $subjectId, array $map): ?array
{
    $rows = q_all('SELECT id FROM chapters WHERE subject_id = ? ORDER BY sort_order, id', [$subjectId]);
    foreach ($rows as $r) {
        $p = $map[(int) $r['id']] ?? null;
        if (!$p || $p['status'] !== 'done') {
            return q_one('SELECT * FROM chapters WHERE id = ?', [$r['id']]);
        }
    }
    return null;
}

/** Highest-weightage unfinished chapters across all subjects (the "do this next" list). */
function recommended_chapters(array $map, int $limit = 5): array
{
    $rows = q_all(
        'SELECT c.*, s.name AS subject_name, s.slug AS subject_slug, s.color AS subject_color
         FROM chapters c JOIN subjects s ON s.id = c.subject_id
         WHERE s.is_active = 1
         ORDER BY c.weightage DESC, c.sort_order'
    );
    $out = [];
    foreach ($rows as $r) {
        $p = $map[(int) $r['id']] ?? null;
        if ($p && $p['status'] === 'done') {
            continue;
        }
        $out[] = $r;
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

/** Subject accuracy from practice history. */
function accuracy_by_subject(int $userId): array
{
    $rows = q_all(
        'SELECT s.name, s.slug, s.color, SUM(a.correct) AS correct, SUM(a.total) AS total, COUNT(*) AS attempts
         FROM practice_attempts a JOIN chapters c ON c.id = a.chapter_id JOIN subjects s ON s.id = c.subject_id
         WHERE a.user_id = ? GROUP BY s.id, s.name, s.slug, s.color ORDER BY s.sort_order',
        [$userId]
    );
    foreach ($rows as &$r) {
        $r['total'] = (int) $r['total'];
        $r['correct'] = (int) $r['correct'];
        $r['acc'] = $r['total'] ? round($r['correct'] / $r['total'] * 100) : 0;
    }
    return $rows;
}

/** Chapters with the worst practice accuracy = revision targets. */
function weak_chapters(int $userId, int $limit = 5): array
{
    $rows = q_all(
        'SELECT c.id, c.name, c.code, s.name AS subject_name, s.slug AS subject_slug,
                MAX(a.score_pct) AS best, COUNT(a.id) AS tries
         FROM practice_attempts a
         JOIN chapters c ON c.id = a.chapter_id
         JOIN subjects s ON s.id = c.subject_id
         WHERE a.user_id = ?
         GROUP BY c.id, c.name, c.code, s.name, s.slug
         HAVING COUNT(a.id) > 0
         ORDER BY best ASC, tries DESC
         LIMIT ' . (int) $limit,
        [$userId]
    );
    return $rows;
}

function total_minutes(int $userId): int
{
    return (int) q_val('SELECT COALESCE(SUM(minutes),0) FROM study_log WHERE user_id = ?', [$userId], 0);
}

function public_stat(string $key, $default = 0)
{
    $row = q_one('SELECT value FROM settings WHERE key_name = ?', [$key]);
    return $row ? $row['value'] : $default;
}
