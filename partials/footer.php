<script src="<?= e(url('assets/js/app.js')) ?>?v=8" defer></script>
  <footer class="site">
    <div class="wrap">
      <div class="foot-cols">
        <div>
          <div class="logo" style="color:#fff;margin-bottom:10px">
            <span class="mark"><?= icon('heart', 24) ?></span>
            <span><b style="color:#fff"><?= e(cfg('brand.name')) ?></b><span class="red"><?= e(cfg('brand.suffix')) ?></span></span>
          </div>
          <p style="max-width:34ch">A free, chapter-by-chapter NEET system: roadmap, one-shot lectures, short notes and PYQ practice. No fees, no paywall.</p>
        </div>
        <div>
          <h4>Portal</h4>
          <a href="<?= e(url('portal/roadmap.php')) ?>">Subject roadmaps</a>
          <a href="<?= e(url('portal/dashboard.php')) ?>">My progress</a>
          <a href="<?= e(url('portal/practice.php')) ?>">Practice sets</a>
          <a href="<?= e(url('portal/flashcards.php')) ?>">Visual flashcards</a>
          <a href="<?= e(url('portal/notes.php')) ?>">Short notes</a>
        </div>
        <div>
          <h4>Subjects</h4>
          <?php foreach (get_subjects() as $s): ?>
            <a href="<?= e(url('portal/subject.php?slug=' . $s['slug'])) ?>"><?= e($s['name']) ?> roadmap</a>
          <?php endforeach; ?>
        </div>
        <div>
          <h4>Help</h4>
          <a href="mailto:<?= e(cfg('support_email')) ?>">Contact support</a>
          <?php if (cfg('whatsapp_url')): ?><a href="<?= e(cfg('whatsapp_url')) ?>" rel="noopener">WhatsApp group</a><?php endif; ?>
          <?php if (registration_open()): ?><a href="<?= e(url('portal/signup.php')) ?>">Create free account</a><?php endif; ?>
          <a href="<?= e(url('portal/login.php')) ?>">Sign in</a>
        </div>
      </div>
      <div class="foot-bot">
        © <?= date('Y') ?> <?= e(cfg('brand.name') . cfg('brand.suffix')) ?> · Independent student initiative. Not affiliated with NTA.
        Syllabus weightage figures are approximate and student-editable.
      </div>
    </div>
  </footer>
</body>
</html>
