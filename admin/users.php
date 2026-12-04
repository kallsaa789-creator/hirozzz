<?php
require_once __DIR__ . '/../config/config.php';
$me = require_role('admin');

$q = trim($_GET['q'] ?? '');
$args = []; $w = '';
if ($q !== '') { $w = 'WHERE nama LIKE ? OR username LIKE ?'; $args = ["%$q%", "%$q%"]; }
$st = db()->prepare("SELECT id, nama, username, role, foto, created_at FROM users $w ORDER BY role ASC, nama ASC");
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'Kelola Pengguna';
$active = 'users';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="filters" method="get">
    <span class="input-wrap sm"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau username"></span>
    <button class="btn btn-ghost" type="submit">Cari</button>
  </form>
  <a class="btn btn-primary" href="<?= url('admin/user_form.php') ?>"><?= icon('plus', 18) ?> Tambah pengguna</a>
</div>

<section class="panel flush">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Terdaftar</th><th class="t-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><div class="cell-user"><?= avatar($r, 'sm') ?><?= e($r['nama']) ?><?= $r['id'] == $me['id'] ? ' <small class="muted">(Anda)</small>' : '' ?></div></td>
          <td>@<?= e($r['username']) ?></td>
          <td><span class="role-badge role-<?= e($r['role']) ?>"><?= $r['role'] === 'admin' ? 'Admin' : 'User' ?></span></td>
          <td class="nowrap"><?= tgl_indo($r['created_at'], true) ?></td>
          <td class="t-right nowrap">
            <a class="icon-btn" href="<?= url('admin/user_form.php?id=' . $r['id']) ?>" title="Ubah"><?= icon('edit', 18) ?></a>
            <?php if ($r['id'] != $me['id']): ?>
            <form class="inline" method="post" action="<?= url('admin/user_hapus.php') ?>" data-confirm="Hapus pengguna “<?= e($r['nama']) ?>”?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="icon-btn danger" title="Hapus"><?= icon('trash', 18) ?></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="muted" style="text-align:center;padding:32px">Pengguna tidak ditemukan.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
