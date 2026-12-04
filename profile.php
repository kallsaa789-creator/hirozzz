<?php
require_once __DIR__ . '/config/config.php';
$me = require_login();

$st = db()->prepare('SELECT id, nama, username, role, foto, password, created_at FROM users WHERE id = ?');
$st->execute([$me['id']]);
$row = $st->fetch();
if (!$row) { session_destroy(); redirect('login.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = trim($_POST['nama'] ?? '');
    $lama = (string) ($_POST['password_lama'] ?? '');
    $baru = (string) ($_POST['password_baru'] ?? '');
    $baru2 = (string) ($_POST['password_baru2'] ?? '');

    if (mb_strlen($nama) < 3) $errors[] = 'Nama minimal 3 karakter.';
    $ganti = $baru !== '' || $lama !== '';
    if ($ganti) {
        if (!password_verify($lama, $row['password'])) $errors[] = 'Password lama tidak cocok.';
        if (strlen($baru) < 6) $errors[] = 'Password baru minimal 6 karakter.';
        if ($baru !== $baru2) $errors[] = 'Konfirmasi password baru tidak sama.';
    }

    $fotoBaru = simpan_avatar($_FILES['foto'] ?? [], $upErr);
    if ($upErr) $errors[] = $upErr;

    if (!$errors) {
        $foto = $row['foto'];
        if ($fotoBaru) { hapus_avatar($foto); $foto = $fotoBaru; }
        elseif (!empty($_POST['hapus_foto'])) { hapus_avatar($foto); $foto = null; }

        if ($ganti) {
            db()->prepare('UPDATE users SET nama=?, foto=?, password=? WHERE id=?')->execute([$nama, $foto, password_hash($baru, PASSWORD_DEFAULT), $me['id']]);
        } else {
            db()->prepare('UPDATE users SET nama=?, foto=? WHERE id=?')->execute([$nama, $foto, $me['id']]);
        }
        $_SESSION['user']['nama'] = $nama;
        $_SESSION['user']['foto'] = $foto;
        flash('success', 'Profil berhasil diperbarui.');
        redirect('profile.php');
    }
    if ($fotoBaru) hapus_avatar($fotoBaru);
    $row['nama'] = $nama;
}

$hasFoto = $row['foto'] && is_file(PROFIL_DIR . $row['foto']);
$pageTitle = 'Profil Saya';
$active = 'profil';
require __DIR__ . '/includes/header.php';
?>
<div class="split profile">
  <section class="panel profile-card rv">
    <label class="avatar-edit" for="avatarInput" title="Klik untuk memilih foto">
      <span class="avatar xl">
        <img id="avatarImg" src="<?= $hasFoto ? url('uploads/profil/' . rawurlencode($row['foto'])) : '' ?>" alt="Foto profil" <?= $hasFoto ? '' : 'hidden' ?>>
        <b id="avatarInit" <?= $hasFoto ? 'hidden' : '' ?>><?= e(mb_strtoupper(mb_substr($row['nama'], 0, 1))) ?></b>
      </span>
      <span class="avatar-cam"><?= icon('camera', 18) ?></span>
    </label>
    <input type="file" id="avatarInput" name="foto" form="profileForm" accept="image/jpeg,image/png,image/webp" hidden>
    <h3><?= e($row['nama']) ?></h3>
    <span class="role-badge role-<?= e($row['role']) ?>"><?= $row['role'] === 'admin' ? 'Admin' : 'User' ?></span>
    <p class="muted small avatar-tip">Klik foto untuk memilih gambar baru (JPG, PNG, atau WEBP, maks. 2 MB), lalu tekan <b>Simpan perubahan</b>.</p>
    <?php if ($hasFoto): ?>
      <label class="check"><input type="checkbox" name="hapus_foto" value="1" form="profileForm"> Hapus foto profil</label>
    <?php endif; ?>
    <dl>
      <dt>Username</dt><dd>@<?= e($row['username']) ?></dd>
      <dt>Bergabung</dt><dd><?= tgl_indo($row['created_at']) ?></dd>
    </dl>
  </section>

  <form class="panel rv" style="--d:.12s" method="post" enctype="multipart/form-data" id="profileForm" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <div class="panel-head"><h3>Ubah data akun</h3></div>
    <?php if ($errors): ?><div class="alert alert-error"><?= icon('alert', 18) ?><span><?= implode('<br>', array_map('e', $errors)) ?></span></div><?php endif; ?>
    <label class="field"><span class="field-label">Nama lengkap</span>
      <input class="input" type="text" name="nama" value="<?= e($row['nama']) ?>" required></label>
    <p class="muted sep">Ganti password (opsional)</p>
    <label class="field"><span class="field-label">Password lama</span>
      <input class="input" type="password" name="password_lama"></label>
    <div class="grid-2">
      <label class="field"><span class="field-label">Password baru</span>
        <input class="input" type="password" name="password_baru" placeholder="Min. 6 karakter"></label>
      <label class="field"><span class="field-label">Ulangi password baru</span>
        <input class="input" type="password" name="password_baru2"></label>
    </div>
    <div class="form-actions row"><button class="btn btn-primary" type="submit"><?= icon('check', 18) ?> Simpan perubahan</button></div>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
