<?php
/**
 * PDO database layer. Works with MySQL (production) and SQLite (local preview)
 * from one schema definition, so you can demo on sqlite and ship on mysql
 * without touching a line of application code.
 */
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $driver = cfg('driver', 'mysql');
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if ($driver === 'sqlite') {
            $path = cfg('sqlite_path', storage_path('portal.sqlite'));
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
        } else {
            $d = cfg('db');
            $dsn = !empty($d['socket'])
                ? sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $d['socket'], $d['name'], $d['charset'] ?? 'utf8mb4')
                : sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $d['host'], $d['port'] ?? '3306', $d['name'], $d['charset'] ?? 'utf8mb4');
            $options = db_tls_options($d, $options);
            $pdo = new PDO($dsn, $d['user'], $d['pass'], $options);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    } catch (Throwable $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
        if (cfg('debug')) {
            exit('Database connection failed: ' . htmlspecialchars($e->getMessage())
                . '<br><br>Fix <code>config/config.php</code>, then open <code>/install.php</code>.');
        }
        exit('Database connection failed. Please check back in a minute.');
    }

    return $pdo;
}

/**
 * TLS options for hosted MySQL (TiDB Cloud, Aiven, PlanetScale-style gateways all
 * require it). $d['ssl_ca'] may be a path inside the container or an https URL, which
 * is fetched once into the writable storage dir — TiDB hands you a CA bundle by link.
 */
function db_tls_options(array $d, array $options): array
{
    $ca = trim((string) ($d['ssl_ca'] ?? ''));
    if ($ca !== '' && preg_match('#^https?://#i', $ca)) {
        $local = storage_path('db-ca.pem');
        if (!is_file($local) || filesize($local) === 0) {
            $ctx = stream_context_create(['http' => ['timeout' => 15, 'user_agent' => 'neet-portal']]);
            $pem = @file_get_contents($ca, false, $ctx);
            if ($pem === false) {
                $pem = @file_get_contents($ca);
            }
            if ($pem !== false && $pem !== '') {
                @mkdir(dirname($local), 0775, true);
                @file_put_contents($local, $pem);
            }
        }
        $ca = (is_file($local) && filesize($local) > 0) ? $local : '';
    }
    if ($ca === '' && !empty($d['ssl_mode'])) {
        // no bundle supplied: use the OS trust store if there is one
        foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt'] as $sys) {
            if (is_file($sys)) {
                $ca = $sys;
                break;
            }
        }
    }
    if ($ca !== '' && is_file($ca)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        if (($d['ssl_verify'] ?? '1') === '0' && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }
    return $options;
}

function is_sqlite(): bool
{
    return cfg('driver', 'mysql') === 'sqlite';
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function q_val(string $sql, array $params = [], $default = null)
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? $default : $v;
}

/** Insert a row from an associative array. Returns the new id. */
function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        quote_ident($table),
        implode(', ', array_map('quote_ident', $cols)),
        implode(', ', array_map(fn($c) => ':' . $c, $cols))
    );
    q($sql, $data);
    return (int) db()->lastInsertId();
}

/** Update a row by id. */
function db_update(string $table, int $id, array $data): void
{
    if (!$data) {
        return;
    }
    $sets = implode(', ', array_map(fn($c) => quote_ident($c) . ' = :set_' . $c, array_keys($data)));
    $params = [];
    foreach ($data as $k => $v) {
        $params['set_' . $k] = $v;
    }
    $params['id'] = $id;
    q(sprintf('UPDATE %s SET %s WHERE id = :id', quote_ident($table), $sets), $params);
}

function db_delete(string $table, int $id): void
{
    q('DELETE FROM ' . quote_ident($table) . ' WHERE id = ' . (int) $id);
}

function quote_ident(string $name): string
{
    return is_sqlite() ? '"' . $name . '"' : '`' . $name . '`';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

/* ------------------------------------------------------------------ */
/*  SCHEMA                                                            */
/* ------------------------------------------------------------------ */

function schema_tables(): array
{
    $mysqlTypes = [
        'int'    => 'INT',
        'bigint' => 'BIGINT',
        'float'  => 'DECIMAL(7,2)',
        'text'   => 'TEXT',
    ];

    return [
        'users' => [
            'columns' => [
                'id'            => ['int'],
                'name'          => ['str', 120],
                'email'         => ['str', 190],
                'phone'         => ['str', 20],
                'password_hash' => ['str', 255],
                'role'          => ['str', 20],
                'status'        => ['str', 20],
                'target_year'   => ['int'],
                'class'         => ['str', 20],
                'city'          => ['str', 80],
                'avatar_seed'   => ['str', 40],
                'google_id'     => ['str', 80],
                'firebase_uid'  => ['str', 128],
                'verify_token'  => ['str', 80],
                'reset_token'   => ['str', 80],
                'reset_expires' => ['text'],
                'last_login_at' => ['text'],
                'created_at'    => ['text'],
            ],
            'unique'  => [['email'], ['firebase_uid']],
            'indexes' => [['role'], ['target_year']],
            'engine'  => true,
        ],
        'subjects' => [
            'columns' => [
                'id'          => ['int'],
                'name'        => ['str', 60],
                'slug'        => ['str', 60],
                'icon'        => ['str', 12],
                'blurb'       => ['text'],
                'color'       => ['str', 20],
                'tint'        => ['str', 20],
                'exam_tag'    => ['str', 40],
                'sort_order'  => ['int'],
                'is_active'   => ['int'],
            ],
            'unique'  => ['slug'],
        ],
        'units' => [
            'columns' => [
                'id'          => ['int'],
                'subject_id'  => ['int'],
                'name'        => ['str', 160],
                'short_name'  => ['str', 80],
                'code'        => ['str', 24],
                'sort_order'  => ['int'],
            ],
            'indexes' => [['subject_id']],
        ],
        'chapters' => [
            'columns' => [
                'id'          => ['int'],
                'unit_id'     => ['int'],
                'subject_id'  => ['int'],
                'code'        => ['str', 24],
                'name'        => ['str', 180],
                'summary'     => ['text'],
                'weightage'   => ['float'],
                'difficulty'  => ['str', 20],
                'ncert_pages' => ['str', 40],
                'is_premium'  => ['int'],
                'est_minutes' => ['int'],
                'sort_order'  => ['int'],
            ],
            'unique'  => ['code'],
            'indexes' => [['unit_id'], ['subject_id']],
        ],
        'lectures' => [
            'columns' => [
                'id'         => ['int'],
                'chapter_id' => ['int'],
                'title'      => ['str', 180],
                'type'       => ['str', 30],
                'provider'   => ['str', 80],
                'url'        => ['text'],
                'video_id'   => ['str', 24],
                'duration'   => ['str', 24],
                'is_premium' => ['int'],
                'sort_order' => ['int'],
            ],
            'indexes' => [['chapter_id']],
        ],
        'notes' => [
            'columns' => [
                'id'         => ['int'],
                'chapter_id' => ['int'],
                'title'      => ['str', 180],
                'kind'       => ['str', 40],
                'body'       => ['text'],
                'url'        => ['text'],
                'is_premium' => ['int'],
                'sort_order' => ['int'],
            ],
            'indexes' => [['chapter_id']],
        ],
        'chapter_resources' => [
            'columns' => [
                'id'           => ['int'],
                'chapter_key'  => ['str', 100],
                'subject_slug' => ['str', 20],
                'category'     => ['str', 30],
                'resource_type'=> ['str', 60],
                'title'        => ['str', 180],
                'description'  => ['text'],
                'resource_url' => ['text'],
                'resource_kind'=> ['str', 16],
                'sort_order'   => ['int'],
                'is_active'    => ['int'],
                'created_by'   => ['int'],
                'created_at'   => ['text'],
                'updated_at'   => ['text'],
            ],
            'indexes' => [['chapter_key'], ['subject_slug'], ['is_active'], ['category'], ['created_by']],
        ],
        'questions' => [
            'columns' => [
                'id'             => ['int'],
                'chapter_id'     => ['int'],
                'subject_id'     => ['int'],
                'question'       => ['text'],
                'option_a'       => ['text'],
                'option_b'       => ['text'],
                'option_c'       => ['text'],
                'option_d'       => ['text'],
                'correct_option' => ['int'],
                'explanation'    => ['text'],
                'pyq_year'       => ['str', 12],
                'pyq_code'       => ['str', 12],
                'difficulty'     => ['str', 20],
                'importance'     => ['str', 20],
                'verification_status' => ['str', 24],
                'source_url'     => ['text'],
                'is_active'      => ['int'],
                'created_at'     => ['text'],
            ],
            'indexes' => [['chapter_id'], ['subject_id']],
        ],
        'chapter_progress' => [
            'columns' => [
                'id'             => ['int'],
                'user_id'        => ['int'],
                'chapter_id'     => ['int'],
                'status'         => ['str', 20],
                'lecture_seen'   => ['int'],
                'notes_read'     => ['int'],
                'minutes_spent'  => ['int'],
                'best_score_pct' => ['int'],
                'attempts'       => ['int'],
                'done_at'        => ['text'],
                'updated_at'     => ['text'],
            ],
            'unique'  => [['user_id', 'chapter_id']],
            'indexes' => [['user_id'], ['chapter_id']],
        ],
        'practice_attempts' => [
            'columns' => [
                'id'            => ['int'],
                'user_id'       => ['int'],
                'chapter_id'    => ['int'],
                'total'         => ['int'],
                'correct'       => ['int'],
                'wrong'         => ['int'],
                'skipped'       => ['int'],
                'score_pct'     => ['int'],
                'duration_secs' => ['int'],
                'mode'          => ['str', 20],
                'created_at'    => ['text'],
            ],
            'indexes' => [['user_id'], ['chapter_id']],
        ],
        'practice_answers' => [
            'columns' => [
                'id'         => ['bigint'],
                'attempt_id' => ['int'],
                'question_id'=> ['int'],
                'chosen'    => ['int'],
                'correct'   => ['int'],
            ],
            'indexes' => [['attempt_id'], ['question_id']],
        ],
        'bookmarks' => [
            'columns' => [
                'id'      => ['int'],
                'user_id' => ['int'],
                'kind'    => ['str', 20],
                'ref_id'  => ['int'],
                'label'   => ['str', 180],
                'url'     => ['text'],
                'created_at' => ['text'],
            ],
            'indexes' => [['user_id']],
        ],
        'study_log' => [
            'columns' => [
                'id'      => ['int'],
                'user_id' => ['int'],
                'day'     => ['str', 12],
                'action'  => ['str', 40],
                'minutes' => ['int'],
                'meta'    => ['text'],
                'created_at' => ['text'],
            ],
            'unique'  => [['user_id', 'day', 'action']],
            'indexes' => [['user_id'], ['day']],
        ],
        'announcements' => [
            'columns' => [
                'id'         => ['int'],
                'title'      => ['str', 160],
                'body'       => ['text'],
                'kind'       => ['str', 20],
                'is_public'  => ['int'],
                'created_at' => ['text'],
            ],
        ],
        'settings' => [
            'columns' => [
                'key_name'  => ['str', 80],
                'value'     => ['text'],
            ],
            'pk_text' => 'key_name',
        ],
        'sessions' => [
            'columns' => [
                'sid'        => ['str', 191],
                'user_id'    => ['int'],
                'data'       => ['text'],
                'updated_at' => ['str', 32],
            ],
            'pk_text' => 'sid',
            'indexes' => [['updated_at']],
        ],
        'stats' => [
            'columns' => [
                'id'   => ['int'],
                'day'  => ['str', 12],
                'hits' => ['int'],
            ],
            'unique'  => ['day'],
        ],
    ];
}

function table_exists(string $t): bool
{
    if (is_sqlite()) {
        return (bool) q_val("SELECT name FROM sqlite_master WHERE type='table' AND name = ?", [$t]);
    }
    return (bool) q_val('SHOW TABLES LIKE ' . db()->quote($t));
}

/** Create every table if missing. Safe to run repeatedly. */
function install_schema(bool $verbose = false): array
{
    $log = [];
    $driver = cfg('driver', 'mysql');
    $plan = build_schema_sql($driver);
    foreach ($plan as $step) {
        if (table_exists($step['table'])) {
            $log[] = "\u{00b7} {$step['table']} already exists";
            continue;
        }
        foreach ($step['sql'] as $sql) {
            db()->exec($sql);
        }
        $log[] = "\u{2713} created {$step['table']}";
    }
    return $log;
}

/**
 * The schema as plain statements, per driver, without touching the database.
 * Same source of truth for install_schema() and for tools/gen-schema.php
 * (which writes schema.sql for hosts that only offer a phpMyAdmin import).
 *
 * @return array<int,array{table:string,sql:array<int,string>}>
 */
function build_schema_sql(string $driver = 'mysql'): array
{
    $sqlite = $driver === 'sqlite';
    $id = static fn(string $n): string => $sqlite ? '"' . $n . '"' : '`' . $n . '`';
    $plan = [];

    foreach (schema_tables() as $table => $def) {
        $cols = [];
        foreach ($def['columns'] as $name => $spec) {
            $type = $spec[0];
            $isPk = ($name === 'id' && in_array($type, ['int', 'bigint'], true)) || ($def['pk_text'] ?? '') === $name;

            if (($def['pk_text'] ?? '') === $name) {
                $cols[] = $id($name) . ($sqlite ? ' TEXT PRIMARY KEY' : ' VARCHAR(' . (int) $spec[1] . ') NOT NULL PRIMARY KEY');
                continue;
            }
            if ($isPk) {
                $cols[] = $sqlite
                    ? $id($name) . ' INTEGER PRIMARY KEY AUTOINCREMENT'
                    : $id($name) . ' ' . ($type === 'bigint' ? 'BIGINT' : 'INT') . ' NOT NULL AUTO_INCREMENT PRIMARY KEY';
                continue;
            }

            switch ($type) {
                case 'int':
                case 'bigint':
                    $sqlType = ($sqlite ? 'INTEGER' : ($type === 'bigint' ? 'BIGINT' : 'INT')) . ' DEFAULT 0';
                    break;
                case 'float':
                    $sqlType = $sqlite ? 'REAL DEFAULT 0' : 'DECIMAL(7,2) DEFAULT 0';
                    break;
                case 'text':
                    $sqlType = $sqlite ? 'TEXT' : 'TEXT';
                    break;
                default: // str
                    $sqlType = $sqlite ? 'TEXT' : 'VARCHAR(' . (int) $spec[1] . ')';
            }
            $cols[] = $id($name) . ' ' . $sqlType;
        }

        $sql = [];
        $engine = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $sql[] = 'CREATE TABLE IF NOT EXISTS ' . $id($table) . " (\n  " . implode(",\n  ", $cols) . "\n)" . $engine;

        // unique + secondary indexes, created separately (portable across drivers)
        $i = 0;
        foreach ($def['unique'] ?? [] as $u) {
            $u = (array) $u;
            $name = 'uq_' . $table . '_' . implode('_', $u);
            $sql[] = sprintf('CREATE UNIQUE INDEX %s ON %s (%s)', $id($name), $id($table),
                implode(', ', array_map(static fn($c) => $id($c), $u)));
            $i++;
        }
        foreach ($def['indexes'] ?? [] as $u) {
            $u = (array) $u;
            $name = 'ix_' . $table . '_' . implode('_', $u) . ($i ? '_' . $i : '');
            $sql[] = sprintf('CREATE INDEX %s ON %s (%s)', $id($name), $id($table),
                implode(', ', array_map(static fn($c) => $id($c), $u)));
            $i++;
        }
        $plan[] = ['table' => $table, 'sql' => $sql];
    }
    return $plan;
}
