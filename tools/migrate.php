#!/usr/bin/env php
<?php
/**
 * Add any missing tables without touching existing rows.
 *
 *   php tools/migrate.php          # create what is missing
 *   php tools/migrate.php --check  # report only
 *
 * Use it after pulling a new version of the portal onto a host where install.php has
 * already been run (which is every host, since install.php self-locks).
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

$check = in_array('--check', $argv ?? [], true);
$missing = [];
foreach (array_keys(schema_tables()) as $t) {
    if (!table_exists($t)) {
        $missing[] = $t;
    }
}

if (!$missing) {
    echo "schema is up to date — " . count(schema_tables()) . " tables present\n";
    exit(0);
}

echo ($check ? 'missing: ' : 'creating: ') . implode(', ', $missing) . "\n";
if ($check) {
    exit(1);
}
foreach (install_schema() as $line) {
    echo $line, "\n";
}
echo "done\n";
