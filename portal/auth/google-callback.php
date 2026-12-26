<?php
/**
 * Google sign-in step 2: exchange the code, verify the ID token signature
 * against Google's JWKS, then create/sign-in the local account.
 * Needs the openssl + curl extensions (present on every normal shared host).
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

if (!cfg('google.client_id')) {
    flash('info', 'Google sign-in is not configured here.');
    redirect('portal/login.php');
}
start_session();

$code = (string) ($_GET['code'] ?? '');
$state = (string) ($_GET['state'] ?? '');
if (!$code || empty($_SESSION['gstate']) || !hash_equals((string) $_SESSION['gstate'], $state)) {
    unset($_SESSION['gstate']);
    flash('info', 'Google sign-in was cancelled or the state check failed. Try again.');
    redirect('portal/login.php');
}
unset($_SESSION['gstate']);

/* ---- token exchange ---- */
$resp = curl_post(cfg('google.token_uri', 'https://oauth2.googleapis.com/token'), [
    'code'          => $code,
    'client_id'     => cfg('google.client_id'),
    'client_secret' => cfg('google.client_secret'),
    'redirect_uri'  => cfg('google.redirect_uri') ?: url('portal/auth/google-callback.php'),
    'grant_type'    => 'authorization_code',
]);
$idToken = (string) ($resp['id_token'] ?? '');
if (!$idToken) {
    flash('info', 'Google did not return a token: ' . ($resp['error_description'] ?? 'unknown error'));
    redirect('portal/login.php');
}

/* ---- verify the JWT (alg RS256, iss, aud, exp) ---- */
$claims = google_verify_jwt($idToken, (string) cfg('google.client_id'));
if (!$claims || empty($claims['email'])) {
    flash('info', 'Could not verify the Google account. Please use email + password.');
    redirect('portal/login.php');
}

$email = strtolower((string) $claims['email']);
$u = q_one('SELECT * FROM users WHERE email = ? OR google_id = ?', [$email, (string) ($claims['sub'] ?? '')]);
if (!$u && !google_provisioning_allowed()) {
    // A Google sign-in can never create an account unless the owner explicitly turned on
    // google_auto_signup (it stays off by default, so an invite-only portal has no side door).
    flash('info', 'No account matches that Google login. Ask your teacher to create your account first.');
    redirect('portal/login.php');
}
if (!$u) {
    $id = db_insert('users', [
        'name' => (string) ($claims['name'] ?? 'Student'),
        'email' => $email, 'phone' => '', 'password_hash' => '',
        'role' => 'student', 'status' => 'active',
        'target_year' => (int) date('Y') + 1, 'class' => '', 'city' => '',
        'avatar_seed' => substr(md5($email), 0, 8),
        'google_id' => (string) ($claims['sub'] ?? ''),
        'created_at' => now(), 'last_login_at' => now(),
    ]);
    log_activity($id, 'signup');
    $u = q_one('SELECT * FROM users WHERE id = ?', [$id]);
} elseif (!empty($claims['sub']) && $u['google_id'] !== $claims['sub']) {
    db_update('users', (int) $u['id'], ['google_id' => (string) $claims['sub']]);
}
if (($u['status'] ?? '') === 'blocked') {
    flash('info', 'This account has been blocked by the portal administrator.');
    redirect('portal/login.php');
}
login_user((int) $u['id']);
flash('ok', 'Welcome back, ' . $u['name'] . '.');
redirect('portal/roadmap.php');


/* ------------------------------------------------------------------ */
function curl_post(string $url, array $fields): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        return ['error_description' => 'network error: ' . $err];
    }
    return json_decode((string) $body, true) ?: ['error_description' => 'unreadable response'];
}

/**
 * Verifies a Google ID token: header alg must be RS256, key from Google's JWKS,
 * aud must be our client id, iss must be Google, exp must be in the future.
 */
function google_verify_jwt(string $jwt, string $clientId): ?array
{
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) { return null; }
    [$h64, $p64, $s64] = $parts;
    $header = json_decode(b64url_decode($h64), true);
    $claims = json_decode(b64url_decode($p64), true);
    if (!$header || !$claims) { return null; }
    if (($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) { return null; }
    if (($claims['aud'] ?? '') !== $clientId) { return null; }
    if (!in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)) { return null; }
    if (!empty($claims['exp']) && $claims['exp'] < time() - 60) { return null; }

    $jwks = google_jwks();
    $key = null;
    foreach ($jwks as $k) {
        if (($k['kid'] ?? '') === $header['kid']) { $key = $k; break; }
    }
    if (!$key) { return null; }

    $pem = google_pem_from_jwk($key);
    $sig = b64url_decode($s64);
    $ok = @openssl_verify($h64 . '.' . $p64, $sig, $pem, OPENSSL_ALGO_SHA256);
    if ($ok !== 1) { return null; }
    return $claims;
}

function b64url_decode(string $s): string
{
    $s = strtr($s, '-_', '+/');
    $pad = strlen($s) % 4;
    if ($pad) { $s .= str_repeat('=', 4 - $pad); }
    return (string) base64_decode($s);
}

function google_jwks(): array
{
    $ch = curl_init((string) cfg('google.jwks_uri', 'https://www.googleapis.com/oauth2/v3/certs'));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $body = curl_exec($ch);
    curl_close($ch);
    $j = json_decode((string) $body, true);
    return $j['keys'] ?? [];
}

function google_pem_from_jwk(array $jwk): string
{
    $mod = b64url_decode((string) $jwk['n']);
    $exp = b64url_decode((string) $jwk['e']);
    $encMod = base64_encode("\x00" . $mod);           // force a positive integer
    $encExp = base64_encode($exp);
    $der = "\x30" . google_der_len(strlen($encMod) + strlen($encExp) + 4)
         . "\x02" . google_der_len(strlen($encMod)) . $encMod
         . "\x02" . google_der_len(strlen($encExp)) . $encExp;
    // RSA public key: SEQUENCE { SEQUENCE { OID NULL }, BIT STRING }
    $alg = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
    $bits = "\x00" . $der;
    $seq = $alg . "\x03" . google_der_len(strlen($bits)) . $bits;
    $pemBody = chunk_split(base64_encode("\x30" . google_der_len(strlen($seq)) . $seq), 64, "\n");
    return "-----BEGIN PUBLIC KEY-----\n$pemBody-----END PUBLIC KEY-----\n";
}

function google_der_len(int $n): string
{
    if ($n < 128) { return chr($n); }
    $b = '';
    while ($n > 0) { $b = chr($n % 256) . $b; $n >>= 8; }
    return chr(0x80 | strlen($b)) . $b;
}
