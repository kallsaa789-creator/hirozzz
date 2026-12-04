<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');

$q = trim($_GET['q'] ?? '');
$kat = $_GET['kategori'] ?? '';
$where = []; $args = [];
if ($q !== '') { $where[] = '(judul LIKE ? OR lokasi LIKE ? OR keterangan LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if (in_array($kat, kategori_list(), true)) { $where[] = 'kategori = ?'; $args[] = $kat; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT COUNT(*) FROM kegiatan $w"); $st->execute($args);
$total = (int) $st->fetchColumn();
$pg = paginate($total, (int) ($_GET['page'] ?? 1), 8);

$st = db()->prepare("SELECT id, judul, kategori, tanggal, lokasi, foto FROM kegiatan $w ORDER BY tanggal DESC, id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'Kelola Kegiatan';
$active = 'kegiatan';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="filters" method="get">
    <span class="input-wrap sm"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, lokasi, atau keterangan"></span>
    <select name="kategori" onchange="this.form.submit()">
      <option value="">Semua kategori</option>
      <?php foreach (kategori_list() as $k): ?><option <?= $kat === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-ghost" type="submit">Cari</button>
  </form>
  <a class="btn btn-primary" href="<?= url('admin/kegiatan_form.php') ?>"><?= icon('plus', 18) ?> Tambah kegiatan</a>
</div>

<section class="panel flush">
<?php if (!$rows): ?>
  <div class="empty">
    <?= icon('image', 40) ?>
    <h3>Tidak ada kegiatan yang cocok</h3>
    <p>Ubah kata kunci pencarian atau tambahkan kegiatan baru.</p>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Foto</th><th>Judul kegiatan</th><th>Kategori</th><th>Tanggal</th><th>Lokasi</th><th class="t-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><img class="thumb" src="<?= foto_url($r['foto']) ?>" alt="" loading="lazy"></td>
          <td><a class="row-title" href="<?= url('detail.php?id=' . $r['id']) ?>"><?= e($r['judul']) ?></a></td>
          <td><span class="badge"><?= e($r['kategori']) ?></span></td>
          <td class="nowrap"><?= tgl_indo($r['tanggal'], true) ?></td>
          <td><?= e($r['lokasi']) ?></td>
          <td class="t-right nowrap">
            <a class="icon-btn" href="<?= url('detail.php?id=' . $r['id']) ?>" title="Lihat"><?= icon('eye', 18) ?></a>
            <a class="icon-btn" href="<?= url('admin/kegiatan_form.php?id=' . $r['id']) ?>" title="Ubah"><?= icon('edit', 18) ?></a>
            <form class="inline" method="post" action="<?= url('admin/kegiatan_hapus.php') ?>" data-confirm="Hapus kegiatan “<?= e($r['judul']) ?>”? Foto juga ikut terhapus.">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="icon-btn danger" title="Hapus"><?= icon('trash', 18) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</section>
<?= pagination_html($pg) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
