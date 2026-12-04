<?php
require_once __DIR__ . '/../config/config.php';
$u = require_login(); // admin & user boleh melihat galeri

$q = trim($_GET['q'] ?? '');
$kat = $_GET['kategori'] ?? '';
$where = []; $args = [];
if ($q !== '') { $where[] = '(judul LIKE ? OR lokasi LIKE ? OR keterangan LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if (in_array($kat, kategori_list(), true)) { $where[] = 'kategori = ?'; $args[] = $kat; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT COUNT(*) FROM kegiatan $w"); $st->execute($args);
$total = (int) $st->fetchColumn();
$pg = paginate($total, (int) ($_GET['page'] ?? 1));

$st = db()->prepare("SELECT id, judul, kategori, tanggal, lokasi, keterangan, foto FROM kegiatan $w ORDER BY tanggal DESC, id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'Galeri Kegiatan';
$active = 'galeri';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero hero-compact">
  <canvas class="hero-canvas" aria-hidden="true"></canvas>
  <div class="hero-text">
    <h2>Halo, <?= e(explode(' ', $u['nama'])[0]) ?>.</h2>
    <p><strong data-count="<?= $total ?>">0</strong> kegiatan <?= ($q !== '' || $kat !== '') ? 'sesuai pencarian' : 'terdokumentasi' ?>. Klik kartu untuk membaca ceritanya.</p>
    <a class="btn btn-light" href="<?= url('user/video.php') ?>"><?= icon('video', 18) ?> Lihat video</a>
  </div>
  <img class="hero-logo" src="<?= url('assets/img/logo.png') ?>" alt="" aria-hidden="true">
</section>

<form class="filters bar" method="get">
  <span class="input-wrap sm grow"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kegiatan atau lokasi"></span>
  <select name="kategori" onchange="this.form.submit()">
    <option value="">Semua kategori</option>
    <?php foreach (kategori_list() as $k): ?><option <?= $kat === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-primary" type="submit">Cari</button>
</form>

<?php if (!$rows): ?>
  <section class="panel empty">
    <?= icon('image', 44) ?>
    <h3>Belum ada kegiatan yang cocok</h3>
    <p>Coba kata kunci lain atau pilih “Semua kategori”.</p>
    <?php if (is_admin()): ?><a class="btn btn-primary" href="<?= url('admin/kegiatan_form.php') ?>"><?= icon('plus', 18) ?> Tambah kegiatan</a><?php endif; ?>
  </section>
<?php else: ?>
  <section class="gallery">
  <?php foreach ($rows as $i => $k): ?>
    <article class="card rv" style="--d:<?= round(min($i, 8) * .07, 2) ?>s">
      <a class="card-photo" href="<?= url('detail.php?id=' . $k['id']) ?>" aria-label="Buka <?= e($k['judul']) ?>">
        <img src="<?= foto_url($k['foto']) ?>" alt="<?= e($k['judul']) ?>" loading="lazy">
        <span class="badge badge-float"><?= e($k['kategori']) ?></span>
      </a>
      <div class="card-body">
        <h3><a href="<?= url('detail.php?id=' . $k['id']) ?>"><?= e($k['judul']) ?></a></h3>
        <p><?= e(excerpt($k['keterangan'])) ?></p>
        <div class="meta">
          <span><?= icon('calendar', 15) ?><?= tgl_indo($k['tanggal'], true) ?></span>
          <span><?= icon('pin', 15) ?><?= e($k['lokasi']) ?></span>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
  </section>
  <?= pagination_html($pg) ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
