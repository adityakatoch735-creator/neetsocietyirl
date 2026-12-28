<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/firebase.php';
if (is_logged_in()) { redirect('portal/roadmap.php'); }

$ERR = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = (string) ($_POST['email'] ?? '');
    [$ok, $res] = attempt_login($email, (string) ($_POST['password'] ?? ''));
    if ($ok) {
        $to = $_SESSION['after_login'] ?? 'portal/roadmap.php';
        unset($_SESSION['after_login']);
        redirect($to);
    }
    $ERR = $res;
}

$PAGE_TITLE = 'Sign in to the portal';
$BODY_CLASS = 'dark-canvas';
require __DIR__ . '/../partials/head.php';
?>
<div class="auth-shell">
  <div class="auth-card auth-login-card">
    <a class="logo" href="<?= e(url('index.php')) ?>" style="font-size:21px;margin-bottom:18px">
      <span class="mark"><?= icon('heart', 22) ?></span>
      <span><b><?= e(cfg('brand.name')) ?></b><span><?= e(cfg('brand.suffix')) ?></span></span>
    </a>
    <h1>Portal access</h1>
    <p class="sub">Identify yourself to continue. Your progress is saved to this account.</p>

    <?php if ($ERR): ?><div class="alert err"><?= e($ERR) ?></div><?php endif; ?>
    <?= flash_out('ok') ?>
    <?= flash_out('info', 'tip') ?>

    <form method="post" class="form" id="authForm" data-auth-mode="signin">
      <?= csrf_field() ?>
      <label>Email<input class="field" type="email" name="email" required value="<?= e($email) ?>" autofocus></label>
      <label>Password<input class="field" type="password" name="password" required></label>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Sign in <?= icon('arrow', 19) ?></button>
      <button class="btn btn-ghost btn-block" type="button" id="legacyLoginButton" style="margin-top:8px">Use my original NEET Society password</button>
      <p class="tiny muted center" style="margin-top:4px">
        Forgot your password? <a href="<?= e(url('portal/forgot.php')) ?>"><b>Reset it</b></a>
      </p>
    </form>
    <div id="firebaseStatus" class="alert tip" role="status" aria-live="polite" hidden></div>

    <?php if (firebase_enabled()): ?>
      <div class="divider">or</div>
      <button class="btn btn-ghost btn-block" type="button" id="googleAuthButton"><?= icon('google', 20) ?> Continue with Google</button>
    <?php endif; ?>

    <?php if (registration_open()): ?>
      <p class="auth-foot">New here? <a href="<?= e(url('portal/signup.php')) ?>"><b>Create a free account →</b></a></p>
    <?php else: ?>
      <p class="auth-foot tiny muted">Invite-only portal · accounts are created by your teacher (<?= e(cfg('support_email')) ?>)</p>
    <?php endif; ?>
  </div>
</div>
<?php
require_once __DIR__ . '/../includes/firebase.php';
if (firebase_enabled()):
  $firebaseClientConfig = firebase_client_config();
?>
<script>window.NEET_FIREBASE_CONFIG = <?= json_encode($firebaseClientConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script type="module" src="<?= e(url('assets/js/firebase-auth.js')) ?>?v=3"></script>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
