<?php
/** Returns the chapter bottom-sheet HTML (loaded by app.js). */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();

$id = (int) ($_GET['id'] ?? 0);
$C = chapter_detail($id);
if (!$C) { http_response_code(404); exit('Chapter not found'); }

$p = progress_row((int) $U['id'], $id);
$isDone = $p['status'] === 'done';
$attempts = (int) $q_count = (int) $C['q_count'];
$last = q_one('SELECT * FROM practice_attempts WHERE user_id = ? AND chapter_id = ? ORDER BY created_at DESC LIMIT 1', [$U['id'], $id]);
$hero = null;
foreach ($C['lectures'] as $l) { if ($l['video_id']) { $hero = $l; break; } }
$hero = $hero ?: ($C['lectures'][0] ?? null);
$S = get_subject((int) $C['subject_id']);
$qTotal = max(1, $C['q_count']);

?>
<div class="sheet" role="dialog" aria-modal="true" aria-label="<?= e($C['name']) ?>">
  <div class="sheet-head">
    <div style="flex:1">
      <div class="eyebrow"><?= e($C['code']) ?> · <?= e($C['subject_name']) ?><?= $C['unit_name'] ? ' · ' . e($C['unit_name']) : '' ?></div>
      <h2><?= e($C['name']) ?></h2>
    </div>
    <button class="icon-btn" data-close-sheet aria-label="Close"><?= icon('x', 22) ?></button>
  </div>

  <div class="sheet-body">
    <?php if ($hero): $vid = $hero['video_id'] ?: youtube_id_from_url((string) $hero['url']); ?>
      <a class="video-hero" href="<?= e($hero['url']) ?>" target="_blank" rel="noopener">
        <img src="https://i.ytimg.com/vi/<?= e($vid) ?>/maxresdefault.jpg"
             onerror="this.src='https://i.ytimg.com/vi/<?= e($vid) ?>/hqdefault.jpg'"
             alt="<?= e($hero['title']) ?>">
        <span class="play-badge"><?= icon('play', 26) ?></span>
        <span class="ovl">
          <span class="t"><?= e($hero['title']) ?></span>
          <span class="yt-badge"><?= icon('yt', 22) ?> Watch on YouTube</span>
        </span>
      </a>
      <div class="tiny muted mt-s"><?= icon('clock', 13) ?> <?= e($hero['duration'] ?: 'Full length') ?> · <?= e($hero['provider'] ?: 'YouTube') ?></div>
    <?php else: ?>
      <div class="empty">No lecture added for this chapter yet.</div>
    <?php endif; ?>

    <div class="sec-label">Lectures</div>
    <?php if (!$C['lectures']): ?><div class="empty">Nothing here yet — the admin can add lectures in the panel.</div><?php endif; ?>
    <?php foreach ($C['lectures'] as $l): $lid = youtube_id_from_url((string) $l['url']) ?: $l['video_id']; ?>
      <a class="lecture-row <?= $lid ? 'free' : '' ?>" data-video="<?= e($lid) ?>" data-title="<?= e($l['title']) ?>"
         href="<?= e($l['url']) ?>" target="_blank" rel="noopener">
        <span class="l-ic"><?= icon($lid ? 'play' : 'external', 17) ?></span>
        <span class="l-t"><b><?= e($l['title']) ?></b><span><?= e($l['provider'] ?: 'YouTube') ?></span></span>
        <span class="l-r"><?= $l['is_premium'] ? '<span class="pill pill-gold">PREMIUM</span>' : e($l['duration'] ?: 'Open') ?></span>
      </a>
    <?php endforeach; ?>

    <div class="sec-label">Short notes</div>
    <?php if (!$C['notes']): ?>
      <div class="empty">Notes for this chapter are still being written.</div>
    <?php endif; ?>
    <?php foreach ($C['notes'] as $n): $nid = 'note-' . (int) $n['id']; ?>
      <div class="note-row">
        <span class="l-ic" style="width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:var(--blue-soft);color:var(--blue)"><?= icon('doc', 18) ?></span>
        <div style="flex:1;min-width:0">
          <b><?= e($n['title']) ?></b>
          <div class="tiny muted"><?= $n['url'] ? 'Link / PDF available' : 'Written notes · ' . str_word_count((string) $n['body']) . ' words' ?></div>
        </div>
        <?php if ($n['url']): ?>
          <a class="ext" href="<?= e($n['url']) ?>" target="_blank" rel="noopener" title="Open"><?= icon('external', 18) ?></a>
        <?php else: ?>
          <button class="mini-link" data-note-toggle="<?= e($nid) ?>">Read these notes</button>
        <?php endif; ?>
      </div>
      <div id="<?= e($nid) ?>" class="note-body hide"><?= nl2br(e($n['body'])) ?></div>
    <?php endforeach; ?>

    <div class="sec-label">PYQ practice</div>
    <?php if ($C['q_count'] > 0): ?>
      <div class="row between" style="align-items:flex-end">
        <div>
          <div class="row gap-s">
            <span class="pill pill-grey"><?= $C['q_count'] ?> questions</span>
            <?php if ($last): ?>
              <span class="pill <?= (int) $last['score_pct'] >= 70 ? 'pill-green' : 'pill-red' ?>">Last <?= (int) $last['score_pct'] ?>%</span>
              <span class="tiny muted"><?= $p['attempts'] ?> attempt<?= $p['attempts'] == 1 ? '' : 's' ?></span>
            <?php else: ?>
              <span class="tiny muted">not attempted yet</span>
            <?php endif; ?>
          </div>
          <p class="tiny muted" style="margin-top:8px">
            Marks: +4 for a correct answer, −1 for a wrong one (NEET scheme).
          </p>
        </div>
        <a class="btn <?= $last ? 'btn-ghost' : 'btn-gold' ?>" href="<?= e(url('portal/quiz.php?chapter=' . $id)) ?>">
          <?= $last ? icon('edit', 17) . ' Practice again' : icon('arrow', 17) . ' Start practice' ?>
        </a>
      </div>
    <?php else: ?>
      <div class="empty">
        No question set yet for <?= e($C['name']) ?>. Mark the chapter done after the lecture + notes, or ask the admin to add PYQs.
      </div>
    <?php endif; ?>
  </div>

  <div class="sheet-foot">
    <span class="sf-note">
      <?= $isDone ? icon('checkc', 16) . ' Chapter cleared — revise it in 7 days' : 'Lecture → notes → practice ≥ 70%' ?>
      <?php if (!empty($C['ncert_pages'])): ?> · NCERT ch. <?= e($C['ncert_pages']) ?><?php endif; ?>
    </span>
    <button class="done-btn <?= $isDone ? 'on' : '' ?>" data-done="<?= $isDone ? 1 : 0 ?>" data-id="<?= (int) $id ?>">
      <?= icon('check', 17) ?><span class="dl"><?= $isDone ? 'Completed' : 'Mark as done' ?></span>
    </button>
  </div>
</div>
<script>window.CSRF = <?= json_encode(csrf_token()) ?>;</script>
