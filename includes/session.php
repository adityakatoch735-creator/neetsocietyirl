<?php
/**
 * Database-backed sessions.
 *
 * PHP's default session handler writes one file per session. That works on a single
 * server with a persistent disk, and fails everywhere else: on Vercel (and any
 * container / serverless host) the filesystem is read-only outside /tmp, /tmp is private
 * to each instance and is thrown away when the instance stops. With file sessions a
 * student can log in, get routed to a second instance on the next request, find no
 * session file there, and appear to be "logged out at random" — exactly the symptom that
 * makes a signup look like it "doesn't teleport to the dashboard".
 *
 * Storing sessions in the same database the app already uses fixes that on every host:
 * shared hosting, VPS, container, serverless. Config key `session_handler`:
 *   'auto' (default) use the database when the sessions table exists, else files
 *   'db'             always the database
 *   'files'          always PHP's file handler (local debugging)
 */
require_once __DIR__ . '/db.php';

final class DbSessionHandler implements SessionHandlerInterface
{
    private string $table;

    public function __construct()
    {
        $this->table = quote_ident('sessions');
    }

    /** @return bool never fails for us; the connection is opened lazily per call */
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $row = q_one('SELECT data FROM sessions WHERE sid = ?', [$id]);
            if (!$row) {
                return '';
            }
            // stale rows (older than the cookie lifetime) read as empty
            $age = strtotime((string) $row['updated_at']);
            if ($age && time() - $age > 60 * 60 * 24 * 120) {
                q('DELETE FROM ' . $this->table . ' WHERE sid = ?', [$id]);
                return '';
            }
            return (string) $row['data'];
        } catch (Throwable $e) {
            // a missing table must not take the site down: fall back to "no session"
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $uid = (int) ($_SESSION['uid'] ?? 0) ?: null;
            if ($data === '') {
                q('DELETE FROM ' . $this->table . ' WHERE sid = ?', [$id]);
                return true;
            }
            if (is_sqlite()) {
                q(
                    'INSERT INTO ' . $this->table . ' (sid, user_id, data, updated_at) VALUES (?, ?, ?, ?)
                     ON CONFLICT(sid) DO UPDATE SET user_id = excluded.user_id, data = excluded.data,
                       updated_at = excluded.updated_at',
                    [$id, $uid, $data, now()]
                );
            } else {
                q(
                    'INSERT INTO ' . $this->table . ' (sid, user_id, data, updated_at) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), data = VALUES(data),
                       updated_at = VALUES(updated_at)',
                    [$id, $uid, $data, now()]
                );
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            q('DELETE FROM ' . $this->table . ' WHERE sid = ?', [$id]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $st = q('DELETE FROM ' . $this->table . ' WHERE updated_at < ?',
                [date('Y-m-d H:i:s', time() - max($max_lifetime, 3600))]);
            return $st ? $st->rowCount() : 0;
        } catch (Throwable $e) {
            return 0;
        }
    }
}

/** One-shot guard so repeated start_session() calls stay cheap. */
function db_sessions_ready(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    $mode = (string) cfg('session_handler', 'auto');
    if ($mode === 'files') {
        return $ok = false;
    }
    try {
        return $ok = table_exists('sessions');
    } catch (Throwable $e) {
        return $ok = false;
    }
}

/**
 * Install the handler. Must run BEFORE session_start(). Returns false when the caller
 * should use PHP's file sessions instead.
 */
function use_db_sessions(): bool
{
    if (!db_sessions_ready()) {
        return false;
    }
    return session_set_save_handler(new DbSessionHandler(), true);
}
