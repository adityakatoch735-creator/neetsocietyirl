<?php
/** Authentication + authorisation. */
require_once __DIR__ . '/helpers.php';

function current_user(): ?array
{
    start_session();
    $uid = $_SESSION['uid'] ?? 0;
    if (!$uid) {
        return null;
    }
    static $user = null;
    static $loadedFor = null;
    if ($user === null || $loadedFor !== $uid) {
        $user = q_one('SELECT * FROM users WHERE id = ?', [$uid]);
        $loadedFor = $uid;
        if (!$user) {
            unset($_SESSION['uid']);
            return null;
        }
        if ($user['status'] === 'blocked'
            || (cfg('kanika_only', false) && $user['role'] === 'student'
                && mb_strtolower(trim((string) $user['name'])) !== 'kanika')) {
            unset($_SESSION['uid']);
            return null;
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        start_session();
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('portal/login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Admins only. <a href="' . e(url('portal/dashboard.php')) . '">Back to your dashboard</a>.');
    }
    return $u;
}

function login_user(int $id): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    q('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $id]);
}

function logout_user(): void
{
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();

    /* The page that gets redirected to reads its "Signed out" notice from the session we
       just destroyed, and the id we destroy is still the id in this request's cookie.
       Start a clean session and mint a new id: the flash survives, the old row is gone. */
    start_session();
    session_regenerate_id(true);
}

/**
 * Can a stranger create an account right now? One switch drives signup.php, the landing
 * page CTAs, Google sign-in and the "New here?" link, so a private portal cannot be
 * entered from a side door. Admin-created accounts do NOT go through the public gate —
 * they call create_account() directly.
 */
function registration_open(): bool
{
    // Kanika-only deployment is private regardless of an accidental open-signup env var.
    if (cfg('kanika_only', false) || !cfg('public_registration', true)) {
        return false;
    }
    return !student_cap_reached();
}

/**
 * How many student accounts may exist? 0 = unlimited. This limit is enforced on EVERY
 * creation path - public signup AND the admin's 'Add a student account' form - so a
 * one-student portal really cannot grow a second student, no matter who clicks.
 */
function student_cap_reached(): bool
{
    $cap = (int) cfg('max_students', 0);
    if ($cap <= 0) {
        return false;
    }
    try {
        return (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'student'") >= $cap;
    } catch (Throwable $e) {
        return true;
    }
}

/** Google sign-in must never invent an account unless the operator opted in explicitly. */
function google_provisioning_allowed(): bool
{
    return (bool) cfg('google_auto_signup', false) && registration_open() && !student_cap_reached();
}

/** Where a 'Sign up' call-to-action should point: signup when open, sign-in when closed. */
function signup_href(): string
{
    return url(registration_open() ? 'portal/signup.php' : 'portal/login.php');
}

/** Closed-portal wording, shared by the signup page and Google sign-in. */
function registration_closed_message(): string
{
    return 'This portal is invite-only. Ask your teacher to create your account.';
}

function valid_email(string $e): bool
{
    return (bool) filter_var($e, FILTER_VALIDATE_EMAIL) && strlen($e) <= 190;
}

/** Public signup entry point: the invite-only gate, then the shared validator. */
function register_user(array $in): array
{
    if (!registration_open()) {
        return [false, registration_closed_message()];
    }
    return create_account($in);
}

/**
 * Validate and insert an account. Both public signup and Admin -> 'Add a student' call
 * this, so an admin can create accounts while registration is switched off, and neither
 * path can skip validation. Passwords are hashed with password_hash() and never stored,
 * echoed or hard-coded anywhere.
 *
 * @return array{0:bool,1:string|array}  [ok, error message | created user row]
 */
function create_account(array $in, string $role = 'student'): array
{
    $name  = trim((string) ($in['name'] ?? ''));
    $email = strtolower(trim((string) ($in['email'] ?? '')));
    $pass  = (string) ($in['password'] ?? '');

    if (mb_strlen($name) < 2) {
        return [false, 'Please enter your full name.'];
    }
    if (!valid_email($email)) {
        return [false, 'That email address does not look right.'];
    }
    if (strlen($pass) < 8) {
        return [false, 'Password must be at least 8 characters.'];
    }
    if (strtolower($pass) === 'password' || strlen($pass) < 8) {
        return [false, 'Choose a stronger password (8+ characters).'];
    }
    if (q_one('SELECT id FROM users WHERE email = ?', [$email])) {
        return [false, 'An account already exists with this email. Try signing in instead.'];
    }
    if ($role === 'student' && cfg('kanika_only', false) && mb_strtolower($name) !== 'kanika') {
        return [false, 'This private portal is reserved for the student account named Kanika.'];
    }
    if ($role === 'student' && student_cap_reached()) {
        $cap = (int) cfg('max_students', 0);
        return [false, 'This portal is limited to ' . $cap . ' student account' . ($cap === 1 ? '' : 's')
            . '. Delete or rename the existing one first.'];
    }

    $id = db_insert('users', [
        'name'          => $name,
        'email'         => $email,
        'phone'         => trim($in['phone'] ?? ''),
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        'role'          => $role,
        'status'        => cfg('require_verify') ? 'pending' : 'active',
        'target_year'   => (int) ($in['target_year'] ?? date('Y')),
        'class'         => trim($in['class'] ?? ''),
        'city'          => trim($in['city'] ?? ''),
        'avatar_seed'   => substr(md5($email), 0, 8),
        'verify_token'  => bin2hex(random_bytes(16)),
        'last_login_at' => now(),
        'created_at'    => now(),
    ]);
    $u = q_one('SELECT * FROM users WHERE id = ?', [$id]);
    log_activity($id, $role === 'admin' ? 'admin_created' : 'signup');
    return [true, $u];
}

/**
 * Set a password for an existing account (admin reset, or the user's own change).
 * Returns [ok, message]. Destroying that user's sessions is deliberate: a reset must not
 * leave an old cookie working on a box someone else still has open.
 */
function set_password(int $userId, string $pass): array
{
    if (strlen($pass) < 8) {
        return [false, 'Password must be at least 8 characters.'];
    }
    if (strtolower($pass) === 'password') {
        return [false, 'Choose a stronger password.'];
    }
    db_update('users', $userId, ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
    try {
        q('DELETE FROM sessions WHERE user_id = ?', [$userId]);
    } catch (Throwable $e) {
        // sessions table not in use on this host; nothing to clear
    }
    log_activity($userId, 'password_reset');
    return [true, 'Password updated. The old sessions were signed out.'];
}

function attempt_login(string $email, string $pass): array
{
    start_session();
    $email = strtolower(trim($email));
    $fails = $_SESSION['login_fails'] ?? ['n' => 0, 't' => time()];
    if ($fails['n'] >= 6 && time() - $fails['t'] < 300) {
        return [false, 'Too many wrong attempts. Wait 5 minutes and try again.'];
    }
    $u = q_one('SELECT * FROM users WHERE email = ?', [$email]);
    if (!$u || !$u['password_hash'] || !password_verify($pass, $u['password_hash'])) {
        $_SESSION['login_fails'] = ['n' => $fails['n'] + 1, 't' => $fails['t'] ?: time()];
        return [false, 'Email or password is incorrect.'];
    }
    if ($u['status'] === 'pending') {
        return [false, 'Confirm your email first — check your inbox for the link.'];
    }
    if (cfg('kanika_only', false) && $u['role'] === 'student'
        && mb_strtolower(trim((string) $u['name'])) !== 'kanika') {
        return [false, 'This private portal is reserved for Kanika.'];
    }
    unset($_SESSION['login_fails']);
    // transparent re-hash if PHP's default algorithm changed
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        db_update('users', (int) $u['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
    }
    login_user((int) $u['id']);
    return [true, $u];
}
