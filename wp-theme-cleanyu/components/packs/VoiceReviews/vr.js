(function () {
  'use strict';
  var root = document.querySelector('.yc-vr[data-list]');
  if (!root || root.getAttribute('data-ready')) { return; }
  root.setAttribute('data-ready', '1');

  var list = [];
  try { list = JSON.parse(root.getAttribute('data-list')) || []; } catch (e) { list = []; }
  if (!list.length) { return; }

  var pp = root.querySelector('.yc-vr__pp');
  var who = root.querySelector('.yc-vr__who');
  var track = root.querySelector('.yc-vr__track');
  var fill = root.querySelector('.yc-vr__track i');
  var time = root.querySelector('.yc-vr__t');
  var idx = 0;
  var audio = null;
  if (list.length < 2) { root.classList.add('is-single'); }

  function fmt(s) {
    s = Math.max(0, Math.floor(s || 0));
    return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
  }
  function esc(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }
  function show() {
    var v = list[idx];
    var meta = [v.place, v.service].filter(Boolean).join(' · ');
    who.innerHTML = esc(v.name) + (meta ? ' <span>· ' + esc(meta) + '</span>' : '') + (list.length > 1 ? ' <span>· ' + (idx + 1) + ' من ' + list.length + '</span>' : '');
    fill.style.width = '0';
    time.textContent = '0:00' + (v.dur ? ' / ' + v.dur : '');
  }
  function setPlaying(on) {
    root.classList.toggle('is-playing', on);
    pp.setAttribute('aria-pressed', on ? 'true' : 'false');
    pp.setAttribute('aria-label', on ? 'إيقاف مؤقت' : 'تشغيل');
  }
  function stop() {
    if (audio) { audio.pause(); }
    root.classList.remove('is-on');
    setPlaying(false);
    pp.setAttribute('aria-label', 'استمع إلى آراء العملاء');
  }
  function ensure() {
    if (audio) { return audio; }
    audio = new Audio();
    audio.preload = 'none';
    audio.addEventListener('play', function () { setPlaying(true); });
    audio.addEventListener('pause', function () { setPlaying(false); });
    audio.addEventListener('timeupdate', function () {
      var d = audio.duration;
      if (d && isFinite(d)) {
        fill.style.width = (audio.currentTime / d * 100) + '%';
        time.textContent = fmt(audio.currentTime) + ' / ' + fmt(d);
      }
    });
    audio.addEventListener('ended', function () {
      if (idx < list.length - 1) { go(idx + 1); } else { idx = 0; stop(); }
    });
    audio.addEventListener('error', function () {
      if (idx < list.length - 1) { go(idx + 1); } else { stop(); }
    });
    return audio;
  }
  function go(k) {
    ensure();
    idx = (k + list.length) % list.length;
    audio.src = list[idx].src;
    show();
    root.classList.add('is-on');
    var p = audio.play();
    if (p && p.catch) { p.catch(function () { setPlaying(false); }); }
  }

  pp.addEventListener('click', function () {
    if (!root.classList.contains('is-on')) { go(idx); return; }
    if (audio.paused) { audio.play(); } else { audio.pause(); }
  });
  var prev = root.querySelector('[data-vr=prev]');
  var next = root.querySelector('[data-vr=next]');
  if (prev) { prev.addEventListener('click', function () { go(idx - 1); }); }
  if (next) { next.addEventListener('click', function () { go(idx + 1); }); }

  // التقديم بالضغط على الشريط (يبدأ من اليمين)
  track.addEventListener('click', function (e) {
    if (!audio || !audio.duration || !isFinite(audio.duration)) { return; }
    var r = track.getBoundingClientRect();
    var f = Math.min(1, Math.max(0, (r.right - e.clientX) / r.width));
    audio.currentTime = f * audio.duration;
  });

  /* ---------- شارك تجربتك ---------- */
  var share = root.querySelector('.yc-vr__share');
  var dlg = null;
  var lastFocus = null;
  function closeDlg() {
    if (!dlg) { return; }
    dlg.hidden = true;
    document.removeEventListener('keydown', onKey);
    if (lastFocus) { lastFocus.focus(); }
  }
  function onKey(e) { if (e.key === 'Escape') { closeDlg(); } }
  if (share) {
    share.addEventListener('click', function () {
      lastFocus = share;
      if (!dlg) {
        dlg = document.createElement('div');
        dlg.className = 'yc-vs';
        dlg.setAttribute('role', 'dialog');
        dlg.setAttribute('aria-modal', 'true');
        dlg.setAttribute('aria-labelledby', 'yc-vs-h');
        var wa = root.getAttribute('data-wa') || '';
        var msg = root.getAttribute('data-msg') || '';
        dlg.innerHTML = '<div class="yc-vs__box">'
          + '<button type="button" class="yc-vs__x" aria-label="إغلاق">✕</button>'
          + '<span class="yc-vs__ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="2.5" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3.5"/></svg></span>'
          + '<h3 id="yc-vs-h">' + esc(root.getAttribute('data-share-title')) + '</h3>'
          + '<p>' + esc(root.getAttribute('data-share-text')) + '</p>'
          + (wa ? '<a class="yc-vs__wa" href="https://wa.me/' + esc(wa) + '?text=' + encodeURIComponent(msg) + '" target="_blank" rel="noopener"><svg viewBox="0 0 448 512" aria-hidden="true"><path d="M380.9 97.1A222 222 0 0 0 224 32C101.5 32 1.9 131.6 1.9 254c0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9A222 222 0 0 0 224 476h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.3-156.9z"/></svg>' + esc(root.getAttribute('data-share-btn')) + '</a>' : '')
          + '</div>';
        document.body.appendChild(dlg);
        dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.closest('.yc-vs__x')) { closeDlg(); } });
      }
      dlg.hidden = false;
      document.addEventListener('keydown', onKey);
      var f = dlg.querySelector('.yc-vs__wa') || dlg.querySelector('.yc-vs__x');
      if (f) { f.focus(); }
    });
  }
})();
