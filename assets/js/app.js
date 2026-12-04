/* Jejak Kegiatan — interaksi dasar aplikasi */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];

  // Sidebar (mobile)
  const sb = $('#sidebar'), scrim = $('#scrim'), btn = $('#menuBtn');
  const toggle = (open) => { sb.classList.toggle('is-open', open); scrim.classList.toggle('is-open', open); };
  btn?.addEventListener('click', () => toggle(!sb.classList.contains('is-open')));
  scrim?.addEventListener('click', () => toggle(false));

  // Toast: tutup manual / otomatis
  $$('.toast').forEach((t) => {
    const close = () => { t.classList.add('is-leaving'); setTimeout(() => t.remove(), 300); };
    $('.toast-x', t)?.addEventListener('click', close);
    setTimeout(close, 4500);
  });

  // Dialog konfirmasi hapus
  const dlg = $('#confirmDialog');
  let pendingForm = null;
  $$('form[data-confirm]').forEach((f) => {
    f.addEventListener('submit', (e) => {
      if (f.dataset.ok === '1') return;
      e.preventDefault();
      pendingForm = f;
      $('#confirmText').textContent = f.dataset.confirm;
      dlg.showModal();
    });
  });
  $('#confirmNo')?.addEventListener('click', () => dlg.close());
  $('#confirmYes')?.addEventListener('click', () => {
    if (pendingForm) { pendingForm.dataset.ok = '1'; pendingForm.submit(); }
  });
  dlg?.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });

  // Lightbox foto
  const lb = $('#lightbox');
  $$('[data-zoom]').forEach((img) => img.addEventListener('click', () => {
    $('img', lb).src = img.src; lb.hidden = false;
  }));
  const closeLb = () => { lb.hidden = true; };
  lb?.addEventListener('click', closeLb);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { closeLb(); toggle(false); } });

  // Pratinjau & drag-drop foto
  const input = $('#fotoInput'), dz = $('#dropzone');
  if (input) {
    const img = document.getElementById(input.dataset.preview);
    const show = () => {
      const f = input.files[0];
      if (!f) return;
      if (f.size > 3 * 1024 * 1024) { alert('Ukuran foto maksimal 3 MB.'); input.value = ''; return; }
      img.src = URL.createObjectURL(f); img.hidden = false;
      $('.dz-hint', dz).hidden = true;
    };
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach((ev) => dz.addEventListener(ev, () => dz.classList.add('is-drag')));
    ['dragleave', 'drop'].forEach((ev) => dz.addEventListener(ev, () => dz.classList.remove('is-drag')));
  }
  /* ====== Animasi dashboard ====== */
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Hitung naik pada angka
  const countUp = (el) => {
    const target = +el.dataset.count || 0;
    if (reduce || target === 0) { el.textContent = target; return; }
    const dur = 1300, t0 = performance.now();
    const step = (t) => {
      const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      el.textContent = Math.round(target * e);
      if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };

  // Muncul bertahap saat terlihat
  const io = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => {
    entries.forEach((en) => {
      if (!en.isIntersecting) return;
      const el = en.target; io.unobserve(el);
      el.classList.add('in');
      setTimeout(() => el.classList.add('done'), 1500);
      $$('[data-count]', el).forEach(countUp);
    });
  }, { threshold: .12 }) : null;
  $$('.rv').forEach((el) => io ? io.observe(el) : el.classList.add('in'));
  $$('[data-count]').forEach((el) => { if (!el.closest('.rv')) countUp(el); });

  // Salju es berkilau di hero
  $$('.hero-canvas').forEach((cv) => {
    if (reduce) return;
    const ctx = cv.getContext('2d'), host = cv.parentElement;
    let w, h, dpr, flakes = [], run = true;
    const make = () => ({
      x: Math.random() * w, y: Math.random() * h, r: (Math.random() * 2.2 + .6) * dpr,
      vy: (Math.random() * .35 + .12) * dpr, sw: Math.random() * 6.28, sp: Math.random() * .02 + .008,
      tw: Math.random() * 6.28, star: Math.random() < .16,
    });
    const size = () => {
      dpr = Math.min(devicePixelRatio || 1, 2);
      w = cv.width = host.clientWidth * dpr; h = cv.height = host.clientHeight * dpr;
      flakes = Array.from({ length: Math.round(Math.min(70, host.clientWidth / 14)) }, make);
    };
    size(); addEventListener('resize', size);
    new IntersectionObserver((e) => { run = e[0].isIntersecting; if (run) loop(); }).observe(host);
    const loop = () => {
      if (!run) return;
      ctx.clearRect(0, 0, w, h);
      flakes.forEach((f) => {
        f.y += f.vy; f.sw += f.sp; f.tw += .05; f.x += Math.sin(f.sw) * .35 * dpr;
        if (f.y > h + 8) { f.y = -8; f.x = Math.random() * w; }
        const a = .35 + .4 * Math.abs(Math.sin(f.tw));
        if (f.star) {
          const s = f.r * 3.2;
          ctx.strokeStyle = `rgba(215,232,255,${a})`; ctx.lineWidth = dpr * .9;
          ctx.beginPath(); ctx.moveTo(f.x - s, f.y); ctx.lineTo(f.x + s, f.y); ctx.moveTo(f.x, f.y - s); ctx.lineTo(f.x, f.y + s); ctx.stroke();
        } else {
          ctx.fillStyle = `rgba(215,232,255,${a * .9})`;
          ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, 6.283); ctx.fill();
        }
      });
      requestAnimationFrame(loop);
    };
    loop();
  });

  // Pratinjau langsung pengaturan teks
  $$('[data-bind]').forEach((inp) => {
    const targets = inp.dataset.bind.split(',').map((q) => $(q.trim())).filter(Boolean);
    const upd = () => targets.forEach((t) => { t.textContent = inp.value.trim() || inp.placeholder; });
    inp.addEventListener('input', upd);
  });

  // Pratinjau foto profil
  const av = $('#avatarInput');
  if (av) av.addEventListener('change', () => {
    const f = av.files[0]; if (!f) return;
    if (f.size > 2 * 1024 * 1024) { alert('Ukuran foto profil maksimal 2 MB.'); av.value = ''; return; }
    const img = $('#avatarImg'); img.src = URL.createObjectURL(f); img.hidden = false;
    $('#avatarInit').hidden = true;
  });
  /* ====== Pemutar video (YouTube / TikTok) ====== */
  const vd = $('#videoDialog');
  if (vd) {
    const stage = $('#vdStage');
    const openVideo = (b) => {
      const tt = b.dataset.platform === 'tiktok';
      stage.className = 'vdlg-stage ' + (tt ? 'is-tt' : 'is-yt');
      const f = document.createElement('iframe');
      f.src = b.dataset.embed; f.title = b.dataset.title; f.allowFullscreen = true;
      f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      f.referrerPolicy = 'strict-origin-when-cross-origin';
      stage.replaceChildren(f);
      $('#vdTitle').textContent = b.dataset.title;
      $('#vdPlat').textContent = tt ? 'TikTok' : 'YouTube';
      $('#vdOpen').href = b.dataset.url;
      window.dispatchEvent(new Event('hz:music-pause'));
      vd.showModal();
    };
    $$('[data-video]').forEach((b) => b.addEventListener('click', () => openVideo(b)));
    $('#vdClose').addEventListener('click', () => vd.close());
    vd.addEventListener('click', (e) => { if (e.target === vd) vd.close(); });
    vd.addEventListener('close', () => { stage.replaceChildren(); window.dispatchEvent(new Event('hz:music-resume')); });
    const auto = $('[data-autoplay]'); if (auto) setTimeout(() => openVideo(auto), 350);
  }

  // Deteksi platform saat menempel link
  const vu = $('#vidUrl'), vdet = $('#vidDetect');
  if (vu && vdet) {
    const check = () => {
      const v = vu.value.trim();
      vdet.className = 'detect';
      if (!v) { vdet.textContent = 'Tempel link, platform akan dikenali otomatis.'; return; }
      if (/(youtube\.com|youtu\.be|youtube-nocookie\.com)/i.test(v)) { vdet.textContent = 'YouTube terdeteksi'; vdet.classList.add('ok'); }
      else if (/tiktok\.com/i.test(v)) { vdet.textContent = 'TikTok terdeteksi'; vdet.classList.add('ok'); }
      else { vdet.textContent = 'Platform belum dikenali. Gunakan link YouTube atau TikTok.'; vdet.classList.add('warn'); }
    };
    vu.addEventListener('input', check); check();
  }

  // Pratinjau foto login yang baru dipilih
  $$('[data-pvimg]').forEach((inp) => inp.addEventListener('change', () => {
    const f = inp.files[0]; if (!f) return;
    if (f.size > 3 * 1024 * 1024) { alert('Ukuran foto maksimal 3 MB.'); inp.value = ''; return; }
    const u = `url("${URL.createObjectURL(f)}")`;
    inp.dataset.pvimg.split(',').forEach((q) => { const t = $(q.trim()); if (t) { t.style.backgroundImage = u; } });
  }));
})();
