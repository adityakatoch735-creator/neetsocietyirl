<?php
/** Student management: search, role, access, per-student progress. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
$USER = require_admin();

$act = (string) ($_POST['act'] ?? '');
if ($act && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === (int) $USER['id'] && in_array($act, ['block', 'demote', 'delete'], true)) {
        flash('err', 'You cannot lock or remove your own account.');
    } elseif ($act === 'block') {
        db_update('users', $id, ['status' => 'blocked']); flash('ok', 'Student blocked.');
    } elseif ($act === 'unblock') {
        db_update('users', $id, ['status' => 'active']); flash('ok', 'Student unblocked.');
    } elseif ($act === 'promote') {
        db_update('users', $id, ['role' => 'admin']); flash('ok', 'Made admin — they can now edit content.');
    } elseif ($act === 'demote') {
        db_update('users', $id, ['role' => 'student']); flash('ok', 'Back to student.');
    } elseif ($act === 'create') {
        // Admin-side account creation: works even when public registration is switched
        // off, because create_account() is the validated path without the public gate.
        [$okC, $resC] = create_account([
            'name' => $_POST['name'] ?? '', 'email' => $_POST['email'] ?? '',
            'password' => $_POST['password'] ?? '', 'target_year' => $_POST['target_year'] ?? '',
            'class' => $_POST['class'] ?? '', 'city' => $_POST['city'] ?? '',
        ]);
        if (!$okC) {
            flash('err', (string) $resC);
        } else {
            flash('ok', $resC['name'] . ' can now sign in with the password you just set.');
        }
        go('admin/users.php');
    } elseif ($act === 'resetpw') {
        $target = (int) $id;
        $u = q_one('SELECT id, name FROM users WHERE id = ?', [$target]);
        if (!$u) {
            flash('err', 'No such account.');
        } else {
            [$okP, $msgP] = set_password($target, (string) ($_POST['password'] ?? ''));
            flash($okP ? 'ok' : 'err', $okP ? $u['name'] . ': ' . $msgP : (string) $msgP);
        }
        go('admin/users.php');
    } elseif ($act === 'delete') {
        foreach (['practice_answers', 'practice_attempts', 'chapter_progress', 'study_log', 'bookmarks', 'announcements'] as $t) {
            if ($t === 'practice_answers') {
                q('DELETE FROM practice_answers WHERE attempt_id IN (SELECT id FROM practice_attempts WHERE user_id = ?)', [$id]);
            } elseif ($t !== 'announcements') {
                q('DELETE FROM ' . quote_ident($t) . ' WHERE user_id = ?', [$id]);
            }
        }
        db_delete('users', $id); flash('ok', 'Account and its progress deleted.');
    }
    go('admin/users.php' . (isset($_POST['back_q']) ? '?q=' . urlencode((string) $_POST['back_q']) : ''));
}

$Q = trim((string) ($_GET['q'] ?? ''));
$fStatus = (string) ($_GET['status'] ?? '');
$where = '1=1';
$pr = [];
if ($Q !== '') {
    $where .= '(name LIKE ? OR email LIKE ? OR city LIKE ?)';
    $pr = ["%$Q%", "%$Q%", "%$Q%"];
}
if ($fStatus === 'active7') {
    $where .= " AND id IN (SELECT user_id FROM study_log WHERE day >= '" . date('Y-m-d', strtotime('-7 day')) . "')";
} elseif ($fStatus === 'idle') {
    $where .= " AND id NOT IN (SELECT user_id FROM study_log WHERE day >= '" . date('Y-m-d', strtotime('-7 day')) . "')";
} elseif ($fStatus === 'admin') {
    $where .= " AND role = 'admin'";
}

$rows = q_all('SELECT * FROM users WHERE ' . $where . ' ORDER BY created_at DESC LIMIT 400', $pr);
$progress = [];
foreach (q_all("SELECT user_id, SUM(status = 'done') AS done, COUNT(*) AS cnt FROM chapter_progress GROUP BY user_id") as $p) {
    $progress[(int) $p['user_id']] = $p;
}
$attempts = [];
foreach (q_all('SELECT user_id, COUNT(*) AS n, AVG(score_pct) AS avg_score FROM practice_attempts GROUP BY user_id') as $a) {
    $attempts[(int) $a['user_id']] = $a;
}
$totalUsers = (int) q_val('SELECT COUNT(*) FROM users');
$totalCh = (int) q_val('SELECT COUNT(*) FROM chapters');

$ADMIN = ['type' => ''];
require __DIR__ . '/_top.php';
?>
<div class="toolbar">
  <form method="get" class="row gap-s" style="flex:1">
    <input class="field" name="q" value="<?= e($Q) ?>" placeholder="Search name, email or city" style="max-width:300px">
    <select class="field" name="status" style="max-width:170px" onchange="this.form.submit()">
      <?php foreach (['' => 'Everyone', 'active7' => 'Active this week', 'idle' => 'Idle this week', 'admin' => 'Admins'] as $k => $l): ?>
        <option value="<?= e($k) ?>" <?= $fStatus === $k ? 'selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-dark btn-sm"><?= icon('search', 16) ?> Search</button>
    <?php if ($Q !== '' || $fStatus): ?><a class="mini-link" href="users.php">clear</a><?php endif; ?>
  </form>
  <span class="badge-count"><?= count($rows) ?> of <?= $totalUsers ?> accounts</span>
</div>

<?= flash_out('ok') ?>
<?= flash_out('err', 'err') ?>

<div class="card" style="padding:16px 18px;margin-bottom:14px">
  <details <?= registration_open() ? '' : 'open' ?>>
    <summary style="cursor:pointer;font-weight:700">
      <?= icon('user', 16) ?> Add a student account
      <span class="tiny muted">
        · public signup is <?= registration_open() ? 'OPEN' : 'CLOSED (invite-only)' ?>
        <?= ($cap = (int) cfg('max_students', 0)) ? ' · cap ' . $cap : '' ?>
      </span>
    </summary>
    <?php $YEARS = [(int) date('Y'), (int) date('Y') + 1, (int) date('Y') + 2, (int) date('Y') + 3]; ?>
    <form method="post" class="form" style="margin-top:12px">
      <?= csrf_field() ?>
      <input type="hidden" name="act" value="create">
      <div class="form-2">
        <label>Name<input class="field" name="name" required minlength="2" placeholder="Kanika"></label>
        <label>Email<input class="field" type="email" name="email" required placeholder="student@gmail.com"></label>
      </div>
      <div class="form-2">
        <label>Password (8+ characters)<input class="field" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Target year
          <select class="field" name="target_year">
            <?php foreach ($YEARS as $y): ?><option value="<?= $y ?>">NEET <?= $y ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="form-2">
        <label>Current class
          <select class="field" name="class">
            <?php foreach (['Class 11', 'Class 12', 'Dropper (12th done)', 'Other'] as $c): ?>
              <option><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>City<input class="field" name="city" placeholder="optional"></label>
      </div>
      <p class="tiny muted">Passwords are hashed with bcrypt (password_hash) and are never stored, mailed or printed
        anywhere. Hand the password to the student over a channel you trust.</p>
      <button class="btn btn-primary btn-sm" type="submit">Create account</button>
      <?php if (!registration_open()): ?>
        <span class="tiny muted">Students cannot register themselves while <code>NEET_OPEN_SIGNUP=0</code> — this form is the only way in.</span>
      <?php endif; ?>
    </form>
  </details>
</div>

<div class="tbl-scroll">
  <table class="tbl">
    <thead>
      <tr><th>Student</th><th>Target</th><th>Progress</th><th>Practice</th><th>Last seen</th><th style="text-align:right">Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $u):
      $pid = (int) $u['id'];
      $done = (int) ($progress[$pid]['done'] ?? 0);
      $pct = $totalCh ? round($done / $totalCh * 100) : 0;
      $att = $attempts[$pid] ?? null;
      $self = $pid === (int) $USER['id'];
    ?>
      <tr>
        <td>
          <div class="row gap-s" style="flex-wrap:nowrap">
            <span class="avatar" style="width:32px;height:32px;font-size:13px"><?= e(strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
            <span><b><?= e($u['name']) ?></b>
              <span class="tiny muted" style="display:block"><?= e($u['email']) ?><?= $u['city'] ? ' · ' . e($u['city']) : '' ?></span></span>
          </div>
        </td>
        <td><span class="pill pill-grey">NEET <?= e($u['target_year']) ?></span>
          <?php if ($u['role'] === 'admin'): ?><span class="pill pill-red">ADMIN</span><?php endif; ?>
          <?php if ($u['status'] === 'blocked'): ?><span class="pill pill-grey">BLOCKED</span><?php endif; ?>
          <?php if ($u['status'] === 'pending'): ?><span class="pill pill-gold">UNVERIFIED</span><?php endif; ?>
        </td>
        <td style="min-width:130px">
          <div class="mini-bar" style="--c:var(--wine)"><i style="width:<?= $pct ?>%"></i></div>
          <span class="tiny muted"><?= $done ?>/<?= $totalCh ?> chapters · <?= $pct ?>%</span>
        </td>
        <td><?= $att ? (int) $att['n'] . ' sets · ' . (int) round((float) $att['avg_score']) . '%' : '<span class="tiny muted">none yet</span>' ?></td>
        <td class="tiny muted"><?= e($u['last_login_at'] ? time_ago($u['last_login_at']) : '—') ?></td>
        <td>
          <div class="table-actions" style="justify-content:flex-end">
            <?php if (!$self): ?>
              <?php if ($u['role'] === 'student'): ?>
                <form method="post" class="inline-form"><?= csrf_field() ?>
                  <input type="hidden" name="act" value="promote"><input type="hidden" name="id" value="<?= $pid ?>">
                  <input type="hidden" name="back_q" value="<?= e($Q) ?>">
                  <button class="mini-link" type="submit">Make admin</button>
                </form>
              <?php else: ?>
                <form method="post" class="inline-form"><?= csrf_field() ?>
                  <input type="hidden" name="act" value="demote"><input type="hidden" name="id" value="<?= $pid ?>">
                  <button class="mini-link" type="submit">Make student</button>
                </form>
              <?php endif; ?>
              <form method="post" class="inline-form" data-confirm="Set a new password for <?= e($u['name']) ?>? Their current session is signed out.">
                <?= csrf_field() ?><input type="hidden" name="act" value="resetpw"><input type="hidden" name="id" value="<?= $pid ?>">
                <input class="field" type="password" name="password" required minlength="8" autocomplete="new-password"
                       placeholder="new password" style="width:130px;height:30px;font-size:13px;padding:0 8px">
                <button class="mini-link" type="submit">Reset password</button>
              </form>
              <?php if ($u['status'] === 'blocked'): ?>
                <form method="post" class="inline-form"><?= csrf_field() ?>
                  <input type="hidden" name="act" value="unblock"><input type="hidden" name="id" value="<?= $pid ?>">
                  <button class="mini-link" type="submit">Unblock</button>
                </form>
              <?php else: ?>
                <form method="post" class="inline-form" data-confirm="Block this student's access?">
                  <?= csrf_field() ?><input type="hidden" name="act" value="block"><input type="hidden" name="id" value="<?= $pid ?>">
                  <button class="mini-link" type="submit">Block</button>
                </form>
              <?php endif; ?>
              <form method="post" class="inline-form" data-confirm="Delete the account and ALL its progress? This cannot be undone.">
                <?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $pid ?>">
                <button class="mini-link danger" type="submit"><?= icon('trash', 14) ?></button>
              </form>
            <?php else: ?><span class="tiny muted">this is you</span><?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6"><div class="empty">No accounts match.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
