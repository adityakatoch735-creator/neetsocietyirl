<?php
/** Loads config.php (falls back to config.sample.php so the app never white-screens). */
$__cfg_file = dirname(__DIR__) . '/config/config.php';
if (!is_file($__cfg_file)) {
    $__cfg_file = dirname(__DIR__) . '/config/config.sample.php';
}
/* The file itself is loaded at the bottom of this script: PHP only binds function
   declarations at compile time for the entry script, so env_overrides() below would not
   exist yet if we required it here. */
date_default_timezone_set('Asia/Kolkata');

function cfg(string $key, $default = null)
{
    static $c = null;
    // cfg() can be reached during config assembly (load_dot_env -> storage path), when
    // $GLOBALS['CONFIG'] is not filled yet; re-read until it actually is.
    if ($c === null || $c === []) {
        $c = $GLOBALS['CONFIG'] ?? [];
    }
    $parts = explode('.', $key);
    $v = $c;
    foreach ($parts as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) {
            return $default;
        }
        $v = $v[$p];
    }
    return $v;
}

/**
 * Config from environment variables.
 *
 * A container/serverless host (Vercel) builds the image WITHOUT config/config.php —
 * secrets must not sit in a file the build context ships. Everything therefore has an
 * env-var twin: NEET_DRIVER, NEET_APP_URL, NEET_DB_HOST/PORT/NAME/USER/PASS,
 * NEET_DB_SSL_CA, NEET_DB_SSL_VERIFY, DATABASE_URL, NEET_FREE_ACCESS, NEET_DEBUG,
 * NEET_STORAGE_PATH, NEET_SESSION_NAME, NEET_SESSION_HANDLER, NEET_SUPPORT_EMAIL.
 * Real environment variables win over config files, so the same code runs locally,
 * on cPanel and on Vercel without an edit.
 */
function env_overrides(array $c): array
{
    load_dot_env();
    $get = static function (string $env): ?string {
        $v = getenv($env);
        return ($v === false || $v === '') ? null : $v;
    };
    $flag = static function (string $env) use ($get): ?bool {
        $v = $get($env);
        return $v === null ? null : filter_var($v, FILTER_VALIDATE_BOOL);
    };

    foreach ([
        'driver'          => 'NEET_DRIVER',
        'app_url'         => 'NEET_APP_URL',
        'sqlite_path'     => 'NEET_SQLITE_PATH',
        'storage_path'    => 'NEET_STORAGE_PATH',
        'session_name'    => 'NEET_SESSION_NAME',
        'session_handler' => 'NEET_SESSION_HANDLER',
        'support_email'   => 'NEET_SUPPORT_EMAIL',
    ] as $key => $env) {
        $v = $get($env);
        if ($v !== null) {
            $c[$key] = $v;
        }
    }
    foreach (['debug' => 'NEET_DEBUG', 'free_access' => 'NEET_FREE_ACCESS',
              'public_registration' => 'NEET_OPEN_SIGNUP',
              'google_auto_signup'  => 'NEET_GOOGLE_SIGNUP',
              'require_verify' => 'NEET_REQUIRE_VERIFY',
              'kanika_only' => 'NEET_KANIKA_ONLY'] as $key => $env) {
        $v = $flag($env);
        if ($v !== null) {
            $c[$key] = $v;
        }
    }
    // Kanika-only mode forcibly closes account creation paths and fixes student capacity.
    if (!empty($c['kanika_only'])) {
        $c['public_registration'] = false;
        $c['google_auto_signup'] = false;
        $c['max_students'] = 1;
    }
    // NEET_MAX_STUDENTS=1 is how you lock a private portal to a fixed number of accounts
    foreach (['max_students' => 'NEET_MAX_STUDENTS'] as $key => $env) {
        $v = $get($env);
        if ($v !== null) {
            $c[$key] = (int) $v;
        }
    }

    $db = is_array($c['db'] ?? null) ? $c['db'] : [];
    $hostFromEnv = false;   // a host from the file (localhost on cPanel) must not change the driver
    foreach ([
        'host'       => 'NEET_DB_HOST',
        'port'       => 'NEET_DB_PORT',
        'name'       => 'NEET_DB_NAME',
        'user'       => 'NEET_DB_USER',
        'pass'       => 'NEET_DB_PASS',
        'socket'     => 'NEET_DB_SOCKET',
        'ssl_ca'     => 'NEET_DB_SSL_CA',
        'ssl_verify' => 'NEET_DB_SSL_VERIFY',
        'ssl_mode'   => 'NEET_DB_SSL_MODE',
    ] as $k => $env) {
        $v = $get($env);
        if ($v !== null) {
            $db[$k] = $v;
            if ($k === 'host') {
                $hostFromEnv = true;
            }
        }
    }

    // a mysql:// style DATABASE_URL (TiDB Cloud, ScaleGrid, PlanetScale-legacy, RDS proxy)
    $url = $get('DATABASE_URL');
    if ($url && preg_match('#^(mysql|mysqli|mysql2|tidb)://#i', $url) && ($p = parse_url($url))) {
        if (!empty($p['host'])) {
            $db['host'] = $p['host'];
            $db['port'] = (string) ($p['port'] ?? ($db['port'] ?? '3306'));
            if (isset($p['user'])) {
                $db['user'] = rawurldecode($p['user']);
            }
            if (isset($p['pass'])) {
                $db['pass'] = rawurldecode($p['pass']);
            }
            $dbname = ltrim((string) ($p['path'] ?? ''), '/');
            if ($dbname !== '') {
                $db['name'] = $dbname;
            }
            $db['ssl_verify'] = '0';     // hosted gateways front the DB with their own cert chain
            $db['ssl_mode'] = 'required';
            $hostFromEnv = true;
        }
    }
    $firebase = is_array($c['firebase'] ?? null) ? $c['firebase'] : [];
    foreach ([
        'api_key' => 'NEET_FIREBASE_API_KEY',
        'auth_domain' => 'NEET_FIREBASE_AUTH_DOMAIN',
        'project_id' => 'NEET_FIREBASE_PROJECT_ID',
        'app_id' => 'NEET_FIREBASE_APP_ID',
        'messaging_sender_id' => 'NEET_FIREBASE_MESSAGING_SENDER_ID',
    ] as $key => $env) {
        $v = $get($env);
        if ($v !== null) {
            $firebase[$key] = $v;
        }
    }
    $c['firebase'] = $firebase;

    $c['db'] = $db;

    /* A DB host supplied through the environment means "use MySQL": the sample config
       ships sqlite, which cannot work on a serverless host (read-only, per-instance
       filesystem). Only the environment counts — config/config.php on a shared host
       legitimately has db.host = localhost while deliberately running sqlite. */
    if ($hostFromEnv && $get('NEET_DRIVER') === null) {
        $c['driver'] = 'mysql';
    }
    return $c;
}


/**
 * Optional .env support for local and VPS use (Vercel injects real environment variables,
 * so it is never needed there and .env is excluded from the image). Only keys that are not
 * already in the environment are filled in, and the file is never parsed twice.
 * Looked for at the repo root and in the writable storage dir.
 */
function load_dot_env(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    // no storage_path()/cfg() here: they read the config this function is still building
    $storageEnv = getenv('NEET_STORAGE_PATH');
    $storage = is_string($storageEnv) && $storageEnv !== '' ? rtrim($storageEnv, '/') : dirname(__DIR__) . '/storage';
    foreach ([dirname(__DIR__) . '/.env', $storage . '/.env'] as $file) {
        if (!is_file($file) || !is_readable($file)) {
            continue;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            if (strlen($v) > 1 && ($v[0] === '"' || $v[0] === "'") && $v[strlen($v) - 1] === $v[0]) {
                $v = substr($v, 1, -1);
            }
            if ($k !== '' && $v !== '' && getenv($k) === false) {
                putenv($k . '=' . $v);
                $_ENV[$k] = $v;
            }
        }
    }
}

/**
 * Writable folder for runtime files. On Vercel only /tmp is writable, and on shared
 * hosts storage/ is often not group-writable, so this is configurable.
 */
function storage_path(string $sub = ''): string
{
    $base = rtrim((string) cfg('storage_path', dirname(__DIR__) . '/storage'), '/');
    if ($sub === '') {
        return $base;
    }
    $target = $base . '/' . ltrim($sub, '/');
    if (!is_dir($base) && !@mkdir($base, 0775, true) && !is_dir($base)) {
        $alt = rtrim(sys_get_temp_dir(), '/') . '/neet-portal';
        if (!is_dir($alt)) {
            @mkdir($alt, 0775, true);
        }
        return $alt . '/' . ltrim($sub, '/');
    }
    return $target;
}

/**
 * Is the visitor on https? Behind a TLS-terminating proxy PHP often sees plain http,
 * so check every header the common front-ends send. When nothing proves https we stay
 * scheme-free (see url()) rather than guess wrong and trip mixed-content blocking.
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    foreach (['HTTP_X_FORWARDED_PROTO', 'HTTP_X_FORWARDED_SCHEME', 'HTTP_X_URL_SCHEME',
              'HTTP_FRONT_END_HTTPS', 'HTTP_CF_VISITOR', 'HTTP_X_FORWARDED_SSL'] as $k) {
        $v = strtolower((string) ($_SERVER[$k] ?? ''));
        if ($v === 'https' || $v === 'on' || strpos($v, '"https"') !== false) {
            return true;
        }
    }
    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/** The folder the app lives in as a URL prefix: '' at docroot, '/neet-portal' in a subdir. */
function base_path(): string
{
    static $bp = null;
    if ($bp !== null) {
        return $bp;
    }
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $sub = preg_replace('#/portal(/admin)?$#', '', $dir);
    return $bp = in_array($sub, ['/', '.', ''], true) ? '' : rtrim($sub, '/');
}

/**
 * Absolute URL for the whole app — only for things that must carry a host
 * (og:image, emails, cron pings). Prefer url() inside pages.
 */
function app_url(string $path = ''): string
{
    $base = (string) cfg('app_url', '');
    if (!$base) {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = (is_https() ? 'https://' : 'http://') . $host . base_path();
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/**
 * Link used inside pages and assets. When app_url is not configured this returns a
 * plain path ('/assets/css/style.css'), never 'http://host/...': a hard-coded scheme
 * breaks on an https visit (the browser drops the stylesheet as mixed content, and
 * the page renders unstyled) and leaks a host that may not be the one visitors use.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $cfg = rtrim((string) cfg('app_url', ''), '/');
    if ($cfg !== '') {
        // an operator-set http:// URL must not downgrade an https visitor
        if (is_https() && stripos($cfg, 'http://') === 0) {
            $cfg = 'https://' . substr($cfg, 7);
        }
        return $cfg . ($path === '' ? '/' : '/' . $path);
    }
    return base_path() . '/' . $path;
}

/** Redirect that understands short admin paths like 'users.php' or 'admin/settings.php'. */
function go(string $path): never
{
    $path = ltrim($path, '/');
    if (!preg_match('#^(portal|assets|index\.php|install\.php)#', $path)
        && strpos($path, '/') === false) {
        $here = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $path = (substr($here, -6) === '/admin' ? 'portal/admin/' : 'portal/') . $path;
    } elseif (strpos($path, 'admin/') === 0) {
        $path = 'portal/' . $path;
    }
    redirect($path);
}

/* ---- load config, then let the environment override it ---------------------- */
$__config = require $__cfg_file;
$GLOBALS['CONFIG'] = $CONFIG = is_array($__config) ? env_overrides($__config) : [];
