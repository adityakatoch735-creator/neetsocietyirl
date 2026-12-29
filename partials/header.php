<?php
/** App bar + slide menu. Requires bootstrap; optional $ACTIVE, $USER. */
$ACTIVE = $ACTIVE ?? '';
$U = $U ?? current_user();
$NAV = [
    'roadmap'   => ['portal/roadmap.php',  'Progress Roadmap',   'layers'],
    'curriculum' => ['portal/curriculum.php', '2027 Curriculum', 'book-open'],
    'notes'     => ['portal/notes.php',    'Notes',      'book'],
    'dashboard' => ['portal/dashboard.php','My Progress','chart'],\n    'mistakes' => ['portal/mistake-book.php','Mistake Book','book-marked'],
    'cbt'        => ['portal/cbt.php', 'CBT Examinations', 'clipboard-check'],
    'flashcards' => ['portal/flashcards.php', 'Visual Flashcards', 'spark'],
    'profile'   => ['portal/profile.php',  'Profile',    'user'],
];
if ($U && $U['role'] === 'admin') {
    $NAV['admin'] = ['portal/admin/index.php', 'Admin Panel', 'cog'];
}
$initials = '';
if ($U) {
    $parts = preg_split('/\\s+/', trim($U['name']));
    $initials = strtoupper(mb_substr($parts[0] ?? 'S', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
}
?>
<script>window.CSRF = <?= json_encode(csrf_token()) ?>;</script>
<div class="appbar">
  <div class="wrap appbar-in">
    <a class="logo" href="<?= e(url('portal/roadmap.php')) ?>">
      <span class="mark"><?= icon('heart', 24) ?></span>
      <span><b><?= e(cfg('brand.name')) ?></b><span><?= e(cfg('brand.suffix')) ?></span></span>
    </a>
    <div class="spacer"></div>
    <a class="avatar" href="<?= e(url('portal/profile.php')) ?>" title="<?= e($U['name'] ?? 'Profile') ?>"><?= e($initials ?: 'S') ?></a>
    <button class="icon-btn" id="menuBtn" aria-label="Open menu"><?= icon('menu', 26) ?></button>
  </div>
</div>

<div class="drawer" id="drawer">
  <div class="veil" data-close></div>
  <div class="panel">
    <div class="dhead">
      <div class="brand-line"><?= e(cfg('brand.name')) ?><span class="red"><?= e(cfg('brand.suffix')) ?></span></div>
      <button class="icon-btn" data-close aria-label="Close menu"><?= icon('x', 22) ?></button>
    </div>
    <?php if ($U): ?>
      <div style="padding:4px 14px 16px;border-bottom:1px solid var(--line);margin-bottom:8px">
        <b style="font-size:16px"><?= e($U['name']) ?></b>
        <div class="muted tiny"><?= e($U['email']) ?></div>
        <div class="row gap-s mt-s">
          <span class="pill pill-free">FREE ACCESS</span>
          <?php if (!empty($U['target_year'])): ?><span class="pill pill-grey">NEET <?= e($U['target_year']) ?></span><?php endif; ?>
          <?php if (($U['role'] ?? '') === 'admin'): ?><span class="pill pill-red">ADMIN</span><?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
    <?php foreach ($NAV as $key => [$href, $label, $ic]): ?>
      <a class="navlink <?= $ACTIVE === $key ? 'on' : '' ?>" href="<?= e(url($href)) ?>">
        <?= icon($ic, 20) ?><span><?= e($label) ?></span>
      </a>
    <?php endforeach; ?>
    <div style="flex:1"></div>
    <div style="border-top:1px solid var(--line);padding-top:12px">
      <a class="navlink" href="<?= e(url('index.php')) ?>"><?= icon('spark', 20) ?><span>About this portal</span></a>
      <a class="navlink danger" href="<?= e(url('portal/logout.php')) ?>"><?= icon('back', 20) ?><span>Sign out</span></a>
    </div>
  </div>
</div>
