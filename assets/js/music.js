/* Jejak Hiroz — pemutar musik latar (file audio atau YouTube).
   Posisi lagu & pilihan putar/jeda disimpan di localStorage agar lanjut saat pindah halaman. */
(() => {
  const root = document.getElementById('musicPlayer');
  if (!root) return;
  const KEY = 'hz_music';
  const $ = (s) => root.querySelector(s);
  const stEl = $('#mpState'), vol = $('#mpVol'), btn = $('#mpToggle'), mute = $('#mpMute');
  const type = root.dataset.type;
  const srcId = type === 'youtube' ? 'yt:' + root.dataset.vid : root.dataset.src;

  let st = {};
  try { st = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (_) {}
  if (st.src !== srcId) st = { src: srcId, t: 0, on: true, vol: 55 };   // lagu berbeda: mulai dari awal
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(st)); } catch (_) {} };

  let want = st.on !== false;          // pengguna ingin musik menyala
  let playing = false, resumeAfterVideo = false, a = null;

  const ui = () => {
    root.classList.toggle('is-playing', playing);
    root.classList.toggle('needs-tap', want && !playing);
    root.classList.toggle('is-muted', st.vol === 0);
    if (!root.classList.contains('has-error')) {
      stEl.textContent = playing ? 'Sedang diputar' : (want ? 'Ketuk untuk memutar' : 'Dijeda');
    }
  };
  const set = (p) => { playing = p; if (p) disarm(); ui(); };

  /* ---- Adapter file audio ---- */
  const mkFile = () => {
    const au = new Audio(root.dataset.src);
    au.loop = true; au.preload = 'auto'; au.volume = st.vol / 100;
    au.addEventListener('loadedmetadata', () => { if (st.t > 0 && st.t < au.duration - 1) au.currentTime = st.t; }, { once: true });
    au.addEventListener('playing', () => set(true));
    au.addEventListener('pause', () => set(false));
    return {
      play: () => { const r = au.play(); if (r && r.catch) r.catch(() => set(false)); },
      pause: () => au.pause(),
      vol: (v) => { au.volume = v / 100; },
      time: () => au.currentTime,
    };
  };

  /* ---- Adapter YouTube (pemutar tersembunyi) ---- */
  const mkYT = () => {
    let pl = null, ready = false, pending = false;
    const init = () => {
      pl = new YT.Player('ytHolder', {
        width: '200', height: '200', videoId: root.dataset.vid,
        playerVars: { autoplay: 0, controls: 0, loop: 1, playlist: root.dataset.vid, playsinline: 1, rel: 0, modestbranding: 1, start: Math.floor(st.t) || 0 },
        events: {
          onReady() { ready = true; pl.setVolume(st.vol); if (pending || want) pl.playVideo(); },
          onStateChange(e) { set(e.data === 1); },
          onError() { root.classList.add('has-error'); stEl.textContent = 'Video tidak bisa disematkan'; },
        },
      });
    };
    if (window.YT && YT.Player) init();
    else { window.onYouTubeIframeAPIReady = init; const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s); }
    return {
      play: () => { if (ready) pl.playVideo(); else pending = true; },
      pause: () => { pending = false; if (ready) pl.pauseVideo(); },
      vol: (v) => { if (ready) pl.setVolume(v); },
      time: () => (ready && pl.getCurrentTime ? pl.getCurrentTime() : st.t),
    };
  };

  /* ---- Mulai otomatis; bila diblokir browser, mulai pada interaksi pertama ---- */
  const events = ['pointerdown', 'keydown', 'touchstart'];
  const gesture = (e) => { if (e.target instanceof Node && root.contains(e.target)) return; if (want && !playing) a.play(); };
  const arm = () => events.forEach((n) => addEventListener(n, gesture, { passive: true }));
  const disarm = () => events.forEach((n) => removeEventListener(n, gesture));

  a = type === 'youtube' ? mkYT() : mkFile();
  vol.value = st.vol;
  ui();
  if (want) { a.play(); arm(); }

  btn.addEventListener('click', () => {
    if (playing) { want = false; st.on = false; a.pause(); }
    else { want = true; st.on = true; a.play(); }
    save(); ui();
  });
  vol.addEventListener('input', () => { st.vol = +vol.value; a.vol(st.vol); save(); ui(); });
  mute.addEventListener('click', () => {
    if (st.vol > 0) { st.prev = st.vol; st.vol = 0; } else { st.vol = st.prev || 55; }
    vol.value = st.vol; a.vol(st.vol); save(); ui();
  });

  // Jeda otomatis saat video dibuka, lanjut saat ditutup
  addEventListener('hz:music-pause', () => { resumeAfterVideo = playing; if (playing) a.pause(); });
  addEventListener('hz:music-resume', () => { if (resumeAfterVideo && want) a.play(); resumeAfterVideo = false; });

  setInterval(() => { if (playing) { st.t = a.time(); save(); } }, 1000);
  addEventListener('pagehide', () => { if (playing) { st.t = a.time(); save(); } });
})();
