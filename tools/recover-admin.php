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
try {
    if (q_one("SELECT key_name FROM settings WHERE key_name = ?", ['admin_recovery_used'])) {
        fwrite(STDERR, "Recovery has already been used on this database.\n");
        exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Could not verify recovery lock in the database. No changes made.\n");
    exit(1);
}
// GitHub Actions supplies these values as encrypted secrets. Never prompt or echo
// credentials in non-interactive mode. Local CLI use retains the interactive prompts.
if (getenv('CI') === 'true') {
    $provided = (string) (getenv('NEET_ADMIN_RECOVERY_CONFIRM') ?: '');
    $name = trim((string) (getenv('NEET_ADMIN_RECOVERY_NAME') ?: ''));
    $email = strtolower(trim((string) (getenv('NEET_ADMIN_RECOVERY_EMAIL') ?: '')));
    $password = (string) (getenv('NEET_ADMIN_RECOVERY_PASSWORD') ?: '');
} else {
    fwrite(STDOUT, 'Recovery secret: ');
    $provided = trim((string) fgets(STDIN));
    fwrite(STDOUT, 'Administrator display name: ');
    $name = trim((string) fgets(STDIN));
    fwrite(STDOUT, 'Administrator email: ');
    $email = strtolower(trim((string) fgets(STDIN)));
    fwrite(STDOUT, 'New password (12+ characters): ');
    $password = rtrim((string) fgets(STDIN), "\\r\\n");
}
if (!hash_equals($expected, $provided)) {
    fwrite(STDERR, "Authorization failed.\\n");
    exit(1);
}
if ($name === '' || $email === '' || $password === '') {
    fwrite(STDERR, "Required recovery values are missing. No changes made.\\n");
    exit(1);
}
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
    $admins = q_all("SELECT id FROM users WHERE role = 'admin' ORDER BY id");
    if ($existing) {
        $adminId = (int) $existing['id'];
    } elseif (count($admins) === 1) {
        // A single existing administrator can be recovered without knowing its old email.
        $adminId = (int) $admins[0]['id'];
    } elseif (count($admins) > 1) {
        throw new RuntimeException('Multiple administrators exist. Enter the email of the admin account you intend to recover.');
    } else {
        $adminId = 0;
    }
    if ($adminId > 0) {
        db_update('users', $adminId, [
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active',
        ]);
    } else {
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
    db_insert('settings', ['key_name' => 'admin_recovery_used', 'value' => now()]);
    $pdo->commit();
    fwrite(STDOUT, "Administrator recovery complete for " . $email . ". Student accounts and progress were not changed.\n");
    fwrite(STDOUT, "IMPORTANT: remove NEET_ADMIN_RECOVERY_SECRET from the host and redeploy now.\n");
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
