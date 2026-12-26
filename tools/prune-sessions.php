#!/usr/bin/env php
<?php
/**
 * Delete expired login sessions from the sessions table.
 *
 *   php tools/prune-sessions.php              # older than the cookie lifetime (120 days)
 *   php tools/prune-sessions.php --days=7     # older than a week
 *   php tools/prune-sessions.php --all        # everyone: signs every user out
 *
 * PHP also garbage-collects sessions probabilistically on its own, so this is only for
 * keeping a free database tidy after a lot of testing.
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

$days = 120;
$all = false;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if ($arg === '--all') {
        $all = true;
    } elseif (preg_match('/^--days=(\d+)$/', $arg, $m)) {
        $days = max(1, (int) $m[1]);
    } else {
        fwrite(STDERR, "usage: php tools/prune-sessions.php [--days=N|--all]\n");
        exit(2);
    }
}

$before = (int) q_val('SELECT COUNT(*) FROM sessions');
if ($all) {
    q('DELETE FROM sessions');
} else {
    q('DELETE FROM sessions WHERE updated_at < ?', [date('Y-m-d H:i:s', time() - $days * 86400)]);
}
$after = (int) q_val('SELECT COUNT(*) FROM sessions');

printf("sessions: %d -> %d (%d removed, %s)\n", $before, $after, $before - $after,
    $all ? 'all cleared — everyone is signed out' : "older than $days days");
