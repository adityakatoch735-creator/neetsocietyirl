<?php
require_once __DIR__ . '/../includes/cbt.php';
require_once __DIR__ . '/../includes/views.php';
$U = require_login();
cbt_ensure_schema();
$ACTIVE = 'cbt';
$attemptId = (int) ($_GET['attempt'] ?? 0);
$attempt = null;
$questions = [];
$examTitle = '';
if ($attemptId) {
    $attempt = cbt_owned_attempt($attemptId, (int) $U['id']);
    if (!$attempt) { http_response_code(404); exit('CBT attempt not found.'); }
    if ($attempt['status'] === 'in_progress' && cbt_expired($attempt)) {
        $attempt = cbt_submit($attemptId, (int) $U['id'], true);
    }
    if ((int) $attempt['exam_id'] > 0) {
        $examTitle = (string) q_val('SELECT title FROM cbt_exams WHERE id = ?', [(int) $attempt['exam_id']], 'NEET Mock Test');
    } else {
        $examTitle = 'Daily Practice';
    }
    $rows = q_all('SELECT * FROM cbt_attempt_questions WHERE attempt_id = ? ORDER BY position', [$attemptId]);
    foreach ($rows as $row) {
        $pub = cbt_public_question($attemptId, $row, $attempt['status'] === 'submitted');
        $order = json_decode((string) $row['option_order'], true);
        $pub['chosen'] = (int) $row['chosen'] < 0 ? -1 : (int) array_search((int) $row['chosen'], is_array($order) ? $order : [0,1,2,3], true);
        $questions[] = $pub;
    }
}
$subjects = get_subjects();
$exams = q_all("SELECT e.*, COALESCE(s.name, 'Full NEET · Mixed') AS subject_name, s.slug AS subject_slug
                FROM cbt_exams e LEFT JOIN subjects s ON s.id = e.subject_id
                WHERE e.is_active = 1 ORDER BY e.created_at DESC, e.id DESC");
$isExamRunning = (bool) ($attempt && $attempt['status'] === 'in_progress');
$isStrictExam = (bool) ($isExamRunning && ($attempt['mode'] ?? '') === 'exam');
$BODY_CLASS = $isExamRunning ? 'cbt-exam-body' : 'app-body';
$PAGE_TITLE = $isExamRunning ? ($examTitle . ' · Examination') : 'CBT 2.0';
require __DIR__ . '/../partials/head.php';
if (!$isExamRunning) require __DIR__ . '/../partials/header.php';
?>
<style>
:root{--ns-maroon:#4b0712;--ns-maroon-2:#701426;--ns-gold:#d8b15c;--ns-gold-pale:#f4e7c8;--ns-ink:#271319;--ns-muted:#74646a;--ns-line:#e9e0d6;--ns-paper:#fff;--ns-green:#247a4b;--ns-red:#c8323c;--ns-purple:#7352a1}
.cbt-page{padding:22px 0 54px;background:radial-gradient(ellipse at top,#fff9ee 0%,#fff 58%,#faf5ed 100%);color:var(--ns-ink);min-height:70vh}
.cbt-page .wrap{max-width:1220px}
.cbt-hero{background:linear-gradient(118deg,#350610 0%,#741226 58%,#3e0711 100%);color:#fff;border:1px solid var(--ns-gold);border-radius:22px;padding:clamp(24px,4vw,38px);margin:8px 0 24px;box-shadow:0 14px 34px #5b0c1b20}
.cbt-hero .eyebrow{color:#f1dca8!important;letter-spacing:.15em}
.cbt-hero h1{color:#fff}
.cbt-hero p{color:#f5e8dc!important;max-width:680px}
.cbt-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.cbt-card{background:#fff;border:1px solid #ead9b9;border-radius:17px;padding:22px;box-shadow:0 5px 18px #5d1a1510;color:var(--ns-ink)}
.cbt-card h3,.cbt-card h2{margin:4px 0 9px;color:var(--ns-maroon)}
.cbt-meta{display:flex;gap:8px;flex-wrap:wrap;color:#69545a;font-size:12px}
.cbt-exam{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;transition:transform .16s ease,box-shadow .16s ease}
.cbt-exam:hover{transform:translateY(-2px);box-shadow:0 9px 24px #5d1a1518}
.cbt-result{background:linear-gradient(125deg,#390710,#781327 62%,#430811);color:#fff;border:1px solid var(--ns-gold);border-radius:22px;padding:28px;box-shadow:0 12px 28px #5d10201c}
.cbt-result .score{font-size:clamp(42px,8vw,64px);font-weight:900;line-height:1.1;color:#ffe6a5}
.cbt-review-row{padding:20px;border:1px solid #ead9b9;border-radius:16px;margin-top:14px;background:#fff;box-shadow:0 4px 14px #5d1a150a}
.cbt-option{width:100%;display:flex;align-items:flex-start;gap:13px;text-align:left;padding:15px;border:1px solid #e9dfd3;background:#fff;border-radius:13px;margin-top:11px;color:#291017;cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;min-height:54px}
.cbt-option:hover{border-color:#c99b3c;background:#fffaf0}
.cbt-option.selected{border:2px solid #86152a;background:#fff2ef!important;box-shadow:inset 4px 0 #86152a}
.cbt-option.correct{border-color:#16865b;background:#edfff6}
.cbt-option.incorrect{border-color:#b42336;background:#fff1f1}
.cbt-letter{width:30px;height:30px;flex:0 0 30px;border-radius:50%;background:linear-gradient(145deg,#8b1426,#4b0712);color:#ffdf8b;display:grid;place-items:center;font-weight:850}
.cbt-option.correct .cbt-letter{background:#16865b;color:#fff}
.cbt-option.incorrect .cbt-letter{background:#b42336;color:#fff}
.cbt-option span:last-child{line-height:1.55;padding-top:3px}
.cbt-page .btn{border-radius:12px;box-shadow:none;font-weight:750;min-height:42px}
.cbt-page .btn-primary{background:linear-gradient(110deg,#4b0712,#8d1428);border:1px solid #e4bd62;color:#fff8e8}
.cbt-page .btn-ghost{background:#fff;border:1px solid #d6b86e;color:#651020}
.cbt-page .btn:focus-visible,.cbt-page a:focus-visible{outline:3px solid #b78321!important;outline-offset:3px!important}

/* Full-screen exam layout follows the NTA CBT information architecture. */
.cbt-exam-body{margin:0!important;padding:0!important;background:#f2f0ed!important;color:var(--ns-ink)}
.cbt-page.cbt-exam-host{padding:0!important;min-height:100vh;background:#f2f0ed!important}
.cbt-page .cbt-exam-wrap{max-width:none!important;width:100%;padding:0!important;margin:0!important}
.cbt-exam-screen{min-height:100vh;background:#f3f1ee;color:var(--ns-ink);font-family:Inter,Arial,sans-serif}
.exam-topbar{min-height:86px;background:linear-gradient(105deg,#390710,#681122 60%,#3f0812);color:#fff;display:grid;grid-template-columns:auto minmax(180px,1fr) auto auto;align-items:center;gap:24px;padding:14px clamp(18px,3vw,42px);border-bottom:2px solid var(--ns-gold);box-shadow:0 4px 18px #31040d22}
.exam-brand{display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none;white-space:nowrap}
.exam-brand-mark{width:42px;height:42px;border:1px solid #e4c36f;border-radius:12px;display:grid;place-items:center;background:#ffffff0c;color:#ffe5a0;font-weight:900;font-size:16px;letter-spacing:-.06em}
.exam-brand-text{font-weight:900;letter-spacing:.04em;font-size:14px;line-height:1.15}
.exam-brand-text span{display:block;color:#f2d89a;font-size:10px;letter-spacing:.19em;margin-top:3px}
.exam-title-block{min-width:0;border-left:1px solid #ffffff35;padding-left:22px}
.exam-kicker{display:block;color:#f2d89a;font-weight:800;font-size:10px;letter-spacing:.16em;text-transform:uppercase;margin-bottom:4px}
.exam-title-block h1{font-size:clamp(16px,1.65vw,21px);font-weight:800;color:#fff;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.exam-title-meta{font-size:11px;color:#f0dfca;margin-top:4px}
.exam-candidate{display:flex;align-items:center;gap:9px;color:#fff;font-size:12px;font-weight:700;white-space:nowrap}
.exam-candidate-avatar{width:34px;height:34px;display:grid;place-items:center;border-radius:50%;background:#f0dfbd;color:#4b0712;font-weight:900}
.exam-timer{min-width:205px;padding:9px 14px;border:1px solid #d8b15c;border-radius:12px;background:#25060c55;text-align:right}
.exam-timer span{display:block;color:#f2dca8;font-size:9px;font-weight:850;letter-spacing:.16em;text-transform:uppercase;margin-bottom:3px}
.exam-timer strong{display:block;color:#ffe6a5;font-size:clamp(16px,1.65vw,21px);font-weight:900;font-variant-numeric:tabular-nums;white-space:nowrap}
.exam-toolbar{display:flex;align-items:stretch;justify-content:space-between;gap:16px;padding:14px clamp(18px,3vw,42px);background:#fff;border-bottom:1px solid #ded6cd}
.exam-section-tabs{display:flex;align-items:stretch;gap:9px;min-width:0;flex:1}
.exam-section-tab{display:flex;align-items:center;gap:11px;min-width:178px;padding:10px 14px;border:1px solid #e4d8c9;border-radius:12px;background:#fff;color:#4b1821;text-align:left;cursor:pointer;transition:.15s}
.exam-section-tab:hover{border-color:#c7a45a;background:#fffaf1}
.exam-section-tab.active{background:linear-gradient(120deg,#4b0712,#81162b);color:#fff4d9;border-color:#d8b15c;box-shadow:0 4px 12px #4b07121c}
.exam-section-tab[hidden]{display:none!important}
.exam-section-letter{width:32px;height:32px;border-radius:9px;display:grid;place-items:center;background:#f4e7ce;color:#4b0712;font-weight:900}
.exam-section-tab.active .exam-section-letter{background:#f2d58f;color:#4b0712}
.exam-section-name{display:block;font-size:13px;font-weight:850}
.exam-section-detail{display:block;font-size:10px;opacity:.75;margin-top:3px}
.exam-section-count{margin-left:auto;font-size:11px;font-weight:850;white-space:nowrap}
.exam-display-controls{display:flex;align-items:center;justify-content:flex-end;gap:7px;white-space:nowrap}
.exam-display-controls span{font-size:11px;color:#6b555b;font-weight:700;margin-right:3px}
.exam-display-controls button{min-width:38px;min-height:38px;border:1px solid #dfd2c2;border-radius:9px;background:#fff;color:#57101c;font-weight:850;cursor:pointer}
.exam-display-controls button[aria-pressed=true]{background:#4b0712;color:#fff2d3;border-color:#d8b15c}
.exam-stage{max-width:1600px;margin:0 auto;padding:18px clamp(18px,3vw,42px) 22px;display:grid;grid-template-columns:minmax(0,1fr) 322px;gap:18px;align-items:start}
.exam-question-area{min-width:0}
.exam-question-card{min-height:560px;background:#fff;border:1px solid #e2d9cf;border-radius:15px;box-shadow:0 6px 22px #2410140b;display:flex;flex-direction:column;overflow:hidden}
.exam-question-head{padding:20px 24px 17px;border-bottom:1px solid #eee7df;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.exam-question-heading{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.exam-question-number{display:inline-flex;align-items:center;gap:8px;color:#4b0712;background:#f6ecda;border:1px solid #e7d2a3;border-radius:8px;padding:7px 11px;font-size:12px;font-weight:900}
.exam-question-subject{color:#766168;font-size:11px;font-weight:750;letter-spacing:.05em;text-transform:uppercase}
.exam-save-state{font-size:11px;color:#66515a;font-weight:750;display:flex;align-items:center;gap:7px}
.exam-save-dot{width:8px;height:8px;border-radius:50%;background:#27945d;box-shadow:0 0 0 3px #27945d1d}
.exam-question-content{padding:28px clamp(20px,3.2vw,42px) 24px;flex:1}
.exam-question-content h2{font-size:clamp(19px,2vw,25px);line-height:1.55;font-weight:650;color:#211015;margin:0 0 26px;white-space:pre-wrap;overflow-wrap:anywhere}
.exam-options{display:grid;grid-template-columns:1fr;gap:0;max-width:980px}
.exam-options .cbt-option{margin-top:0;margin-bottom:12px;padding:15px 17px;border-radius:12px;font-size:15px}
.exam-bottom-actions{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:15px 22px;background:#fcfaf7;border-top:1px solid #eee6dd}
.exam-action-group{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.exam-action-btn{min-height:43px;padding:9px 15px;border-radius:10px;border:1px solid #d8c8b3;background:#fff;color:#4b1420;font-weight:800;font-size:12px;cursor:pointer}
.exam-action-btn:hover{border-color:#b68c39;background:#fffaf0}
.exam-action-btn:disabled{opacity:.45;cursor:not-allowed}
.exam-action-btn.primary{background:linear-gradient(110deg,#4b0712,#86172b);color:#fff5df;border-color:#d8b15c}
.exam-action-btn.review{background:#fff8e9;color:#5b3b09;border-color:#d8b15c}
.exam-sidebar{min-width:0;background:#fff;border:1px solid #e2d9cf;border-radius:15px;box-shadow:0 6px 22px #2410140b;position:sticky;top:14px;overflow:hidden}
.exam-sidebar-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:17px 17px 13px;border-bottom:1px solid #eee7df}
.exam-sidebar-head h2{font-size:15px;color:#3e1019;margin:0;font-weight:900}
.exam-sidebar-head button{border:0;background:transparent;color:#7a5a3b;font-size:11px;font-weight:850;cursor:pointer;padding:6px}
.exam-palette-info{font-size:11px;color:#765f65;padding:12px 17px 0;font-weight:700}
.cbt-palette{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;padding:13px 17px 18px;max-height:340px;overflow:auto;overscroll-behavior:contain}
.cbt-palette button{min-height:42px;border:1px solid #ddd5cc;border-radius:9px;background:#f0eeea;color:#4a4240;font-weight:850;font-size:12px;cursor:pointer;position:relative;transition:transform .12s,border-color .12s}
.cbt-palette button:hover{transform:translateY(-1px);border-color:#a98a56}
.cbt-palette button.not-visited{background:#efede9;border-color:#d9d4cd;color:#4a4240}
.cbt-palette button.skipped{background:#c8323c;border-color:#b12530;color:#fff}
.cbt-palette button.answered{background:#247a4b;border-color:#1b633d;color:#fff}
.cbt-palette button.marked{background:#7352a1;border-color:#64448e;color:#fff}
.cbt-palette button.answered-marked{background:#247a4b;border-color:#7352a1;color:#fff;box-shadow:inset 0 -4px #d8b15c}
.cbt-palette button.answered-marked:after{content:"★";position:absolute;right:3px;top:1px;color:#ffe6a5;font-size:9px}
.cbt-palette button.current{outline:3px solid #d5ab52;outline-offset:2px;z-index:1}
.exam-legend{display:grid;grid-template-columns:1fr 1fr;gap:10px 9px;padding:14px 17px;border-top:1px solid #eee7df;border-bottom:1px solid #eee7df}
.exam-legend-item{display:flex;align-items:center;gap:7px;color:#58474c;font-size:10px;font-weight:700;line-height:1.3}
.exam-legend-swatch{width:13px;height:13px;flex:0 0 13px;border-radius:4px;border:1px solid #00000013}
.exam-legend-swatch.not-visited{background:#efede9}
.exam-legend-swatch.skipped{background:#c8323c}
.exam-legend-swatch.answered{background:#247a4b}
.exam-legend-swatch.marked{background:#7352a1}
.exam-legend-swatch.answered-marked{background:#247a4b;border:2px solid #d8b15c}
.exam-stat-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:14px 17px}
.exam-stat{background:#fbf8f2;border:1px solid #eee4d6;border-radius:9px;padding:9px 10px}
.exam-stat strong{display:block;font-size:20px;font-weight:900;color:#4b0712;font-variant-numeric:tabular-nums}
.exam-stat span{display:block;color:#766168;font-size:10px;font-weight:700;margin-top:2px}
.exam-submit-area{padding:0 17px 16px}
.exam-submit-btn{width:100%;min-height:46px;background:linear-gradient(110deg,#4b0712,#85162a);color:#fff5df;border:1px solid #d8b15c;border-radius:11px;font-size:13px;font-weight:900;cursor:pointer;box-shadow:0 5px 14px #4b07121c}
.exam-submit-btn:hover{filter:brightness(1.08)}
.exam-integrity-note{font-size:10px;line-height:1.5;color:#8a777c;margin:10px 17px 16px}
.exam-bottomline{display:flex;align-items:center;justify-content:space-between;gap:12px;max-width:1600px;margin:0 auto;padding:0 clamp(18px,3vw,42px) 20px;color:#8a777c;font-size:10px}
.exam-bottomline strong{color:#287b4c}
.palette-collapsed{grid-template-columns:minmax(0,1fr) 64px}
.palette-collapsed .exam-sidebar-content{display:none}
.palette-collapsed .exam-sidebar{min-height:64px}
.palette-collapsed .exam-sidebar-head{justify-content:center;padding:12px 7px}
.palette-collapsed .exam-sidebar-head h2{display:none}
.palette-collapsed #paletteToggle{font-size:0}
.palette-collapsed #paletteToggle:after{content:"‹";font-size:22px}
.cbt-high-contrast .exam-question-card,.cbt-high-contrast .exam-sidebar{border:2px solid #321016;box-shadow:none}
.cbt-high-contrast .exam-question-content h2,.cbt-high-contrast .cbt-option{color:#13080b!important}
.exam-modal{position:fixed;inset:0;z-index:1000;display:none;align-items:center;justify-content:center;padding:20px}
.exam-modal.open{display:flex}
.exam-modal-backdrop{position:absolute;inset:0;background:#1a080dcc;backdrop-filter:blur(4px)}
.exam-modal-card{position:relative;width:min(560px,100%);max-height:min(85vh,760px);overflow:auto;background:#fff;border:1px solid #d7b66e;border-radius:18px;box-shadow:0 24px 80px #16050c66;padding:24px}
.exam-modal-card h2{font-size:21px;color:#4b0712;margin:0 0 5px}
.exam-modal-card>p{font-size:12px;color:#77636a;margin:0 0 17px}
.exam-review-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:9px;margin:16px 0}
.exam-review-stat{background:#fbf7ef;border:1px solid #e9dfd2;border-radius:10px;padding:12px;text-align:center}
.exam-review-stat strong{display:block;font-size:22px;color:#4b0712}
.exam-review-stat span{font-size:10px;color:#77636a;font-weight:750}
.exam-review-subjects{display:grid;gap:8px;margin:12px 0 18px}
.exam-review-subject{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border:1px solid #eee4d8;border-radius:9px;font-size:12px}
.exam-modal-actions{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap;margin-top:18px}
.exam-modal-actions button{min-height:42px;border-radius:10px;padding:9px 15px;font-weight:850;cursor:pointer}
.exam-modal-actions .cancel{background:#fff;border:1px solid #d6c7b7;color:#4b1420}
.exam-modal-actions .confirm{background:#4b0712;border:1px solid #d8b15c;color:#fff3d7}
.cbt-page button:focus-visible,.cbt-exam-screen button:focus-visible,.cbt-exam-screen a:focus-visible{outline:3px solid #b78321!important;outline-offset:3px!important}
@media(max-width:1050px){
 .exam-topbar{grid-template-columns:auto minmax(0,1fr) auto;gap:14px}
 .exam-candidate{display:none}
 .exam-timer{min-width:190px}
 .exam-stage{grid-template-columns:minmax(0,1fr) 290px}
 .exam-section-tab{min-width:150px}
}
@media(max-width:760px){
 .cbt-grid{grid-template-columns:1fr}
 .exam-topbar{grid-template-columns:auto minmax(0,1fr);gap:10px;padding:12px 14px}
 .exam-brand-text{font-size:12px}
 .exam-title-block{border:0;padding-left:0}
 .exam-title-block h1{font-size:15px}
 .exam-title-meta{font-size:10px}
 .exam-timer{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;text-align:left;min-width:0;padding:8px 12px}
 .exam-timer span{margin:0}
 .exam-timer strong{font-size:17px}
 .exam-toolbar{display:block;padding:10px 12px}
 .exam-section-tabs{overflow:auto;padding:2px 1px 8px}
 .exam-section-tab{min-width:146px;padding:9px 10px}
 .exam-display-controls{justify-content:flex-end;padding:2px 0}
 .exam-stage{grid-template-columns:1fr;padding:12px;gap:12px}
 .exam-question-card{min-height:0}
 .exam-question-head{padding:15px}
 .exam-question-content{padding:20px 16px}
 .exam-question-content h2{font-size:19px}
 .exam-options .cbt-option{font-size:14px;padding:13px}
 .exam-bottom-actions{padding:12px;align-items:stretch}
 .exam-action-group{width:100%;display:grid;grid-template-columns:1fr 1fr}
 .exam-action-group:last-child{grid-template-columns:1fr 1fr}
 .exam-action-btn{padding:9px 8px;font-size:11px}
 .exam-sidebar{position:static}
 .cbt-palette{grid-template-columns:repeat(6,minmax(0,1fr));max-height:240px;padding:12px}
 .exam-legend{grid-template-columns:repeat(2,minmax(0,1fr));padding:12px}
 .exam-bottomline{padding:0 12px 14px}
 .palette-collapsed{grid-template-columns:1fr}
 .palette-collapsed .exam-sidebar{min-height:0}
 .palette-collapsed .exam-sidebar-head{justify-content:space-between}
 .palette-collapsed .exam-sidebar-head h2{display:block}
 .palette-collapsed .exam-sidebar-content{display:none}
 .palette-collapsed #paletteToggle{font-size:11px}
 .palette-collapsed #paletteToggle:after{content:""}
}
@media(max-width:420px){
 .exam-section-tab{min-width:132px}
 .exam-section-name{font-size:12px}
 .exam-section-detail{font-size:9px}
 .cbt-palette{grid-template-columns:repeat(5,minmax(0,1fr))}
 .exam-review-stats{grid-template-columns:1fr 1fr}
 .exam-review-stats .exam-review-stat:last-child{grid-column:1/-1}
}

/* Exam security gate, warning and navigation confirmation */
.exam-security-gate{position:fixed;inset:0;z-index:1200;display:none;align-items:center;justify-content:center;padding:20px}
.exam-security-gate.open{display:flex}
.exam-security-backdrop{position:absolute;inset:0;background:#17070beF;backdrop-filter:blur(8px)}
.exam-security-card{position:relative;width:min(620px,100%);max-height:min(88vh,820px);overflow:auto;background:#fff;border:1px solid #d8b15c;border-radius:20px;padding:clamp(22px,4vw,34px);box-shadow:0 28px 90px #09030699}
.exam-security-brand{display:flex;align-items:center;gap:9px;color:#4b0712;font-size:11px;letter-spacing:.15em;font-weight:900;text-transform:uppercase}
.exam-security-mark{width:36px;height:36px;border-radius:10px;background:#4b0712;color:#ffe6a5;display:grid;place-items:center;font-weight:900;letter-spacing:0}
.exam-security-card h2{color:#3f0a14;font-size:clamp(22px,3vw,28px);margin:18px 0 8px}
.exam-security-card>p{color:#6f5a60;font-size:13px;line-height:1.65;margin:0 0 17px}
.exam-security-rules{display:grid;gap:10px;margin:18px 0;padding:15px;background:#fbf7ef;border:1px solid #eee1ca;border-radius:12px}
.exam-security-rule{display:flex;align-items:flex-start;gap:10px;color:#4b3a40;font-size:12px;line-height:1.55}
.exam-security-rule b{color:#4b0712}
.exam-security-number{width:23px;height:23px;flex:0 0 23px;border-radius:50%;background:#f0dfb9;color:#4b0712;display:grid;place-items:center;font-weight:900;font-size:11px}
.exam-security-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:20px}
.exam-security-actions button{min-height:44px;border-radius:11px;padding:10px 16px;font-size:12px;font-weight:900;cursor:pointer}
.exam-security-actions .secondary{background:#fff;border:1px solid #d7c7b2;color:#4b1420}
.exam-security-actions .primary{background:linear-gradient(110deg,#4b0712,#85162a);color:#fff5df;border:1px solid #d8b15c}
.exam-security-message{min-height:18px;color:#9a2530;font-size:11px;font-weight:750;margin-top:9px}
.exam-warning-count{display:inline-flex;align-items:center;gap:7px;padding:7px 10px;border-radius:999px;background:#fff2d9;border:1px solid #e3c37d;color:#674408;font-size:11px;font-weight:900}
.exam-warning-count strong{font-size:14px}
#fullscreenGate{display:none}
#fullscreenGate.open{display:flex}
#integrityWarning,#backConfirmModal{display:none}
#integrityWarning.open,#backConfirmModal.open{display:flex}

/* NEET Society CBT 2.0 — exam-first visual refresh */
.cbt-exam-screen{background:#f6f4f0!important;color:#211318!important}
.exam-topbar{min-height:70px!important;grid-template-columns:auto minmax(160px,1fr) auto auto!important;gap:18px!important;padding:10px clamp(16px,2.6vw,34px)!important;background:#3d0711!important;border-bottom:2px solid #d9b65e!important;box-shadow:0 3px 12px #26040b1a!important}
.exam-brand-mark{width:38px!important;height:38px!important;border-radius:10px!important;background:#ffffff12!important}
.exam-brand-text{font-size:13px!important}
.exam-title-block{padding-left:18px!important}
.exam-kicker{font-size:9px!important;letter-spacing:.13em!important}
.exam-title-block h1{font-size:18px!important}
.exam-title-meta{font-size:10px!important;color:#eadcc9!important}
.exam-timer{min-width:174px!important;padding:7px 12px!important;border-radius:9px!important;background:#24050a!important}
.exam-timer strong{font-size:19px!important}
.exam-toolbar{padding:10px clamp(16px,2.6vw,34px)!important;gap:12px!important;background:#fff!important}
.exam-section-tabs{gap:7px!important}
.exam-section-tab{min-width:148px!important;padding:8px 11px!important;border-radius:9px!important;box-shadow:none!important}
.exam-section-letter{width:29px!important;height:29px!important;border-radius:8px!important}
.exam-section-name{font-size:12px!important}
.exam-section-detail{font-size:9px!important}
.exam-display-controls button{min-width:34px!important;min-height:34px!important;border-radius:8px!important}
.exam-stage{max-width:1500px!important;grid-template-columns:minmax(0,1fr) 286px!important;gap:14px!important;padding:15px clamp(16px,2.6vw,34px) 16px!important}
.exam-question-card,.exam-sidebar{border:1px solid #e5dfd7!important;border-radius:12px!important;box-shadow:0 2px 10px #2b11100a!important}
.exam-question-card{min-height:520px!important}
.exam-question-head{padding:15px 20px!important;background:#fff!important}
.exam-question-number{background:#f7f0e2!important;border-color:#ead9b7!important;padding:6px 10px!important;font-size:11px!important}
.exam-question-subject{font-size:10px!important}
.exam-save-state{font-size:10px!important;color:#43634f!important}
.exam-question-content{padding:25px clamp(18px,2.7vw,34px) 20px!important}
.exam-question-content h2{font-size:clamp(18px,1.65vw,22px)!important;line-height:1.65!important;font-weight:600!important;color:#201419!important;margin-bottom:22px!important}
.exam-options{max-width:900px!important}
.exam-options .cbt-option{min-height:50px!important;margin-bottom:9px!important;padding:12px 15px!important;border:1px solid #e4dfd8!important;border-radius:10px!important;background:#fff!important;color:#26171b!important;font-size:14px!important}
.exam-options .cbt-option:hover{border-color:#b9954e!important;background:#fffcf5!important}
.exam-options .cbt-option.selected{border:1.5px solid #79172a!important;background:#fff6f3!important;box-shadow:inset 3px 0 #79172a!important}
.exam-options .cbt-letter{width:27px!important;height:27px!important;flex-basis:27px!important;background:#f1e8d7!important;color:#5b1220!important}
.exam-options .cbt-option.selected .cbt-letter{background:#681122!important;color:#fff!important}
.exam-bottom-actions{padding:12px 18px!important;background:#fbfaf8!important}
.exam-action-btn{min-height:39px!important;padding:8px 13px!important;border-radius:8px!important;font-size:11px!important}
.exam-action-btn.primary,.exam-submit-btn{background:#650f20!important;border-color:#c9a451!important;color:#fff!important}
.exam-sidebar{position:sticky!important;top:10px!important}
.exam-sidebar-head{padding:13px 14px 10px!important}
.exam-sidebar-head h2{font-size:13px!important}
.exam-sidebar-head button{font-size:10px!important}
.exam-palette-info{padding:10px 14px 0!important;font-size:10px!important}
.cbt-palette{grid-template-columns:repeat(5,minmax(0,1fr))!important;gap:7px!important;padding:11px 14px 14px!important;max-height:285px!important}
.cbt-palette button{min-height:35px!important;border-radius:7px!important;font-size:11px!important}
.exam-legend{gap:8px!important;padding:11px 14px!important}
.exam-legend-item{font-size:9px!important}
.exam-legend-swatch{width:11px!important;height:11px!important;flex-basis:11px!important}
.exam-stat-grid{gap:7px!important;padding:11px 14px!important}
.exam-stat{padding:7px 9px!important;border-radius:8px!important}
.exam-stat strong{font-size:17px!important}
.exam-stat span{font-size:9px!important}
.exam-submit-area{padding:0 14px 13px!important}
.exam-submit-btn{min-height:42px!important;border-radius:8px!important;font-size:11px!important}
.exam-integrity-note{margin:8px 14px 13px!important;font-size:9px!important}
.exam-bottomline{padding:0 clamp(16px,2.6vw,34px) 14px!important}
.cbt-exam-screen button:focus-visible{outline:3px solid #b4862e!important;outline-offset:3px!important}
@media(max-width:1050px){
 .exam-topbar{grid-template-columns:auto minmax(0,1fr) auto!important;gap:12px!important}
 .exam-candidate{display:none!important}
 .exam-stage{grid-template-columns:minmax(0,1fr) 260px!important}
 .exam-section-tab{min-width:130px!important}
}
@media(max-width:760px){
 .exam-topbar{grid-template-columns:minmax(0,1fr) auto!important;padding:10px 12px!important;gap:10px!important}
 .exam-brand{gap:7px!important}
 .exam-brand-mark{width:33px!important;height:33px!important}
 .exam-brand-text{font-size:11px!important}
 .exam-brand-text span{font-size:8px!important}
 .exam-title-block{display:none!important}
 .exam-timer{min-width:132px!important;padding:6px 9px!important}
 .exam-timer span{font-size:8px!important}
 .exam-timer strong{font-size:15px!important}
 .exam-toolbar{display:block!important;padding:9px 12px!important}
 .exam-section-tabs{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:6px!important}
 .exam-section-tab{min-width:0!important;padding:7px 6px!important;gap:6px!important}
 .exam-section-letter{width:25px!important;height:25px!important;font-size:11px!important}
 .exam-section-name{font-size:10px!important}
 .exam-section-detail{display:none!important}
 .exam-section-count{font-size:9px!important}
 .exam-display-controls{justify-content:flex-end!important;margin-top:8px!important}
 .exam-display-controls span{font-size:10px!important}
 .exam-stage{display:flex!important;flex-direction:column!important;padding:10px 10px 14px!important;gap:10px!important}
 .exam-question-area{width:100%!important}
 .exam-question-card{min-height:0!important}
 .exam-question-head{padding:11px 12px!important}
 .exam-question-content{padding:18px 14px!important}
 .exam-question-content h2{font-size:18px!important;line-height:1.55!important}
 .exam-options .cbt-option{font-size:13px!important;padding:11px!important}
 .exam-bottom-actions{padding:10px!important;align-items:stretch!important}
 .exam-bottom-actions .exam-action-group{width:100%!important;justify-content:space-between!important}
 .exam-action-btn{flex:1!important;padding:8px 7px!important;font-size:10px!important}
 .exam-sidebar{position:static!important;width:100%!important}
 .cbt-palette{grid-template-columns:repeat(8,minmax(0,1fr))!important;max-height:220px!important}
 .cbt-palette button{min-height:34px!important}
 .exam-legend{grid-template-columns:repeat(2,minmax(0,1fr))!important}
 .exam-bottomline{padding:0 12px 12px!important;font-size:9px!important}
}
@media(max-width:390px){
 .exam-section-tab{gap:4px!important}
 .exam-section-name{font-size:9px!important}
 .cbt-palette{grid-template-columns:repeat(6,minmax(0,1fr))!important}
}


/* Reference-inspired NEET Society exam layout: left navigator, clean question canvas. */
.cbt-exam-screen{background:#f5f2ed!important;color:#241317!important}
.exam-topbar{min-height:74px!important;grid-template-columns:auto minmax(160px,1fr) auto auto!important;padding:10px clamp(16px,2.8vw,38px)!important;background:linear-gradient(105deg,#30050d 0%,#650d20 58%,#3c0711 100%)!important;border-bottom:2px solid #d9b65f!important}
.exam-brand-mark{background:linear-gradient(145deg,#f2d58e,#c18c35)!important;color:#4b0712!important;border:1px solid #ffe8ac!important;box-shadow:0 5px 16px #d8b15c35!important}
.exam-title-block h1{font-size:clamp(16px,1.55vw,20px)!important}
.exam-timer{background:#26050b!important;border-color:#e0bf72!important;min-width:190px!important;text-align:center!important}
.exam-timer strong{letter-spacing:.08em!important}
.exam-toolbar{min-height:48px!important;justify-content:flex-end!important;padding:7px clamp(16px,2.8vw,38px)!important;background:#fffdf9!important;border-bottom:1px solid #e8dfd3!important}
.exam-display-controls button{min-width:38px!important;min-height:34px!important}
.exam-stage{max-width:1680px!important;grid-template-columns:minmax(260px,300px) minmax(0,1fr)!important;gap:16px!important;padding:16px clamp(16px,2.8vw,38px) 18px!important}
.exam-sidebar{grid-column:1!important;grid-row:1!important;position:sticky!important;top:12px!important;border-radius:13px!important;border-color:#e6dac7!important;box-shadow:0 8px 24px #3010180b!important}
.exam-sidebar-head{background:linear-gradient(120deg,#fffaf0,#f7efdf)!important;padding:15px 15px 12px!important}
.exam-sidebar-head h2{font-size:14px!important;color:#4b0712!important}
.exam-sidebar-content{padding-bottom:4px!important}
.exam-section-tabs{display:grid!important;grid-template-columns:1fr!important;gap:6px!important;padding:12px 12px 8px!important}
.exam-section-tab{width:100%!important;min-width:0!important;min-height:52px!important;padding:8px 10px!important;border-radius:9px!important;background:#fff!important;border:1px solid #e9dfd2!important;color:#4b0712!important}
.exam-section-tab.active{background:linear-gradient(110deg,#4b0712,#78152a)!important;color:#fff5df!important;border-color:#d8b15e!important;box-shadow:0 4px 12px #4b07121c!important}
.exam-section-letter{width:30px!important;height:30px!important;border-radius:8px!important;background:#f1e2bf!important;color:#4b0712!important}
.exam-section-tab.active .exam-section-letter{background:#f3d88f!important}
.exam-section-count{font-variant-numeric:tabular-nums!important}
.exam-palette-info{padding:10px 14px 0!important;font-size:10px!important;color:#79656a!important}
.cbt-palette{grid-template-columns:repeat(5,minmax(0,1fr))!important;gap:7px!important;padding:10px 13px 14px!important;max-height:300px!important}
.cbt-palette button{min-height:37px!important;border-radius:8px!important;font-size:11px!important}
.exam-legend{padding:12px 13px!important;gap:9px 7px!important}
.exam-legend-item{font-size:9px!important}
.exam-stat-grid{padding:12px 13px!important}
.exam-submit-area{padding:0 13px 14px!important}
.exam-submit-btn{background:linear-gradient(110deg,#4b0712,#84172b)!important;border-color:#d8b15c!important}
.exam-integrity-note{margin:8px 13px 14px!important}
.exam-question-area{grid-column:2!important;grid-row:1!important;min-width:0!important}
.exam-question-card{min-height:min(690px,calc(100vh - 190px))!important;border-radius:13px!important;border-color:#e5ddd3!important;box-shadow:0 8px 26px #3010180b!important}
.exam-question-head{padding:17px 22px!important;background:#fffdfb!important}
.exam-question-number{background:#f5ead2!important;color:#4b0712!important;border-color:#e6d2a5!important}
.exam-question-content{padding:clamp(24px,3.2vw,42px)!important}
.exam-question-content h2{font-size:clamp(19px,1.8vw,24px)!important;line-height:1.62!important;color:#241317!important;font-weight:650!important}
.exam-options{max-width:none!important;gap:9px!important}
.exam-options .cbt-option{display:flex!important;align-items:center!important;min-height:58px!important;margin:0!important;padding:13px 16px!important;border:1px solid #e4ddd4!important;border-radius:9px!important;background:#fff!important;color:#27171a!important;box-shadow:0 2px 6px #26101408!important}
.exam-options .cbt-option:hover{border-color:#c7a14d!important;background:#fffaf0!important}
.exam-options .cbt-option.selected{border:2px solid #7b1428!important;background:#fff5e8!important;box-shadow:inset 4px 0 #7b1428!important}
.exam-options .cbt-letter{width:29px!important;height:29px!important;flex-basis:29px!important;background:#4b0712!important;color:#ffe6a5!important;border-radius:7px!important}
.exam-bottom-actions{padding:14px 20px!important;background:#fffdf9!important}
.exam-action-btn{min-height:42px!important;border-radius:9px!important}
.exam-action-btn.primary{background:linear-gradient(110deg,#4b0712,#84172b)!important;border-color:#d8b15c!important}
.exam-bottomline{max-width:1680px!important;padding:0 clamp(16px,2.8vw,38px) 16px!important}
.palette-collapsed{grid-template-columns:64px minmax(0,1fr)!important}
.palette-collapsed .exam-sidebar{grid-column:1!important}
.palette-collapsed .exam-question-area{grid-column:2!important}
@media(max-width:1050px){
 .exam-stage{grid-template-columns:250px minmax(0,1fr)!important}
 .exam-topbar{grid-template-columns:auto minmax(0,1fr) auto!important}
 .exam-candidate{display:none!important}
 .cbt-palette{grid-template-columns:repeat(5,minmax(0,1fr))!important}
}
@media(max-width:760px){
 .exam-toolbar{padding:7px 12px!important}
 .exam-stage{grid-template-columns:minmax(0,1fr)!important;padding:10px!important;gap:10px!important}
 .exam-question-area{grid-column:1!important;grid-row:1!important}
 .exam-sidebar{grid-column:1!important;grid-row:2!important;position:static!important}
 .exam-sidebar-content{display:block!important}
 .exam-section-tabs{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:5px!important;padding:10px 9px 6px!important}
 .exam-section-tab{min-height:58px!important;display:grid!important;grid-template-columns:27px minmax(0,1fr)!important;gap:5px!important;padding:7px!important}
 .exam-section-tab .exam-section-letter{grid-row:1/3;width:26px!important;height:26px!important}
 .exam-section-name{font-size:10px!important}
 .exam-section-detail{font-size:8px!important}
 .exam-section-count{grid-column:2!important;margin:0!important;font-size:9px!important}
 .cbt-palette{grid-template-columns:repeat(8,minmax(0,1fr))!important;max-height:220px!important}
 .exam-question-card{min-height:0!important}
 .exam-question-content{padding:20px 15px!important}
 .exam-question-content h2{font-size:18px!important}
 .exam-bottom-actions{gap:8px!important}
 .exam-bottomline{padding:0 12px 12px!important}
 .palette-collapsed{grid-template-columns:1fr!important}
 .palette-collapsed .exam-question-area,.palette-collapsed .exam-sidebar{grid-column:1!important}
}
@media(max-width:420px){
 .exam-topbar{grid-template-columns:auto minmax(0,1fr)!important}
 .exam-timer{grid-column:1/-1!important}
 .exam-brand-text{font-size:11px!important}
 .exam-section-tabs{grid-template-columns:1fr!important}
 .exam-section-tab{display:flex!important;min-height:45px!important}
 .exam-section-tab .exam-section-letter{width:27px!important;height:27px!important}
 .exam-section-count{margin-left:auto!important}
 .cbt-palette{grid-template-columns:repeat(6,minmax(0,1fr))!important}
}

</style>
<main class="page cbt-page<?= $isExamRunning ? " cbt-exam-host" : "" ?>" style="padding-top:20px"><div class="wrap<?= $isExamRunning ? " cbt-exam-wrap" : "" ?>">
<?php if (!$attempt): ?>
  <section class="cbt-hero">
    <div class="eyebrow" style="color:#f4c9a0">NEET SOCIETY · CBT 2.0</div>
    <h1 style="font-size:clamp(28px,5vw,42px);margin:8px 0">Practice with purpose. Test under pressure.</h1>
    <p style="color:#d7d9e5;max-width:650px;margin:0">A question-by-question test experience with server-saved answers, shuffled options, review marking and reliable result records.</p>
  </section>
  <div class="cbt-grid">
    <section class="cbt-card">
      <span class="pill pill-green">PRACTICE MODE</span>
      <h3>Daily 10-question practice</h3>
      <p class="muted">Choose a subject or mix the question bank. No exam timer. Submit when ready and review explanations immediately.</p>
      <form method="post" action="<?= e(url('portal/cbt-api.php')) ?>" id="practiceStart">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="start_practice">
        <label class="tiny muted">Subject</label>
        <select class="field" name="subject_id"><option value="0">All subjects · mixed</option>
          <?php foreach ($subjects as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-block mt-m" type="submit">Start daily practice →</button>
      </form>
    </section>
    <section class="cbt-card">
      <span class="pill pill-red">STRICT EXAM MODE</span>
      <h3>Timed NEET examinations</h3>
      <p class="muted">Server-controlled deadline, fixed attempt question set, one active attempt per exam, auto-submit on expiry and delayed answer-key disclosure.</p>
      <div class="tiny muted">Choose an examination below to begin.</div>
    </section>
  </div>
  <div class="between mt-l"><div><div class="eyebrow">EXAM SCHEDULE</div><h2>Available examinations</h2></div><span class="pill pill-grey"><?= count($exams) ?> active</span></div>
  <?php if (!$exams): ?><div class="empty mt-m">No timed examinations have been published yet. Your teacher can publish one from Admin → CBT Exams.</div><?php else: ?>
    <div class="list-tight mt-m">
    <?php foreach ($exams as $ex):
      $used = (int) q_val("SELECT COUNT(*) FROM cbt_attempts WHERE user_id = ? AND exam_id = ? AND status = 'submitted'", [(int) $U['id'], (int) $ex['id']], 0);
      $left = max(0, (int) $ex['max_attempts'] - $used); ?>
      <article class="cbt-card cbt-exam">
        <div><span class="eyebrow"><?= e($ex['subject_name']) ?> · TIMED CBT</span><h3><?= e($ex['title']) ?></h3>
          <div class="cbt-meta"><span><?= (int) $ex['question_count'] ?> questions</span><span>·</span><span><?= (int) round($ex['duration_secs']/60) ?> min</span><span>·</span><span>+<?= (int) $ex['marks_correct'] ?> / <?= (int) $ex['marks_wrong'] ?></span><span>·</span><span><?= $left ?> attempts left</span></div>
        </div>
        <?php if ($left > 0): ?><form method="post" action="<?= e(url('portal/cbt-api.php')) ?>" class="start-exam">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="start_exam"><input type="hidden" name="exam_id" value="<?= (int) $ex['id'] ?>">
          <button class="btn btn-primary" type="submit">Begin examination →</button>
        </form><?php else: ?><span class="pill pill-grey">ATTEMPTS USED</span><?php endif; ?>
      </article>
    <?php endforeach; ?></div>
  <?php endif; ?>
  <?php
  $history = q_all("SELECT a.*, e.title AS exam_title FROM cbt_attempts a LEFT JOIN cbt_exams e ON e.id = a.exam_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 8", [(int) $U['id']]);
  ?>
  <?php if ($history): ?>
    <div class="between mt-l"><div><div class="eyebrow">YOUR RECORD</div><h2>Recent CBT attempts</h2></div></div>
    <div class="list-tight mt-m">
      <?php foreach ($history as $h): ?>
        <a class="cbt-card cbt-exam" style="display:flex;text-decoration:none;color:inherit" href="<?= e(url('portal/cbt.php?attempt=' . (int) $h['id'])) ?>">
          <div><b><?= e($h['exam_title'] ?: 'Daily Practice') ?></b><div class="cbt-meta"><?= e(ucfirst($h['mode'])) ?> · <?= e($h['started_at']) ?> · <?= (int) $h['total'] ?> questions</div></div>
          <span class="pill <?= $h['status'] === 'submitted' ? 'pill-green' : 'pill-grey' ?>"><?= $h['status'] === 'submitted' ? ((int) $h['score'] . ' marks') : 'IN PROGRESS' ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php else: ?>
  <?php if ($attempt['status'] === 'submitted'): ?>
    <div class="between"><div><div class="eyebrow">CBT 2.0 · RESULT</div><h1><?= e($examTitle) ?></h1></div><a class="btn btn-ghost" href="<?= e(url('portal/cbt.php')) ?>">Back to CBT</a></div>
    <section class="cbt-result mt-m">
      <div class="eyebrow" style="color:#f4c9a0">EXAMINATION COMPLETED</div>
      <div class="score"><?= (int) $attempt['score'] ?> <span style="font-size:18px;color:#c7ccda">/ <?= (int) $attempt['max_score'] ?> marks</span></div>
      <p style="color:#d7d9e5">NEET marking: +4 correct · −1 incorrect · 0 unanswered</p>
      <div class="row gap-m mt-m" style="flex-wrap:wrap"><span><?= (int) $attempt['correct'] ?> correct</span><span><?= (int) $attempt['wrong'] ?> incorrect</span><span><?= (int) $attempt['skipped'] ?> unanswered</span></div>
    </section>
    <h2 class="mt-l">Answer review</h2><p class="muted">Correct options and explanations are shown only after submission.</p>
    <?php foreach ($questions as $i => $q): ?>
      <article class="cbt-review-row">
        <div class="between"><b>Question <?= $i+1 ?></b><span class="pill <?= $q['chosen'] === $q['correct_display'] ? 'pill-green' : ($q['chosen'] < 0 ? 'pill-grey' : 'pill-red') ?>"><?= $q['chosen'] === $q['correct_display'] ? 'Correct' : ($q['chosen'] < 0 ? 'Skipped' : 'Incorrect') ?></span></div>
        <p style="font-weight:650;margin:12px 0"><?= e($q['question']) ?></p>
        <?php foreach ($q['options'] as $oi => $opt): ?><div class="cbt-option <?= $oi === $q['correct_display'] ? 'correct' : ($oi === $q['chosen'] ? 'incorrect' : '') ?>"><span class="cbt-letter"><?= 'ABCD'[$oi] ?></span><span><?= e($opt) ?></span></div><?php endforeach; ?>
        <?php if ($q['explanation']): ?><p class="muted mt-m"><b>Explanation:</b> <?= e($q['explanation']) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="cbt-exam-screen">
      <header class="exam-topbar">
        <a class="exam-brand" id="examBrandLink" href="<?= e(url('portal/cbt.php')) ?>" aria-label="NEET Society CBT home">
          <span class="exam-brand-mark">NS</span>
          <span class="exam-brand-text">NEET SOCIETY<span>EXAM CONSOLE</span></span>
        </a>
        <div class="exam-title-block">
          <span class="exam-kicker">Computer-based practice · <?= strtoupper(e($attempt['mode'])) ?> MODE</span>
          <h1><?= e($examTitle) ?></h1>
          <div class="exam-title-meta">Attempt #<?= (int) $attemptId ?> · <?= count($questions) ?> questions · Answers save to your account</div>
        </div>
        <div class="exam-timer">
          <span><?= $attempt['deadline_at'] ? 'Time remaining' : (($attempt['mode'] ?? '') === 'exam' ? 'Exam status' : 'Practice session') ?></span>
          <strong id="cbtClock"><?= $attempt['deadline_at'] ? 'Loading timer…' : ((($attempt['mode'] ?? '') === 'exam') ? 'READY TO START' : 'UNTIMED PRACTICE') ?></strong>
        </div>
        <div class="exam-candidate">
          <span class="exam-candidate-avatar">S</span>
          <span><?= e($U['name'] ?? 'Student') ?></span>
        </div>
      </header>

      <div class="exam-toolbar">
        <div class="exam-display-controls" role="toolbar" aria-label="Question display controls">
          <span>Question display</span>
          <button type="button" id="fontDown" aria-label="Decrease question text size">A−</button>
          <button type="button" id="fontUp" aria-label="Increase question text size">A+</button>
          <button type="button" id="contrastBtn" aria-pressed="false">High contrast</button>
        </div>
      </div>

      <div class="exam-stage" id="examStage">
        <section class="exam-question-area" aria-label="Question panel">
          <article class="exam-question-card">
            <header class="exam-question-head">
              <div class="exam-question-heading">
                <span class="exam-question-number" id="qLabel">Question 1 / <?= count($questions) ?></span>
                <span class="exam-question-subject" id="qSubject">Physics · Section A</span>
              </div>
              <span class="exam-save-state" id="saveState"><i class="exam-save-dot"></i>All changes saved</span>
            </header>
            <div class="exam-question-content">
              <h2 id="questionText"></h2>
              <div class="exam-options" id="optionList"></div>
            </div>
            <footer class="exam-bottom-actions">
              <div class="exam-action-group">
                <button class="exam-action-btn" type="button" id="clearBtn">Clear Response</button>
                <button class="exam-action-btn review" type="button" id="markBtn">Mark for Review &amp; Next</button>
              </div>
              <div class="exam-action-group">
                <button class="exam-action-btn" type="button" id="prevBtn">← Previous</button>
                <button class="exam-action-btn primary" type="button" id="nextBtn">Save &amp; Next →</button>
              </div>
            </footer>
          </article>
        </section>

        <aside class="exam-sidebar" id="examSidebar" aria-label="Question palette and progress">
          <header class="exam-sidebar-head">
            <h2>Question Palette</h2>
            <button type="button" id="paletteToggle" aria-expanded="true">Collapse ‹</button>
          </header>
          <div class="exam-sidebar-content" id="examSidebarContent">
            <nav class="exam-section-tabs" aria-label="Subject sections">
              <button type="button" class="exam-section-tab active" data-section="A">
                <span class="exam-section-letter">A</span>
                <span><span class="exam-section-name">Physics</span><span class="exam-section-detail">Section A</span></span>
                <span class="exam-section-count" id="sectionCountA"></span>
              </button>
              <button type="button" class="exam-section-tab" data-section="B">
                <span class="exam-section-letter">B</span>
                <span><span class="exam-section-name">Chemistry</span><span class="exam-section-detail">Section B</span></span>
                <span class="exam-section-count" id="sectionCountB"></span>
              </button>
              <button type="button" class="exam-section-tab" data-section="C">
                <span class="exam-section-letter">C</span>
                <span><span class="exam-section-name">Biology</span><span class="exam-section-detail">Section C</span></span>
                <span class="exam-section-count" id="sectionCountC"></span>
              </button>
            </nav>
            <div class="exam-palette-info" id="paletteInfo">Physics · Questions in this section</div>
            <div class="cbt-palette" id="palette"></div>
            <div class="exam-legend" aria-label="Question status legend">
              <div class="exam-legend-item"><i class="exam-legend-swatch not-visited"></i>Not Visited</div>
              <div class="exam-legend-item"><i class="exam-legend-swatch skipped"></i>Not Answered</div>
              <div class="exam-legend-item"><i class="exam-legend-swatch answered"></i>Answered</div>
              <div class="exam-legend-item"><i class="exam-legend-swatch marked"></i>Marked for Review</div>
              <div class="exam-legend-item"><i class="exam-legend-swatch answered-marked"></i>Answered &amp; Marked</div>
            </div>
            <div class="exam-stat-grid">
              <div class="exam-stat"><strong id="attemptedCount">0</strong><span>Answered</span></div>
              <div class="exam-stat"><strong id="skippedCount">0</strong><span>Not answered</span></div>
              <div class="exam-stat"><strong id="notVisitedCount">0</strong><span>Not visited</span></div>
              <div class="exam-stat"><strong id="markedCount">0</strong><span>Marked for review</span></div>
            </div>
            <div class="exam-submit-area">
              <button class="exam-submit-btn" type="button" id="submitBtn">Review &amp; Submit Examination</button>
            </div>
            <p class="exam-integrity-note">Your answers are saved to your account. Changing tabs may be recorded as an integrity signal; it is not proof of cheating.</p>
          </div>
        </aside>
      </div>
      <div class="exam-bottomline">
        <span>Autosave status: <strong id="saveStateBottom">Connected</strong></span>
        <span>NEET Society · Independent practice platform</span>
      </div>
    </div>

    <?php if ($isStrictExam): ?>
    <div class="exam-security-gate open" id="fullscreenGate" aria-hidden="false">
      <div class="exam-security-backdrop"></div>
      <section class="exam-security-card" role="dialog" aria-modal="true" aria-labelledby="fullscreenGateTitle">
        <div class="exam-security-brand"><span class="exam-security-mark">NS</span> NEET Society · Secure Exam Mode</div>
        <h2 id="fullscreenGateTitle">Prepare your examination screen</h2>
        <p>Enter fullscreen before starting the countdown. Your answers are saved automatically, and the timer is controlled by the server.</p>
        <div class="exam-security-rules">
          <div class="exam-security-rule"><span class="exam-security-number">1</span><span><b>Stay on this exam page.</b> Switching tabs, minimising the browser or switching to another app may be recorded as an interruption.</span></div>
          <div class="exam-security-rule"><span class="exam-security-number">2</span><span><b>Warnings are given first.</b> The first three detected interruptions show a warning and let you return to the test.</span></div>
          <div class="exam-security-rule"><span class="exam-security-number">3</span><span><b>Fourth interruption submits the test.</b> On the fourth recorded interruption, the saved answers are submitted automatically.</span></div>
          <div class="exam-security-rule"><span class="exam-security-number">4</span><span><b>Accidental switches can count.</b> Browser and mobile operating-system behaviour can cause visibility changes for reasons other than cheating.</span></div>
        </div>
        <div class="exam-warning-count"><strong>3</strong> warnings allowed · 4th interruption submits</div>
        <div class="exam-security-message" id="fullscreenGateMessage" role="status"></div>
        <div class="exam-security-actions">
          <button class="secondary" type="button" id="continueWindowedBtn" hidden>Continue without fullscreen</button>
          <button class="primary" type="button" id="enterFullscreenBtn">Enter Fullscreen &amp; Start Exam</button>
        </div>
      </section>
    </div>

    <div class="exam-security-gate" id="integrityWarning" aria-hidden="true">
      <div class="exam-security-backdrop"></div>
      <section class="exam-security-card" role="dialog" aria-modal="true" aria-labelledby="integrityWarningTitle">
        <div class="exam-security-brand"><span class="exam-security-mark">!</span> Examination integrity notice</div>
        <h2 id="integrityWarningTitle">Please return to your examination</h2>
        <p id="integrityWarningText">The exam page became hidden or fullscreen was exited. This is recorded as an interruption, not as proof of cheating.</p>
        <div class="exam-warning-count"><strong id="integrityWarningCount">1 / 3</strong> warnings used</div>
        <p style="margin-top:14px">The fourth detected interruption automatically submits your saved answers. Your answer record is preserved.</p>
        <div class="exam-security-message" id="integrityWarningMessage" role="status"></div>
        <div class="exam-security-actions">
          <button class="secondary" type="button" id="continueWindowedAfterWarningBtn" hidden>Continue in windowed mode</button>
          <button class="primary" type="button" id="resumeFullscreenBtn">Return to Fullscreen &amp; Continue</button>
        </div>
      </section>
    </div>

    <div class="exam-security-gate" id="backConfirmModal" aria-hidden="true">
      <div class="exam-security-backdrop"></div>
      <section class="exam-security-card" role="dialog" aria-modal="true" aria-labelledby="backConfirmTitle">
        <div class="exam-security-brand"><span class="exam-security-mark">NS</span> Active examination</div>
        <h2 id="backConfirmTitle">You are about to leave this examination</h2>
        <p>Your latest confirmed answers are saved. Choose whether to stay in the test or submit it and finish.</p>
        <div class="exam-security-actions">
          <button class="secondary" type="button" id="stayInExamBtn">Continue Examination</button>
          <button class="primary" type="button" id="submitAndExitBtn">Submit &amp; Exit</button>
        </div>
      </section>
    </div>
    <?php endif; ?>

    <div class="exam-modal" id="submitModal" aria-hidden="true">
      <div class="exam-modal-backdrop" id="closeSubmitModal"></div>
      <section class="exam-modal-card" role="dialog" aria-modal="true" aria-labelledby="submitModalTitle">
        <h2 id="submitModalTitle">Review your examination</h2>
        <p>Check your progress before submitting. You cannot change answers after submission.</p>
        <div class="exam-review-stats">
          <div class="exam-review-stat"><strong id="reviewAnswered">0</strong><span>Answered</span></div>
          <div class="exam-review-stat"><strong id="reviewUnanswered">0</strong><span>Not answered</span></div>
          <div class="exam-review-stat"><strong id="reviewMarked">0</strong><span>Marked for review</span></div>
        </div>
        <div class="exam-review-subjects" id="reviewSubjects"></div>
        <div class="exam-modal-actions">
          <button class="cancel" type="button" id="cancelSubmit">Continue Exam</button>
          <button class="confirm" type="button" id="confirmSubmit">Submit Examination</button>
        </div>
      </section>
    </div>
    <script>
    (() => {
      const attemptId = <?= (int) $attemptId ?>;
      const csrf = <?= json_encode(csrf_token()) ?>;
      const strictExam = <?= $attempt['mode'] === 'exam' ? 'true' : 'false' ?>;
      const questions = <?= json_encode($questions, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
      let deadline = <?= $attempt['deadline_at'] ? json_encode(strtotime($attempt['deadline_at'])*1000) : 'null' ?>;
      const serverNow = <?= (int) round(microtime(true)*1000) ?>;
      let serverOffset = serverNow - Date.now();
      const sectionOrder = ['A','B','C'];
      const sectionNames = {A:'Physics',B:'Chemistry',C:'Biology'};
      let current = 0, busy = false, submitting = false, activeSection = 'A';
      let fontSize = 24, autoSubmitStarted = false, clockInterval = null;
      let examActivated = !strictExam, fullscreenModeActive = false, wasFullscreen = false;
      let startInProgress = false, allowNavigation = false, historyGuardArmed = false;
      let integrityStrikes = 0, lastShownStrike = 0, lastClientSignalAt = 0;
      let wasHidden = false, pendingIntegrityRequest = Promise.resolve();
      const examUrl = location.href;
      const $ = id => document.getElementById(id);

      const post = async (action, data={}, keepalive=false) => {
        const body = new URLSearchParams({csrf, action, attempt_id:String(attemptId), ...data});
        const response = await fetch(<?= json_encode(url('portal/cbt-api.php')) ?>,{
          method:'POST',credentials:'same-origin',keepalive,
          headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'},
          body
        });
        const raw = await response.text();
        let json;
        try { json = JSON.parse(raw); }
        catch (_) {
          const type = response.headers.get('content-type') || '';
          const detail = type.includes('text/html') || /^\s*</.test(raw)
            ? 'The server returned a web page instead of CBT data. Refresh the examination and try again.'
            : 'The CBT server returned an unreadable response.';
          throw new Error(detail+' (HTTP '+response.status+')');
        }
        if (!response.ok) {
          if (json.redirect) navigateToResult(json.redirect);
          throw new Error(json.message || json.error || 'The request could not be completed.');
        }
        return json;
      };

      function navigateToResult(url) {
        allowNavigation=true;
        location.href=url || <?= json_encode(url('portal/cbt.php?attempt='.(int)$attemptId)) ?>;
      }
      const answered = q => Number(q.chosen) >= 0;
      const sectionOf = q => {
        const name=(q.subject_name||'').toLowerCase();
        if(name.includes('phys')) return 'A';
        if(name.includes('chem')) return 'B';
        if(name.includes('bio') || name.includes('bot') || name.includes('zoo')) return 'C';
        return 'A';
      };
      const sectionIndexes = section => questions.map((q,i)=>sectionOf(q)===section?i:-1).filter(i=>i>=0);
      const stateOf = q => answered(q)
        ? (q.marked ? 'answered-marked' : 'answered')
        : (q.marked ? 'marked' : (q.visited ? 'skipped' : 'not-visited'));

      function countsFor(indices) {
        return {
          answered:indices.filter(i=>answered(questions[i])).length,
          unanswered:indices.filter(i=>!answered(questions[i])&&questions[i].visited&&!questions[i].marked).length,
          notVisited:indices.filter(i=>!questions[i].visited).length,
          marked:indices.filter(i=>questions[i].marked).length,
          answeredMarked:indices.filter(i=>answered(questions[i])&&questions[i].marked).length
        };
      }
      function counts() { return countsFor(questions.map((_,i)=>i)); }
      function setSaveState(message, connected=true) {
        const state=$('saveState');
        if(state) state.innerHTML='<i class="exam-save-dot" style="background:'+(connected?'#27945d':'#c8323c')+'"></i>'+message;
        const bottom=$('saveStateBottom');
        if(bottom) {
          bottom.textContent=connected?'Saved':'Needs attention';
          bottom.style.color=connected?'#287b4c':'#c8323c';
        }
      }

      function startClock() {
        if(!deadline || clockInterval) return;
        const tick=()=>{
          const serverTime=Date.now()+serverOffset;
          const left=Math.max(0,Math.floor((deadline-serverTime)/1000));
          $('cbtClock').textContent=String(Math.floor(left/3600)).padStart(2,'0')+' hr '+String(Math.floor((left%3600)/60)).padStart(2,'0')+' min '+String(left%60).padStart(2,'0')+' sec';
          if(left<=0&&!autoSubmitStarted) {
            autoSubmitStarted=true;
            submitExam(true);
          }
        };
        tick();
        clockInterval=setInterval(tick,1000);
      }

      function nextInFlow(direction) {
        const ids=sectionIndexes(activeSection);
        const position=ids.indexOf(current);
        if(direction>0 && position>=0 && position<ids.length-1) return ids[position+1];
        if(direction<0 && position>0) return ids[position-1];
        const sectionPosition=sectionOrder.indexOf(activeSection);
        for(let step=1;step<=sectionOrder.length;step++) {
          const targetPos=sectionPosition+(direction*step);
          if(targetPos<0||targetPos>=sectionOrder.length) break;
          const targetIds=sectionIndexes(sectionOrder[targetPos]);
          if(targetIds.length) return direction>0?targetIds[0]:targetIds[targetIds.length-1];
        }
        return -1;
      }

      function draw() {
        const q=questions[current];
        if(!q) return;
        $('qLabel').textContent='Question '+(current+1)+' / '+questions.length;
        $('qSubject').textContent=sectionNames[activeSection]+' · Section '+activeSection;
        $('questionText').textContent=q.question;
        $('questionText').style.fontSize=fontSize+'px';

        document.querySelectorAll('.exam-section-tab').forEach(button=>{
          const section=button.dataset.section,ids=sectionIndexes(section);
          button.hidden=ids.length===0;
          button.classList.toggle('active',section===activeSection);
          const count=$('sectionCount'+section);
          if(count) count.textContent=countsFor(ids).answered+'/'+ids.length;
        });

        $('optionList').innerHTML='';
        q.options.forEach((option,index)=>{
          const button=document.createElement('button');
          button.type='button';
          button.className='cbt-option'+(q.chosen===index?' selected':'');
          button.setAttribute('aria-pressed',q.chosen===index?'true':'false');
          button.setAttribute('aria-label','Option '+('ABCD'[index])+': '+option);
          const letter=document.createElement('span');
          letter.className='cbt-letter'; letter.textContent='ABCD'[index];
          const text=document.createElement('span'); text.textContent=option;
          button.appendChild(letter); button.appendChild(text);
          button.addEventListener('click',()=>choose(index));
          $('optionList').appendChild(button);
        });

        $('markBtn').textContent=q.marked?'Unmark Review & Next':'Mark for Review & Next';
        $('clearBtn').disabled=!answered(q);
        $('prevBtn').disabled=nextInFlow(-1)<0;
        $('nextBtn').textContent=nextInFlow(1)<0?'Review & Submit →':'Save & Next →';

        const all=counts();
        $('attemptedCount').textContent=all.answered;
        $('skippedCount').textContent=all.unanswered;
        $('notVisitedCount').textContent=all.notVisited;
        $('markedCount').textContent=all.marked;
        $('paletteInfo').textContent=sectionNames[activeSection]+' · '+sectionIndexes(activeSection).length+' questions · '+countsFor(sectionIndexes(activeSection)).answered+' answered';

        $('palette').innerHTML='';
        sectionIndexes(activeSection).forEach(index=>{
          const item=questions[index],state=stateOf(item);
          const button=document.createElement('button');
          button.type='button';
          button.textContent=String(index+1);
          button.className=state+(index===current?' current':'');
          const labels={
            'not-visited':'Not visited',
            skipped:'Not answered',
            answered:'Answered',
            marked:'Marked for review',
            'answered-marked':'Answered and marked for review'
          };
          button.title='Question '+(index+1)+' · '+labels[state];
          button.setAttribute('aria-label',button.title);
          if(index===current) button.setAttribute('aria-current','step');
          button.addEventListener('click',()=>openQuestion(index));
          $('palette').appendChild(button);
        });
      }

      async function openQuestion(index) {
        if(index<0||index>=questions.length||submitting) return;
        current=index; activeSection=sectionOf(questions[index]); draw();
        const q=questions[index];
        if(!q.visited) {
          q.visited=1; draw(); setSaveState('Saving question visit…');
          try {
            await post('visit_question',{question_id:String(q.id)});
            setSaveState('Question visit saved');
          } catch(error) {
            q.visited=0; draw(); setSaveState('Question visit not synced',false);
          }
        }
      }

      async function choose(index) {
        if(busy||submitting) return;
        const q=questions[current];
        if(q.chosen===index) return clearResponse();
        const old=q.chosen;
        q.chosen=index; q.visited=1; busy=true; draw(); setSaveState('Saving answer…');
        try {
          await post('save_answer',{question_id:String(q.id),choice:String(index)});
          setSaveState('Answer saved securely');
        } catch(error) {
          q.chosen=old; draw(); setSaveState('Answer not saved — retry',false);
          alert('Your answer could not be saved. Please check the connection and select it again.');
        } finally { busy=false; draw(); }
      }

      async function clearResponse() {
        if(busy||submitting) return;
        const q=questions[current];
        if(!answered(q)) return;
        const old=q.chosen;
        q.chosen=-1; q.visited=1; busy=true; draw(); setSaveState('Clearing response…');
        try {
          await post('clear_answer',{question_id:String(q.id)});
          setSaveState('Response cleared');
        } catch(error) {
          q.chosen=old; draw(); setSaveState('Response could not be cleared',false);
          alert('The response could not be cleared. Please retry.');
        } finally { busy=false; draw(); }
      }

      async function markAndNext() {
        if(busy||submitting) return;
        const q=questions[current];
        busy=true; setSaveState('Updating review status…');
        try {
          const result=await post('mark_review',{question_id:String(q.id)});
          q.marked=Number(result.marked); q.visited=1;
          setSaveState(q.marked?'Marked for review':'Review mark removed');
          const next=nextInFlow(1);
          busy=false;
          if(next>=0) await openQuestion(next);
          else draw();
        } catch(error) {
          setSaveState('Review status not saved',false);
          alert('Could not update the review marker. Please retry.');
        } finally { busy=false; draw(); }
      }

      async function saveAndNext() {
        if(busy||submitting) return;
        const q=questions[current];
        if(!q.visited) {
          q.visited=1;
          try { await post('visit_question',{question_id:String(q.id)}); }
          catch(error) { q.visited=0; setSaveState('Question status not synced',false); }
        }
        const next=nextInFlow(1);
        if(next>=0) await openQuestion(next);
        else openSubmitReview();
      }

      function openSubmitReview() {
        const all=counts();
        $('reviewAnswered').textContent=all.answered;
        $('reviewUnanswered').textContent=all.unanswered+all.notVisited;
        $('reviewMarked').textContent=all.marked;
        $('reviewSubjects').innerHTML='';
        sectionOrder.forEach(section=>{
          const ids=sectionIndexes(section);
          if(!ids.length) return;
          const data=countsFor(ids),row=document.createElement('div');
          row.className='exam-review-subject';
          const name=document.createElement('strong'); name.textContent=sectionNames[section];
          const detail=document.createElement('span');
          detail.textContent=data.answered+'/'+ids.length+' answered · '+(data.unanswered+data.notVisited)+' pending · '+data.marked+' review';
          row.appendChild(name); row.appendChild(detail);
          $('reviewSubjects').appendChild(row);
        });
        $('submitModal').classList.add('open');
        $('submitModal').setAttribute('aria-hidden','false');
        $('cancelSubmit').focus();
      }
      function closeSubmitReview() {
        $('submitModal').classList.remove('open');
        $('submitModal').setAttribute('aria-hidden','true');
        $('submitBtn').focus();
      }

      async function submitExam(automatic=false) {
        if(submitting)return;
        if(busy) {
          if(automatic) setTimeout(()=>submitExam(true),500);
          return;
        }
        submitting=true;
        $('submitBtn').disabled=true;
        $('confirmSubmit').disabled=true;
        closeSubmitReview();
        closeBackConfirm();
        setSaveState(automatic?'Time ended — submitting examination…':'Submitting examination…');
        try {
          const result=await post('submit');
          navigateToResult(result.redirect);
        } catch(error) {
          submitting=false;
          $('submitBtn').disabled=false;
          $('confirmSubmit').disabled=false;
          setSaveState(automatic?'Auto-submit retrying…':'Submission failed — please retry',false);
          if(automatic) setTimeout(()=>submitExam(true),1500);
          else {
            alert('Submission failed. Your saved answers remain on the server. Please retry.');
            openSubmitReview();
          }
        }
      }

      function closeSecurityModal(id) {
        const modal=$(id);
        if(!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden','true');
      }
      function openIntegrityWarning(strikes) {
        if(!strictExam||strikes<=lastShownStrike||strikes>3) return;
        lastShownStrike=strikes;
        $('integrityWarningCount').textContent=strikes+' / 3';
        $('integrityWarningText').textContent='The exam page became hidden or fullscreen was exited. This is recorded as an interruption, not as proof of cheating.';
        $('integrityWarningMessage').textContent=strikes===3
          ?'Final warning: one more detected interruption will submit this examination.'
          :'Please remain on this exam page. The fourth detected interruption will submit your saved answers.';
        const mustRestore=fullscreenModeActive&&!document.fullscreenElement;
        $('resumeFullscreenBtn').textContent=mustRestore?'Return to Fullscreen & Continue':'Continue Examination';
        $('continueWindowedAfterWarningBtn').hidden=!mustRestore;
        $('integrityWarning').classList.add('open');
        $('integrityWarning').setAttribute('aria-hidden','false');
        $('resumeFullscreenBtn').focus();
      }
      async function refreshIntegrityStatus(showWarning=true) {
        if(!strictExam||submitting)return;
        try {
          const status=await post('integrity_status');
          integrityStrikes=Number(status.integrity_strikes||0);
          if(status.auto_submitted || status.status==='submitted') {
            navigateToResult(status.redirect);
            return;
          }
          if(showWarning && integrityStrikes>lastShownStrike) openIntegrityWarning(integrityStrikes);
        } catch(error) {
          setSaveState('Could not verify integrity status — reconnecting',false);
        }
      }
      async function recordIntegritySignal(reason) {
        if(!strictExam||!examActivated||submitting) return Promise.resolve();
        const now=Date.now();
        if(now-lastClientSignalAt<1400) return Promise.resolve();
        lastClientSignalAt=now;
        const request=post('event',{event:reason},true).then(result=>{
          integrityStrikes=Number(result.integrity_strikes||integrityStrikes);
          if(result.auto_submitted && result.redirect) {
            if(!document.hidden) navigateToResult(result.redirect);
            return;
          }
          if(result.new_strike && !document.hidden) openIntegrityWarning(integrityStrikes);
        }).catch(error=>{
          setSaveState('Interruption could not be synced — reconnecting',false);
        });
        pendingIntegrityRequest=request;
        return request;
      }

      function closeBackConfirm() {
        const modal=$('backConfirmModal');
        if(!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden','true');
        backModalOpen=false;
      }
      function openBackConfirm() {
        if(!strictExam||!examActivated||backModalOpen||submitting)return;
        backModalOpen=true;
        $('backConfirmModal').classList.add('open');
        $('backConfirmModal').setAttribute('aria-hidden','false');
        $('stayInExamBtn').focus();
      }
      function armNavigationGuards() {
        if(historyGuardArmed||!strictExam)return;
        historyGuardArmed=true;
        history.pushState({neetCbtGuard:true},'',examUrl);
        window.addEventListener('popstate',()=>{
          if(allowNavigation||!examActivated)return;
          history.pushState({neetCbtGuard:true},'',examUrl);
          openBackConfirm();
        });
        window.addEventListener('beforeunload',event=>{
          if(!examActivated||allowNavigation||submitting)return;
          event.preventDefault();
          event.returnValue='';
        });
        const brand=$('examBrandLink');
        if(brand) brand.addEventListener('click',event=>{
          event.preventDefault();
          openBackConfirm();
        });
      }

      async function finishExamStart(useFullscreen) {
        if(startInProgress||examActivated)return;
        startInProgress=true;
        $('enterFullscreenBtn').disabled=true;
        $('continueWindowedBtn').disabled=true;
        $('fullscreenGateMessage').textContent='Preparing your examination…';
        if(useFullscreen) {
          if(!document.fullscreenElement) {
            if(!document.fullscreenEnabled||!document.documentElement.requestFullscreen) {
              $('fullscreenGateMessage').textContent='Fullscreen is not available in this browser. You can continue in windowed mode.';
              $('continueWindowedBtn').hidden=false;
              $('enterFullscreenBtn').disabled=false;
              $('continueWindowedBtn').disabled=false;
              startInProgress=false;
              return;
            }
            try {
              await document.documentElement.requestFullscreen();
              fullscreenModeActive=true;
              wasFullscreen=true;
            } catch(error) {
              $('fullscreenGateMessage').textContent='The browser did not allow fullscreen. Retry, or choose the windowed option.';
              $('continueWindowedBtn').hidden=false;
              $('enterFullscreenBtn').disabled=false;
              $('continueWindowedBtn').disabled=false;
              startInProgress=false;
              return;
            }
          } else {
            fullscreenModeActive=true;
            wasFullscreen=true;
          }
        } else {
          fullscreenModeActive=false;
          wasFullscreen=false;
        }

        try {
          if(strictExam) {
            const started=await post('begin_exam');
            deadline=started.deadline_ms||deadline;
            if(started.server_now_ms) serverOffset=started.server_now_ms-Date.now();
            startClock();
          }
          examActivated=true;
          closeSecurityModal('fullscreenGate');
          armNavigationGuards();
          setSaveState('Exam started · answers will autosave');
          draw();
          await openQuestion(0);
          if(strictExam) await refreshIntegrityStatus(true);
        } catch(error) {
          $('fullscreenGateMessage').textContent=error.message||'Could not start the examination. Please retry.';
          $('enterFullscreenBtn').disabled=false;
          $('continueWindowedBtn').disabled=false;
          startInProgress=false;
          return;
        }
        startInProgress=false;
      }

      async function resumeAfterWarning(useFullscreen) {
        if(useFullscreen && fullscreenModeActive && !document.fullscreenElement) {
          try {
            await document.documentElement.requestFullscreen();
            wasFullscreen=true;
          } catch(error) {
            $('integrityWarningMessage').textContent='Fullscreen could not be restored. You can retry or continue in windowed mode.';
            $('continueWindowedAfterWarningBtn').hidden=false;
            return;
          }
        } else if(!useFullscreen) {
          fullscreenModeActive=false;
          wasFullscreen=false;
        }
        closeSecurityModal('integrityWarning');
      }

      function openSubmitReviewAndFocus() {
        openSubmitReview();
      }

      $('clearBtn').addEventListener('click',clearResponse);
      $('markBtn').addEventListener('click',markAndNext);
      $('prevBtn').addEventListener('click',()=>{const index=nextInFlow(-1);if(index>=0)openQuestion(index);});
      $('nextBtn').addEventListener('click',saveAndNext);
      $('submitBtn').addEventListener('click',openSubmitReviewAndFocus);
      $('confirmSubmit').addEventListener('click',()=>submitExam(false));
      $('cancelSubmit').addEventListener('click',closeSubmitReview);
      $('closeSubmitModal').addEventListener('click',closeSubmitReview);
      $('paletteToggle').addEventListener('click',()=>{
        const stage=$('examStage'),collapsed=stage.classList.toggle('palette-collapsed');
        $('paletteToggle').setAttribute('aria-expanded',collapsed?'false':'true');
        $('paletteToggle').textContent=collapsed?'Expand ›':'Collapse ‹';
      });
      document.querySelectorAll('.exam-section-tab').forEach(button=>{
        button.addEventListener('click',()=>{
          const ids=sectionIndexes(button.dataset.section);
          if(ids.length) openQuestion(ids[0]);
        });
      });
      $('fontDown').addEventListener('click',()=>{fontSize=Math.max(17,fontSize-2);draw();});
      $('fontUp').addEventListener('click',()=>{fontSize=Math.min(34,fontSize+2);draw();});
      $('contrastBtn').addEventListener('click',()=>{
        const on=document.querySelector('.cbt-exam-screen').classList.toggle('cbt-high-contrast');
        $('contrastBtn').setAttribute('aria-pressed',on?'true':'false');
      });

      if(strictExam) {
        $('enterFullscreenBtn').addEventListener('click',()=>finishExamStart(true));
        $('continueWindowedBtn').addEventListener('click',()=>finishExamStart(false));
        $('resumeFullscreenBtn').addEventListener('click',()=>resumeAfterWarning(true));
        $('continueWindowedAfterWarningBtn').addEventListener('click',()=>resumeAfterWarning(false));
        $('stayInExamBtn').addEventListener('click',closeBackConfirm);
        $('submitAndExitBtn').addEventListener('click',()=>submitExam(false));

        document.addEventListener('visibilitychange',()=>{
          if(document.hidden) {
            wasHidden=true;
            recordIntegritySignal('tab_hidden');
          } else if(wasHidden) {
            wasHidden=false;
            // A tab/app switch may also trigger fullscreenchange. Treat that as one
            // interruption rather than counting the same switch twice.
            if(fullscreenModeActive && !document.fullscreenElement) wasFullscreen=false;
            Promise.resolve(pendingIntegrityRequest).finally(()=>refreshIntegrityStatus(true));
          }
        });
        document.addEventListener('fullscreenchange',()=>{
          if(document.fullscreenElement) {
            wasFullscreen=true;
          } else if(wasFullscreen) {
            wasFullscreen=false;
            if(!document.hidden) recordIntegritySignal('fullscreen_exit');
          }
        });
      }

      document.addEventListener('keydown',event=>{
        if(event.key==='Escape') {
          if($('submitModal')?.classList.contains('open')) closeSubmitReview();
          if($('backConfirmModal')?.classList.contains('open')) closeBackConfirm();
        }
      });

      if(deadline) startClock();
      draw();

      if(strictExam) {
        if(!document.fullscreenEnabled || !document.documentElement.requestFullscreen) {
          $('fullscreenGateMessage').textContent='This browser does not support fullscreen mode. You may continue in windowed mode.';
          $('continueWindowedBtn').hidden=false;
        }
      } else {
        examActivated=true;
        armNavigationGuards();
        openQuestion(0);
      }
    })();
    </script>
  <?php endif; ?>
<?php endif; ?>
</div></main>
<script>
document.querySelectorAll('#practiceStart,.start-exam').forEach(form=>form.addEventListener('submit',async ev=>{
 ev.preventDefault();const btn=form.querySelector('button');btn.disabled=true;btn.textContent='Preparing your test…';
 try{
   const r=await fetch(form.getAttribute('action'),{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json'},body:new FormData(form)});
   const raw=await r.text();let j;
   try{j=JSON.parse(raw)}catch(_){
     const type=r.headers.get('content-type')||'';
     const detail=type.includes('text/html')||/^\\s*</.test(raw)
       ?'The server returned an HTML page instead of CBT data. Your session may have expired, or the CBT service may have an internal error.'
       :'The CBT server returned an unreadable response.';
     throw new Error(detail+' (HTTP '+r.status+')');
   }
   if(!r.ok){if(j.redirect){location.href=j.redirect;return}
     throw new Error(j.message||(j.error==='question_bank_too_small'?'Not enough active questions for this exam yet.':(j.error||'Unable to start test')))}
   if(!j.attempt_id)throw new Error('The server did not return an attempt ID. Please retry.');
   location.href=<?= json_encode(url('portal/cbt.php?attempt=')) ?>+j.attempt_id
 }
 catch(e){alert(e.message);btn.disabled=false;btn.textContent='Try again'}
}));
</script>
<?php if (!$isExamRunning): ?>
  <?php require __DIR__ . '/../partials/footer.php'; ?>
<?php else: ?>
  <script src="<?= e(url('assets/js/app.js')) ?>?v=4" defer></script>
  </body>
  </html>
<?php endif; ?>
