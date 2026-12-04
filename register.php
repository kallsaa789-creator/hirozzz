<?php
require_once __DIR__ . '/config/config.php';
guest_only();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $pass = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');

    if (mb_strlen($nama) < 3) $errors[] = 'Nama lengkap minimal 3 karakter.';
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) $errors[] = 'Username 3–30 karakter, hanya huruf, angka, dan garis bawah.';
    if (strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($pass !== $pass2) $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE username = ?');
        $st->execute([$username]);
        if ($st->fetch()) {
            $errors[] = 'Username sudah dipakai. Pilih username lain.';
        } else {
            db()->prepare('INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, "user")')
                ->execute([$nama, $username, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Akun berhasil dibuat. Silakan masuk.');
            redirect('login.php');
        }
    }
}

$pageTitle = 'Daftar';
require __DIR__ . '/includes/auth_top.php';
?>
      <div class="auth-head">
        <h1><?= e(setting('register_title')) ?></h1>
        <p><?= e(setting('register_subtitle')) ?></p>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-error" role="alert"><?= icon('alert', 18) ?><span><?= implode('<br>', array_map('e', $errors)) ?></span></div>
      <?php endif; ?>

      <form method="post" class="form" autocomplete="off" novalidate>
        <?= csrf_field() ?>
        <label class="field"><span class="field-label">Nama lengkap</span>
          <span class="input-wrap"><?= icon('user', 18) ?><input type="text" name="nama" value="<?= old('nama') ?>" placeholder="Nama Anda" required autofocus></span>
        </label>
        <label class="field"><span class="field-label">Username</span>
          <span class="input-wrap"><?= icon('shield', 18) ?><input type="text" name="username" value="<?= old('username') ?>" placeholder="mis. budi_santoso" required></span>
        </label>
        <div class="grid-2">
          <label class="field"><span class="field-label">Password</span>
            <span class="input-wrap"><?= icon('lock', 18) ?><input type="password" name="password" id="password" placeholder="Min. 6 karakter" required></span>
          </label>
          <label class="field"><span class="field-label">Ulangi password</span>
            <span class="input-wrap"><?= icon('lock', 18) ?><input type="password" name="password2" id="password2" placeholder="Ketik ulang" required></span>
          </label>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Buat akun</button>
      </form>

      <p class="auth-switch">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
