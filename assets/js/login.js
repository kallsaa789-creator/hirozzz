/* Jejak Kegiatan — animasi halaman masuk/daftar */
(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ----- Tampilkan/sembunyikan password -----
  document.querySelectorAll('[data-reveal]').forEach((b) => {
    b.addEventListener('click', () => {
      const i = document.getElementById(b.dataset.reveal);
      i.type = i.type === 'password' ? 'text' : 'password';
    });
  });

  // ----- Isi cepat akun demo -----
  document.querySelectorAll('[data-fill]').forEach((c) => {
    c.addEventListener('click', () => {
      const [u, p] = c.dataset.fill.split('|');
      document.getElementById('username').value = u;
      document.getElementById('password').value = p;
      document.getElementById('password').focus();
    });
  });

  // ----- Parallax polaroid mengikuti kursor -----
  const stage = document.getElementById('polaroids');
  if (stage && !reduce) {
    const items = [...stage.querySelectorAll('.polaroid')];
    addEventListener('mousemove', (e) => {
      const x = e.clientX / innerWidth - 0.5, y = e.clientY / innerHeight - 0.5;
      items.forEach((el) => {
        const d = +el.dataset.depth || 20;
        el.style.translate = `${(-x * d).toFixed(1)}px ${(-y * d).toFixed(1)}px`;
      });
    });
  }

  // ----- Jaringan titik cahaya (canvas) -----
  const cv = document.getElementById('bgCanvas');
  if (!cv || reduce) return;
  const ctx = cv.getContext('2d');
  let w, h, dpr, pts = [];
  const mouse = { x: -999, y: -999 };

  const resize = () => {
    dpr = Math.min(devicePixelRatio || 1, 2);
    w = cv.width = innerWidth * dpr; h = cv.height = innerHeight * dpr;
    cv.style.width = innerWidth + 'px'; cv.style.height = innerHeight + 'px';
    const n = Math.round(Math.min(110, (innerWidth * innerHeight) / 16000));
    pts = Array.from({ length: n }, () => ({
      x: Math.random() * w, y: Math.random() * h,
      vx: (Math.random() - .5) * .35 * dpr, vy: (Math.random() - .5) * .35 * dpr,
      r: (Math.random() * 1.6 + .6) * dpr,
    }));
  };
  addEventListener('resize', resize);
  addEventListener('mousemove', (e) => { mouse.x = e.clientX * dpr; mouse.y = e.clientY * dpr; });
  addEventListener('mouseleave', () => { mouse.x = mouse.y = -999; });

  const link = 150 * (devicePixelRatio > 1 ? 1.5 : 1);
  const tick = () => {
    ctx.clearRect(0, 0, w, h);
    for (let i = 0; i < pts.length; i++) {
      const p = pts[i];
      p.x += p.vx; p.y += p.vy;
      if (p.x < 0 || p.x > w) p.vx *= -1;
      if (p.y < 0 || p.y > h) p.vy *= -1;

      // dorongan lembut dari kursor
      const dx = p.x - mouse.x, dy = p.y - mouse.y, md = Math.hypot(dx, dy);
      if (md < 140 * dpr) { p.x += (dx / md) * 1.2; p.y += (dy / md) * 1.2; }

      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, 6.283);
      ctx.fillStyle = 'rgba(190,212,255,.75)';
      ctx.fill();

      for (let j = i + 1; j < pts.length; j++) {
        const q = pts[j], d = Math.hypot(p.x - q.x, p.y - q.y);
        if (d < link) {
          ctx.strokeStyle = `rgba(120,160,255,${(1 - d / link) * .28})`;
          ctx.lineWidth = dpr * .8;
          ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y); ctx.stroke();
        }
      }
      if (md < 190 * dpr) {
        ctx.strokeStyle = `rgba(255,255,255,${(1 - md / (190 * dpr)) * .45})`;
        ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(mouse.x, mouse.y); ctx.stroke();
      }
    }
    requestAnimationFrame(tick);
  };
  resize();
  tick();
})();
