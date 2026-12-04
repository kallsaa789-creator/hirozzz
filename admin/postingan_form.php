<?php
require_once __DIR__ . '/../config/config.php';
$me = require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$data = ['judul' => '', 'url' => '', 'deskripsi' => ''];
if ($id) {
    $st = db()->prepare('SELECT * FROM postingan WHERE id = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) { flash('error', 'Postingan tidak ditemukan.'); redirect('admin/postingan.php'); }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $link = trim($_POST['url'] ?? '');
    $judul = trim($_POST['judul'] ?? '');
    $desk = trim($_POST['deskripsi'] ?? '');

    $parsed = parse_video_url($link);
    if (!$parsed) $errors[] = 'Link tidak dikenali. Gunakan link video YouTube (youtube.com / youtu.be) atau TikTok (tiktok.com).';
    if (mb_strlen($judul) < 3 || mb_strlen($judul) > 150) $errors[] = 'Judul harus 3–150 karakter.';
    if (mb_strlen($desk) > 1000) $errors[] = 'Deskripsi maksimal 1000 karakter.';

    if (!$errors) {
        if ($id) {
            db()->prepare('UPDATE postingan SET judul=?, platform=?, url=?, video_id=?, deskripsi=? WHERE id=?')
                ->execute([$judul, $parsed['platform'], $parsed['url'], $parsed['video_id'], $desk, $id]);
            flash('success', 'Postingan diperbarui.');
        } else {
            db()->prepare('INSERT INTO postingan (judul, platform, url, video_id, deskripsi, user_id) VALUES (?,?,?,?,?,?)')
                ->execute([$judul, $parsed['platform'], $parsed['url'], $parsed['video_id'], $desk, $me['id']]);
            flash('success', 'Postingan ditambahkan.');
        }
        redirect('admin/postingan.php');
    }
    $data = ['judul' => $judul, 'url' => $link, 'deskripsi' => $desk];
}

$pageTitle = $id ? 'Ubah Postingan' : 'Tambah Postingan';
$active = 'postingan';
require __DIR__ . '/../includes/header.php';
?>
<a class="back" href="<?= url('admin/postingan.php') ?>"><?= icon('arrow-left', 18) ?> Kembali ke daftar</a>
<?php if ($errors): ?>
  <div class="alert alert-error" role="alert"><?= icon('alert', 18) ?><span><?= implode('<br>', array_map('e', $errors)) ?></span></div>
<?php endif; ?>

<form class="panel narrow" method="post" novalidate autocomplete="off">
  <?= csrf_field() ?>
  <label class="field"><span class="field-label">Link video</span>
    <span class="input-wrap"><?= icon('link', 18) ?>
      <input type="url" name="url" id="vidUrl" value="<?= e($data['url']) ?>" placeholder="https://www.youtube.com/watch?v=… atau https://www.tiktok.com/@akun/video/…" required>
    </span>
    <small class="detect" id="vidDetect" aria-live="polite">Tempel link, platform akan dikenali otomatis.</small>
  </label>
  <label class="field"><span class="field-label">Judul postingan</span>
    <input class="input" type="text" name="judul" maxlength="150" value="<?= e($data['judul']) ?>" placeholder="mis. Highlight bakti sosial" required></label>
  <label class="field"><span class="field-label">Deskripsi (opsional)</span>
    <textarea class="input" name="deskripsi" rows="4" maxlength="1000" placeholder="Ceritakan singkat isi videonya"><?= e($data['deskripsi']) ?></textarea></label>
  <p class="muted small">Link TikTok versi pendek (vm.tiktok.com atau tiktok.com/t/…) hanya tampil sebagai tombol buka link. Untuk pemutar di dalam aplikasi, pakai link lengkap berisi <code>/video/angka</code>.</p>
  <div class="form-actions row">
    <button class="btn btn-primary" type="submit"><?= icon('check', 18) ?> Simpan</button>
    <a class="btn btn-ghost" href="<?= url('admin/postingan.php') ?>">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
