<?php
/** Email confirmation link target (only used when require_verify = true). */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
$t = trim((string) ($_GET['token'] ?? ''));
$u = $t ? q_one('SELECT * FROM users WHERE verify_token = ?', [$t]) : null;
if (!$u) {
    flash('info', 'That confirmation link is not valid.');
    redirect('portal/login.php');
}
db_update('users', (int) $u['id'], ['status' => 'active', 'verify_token' => '']);
login_user((int) $u['id']);
flash('ok', 'Email confirmed — welcome in, ' . $u['name'] . '.');
redirect('portal/roadmap.php');
