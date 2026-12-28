<?php
/** Subject-first PDF library. Old database note rows are intentionally not rendered here. */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'notes';

$subjectSlug = (string) ($_GET['subject'] ?? '');
$chapterNumber = (int) ($_GET['chapter'] ?? 0);
$chapterKey = trim((string) ($_GET['chapter_key'] ?? ''));
$validSubjects = ['physics', 'chemistry', 'botany', 'zoology'];
if ($subjectSlug !== '' && !in_array($subjectSlug, $validSubjects, true)) $subjectSlug = '';

$subjectMeta = [
 'physics' => ['name'=>'Physics','code'=>'PHY','tone'=>'physics','icon'=>'activity','desc'=>'Concepts, mechanics, electricity and the laws that explain the physical world.'],
 'chemistry' => ['name'=>'Chemistry','code'=>'CHE','tone'=>'chemistry','icon'=>'flask','desc'=>'Physical, inorganic and organic chemistry — chapter-wise study packs and revision PDFs.'],
 'botany' => ['name'=>'Botany','code'=>'BOT','tone'=>'botany','icon'=>'leaf','desc'=>'Plant diversity, cell biology, physiology, genetics and ecology.'],
 'zoology' => ['name'=>'Zoology','code'=>'ZOO','tone'=>'zoology','icon'=>'dna','desc'=>'Animal diversity, human physiology, reproduction, genetics and health.'],
];
$chemChapters = [
 1=>'Some Basic Concepts of Chemistry',2=>'Structure of Atom',3=>'Classification of Elements and Periodicity in Properties',
 4=>'Chemical Bonding and Molecular Structure',5=>'Chemical Thermodynamics',6=>'Equilibrium',
 7=>'Redox Reactions',8=>'Organic Chemistry: Some Basic Principles and Techniques',9=>'Hydrocarbons'
];
$chapterKeyToNumber = [
 'che-u01-matter-atomic-theory'=>1,'che-u01-mole-stoichiometry'=>1,
 'che-u02-radiation-bohr'=>2,'che-u02-quantum-model'=>2,'che-u09-periodic-table'=>3,
 'che-u03-ionic-bonding'=>4,'che-u03-covalent-vbt'=>4,'che-u03-molecular-orbital'=>4,
 'che-u04-thermo-basics'=>5,'che-u04-enthalpy-spontaneity'=>5,
 'che-u06-physical-equilibrium'=>6,'che-u06-chemical-equilibrium'=>6,'che-u06-ionic-equilibrium'=>6,
 'che-u07-redox'=>7,'che-u14-purification'=>8,'che-u14-analysis'=>8,
 'che-u14-structure-nomenclature'=>8,'che-u14-reaction-mechanisms'=>8,
 'che-u15-alkanes'=>9,'che-u15-alkenes-alkynes'=>9,'che-u15-aromatics'=>9
];
if ($chapterNumber < 1 && $chapterKey !== '' && isset($chapterKeyToNumber[$chapterKey])) $chapterNumber = $chapterKeyToNumber[$chapterKey];

$resourceManifestPath = dirname(__DIR__) . '/content/resource-library/manifest.json';
$resourceManifest = is_file($resourceManifestPath) ? json_decode((string) file_get_contents($resourceManifestPath), true) : null;
$resourceItems = is_array($resourceManifest['items'] ?? null) ? $resourceManifest['items'] : [];
$curriculumPath = dirname(__DIR__) . '/content/curriculum/neet-ug-2027-manifest.json';
$curriculum = is_file($curriculumPath) ? json_decode((string) file_get_contents($curriculumPath), true) : null;

$chapterCards = [];
if ($subjectSlug === 'chemistry') {
 foreach ($chemChapters as $num=>$name) $chapterCards[] = ['number'=>$num,'key'=>'','name'=>$name,'count'=>0];
} elseif ($subjectSlug !== '' && is_array($curriculum['official_units'] ?? null)) {
 $seen = [];
 foreach ($curriculum['official_units'] as $unit) foreach (($unit['app_chapters'] ?? []) as $ch) {
  if (!is_array($ch) || !in_array($subjectSlug, $ch['app_subjects'] ?? [], true)) continue;
  $key = (string)($ch['key'] ?? '');
  if ($key === '' || isset($seen[$key])) continue;
  $seen[$key] = true;
  $chapterCards[] = ['number'=>0,'key'=>$key,'name'=>(string)($ch['name'] ?? 'Chapter'),'count'=>0];
 }
}

$selectedChapterName = '';
if ($subjectSlug === 'chemistry' && $chapterNumber > 0) $selectedChapterName = $chemChapters[$chapterNumber] ?? '';
if ($chapterKey !== '' && $selectedChapterName === '') {
 foreach ($chapterCards as $card) if ($card['key'] === $chapterKey) {$selectedChapterName=$card['name'];break;}
}
$selectedResources = [];
if ($subjectSlug === 'chemistry' && $chapterNumber > 0) {
 foreach ($resourceItems as $item) {
  if (($item['subject_slug'] ?? '') !== 'chemistry' || empty($item['file'])) continue;
  $file = (string)$item['file'];
  if (!preg_match('/chapter[\s_-]*0*([0-9]+)/i', basename($file), $match) || (int)$match[1] !== $chapterNumber) continue;
  $rootPath = dirname(__DIR__) . '/' . ltrim($file, '/');
  $libraryPath = dirname(__DIR__) . '/content/resource-library/' . ltrim($file, '/');
  if (is_file($rootPath)) {$diskPath=$rootPath;$publicPath=$file;}
  elseif (is_file($libraryPath)) {$diskPath=$libraryPath;$publicPath='content/resource-library/'.$file;}
  else continue;
  $selectedResources[] = [
   'title'=>(string)($item['title'] ?? basename($file)),
   'type'=>(string)($item['resource_type'] ?? 'pdf'),
   'description'=>(string)($item['description'] ?? ''),
   'url'=>url($publicPath),
   'filename'=>basename($file),
   'sort'=>(int)($item['sort_order'] ?? 99)
  ];
 }
 usort($selectedResources, static fn($a,$b)=>($a['sort'] <=> $b['sort']) ?: strcmp($a['filename'],$b['filename']));
 // De-duplicate files that are mapped to multiple subtopic keys.
 $unique=[];$seenFiles=[];
 foreach($selectedResources as $resource){if(isset($seenFiles[$resource['filename']]))continue;$seenFiles[$resource['filename']]=true;$unique[]=$resource;}
 $selectedResources=$unique;
}
$PAGE_TITLE = $subjectSlug !== '' ? (($subjectMeta[$subjectSlug]['name'] ?? 'Subject') . ' notes') : 'Notes library';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main class="page notes-library-page">
 <div class="wrap">
  <section class="notes-library-hero">
   <div class="notes-hero-copy">
    <div class="eyebrow">NEET SOCIETY · STUDY MATERIALS</div>
    <h1><?= $selectedChapterName !== '' ? e($selectedChapterName) : ($subjectSlug !== '' ? e($subjectMeta[$subjectSlug]['name']).' Library' : 'Your chapter-wise PDF library') ?></h1>
    <p><?= $selectedChapterName !== '' ? 'Open the PDFs uploaded for this chapter. Each resource opens directly from its chapter folder.' : ($subjectSlug !== '' ? e($subjectMeta[$subjectSlug]['desc']) : 'Choose a subject, open a chapter, and find every available PDF in one organized place.') ?></p>
    <div class="notes-hero-meta"><span><?= $subjectSlug !== '' ? e($subjectMeta[$subjectSlug]['code']) : '4 SUBJECTS' ?></span><span>CHAPTER-WISE</span><span>PDF LIBRARY</span></div>
   </div>
   <div class="notes-hero-art" aria-hidden="true"><span class="notes-orbit notes-orbit-a"></span><span class="notes-orbit notes-orbit-b"></span><div class="notes-art-core"><?= $subjectSlug !== '' ? e($subjectMeta[$subjectSlug]['code']) : 'NS' ?></div><span class="notes-art-tag">READ · REVISE · REPEAT</span></div>
  </section>

  <?php if ($subjectSlug === ''): ?>
   <div class="notes-section-heading"><div><div class="eyebrow">SELECT A SUBJECT</div><h2>Four focused libraries</h2></div><span class="notes-count">04 SUBJECTS</span></div>
   <div class="notes-subject-grid">
    <?php foreach ($subjectMeta as $slug=>$meta): ?>
     <a class="notes-subject-card notes-<?= e($meta['tone']) ?>" href="<?= e(url('portal/notes.php?subject='.$slug)) ?>">
      <div class="notes-subject-top"><span class="notes-subject-code"><?= e($meta['code']) ?></span><span class="notes-subject-icon"><?= icon($meta['icon'],25) ?></span></div>
      <h3><?= e($meta['name']) ?></h3><p><?= e($meta['desc']) ?></p><span class="notes-card-link">Explore chapters <?= icon('arrow',15) ?></span>
     </a>
    <?php endforeach; ?>
   </div>
  <?php elseif ($selectedChapterName === ''): ?>
   <div class="notes-back-row"><a class="notes-back-link" href="<?= e(url('portal/notes.php')) ?>"><?= icon('arrow',14) ?> All subjects</a><span><?= count($chapterCards) ?> CHAPTERS</span></div>
   <div class="notes-section-heading"><div><div class="eyebrow"><?= e(strtoupper($subjectMeta[$subjectSlug]['name'])) ?> · CHAPTER DIRECTORY</div><h2>Choose a chapter</h2></div><span class="notes-count"><?= count($chapterCards) ?> CHAPTERS</span></div>
   <div class="notes-chapter-grid notes-chapters-<?= e($subjectSlug) ?>">
    <?php foreach ($chapterCards as $i=>$card): ?>
     <?php $href = $subjectSlug==='chemistry' ? 'portal/notes.php?subject=chemistry&chapter='.$card['number'] : 'portal/notes.php?subject='.$subjectSlug.'&chapter_key='.rawurlencode($card['key']); ?>
     <a class="notes-chapter-card" href="<?= e(url($href)) ?>">
      <span class="notes-chapter-number"><?= $subjectSlug==='chemistry' ? str_pad((string)$card['number'],2,'0',STR_PAD_LEFT) : str_pad((string)($i+1),2,'0',STR_PAD_LEFT) ?></span>
      <span class="notes-chapter-copy"><b><?= e($card['name']) ?></b><small><?= $subjectSlug==='chemistry' ? 'Chapter '.$card['number'].' · PDF directory' : 'Chapter resource directory' ?></small></span>
      <span class="notes-chapter-arrow"><?= icon('arrow',17) ?></span>
     </a>
    <?php endforeach; ?>
   </div>
  <?php else: ?>
   <div class="notes-back-row"><a class="notes-back-link" href="<?= e(url('portal/notes.php?subject='.$subjectSlug)) ?>"><?= icon('arrow',14) ?> Back to <?= e($subjectMeta[$subjectSlug]['name']) ?> chapters</a><span><?= count($selectedResources) ?> PDF<?= count($selectedResources)===1?'':'S' ?></span></div>
   <div class="notes-section-heading"><div><div class="eyebrow">CHAPTER <?= str_pad((string)$chapterNumber,2,'0',STR_PAD_LEFT) ?> · FILE DIRECTORY</div><h2>Available study materials</h2></div><span class="notes-count"><?= count($selectedResources) ?> FILES</span></div>
   <?php if ($selectedResources): ?>
    <div class="notes-file-list">
     <?php foreach ($selectedResources as $resource): ?>
      <a class="notes-file-card" href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer">
       <span class="notes-file-icon"><?= icon('file-text',23) ?></span>
       <span class="notes-file-copy"><b><?= e($resource['title']) ?></b><small><?= e(strtoupper(str_replace('_',' ',$resource['type']))) ?> · PDF<?= $resource['description']!=='' ? ' · '.e($resource['description']) : '' ?></small><em><?= e($resource['filename']) ?></em></span>
       <span class="notes-file-open">Open PDF <?= icon('external',15) ?></span>
      </a>
     <?php endforeach; ?>
    </div>
   <?php else: ?>
    <div class="notes-empty-state"><span><?= icon('folder-open',32) ?></span><h3>No PDFs uploaded for this chapter yet</h3><p>This directory is ready. When a PDF is added to the matching subject/chapter folder and resource manifest, it will appear here automatically.</p></div>
   <?php endif; ?>
  <?php endif; ?>
 </div>
</main>
<style>
.notes-library-page{padding:28px 0 70px}.notes-library-hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;min-height:245px;padding:clamp(24px,5vw,48px);border-radius:28px;background:linear-gradient(115deg,#111a2c,#202b43 62%,#342c4c);color:#f7f8ff;box-shadow:0 24px 60px #10182a20}.notes-hero-copy{position:relative;z-index:2;max-width:620px}.notes-library-hero .eyebrow{color:#a9b8db;letter-spacing:.17em}.notes-library-hero h1{font-size:clamp(30px,5vw,48px);line-height:1.08;margin:12px 0}.notes-library-hero p{color:#c4cde0;max-width:58ch;margin:0;font-size:15px;line-height:1.7}.notes-hero-meta{display:flex;gap:9px;flex-wrap:wrap;margin-top:22px}.notes-hero-meta span,.notes-count{font-size:10px;letter-spacing:.12em;font-weight:800;color:#9baaca}.notes-hero-meta span{border:1px solid #ffffff24;border-radius:99px;padding:7px 10px}.notes-hero-art{width:230px;height:190px;position:relative;flex:0 0 230px;margin-right:2vw}.notes-orbit{position:absolute;border:1px solid #b6a7ff55;border-radius:50%;inset:12px 28px;transform:rotate(-24deg)}.notes-orbit-b{inset:34px 2px;transform:rotate(35deg);border-color:#78d9ce55}.notes-art-core{position:absolute;inset:52px 76px;border-radius:24px;display:grid;place-items:center;background:linear-gradient(145deg,#8c7aff,#4f66a9);font-size:25px;font-weight:900;box-shadow:0 0 45px #8c7aff66}.notes-art-tag{position:absolute;bottom:4px;left:0;right:0;text-align:center;color:#aab8d7;font-size:9px;letter-spacing:.2em}.notes-section-heading{display:flex;align-items:end;justify-content:space-between;gap:16px;margin:34px 0 16px}.notes-section-heading .eyebrow{font-size:10px;letter-spacing:.16em;color:var(--muted)}.notes-section-heading h2{font-size:clamp(23px,3vw,30px);margin:5px 0 0}.notes-subject-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}.notes-subject-card{min-height:230px;padding:22px;border-radius:22px;text-decoration:none;color:inherit;border:1px solid var(--line);background:var(--surface);display:flex;flex-direction:column;transition:transform .2s,box-shadow .2s}.notes-subject-card:hover,.notes-chapter-card:hover,.notes-file-card:hover{transform:translateY(-3px);box-shadow:0 15px 35px #11182712}.notes-subject-top{display:flex;justify-content:space-between;align-items:center}.notes-subject-code{font-size:10px;letter-spacing:.16em;font-weight:900;opacity:.7}.notes-subject-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:16px;background:#ffffffa8}.notes-subject-card h3{font-size:23px;margin:20px 0 7px}.notes-subject-card p{font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 18px}.notes-card-link{font-size:12px;font-weight:800;margin-top:auto;display:flex;align-items:center;gap:7px}.notes-physics{background:linear-gradient(145deg,#eaf3ff,#fff);color:#234a79;border-color:#c8ddf5}.notes-chemistry{background:linear-gradient(145deg,#fff1e8,#fff);color:#8a4529;border-color:#f1d5c4}.notes-botany{background:linear-gradient(145deg,#e9f7ee,#fff);color:#286546;border-color:#cce8d6}.notes-zoology{background:linear-gradient(145deg,#f2edff,#fff);color:#5b4690;border-color:#ded3fa}.notes-back-row{display:flex;align-items:center;justify-content:space-between;margin-top:22px;color:var(--muted);font-size:10px;letter-spacing:.12em;font-weight:800}.notes-back-link{display:inline-flex;align-items:center;gap:8px;text-decoration:none;color:var(--text);font-size:13px;letter-spacing:0}.notes-back-link svg{transform:rotate(180deg)}.notes-chapter-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}.notes-chapter-card{display:flex;align-items:center;gap:15px;padding:17px;border:1px solid var(--line);border-radius:17px;background:var(--surface);text-decoration:none;color:inherit;transition:.2s}.notes-chapter-number{width:48px;height:48px;flex:0 0 48px;border-radius:15px;display:grid;place-items:center;font-weight:900;font-size:16px;background:#e9effb;color:#435d91}.notes-chapters-chemistry .notes-chapter-number{background:#f9e8dd;color:#a45632}.notes-chapters-botany .notes-chapter-number{background:#e3f4e9;color:#32734e}.notes-chapters-zoology .notes-chapter-number{background:#eee8fb;color:#684f9d}.notes-chapters-physics .notes-chapter-number{background:#e5effc;color:#3f6799}.notes-chapter-copy{display:flex;flex-direction:column;gap:5px;min-width:0}.notes-chapter-copy b{font-size:14px;line-height:1.35}.notes-chapter-copy small{font-size:10px;color:var(--muted)}.notes-chapter-arrow{margin-left:auto;color:var(--muted)}.notes-file-list{display:grid;gap:10px}.notes-file-card{display:flex;align-items:center;gap:15px;padding:17px;border:1px solid var(--line);border-radius:17px;background:var(--surface);text-decoration:none;color:inherit;transition:.2s}.notes-file-icon{width:48px;height:48px;flex:0 0 48px;display:grid;place-items:center;border-radius:14px;background:#f1edff;color:#6a57ad}.notes-file-copy{display:flex;flex-direction:column;gap:4px;min-width:0}.notes-file-copy b{font-size:14px}.notes-file-copy small{font-size:10px;color:var(--muted)}.notes-file-copy em{font-size:10px;color:var(--muted);font-style:normal;overflow-wrap:anywhere}.notes-file-open{margin-left:auto;white-space:nowrap;font-size:11px;font-weight:800;color:var(--accent,#6754a5);display:flex;align-items:center;gap:6px}.notes-empty-state{text-align:center;padding:48px 20px;border:1px dashed var(--line);border-radius:22px;background:var(--surface)}.notes-empty-state>span{color:var(--muted)}.notes-empty-state h3{margin:12px 0 5px}.notes-empty-state p{max-width:52ch;margin:0 auto;color:var(--muted);font-size:13px;line-height:1.6}@media(max-width:850px){.notes-subject-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.notes-hero-art{transform:scale(.82);transform-origin:center right;margin-left:-35px}}@media(max-width:600px){.notes-library-page{padding-top:14px}.notes-library-hero{min-height:0;padding:24px 20px;border-radius:22px}.notes-hero-art{display:none}.notes-subject-grid{gap:10px}.notes-subject-card{padding:16px;min-height:210px}.notes-subject-card h3{font-size:19px;margin-top:15px}.notes-chapter-grid{grid-template-columns:1fr}.notes-file-card{align-items:flex-start;padding:13px}.notes-file-open{font-size:0}.notes-file-open svg{width:19px;height:19px}.notes-file-icon{width:42px;height:42px;flex-basis:42px}}
</style>
<?php require __DIR__ . '/../partials/footer.php'; ?>
