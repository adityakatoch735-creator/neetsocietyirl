<?php
/** One include per page: config, db, helpers, auth, content, session. */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/icons.php';

start_session();

if (cfg('debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

if (!empty($_GET['q'])) {
    $_SERVER['REQUEST_URI'] = '/' . ltrim((string) $_GET['q'], '/');
}

/** Track anonymous landing-page traffic for the admin dashboard. */
function touch_site_stat(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || !empty($_SESSION['stat_hit'])) {
        return;
    }
    $_SESSION['stat_hit'] = 1;
    try {
        if (table_exists('stats')) {
            $day = today();
            $row = q_one('SELECT id, hits FROM stats WHERE day = ?', [$day]);
            if ($row) {
                db_update('stats', (int) $row['id'], ['hits' => (int) $row['hits'] + 1]);
            } else {
                db_insert('stats', ['day' => $day, 'hits' => 1]);
            }
        }
    } catch (Throwable $e) {
        /* stats must never break a page */
    }
}
