<?php
require_once __DIR__ . '/config/config.php';
$u = require_login();

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT k.*, u.nama AS penulis FROM kegiatan k LEFT JOIN users u ON u.id = k.user_id WHERE k.id = ?');
$st->execute([$id]);
$k = $st->fetch();
if (!$k) { flash('error', 'Kegiatan tidak ditemukan.'); redirect(home_for($u['role'])); }

$pageTitle = $k['judul'];
$active = is_admin() ? 'kegiatan' : 'galeri';
require __DIR__ . '/includes/header.php';
?>
<a class="back" href="<?= url(is_admin() ? 'admin/kegiatan.php' : 'user/index.php') ?>"><?= icon('arrow-left', 18) ?> Kembali</a>

<article class="detail">
  <figure class="detail-photo">
    <img src="<?= foto_url($k['foto']) ?>" alt="<?= e($k['judul']) ?>" data-zoom>
    <figcaption>Klik foto untuk memperbesar</figcaption>
  </figure>
  <div class="detail-body">
    <span class="badge"><?= e($k['kategori']) ?></span>
    <h2><?= e($k['judul']) ?></h2>
    <ul class="facts">
      <li><?= icon('calendar', 18) ?><div><small>Tanggal</small><b><?= tgl_indo($k['tanggal']) ?></b></div></li>
      <li><?= icon('pin', 18) ?><div><small>Lokasi</small><b><?= e($k['lokasi']) ?></b></div></li>
      <li><?= icon('user', 18) ?><div><small>Dicatat oleh</small><b><?= e($k['penulis'] ?? 'Tidak diketahui') ?></b></div></li>
    </ul>
    <div class="prose"><?= nl2br(e($k['keterangan'])) ?></div>
    <?php if (is_admin()): ?>
      <div class="form-actions row">
        <a class="btn btn-primary" href="<?= url('admin/kegiatan_form.php?id=' . $k['id']) ?>"><?= icon('edit', 18) ?> Ubah</a>
        <form class="inline" method="post" action="<?= url('admin/kegiatan_hapus.php') ?>" data-confirm="Hapus kegiatan “<?= e($k['judul']) ?>”? Foto juga ikut terhapus.">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
          <button class="btn btn-danger-ghost"><?= icon('trash', 18) ?> Hapus</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
