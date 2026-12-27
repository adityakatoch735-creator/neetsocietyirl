<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (is_logged_in()) { redirect('portal/roadmap.php'); }

$ERR = '';
$OLD = ['name' => '', 'email' => '', 'target_year' => date('Y', strtotime('+6 months')), 'class' => 'Class 11', 'city' => ''];
$YEARS = [(int) date('Y'), (int) date('Y') + 1, (int) date('Y') + 2, (int) date('Y') + 3];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($OLD as $k => $v) { $OLD[$k] = trim((string) ($_POST[$k] ?? '')); }
    [$ok, $res] = register_user($_POST);
    if ($ok) {
        if ($res['status'] === 'pending') {
            $link = url('portal/auth/verify.php?token=' . $res['verify_token']);
            $sent = @mail($res['email'], 'Confirm your account',
                "Hi {$res['name']},\n\nConfirm your account: {$link}\n", 'From: ' . cfg('support_email'));
            flash('info', $sent
                ? 'We emailed a confirmation link to ' . $res['email'] . '.'
                : 'This host cannot send mail, so confirm with this link: ' . $link);
            redirect('portal/login.php');
        }
        login_user((int) $res['id']);
        flash('ok', 'Welcome aboard, ' . $res['name'] . '. Your roadmap is ready.');
        redirect('portal/roadmap.php');
    }
    $ERR = $res;
}

$PAGE_TITLE = 'Create your free account';
$BODY_CLASS = 'dark-canvas';
require __DIR__ . '/../partials/head.php';
?>
<div class="auth-shell">
  <div class="auth-card">
    <a class="logo" href="<?= e(url('index.php')) ?>" style="font-size:21px;margin-bottom:18px">
      <span class="mark"><?= icon('heart', 22) ?></span>
      <span><b><?= e(cfg('brand.name')) ?></b><span><?= e(cfg('brand.suffix')) ?></span></span>
    </a>
    <h1><?= registration_open() ? 'Create your free account' : 'This portal is invite-only' ?></h1>
    <?php if (registration_open()): ?>
      <p class="sub">Every lecture, note and practice set on this portal is free. No card, no upsell.</p>
    <?php else: ?>
      <p class="sub">Accounts are created by the teacher who runs this portal. If you already have one,
        sign in below — progress is saved on the server, so it survives any device or update.</p>
    <?php endif; ?>

    <?php if ($ERR): ?><div class="alert err"><?= e($ERR) ?></div><?php endif; ?>
    <?= flash_out('ok') ?>

    <?php if (!registration_open()): ?>
      <a class="btn btn-gold btn-block" href="<?= e(url('portal/login.php')) ?>">Sign in</a>
      <p class="tiny muted" style="margin-top:12px">
        <?= e(cfg('support_email')) ?>
        <?php if (cfg('whatsapp_url')): ?> · <a href="<?= e(cfg('whatsapp_url')) ?>" rel="noopener">WhatsApp the teacher</a><?php endif; ?>
      </p>
    <?php else: ?>
    <form method="post" class="form" autocomplete="on">
      <?= csrf_field() ?>
      <label>Full name<input class="field" name="name" required minlength="2" value="<?= e($OLD['name']) ?>" placeholder="Ananya Sharma"></label>
      <label>Email<input class="field" type="email" name="email" required value="<?= e($OLD['email']) ?>" placeholder="you@gmail.com"></label>
      <label>Password (8+ characters)<input class="field" type="password" name="password" required minlength="8" placeholder="Choose something you can remember"></label>
      <div class="form-2">
        <label>Target year
          <select class="field" name="target_year">
            <?php foreach ($YEARS as $y): ?><option value="<?= $y ?>" <?= (int) $OLD['target_year'] === $y ? 'selected' : '' ?>>NEET <?= $y ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Current class
          <select class="field" name="class">
            <?php foreach (['Class 11', 'Class 12', 'Dropper (12th done)', 'Other'] as $c): ?>
              <option <?= $OLD['class'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <label>City (optional)<input class="field" name="city" value="<?= e($OLD['city']) ?>" placeholder="Patna"></label>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Create account &amp; open roadmap <?= icon('arrow', 19) ?></button>
    </form>
    <?php endif; ?>

    <?php if (cfg('google.client_id')): ?>
      <div class="divider">or</div>
      <a class="btn btn-ghost btn-block" href="<?= e(url('portal/auth/google-start.php')) ?>"><?= icon('google', 20) ?> Continue with Google</a>
    <?php endif; ?>

    <p class="auth-foot">Already registered? <a href="<?= e(url('portal/login.php')) ?>"><b>Sign in here</b></a></p>
    <p class="tiny muted center">By continuing you agree to use this portal for your own preparation.</p>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
