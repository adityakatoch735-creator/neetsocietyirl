<?php
/** Admin chrome. Set $ADMIN before including. */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
require_once dirname(__DIR__, 2) . '/includes/crud.php';
require_once dirname(__DIR__, 2) . '/includes/admin-types.php';
$USER = require_admin();
$ADMIN = $ADMIN ?? [];
$T = $ADMIN['type'] ?? '';
$TYPES = admin_types();
$NAV = [
    'index' => ['index.php', 'Overview', 'chart'],
    'subjects' => ['manage.php?type=subjects', 'Subjects', 'layers'],
    'units' => ['manage.php?type=units', 'Units', 'target'],
    'chapters' => ['manage.php?type=chapters', 'Chapters', 'book'],
    'resource-links' => ['resources-index.php', 'Resource Links', 'link'],
    'lectures' => ['manage.php?type=lectures', 'Lectures', 'play'],
    'notes' => ['manage.php?type=notes', 'Notes', 'doc'],
    'questions' => ['manage.php?type=questions', 'Questions', 'spark'],
    'pyq-import' => ['bulk.php', 'PYQ Import', 'file-up'],
    'cbt' => ['cbt.php', 'CBT Exams', 'clipboard-check'],
    'announcements' => ['manage.php?type=announcements', 'Announcements', 'flag'],
    'users' => ['users.php', 'Students', 'users'],
    'database-agent' => ['database-agent.php', 'Database Agent', 'bot'],
    'settings' => ['settings.php', 'Settings', 'cog'],
];
// Keep the admin tabs separate: partials/header.php defines its own student $NAV.
$ADMIN_NAV = $NAV;
$PAGE_TITLE = 'Admin · ' . ($TYPES[$T]['title'] ?? 'Overview');
require dirname(__DIR__, 2) . '/partials/head.php';
$ACTIVE = 'admin';
require dirname(__DIR__, 2) . '/partials/header.php';
?>
<main class="page" style="padding-top:20px">
  <div class="wrap">
    <div class="between">
      <div>
        <div class="eyebrow red">ADMIN PANEL · content is yours</div>
        <h1 style="font-size:clamp(26px,5vw,40px)"><?= e($TYPES[$T]['title'] ?? 'Overview') ?></h1>
        <?php if (isset($TYPES[$T]['desc'])): ?><p class="muted mt-s"><?= e($TYPES[$T]['desc']) ?></p><?php endif; ?>
      </div>
      <a class="btn btn-ghost" href="<?= e(url('portal/roadmap.php')) ?>"><?= icon('external', 17) ?> View as student</a>
    </div>
    <div class="tabs">
      <?php foreach ($ADMIN_NAV as $k => [$href, $label, $ic]): ?>
        <a class="<?= $k === ($T ?: 'index') ? 'on' : '' ?>" href="<?= e(url('portal/admin/' . $href)) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
