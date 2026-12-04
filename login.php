<?php
require_once __DIR__ . '/config/config.php';
guest_only();

$error = '';
$max = 5; $lockSec = 30;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $att = $_SESSION['login_att'] ?? ['n' => 0, 't' => 0];

    if ($att['n'] >= $max && time() - $att['t'] < $lockSec) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . ($lockSec - (time() - $att['t'])) . ' detik.';
    } elseif ($username === '' || $password === '') {
        $error = 'Isi username dan password terlebih dahulu.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $st->execute([$username]);
        $row = $st->fetch();
        if ($row && password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['login_att']);
            $_SESSION['user'] = ['id' => (int) $row['id'], 'nama' => $row['nama'], 'username' => $row['username'], 'role' => $row['role'], 'foto' => $row['foto'] ?? null];
            flash('success', 'Selamat datang kembali, ' . $row['nama'] . '.');
            redirect(home_for($row['role']));
        }
        $att['n'] = ($att['n'] >= $max ? 0 : $att['n']) + 1;
        $att['t'] = time();
        $_SESSION['login_att'] = $att;
        $error = 'Username atau password salah.';
    }
}

$flash = flash();
$pageTitle = 'Masuk';
require __DIR__ . '/includes/auth_top.php';
?>
      <div class="auth-head">
        <h1><?= e(setting('login_title')) ?></h1>
        <p><?= e(setting('login_subtitle')) ?></p>
      </div>

      <?php if ($error || $flash): $m = $error ?: $flash['msg']; $t = $error ? 'error' : $flash['type']; ?>
        <div class="alert alert-<?= e($t) ?>" role="alert"><?= icon($t === 'success' ? 'check' : 'alert', 18) ?><span><?= e($m) ?></span></div>
      <?php endif; ?>

      <form method="post" class="form" autocomplete="off" novalidate>
        <?= csrf_field() ?>
        <label class="field">
          <span class="field-label">Username</span>
          <span class="input-wrap"><?= icon('user', 18) ?>
            <input type="text" name="username" id="username" value="<?= old('username') ?>" placeholder="Masukkan username" required autofocus>
          </span>
        </label>
        <label class="field">
          <span class="field-label">Password</span>
          <span class="input-wrap"><?= icon('lock', 18) ?>
            <input type="password" name="password" id="password" placeholder="Masukkan password" required>
            <button type="button" class="reveal" data-reveal="password" aria-label="Tampilkan password"><?= icon('eye', 18) ?></button>
          </span>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Masuk</button>
      </form>

      <div class="demo">
        <span>Coba akun demo:</span>
        <button type="button" class="chip" data-fill="user|user123"><?= icon('user', 14) ?> User</button>
      </div>

      <p class="auth-switch">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar sekarang</a></p>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
