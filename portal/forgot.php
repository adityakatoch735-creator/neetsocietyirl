<?php
/** Password reset. Works in two modes: token present = set new password. */
require_once __DIR__ . '/../includes/bootstrap.php';
$ACTIVE = '';
$ERR = ''; $OK = '';
$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$userRow = $token ? q_one('SELECT * FROM users WHERE reset_token = ? AND reset_expires > ?', [$token, now()]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (empty($_POST['request'])) {
        /* stage 2: set the new password */
        if (!$userRow) {
            $ERR = 'That reset link has expired. Request a new one.';
        } elseif (strlen((string) ($_POST['password'] ?? '')) < 8) {
            $ERR = 'The new password must be at least 8 characters.';
        } else {
            db_update('users', (int) $userRow['id'], [
                'password_hash' => password_hash((string) $_POST['password'], PASSWORD_DEFAULT),
                'reset_token' => '', 'reset_expires' => null,
            ]);
            flash('ok', 'Password changed. Sign in with the new one.');
            redirect('portal/login.php');
        }
    } else {
        /* stage 1: generate the link */
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $u = q_one('SELECT * FROM users WHERE email = ?', [$email]);
        if ($u) {
            $t = bin2hex(random_bytes(20));
            db_update('users', (int) $u['id'], ['reset_token' => $t, 'reset_expires' => date('Y-m-d H:i:s', strtotime('+2 hours'))]);
            $link = url('portal/forgot.php?token=' . $t);
            $body = "Hi {$u['name']},\n\nReset your password within 2 hours:\n{$link}\n\nIf you did not ask for this, ignore the mail.";
            $sent = @mail($u['email'], 'Reset your password', $body, 'From: ' . cfg('support_email'));
            $OK = $sent
                ? 'A reset link has been emailed to ' . $email . '.'
                : 'This host cannot send email, so use this link directly: <a href="' . e($link) . '"><b>open reset link</b></a>';
        } else {
            $OK = 'If that email is registered, a reset link has been sent.';
        }
    }
}

$PAGE_TITLE = 'Reset password';
$BODY_CLASS = 'dark-canvas';
require __DIR__ . '/../partials/head.php';
?>
<div class="auth-shell">
  <div class="auth-card">
    <h1><?= $userRow ? 'Choose a new password' : 'Reset your password' ?></h1>
    <p class="sub"><?= $userRow ? e($userRow['email']) : 'Enter the email you signed up with.' ?></p>
    <?php if ($ERR): ?><div class="alert err"><?= e($ERR) ?></div><?php endif; ?>
    <?php if ($OK): ?><div class="alert ok"><?= $OK ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <?php if ($userRow): ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label>New password<input class="field" type="password" name="password" required minlength="8" autofocus></label>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Save new password</button>
      <?php else: ?>
        <input type="hidden" name="request" value="1">
        <label>Email<input class="field" type="email" name="email" required autofocus></label>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Send reset link</button>
      <?php endif; ?>
    </form>
    <p class="auth-foot"><a href="<?= e(url('portal/login.php')) ?>"><?= icon('back', 15) ?> Back to sign in</a></p>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
