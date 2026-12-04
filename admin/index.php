<?php
require_once __DIR__ . '/../config/config.php';
$u = require_role('admin');
$pdo = db();

$totalKegiatan = (int) $pdo->query('SELECT COUNT(*) FROM kegiatan')->fetchColumn();
$totalUser     = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$totalAdmin    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$bulanIni      = (int) $pdo->query("SELECT COUNT(*) FROM kegiatan WHERE YEAR(tanggal)=YEAR(CURDATE()) AND MONTH(tanggal)=MONTH(CURDATE())")->fetchColumn();
$perKategori   = $pdo->query('SELECT kategori, COUNT(*) AS n FROM kegiatan GROUP BY kategori ORDER BY n DESC')->fetchAll();
$terbaru       = $pdo->query('SELECT id, judul, kategori, tanggal, lokasi, foto FROM kegiatan ORDER BY tanggal DESC, id DESC LIMIT 5')->fetchAll();
$videoTerbaru = $pdo->query('SELECT * FROM postingan ORDER BY created_at DESC, id DESC LIMIT 3')->fetchAll();
$totalVideo = (int) $pdo->query('SELECT COUNT(*) FROM postingan')->fetchColumn();
$maxN = max(1, ...array_map(fn($r) => (int) $r['n'], $perKategori ?: [['n' => 1]]));

/* ---- Data grafik 6 bulan terakhir ---- */
$bulanPendek = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$series = [];
for ($i = 5; $i >= 0; $i--) {
    $d = new DateTime('first day of this month');
    $d->modify("-$i month");
    $series[$d->format('Y-m')] = ['label' => $bulanPendek[(int) $d->format('n') - 1], 'n' => 0];
}
$awal = array_key_first($series) . '-01';
$st = $pdo->prepare("SELECT DATE_FORMAT(tanggal,'%Y-%m') ym, COUNT(*) n FROM kegiatan WHERE tanggal >= ? GROUP BY ym");
$st->execute([$awal]);
foreach ($st->fetchAll() as $r) if (isset($series[$r['ym']])) $series[$r['ym']]['n'] = (int) $r['n'];
$pts = array_values($series);

$W = 560; $H = 230; $L = 30; $R = 22; $T = 30; $B = 38;
$maxY = max(3, ...array_column($pts, 'n'));
$plotW = $W - $L - $R; $plotH = $H - $T - $B;
$xy = [];
foreach ($pts as $i => $p) {
    $xy[] = [$L + $plotW * $i / (count($pts) - 1), $T + $plotH * (1 - $p['n'] / $maxY)];
}
$line = sprintf('M%.1f %.1f', $xy[0][0], $xy[0][1]);
for ($i = 1; $i < count($xy); $i++) {
    $mx = ($xy[$i - 1][0] + $xy[$i][0]) / 2;
    $line .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $mx, $xy[$i - 1][1], $mx, $xy[$i][1], $xy[$i][0], $xy[$i][1]);
}
$area = $line . sprintf(' L%.1f %.1f L%.1f %.1f Z', end($xy)[0], $T + $plotH, $xy[0][0], $T + $plotH);

$pageTitle = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<?php if (!music_config() && setting('music_on') !== '0'): ?>
<div class="alert alert-warn rv" style="--d:0s"><?= icon('music', 18) ?><span>Musik latar belum diatur. <a href="<?= url('admin/pengaturan.php') ?>">Unggah MP3 atau tempel link YouTube lagu</a> agar terputar di halaman login dan dashboard.</span></div>
<?php endif; ?>
<section class="hero">
  <canvas class="hero-canvas" aria-hidden="true"></canvas>
  <div class="hero-text">
    <h2>Halo, <?= e(explode(' ', $u['nama'])[0]) ?>.</h2>
    <p>Ada <strong data-count="<?= $totalKegiatan ?>">0</strong> kegiatan terdokumentasi di <?= e(app_name()) ?>. Tambahkan foto dan catatan terbaru agar arsip tetap lengkap.</p>
    <a class="btn btn-light" href="<?= url('admin/kegiatan_form.php') ?>"><?= icon('plus', 18) ?> Tambah kegiatan</a>
  </div>
  <img class="hero-logo" src="<?= url('assets/img/logo.png') ?>" alt="" aria-hidden="true">
</section>

<section class="stats">
  <article class="stat rv" style="--d:.05s"><span class="stat-ico"><?= icon('image', 22) ?></span><div><b data-count="<?= $totalKegiatan ?>">0</b><span>Total kegiatan</span></div></article>
  <article class="stat rv" style="--d:.15s"><span class="stat-ico"><?= icon('calendar', 22) ?></span><div><b data-count="<?= $bulanIni ?>">0</b><span>Kegiatan bulan ini</span></div></article>
  <article class="stat rv" style="--d:.25s"><span class="stat-ico"><?= icon('users', 22) ?></span><div><b data-count="<?= $totalUser ?>">0</b><span>Pengguna terdaftar</span></div></article>
  <article class="stat rv" style="--d:.35s"><span class="stat-ico"><?= icon('shield', 22) ?></span><div><b data-count="<?= $totalAdmin ?>">0</b><span>Administrator</span></div></article>
</section>

<div class="split split-wide">
  <section class="panel rv" style="--d:.2s">
    <div class="panel-head"><h3>Kegiatan 6 bulan terakhir</h3><span class="muted small">per bulan</span></div>
    <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Grafik jumlah kegiatan per bulan">
      <defs>
        <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#2f6bff" stop-opacity=".35"/><stop offset="1" stop-color="#2f6bff" stop-opacity="0"/>
        </linearGradient>
      </defs>
      <?php foreach ([0, .5, 1] as $g): $gy = $T + $plotH * (1 - $g); ?>
        <line class="grid" x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= $gy ?>" y2="<?= $gy ?>"/>
        <text class="ylab" x="<?= $L - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end"><?= round($maxY * $g) ?></text>
      <?php endforeach; ?>
      <path class="area" d="<?= $area ?>" fill="url(#areaGrad)"/>
      <path class="line" d="<?= $line ?>" pathLength="1"/>
      <?php foreach ($xy as $i => [$cx, $cy]): ?>
        <g class="dot" style="--i:<?= $i ?>">
          <circle cx="<?= round($cx, 1) ?>" cy="<?= round($cy, 1) ?>" r="5.5"/>
          <text class="val" x="<?= round($cx, 1) ?>" y="<?= round($cy - 12, 1) ?>" text-anchor="middle"><?= $pts[$i]['n'] ?></text>
        </g>
        <text class="xlab" x="<?= round($cx, 1) ?>" y="<?= $H - 12 ?>" text-anchor="middle"><?= e($pts[$i]['label']) ?></text>
      <?php endforeach; ?>
    </svg>
  </section>

  <section class="panel rv" style="--d:.3s">
    <div class="panel-head"><h3>Kegiatan per kategori</h3></div>
    <?php if (!$perKategori): ?>
      <p class="muted">Belum ada data.</p>
    <?php else: foreach ($perKategori as $i => $r): ?>
      <div class="bar-row">
        <span class="bar-label"><?= e($r['kategori']) ?></span>
        <span class="bar-track"><span class="bar-fill" style="width:<?= round($r['n'] / $maxN * 100) ?>%;animation-delay:<?= .5 + $i * .12 ?>s"></span></span>
        <span class="bar-val"><?= (int) $r['n'] ?></span>
      </div>
    <?php endforeach; endif; ?>
  </section>
</div>

<section class="panel rv" style="--d:.2s">
  <div class="panel-head"><h3>Kegiatan terbaru</h3><a class="link" href="<?= url('admin/kegiatan.php') ?>">Lihat semua</a></div>
  <?php if (!$terbaru): ?>
    <p class="muted">Belum ada kegiatan.</p>
  <?php else: ?>
    <ul class="recent">
    <?php foreach ($terbaru as $i => $k): ?>
      <li style="--i:<?= $i ?>">
        <img src="<?= foto_url($k['foto']) ?>" alt="" loading="lazy">
        <div>
          <a href="<?= url('detail.php?id=' . $k['id']) ?>"><?= e($k['judul']) ?></a>
          <span><?= tgl_indo($k['tanggal'], true) ?> · <?= e($k['lokasi']) ?></span>
        </div>
        <span class="badge"><?= e($k['kategori']) ?></span>
      </li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<section class="panel rv" style="--d:.2s;margin-top:18px">
  <div class="panel-head"><h3>Postingan video terbaru <small class="muted">(<?= $totalVideo ?> total)</small></h3><a class="link" href="<?= url('admin/postingan.php') ?>">Kelola</a></div>
  <?php if (!$videoTerbaru): ?>
    <p class="muted">Belum ada postingan. <a href="<?= url('admin/postingan_form.php') ?>">Tambahkan link YouTube atau TikTok</a>.</p>
  <?php else: ?>
    <ul class="recent">
    <?php foreach ($videoTerbaru as $i => $v): ?>
      <li style="--i:<?= $i ?>">
        <?= platform_badge($v['platform']) ?>
        <div><a href="<?= url('user/video.php?play=' . $v['id']) ?>"><?= e($v['judul']) ?></a><span><?= tgl_indo($v['created_at'], true) ?></span></div>
      </li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
