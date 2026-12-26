<?php
/** Shared helpers: escaping, csrf, flash, formatting, progress maths. */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name(cfg('session_name', 'NEETPORTAL'));
    // serverless/container hosts have no shared filesystem: keep sessions in SQL
    use_db_sessions();
    @session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 120,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    @session_start();
}

/**
 * Is the portal already installed? The answer lives in the settings table, not in
 * storage/installed.lock, because on Vercel (or any read-only filesystem) a file lock
 * cannot survive an instance restart or a redeploy. The file is still written when the
 * storage dir happens to be writable, so old installs keep working.
 */
function install_locked(): bool
{
    static $lock = null;
    if ($lock !== null) {
        return $lock;
    }
    if (is_file(storage_path('installed.lock'))) {
        return $lock = true;
    }
    try {
        $row = q_one('SELECT value FROM settings WHERE key_name = ?', ['install_lock']);
        return $lock = (bool) $row;
    } catch (Throwable $e) {
        return $lock = false;
    }
}

function install_lock(): void
{
    try {
        if (!q_one('SELECT value FROM settings WHERE key_name = ?', ['install_lock'])) {
            db_insert('settings', ['key_name' => 'install_lock', 'value' => now()]);
        }
    } catch (Throwable $e) {
        // table not there yet: the file below is the fallback
    }
    @file_put_contents(storage_path('installed.lock'), 'installed ' . now() . "\n");
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? $_GET['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Security token expired. Go back, refresh the page and try again.');
    }
}

function flash(string $key, ?string $msg = null): ?string
{
    start_session();
    if ($msg !== null) {
        $_SESSION['flash'][$key] = $msg;
        return null;
    }
    $v = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $v;
}

/**
 * Darken an accent colour until it is legible as small text on white.
 * Subject accents stay vivid for dots, bars and icon tiles, but a green like
 * #0f9d6e is only ~3.5:1 as text, which is unreadable for 12px labels.
 */
function accent_text(string $hex, string $on = '#ffffff'): string
{
    $hex = trim($hex);
    if (!preg_match('/^#?([0-9a-f]{6})$/i', $hex, $m)) {
        return $hex;
    }
    $rgb = [hexdec(substr($m[1], 0, 2)), hexdec(substr($m[1], 2, 2)), hexdec(substr($m[1], 4, 2))];
    $lin = static function (float $v): float { $s = $v / 255; return $s <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4; };
    $lum = static function (array $c) use ($lin): float { return 0.2126 * $lin($c[0]) + 0.7152 * $lin($c[1]) + 0.0722 * $lin($c[2]); };
    $bg = preg_match('/^#?([0-9a-f]{6})$/i', $on, $m2)
        ? [hexdec(substr($m2[1], 0, 2)), hexdec(substr($m2[1], 2, 2)), hexdec(substr($m2[1], 4, 2))] : [255, 255, 255];
    $ratio = static function (array $a, array $b) use ($lum): float {
        $l1 = $lum($a); $l2 = $lum($b);
        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    };
    for ($i = 0; $i < 14 && $ratio($rgb, $bg) < 4.6; $i++) {
        $rgb = array_map(static fn($v) => max(0, (int) round($v * 0.92)), $rgb);
    }
    return '#' . sprintf('%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
}

/**
 * Multi-line setting text -> safe HTML. Handles real newlines and the literal
 * backslash-n that admins type in the settings textarea.
 */
function multiline(?string $v): string
{
    $v = (string) $v;
    $v = str_replace('\\n', "\n", $v);        // literal \.n  -> real newline
    return nl2br(e($v), false);
}

/** Render a flash message once (calling flash() twice would consume it). */
function flash_out(string $key, string $class = 'ok'): string
{
    $m = flash($key);
    return $m === null ? '' : '<div class="alert ' . $class . '">' . e($m) . '</div>';
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Brand red/green/gold as CSS vars come from style.css; this maps subject -> class. */
function subject_class(string $slug): string
{
    return 's-' . preg_replace('/[^a-z0-9]/', '', strtolower($slug));
}

function time_ago(string $dt): string
{
    $t = strtotime($dt);
    if (!$t) {
        return '';
    }
    $d = time() - $t;
    if ($d < 60)    return 'just now';
    if ($d < 3600)  return floor($d / 60) . 'm ago';
    if ($d < 86400) return floor($d / 3600) . 'h ago';
    if ($d < 2592000) return floor($d / 86400) . 'd ago';
    return date('j M Y', $t);
}

function fmt_minutes(int $m): string
{
    if ($m < 60) return $m . ' min';
    $h = intdiv($m, 60);
    $r = $m % 60;
    return $r ? "{$h}h {$r}m" : "{$h}h";
}

function youtube_id_from_url(string $url): string
{
    if (preg_match('#(?:v=|youtu\.be/|embed/|shorts/)([A-Za-z0-9_-]{11})#', $url, $m)) {
        return $m[1];
    }
    return '';
}

/* ------------------------------------------------------------------ */
/*  PROGRESS                                                          */
/* ------------------------------------------------------------------ */

/** All progress rows for a user, keyed by chapter_id. */
function progress_map(int $userId): array
{
    $rows = q_all('SELECT * FROM chapter_progress WHERE user_id = ?', [$userId]);
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['chapter_id']] = $r;
    }
    return $out;
}

/**
 * Progress for one subject.
 *  pct     = chapters marked done / total chapters  (matches the 0% on the card)
 *  mastery = done 60 pts + best practice score 40 pts per chapter
 */
function subject_progress(int $subjectId, array $map, ?array $chapters = null): array
{
    $chapters = $chapters ?: q_all('SELECT id, unit_id FROM chapters WHERE subject_id = ?', [$subjectId]);
    $total = count($chapters);
    $done = 0;
    $mastered = 0.0;
    $attempted = 0;
    $unitsDone = [];
    foreach ($chapters as $c) {
        $cid = (int) $c['id'];
        $p = $map[$cid] ?? null;
        $isDone = $p && $p['status'] === 'done';
        if ($isDone) {
            $done++;
            $unitsDone[(int) $c['unit_id']] = ($unitsDone[(int) $c['unit_id']] ?? 0) + 1;
        }
        $score = $p ? max(0, min(100, (int) $p['best_score_pct'])) : 0;
        if ($p && (int) $p['attempts'] > 0) {
            $attempted++;
        }
        $mastered += ($isDone ? 60 : 0) + ($score >= 100 ? 40 : $score * 0.4);
    }
    return [
        'total'     => $total,
        'done'      => $done,
        'attempted' => $attempted,
        'pct'       => $total ? (int) round($done / $total * 100) : 0,
        'mastery'   => $total ? (int) round($mastered / $total) : 0,
        'units_done'=> count($unitsDone),
    ];
}

/** Count of chapters done per unit, for the unit dots on the roadmap card. */
function unit_done_counts(int $subjectId, array $map): array
{
    $out = [];
    $rows = q_all('SELECT id, unit_id FROM chapters WHERE subject_id = ?', [$subjectId]);
    foreach ($rows as $r) {
        $u = (int) $r['unit_id'];
        $out[$u] = $out[$u] ?? ['total' => 0, 'done' => 0];
        $out[$u]['total']++;
        if (($map[$r['id']] ?? null) && $map[$r['id']]['status'] === 'done') {
            $out[$u]['done']++;
        }
    }
    return $out;
}

/** Study streak (consecutive days with any logged activity, today or yesterday). */
function study_streak(int $userId): int
{
    $days = q_all('SELECT DISTINCT day FROM study_log WHERE user_id = ? ORDER BY day DESC LIMIT 400', [$userId]);
    $set = array_map(fn($d) => $d['day'], $days);
    if (!$set) {
        return 0;
    }
    $cursor = time();
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    if (!in_array($today, $set, true) && !in_array($yesterday, $set, true)) {
        return 0;
    }
    if (!in_array($today, $set, true)) {
        $cursor = strtotime($yesterday);
    }
    $streak = 0;
    for ($i = 0; $i < 400; $i++) {
        $d = date('Y-m-d', $cursor - $i * 86400);
        if (in_array($d, $set, true)) {
            $streak++;
        } elseif ($i === 0) {
            continue;
        } else {
            break;
        }
    }
    return $streak;
}

function log_activity(int $userId, string $action, int $minutes = 0, string $meta = ''): void
{
    $day = today();
    $existing = q_one('SELECT id, minutes FROM study_log WHERE user_id = ? AND day = ? AND action = ?', [$userId, $day, $action]);
    if ($existing) {
        db_update('study_log', (int) $existing['id'], [
            'minutes'    => (int) $existing['minutes'] + $minutes,
            'created_at' => now(),
            'meta'       => $meta,
        ]);
        return;
    }
    db_insert('study_log', [
        'user_id'    => $userId,
        'day'        => $day,
        'action'     => $action,
        'minutes'    => $minutes,
        'meta'       => $meta,
        'created_at' => now(),
    ]);
}

/** Get or create the progress row for a user+chapter. */
function progress_row(int $userId, int $chapterId): array
{
    $row = q_one('SELECT * FROM chapter_progress WHERE user_id = ? AND chapter_id = ?', [$userId, $chapterId]);
    if ($row) {
        return $row;
    }
    db_insert('chapter_progress', [
        'user_id'    => $userId,
        'chapter_id' => $chapterId,
        'status'     => 'not_started',
        'updated_at' => now(),
    ]);
    return q_one('SELECT * FROM chapter_progress WHERE user_id = ? AND chapter_id = ?', [$userId, $chapterId]);
}
