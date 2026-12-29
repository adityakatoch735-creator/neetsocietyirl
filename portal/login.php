<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/firebase.php';
$AUTH_REDIRECT = is_logged_in() ? url('portal/roadmap.php') : '';

$ERR = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$AUTH_REDIRECT) {
    csrf_check();
    $email = (string) ($_POST['email'] ?? '');
    [$ok, $res] = attempt_login($email, (string) ($_POST['password'] ?? ''));
    if ($ok) {
        $to = $_SESSION['after_login'] ?? 'portal/roadmap.php';
        unset($_SESSION['after_login']);
        $AUTH_REDIRECT = url($to);
    }
    $ERR = $res;
}

$PAGE_TITLE = 'Sign in to the portal';
$BODY_CLASS = 'dark-canvas';
$EXTRA_HEAD = <<<'HTML'

<style>
/* Match the public homepage: warm paper, living green and soft gold */
body.dark-canvas{background:#f5f0e5!important;color:#20231d}
.auth-new-shell{background:linear-gradient(125deg,#f7f2e8,#edf3e9 48%,#f5efe4);background-size:220% 220%;animation:login-page-wash 18s ease-in-out infinite}
@keyframes login-page-wash{0%,100%{background-position:0 50%}50%{background-position:100% 50%}}
.auth-new-main{position:relative;isolation:isolate;background:transparent}
.auth-new-main:before{content:"";position:absolute;z-index:-1;width:430px;height:430px;left:-230px;top:15%;border-radius:50%;background:radial-gradient(circle,#bce8c7a8,transparent 70%);filter:blur(8px);animation:login-orb 13s ease-in-out infinite alternate;pointer-events:none}
@keyframes login-orb{to{transform:translate(45px,-25px) scale(1.12)}}
.auth-new-logo .mark{background:linear-gradient(135deg,#1b9655,#11663d)!important;color:#fff!important;box-shadow:0 8px 20px #16864d26}
.auth-new-logo b{color:#20231d!important}
.auth-new-logo span:not(.mark){color:#16864d!important}
.auth-back-link{color:#6d7168!important;transition:color .2s ease}
.auth-back-link:hover{color:#16864d!important}
.auth-kicker{color:#16864d!important}
.auth-kicker i{background:#269e5b!important;box-shadow:0 0 0 4px #dcefe0!important}
.auth-new-heading h1{color:#20231d!important}
.auth-new-heading h1 em{background:linear-gradient(100deg,#13824a,#43b96f,#d59c43,#13824a);background-size:250% auto;background-clip:text;-webkit-background-clip:text;color:transparent!important;animation:login-text-flow 7s linear infinite}
@keyframes login-text-flow{to{background-position:250% center}}
.auth-new-heading>p{color:#6d7168!important}
.auth-new-form-card{background:rgba(255,253,248,.88)!important;border:1px solid #e5dfd1!important;border-radius:24px!important;box-shadow:0 22px 65px #465b3914!important;backdrop-filter:blur(12px)}
.auth-form-step{color:#16864d!important}
.auth-form-heading h2{color:#20231d!important}
.auth-secure-mark{background:#e8f2e7!important;color:#16864d!important}
.auth-new-form label{color:#454b40!important}
.auth-new-form .field{background:#fffdf8!important;border:1px solid #dedfd4!important;color:#20231d!important}
.auth-new-form .field:focus{border-color:#249b59!important;box-shadow:0 0 0 3px #1d9a571a!important}
.auth-new-form .field::placeholder{color:#9a9d91!important}
.auth-form-meta{color:#777d70!important}
.auth-check-dot{background:#269e5b!important}
.auth-form-meta a,.auth-new-foot a{color:#16864d!important}
.auth-new-form .auth-submit{background:linear-gradient(110deg,#16864d,#2eae68,#16864d)!important;background-size:200% 100%!important;box-shadow:0 10px 24px #16864d2b!important;border:0!important;transition:background-position .5s ease,transform .2s ease,box-shadow .3s ease!important}
.auth-new-form .auth-submit:hover{background-position:100% 0!important;box-shadow:0 14px 28px #16864d38!important;transform:translateY(-2px)!important}
.auth-new-divider{color:#8b9084!important}
.auth-new-divider:before,.auth-new-divider:after{background:#e5dfd1!important}
.auth-google-button{background:#fffdf8!important;border:1px solid #e5dfd1!important;color:#333b32!important;transition:background .2s ease,border-color .2s ease,transform .2s ease}
.auth-google-button:hover{background:#edf5eb!important;border-color:#afd3b4!important;transform:translateY(-1px)}
.auth-new-foot{color:#747b6e!important}
.auth-privacy-note{color:#8b9084!important}
.auth-new-bottom{color:#858b7e!important}
.auth-new-aside{background:radial-gradient(ellipse at 78% 18%,#a7dcb44d,transparent 36%),linear-gradient(145deg,#e8f2e7 0%,#dcebd8 48%,#f0e8d7 100%)!important;color:#202b22!important;overflow:hidden}
.auth-new-aside:before{opacity:.22!important;background-image:radial-gradient(#4d9d6c 0.7px,transparent .7px)!important}
.auth-aside-orbit{border-color:#43895c30!important}
.auth-orbit-one,.auth-orbit-two{animation:login-orbit 18s linear infinite}
.auth-orbit-two{animation-direction:reverse}
@keyframes login-orbit{to{transform:rotate(360deg)}}
.auth-aside-top{color:#477b58!important}
.auth-live-dot{background:#249b59!important;box-shadow:0 0 0 5px #249b591a!important;animation:login-pulse 2.5s ease-in-out infinite}
@keyframes login-pulse{50%{box-shadow:0 0 0 9px #249b590c!important}}
.auth-emblem{background:linear-gradient(145deg,#16864d,#105f39)!important;border:1px solid #ffffff9c!important;box-shadow:0 16px 38px #1d77432e!important}
.auth-emblem span{color:#fff!important}
.auth-emblem i{color:#d5edb9!important}
.auth-aside-label{color:#16864d!important}
.auth-aside-center h2{color:#202b22!important}
.auth-aside-center h2 em{background:linear-gradient(100deg,#16864d,#4aaf70,#b78b43);background-size:200% auto;background-clip:text;-webkit-background-clip:text;color:transparent!important;animation:login-text-flow 8s linear infinite}
.auth-aside-center>p{color:#5e6d60!important}
.auth-feature-list{border-color:#a9c9ad!important}
.auth-feature-list>div{border-color:#b7d1b8!important;transition:padding .25s ease,background .25s ease}
.auth-feature-list>div:hover{padding-left:9px;padding-right:9px;background:#ffffff70;border-radius:12px}
.auth-feature-icon{border-color:#9dc5a5!important;color:#16864d!important;background:#ffffff70}
.auth-feature-list b{color:#263c2c!important}
.auth-feature-list small{color:#68796a!important}
.auth-feature-arrow{color:#16864d!important}
.auth-aside-bottom{color:#5b8063!important}
.auth-aside-bottom span:nth-child(2){color:#b18742!important}
@media(max-width:900px){.auth-new-aside{display:none!important}}
@media(prefers-reduced-motion:reduce){.auth-new-shell,.auth-new-shell *{animation:none!important;transition:none!important}}
/* Full-screen success celebration: abstract kinetic objects, no red curtain */
#ns-dashboard-handoff{position:fixed;inset:0;z-index:99999;overflow:hidden;display:grid;place-items:center;background:radial-gradient(ellipse at 50% 48%,#203b31 0%,#101d1b 58%,#09110f 100%);color:#fff;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .25s ease,visibility .25s ease}
#ns-dashboard-handoff.active{opacity:1;visibility:visible}
.ns-handoff-scene{position:absolute;inset:0;overflow:hidden;perspective:900px}
.ns-handoff-object{position:absolute;left:50%;top:50%;width:clamp(28px,5vw,74px);aspect-ratio:1;border:1px solid #d6b66c99;background:linear-gradient(145deg,#d8bd7b55,#2ab87822);box-shadow:0 0 35px #6ed8a522,inset 0 0 20px #fff2;backdrop-filter:blur(5px);animation:ns-object-flight 1.8s cubic-bezier(.16,.8,.25,1) both}
.ns-handoff-object:nth-child(1){--x:-43vw;--y:-34vh;--r:210deg;animation-delay:0s;border-radius:18px}
.ns-handoff-object:nth-child(2){--x:39vw;--y:-31vh;--r:-145deg;animation-delay:.06s;border-radius:50%}
.ns-handoff-object:nth-child(3){--x:-38vw;--y:32vh;--r:125deg;animation-delay:.12s;clip-path:polygon(50% 0,100% 100%,0 100%)}
.ns-handoff-object:nth-child(4){--x:42vw;--y:30vh;--r:-220deg;animation-delay:.08s;border-radius:12px}
.ns-handoff-object:nth-child(5){--x:0;--y:-47vh;--r:90deg;animation-delay:.1s;width:22px;border-radius:50%}
.ns-handoff-object:nth-child(6){--x:0;--y:45vh;--r:-90deg;animation-delay:.14s;width:18px;border-radius:50%}
@keyframes ns-object-flight{0%{transform:translate(-50%,-50%) translate(var(--x),var(--y)) rotate(var(--r)) scale(.2);opacity:0}45%{opacity:1}100%{transform:translate(-50%,-50%) translate(0,0) rotate(0) scale(1);opacity:.8}}
.ns-handoff-center{position:relative;z-index:2;display:flex;flex-direction:column;align-items:center;text-align:center;padding:30px;opacity:0;transform:translateY(18px) scale(.9);animation:ns-success-pop .65s .35s cubic-bezier(.16,1,.3,1) forwards}
@keyframes ns-success-pop{to{opacity:1;transform:translateY(0) scale(1)}}
.ns-handoff-check{width:clamp(76px,11vw,112px);height:clamp(76px,11vw,112px);display:grid;place-items:center;border-radius:50%;border:1px solid #d7bd7a;background:linear-gradient(145deg,#2eaa70,#12613e);box-shadow:0 0 0 12px #d8bd7b12,0 0 70px #38d68a44;font-size:clamp(38px,6vw,58px);color:#fff}
.ns-handoff-center strong{margin-top:25px;font-size:clamp(30px,5vw,54px);font-weight:800;letter-spacing:-.055em}
.ns-handoff-center span{margin-top:10px;color:#c5d8cb;font-size:clamp(12px,1.6vw,16px);letter-spacing:.13em;text-transform:uppercase}
.ns-handoff-caption{margin-top:28px;color:#d5bd7c;font-size:11px;letter-spacing:.24em;text-transform:uppercase}
@media(prefers-reduced-motion:reduce){.ns-handoff-object,.ns-handoff-center{animation:none!important;opacity:1;transform:none}}
</style>

HTML;
require __DIR__ . '/../partials/head.php';
?>
<main class="auth-shell auth-new-shell">
  <section class="auth-new-main" aria-label="Sign in">
    <div class="auth-new-top">
      <a class="logo auth-new-logo" href="<?= e(url('index.php')) ?>">
        <span class="mark"><?= icon('heart', 22) ?></span>
        <span><b><?= e(cfg('brand.name')) ?></b><span><?= e(cfg('brand.suffix')) ?></span></span>
      </a>
      <a class="auth-back-link" href="<?= e(url('index.php')) ?>">Back to home <span aria-hidden="true">↗</span></a>
    </div>

    <div class="auth-new-content">
      <div class="auth-new-heading">
        <span class="auth-kicker"><i></i> YOUR NEET PREP SPACE</span>
        <h1>Welcome<br><em>back.</em></h1>
        <p>Pick up right where you left off. Your roadmap, practice and progress are waiting.</p>
      </div>

      <div class="auth-new-form-card">
        <div class="auth-form-heading">
          <div><span class="auth-form-step">STUDENT ACCESS</span><h2>Sign in to continue</h2></div>
          <span class="auth-secure-mark" aria-label="Secure sign in">✦</span>
        </div>

        <?php if ($ERR): ?><div class="alert err" role="alert"><?= e($ERR) ?></div><?php endif; ?>
        <?= flash_out('ok') ?>
        <?= flash_out('info', 'tip') ?>

        <form method="post" class="form auth-new-form" id="authForm" data-auth-mode="signin" autocomplete="on">
          <?= csrf_field() ?>
          <label for="loginEmail">Email address
            <input class="field" id="loginEmail" type="email" name="email" required value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="username" autofocus>
          </label>
          <label for="loginPassword">Password
            <input class="field" id="loginPassword" type="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
          </label>
          <div class="auth-form-meta">
            <span><i class="auth-check-dot"></i> Your progress stays saved</span>
            <a href="<?= e(url('portal/forgot.php')) ?>">Forgot password?</a>
          </div>
          <button class="btn btn-primary btn-block btn-lg auth-submit" type="submit">Continue to your dashboard <span aria-hidden="true">→</span></button>
        </form>
        <div id="firebaseStatus" class="alert tip" role="status" aria-live="polite" hidden></div>

        <?php if (firebase_enabled()): ?>
          <div class="divider auth-new-divider">or</div>
          <button class="btn btn-ghost btn-block auth-google-button" type="button" id="googleAuthButton"><?= icon('google', 20) ?> Continue with Google</button>
        <?php endif; ?>

        <?php if (registration_open()): ?>
          <p class="auth-new-foot">New to NEET Society? <a href="<?= e(url('portal/signup.php')) ?>">Create your free account <span aria-hidden="true">→</span></a></p>
        <?php else: ?>
          <p class="auth-new-foot auth-invite-note">Invite-only access · Need an account? Contact <?= e(cfg('support_email')) ?></p>
        <?php endif; ?>
      </div>
      <p class="auth-privacy-note">By signing in, you agree to use this portal for your own preparation.</p>
    </div>
    <div class="auth-new-bottom"><span>© <?= date('Y') ?> <?= e(cfg('brand.name')) ?><?= e(cfg('brand.suffix')) ?></span><span>Built for focused preparation.</span></div>
  </section>

  <aside class="auth-new-aside" aria-label="Your preparation journey">
    <div class="auth-aside-orbit auth-orbit-one"></div><div class="auth-aside-orbit auth-orbit-two"></div>
    <div class="auth-aside-top"><span class="auth-live-dot"></span> THE NEXT CHAPTER STARTS HERE</div>
    <div class="auth-aside-center">
      <div class="auth-emblem"><span>NS</span><i>✦</i></div>
      <span class="auth-aside-label">A smarter way to prepare</span>
      <h2>Small steps.<br><em>Big milestones.</em></h2>
      <p>Stay consistent with a clear roadmap, focused practice and a record of how far you’ve come.</p>
      <div class="auth-feature-list">
        <div><span class="auth-feature-icon">01</span><span><b>Structured roadmap</b><small>Know what to study next</small></span><span class="auth-feature-arrow">↗</span></div>
        <div><span class="auth-feature-icon">02</span><span><b>Focused practice</b><small>Build confidence question by question</small></span><span class="auth-feature-arrow">↗</span></div>
        <div><span class="auth-feature-icon">03</span><span><b>Progress that stays</b><small>Continue across your devices</small></span><span class="auth-feature-arrow">↗</span></div>
      </div>
    </div>
    <div class="auth-aside-bottom"><span>PREPARE WITH PURPOSE</span><span>✦</span><span>MOVE WITH CONFIDENCE</span></div>
  </aside>
</main>
<?php
require_once __DIR__ . '/../includes/firebase.php';
if (firebase_enabled()):
  $firebaseClientConfig = firebase_client_config();
?>
<script>window.NEET_FIREBASE_CONFIG = <?= json_encode($firebaseClientConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script type="module" src="<?= e(url('assets/js/firebase-auth.js')) ?>?v=4"></script>
<?php endif; ?>
<script>
(function(){
  function showHandoff(){
    if(document.getElementById('ns-dashboard-handoff'))return;
    var layer=document.createElement('div');
    layer.id='ns-dashboard-handoff';
    layer.setAttribute('role','status');
    layer.setAttribute('aria-live','polite');
    layer.innerHTML='<div class="ns-handoff-scene" aria-hidden="true"><i class="ns-handoff-object"></i><i class="ns-handoff-object"></i><i class="ns-handoff-object"></i><i class="ns-handoff-object"></i><i class="ns-handoff-object"></i><i class="ns-handoff-object"></i></div><div class="ns-handoff-center"><div class="ns-handoff-check">✓</div><strong>Login Successful</strong><span>Welcome to your NEET Society</span><div class="ns-handoff-caption">Preparing your dashboard</div></div>';
    document.body.appendChild(layer);
    requestAnimationFrame(function(){layer.classList.add('active')});
  }
  window.neetShowDashboardHandoff=showHandoff;
  var form=document.getElementById('authForm');
  if(!form||window.NEET_FIREBASE_CONFIG)return;
  /* Legacy PHP login: the server renders this handoff only after credentials succeed. */
})();
</script>
<?php if ($AUTH_REDIRECT): ?>
<script>
(function(){
  window.neetShowDashboardHandoff?.();
  window.setTimeout(function(){window.location.replace(<?= json_encode($AUTH_REDIRECT, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)},850);
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
