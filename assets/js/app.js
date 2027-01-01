/* Portal front-end behaviour: drawer, chapter sheet, quiz, small niceties. */
(function () {
  'use strict';
  const $ = (s, r) => (r || document).querySelector(s);
  const CSRF = window.CSRF || '';
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));

  /* ---------- side drawer ---------- */
  const drawer = $('#drawer');
  const open = () => drawer && drawer.classList.add('open');
  const close = () => drawer && drawer.classList.remove('open');
  $('#menuBtn') && $('#menuBtn').addEventListener('click', open);
  $$('[data-close]').forEach((b) => b.addEventListener('click', close));

  /* ---------- chapter bottom sheet ---------- */
  let sheetHost = null;
  function closeSheet() {
    if (!sheetHost) return;
    sheetHost.remove();
    sheetHost = null;
    document.body.style.overflow = '';
    if (location.hash.startsWith('#ch=') || location.hash.startsWith('#curriculum=')) history.replaceState(null, '', location.pathname + location.search);
  }
  async function openSheet(chapterId) {
    closeSheet();
    sheetHost = document.createElement('div');
    sheetHost.className = 'sheet-veil';
    sheetHost.innerHTML =
      '<div class="sheet" role="dialog" aria-modal="true"><div class="sheet-head"><h2>Loading chapter…</h2></div></div>';
    document.body.appendChild(sheetHost);
    document.body.style.overflow = 'hidden';
    try {
      const r = await fetch('chapter-modal.php?id=' + encodeURIComponent(chapterId), { credentials: 'same-origin' });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      sheetHost.innerHTML = await r.text();
      history.replaceState(null, '', '#ch=' + chapterId);
      wireSheet();
    } catch (err) {
      $('.sheet', sheetHost).innerHTML =
        '<div class="sheet-head"><h2>Could not load</h2></div><div class="sheet-body"><p class="muted">Refresh the page and try again.</p></div>';
    }
  }
  async function openCurriculumSheet(chapterKey, subjectSlug) {
    closeSheet();
    sheetHost = document.createElement('div');
    sheetHost.className = 'sheet-veil';
    sheetHost.innerHTML =
      '<div class="sheet" role="dialog" aria-modal="true"><div class="sheet-head"><h2>Loading chapter…</h2></div></div>';
    document.body.appendChild(sheetHost);
    document.body.style.overflow = 'hidden';
    try {
      const params = new URLSearchParams({ key: chapterKey, subject: subjectSlug });
      const r = await fetch('curriculum-chapter-modal.php?' + params.toString(), { credentials: 'same-origin' });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      sheetHost.innerHTML = await r.text();
      history.replaceState(null, '', '#curriculum=' + encodeURIComponent(chapterKey) + '&subject=' + encodeURIComponent(subjectSlug));
      wireSheet();
    } catch (err) {
      $('.sheet', sheetHost).innerHTML =
        '<div class="sheet-head"><h2>Could not load chapter</h2><button class="icon-btn" data-close-sheet aria-label="Close">×</button></div><div class="sheet-body"><p class="muted">Refresh the page and try again.</p></div>';
      wireSheet();
    }
  }

  function wireSheet() {
    if (!sheetHost) return;
    $$('[data-close-sheet]', sheetHost).forEach((b) => b.addEventListener('click', closeSheet));

    /* lecture selection */
    const hero = $('.video-hero', sheetHost);
    $$('[data-video]', sheetHost).forEach((row) =>
      row.addEventListener('click', function (ev) {
        if (ev.target.closest('a[data-noop]')) return;
        $$('[data-video]', sheetHost).forEach((r) => r.classList.remove('active'));
        this.classList.add('active');
        if (!hero) return;
        const img = $('img', hero);
        const t = $('.t', hero);
        const vid = this.dataset.video;
        if (vid && img) img.src = 'https://i.ytimg.com/vi/' + vid + '/hqdefault.jpg';
        if (t) t.textContent = this.dataset.title || t.textContent;
      })
    );

    /* embedded lesson player: keep the student inside NEET Society */
    $$('[data-play-video]', sheetHost).forEach((button) => {
      button.addEventListener('click', function () {
        const raw = this.dataset.videoUrl || '';
        let parsed;
        try { parsed = new URL(raw); } catch (_) { return; }
        if (!['www.youtube.com', 'youtube.com', 'm.youtube.com', 'youtu.be'].includes(parsed.hostname)) return;
        const videoId = parsed.hostname === 'youtu.be'
          ? parsed.pathname.split('/').filter(Boolean)[0]
          : parsed.searchParams.get('v');
        const listId = parsed.searchParams.get('list');
        if ((!videoId || !/^[A-Za-z0-9_-]{6,20}$/.test(videoId)) && (!listId || !/^PL[A-Za-z0-9_-]{8,}$/.test(listId))) return;
        const embed = videoId
          ? 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoId) + (listId ? '?list=' + encodeURIComponent(listId) : '?rel=0')
          : 'https://www.youtube-nocookie.com/embed/videoseries?list=' + encodeURIComponent(listId);
        const player = $('[data-site-player]', sheetHost);
        const frame = $('[data-site-video]', sheetHost);
        const title = $('[data-site-video-title]', sheetHost);
        if (!player || !frame) return;
        frame.src = embed + (embed.includes('?') ? '&' : '?') + 'autoplay=1&rel=0&controls=0&playsinline=1&iv_load_policy=3&disablekb=0&vq=small&enablejsapi=1&origin=' + encodeURIComponent(location.origin);
        if (window.YT && window.YT.Player) {
          try { if (window.nsYtPlayer) window.nsYtPlayer.destroy(); } catch (_) {}
          window.nsYtPlayer = new YT.Player(frame, { events: { onReady: function (event) {
            const root = $('[data-site-player]', sheetHost);
            const play = $('[data-ns-play]', root), seek = $('[data-ns-seek]', root), vol = $('[data-ns-volume]', root), mute = $('[data-ns-mute]', root), speed = $('[data-ns-speed]', root), full = $('[data-ns-fullscreen]', root), time = $('[data-ns-time]', root);
            play.onclick = () => event.target.getPlayerState() === 1 ? event.target.pauseVideo() : event.target.playVideo();
            const back = $('[data-ns-back]', root), forward = $('[data-ns-forward]', root);
            if (back) back.onclick = () => event.target.seekTo(Math.max(0, event.target.getCurrentTime() - 15), true);
            if (forward) forward.onclick = () => event.target.seekTo(Math.min(event.target.getDuration() || 0, event.target.getCurrentTime() + 15), true);
            vol.oninput = () => event.target.setVolume(Number(vol.value));
            mute.onclick = () => { event.target.isMuted() ? event.target.unMute() : event.target.mute(); mute.textContent = event.target.isMuted() ? '🔊' : '🔇'; };
            speed.onchange = () => event.target.setPlaybackRate(Number(speed.value));
            seek.oninput = () => { const d = event.target.getDuration(); if (d) event.target.seekTo(d * Number(seek.value) / 1000, true); };
            full.onclick = () => { const box = root.querySelector('.site-video-player-frame'); if (!document.fullscreenElement) box.requestFullscreen?.(); else document.exitFullscreen?.(); };
            event.target.setVolume(80);
            window.nsPlayerTicker && clearInterval(window.nsPlayerTicker);
            window.nsPlayerTicker = setInterval(() => {
              if (!root.isConnected) { clearInterval(window.nsPlayerTicker); return; }
              const d = event.target.getDuration() || 0, t = event.target.getCurrentTime() || 0;
              const fmt = n => Math.floor(n / 60) + ':' + String(Math.floor(n % 60)).padStart(2, '0');
              time.textContent = fmt(t) + ' / ' + fmt(d);
              if (!seek.matches(':active')) seek.value = d ? String(Math.round(t / d * 1000)) : '0';
              play.textContent = event.target.getPlayerState() === 1 ? 'Ⅱ' : '▶';
            }, 500);
          } } });
        } else {
          const api = document.createElement('script'); api.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(api);
          const previous = window.onYouTubeIframeAPIReady;
          window.onYouTubeIframeAPIReady = function () { if (typeof previous === 'function') previous(); if (window.nsYtPlayer) window.nsYtPlayer.destroy(); window.nsYtPlayer = new YT.Player(frame, { events: { onReady: function (event) {
            const root = $('[data-site-player]', sheetHost);
            const play = $('[data-ns-play]', root), seek = $('[data-ns-seek]', root), vol = $('[data-ns-volume]', root), mute = $('[data-ns-mute]', root), speed = $('[data-ns-speed]', root), full = $('[data-ns-fullscreen]', root), time = $('[data-ns-time]', root);
            play.onclick = () => event.target.getPlayerState() === 1 ? event.target.pauseVideo() : event.target.playVideo();
            const back = $('[data-ns-back]', root), forward = $('[data-ns-forward]', root);
            if (back) back.onclick = () => event.target.seekTo(Math.max(0, event.target.getCurrentTime() - 15), true);
            if (forward) forward.onclick = () => event.target.seekTo(Math.min(event.target.getDuration() || 0, event.target.getCurrentTime() + 15), true);
            vol.oninput = () => event.target.setVolume(Number(vol.value));
            mute.onclick = () => { event.target.isMuted() ? event.target.unMute() : event.target.mute(); mute.textContent = event.target.isMuted() ? '🔊' : '🔇'; };
            speed.onchange = () => event.target.setPlaybackRate(Number(speed.value));
            seek.oninput = () => { const d = event.target.getDuration(); if (d) event.target.seekTo(d * Number(seek.value) / 1000, true); };
            full.onclick = () => { const box = root.querySelector('.site-video-player-frame'); if (!document.fullscreenElement) box.requestFullscreen?.(); else document.exitFullscreen?.(); };
            event.target.setVolume(80);
            window.nsPlayerTicker && clearInterval(window.nsPlayerTicker);
            window.nsPlayerTicker = setInterval(() => { if (!root.isConnected) { clearInterval(window.nsPlayerTicker); return; } const d=event.target.getDuration()||0,t=event.target.getCurrentTime()||0,fmt=n=>Math.floor(n/60)+':'+String(Math.floor(n%60)).padStart(2,'0');time.textContent=fmt(t)+' / '+fmt(d);if(!seek.matches(':active'))seek.value=d?String(Math.round(t/d*1000)):'0';play.textContent=event.target.getPlayerState()===1?'Ⅱ':'▶';},500);
          } } }); };
        }
        if (title) title.textContent = this.querySelector('b')?.textContent || 'Physics lecture';
        player.hidden = false;
        $$('[data-play-video]', sheetHost).forEach((item) => item.classList.toggle('active', item === this));
        player.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });
    const stopVideo = $('[data-stop-video]', sheetHost);
    if (stopVideo) stopVideo.addEventListener('click', function () {
      const frame = $('[data-site-video]', sheetHost);
      const player = $('[data-site-player]', sheetHost);
      try { if (window.nsYtPlayer) window.nsYtPlayer.destroy(); } catch (_) {}
      window.nsYtPlayer = null;
      if (window.nsPlayerTicker) clearInterval(window.nsPlayerTicker);
      if (frame) frame.src = '';
      if (player) player.hidden = true;
      $$('[data-play-video]', sheetHost).forEach((item) => item.classList.remove('active'));
    });

    /* mark as done */
    const done = $('[data-done]', sheetHost);
    done &&
      done.addEventListener('click', function () {
        const id = this.dataset.id;
        const state = this.getAttribute('data-done') !== '1';
        fetch('api.php?do=toggle-done', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'csrf=' + encodeURIComponent(CSRF) + '&chapter_id=' + encodeURIComponent(id) + '&value=' + (state ? 1 : 0),
        })
          .then((r) => r.json())
          .then((d) => {
            this.setAttribute('data-done', state ? '1' : '0');
            this.classList.toggle('on', state);
            $('.dl', this).textContent = state ? 'Completed' : 'Mark as done';
            if (d && typeof d.pct === 'number') {
              const card = document.querySelector('[data-subject-card="' + d.subject_id + '"]');
              if (card) {
                card.querySelector('.pct-label').textContent = d.pct + '%';
                card.querySelector('.done-label').textContent = d.done + ' of ' + d.total + ' chapters done';
                card.querySelector('.bar > i').style.width = d.pct + '%';
                card.querySelector('.bar').style.setProperty('--c', card.style.getPropertyValue('--c'));
              }
            }
          })
          .catch(() => {});
      });

    /* notes toggle */
    $$('[data-note-toggle]', sheetHost).forEach((b) =>
      b.addEventListener('click', function () {
        const el = document.getElementById(this.dataset.noteToggle);
        if (!el) return;
        el.classList.toggle('hide');
        this.textContent = el.classList.contains('hide') ? 'Read these notes' : 'Hide notes';
      })
    );
  }
  document.addEventListener('click', function (e) {
    const curriculum = e.target.closest('[data-open-curriculum]');
    if (curriculum) {
      e.preventDefault();
      openCurriculumSheet(curriculum.dataset.openCurriculum, curriculum.dataset.subject);
      return;
    }
    const t = e.target.closest('[data-open-chapter]');
    if (t) {
      e.preventDefault();
      openSheet(t.dataset.openChapter);
      return;
    }
    if (sheetHost && (e.target.classList.contains('sheet-veil') || e.target.dataset.closeSheet !== undefined)) closeSheet();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSheet();
  });
  const hash = location.hash.match(/^#ch=(\d+)$/);
  if (hash) openSheet(hash[1]);
  window.JS_openChapter = openSheet;

  /* ---------- quiz ---------- */
  const quiz = $('#quiz');
  if (quiz) {
    const total = +quiz.dataset.total;
    const csrf = quiz.dataset.csrf;
    const state = { answers: JSON.parse(quiz.dataset.answers || '{}'), cur: +(quiz.dataset.start || 0) };
    const qs = $$('.q-item', quiz);

    function paint() {
      qs.forEach((q, i) => q.classList.toggle('hide', i !== state.cur));
      $('#qpos').textContent = Math.min(state.cur + 1, total) + ' / ' + total;
      const qc = $('#qcount'); if (qc) qc.textContent = Object.keys(state.answers).length;
      $('#qbar').style.width = ((state.cur + 1) / total) * 100 + '%';
      $$('#qgrid button').forEach((b, i) => {
        b.classList.toggle('cur', i === state.cur);
        b.classList.toggle('done', state.answers[i] !== undefined);
      });
      const ans = state.answers[state.cur];
      $$('.opt', qs[state.cur]).forEach((o) => o.classList.toggle('sel', +o.dataset.i === ans));
      $('#prevBtn').disabled = state.cur === 0;
      $('#nextBtn').textContent = state.cur === total - 1 ? 'Review & submit' : 'Save & next';
    }
    quiz.addEventListener('click', function (e) {
      const opt = e.target.closest('.opt');
      if (opt) {
        state.answers[state.cur] = +opt.dataset.i;
        const cur = state.cur;
        setTimeout(function () {
          if (cur < total - 1) { state.cur++; paint(); } else { paint(); }
        }, 160);
        paint();
        return;
      }
      const jump = e.target.closest('[data-jump]');
      if (jump) { state.cur = +jump.dataset.jump; paint(); return; }
      if (e.target.closest('#prevBtn')) { state.cur = Math.max(0, state.cur - 1); paint(); return; }
      if (e.target.closest('#nextBtn')) {
        if (state.cur < total - 1) { state.cur++; paint(); } else { $('#submitQuiz').classList.remove('hide'); paint(); }
        return;
      }
    });
    $('#submitQuiz').addEventListener('click', function () {
      const unanswered = qs.length - Object.keys(state.answers).length;
      if (unanswered > 0 && !confirm(unanswered + ' question' + (unanswered > 1 ? 's are' : ' is') + ' unanswered. Submit anyway?')) return;
      this.disabled = true;
      this.textContent = 'Evaluating…';
      fetch('api.php?do=submit-attempt', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'csrf=' + encodeURIComponent(csrf) +
              '&chapter_id=' + encodeURIComponent(quiz.dataset.chapter) +
              '&answers=' + encodeURIComponent(JSON.stringify(state.answers)) +
              '&seconds=' + encodeURIComponent(Math.round((Date.now() - START) / 1000)) +
              '&ids=' + encodeURIComponent(quiz.dataset.ids),
      })
        .then((r) => r.json())
        .then((d) => { if (d && d.redirect) location.href = d.redirect; })
        .catch(() => { this.disabled = false; this.textContent = 'Submit — see score'; });
    });
    var START = Date.now();
    paint();
  }

  /* ---------- reveal on scroll (landing) ---------- */
  const io = 'IntersectionObserver' in window
    ? new IntersectionObserver((es) => es.forEach((en) => en.isIntersecting && (en.target.style.opacity = 1, en.target.style.transform = 'none', io.unobserve(en.target))), { threshold: 0.12 })
    : null;
  const noMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  $$('.reveal').forEach((el) => {
    if (!io || noMotion) return;
    el.style.opacity = 0;
    el.style.transform = 'translateY(18px)';
    el.style.transition = 'opacity .55s ease, transform .55s ease';
    io.observe(el);
  });

  /* ---------- generic: auto-submit filters, confirm destructive ---------- */
  $$('[data-confirm]').forEach((f) => f.addEventListener('submit', function (e) {
    if (!confirm(this.dataset.confirm)) e.preventDefault();
  }));
  $$('.field[data-autosubmit]').forEach((f) => f.addEventListener('change', () => f.form.submit()));
})();
