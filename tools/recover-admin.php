<?php
/**
 * CLI-only administrator recovery. Never invoke this from a browser.
 * Set NEET_ADMIN_RECOVERY_SECRET temporarily, run:
 * php tools/recover-admin.php
 * Then remove the environment variable and redeploy.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$expected = (string) (getenv('NEET_ADMIN_RECOVERY_SECRET') ?: '');
if (strlen($expected) < 32) {
    fwrite(STDERR, "Set a temporary NEET_ADMIN_RECOVERY_SECRET (at least 32 characters).\n");
    exit(1);
}
$lockFile = storage_path('admin-recovery-used.lock');
if (is_file($lockFile)) {
    fwrite(STDERR, "Recovery has already been used on this database.\n");
    exit(1);
}
$provided = readline('Recovery secret: ');
if (!is_string($provided) || !hash_equals($expected, $provided)) {
    fwrite(STDERR, "Authorization failed.\n");
    exit(1);
}
$name = trim((string) readline('Administrator display name: '));
$email = strtolower(trim((string) readline('Administrator email: ')));
$password = (string) readline('New password (12+ characters): ');
if (mb_strlen($name) < 2 || !valid_email($email) || strlen($password) < 12) {
    fwrite(STDERR, "Invalid name/email or password shorter than 12 characters. No changes made.\n");
    exit(1);
}
try {
    $pdo = db();
    $pdo->beginTransaction();
    $existing = q_one('SELECT id, role FROM users WHERE email = ?', [$email]);
    if ($existing && $existing['role'] !== 'admin') {
        throw new RuntimeException('That email belongs to a student account. No changes made.');
    }
    if ($existing) {
        $adminId = (int) $existing['id'];
        db_update('users', $adminId, [
            'name' => $name,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active',
        ]);
    } else {
        $adminCount = (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        if ($adminCount > 0) {
            throw new RuntimeException('An administrator already exists. Use that administrator email to reset its password.');
        }
        $adminId = db_insert('users', [
            'name' => $name,
            'email' => $email,
            'phone' => '',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active',
            'target_year' => (int) date('Y'),
            'class' => '',
            'city' => '',
            'avatar_seed' => substr(md5($email), 0, 8),
            'verify_token' => bin2hex(random_bytes(16)),
            'last_login_at' => now(),
            'created_at' => now(),
        ]);
    }
    $pdo->commit();
    if (@file_put_contents($lockFile, 'used ' . now() . "\n", LOCK_EX) === false) {
        fwrite(STDERR, "WARNING: recovery completed but lock file could not be written. Remove the env secret immediately.\n");
    }
    fwrite(STDOUT, "Administrator recovery complete for " . $email . ". Student accounts and progress were not changed.\n");
    fwrite(STDOUT, "IMPORTANT: remove NEET_ADMIN_RECOVERY_SECRET from the host and redeploy now.\n");
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
