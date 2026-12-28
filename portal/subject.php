<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'roadmap';

$slug = (string) ($_GET['slug'] ?? '');
$S = $slug ? get_subject_by_slug($slug) : null;
if (!$S || !in_array($slug, ['physics', 'chemistry', 'botany', 'zoology'], true)) {
    redirect('portal/roadmap.php');
}

/*
 * The subject roadmap is intentionally driven by the reviewed curriculum
 * manifest, not the legacy units/chapters tables. This prevents old syllabus
 * rows from reappearing and avoids changing chapter IDs used by progress data.
 */
$manifestPath = dirname(__DIR__) . '/content/curriculum/neet-ug-2027-manifest.json';
$manifestRaw = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
$manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
if (!is_array($manifest) || !isset($manifest['official_units']) || !is_array($manifest['official_units'])) {
    http_response_code(503);
    exit('The current syllabus list is temporarily unavailable.');
}

$units = array_values(array_filter(
    $manifest['official_units'],
    static fn($unit) => is_array($unit)
        && in_array($slug, $unit['app_subjects'] ?? [], true)
));
usort($units, static fn($a, $b) =>
    strcmp((string) ($a['key'] ?? ''), (string) ($b['key'] ?? ''))
);
if (!$units) {
    http_response_code(503);
    exit('No syllabus units are configured for this subject yet.');
}

// Preserve legacy chapters only when this student has progress or practice history.
$olderChapters = q_all(
    'SELECT c.id, c.code, c.name, c.summary,
            COALESCE(p.status, "") AS progress_status,
            COALESCE(p.minutes_spent, 0) AS minutes_spent,
            COALESCE(a.attempt_count, 0) AS practice_attempts
     FROM chapters c
     LEFT JOIN chapter_progress p
       ON p.chapter_id = c.id AND p.user_id = ?
     LEFT JOIN (
       SELECT chapter_id, user_id, COUNT(*) AS attempt_count
       FROM practice_attempts WHERE user_id = ? GROUP BY chapter_id, user_id
     ) a ON a.chapter_id = c.id AND a.user_id = ?
     WHERE c.subject_id = ? AND (p.id IS NOT NULL OR COALESCE(a.attempt_count, 0) > 0)
     ORDER BY c.sort_order, c.id',
    [(int) $U['id'], (int) $U['id'], (int) $U['id'], (int) $S['id']]
);

$subjectColor = (string) ($S['color'] ?? '#8b2635');
$subjectChapterCount = 0;
$firstSubjectChapter = null;
foreach ($units as $subjectUnit) {
    foreach (($subjectUnit['app_chapters'] ?? []) as $subjectChapter) {
        if (!is_array($subjectChapter) || !in_array($slug, $subjectChapter['app_subjects'] ?? [], true)) { continue; }
        $subjectChapterCount++;
        if ($firstSubjectChapter === null) { $firstSubjectChapter = $subjectChapter; }
    }
}
$PAGE_TITLE = $S['name'] . ' · NEET syllabus';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<?php if (in_array($slug, ['physics', 'chemistry'], true)): ?>
<main class="page physics-page">
  <div class="wrap">
    <a class="back-link" href="<?= e(url('portal/roadmap.php')) ?>"><?= icon('back', 18) ?> All subject roadmaps</a>
    <section class="physics-hero glass-panel mt-m">
      <div class="physics-hero-copy">
        <div class="eyebrow">NEET 2027 · <?= e(strtoupper($S['name'])) ?></div>
        <h1>Build your <?= e($S['name']) ?> foundation.</h1>
        <?php if ($slug === 'chemistry'): ?><p>Connect concepts, understand reactions and master the logic behind every equation. Follow Physical, Inorganic and Organic Chemistry one chapter at a time.</p><?php else: ?><p>Understand the idea, learn the method, then solve the questions. Follow the syllabus in order and move one chapter at a time.</p><?php endif; ?>
        <div class="row gap-s mt-m">
          <?php if ($firstSubjectChapter): ?><button class="btn btn-gold btn-lg" type="button" data-open-curriculum="<?= e($firstSubjectChapter['key']) ?>" data-subject="<?= e($slug) ?>">Start <?= e($S['name']) ?> <?= icon('arrow', 18) ?></button><?php endif; ?>
          <a class="btn btn-ghost btn-lg" href="#subject-units">Explore syllabus</a>
        </div>
        <div class="physics-hero-note"><?= icon('check', 15) ?> Reviewed syllabus structure · no progress reset</div>
      </div>
      <div class="physics-hero-art" aria-hidden="true">
        <div class="physics-orbit orbit-one"></div><div class="physics-orbit orbit-two"></div>
        <div class="physics-core"><span><?= $slug === 'chemistry' ? 'CHE' : 'PHY' ?></span><b><?= $slug === 'chemistry' ? '02' : '01' ?></b></div>
        <?php if ($slug === 'chemistry'): ?>
          <span class="physics-float physics-float-a">PV = nRT</span><span class="physics-float physics-float-b">ΔG = ΔH − TΔS</span><span class="physics-float physics-float-c">C₆H₆</span>
        <?php else: ?>
          <span class="physics-float physics-float-a">F = ma</span><span class="physics-float physics-float-b">v = u + at</span><span class="physics-float physics-float-c">E = mc²</span>
        <?php endif; ?>
      </div>
    </section>
    <?php if ($slug === 'chemistry'): ?>
    <section class="chemistry-story" aria-label="Explore the three branches of chemistry">
      <div class="chemistry-story-heading">
        <div><span class="eyebrow">THREE WAYS TO THINK</span><h2>See the science <em>behind everything.</em></h2></div>
        <p>From the numbers that describe matter to the structures that make life possible — explore Chemistry as a connected visual story.</p>
      </div>
      <div class="chemistry-visual-grid">
        <article class="chemistry-visual-card chemistry-physical">
          <div class="chemistry-card-top"><span>01 / QUANTIFY</span><span class="chemistry-card-symbol">∑</span></div>
          <div class="chemistry-illustration chemistry-graph-art" aria-hidden="true">
            <svg viewBox="0 0 420 190" role="img"><defs><linearGradient id="chemGraph" x1="0" x2="1"><stop stop-color="#8b2635"/><stop offset="1" stop-color="#d5a85b"/></linearGradient></defs><path d="M34 154H390M34 154V18" fill="none" stroke="#8b2635" stroke-opacity=".35" stroke-width="2"/><path d="M44 142C92 137 110 119 151 105S225 73 259 55 332 30 380 22" fill="none" stroke="url(#chemGraph)" stroke-width="5" stroke-linecap="round"/><path d="M44 142C92 137 110 119 151 105S225 73 259 55 332 30 380 22V154H44Z" fill="url(#chemGraph)" opacity=".09"/><circle cx="259" cy="55" r="7" fill="#d5a85b"/><text x="275" y="47" fill="#8b2635" font-size="13" font-weight="700">PV = nRT</text><text x="44" y="178" fill="#8b2635" opacity=".65" font-size="11">VARIABLES → RELATIONSHIPS</text></svg>
          </div>
          <h3>Physical Chemistry</h3><p>Read the patterns in matter: energy, equilibrium, rates and the mathematics behind reactions.</p>
          <span class="chemistry-card-foot">GRAPHS · MODELS · EQUATIONS</span>
        </article>
        <article class="chemistry-visual-card chemistry-organic">
          <div class="chemistry-card-top"><span>02 / CONNECT</span><span class="chemistry-card-symbol">⌬</span></div>
          <div class="chemistry-illustration chemistry-molecule-art" aria-hidden="true">
            <svg viewBox="0 0 420 190"><g stroke="#8b2635" stroke-width="4" stroke-linecap="round" fill="none"><path d="M210 32L282 73L282 132L210 171L138 132L138 73Z"/><path d="M220 43L269 72M269 123L220 151M150 78L150 124"/></g><g fill="#f7f0e5" stroke="#8b2635" stroke-width="3"><circle cx="210" cy="32" r="16"/><circle cx="282" cy="73" r="16"/><circle cx="282" cy="132" r="16"/><circle cx="210" cy="171" r="16"/><circle cx="138" cy="132" r="16"/><circle cx="138" cy="73" r="16"/></g><g fill="#8b2635" font-size="12" font-weight="800" text-anchor="middle"><text x="210" y="36">C</text><text x="282" y="77">C</text><text x="282" y="136">C</text><text x="210" y="175">C</text><text x="138" y="136">C</text><text x="138" y="77">C</text></g><circle cx="210" cy="101" r="5" fill="#d5a85b"/></svg>
          </div>
          <h3>Organic Chemistry</h3><p>Follow the language of carbon: structures, functional groups, mechanisms and transformations.</p>
          <span class="chemistry-card-foot">STRUCTURES · MECHANISMS · REACTIONS</span>
        </article>
        <article class="chemistry-visual-card chemistry-inorganic">
          <div class="chemistry-card-top"><span>03 / CLASSIFY</span><span class="chemistry-card-symbol">▦</span></div>
          <div class="chemistry-illustration chemistry-periodic-art" aria-hidden="true">
            <svg viewBox="0 0 420 190"><g transform="translate(45 18)" stroke="#8b2635" stroke-opacity=".55" stroke-width="1.5"><rect x="0" y="0" width="72" height="66" rx="8" fill="#8b2635" fill-opacity=".12"/><rect x="80" y="0" width="72" height="66" rx="8" fill="#d5a85b" fill-opacity=".23"/><rect x="160" y="0" width="72" height="66" rx="8" fill="#8b2635" fill-opacity=".08"/><rect x="240" y="0" width="72" height="66" rx="8" fill="#d5a85b" fill-opacity=".18"/><rect x="0" y="74" width="72" height="66" rx="8" fill="#d5a85b" fill-opacity=".18"/><rect x="80" y="74" width="72" height="66" rx="8" fill="#8b2635" fill-opacity=".13"/><rect x="160" y="74" width="72" height="66" rx="8" fill="#d5a85b" fill-opacity=".26"/><rect x="240" y="74" width="72" height="66" rx="8" fill="#8b2635" fill-opacity=".1"/></g><g fill="#8b2635" text-anchor="middle" font-weight="800"><text x="81" y="61" font-size="26">H</text><text x="161" y="61" font-size="26">C</text><text x="241" y="61" font-size="26">N</text><text x="321" y="61" font-size="26">O</text><text x="81" y="135" font-size="26">Na</text><text x="161" y="135" font-size="26">Mg</text><text x="241" y="135" font-size="26">Cl</text><text x="321" y="135" font-size="26">Fe</text></g></svg>
          </div>
          <h3>Inorganic Chemistry</h3><p>Discover periodic patterns, bonding, coordination and the properties of elements.</p>
          <span class="chemistry-card-foot">ELEMENTS · PERIODICITY · BONDING</span>
        </article>
      </div>
      <div class="chemistry-story-note"><span class="chemistry-note-mark">✳</span><span><b>One subject. Three perspectives.</b> Every branch connects back to the same idea: understanding how matter behaves.</span></div>
    </section>
    <?php endif; ?>
    <div class="physics-stats">
      <div class="physics-stat glass-panel"><span class="eyebrow">Syllabus units</span><b><?= count($units) ?></b><small>Official unit order</small></div>
      <div class="physics-stat glass-panel"><span class="eyebrow">Study chapters</span><b><?= $subjectChapterCount ?></b><small>Manifest-based chapters</small></div>
      <div class="physics-stat glass-panel"><span class="eyebrow">Learning path</span><b>01 → <?= str_pad((string) count($units), 2, '0', STR_PAD_LEFT) ?></b><small>Start from the basics</small></div>
    </div>
    <section class="physics-section-head" id="subject-units">
      <div><div class="eyebrow">Your learning path</div><h2><?= e($S['name']) ?>, step by step.</h2><p class="muted">Open a chapter to enter its lecture workspace. Chapter PDFs and study packs are organized separately in the Notes library.</p></div>
      <span class="pill pill-grey"><?= e($manifest['status'] === 'provisional_not_official_for_2027' ? '2027 provisional' : 'Current syllabus') ?></span>
    </section>
    <div class="physics-unit-grid">
      <?php foreach ($units as $unit): ?>
        <article class="physics-unit glass-panel">
          <div class="physics-unit-top"><span class="physics-unit-number"><?= str_pad((string) (int) ($unit['official_unit_number'] ?? 0), 2, '0', STR_PAD_LEFT) ?></span><span class="tiny muted">OFFICIAL UNIT</span></div>
          <h3><?= e($unit['official_unit_name'] ?? ($S['name'] . ' unit')) ?></h3>
          <div class="physics-chapter-list">
            <?php foreach (($unit['app_chapters'] ?? []) as $chapter): ?>
              <?php if (!is_array($chapter) || !in_array($slug, $chapter['app_subjects'] ?? [], true)) { continue; } ?>
              <div class="physics-chapter-row"><span><?= e($chapter['name'] ?? 'Chapter') ?></span><button class="physics-open-btn" type="button" data-open-curriculum="<?= e($chapter['key'] ?? '') ?>" data-subject="<?= e($slug) ?>" aria-label="Open <?= e($chapter['name'] ?? 'chapter') ?>"><?= icon('arrow', 17) ?></button></div>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="physics-source-note"><span class="eyebrow">Syllabus status</span><p class="tiny muted">This uses the latest official NEET UG syllabus as a provisional preparation baseline for NEET 2027. It is not presented as an officially released 2027 syllabus.</p><a class="mini-link" href="https://neet.nta.nic.in/document/syllabus-for-neet-ug-2026-examination/" target="_blank" rel="noopener noreferrer">View official NTA syllabus <?= icon('arrow', 14) ?></a></div>
  </div>
</main>
<?php else: ?>
<main class="page" style="padding-top:22px">
  <div class="wrap">
    <a class="back-link" href="<?= e(url('portal/roadmap.php')) ?>"><?= icon('back', 18) ?> All subject roadmaps</a>

    <div class="subject-top mt-m">
      <div class="icon-tile" style="background:<?= e($S['tint'] ?? '#f5eeee') ?>;color:<?= e($subjectColor) ?>;margin:0"><?= icon($S['icon'] ?? 'book', 30) ?></div>
      <div style="flex:1;min-width:200px">
        <h1 style="font-size:clamp(30px,6vw,46px)"><?= e($S['name']) ?> syllabus</h1>
        <p class="muted" style="margin:6px 0 0">Only the reviewed NEET syllabus units are listed here. Legacy chapter rows are not shown.</p>
      </div>
    </div>

    <div class="row gap-s mt-m">
      <span class="chip"><?= icon('layers', 16) ?> <?= count($units) ?> syllabus units</span>
      <span class="chip"><?= icon('book', 16) ?> <?= e($manifest['syllabus_version'] ?? 'NEET syllabus') ?></span>
      <span class="chip"><?= icon('info', 16) ?> <?= e($manifest['status'] === 'provisional_not_official_for_2027' ? '2026 official baseline · 2027 provisional' : 'Syllabus') ?></span>
    </div>

    <?php if (in_array($slug, ['botany', 'zoology'], true)): ?>
      <div class="panel mt-m">
        <p class="muted" style="margin:0">The NMC publishes Biology as one subject. Botany and Zoology are app-level study views, not separate official syllabi. The chapter lists below assign plant-focused topics to Botany, animal/human topics to Zoology, and show genuinely shared topics in both views under the same stable curriculum key.</p>
      </div>
    <?php endif; ?>

    <div class="mt-m">
      <?php if ($olderChapters): ?>
      <section class="panel mt-m" aria-labelledby="older-chapters-title">
        <div class="panel-head"><div><div class="eyebrow">Archived syllabus history</div><h3 id="older-chapters-title">Older chapters</h3><p class="tiny muted">Not in the current syllabus list. Retained because you have saved progress or practice attempts. Your history is unchanged.</p></div><span class="pill pill-grey"><?= count($olderChapters) ?> retained</span></div>
        <div class="chapter-list">
          <?php foreach ($olderChapters as $older): ?>
            <article class="panel" style="margin-top:10px">
              <div class="between" style="align-items:flex-start;gap:12px">
                <div style="min-width:0"><div class="eyebrow"><?= e($older['code'] ?: 'Legacy chapter') ?></div><h4><?= e($older['name'] ?: 'Untitled older chapter') ?></h4>
                  <?php if (!empty($older['summary'])): ?><p class="tiny muted"><?= e($older['summary']) ?></p><?php endif; ?>
                  <div class="row gap-s mt-s">
                    <?php if ($older['progress_status'] !== ''): ?><span class="chip">Progress: <?= e($older['progress_status']) ?></span><?php endif; ?>
                    <?php if ((int) $older['minutes_spent'] > 0): ?><span class="chip"><?= (int) $older['minutes_spent'] ?> min studied</span><?php endif; ?>
                    <?php if ((int) $older['practice_attempts'] > 0): ?><span class="chip"><?= (int) $older['practice_attempts'] ?> practice attempts</span><?php endif; ?>
                  </div>
                </div><span class="pill pill-grey">Older</span>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php foreach ($units as $unit): ?>
        <section class="unit-block" id="<?= e($unit['key'] ?? '') ?>">
          <div class="unit-head">
            <div style="flex:1;min-width:0">
              <div class="eyebrow">Official <?= e($unit['official_subject'] ?? $S['name']) ?> unit <?= (int) ($unit['official_unit_number'] ?? 0) ?></div>
              <h3><?= e($unit['official_unit_name'] ?? 'Untitled unit') ?></h3>
            </div>
            <span class="pill pill-grey"><?= e(strtoupper($unit['key'] ?? 'UNIT')) ?></span>
          </div>
          <?php if (!empty($unit['app_chapters']) && is_array($unit['app_chapters'])): ?>
            <div class="chapter-list mt-s">
              <?php foreach ($unit['app_chapters'] as $chapter): ?>
                <?php if (!is_array($chapter) || !in_array($slug, $chapter['app_subjects'] ?? [], true)) { continue; } ?>
                <article class="panel" style="margin-top:10px">
                  <div class="eyebrow">App chapter</div>
                  <h4><?= e($chapter['name'] ?? 'Untitled chapter') ?></h4>
                  <?php if (!empty($chapter['topics']) && is_array($chapter['topics'])): ?>
                    <ul class="muted" style="margin:8px 0 0;padding-left:20px">
                      <?php foreach ($chapter['topics'] as $topic): ?>
                        <li><?= e((string) $topic) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                  <div class="row gap-s mt-s" style="align-items:center;justify-content:space-between">
                    <span class="tiny muted">Curriculum key: <?= e($chapter['key'] ?? '') ?></span>
                    <button class="btn btn-ghost" type="button" data-open-curriculum="<?= e($chapter['key'] ?? '') ?>" data-subject="<?= e($slug) ?>">Open chapter <?= icon('arrow', 16) ?></button>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>

    <div class="panel mt-m">
      <div class="panel-head"><h3>Syllabus source and status</h3></div>
      <p class="muted" style="margin-top:-6px">This list uses the official NEET UG 2026 syllabus as a provisional preparation baseline for NEET 2027. It is not being presented as an officially released 2027 syllabus.</p>
      <a class="btn btn-ghost" href="https://neet.nta.nic.in/document/syllabus-for-neet-ug-2026-examination/" target="_blank" rel="noopener noreferrer">View official NTA syllabus</a>
    </div>
  </div>
</main>

<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
