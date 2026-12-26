<?php
/**
 * Google sign-in step 1. Only active when google.client_id is set in config.
 * Creates the OAuth consent URL and stores a state token for the callback.
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
if (!cfg('google.client_id')) {
    flash('info', 'Google sign-in is not configured on this install yet. Use email + password.');
    redirect('portal/login.php');
}
start_session();
$state = bin2hex(random_bytes(16));
$_SESSION['gstate'] = $state;
$p = [
    'client_id'     => cfg('google.client_id'),
    'redirect_uri'  => cfg('google.redirect_uri') ?: url('portal/auth/google-callback.php'),
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $state,
    'prompt'        => 'select_account',
];
redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($p));
