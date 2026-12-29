<?php
require_once __DIR__ . '/includes/bootstrap.php';
touch_site_stat();

$subjects = get_subjects();
$totCh = (int) q_val('SELECT COUNT(*) FROM chapters');
$totLec = (int) q_val('SELECT COUNT(*) FROM lectures');
$totQ = (int) q_val('SELECT COUNT(*) FROM questions');
$totU = (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'student'");
$PAGE_TITLE = 'A clearer path to NEET preparation';
$BODY_CLASS = 'visitor-home';
$EXTRA_HEAD = <<<'HTML'
<style>
:root{--v-ink:#20231d;--v-muted:#6d7168;--v-paper:#f5f0e5;--v-white:#fffdf8;--v-green:#1d9a57;--v-green-dark:#147443;--v-line:#e5dfd1;--v-soft:#e8f2e7}
body.visitor-home{margin:0;background:var(--v-paper);color:var(--v-ink);font-family:Inter,Arial,sans-serif}
.visitor-home *{box-sizing:border-box}.visitor-home a{text-decoration:none}
.v-wrap{width:min(1180px,calc(100% - 44px));margin:auto}
.v-nav{height:78px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--v-line)}
.v-brand{display:flex;align-items:center;gap:10px;color:var(--v-ink);font-weight:850;letter-spacing:-.04em;font-size:20px}
.v-brand-mark{width:34px;height:34px;border-radius:11px;background:var(--v-green);color:white;display:grid;place-items:center;font-size:18px}
.v-navlinks{display:flex;align-items:center;gap:28px;color:#55594f;font-size:13px;font-weight:650}
.v-navlinks a{color:inherit}.v-actions{display:flex;align-items:center;gap:10px}
.v-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:12px 18px;border-radius:999px;font-size:13px;font-weight:750;transition:.2s ease;border:1px solid transparent}
.v-btn:hover{transform:translateY(-2px)}.v-btn-green{background:var(--v-green);color:#fff;box-shadow:0 7px 18px #1d9a572b}.v-btn-green:hover{background:var(--v-green-dark)}.v-btn-outline{border-color:#cfc9ba;color:var(--v-ink);background:transparent}
.v-hero{padding:76px 0 58px;display:grid;grid-template-columns:1.05fr .95fr;gap:54px;align-items:center}
.v-kicker{display:inline-flex;align-items:center;gap:8px;color:var(--v-green-dark);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
.v-kicker:before{content:'';width:22px;height:2px;background:var(--v-green)}
.v-hero h1{font-size:clamp(48px,6.3vw,78px);line-height:.99;letter-spacing:-.075em;margin:18px 0 20px;max-width:690px;font-weight:850}
.v-hero h1 em{font-style:normal;color:var(--v-green)}
.v-lead{font-size:16px;line-height:1.8;color:var(--v-muted);max-width:540px;margin:0}
.v-hero-cta{display:flex;gap:11px;flex-wrap:wrap;margin-top:28px}.v-note{font-size:11px;color:#85877f;margin-top:17px}
.v-showcase{position:relative;min-height:430px;display:grid;place-items:center}
.v-orbit{position:absolute;width:360px;height:360px;border-radius:50%;background:#e7e1d1;right:3%;top:4%}
.v-board{position:relative;z-index:1;width:min(100%,440px);padding:25px;background:var(--v-white);border:1px solid #e9e3d7;border-radius:25px;box-shadow:0 28px 70px #3a39251c;transform:rotate(2deg)}
.v-board-top{display:flex;align-items:center;justify-content:space-between;font-size:11px;color:var(--v-muted);font-weight:700}
.v-board-tag{background:var(--v-soft);color:var(--v-green-dark);padding:7px 10px;border-radius:99px}
.v-board h3{font-size:25px;letter-spacing:-.05em;margin:22px 0 5px}
.v-board-sub{font-size:12px;color:var(--v-muted);margin-bottom:18px}
.v-progress{height:8px;border-radius:9px;background:#eeeae1;overflow:hidden}.v-progress span{display:block;width:62%;height:100%;background:var(--v-green);border-radius:9px}
.v-task{display:flex;align-items:center;gap:12px;padding:14px 0;border-bottom:1px solid #efebe3}
.v-task-icon{width:35px;height:35px;border-radius:12px;background:#eef3e9;display:grid;place-items:center;font-size:16px}
.v-task strong{display:block;font-size:12px}.v-task small{display:block;color:#898b83;font-size:10px;margin-top:4px}
.v-task .v-check{margin-left:auto;color:var(--v-green);font-weight:900}
.v-board-foot{display:flex;justify-content:space-between;align-items:center;margin-top:18px;font-size:11px;color:var(--v-muted)}
.v-float{position:absolute;z-index:2;left:-4px;bottom:28px;background:#fff;border:1px solid var(--v-line);border-radius:16px;padding:13px 16px;box-shadow:0 15px 35px #28251a16;font-size:11px}
.v-float b{display:block;font-size:19px;letter-spacing:-.04em;color:var(--v-green);margin-top:3px}
.v-stats{display:grid;grid-template-columns:repeat(4,1fr);border-block:1px solid var(--v-line);padding:23px 0;margin-bottom:15px}
.v-stat{padding:4px 20px;border-right:1px solid var(--v-line)}.v-stat:first-child{padding-left:0}.v-stat:last-child{border:0}
.v-stat b{display:block;font-size:25px;letter-spacing:-.05em}.v-stat span{display:block;color:var(--v-muted);font-size:11px;margin-top:4px}
.v-section{padding:82px 0}.v-section-head{max-width:660px;margin-bottom:34px}.v-section h2{font-size:clamp(34px,4.2vw,51px);line-height:1.04;letter-spacing:-.065em;margin:12px 0}
.v-section-head p{color:var(--v-muted);line-height:1.75;font-size:14px;max-width:570px}
.v-feature-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:13px}
.v-feature{background:var(--v-white);border:1px solid var(--v-line);border-radius:18px;padding:22px;min-height:205px}
.v-feature-icon{width:43px;height:43px;border-radius:14px;background:var(--v-soft);color:var(--v-green-dark);display:grid;place-items:center;font-size:20px}
.v-feature h3{font-size:16px;letter-spacing:-.035em;margin:18px 0 8px}.v-feature p{font-size:12px;line-height:1.7;color:var(--v-muted);margin:0}
.v-subject-section{background:#ebe6d9;border-block:1px solid #dfd8c8}
.v-subject-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:13px}
.v-subject{display:block;background:var(--v-white);border:1px solid #e1dacb;border-radius:18px;padding:22px;color:var(--v-ink);transition:.2s}
.v-subject:hover{transform:translateY(-4px);box-shadow:0 16px 35px #3a39251a}
.v-subject .v-subject-top{display:flex;justify-content:space-between;align-items:center}
.v-subject .v-subject-icon{width:45px;height:45px;border-radius:14px;display:grid;place-items:center;font-size:20px}
.v-subject h3{font-size:17px;margin:22px 0 5px;letter-spacing:-.04em}.v-subject p{font-size:11px;color:var(--v-muted);margin:0}
.v-arrow{font-size:18px;color:var(--v-green)}
.v-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;counter-reset:steps}
.v-step{padding:23px;border-top:1px solid var(--v-line);counter-increment:steps}
.v-step:before{content:'0' counter(steps);font-size:11px;font-weight:800;color:var(--v-green);letter-spacing:.12em}
.v-step h3{font-size:18px;letter-spacing:-.04em;margin:16px 0 7px}.v-step p{font-size:12px;color:var(--v-muted);line-height:1.7;margin:0}
.v-cta{background:#202a22;color:#fff;border-radius:26px;padding:48px;display:flex;align-items:center;justify-content:space-between;gap:25px}
.v-cta h2{font-size:clamp(30px,4vw,44px);letter-spacing:-.06em;line-height:1.05;margin:10px 0}.v-cta p{font-size:13px;line-height:1.7;color:#c5d0c5;max-width:480px}
.v-cta .v-kicker{color:#9ed7ae}.v-faq{max-width:800px;margin:0 auto}.v-faq details{border-bottom:1px solid var(--v-line);padding:19px 0}.v-faq summary{cursor:pointer;font-size:14px;font-weight:750;list-style:none;display:flex;justify-content:space-between}.v-faq summary:after{content:'+';font-size:20px;color:var(--v-green)}.v-faq details[open] summary:after{content:'−'}.v-faq p{font-size:12px;line-height:1.7;color:var(--v-muted);max-width:680px}
.v-footer{background:#202a22;color:#fff;padding:38px 0 22px}.v-footer-top{display:flex;justify-content:space-between;gap:30px;align-items:flex-start}.v-footer p{color:#c5d0c5;font-size:12px;line-height:1.7;max-width:390px}.v-footer-links{display:flex;gap:18px;flex-wrap:wrap;font-size:11px}.v-footer-links a{color:#d7e0d6}.v-footer-bottom{border-top:1px solid #ffffff25;margin-top:25px;padding-top:17px;color:#aab8aa;font-size:10px}
@media(max-width:900px){.v-navlinks{display:none}.v-hero{grid-template-columns:1fr;gap:20px;padding-top:58px}.v-showcase{min-height:390px}.v-feature-grid,.v-subject-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:560px){.v-wrap{width:min(100% - 30px,1180px)}.v-nav{height:68px}.v-brand{font-size:17px}.v-actions .v-btn-outline{display:none}.v-actions .v-btn{padding:10px 14px}.v-hero{padding:48px 0 35px}.v-hero h1{font-size:48px}.v-lead{font-size:14px}.v-showcase{min-height:340px}.v-orbit{width:280px;height:280px;right:0}.v-board{padding:19px;transform:none}.v-board h3{font-size:21px}.v-float{left:0;bottom:5px}.v-stats{grid-template-columns:repeat(2,1fr);row-gap:18px}.v-stat:nth-child(2){border:0}.v-stat:nth-child(3){padding-left:0}.v-section{padding:58px 0}.v-feature-grid,.v-subject-grid{grid-template-columns:1fr 1fr;gap:9px}.v-feature,.v-subject{padding:16px}.v-feature{min-height:190px}.v-feature h3{font-size:14px}.v-feature p{font-size:11px}.v-subject h3{font-size:14px}.v-steps{grid-template-columns:1fr;gap:3px}.v-cta{padding:29px 22px;display:block}.v-cta .v-btn{margin-top:8px}.v-footer-top{display:block}.v-footer-links{margin-top:20px}}
@media(prefers-reduced-motion:reduce){.visitor-home *{scroll-behavior:auto!important;transition:none!important}}

/* Living colour layer */
.visitor-home{background:linear-gradient(125deg,#f7f2e8 0%,#f1f3e7 42%,#f5efe4 100%);background-size:220% 220%;animation:v-page-wash 18s ease-in-out infinite}
@keyframes v-page-wash{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
.v-hero{position:relative;isolation:isolate}
.v-hero:before{content:"";position:absolute;z-index:-1;width:420px;height:420px;left:-210px;top:-90px;border-radius:50%;background:radial-gradient(circle,#bce8c7a6 0%,#bce8c700 70%);filter:blur(8px);animation:v-orb-drift 12s ease-in-out infinite alternate;pointer-events:none}
.v-hero:after{content:"";position:absolute;z-index:-1;width:360px;height:360px;right:-100px;bottom:-100px;border-radius:50%;background:radial-gradient(circle,#f2d7a5a8 0%,#f2d7a500 70%);filter:blur(10px);animation:v-orb-drift 15s ease-in-out infinite alternate-reverse;pointer-events:none}
@keyframes v-orb-drift{from{transform:translate3d(0,0,0) scale(.92)}to{transform:translate3d(35px,-22px,0) scale(1.12)}}
.v-hero h1 em{background:linear-gradient(100deg,#13824a 0%,#43b96f 35%,#d59c43 68%,#13824a 100%);background-size:250% auto;background-clip:text;-webkit-background-clip:text;color:transparent;animation:v-text-flow 7s linear infinite}
@keyframes v-text-flow{to{background-position:250% center}}
.v-orbit{background:linear-gradient(135deg,#dcebd8 0%,#e9dfc6 48%,#d2e8d8 100%);background-size:200% 200%;animation:v-orbit-colour 10s ease-in-out infinite alternate}
@keyframes v-orbit-colour{from{background-position:0% 50%}to{background-position:100% 50%}}
.v-board{transition:transform .45s cubic-bezier(.2,.8,.2,1),box-shadow .45s ease}
.v-board:hover{transform:translateY(-7px) rotate(0deg);box-shadow:0 34px 80px #3a39252b}
.v-btn-green{background:linear-gradient(110deg,#16864d,#2eae68,#16864d);background-size:200% 100%;transition:background-position .5s ease,transform .2s ease,box-shadow .3s ease}
.v-btn-green:hover{background-position:100% 0;box-shadow:0 10px 25px #1d9a5740}
.v-feature,.v-subject{position:relative;overflow:hidden;transition:transform .28s ease,box-shadow .28s ease,border-color .28s ease,background-color .28s ease}
.v-feature:before,.v-subject:before{content:"";position:absolute;inset:0 100% 0 0;background:linear-gradient(110deg,#dff2df99,#f7e8c766);transition:inset .45s ease;pointer-events:none}
.v-feature:hover:before,.v-subject:hover:before{inset:0}
.v-feature:hover,.v-subject:hover{border-color:#a9d7b4;box-shadow:0 18px 36px #356a421c}
.v-feature>* ,.v-subject>*{position:relative;z-index:1}
.v-feature-icon,.v-subject-icon{transition:transform .3s ease,background-color .3s ease}
.v-feature:hover .v-feature-icon,.v-subject:hover .v-subject-icon{transform:rotate(-7deg) scale(1.08)}
.v-kicker:before{animation:v-kicker-pulse 2.8s ease-in-out infinite}
@keyframes v-kicker-pulse{0%,100%{opacity:.55;transform:scaleX(.8);transform-origin:left}50%{opacity:1;transform:scaleX(1.35);transform-origin:left}}
.v-stat b{background:linear-gradient(100deg,#20231d,#198b50,#b47b2e);background-size:220% auto;background-clip:text;-webkit-background-clip:text;color:transparent;animation:v-text-flow 12s linear infinite}
.v-reveal-ready .v-feature,.v-reveal-ready .v-subject,.v-reveal-ready .v-step,.v-reveal-ready .v-section-head,.v-reveal-ready .v-cta,.v-reveal-ready .v-faq details{opacity:0;transform:translateY(18px);transition:opacity .65s ease,transform .65s cubic-bezier(.2,.75,.2,1)}
.v-reveal-ready .v-feature.v-visible,.v-reveal-ready .v-subject.v-visible,.v-reveal-ready .v-step.v-visible,.v-reveal-ready .v-section-head.v-visible,.v-reveal-ready .v-cta.v-visible,.v-reveal-ready .v-faq details.v-visible{opacity:1;transform:translateY(0)}
@media(prefers-reduced-motion:reduce){.visitor-home,.visitor-home *{animation:none!important;transition:none!important}.v-reveal-ready .v-feature,.v-reveal-ready .v-subject,.v-reveal-ready .v-step,.v-reveal-ready .v-section-head,.v-reveal-ready .v-cta,.v-reveal-ready .v-faq details{opacity:1;transform:none}}



/* NEET Society — futuristic science direction */
:root{--v-ink:#eef4ff;--v-muted:#a6b4cc;--v-paper:#070b18;--v-white:#101a30;--v-green:#69e7c0;--v-green-dark:#8bf3d2;--v-line:#263652;--v-soft:#132b3b}
html{scroll-behavior:smooth}
body.visitor-home{background:#070b18;color:#eef4ff;background-image:radial-gradient(ellipse at 12% 8%,#12334a 0,transparent 34%),radial-gradient(ellipse at 88% 28%,#251b50 0,transparent 33%),linear-gradient(180deg,#070b18 0%,#0a1122 55%,#080d1b 100%);background-attachment:fixed}
.visitor-home:before{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none;opacity:.24;background-image:linear-gradient(#7890b018 1px,transparent 1px),linear-gradient(90deg,#7890b018 1px,transparent 1px);background-size:52px 52px;mask-image:linear-gradient(to bottom,black,transparent 82%)}
.v-nav{border-color:#263652;background:#080e1dcc;backdrop-filter:blur(18px)}
.v-brand{color:#f4f8ff}.v-brand-mark{background:linear-gradient(135deg,#65e8c2,#6c9eff);color:#07121e;box-shadow:0 0 28px #65e8c255}
.v-navlinks{color:#aab9d0}.v-navlinks a:hover,.v-footer-links a:hover{color:#72ebc7}
.v-btn{border-radius:12px}.v-btn-green{background:linear-gradient(110deg,#63e5bf,#7da9ff);color:#07121e;box-shadow:0 8px 30px #62e6c02b}.v-btn-green:hover{background:linear-gradient(110deg,#8cf5d6,#9dbdff);box-shadow:0 10px 35px #62e6c055}
.v-btn-outline{border-color:#344765;color:#e8f0ff;background:#101a2b99}.v-btn-outline:hover{border-color:#70e9c7;background:#14263a}
.v-hero{padding-top:92px;padding-bottom:72px;gap:40px}
.v-kicker{color:#75eac8;letter-spacing:.16em}.v-kicker:before{background:#75eac8;box-shadow:0 0 14px #75eac8}
.v-hero h1{color:#f4f7ff;font-size:clamp(50px,6.7vw,86px);letter-spacing:-.078em}
.v-hero h1 em{background:linear-gradient(100deg,#6debc5,#78aaff 48%,#c39aff);background-size:200% auto;background-clip:text;-webkit-background-clip:text;color:transparent}
.v-lead{color:#aab8cf}.v-note{color:#8092ad}
.v-showcase{min-height:470px}
.v-orbit{width:390px;height:390px;right:1%;top:4%;background:radial-gradient(circle at 35% 35%,#245d75 0,#172c50 45%,#171638 75%,#0d1429 100%);border:1px solid #6e9bd933;box-shadow:0 0 90px #3868b333,inset 0 0 70px #5c9ed022}
.v-orbit:before,.v-orbit:after{content:"";position:absolute;inset:10%;border:1px solid #8bb9f333;border-radius:50%;transform:rotateX(68deg) rotateZ(-25deg)}.v-orbit:after{inset:0;transform:rotateX(68deg) rotateZ(35deg)}
.v-board{background:linear-gradient(145deg,#15233bdf,#0d172bdc);border:1px solid #7899c044;border-radius:24px;box-shadow:0 30px 90px #0008,0 0 45px #4a91bd18;backdrop-filter:blur(18px);transform:rotate(1deg)}
.v-board-top{color:#a5b7d2}.v-board-tag{background:#143d3b;color:#7af0cc;border:1px solid #4edbb333}
.v-board h3{color:#f3f7ff}.v-board-sub{color:#9aabc5}.v-progress{background:#263752}.v-progress span{background:linear-gradient(90deg,#5ee4c0,#78aaff);box-shadow:0 0 18px #69e7c077}
.v-task{border-color:#293b58}.v-task-icon{background:#1b3550;color:#86dfff;border:1px solid #4d82a333}.v-task strong{color:#e8f1ff}.v-task small{color:#91a4c0}.v-task .v-check{color:#72eac6}.v-board-foot{color:#9aabc5}.v-board-foot b{color:#73e9c6!important}
.v-float{background:#101c31;border:1px solid #54749b66;color:#9fb1cb;box-shadow:0 18px 50px #0008}.v-float b{color:#72eac6}
.v-stats{border-color:#263652}.v-stat{border-color:#263652}.v-stat b{color:#f0f5ff;background:none;-webkit-text-fill-color:initial}.v-stat span{color:#91a3be}
.v-section{position:relative}.v-section-head h2{color:#f0f5ff}.v-section-head p{color:#9eafc8}
.v-feature{background:linear-gradient(145deg,#14213a,#0d172a);border:1px solid #2a3d5c;border-radius:20px;box-shadow:0 16px 45px #0002}
.v-feature-icon{background:#173b4a;color:#76eacb;border:1px solid #4fbea033}.v-feature h3{color:#f0f5ff}.v-feature p{color:#9aacc6}
.v-feature:before,.v-subject:before{background:linear-gradient(110deg,#244b61aa,#302c5c77)}
.v-feature:hover,.v-subject:hover{border-color:#65dcb9;box-shadow:0 18px 45px #0006,0 0 25px #5ce4bd14}
.v-subject-section{background:linear-gradient(180deg,#0c1425,#0a1120);border-color:#263652}
.v-subject{background:linear-gradient(145deg,#17243c,#101a2d);border-color:#2a3d5c;color:#eef4ff}
.v-subject p{color:#9aacc6}.v-arrow{color:#70e9c7}
.v-step{border-color:#2a3d5c}.v-step h3{color:#edf4ff}.v-step p{color:#9aacc6}
.v-cta{background:radial-gradient(ellipse at 85% 10%,#234c65,#17213a 55%,#111a2e);border:1px solid #52769a66;box-shadow:0 24px 80px #0005}
.v-cta p{color:#b0bfd4}.v-faq details{border-color:#293b58}.v-faq summary{color:#edf4ff}.v-faq p{color:#9aacc6}
.v-footer{background:#060b16;border-top:1px solid #263652}.v-footer p{color:#9aacc6}.v-footer-links a{color:#c1cce0}.v-footer-bottom{border-color:#263652;color:#7f91ad}
.v-section-head{position:relative}
@keyframes v-nebula-drift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(18px,-18px,0)}}
.v-hero:before{background:radial-gradient(circle,#1c9c8b55 0%,transparent 70%);animation:v-nebula-drift 12s ease-in-out infinite}
.v-hero:after{background:radial-gradient(circle,#6d5bc455 0%,transparent 70%);animation:v-nebula-drift 16s ease-in-out infinite reverse}
.v-feature,.v-subject{transition:transform .3s ease,border-color .3s ease,box-shadow .3s ease}
@media(max-width:560px){.v-hero{padding-top:56px}.v-showcase{min-height:365px}.v-orbit{width:290px;height:290px}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}

</style>
HTML;
require __DIR__ . '/partials/head.php';
?>
<div class="v-wrap">
  <header class="v-nav">
    <a class="v-brand" href="<?= e(url('index.php')) ?>">
      <span class="v-brand-mark">N</span>
      <span><?= e(cfg('brand.name') . cfg('brand.suffix')) ?></span>
    </a>
    <nav class="v-navlinks" aria-label="Main navigation">
      <a href="#how-it-works">How it works</a>
      <a href="#subjects">Subjects</a>
      <a href="#features">What you get</a>
      <a href="#faq">FAQs</a>
    </nav>
    <div class="v-actions">
      <a class="v-btn v-btn-outline" href="<?= e(url('portal/login.php')) ?>">Sign in</a>
      <a class="v-btn v-btn-green" href="<?= e(signup_href()) ?>"><?= registration_open() ? 'Get started' : 'Enter portal' ?> <span aria-hidden="true">↗</span></a>
    </div>
  </header>

  <main>
    <section class="v-hero">
      <div>
        <div class="v-kicker">A calmer way to prepare for NEET</div>
        <h1>Make your next step <em>clear.</em></h1>
        <p class="v-lead">A chapter-by-chapter preparation space that brings your roadmap, lectures, revision notes and question practice together — so you can spend less time deciding what to study and more time learning.</p>
        <div class="v-hero-cta">
          <a class="v-btn v-btn-green" href="<?= e(signup_href()) ?>"><?= registration_open() ? 'Build my study path' : 'Open the student portal' ?> <span aria-hidden="true">↗</span></a>
          <a class="v-btn v-btn-outline" href="#how-it-works">Explore the system</a>
        </div>
        <div class="v-note">Free access · Chapter-wise structure · Progress saved to your account</div>
      </div>
      <div class="v-showcase" aria-label="Illustration of a chapter study plan">
        <div class="v-orbit"></div>
        <div class="v-board">
          <div class="v-board-top"><span>YOUR STUDY SPACE</span><span class="v-board-tag">Weekly focus</span></div>
          <h3>One chapter at a time.</h3>
          <div class="v-board-sub">A simple path from learning to practice.</div>
          <div class="v-progress"><span></span></div>
          <div class="v-task"><span class="v-task-icon">▶</span><span><strong>Learn the concept</strong><small>Curated chapter lectures</small></span><span class="v-check">✓</span></div>
          <div class="v-task"><span class="v-task-icon">▤</span><span><strong>Revise the essentials</strong><small>Short notes and key ideas</small></span><span class="v-check">✓</span></div>
          <div class="v-task"><span class="v-task-icon">✎</span><span><strong>Test your understanding</strong><small>Chapter-wise question practice</small></span><span class="v-check">→</span></div>
          <div class="v-board-foot"><span>Keep the next step visible</span><b style="color:var(--v-green)">Study with direction ↗</b></div>
        </div>
        <div class="v-float">Your preparation, organised<b><?= number_format($totCh) ?> chapters mapped</b></div>
      </div>
    </section>

    <div class="v-stats" aria-label="Portal content statistics">
      <div class="v-stat"><b><?= number_format($totCh) ?></b><span>Chapters mapped</span></div>
      <div class="v-stat"><b><?= number_format($totLec) ?></b><span>Curated lectures</span></div>
      <div class="v-stat"><b><?= number_format($totQ) ?></b><span>Practice questions</span></div>
      <div class="v-stat"><b>₹0</b><span>Student access fee</span></div>
    </div>
  </main>
</div>

<section class="v-section" id="features">
  <div class="v-wrap">
    <div class="v-section-head">
      <div class="v-kicker">Built around the way you study</div>
      <h2>Everything has a place.<br>Every chapter has a next step.</h2>
      <p>Instead of jumping between disconnected resources, follow one consistent chapter flow — understand, revise, practise, and track what you have completed.</p>
    </div>
    <div class="v-feature-grid">
      <article class="v-feature"><div class="v-feature-icon">⌘</div><h3>A structured roadmap</h3><p>Move through NEET subjects chapter by chapter, with units and weightage context to help organise your preparation.</p></article>
      <article class="v-feature"><div class="v-feature-icon">▶</div><h3>Curated lectures</h3><p>Find chapter-linked learning resources in one place instead of keeping a long list of scattered tabs.</p></article>
      <article class="v-feature"><div class="v-feature-icon">▤</div><h3>Quick revision notes</h3><p>Return to concise chapter notes when you need to refresh concepts and important points.</p></article>
      <article class="v-feature"><div class="v-feature-icon">✎</div><h3>Question practice</h3><p>Practise chapter-wise questions and use your results to decide what deserves another revision.</p></article>
    </div>
  </div>
</section>

<section class="v-section v-subject-section" id="subjects">
  <div class="v-wrap">
    <div class="v-section-head">
      <div class="v-kicker">Four subject spaces</div>
      <h2>Choose where to begin.</h2>
      <p>Each subject has its own units and chapter path. Open a subject to explore its learning resources.</p>
    </div>
    <div class="v-subject-grid">
      <?php foreach ($subjects as $s):
        $n = (int) q_val('SELECT COUNT(*) FROM chapters WHERE subject_id = ?', [$s['id']]);
        $nn = (int) q_val('SELECT COUNT(*) FROM units WHERE subject_id = ?', [$s['id']]); ?>
        <a class="v-subject" href="<?= e(url('portal/subject.php?slug=' . $s['slug'])) ?>">
          <div class="v-subject-top">
            <span class="v-subject-icon" style="background:<?= e($s['tint']) ?>;color:<?= e($s['color']) ?>"><?= icon($s['icon'], 24) ?></span>
            <span class="v-arrow">↗</span>
          </div>
          <h3><?= e($s['name']) ?></h3>
          <p><?= $nn ?> units · <?= $n ?> chapters</p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="v-section" id="how-it-works">
  <div class="v-wrap">
    <div class="v-section-head">
      <div class="v-kicker">A simple repeatable rhythm</div>
      <h2>Learn. Revise. Practise.</h2>
      <p>Use the same sequence for every chapter, then return to your roadmap to keep moving.</p>
    </div>
    <div class="v-steps">
      <article class="v-step"><h3>Start with the chapter</h3><p>Open your subject roadmap and choose the chapter you are working on next.</p></article>
      <article class="v-step"><h3>Use the resources</h3><p>Study with the linked lectures and revisit the chapter notes for a focused recap.</p></article>
      <article class="v-step"><h3>Practise and track</h3><p>Attempt the available questions, review your performance and continue to the next chapter.</p></article>
    </div>
    <div class="v-cta">
      <div><div class="v-kicker">Your next chapter starts here</div><h2>Make preparation feel manageable.</h2><p>Create an account to keep your chapter progress and practice activity together in one place.</p></div>
      <a class="v-btn v-btn-green" href="<?= e(signup_href()) ?>"><?= registration_open() ? 'Get started free' : 'Sign in to continue' ?> ↗</a>
    </div>
  </div>
</section>

<section class="v-section" id="faq">
  <div class="v-wrap v-faq">
    <div class="v-section-head">
      <div class="v-kicker">Good to know</div>
      <h2>Questions, answered.</h2>
    </div>
    <details><summary>Is the student portal free to use?</summary><p>Yes. The portal is presented as a free student preparation space. There is no payment step required to access the listed learning areas.</p></details>
    <details><summary>Which subjects are included?</summary><p>Physics, Chemistry, Botany and Zoology, organised into subject units and chapters.</p></details>
    <details><summary>What can I find inside a chapter?</summary><p>Depending on the chapter, you can find curated lectures, short notes and question practice.</p></details>
    <details><summary>Can I keep my progress?</summary><p>Sign in to use your account-linked roadmap and practice features. Your activity is associated with your student account.</p></details>
  </div>
</section>

<footer class="v-footer">
  <div class="v-wrap">
    <div class="v-footer-top">
      <div><a class="v-brand" style="color:#fff" href="<?= e(url('index.php')) ?>"><span class="v-brand-mark">N</span><span><?= e(cfg('brand.name') . cfg('brand.suffix')) ?></span></a><p>A student-focused space for a clearer NEET preparation routine — roadmap, learning resources, revision and practice.</p></div>
      <nav class="v-footer-links" aria-label="Footer navigation">
        <a href="#features">Features</a><a href="#subjects">Subjects</a><a href="#how-it-works">How it works</a><a href="<?= e(url('portal/login.php')) ?>">Sign in</a>
        <?php if (registration_open()): ?><a href="<?= e(url('portal/signup.php')) ?>">Create account</a><?php endif; ?>
      </nav>
    </div>
    <div class="v-footer-bottom">© <?= date('Y') ?> <?= e(cfg('brand.name') . cfg('brand.suffix')) ?> · Independent student initiative. Not affiliated with NTA. Syllabus weightage figures are approximate.</div>
  </div>
</footer>

<script>
(function(){
  if(window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
  var items=document.querySelectorAll('.v-feature,.v-subject,.v-step,.v-section-head,.v-cta,.v-faq details');
  if(!('IntersectionObserver' in window)){items.forEach(function(el){el.classList.add('v-visible')});return}
  document.documentElement.classList.add('v-reveal-ready');
  var observer=new IntersectionObserver(function(entries){
    entries.forEach(function(entry){if(entry.isIntersecting){entry.target.classList.add('v-visible');observer.unobserve(entry.target)}});
  },{threshold:.12,rootMargin:'0px 0px -35px 0px'});
  items.forEach(function(el){observer.observe(el)});
})();
</script>

<script src="<?= e(url('assets/js/app.js')) ?>?v=6" defer></script>




</body>
</html>
