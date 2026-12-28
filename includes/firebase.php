<?php
/**
 * Firebase Authentication bridge for the existing NEET Society PHP account system.
 * Firebase proves the identity; the local users table remains the source of roles,
 * student profile data, attempts and progress.
 */
require_once __DIR__ . '/auth.php';

function firebase_client_config(): array
{
    $projectId = trim((string) cfg('firebase.project_id', ''));
    return [
        'apiKey' => trim((string) cfg('firebase.api_key', '')),
        'authDomain' => trim((string) cfg('firebase.auth_domain', $projectId ? $projectId . '.firebaseapp.com' : '')),
        'projectId' => $projectId,
        'appId' => trim((string) cfg('firebase.app_id', '')),
        'messagingSenderId' => trim((string) cfg('firebase.messaging_sender_id', '')),
    ];
}

function firebase_enabled(): bool
{
    $c = firebase_client_config();
    return $c['apiKey'] !== '' && $c['authDomain'] !== '' && $c['projectId'] !== '' && $c['appId'] !== '';
}

/**
 * Add the Firebase UID column safely to installations created before Firebase was added.
 * Existing user rows are not rewritten and the column is nullable for legacy accounts.
 */
function firebase_ensure_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (is_sqlite()) {
        $columns = q_all('PRAGMA table_info(users)');
        $names = array_map(static fn($row) => (string) $row['name'], $columns);
        if (!in_array('firebase_uid', $names, true)) {
            db()->exec('ALTER TABLE users ADD COLUMN firebase_uid TEXT NULL');
        }
        db()->exec('CREATE UNIQUE INDEX IF NOT EXISTS uq_users_firebase_uid ON users(firebase_uid)');
        return;
    }

    $column = q_one("SHOW COLUMNS FROM users LIKE 'firebase_uid'");
    if (!$column) {
        db()->exec('ALTER TABLE users ADD COLUMN firebase_uid VARCHAR(128) NULL');
    }
    $index = q_one("SHOW INDEX FROM users WHERE Key_name = 'uq_users_firebase_uid'");
    if (!$index) {
        db()->exec('CREATE UNIQUE INDEX uq_users_firebase_uid ON users(firebase_uid)');
    }
}

/**
 * Ask Firebase Authentication to resolve and validate the supplied ID token.
 * Firebase rejects expired, malformed, revoked/invalid credentials at this endpoint.
 */
function firebase_lookup_id_token(string $idToken): ?array
{
    $apiKey = trim((string) cfg('firebase.api_key', ''));
    if ($apiKey === '' || $idToken === '' || strlen($idToken) > 12000 || !function_exists('curl_init')) {
        return null;
    }

    $url = 'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . rawurlencode($apiKey);
    $payload = json_encode(['idToken' => $idToken], JSON_UNESCAPED_SLASHES);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $status !== 200) {
        return null;
    }
    $data = json_decode((string) $body, true);
    $user = $data['users'][0] ?? null;
    if (!is_array($user)
        || empty($user['localId'])
        || empty($user['email'])
        || empty($user['emailVerified'])
        || !empty($user['disabled'])) {
        return null;
    }

    $email = strtolower(trim((string) $user['email']));
    if (!valid_email($email)) {
        return null;
    }
    $user['email'] = $email;
    return $user;
}

/** Safely create or link one Firebase-authenticated student to a local account. */
function firebase_provision_local_user(array $firebaseUser, array $profile, string $intent): array
{
    $uid = trim((string) ($firebaseUser['localId'] ?? ''));
    $email = strtolower(trim((string) ($firebaseUser['email'] ?? '')));
    if ($uid === '' || strlen($uid) > 128 || !valid_email($email)) {
        return [false, 'Firebase did not return a valid account identity.'];
    }

    firebase_ensure_schema();
    $byUid = q_one('SELECT * FROM users WHERE firebase_uid = ?', [$uid]);
    $byEmail = q_one('SELECT * FROM users WHERE email = ?', [$email]);

    if ($byUid && strtolower((string) $byUid['email']) !== $email) {
        return [false, 'The Firebase account email does not match its linked NEET Society account. Contact support.'];
    }
    if ($byEmail && !empty($byEmail['firebase_uid']) && !hash_equals((string) $byEmail['firebase_uid'], $uid)) {
        return [false, 'This NEET Society account is already linked to a different Firebase login. Contact support.'];
    }

    $user = $byUid ?: $byEmail;
    if (!$user) {
        if ($intent !== 'signup') {
            return [false, 'No NEET Society account matches this login. Create an account first.'];
        }
        if (!registration_open()) {
            return [false, registration_closed_message()];
        }

        $name = trim((string) ($profile['name'] ?? $firebaseUser['displayName'] ?? ''));
        $name = preg_replace('/\s+/u', ' ', $name);
        if (mb_strlen((string) $name) < 2 || mb_strlen((string) $name) > 120) {
            return [false, 'Please enter your full name (2–120 characters).'];
        }

        $year = (int) ($profile['target_year'] ?? ((int) date('Y') + 1));
        $year = max((int) date('Y'), min((int) date('Y') + 4, $year));
        $class = trim((string) ($profile['class'] ?? 'Class 11'));
        if (!in_array($class, ['Class 11', 'Class 12', 'Dropper (12th done)', 'Other'], true)) {
            $class = 'Other';
        }
        $city = trim((string) ($profile['city'] ?? ''));
        $city = mb_substr($city, 0, 80);

        // The random password is never sent to or stored in the browser. Firebase owns
        // the credential; this inaccessible hash satisfies the legacy local schema.
        $randomPassword = bin2hex(random_bytes(32));
        [$created, $result] = create_account([
            'name' => $name,
            'email' => $email,
            'password' => $randomPassword,
            'target_year' => $year,
            'class' => $class,
            'city' => $city,
        ], 'student');

        if (!$created) {
            // Handle a concurrent signup that inserted the same email first.
            $user = q_one('SELECT * FROM users WHERE email = ?', [$email]);
            if (!$user) {
                return [false, (string) $result];
            }
        } else {
            $user = $result;
        }
    }

    if (($user['status'] ?? '') === 'blocked') {
        return [false, 'This account has been blocked by the portal administrator.'];
    }
    if (cfg('kanika_only', false) && ($user['role'] ?? '') === 'student'
        && mb_strtolower(trim((string) $user['name'])) !== 'kanika') {
        return [false, 'This private portal is reserved for the approved student account.'];
    }
    if (!empty($user['firebase_uid']) && !hash_equals((string) $user['firebase_uid'], $uid)) {
        return [false, 'This NEET Society account is already linked to a different Firebase login. Contact support.'];
    }

    try {
        db_update('users', (int) $user['id'], [
            'firebase_uid' => $uid,
            // Firebase has just verified control of this exact email address.
            'status' => 'active',
        ]);
    } catch (Throwable $e) {
        error_log('Firebase account link failed for local user ' . (int) $user['id']);
        return [false, 'Could not link this Firebase account. Please try again or contact support.'];
    }

    $user = q_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    if (!$user || ($user['status'] ?? '') !== 'active') {
        return [false, 'This NEET Society account is not active. Contact support.'];
    }
    return [true, $user];
}
