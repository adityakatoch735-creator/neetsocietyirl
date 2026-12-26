<?php
/**
 * Read-only SQL from the command line, for checks and one-off admin fixes.
 *   php tools/db-query.php "SELECT COUNT(*) FROM sessions"
 *   php tools/db-query.php "SELECT id, email FROM users LIMIT 5"
 */
require_once dirname(__DIR__) . '/includes/db.php';

$sql = trim((string) ($argv[1] ?? ''));
if ($sql === '') {
    fwrite(STDERR, "usage: php tools/db-query.php \"SELECT ...\"\n");
    exit(2);
}
if (!preg_match('/^(SELECT|PRAGMA)\b/i', $sql)) {
    fwrite(STDERR, "refusing: only SELECT / PRAGMA statements\n");
    exit(3);
}
foreach (q($sql)->fetchAll(PDO::FETCH_NUM) as $row) {
    echo implode("\t", array_map(static fn($v) => (string) $v, $row)), "\n";
}
