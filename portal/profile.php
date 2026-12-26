<?php
/** Student profile: identity, target, password change, data controls. */
require_once __DIR__ . '/../includes/bootstrap.php';
$U = require_login();
$ACTIVE = 'profile';
$ERR = ''; $OK = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string) ($_POST['act'] ?? 'profile');
    if ($act === 'profile') {
        db_update('users', (int) $U['id'], [
            'name'        => mb_substr(trim((string) ($_POST['name'] ?? $U['name'])), 0, 120) ?: $U['name'],
            'phone'       => trim((string) ($_POST['phone'] ?? '')),
            'city'        => trim((string) ($_POST['city'] ?? '')),
            'class'       => trim((string) ($_POST['class'] ?? '')),
            'target_year' => (int) ($_POST['target_year'] ?? $U['target_year']),
        ]);
        $OK = 'Profile updated.';
        $U = q_one('SELECT * FROM users WHERE id = ?', [$U['id']]);
    } elseif ($act === 'password') {
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        if (!$U['password_hash'] || !password_verify($cur, $U['password_hash'])) {
            $ERR = 'Your current password is not correct.';
        } elseif (strlen($new) < 8) {
            $ERR = 'The new password must be at least 8 characters.';
        } else {
            db_update('users', (int) $U['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
            $OK = 'Password changed.';
        }
    }
}

$map = progress_map((int) $U['id']);
$done = 0; $att = 0;
foreach ($map as $p) { if ($p['status'] === 'done') $done++; if ((int) $p['attempts'] > 0) $att++; }
$joined = $U['created_at'] ? date('j M Y', strtotime($U['created_at'])) : '—';
$YEARS = [(int) date('Y'), (int) date('Y') + 1, (int) date('Y') + 2, (int) date('Y') + 3];

$PAGE_TITLE = 'Profile';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page" style="padding-top:22px">
  <div class="narrow">
    <div class="row mt-m" style="gap:16px">
      <div class="avatar" style="width:64px;height:64px;font-size:23px"><?= e(strtoupper(mb_substr($U['name'], 0, 1))) ?></div>
      <div>
        <h1 style="font-size:clamp(26px,5.4vw,38px)"><?= e($U['name']) ?></h1>
        <div class="muted"><?= e($U['email']) ?> · joined <?= e($joined) ?></div>
        <div class="row gap-s mt-s">
          <span class="pill pill-free">FREE ACCESS</span>
          <?php if ($U['role'] === 'admin'): ?><span class="pill pill-red">ADMIN</span><?php endif; ?>
          <span class="pill pill-grey">NEET <?= e($U['target_year']) ?></span>
        </div>
      </div>
    </div>

    <?php if ($ERR): ?><div class="alert err mt-m"><?= e($ERR) ?></div><?php endif; ?>
    <?php if ($OK): ?><div class="alert ok mt-m"><?= e($OK) ?></div><?php endif; ?>

    <div class="dash-grid mt-l">
      <div class="kpi"><div class="k-top"><span class="eyebrow">Chapters done</span><?= icon('checkc', 20) ?></div><div class="k-val"><?= $done ?></div></div>
      <div class="kpi"><div class="k-top"><span class="eyebrow">Sets attempted</span><?= icon('target', 20) ?></div><div class="k-val"><?= $att ?></div></div>
      <div class="kpi"><div class="k-top"><span class="eyebrow">Study log</span><?= icon('clock', 20) ?></div><div class="k-val"><?= fmt_minutes(total_minutes((int) $U['id'])) ?></div></div>
    </div>

    <div class="panel">
      <div class="panel-head"><h3>Your details</h3></div>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="act" value="profile">
        <label>Full name<input class="field" name="name" value="<?= e($U['name']) ?>" required></label>
        <div class="form-2">
          <label>Phone (optional)<input class="field" name="phone" value="<?= e($U['phone']) ?>" placeholder="98XXXXXXXX"></label>
          <label>City<input class="field" name="city" value="<?= e($U['city']) ?>"></label>
        </div>
        <div class="form-2">
          <label>Target
            <select class="field" name="target_year">
              <?php foreach ($YEARS as $y): ?><option value="<?= $y ?>" <?= (int) $U['target_year'] === $y ? 'selected' : '' ?>>NEET <?= $y ?></option><?php endforeach; ?>
            </select>
          </label>
          <label>Class
            <select class="field" name="class">
              <?php foreach (['Class 11', 'Class 12', 'Dropper (12th done)', 'Other'] as $c): ?>
                <option <?= $U['class'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div><button class="btn btn-primary" type="submit">Save changes</button></div>
      </form>
    </div>

    <?php if ($U['password_hash']): ?>
    <div class="panel">
      <div class="panel-head"><h3>Change password</h3></div>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="act" value="password">
        <label>Current password<input class="field" type="password" name="current" required></label>
        <label>New password (8+ characters)<input class="field" type="password" name="new" required minlength="8"></label>
        <div><button class="btn btn-dark" type="submit">Update password</button></div>
      </form>
    </div>
    <?php endif; ?>

    <div class="panel">
      <div class="panel-head"><h3>Portal links</h3></div>
      <div class="row gap-s">
        <a class="btn btn-ghost" href="<?= e(url('portal/roadmap.php')) ?>"><?= icon('layers', 17) ?> Roadmap</a>
        <a class="btn btn-ghost" href="<?= e(url('portal/practice.php')) ?>"><?= icon('target', 17) ?> Practice</a>
        <a class="btn btn-ghost" href="<?= e(url('portal/notes.php')) ?>"><?= icon('book', 17) ?> Notes</a>
        <?php if ($U['role'] === 'admin'): ?><a class="btn btn-primary" href="<?= e(url('portal/admin/index.php')) ?>"><?= icon('cog', 17) ?> Admin panel</a><?php endif; ?>
        <a class="btn btn-ghost danger" href="<?= e(url('portal/logout.php')) ?>"><?= icon('back', 17) ?> Sign out</a>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h3>Reset my progress</h3></div>
      <p class="muted" style="margin-top:-6px">Clears every completed chapter, attempt and note flag for this account. Content is not touched.</p>
      <form method="post" onsubmit="return JS_reset(event)">
        <?= csrf_field() ?>
        <button class="btn btn-ghost danger" type="submit"><?= icon('trash', 17) ?> Erase my progress</button>
      </form>
    </div>
  </div>
</main>
<script>
function JS_reset(ev){
  ev.preventDefault();
  if(!confirm('This deletes all your progress and practice history. Continue?')) return;
  const f = ev.target;
  fetch('api.php?do=reset-progress',{method:'POST',credentials:'same-origin',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'csrf='+encodeURIComponent(window.CSRF)})
  .then(r=>r.json()).then(d=>{ if(d.redirect) location.href = d.redirect; });
}
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
