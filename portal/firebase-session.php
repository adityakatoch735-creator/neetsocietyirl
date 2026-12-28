<?php
/** Exchange a Firebase-verified identity for the existing NEET Society PHP session. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/firebase.php';

header('Cache-Control: no-store, private');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}
if (!firebase_enabled()) {
    json_out(['ok' => false, 'message' => 'Firebase Authentication has not been configured yet.'], 503);
}
$sentCsrf = (string) ($_POST['csrf'] ?? '');
if ($sentCsrf === '' || !hash_equals(csrf_token(), $sentCsrf)) {
    json_out(['ok' => false, 'message' => 'Your session expired. Refresh this page and try again.'], 419);
}

$intent = (string) ($_POST['intent'] ?? '');
if (!in_array($intent, ['signin', 'signup'], true)) {
    json_out(['ok' => false, 'message' => 'Invalid authentication request.'], 400);
}

$idToken = (string) ($_POST['id_token'] ?? '');
$firebaseUser = firebase_lookup_id_token($idToken);
if (!$firebaseUser) {
    json_out(['ok' => false, 'message' => 'Firebase could not verify this login. Check your email verification and sign in again.'], 401);
}

[$ok, $result] = firebase_provision_local_user($firebaseUser, $_POST, $intent);
if (!$ok) {
    json_out(['ok' => false, 'message' => (string) $result], 403);
}

login_user((int) $result['id']);
$to = (string) ($_SESSION['after_login'] ?? '');
unset($_SESSION['after_login']);
if ($to === '' || $to[0] !== '/' || str_starts_with($to, '//')) {
    $to = '/portal/roadmap.php';
}
json_out(['ok' => true, 'redirect' => $to]);
