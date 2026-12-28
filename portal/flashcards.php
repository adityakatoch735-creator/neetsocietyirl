<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
$ACTIVE = 'flashcards';
$PAGE_TITLE = 'Visual Flashcards';
$BODY_CLASS = 'lx flashcards-page';
$EXTRA_HEAD = '<meta name="theme-color" content="#090d19"><style>
.fc-shell{max-width:1120px;margin:0 auto;padding:26px 18px 64px;color:#f5f6fb}
.fc-hero{position:relative;overflow:hidden;border:1px solid rgba(255,255,255,.1);border-radius:28px;padding:30px;background:radial-gradient(ellipse at 82% 8%,rgba(128,91,255,.25),transparent 38%),linear-gradient(135deg,#111a30,#090d19 72%);box-shadow:0 24px 70px rgba(0,0,0,.22)}
.fc-eyebrow{font-size:11px;letter-spacing:.18em;font-weight:800;color:#b8a6ff}.fc-hero h1{font-size:clamp(32px,5vw,52px);line-height:1.02;margin:12px 0}.fc-hero p{color:#aab4c8;max-width:58ch;line-height:1.65;margin:0}
.fc-stats{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}.fc-stat{padding:10px 13px;border-radius:14px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.08);font-size:12px;color:#c5cce0}.fc-stat b{color:#fff}
.fc-progress-panel{margin:20px 0;padding:22px;border:1px solid rgba(255,255,255,.1);border-radius:24px;background:linear-gradient(135deg,rgba(26,37,61,.96),rgba(13,19,32,.96));box-shadow:0 18px 48px rgba(0,0,0,.18)}.fc-progress-head{display:flex;align-items:center;justify-content:space-between;gap:18px}.fc-progress-head h2{font-size:22px;margin:8px 0 5px}.fc-progress-head p{font-size:13px;color:#9eabc2;margin:0}.fc-progress-ring{width:86px;height:86px;flex:0 0 86px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;border:5px solid #7259d6;background:#171d35;box-shadow:0 0 25px #7259d633}.fc-progress-ring strong{font-size:21px;color:#fff}.fc-progress-ring span{font-size:9px;text-transform:uppercase;color:#b9c2d5;letter-spacing:.08em}.fc-progress-metrics{display:grid;grid-template-columns:repeat(4,1fr);gap:9px;margin:18px 0}.fc-progress-metrics div{padding:12px;border-radius:13px;background:rgba(255,255,255,.045);display:flex;flex-direction:column;gap:4px}.fc-progress-metrics b{font-size:21px;color:#fff}.fc-progress-metrics span{font-size:11px;color:#9eabc2}.fc-subject-progress{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.fc-subject-progress>div{min-width:0}.fc-subject-progress label{display:flex;justify-content:space-between;font-size:11px;color:#c0c9dc;margin-bottom:6px}.fc-subject-progress i{display:block;height:6px;background:#263149;border-radius:99px;overflow:hidden}.fc-subject-progress i b{display:block;height:100%;background:linear-gradient(90deg,#8062f4,#54d6c5);border-radius:99px}.fc-feedback{font-size:12px;color:#b8f1e5;margin-top:14px;padding:10px 12px;border-radius:12px;background:rgba(79,211,187,.07)}@media(max-width:650px){.fc-progress-panel{padding:17px}.fc-progress-metrics{grid-template-columns:repeat(2,1fr)}.fc-subject-progress{grid-template-columns:repeat(2,1fr)}.fc-progress-head h2{font-size:19px}}
.fc-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin:24px 0 16px}.fc-filters{display:flex;gap:8px;flex-wrap:wrap}.fc-filter{border:1px solid rgba(255,255,255,.12);background:#121a2a;color:#b9c2d5;padding:10px 14px;border-radius:999px;cursor:pointer;font:600 13px Inter, sans-serif}.fc-filter[aria-pressed=true]{background:#7557e8;border-color:#9c85ff;color:#fff;box-shadow:0 5px 22px rgba(117,87,232,.28)}
.fc-progress{height:6px;background:#202a3e;border-radius:99px;overflow:hidden;flex:1;min-width:100px}.fc-progress i{display:block;height:100%;width:0;background:linear-gradient(90deg,#8a6cff,#54d6c5);border-radius:99px;transition:width .35s}
.fc-stage{display:grid;grid-template-columns:minmax(0,1fr) 230px;gap:18px;align-items:stretch}.fc-card-wrap{perspective:1400px;min-width:0}.fc-card{min-height:470px;position:relative;transform-style:preserve-3d;transition:transform .65s cubic-bezier(.2,.75,.2,1);cursor:grab;outline:none;touch-action:pan-y;user-select:none;-webkit-user-select:none}.fc-card.is-dragging{cursor:grabbing;transition:none}.fc-card.is-flipped{transform:rotateY(180deg)}.fc-face{position:absolute;inset:0;backface-visibility:hidden;border:1px solid rgba(255,255,255,.12);border-radius:26px;background:radial-gradient(ellipse at 50% 0%,rgba(130,106,255,.16),transparent 55%),linear-gradient(145deg,#172239,#0c1322 75%);box-shadow:0 24px 60px rgba(0,0,0,.3);padding:26px;display:flex;flex-direction:column;overflow:hidden}.fc-back{transform:rotateY(180deg);background:radial-gradient(ellipse at 100% 0%,rgba(73,205,184,.13),transparent 50%),linear-gradient(145deg,#172638,#0c1322 75%)}
.fc-card-top{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#aeb9cf;font-size:11px;letter-spacing:.12em;font-weight:800}.fc-chip{padding:7px 10px;border-radius:999px;background:rgba(255,255,255,.07);color:#d9d4ff;letter-spacing:.04em}
.fc-visual{height:220px;display:grid;place-items:center;position:relative;overflow:hidden;margin:12px 0}.fc-question{font-size:clamp(24px,3.5vw,38px);line-height:1.15;letter-spacing:-.035em;max-width:700px;margin:4px 0 12px}.fc-hint{color:#9eabc2;font-size:13px}.fc-tap{margin-top:auto;padding-top:18px;color:#a99aff;font-size:12px;font-weight:700;letter-spacing:.06em}
.fc-answer{font-size:19px;line-height:1.55;margin:24px 0 12px;color:#f2f5fc}.fc-explain{color:#aebbd0;line-height:1.7;font-size:14px}.fc-memory{margin-top:auto;padding:14px;border-radius:14px;background:rgba(79,211,187,.08);border:1px solid rgba(79,211,187,.18);color:#b8f1e5;font-size:13px}
.fc-side{border:1px solid rgba(255,255,255,.1);border-radius:22px;padding:18px;background:rgba(16,24,40,.8)}.fc-side h3{font-size:15px;margin:0 0 12px}.fc-side p{font-size:12px;color:#9eabc2;line-height:1.6}.fc-side-row{display:flex;justify-content:space-between;padding:11px 0;border-top:1px solid rgba(255,255,255,.08);font-size:12px;color:#aeb9cf}.fc-side-row b{color:#fff}.fc-controls{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin:18px 0 10px}.fc-action{border:1px solid rgba(255,255,255,.13);border-radius:14px;padding:13px 18px;background:#151f32;color:#e9edf7;font-weight:700;cursor:pointer;min-width:125px}.fc-action.primary{background:linear-gradient(135deg,#8062f4,#6245d1);border-color:#9b86ff;color:white}.fc-action.good{background:rgba(50,190,153,.12);border-color:rgba(50,190,153,.3);color:#9debd5}.fc-action:disabled{opacity:.35;cursor:not-allowed}.fc-shortcuts{text-align:center;color:#74839d;font-size:11px}
.fc-atom{width:170px;height:170px;position:relative;display:grid;place-items:center}.fc-nucleus{width:28px;height:28px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#fff,#a68aff 30%,#6544d5 75%);box-shadow:0 0 35px #8c6bff}.fc-orbit{position:absolute;width:150px;height:62px;border:1.5px solid rgba(159,139,255,.75);border-radius:50%;animation:fcOrbit 7s linear infinite}.fc-orbit:nth-child(2){transform:rotate(60deg)}.fc-orbit:nth-child(3){transform:rotate(120deg)}.fc-electron{position:absolute;width:9px;height:9px;border-radius:50%;background:#6be6d0;box-shadow:0 0 14px #6be6d0;top:20px;left:80px;animation:fcFloat 3s ease-in-out infinite alternate}@keyframes fcOrbit{to{rotate:360deg}}@keyframes fcFloat{to{translate:28px 45px}}
.fc-molecule{display:flex;align-items:center;gap:10px}.fc-molecule span{width:52px;height:52px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(145deg,#8c72ff,#3c2b83);box-shadow:0 0 28px #7157dd55;color:white;font-weight:900}.fc-molecule i{width:35px;height:5px;border-radius:5px;background:linear-gradient(90deg,#65d9cb,#9a8aff);box-shadow:0 0 15px #69dccc88}
.fc-wave{width:min(440px,90%);height:130px;position:relative;border-bottom:2px solid #63718e;border-left:2px solid #63718e}.fc-wave:before{content:"";position:absolute;inset:0;background:linear-gradient(135deg,transparent 45%,#8f79ff 46%,#8f79ff 48%,transparent 49%);clip-path:polygon(0 80%,18% 65%,35% 69%,52% 20%,68% 38%,83% 10%,100% 0,100% 5%,83% 15%,68% 43%,52% 25%,35% 74%,18% 70%,0 85%)}.fc-wave:after{content:"";position:absolute;inset:10% 0 0;background:radial-gradient(circle,#7fe1d2 0 3px,transparent 4px);background-size:70px 48px;opacity:.7}
.fc-dna{height:170px;width:120px;position:relative}.fc-dna:before,.fc-dna:after{content:"";position:absolute;inset:0 22px;background:repeating-linear-gradient(to bottom,transparent 0 8px,#a38cff 9px 11px,transparent 12px 19px);border-radius:50%;transform:rotate(22deg);border-left:3px solid #8c78ff;border-right:3px solid #54d6c5}.fc-dna:after{transform:rotate(-22deg);opacity:.8}
.fc-empty{padding:36px;text-align:center;color:#aeb9cf;border:1px dashed #35425b;border-radius:22px}
@media(max-width:760px){.fc-stage{grid-template-columns:1fr}.fc-side{display:grid;grid-template-columns:1fr 1fr;gap:4px 16px}.fc-side h3,.fc-side>p{grid-column:1/-1}.fc-card{min-height:450px}.fc-face{padding:20px}.fc-visual{height:190px}.fc-hero{padding:24px 20px}}
@media(prefers-reduced-motion:reduce){.fc-card,.fc-progress i{transition:none}.fc-orbit,.fc-electron{animation:none}}
</style>';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
// Persist per-student flashcard progress in the existing study_log table.
$flashUserId = (int) ($U['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['flashcard_action'] ?? '') === 'save_progress') {
    header('Content-Type: application/json; charset=utf-8');
    $cardId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($_POST['card_id'] ?? ''));
    $status = (string) ($_POST['status'] ?? '');
    if (!$flashUserId || $cardId === '' || !in_array($status, ['known', 'review', 'seen'], true)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Invalid progress update.']);
        exit;
    }
    $action = 'flashcard:' . $cardId;
    $day = today();
    $existing = q_one('SELECT id FROM study_log WHERE user_id = ? AND day = ? AND action = ?', [$flashUserId, $day, $action]);
    $meta = json_encode(['card_id' => $cardId, 'status' => $status], JSON_UNESCAPED_SLASHES);
    if ($existing) {
        q('UPDATE study_log SET meta = ?, created_at = ? WHERE id = ?', [$meta, now(), (int) $existing['id']]);
    } else {
        db_insert('study_log', ['user_id' => $flashUserId, 'day' => $day, 'action' => $action, 'minutes' => 0, 'meta' => $meta, 'created_at' => now()]);
    }
    echo json_encode(['ok' => true]);
    exit;
}
$flashRows = q_all("SELECT day, action, meta FROM study_log WHERE user_id = ? AND action LIKE 'flashcard:%' ORDER BY day DESC, id DESC", [$flashUserId]);
$flashProgress = [];
foreach ($flashRows as $row) {
    $meta = json_decode((string) ($row['meta'] ?? ''), true);
    $cid = (string) ($meta['card_id'] ?? substr((string) $row['action'], 10));
    if ($cid !== '' && !isset($flashProgress[$cid])) {
        $flashProgress[$cid] = ['status' => (string) ($meta['status'] ?? 'seen'), 'day' => (string) $row['day']];
    }
}
$flashProgressJson = json_encode($flashProgress, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$decks = [
 'physics' => [
  ['topic'=>'Kinematics','q'=>'What does the slope of a displacement–time graph represent?','a'=>'Velocity.','why'=>'The slope is change in displacement divided by change in time: Δx/Δt. The steeper the graph, the greater the magnitude of velocity.','memory'=>'Graph slopes often represent rates of change.','visual'=>'wave'],
  ['topic'=>'Laws of Motion','q'=>'Which physical quantity measures resistance to a change in motion?','a'=>'Mass (inertial mass).','why'=>'Inertia is the tendency of an object to resist a change in its state of rest or uniform motion. Greater mass means greater inertia.','memory'=>'More mass → more inertia.','visual'=>'atom'],
  ['topic'=>'Work & Energy','q'=>'What is the SI unit of work and energy?','a'=>'Joule (J).','why'=>'One joule is the work done when a force of one newton moves an object one metre in the force direction.','memory'=>'1 J = 1 N·m.','visual'=>'wave'],
 ],
 'chemistry' => [
  ['topic'=>'Structure of Atom','q'=>'What does the principal quantum number (n) describe?','a'=>'The main energy level or shell.','why'=>'The principal quantum number identifies the shell and is related to the orbital’s energy and its average distance from the nucleus.','memory'=>'n = shell / main energy level.','visual'=>'atom'],
  ['topic'=>'Chemical Bonding','q'=>'What is a covalent bond?','a'=>'A bond formed by sharing electron pair(s) between atoms.','why'=>'The shared electron density attracts the nuclei of both atoms, helping create a stable arrangement.','memory'=>'Covalent = shared electrons.','visual'=>'molecule'],
  ['topic'=>'Equilibrium','q'=>'At dynamic equilibrium, what happens to the forward and reverse reaction rates?','a'=>'They are equal.','why'=>'Both reactions continue, but at equal rates, so the macroscopic concentrations remain constant in a closed system.','memory'=>'Dynamic means both directions continue.','visual'=>'wave'],
 ],
 'botany' => [
  ['topic'=>'Cell Biology','q'=>'Which organelle is the main site of photosynthesis?','a'=>'Chloroplast.','why'=>'Chlorophyll and other pigments in chloroplasts capture light energy. The light reactions occur in thylakoid membranes; carbon fixation occurs in the stroma.','memory'=>'Chloroplast = photosynthesis.','visual'=>'molecule'],
  ['topic'=>'Plant Physiology','q'=>'Which tissue transports water and mineral ions from roots?','a'=>'Xylem.','why'=>'Xylem conducts water and dissolved minerals mainly from roots toward aerial parts of the plant.','memory'=>'Xylem → water; phloem → sugars.','visual'=>'wave'],
  ['topic'=>'Plant Anatomy','q'=>'What is the function of stomata?','a'=>'They regulate gas exchange and water-vapour loss.','why'=>'Guard cells control the opening and closing of stomatal pores, balancing carbon dioxide uptake with transpiration.','memory'=>'Stomata = gas exchange + transpiration control.','visual'=>'atom'],
 ],
 'zoology' => [
  ['topic'=>'Human Physiology','q'=>'Which blood component is primarily responsible for oxygen transport?','a'=>'Red blood cells, through haemoglobin.','why'=>'Haemoglobin in red blood cells binds oxygen in the lungs and releases it in tissues where it is needed.','memory'=>'RBC + haemoglobin → oxygen transport.','visual'=>'atom'],
  ['topic'=>'Genetics','q'=>'What is the basic unit of heredity?','a'=>'Gene.','why'=>'A gene is a DNA sequence that contributes to a functional product and helps determine inherited characteristics.','memory'=>'Gene = functional unit of heredity.','visual'=>'dna'],
  ['topic'=>'Evolution','q'=>'What is natural selection?','a'=>'A process where heritable traits affecting reproductive success become more or less common over generations.','why'=>'Individuals vary, and some heritable variations influence survival and reproduction in a particular environment.','memory'=>'Selection acts on heritable variation across generations.','visual'=>'dna'],
 ]
];
?>
<main class="fc-shell">
 <section class="fc-hero">
  <div class="fc-eyebrow">NEET SOCIETY · ACTIVE RECALL STUDIO</div>
  <h1>Learn it. <span style="color:#a995ff">See it.</span><br>Remember it.</h1>
  <p>Swipe through visual concept cards, reveal the explanation, and mark what you know. Short, focused recall sessions for all four NEET subjects.</p>
  <div class="fc-stats"><span class="fc-stat"><b>4</b> subjects</span><span class="fc-stat"><b>12</b> starter cards</span><span class="fc-stat"><b>Swipe</b> · flip · revise</span></div>
 </section>
 <section class="fc-progress-panel" aria-label="Your saved learning progress">
  <div class="fc-progress-head"><div><div class="fc-eyebrow">YOUR NEET JOURNEY</div><h2>Progress that follows you</h2><p>Cards you mark are saved to your student account and reflected here.</p></div><div class="fc-progress-ring" id="fcOverallRing"><strong id="fcOverallPct">0%</strong><span>mastered</span></div></div>
  <div class="fc-progress-metrics"><div><b id="fcMastered">0</b><span>Mastered</span></div><div><b id="fcToReview">0</b><span>Need revision</span></div><div><b id="fcUnseen">12</b><span>Not mastered</span></div><div><b id="fcToday">0/10</b><span>Today's target</span></div></div>
  <div class="fc-subject-progress" id="fcSubjectProgress"></div>
  <div class="fc-feedback" id="fcFeedback" role="status">Start a session to build your progress.</div>
 </section>
 <div class="fc-toolbar">
  <div class="fc-filters" role="group" aria-label="Choose subject">
   <button class="fc-filter" data-subject="all" aria-pressed="true">All subjects</button>
   <button class="fc-filter" data-subject="physics" aria-pressed="false">Physics</button>
   <button class="fc-filter" data-subject="chemistry" aria-pressed="false">Chemistry</button>
   <button class="fc-filter" data-subject="botany" aria-pressed="false">Botany</button>
   <button class="fc-filter" data-subject="zoology" aria-pressed="false">Zoology</button>
  </div>
  <div class="fc-progress" aria-label="Session progress"><i id="fcProgress"></i></div>
  <span id="fcCount" class="fc-stat">1 / 12</span>
 </div>
 <div class="fc-stage" id="fcStage">
  <div>
   <div class="fc-card-wrap">
    <article class="fc-card" id="fcCard" tabindex="0" role="button" aria-label="Flashcard. Activate to reveal answer">
     <div class="fc-face fc-front">
      <div class="fc-card-top"><span id="fcSubject">PHYSICS</span><span class="fc-chip" id="fcTopic">KINEMATICS</span></div>
      <div class="fc-visual" id="fcVisual" aria-hidden="true"></div>
      <h2 class="fc-question" id="fcQuestion">Loading flashcard…</h2>
      <p class="fc-hint">Think of your answer before revealing.</p>
      <div class="fc-tap">TAP CARD TO REVEAL <span aria-hidden="true">↗</span></div>
     </div>
     <div class="fc-face fc-back">
      <div class="fc-card-top"><span>THE CONCEPT</span><span class="fc-chip">ANSWER</span></div>
      <h2 class="fc-answer" id="fcAnswer"></h2>
      <p class="fc-explain" id="fcWhy"></p>
      <div class="fc-memory" id="fcMemory"></div>
      <div class="fc-tap">TAP TO RETURN TO QUESTION</div>
     </div>
    </article>
   </div>
   <div class="fc-controls">
    <button class="fc-action" id="fcPrev" type="button">← Previous</button>
    <button class="fc-action primary" id="fcFlip" type="button">Reveal answer</button>
    <button class="fc-action" id="fcNext" type="button">Next →</button>
   </div>
   <div class="fc-controls">
    <button class="fc-action" id="fcAgain" type="button">↻ Revise again</button>
    <button class="fc-action good" id="fcKnow" type="button">✓ I know this</button>
   </div>
   <p class="fc-shortcuts">Swipe left/right · Tap to flip · Keyboard: ← → and Space</p>
  </div>
  <aside class="fc-side">
   <h3>Your learning session</h3>
   <p>Mark a card as known when you can recall the answer without looking. Cards marked for revision stay in your review pile.</p>
   <div class="fc-side-row"><span>Seen</span><b id="fcSeen">0</b></div>
   <div class="fc-side-row"><span>Know it</span><b id="fcKnown">0</b></div>
   <div class="fc-side-row"><span>Revise</span><b id="fcReview">0</b></div>
   <div class="fc-side-row"><span>In this deck</span><b id="fcTotal">12</b></div>
   <button class="fc-action" id="fcReset" type="button" style="grid-column:1/-1;width:100%;margin-top:10px">Reset session</button>
  </aside>
 </div>
 <div class="fc-empty" id="fcEmpty" hidden>No cards in this subject yet.</div>
</main>
<script>
(function(){
 const decks = <?= json_encode($decks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
 const labels={physics:'PHYSICS',chemistry:'CHEMISTRY',botany:'BOTANY',zoology:'ZOOLOGY'};
 const savedProgress = <?= $flashProgressJson ?: '{}' ?>;
 const todayKey='<?= e(today()) ?>';
 const progress = new Map(Object.entries(savedProgress).map(([id,v])=>[id,v.status]));
 const dailyDone = new Set(Object.entries(savedProgress).filter(([id,v])=>v.status==='known'&&v.day===todayKey).map(([id])=>id));
 const subjectNames={physics:'Physics',chemistry:'Chemistry',botany:'Botany',zoology:'Zoology'};
 function saveStatus(c,status){
  progress.set(c.id,status);
  if(status==='known')dailyDone.add(c.id);else dailyDone.delete(c.id);
  fetch(location.href,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({flashcard_action:'save_progress',card_id:c.id,status})})
   .then(r=>r.json()).then(d=>{if(!d.ok)throw new Error('save failed');})
   .catch(()=>{$('fcFeedback').textContent='Progress could not be saved right now. Please check your connection and try again.';});
  updateProgress();
 }
 function updateProgress(){
  const ids=all.map(c=>c.id), mastered=ids.filter(id=>progress.get(id)==='known').length, needs=ids.filter(id=>progress.get(id)==='review').length;
  const pct=ids.length?Math.round(mastered/ids.length*100):0;
  $('fcOverallPct').textContent=pct+'%';$('fcOverallRing').style.background='conic-gradient(#8a6cff '+pct+'%,#171d35 0)';
  $('fcMastered').textContent=mastered;$('fcToReview').textContent=needs;$('fcUnseen').textContent=ids.length-mastered;
  $('fcToday').textContent=Math.min(dailyDone.size,10)+'/10';
  $('fcSubjectProgress').innerHTML=Object.keys(decks).map(s=>{const total=decks[s].length,done=decks[s].filter((c,i)=>progress.get(s+'-'+i)==='known').length,p=total?Math.round(done/total*100):0;return '<div><label><span>'+subjectNames[s]+'</span><b>'+p+'%</b></label><i><b style="width:'+p+'%"></b></i></div>';}).join('');
  $('fcFeedback').textContent=pct>=80?'Excellent consistency. Keep revisiting cards marked for revision.':pct>=40?'Good progress. Focus next on the cards you marked for revision.':mastered?'You are building momentum. Keep going one session at a time.':'Your progress is saved to your account as you mark cards.';
 }

 const all=Object.keys(decks).flatMap(s=>decks[s].map((c,i)=>({...c,subject:s,id:s+'-'+i})));
 let subject='all',cards=all.slice(),index=0,seen=new Set(),known=new Set(),review=new Set();
 const $=id=>document.getElementById(id);
 const card=$('fcCard'), stage=$('fcStage');
 function visual(type){
  if(type==='molecule')return '<div class="fc-molecule"><span>O</span><i></i><span>H</span><i></i><span>H</span></div>';
  if(type==='dna')return '<div class="fc-dna"></div>';
  if(type==='wave')return '<div class="fc-wave"></div>';
  return '<div class="fc-atom"><i class="fc-orbit"></i><i class="fc-orbit"></i><i class="fc-orbit"></i><b class="fc-nucleus"></b><i class="fc-electron"></i></div>';
 }
 function current(){return cards[index]}
 function render(){
  const c=current();
  $('fcEmpty').hidden=!!c;stage.hidden=!c;
  if(!c){$('fcCount').textContent='0 / 0';$('fcProgress').style.width='0%';return}
  card.classList.remove('is-flipped');
  $('fcSubject').textContent=labels[c.subject];$('fcTopic').textContent=c.topic.toUpperCase();
  $('fcVisual').innerHTML=visual(c.visual);$('fcQuestion').textContent=c.q;
  $('fcAnswer').textContent=c.a;$('fcWhy').textContent=c.why;$('fcMemory').textContent='Remember: '+c.memory;
  $('fcCount').textContent=(index+1)+' / '+cards.length;
  $('fcProgress').style.width=((index+1)/cards.length*100)+'%';
  $('fcSeen').textContent=seen.size;$('fcKnown').textContent=known.size;$('fcReview').textContent=review.size;$('fcTotal').textContent=cards.length;
  $('fcPrev').disabled=index===0;$('fcNext').disabled=index===cards.length-1;
  $('fcFlip').textContent='Reveal answer';
  seen.add(c.id);
  $('fcSeen').textContent=seen.size;
 }
 function flip(){card.classList.toggle('is-flipped');$('fcFlip').textContent=card.classList.contains('is-flipped')?'Show question':'Reveal answer'}
 function move(n){index=Math.max(0,Math.min(cards.length-1,index+n));render()}
 function setSubject(s){
  subject=s;cards=s==='all'?all.slice():decks[s].map((c,i)=>({...c,subject:s,id:s+'-'+i}));
  index=0;document.querySelectorAll('[data-subject]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.subject===s)));render();
 }
 document.querySelectorAll('[data-subject]').forEach(b=>b.addEventListener('click',()=>setSubject(b.dataset.subject)));
 let drag=null, suppressClick=false;
 card.addEventListener('click',()=>{if(suppressClick){suppressClick=false;return;}flip();});
 $('fcFlip').addEventListener('click',flip);
 $('fcPrev').addEventListener('click',()=>move(-1));$('fcNext').addEventListener('click',()=>move(1));
 $('fcAgain').addEventListener('click',()=>{const c=current();if(c){review.add(c.id);known.delete(c.id);saveStatus(c,'review');render();}});
 $('fcKnow').addEventListener('click',()=>{const c=current();if(c){known.add(c.id);review.delete(c.id);saveStatus(c,'known');move(index<cards.length-1?1:0);}});
 $('fcReset').addEventListener('click',()=>{seen.clear();known.clear();review.clear();index=0;render();});
 document.addEventListener('keydown',e=>{
  if(e.target.matches('button,a,input,textarea,select'))return;
  if(e.key==='ArrowRight')move(1);if(e.key==='ArrowLeft')move(-1);
  if(e.key===' '){e.preventDefault();flip();}
 });
 // Drag the card with a mouse, stylus, or finger. Horizontal drags change cards;
 // vertical movement remains available for normal page scrolling on touch screens.
 card.addEventListener('pointerdown',e=>{
  if(e.pointerType==='mouse'&&e.button!==0)return;
  drag={id:e.pointerId,x:e.clientX,y:e.clientY,dx:0,dy:0};
  card.classList.add('is-dragging');
  card.setPointerCapture(e.pointerId);
 });
 card.addEventListener('pointermove',e=>{
  if(!drag||drag.id!==e.pointerId)return;
  drag.dx=e.clientX-drag.x;drag.dy=e.clientY-drag.y;
  if(Math.abs(drag.dx)>Math.abs(drag.dy)&&Math.abs(drag.dx)>8){
   card.style.transition='none';
   card.style.transform='translateX('+drag.dx+'px) rotate('+(drag.dx/24)+'deg)';
  }
 });
 function finishDrag(e){
  if(!drag||drag.id!==e.pointerId)return;
  const dx=drag.dx,dy=drag.dy;
  card.classList.remove('is-dragging');
  card.style.transition='';
  card.style.transform='';
  const didSwipe=Math.abs(dx)>75&&Math.abs(dx)>Math.abs(dy)*1.15;
  drag=null;
  if(didSwipe){suppressClick=true;move(dx<0?1:-1);}
 }
 card.addEventListener('pointerup',finishDrag);
 card.addEventListener('pointercancel',finishDrag);
 card.addEventListener('lostpointercapture',e=>{if(drag&&drag.id===e.pointerId){card.classList.remove('is-dragging');card.style.transition='';card.style.transform='';drag=null;}});
 updateProgress();
 render();
})();
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>