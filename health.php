<?php
/**
 * Deployment health check:  curl -s https://yourdomain/health.php
 *
 * Answers the three questions you always ask when a fresh deploy misbehaves:
 * is PHP running, can it reach the database, and is login state being stored
 * somewhere that survives a second instance? No secrets are printed.
 */
require_once __DIR__ . '/includes/helpers.php';   // config.php + db.php + session.php
require_once __DIR__ . '/includes/auth.php';      // is_admin()

$writable = storage_path();

/* A health page is a map of your stack: driver, table row counts, install state,
   filesystem paths. That must not be world-readable. Only an admin session, or a
   request carrying NEET_HEALTH_TOKEN, gets the detail; everyone else gets a 403. */
$token = (string) (getenv('NEET_HEALTH_TOKEN') ?: '');
$given = (string) ($_GET['token'] ?? '');
$authorised = $token === '' ? is_admin() : ($given !== '' && hash_equals($token, $given));
if (!$authorised) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => $token === ''
        ? 'sign in as an admin to read diagnostics'
        : 'unauthorised - append ?token=<NEET_HEALTH_TOKEN>']) . "\n";
    exit;
}

$out = [
    'ok'          => true,
    'php'         => PHP_VERSION,
    'driver'      => cfg('driver', 'mysql'),
    'db'          => null,
    'sessions'    => db_sessions_ready() ? 'database' : 'files',
    'installed'   => install_locked(),
    'free_access' => (bool) cfg('free_access', true),
    'storage_writable' => is_dir($writable) && is_writable($writable),
    'https'       => is_https(),
    'host'        => $_SERVER['HTTP_HOST'] ?? '',
];

if (is_admin()) {
    $out['identity'] = 'admin session';
}
if (is_admin() || $token !== '') {
    $out['app_url'] = app_url();
    $out['storage_path'] = $writable;
    $out['config_file'] = is_file(dirname(__DIR__) . '/config/config.php') ? 'config/config.php' : 'config/config.sample.php + env';
}

try {
    $counts = [];
    foreach (['users', 'subjects', 'units', 'chapters', 'lectures', 'notes', 'questions', 'sessions'] as $t) {
        $counts[$t] = table_exists($t) ? (int) q_val("SELECT COUNT(*) FROM " . quote_ident($t)) : -1;
    }
    $out['db'] = $counts;
    if (($counts['sessions'] ?? -1) < 0) {
        $out['warnings'][] = 'sessions table missing — run install.php or tools/migrate.php';
    }
} catch (Throwable $e) {
    $out['ok'] = false;
    $out['db_error'] = cfg('debug') ? $e->getMessage() : 'database unreachable (set NEET_DEBUG=1 to see why)';
    http_response_code(503);
}
// never surface a raw driver error to the caller unless debugging is on
if (!$out['ok'] && !cfg('debug') && isset($out['db_error'])) {
    $out['db_error'] = 'database unreachable';
}

header('Content-Type: application/json');
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
