<?php
require_once __DIR__ . '/../config/config.php';
$me = require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$data = ['nama' => '', 'username' => '', 'role' => 'user'];
if ($id) {
    $st = db()->prepare('SELECT id, nama, username, role FROM users WHERE id = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) { flash('error', 'Pengguna tidak ditemukan.'); redirect('admin/users.php'); }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = [
        'nama'     => trim($_POST['nama'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'role'     => $_POST['role'] ?? 'user',
    ];
    $pass = (string) ($_POST['password'] ?? '');

    if (mb_strlen($in['nama']) < 3) $errors[] = 'Nama minimal 3 karakter.';
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $in['username'])) $errors[] = 'Username 3–30 karakter, hanya huruf, angka, dan garis bawah.';
    if (!in_array($in['role'], ['admin', 'user'], true)) $errors[] = 'Peran tidak valid.';
    if ($id === (int) $me['id'] && $in['role'] !== 'admin') $errors[] = 'Anda tidak bisa menurunkan peran akun Anda sendiri.';
    if (!$id && strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($id && $pass !== '' && strlen($pass) < 6) $errors[] = 'Password baru minimal 6 karakter.';

    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
        $st->execute([$in['username'], $id]);
        if ($st->fetch()) $errors[] = 'Username sudah dipakai pengguna lain.';
    }

    if (!$errors) {
        if ($id) {
            if ($pass !== '') {
                db()->prepare('UPDATE users SET nama=?, username=?, role=?, password=? WHERE id=?')
                    ->execute([$in['nama'], $in['username'], $in['role'], password_hash($pass, PASSWORD_DEFAULT), $id]);
            } else {
                db()->prepare('UPDATE users SET nama=?, username=?, role=? WHERE id=?')
                    ->execute([$in['nama'], $in['username'], $in['role'], $id]);
            }
            if ($id === (int) $me['id']) { $_SESSION['user']['nama'] = $in['nama']; $_SESSION['user']['username'] = $in['username']; }
            flash('success', 'Data pengguna diperbarui.');
        } else {
            db()->prepare('INSERT INTO users (nama, username, password, role) VALUES (?,?,?,?)')
                ->execute([$in['nama'], $in['username'], password_hash($pass, PASSWORD_DEFAULT), $in['role']]);
            flash('success', 'Pengguna baru ditambahkan.');
        }
        redirect('admin/users.php');
    }
    $data = array_merge($data, $in);
}

$pageTitle = $id ? 'Ubah Pengguna' : 'Tambah Pengguna';
$active = 'users';
require __DIR__ . '/../includes/header.php';
?>
<a class="back" href="<?= url('admin/users.php') ?>"><?= icon('arrow-left', 18) ?> Kembali ke daftar</a>
<?php if ($errors): ?>
  <div class="alert alert-error" role="alert"><?= icon('alert', 18) ?><span><?= implode('<br>', array_map('e', $errors)) ?></span></div>
<?php endif; ?>

<form class="panel narrow" method="post" novalidate autocomplete="off">
  <?= csrf_field() ?>
  <label class="field"><span class="field-label">Nama lengkap</span>
    <input class="input" type="text" name="nama" value="<?= e($data['nama']) ?>" required></label>
  <div class="grid-2">
    <label class="field"><span class="field-label">Username</span>
      <input class="input" type="text" name="username" value="<?= e($data['username']) ?>" required></label>
    <label class="field"><span class="field-label">Peran</span>
      <select class="input" name="role">
        <option value="user" <?= $data['role'] === 'user' ? 'selected' : '' ?>>User (hanya melihat)</option>
        <option value="admin" <?= $data['role'] === 'admin' ? 'selected' : '' ?>>Admin (akses penuh)</option>
      </select></label>
  </div>
  <label class="field"><span class="field-label">Password <?= $id ? '(isi hanya jika ingin diganti)' : '' ?></span>
    <input class="input" type="password" name="password" placeholder="<?= $id ? 'Biarkan kosong jika tidak diganti' : 'Minimal 6 karakter' ?>" <?= $id ? '' : 'required' ?>></label>
  <div class="form-actions row">
    <button class="btn btn-primary" type="submit"><?= icon('check', 18) ?> Simpan</button>
    <a class="btn btn-ghost" href="<?= url('admin/users.php') ?>">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
