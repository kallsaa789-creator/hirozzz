<?php
require_once __DIR__ . '/../config/config.php';
$u = require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$data = ['judul' => '', 'kategori' => 'Sosial', 'tanggal' => date('Y-m-d'), 'lokasi' => '', 'keterangan' => '', 'foto' => null];
if ($id) {
    $st = db()->prepare('SELECT * FROM kegiatan WHERE id = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) { flash('error', 'Kegiatan tidak ditemukan.'); redirect('admin/kegiatan.php'); }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = [
        'judul'      => trim($_POST['judul'] ?? ''),
        'kategori'   => $_POST['kategori'] ?? '',
        'tanggal'    => $_POST['tanggal'] ?? '',
        'lokasi'     => trim($_POST['lokasi'] ?? ''),
        'keterangan' => trim($_POST['keterangan'] ?? ''),
    ];
    if (mb_strlen($in['judul']) < 3 || mb_strlen($in['judul']) > 150) $errors[] = 'Judul harus 3–150 karakter.';
    if (!in_array($in['kategori'], kategori_list(), true)) $errors[] = 'Pilih kategori yang tersedia.';
    $d = DateTime::createFromFormat('Y-m-d', $in['tanggal']);
    if (!$d || $d->format('Y-m-d') !== $in['tanggal']) $errors[] = 'Tanggal tidak valid.';
    if ($in['lokasi'] === '') $errors[] = 'Lokasi wajib diisi.';
    if ($in['keterangan'] === '') $errors[] = 'Keterangan wajib diisi.';

    $fotoBaru = upload_foto($_FILES['foto'] ?? [], $upErr);
    if ($upErr) $errors[] = $upErr;
    if (!$id && !$fotoBaru && !$upErr) $errors[] = 'Unggah minimal satu foto kegiatan.';

    if (!$errors) {
        if ($id) {
            $foto = $fotoBaru ?: $data['foto'];
            db()->prepare('UPDATE kegiatan SET judul=?, kategori=?, tanggal=?, lokasi=?, keterangan=?, foto=? WHERE id=?')
                ->execute([$in['judul'], $in['kategori'], $in['tanggal'], $in['lokasi'], $in['keterangan'], $foto, $id]);
            if ($fotoBaru) hapus_foto($data['foto']);
            flash('success', 'Perubahan kegiatan tersimpan.');
        } else {
            db()->prepare('INSERT INTO kegiatan (judul, kategori, tanggal, lokasi, keterangan, foto, user_id) VALUES (?,?,?,?,?,?,?)')
                ->execute([$in['judul'], $in['kategori'], $in['tanggal'], $in['lokasi'], $in['keterangan'], $fotoBaru, $u['id']]);
            flash('success', 'Kegiatan baru berhasil ditambahkan.');
        }
        redirect('admin/kegiatan.php');
    }
    if ($fotoBaru) hapus_foto($fotoBaru); // batalkan upload jika validasi gagal
    $data = array_merge($data, $in);
}

$pageTitle = $id ? 'Ubah Kegiatan' : 'Tambah Kegiatan';
$active = $id ? 'kegiatan' : 'tambah';
require __DIR__ . '/../includes/header.php';
?>
<a class="back" href="<?= url('admin/kegiatan.php') ?>"><?= icon('arrow-left', 18) ?> Kembali ke daftar</a>

<?php if ($errors): ?>
  <div class="alert alert-error" role="alert"><?= icon('alert', 18) ?><span><?= implode('<br>', array_map('e', $errors)) ?></span></div>
<?php endif; ?>

<form class="panel form-layout" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="form-main">
    <label class="field"><span class="field-label">Judul kegiatan</span>
      <input class="input" type="text" name="judul" maxlength="150" value="<?= e($data['judul']) ?>" placeholder="mis. Bakti Sosial Desa Sukamaju" required>
    </label>
    <div class="grid-2">
      <label class="field"><span class="field-label">Kategori</span>
        <select class="input" name="kategori">
          <?php foreach (kategori_list() as $k): ?><option <?= $data['kategori'] === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span class="field-label">Tanggal kegiatan</span>
        <input class="input" type="date" name="tanggal" value="<?= e($data['tanggal']) ?>" required>
      </label>
    </div>
    <label class="field"><span class="field-label">Lokasi</span>
      <input class="input" type="text" name="lokasi" maxlength="150" value="<?= e($data['lokasi']) ?>" placeholder="mis. Aula Utama, Jakarta" required>
    </label>
    <label class="field"><span class="field-label">Keterangan</span>
      <textarea class="input" name="keterangan" rows="8" placeholder="Ceritakan jalannya kegiatan, peserta, dan hasilnya" required><?= e($data['keterangan']) ?></textarea>
    </label>
  </div>

  <div class="form-side">
    <span class="field-label">Foto kegiatan</span>
    <label class="dropzone" id="dropzone">
      <img id="previewImg" src="<?= $data['foto'] ? foto_url($data['foto']) : '' ?>" alt="Pratinjau foto" <?= $data['foto'] ? '' : 'hidden' ?>>
      <span class="dz-hint" <?= $data['foto'] ? 'hidden' : '' ?>><?= icon('upload', 28) ?><b>Pilih atau tarik foto ke sini</b><small>JPG, PNG, atau WEBP. Maks. 3 MB</small></span>
      <input type="file" name="foto" id="fotoInput" accept="image/jpeg,image/png,image/webp" data-preview="previewImg">
    </label>
    <?php if ($id): ?><small class="muted">Kosongkan jika tidak ingin mengganti foto.</small><?php endif; ?>
    <div class="form-actions">
      <button class="btn btn-primary btn-block" type="submit"><?= icon('check', 18) ?> <?= $id ? 'Simpan perubahan' : 'Simpan kegiatan' ?></button>
      <a class="btn btn-ghost btn-block" href="<?= url('admin/kegiatan.php') ?>">Batal</a>
    </div>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
