<?php
/** Blank chapter learning-library layout. Content is intentionally empty until added by an admin. */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$id = (int) ($_GET['id'] ?? 0);
$C = chapter_detail($id);
if (!$C) { http_response_code(404); exit('Chapter not found'); }
$p = progress_row((int) $U['id'], $id);
$isDone = $p['status'] === 'done';
$sections = [
 ['key'=>'study-material','title'=>'Study material','icon'=>'book','items'=>['Complete notes','Short notes','NCERT guide','Diagrams','Formula sheets']],
 ['key'=>'lectures','title'=>'Lectures','icon'=>'play','items'=>['Topic-wise lectures','One-shot lectures','Full course','PYQ discussion']],
 ['key'=>'practice','title'=>'Practice','icon'=>'target','items'=>['Daily practice problems (DPP)','NEET-level MCQs','Previous-year questions','Chapter tests']],
 ['key'=>'revision','title'=>'Revision','icon'=>'refresh','items'=>['Quick revision','Flashcards','Important questions','Mistake book']],
];
?>
<div class="sheet" role="dialog" aria-modal="true" aria-label="<?= e($C['name']) ?>">
 <div class="sheet-head"><div style="flex:1">
  <div class="eyebrow"><?= e($C['code']) ?> · <?= e($C['subject_name']) ?><?= $C['unit_name'] ? ' · ' . e($C['unit_name']) : '' ?></div>
  <h2><?= e($C['name']) ?></h2>
  <?php if (!empty($C['summary'])): ?><p class="tiny muted" style="margin:8px 0 0"><?= e($C['summary']) ?></p><?php endif; ?>
 </div><button class="icon-btn" data-close-sheet aria-label="Close"><?= icon('x',22) ?></button></div>
 <div class="sheet-body">
  <div class="chapter-library-intro"><span class="pill pill-grey">Chapter workspace</span><p class="tiny muted">Learning resources will be organized into these sections.</p></div>
  <?php foreach ($sections as $section): ?>
   <section class="chapter-section" aria-labelledby="section-<?= e($section['key']) ?>">
    <div class="chapter-section-head"><span class="chapter-section-icon"><?= icon($section['icon'],19) ?></span>
     <div class="chapter-section-title"><h3 id="section-<?= e($section['key']) ?>"><?= e($section['title']) ?></h3><span class="tiny muted"><?= count($section['items']) ?> subsections · 0 resources</span></div>
     <span class="chapter-section-count">0</span>
    </div>
    <div class="chapter-subsections"><?php foreach ($section['items'] as $item): ?>
     <div class="chapter-subsection"><span class="chapter-subsection-dot" aria-hidden="true"></span><span><?= e($item) ?></span><span class="chapter-subsection-empty">Empty</span></div>
    <?php endforeach; ?></div>
    <div class="chapter-empty-state">Resources will appear here when added by the NEETSociety team.</div>
   </section>
  <?php endforeach; ?>
 </div>
 <div class="sheet-foot"><span class="sf-note"><?= $isDone ? icon('checkc',16).' Chapter cleared — revise it in 7 days' : 'Study material → lectures → practice → revision' ?><?php if (!empty($C['ncert_pages'])): ?> · NCERT <?= e($C['ncert_pages']) ?><?php endif; ?></span>
  <button class="done-btn <?= $isDone?'on':'' ?>" data-done="<?= $isDone?1:0 ?>" data-id="<?= (int)$id ?>"><?= icon('check',17) ?><span class="dl"><?= $isDone?'Completed':'Mark as done' ?></span></button>
 </div>
</div>
<script>window.CSRF = <?= json_encode(csrf_token()) ?>;</script>
