<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');

$q = trim($_GET['q'] ?? '');
$pf = $_GET['p'] ?? '';
$where = []; $args = [];
if ($q !== '') { $where[] = '(judul LIKE ? OR deskripsi LIKE ?)'; array_push($args, "%$q%", "%$q%"); }
if (in_array($pf, ['youtube', 'tiktok'], true)) { $where[] = 'platform = ?'; $args[] = $pf; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT COUNT(*) FROM postingan $w"); $st->execute($args);
$pg = paginate((int) $st->fetchColumn(), (int) ($_GET['page'] ?? 1), 10);
$st = db()->prepare("SELECT * FROM postingan $w ORDER BY created_at DESC, id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'Kelola Postingan';
$active = 'postingan';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="filters" method="get">
    <span class="input-wrap sm"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul atau deskripsi"></span>
    <select name="p" onchange="this.form.submit()">
      <option value="">Semua platform</option>
      <option value="youtube" <?= $pf === 'youtube' ? 'selected' : '' ?>>YouTube</option>
      <option value="tiktok" <?= $pf === 'tiktok' ? 'selected' : '' ?>>TikTok</option>
    </select>
    <button class="btn btn-ghost" type="submit">Cari</button>
  </form>
  <a class="btn btn-primary" href="<?= url('admin/postingan_form.php') ?>"><?= icon('plus', 18) ?> Tambah postingan</a>
</div>

<section class="panel flush">
<?php if (!$rows): ?>
  <div class="empty">
    <?= icon('video', 40) ?>
    <h3>Belum ada postingan</h3>
    <p>Tempel link YouTube atau TikTok untuk menampilkannya di halaman Video.</p>
    <a class="btn btn-primary" href="<?= url('admin/postingan_form.php') ?>"><?= icon('plus', 18) ?> Tambah postingan</a>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Platform</th><th>Judul</th><th>Link</th><th>Ditambahkan</th><th class="t-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= platform_badge($r['platform']) ?></td>
          <td><a class="row-title" href="<?= url('user/video.php?play=' . $r['id']) ?>"><?= e($r['judul']) ?></a><?= $r['video_id'] ? '' : ' <small class="muted">(link saja)</small>' ?></td>
          <td class="cell-link"><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(excerpt(preg_replace('#^https?://(www\.)?#', '', $r['url']), 38)) ?></a></td>
          <td class="nowrap"><?= tgl_indo($r['created_at'], true) ?></td>
          <td class="t-right nowrap">
            <a class="icon-btn" href="<?= url('user/video.php?play=' . $r['id']) ?>" title="Putar"><?= icon('eye', 18) ?></a>
            <a class="icon-btn" href="<?= url('admin/postingan_form.php?id=' . $r['id']) ?>" title="Ubah"><?= icon('edit', 18) ?></a>
            <form class="inline" method="post" action="<?= url('admin/postingan_hapus.php') ?>" data-confirm="Hapus postingan “<?= e($r['judul']) ?>”?">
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
