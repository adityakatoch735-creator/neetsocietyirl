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
<main class="auth-shell auth-new-shell">
  <section class="auth-new-main" aria-label="Sign in">
    <div class="auth-new-top">
      <a class="logo auth-new-logo" href="<?= e(url('index.php')) ?>">
        <span class="mark"><?= icon('heart', 22) ?></span>
        <span><b><?= e(cfg('brand.name')) ?></b><span><?= e(cfg('brand.suffix')) ?></span></span>
      </a>
      <a class="auth-back-link" href="<?= e(url('index.php')) ?>">Back to home <span aria-hidden="true">↗</span></a>
    </div>

    <div class="auth-new-content">
      <div class="auth-new-heading">
        <span class="auth-kicker"><i></i> YOUR NEET PREP SPACE</span>
        <h1>Welcome<br><em>back.</em></h1>
        <p>Pick up right where you left off. Your roadmap, practice and progress are waiting.</p>
      </div>

      <div class="auth-new-form-card">
        <div class="auth-form-heading">
          <div><span class="auth-form-step">STUDENT ACCESS</span><h2>Sign in to continue</h2></div>
          <span class="auth-secure-mark" aria-label="Secure sign in">✦</span>
        </div>

        <?php if ($ERR): ?><div class="alert err" role="alert"><?= e($ERR) ?></div><?php endif; ?>
        <?= flash_out('ok') ?>
        <?= flash_out('info', 'tip') ?>

        <form method="post" class="form auth-new-form" id="authForm" data-auth-mode="signin" autocomplete="on">
          <?= csrf_field() ?>
          <label for="loginEmail">Email address
            <input class="field" id="loginEmail" type="email" name="email" required value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="username" autofocus>
          </label>
          <label for="loginPassword">Password
            <input class="field" id="loginPassword" type="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
          </label>
          <div class="auth-form-meta">
            <span><i class="auth-check-dot"></i> Your progress stays saved</span>
            <a href="<?= e(url('portal/forgot.php')) ?>">Forgot password?</a>
          </div>
          <button class="btn btn-primary btn-block btn-lg auth-submit" type="submit">Continue to your dashboard <span aria-hidden="true">→</span></button>
        </form>
        <div id="firebaseStatus" class="alert tip" role="status" aria-live="polite" hidden></div>

        <?php if (firebase_enabled()): ?>
          <div class="divider auth-new-divider">or</div>
          <button class="btn btn-ghost btn-block auth-google-button" type="button" id="googleAuthButton"><?= icon('google', 20) ?> Continue with Google</button>
        <?php endif; ?>

        <?php if (registration_open()): ?>
          <p class="auth-new-foot">New to NEET Society? <a href="<?= e(url('portal/signup.php')) ?>">Create your free account <span aria-hidden="true">→</span></a></p>
        <?php else: ?>
          <p class="auth-new-foot auth-invite-note">Invite-only access · Need an account? Contact <?= e(cfg('support_email')) ?></p>
        <?php endif; ?>
      </div>
      <p class="auth-privacy-note">By signing in, you agree to use this portal for your own preparation.</p>
    </div>
    <div class="auth-new-bottom"><span>© <?= date('Y') ?> <?= e(cfg('brand.name')) ?><?= e(cfg('brand.suffix')) ?></span><span>Built for focused preparation.</span></div>
  </section>

  <aside class="auth-new-aside" aria-label="Your preparation journey">
    <div class="auth-aside-orbit auth-orbit-one"></div><div class="auth-aside-orbit auth-orbit-two"></div>
    <div class="auth-aside-top"><span class="auth-live-dot"></span> THE NEXT CHAPTER STARTS HERE</div>
    <div class="auth-aside-center">
      <div class="auth-emblem"><span>NS</span><i>✦</i></div>
      <span class="auth-aside-label">A smarter way to prepare</span>
      <h2>Small steps.<br><em>Big milestones.</em></h2>
      <p>Stay consistent with a clear roadmap, focused practice and a record of how far you’ve come.</p>
      <div class="auth-feature-list">
        <div><span class="auth-feature-icon">01</span><span><b>Structured roadmap</b><small>Know what to study next</small></span><span class="auth-feature-arrow">↗</span></div>
        <div><span class="auth-feature-icon">02</span><span><b>Focused practice</b><small>Build confidence question by question</small></span><span class="auth-feature-arrow">↗</span></div>
        <div><span class="auth-feature-icon">03</span><span><b>Progress that stays</b><small>Continue across your devices</small></span><span class="auth-feature-arrow">↗</span></div>
      </div>
    </div>
    <div class="auth-aside-bottom"><span>PREPARE WITH PURPOSE</span><span>✦</span><span>MOVE WITH CONFIDENCE</span></div>
  </aside>
</main>
<?php
require_once __DIR__ . '/../includes/firebase.php';
if (firebase_enabled()):
  $firebaseClientConfig = firebase_client_config();
?>
<script>window.NEET_FIREBASE_CONFIG = <?= json_encode($firebaseClientConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script type="module" src="<?= e(url('assets/js/firebase-auth.js')) ?>?v=4"></script>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
