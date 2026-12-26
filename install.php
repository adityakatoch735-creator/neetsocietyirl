<?php
/**
 * One-time installer. Open https://yourdomain.in/install.php in the browser,
 * create the admin account, then DELETE this file (we also self-lock it).
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

/* The session MUST start before any output, or the CSRF cookie is never sent
   and the installer can never validate its own form. */
start_session();

$locked = install_locked();

/* On a container host you cannot delete this file after installing (the image is the
   file), so NEET_INSTALL_TOKEN gates it instead: set the env var, run the installer,
   then remove the env var and redeploy. Unset = open, which is what local dev expects. */
$token_wanted = (string) (getenv('NEET_INSTALL_TOKEN') ?: '');
$token_given  = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$token_ok     = $token_wanted === '' || hash_equals($token_wanted, $token_given);
$errors = [];
$log = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$token_ok) {
        http_response_code(403);
        $errors[] = 'Wrong installer token. Append ?token=... matching NEET_INSTALL_TOKEN.';
    } elseif ($locked) {
        $errors[] = 'Installer is locked (settings.install_lock). Delete that row if you really want to re-run it.';
    } else {
        @mkdir(storage_path(), 0775, true);
        $log = install_schema();
        $name = trim($_POST['name'] ?? 'Admin');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        if (!valid_email($email)) {
            $errors[] = 'Enter a valid admin email.';
        } elseif (strlen($pass) < 8) {
            $errors[] = 'Admin password must be 8+ characters.';
        } else {
            $existing = q_one('SELECT * FROM users WHERE email = ?', [$email]);
            if ($existing) {
                db_update('users', (int) $existing['id'], ['role' => 'admin', 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'name' => $name]);
                $log[] = '✓ existing user promoted to admin';
            } else {
                db_insert('users', [
                    'name' => $name, 'email' => $email, 'phone' => '', 'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
                    'role' => 'admin', 'status' => 'active', 'target_year' => (int) date('Y'), 'class' => '', 'city' => '',
                    'avatar_seed' => substr(md5($email), 0, 8), 'created_at' => now(), 'last_login_at' => now(),
                ]);
                $log[] = '✓ admin account created';
            }
            install_lock();
            $locked = true;
        }
        // seed content (safe to re-run)
        require_once __DIR__ . '/includes/content.php';
        require_once __DIR__ . '/tools/seed.php';
        require_once __DIR__ . '/tools/seed-questions.php';
        seed_syllabus(false, $log);
        seed_questions(false, $log);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install · <?= e(cfg('brand.name') . cfg('brand.suffix')) ?> Portal</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>body{background:#f7f3ea}.box{max-width:640px;margin:40px auto;background:#fff;border:1px solid #e7ddca;border-radius:18px;padding:24px}pre{background:#160b0b;color:#e8ddca;padding:14px;border-radius:12px;overflow:auto;font-size:12.5px;line-height:1.7}</style>
</head>
<body>
<div class="box">
  <div class="brand-line"><strong><?= e(cfg('brand.name')) ?></strong><span class="red"><?= e(cfg('brand.suffix')) ?></span> · installer</div>
  <h1 style="font-size:26px;margin:6px 0 4px">Set up the portal</h1>
  <p class="muted">Database: <b><?= e(cfg('driver')) ?></b>
     <?= cfg('driver') === 'mysql' ? ' → ' . e(cfg('db.name') . ' @ ' . cfg('db.host')) : ' → ' . e(basename((string) cfg('sqlite_path'))) ?></p>
     <p class="muted" style="font-size:12.5px">Writable dir: <code><?= e(storage_path()) ?></code>
     · sessions: <code><?= db_sessions_ready() ? 'database' : 'files' ?></code></p>

  <?php if ($errors): ?>
    <div class="alert err"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div>
  <?php endif; ?>

  <?php if ($locked): ?>
    <div class="alert ok">Installed. Delete <code>install.php</code> from your server now
      (on Vercel, unset <code>NEET_INSTALL_TOKEN</code> and redeploy instead), then
      <a href="portal/login.php"><b>go to the portal →</b></a></div>
  <?php elseif (!$token_ok): ?>
    <div class="alert err">This installer is token-protected. Open
      <code>install.php?token=<strong><i>your NEET_INSTALL_TOKEN</i></strong></code>.</div>
  <?php else: ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token_given) ?>">
      <label>Your name<input name="name" required value="Admin"></label>
      <label>Admin email<input name="email" type="email" required placeholder="you@yourdomain.in"></label>
      <label>Admin password (8+ chars)<input name="password" type="password" required minlength="8"></label>
      <p class="muted" style="font-size:13px">This creates the tables, loads the full NEET syllabus (Physics, Chemistry, Botany, Zoology), chapter-wise lectures, short notes and practice sets.</p>
      <button class="btn btn-primary" type="submit">Install now</button>
    </form>
  <?php endif; ?>

  <?php if ($log): ?><h3 style="font-size:15px;margin-top:18px">Log</h3><pre><?= e(implode("\n", $log)) ?></pre><?php endif; ?>
</div>
</body>
</html>
