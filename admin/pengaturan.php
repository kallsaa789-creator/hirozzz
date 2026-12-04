<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');

$fields = [
    // kunci => [label, panjang maks]
    'app_name'          => ['Nama aplikasi', 40],
    'login_headline'    => ['Judul besar (kiri)', 80],
    'login_desc'        => ['Kalimat pendukung (kiri)', 200],
    'login_title'       => ['Judul formulir masuk', 60],
    'login_subtitle'    => ['Sub-judul formulir masuk', 120],
    'register_title'    => ['Judul formulir daftar', 60],
    'register_subtitle' => ['Sub-judul formulir daftar', 120],
    'polaroid_1'        => ['Keterangan foto 1', 24],
    'polaroid_2'        => ['Keterangan foto 2', 24],
    'polaroid_3'        => ['Keterangan foto 3', 24],
    'polaroid_4'        => ['Keterangan foto 4', 24],
    'music_title'       => ['Judul lagu', 60],
    'music_youtube'     => ['Link YouTube lagu', 200],
];
$defaults = setting_defaults();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['aksi'] ?? '') === 'reset') {
        $keys = array_values(array_diff(array_keys($fields), ['music_youtube'])); // link musik bukan teks, tidak ikut direset
        db()->prepare('DELETE FROM pengaturan WHERE kunci IN (' . implode(',', array_fill(0, count($keys), '?')) . ')')->execute($keys);
        flash('success', 'Teks dikembalikan ke bawaan. Foto dan musik tidak berubah.');
        redirect('admin/pengaturan.php');
    }

    // ---- validasi teks ----
    $in = [];
    foreach ($fields as $k => [$label, $max]) {
        $v = trim(preg_replace('/\s+/', ' ', (string) ($_POST[$k] ?? '')));
        if (mb_strlen($v) > $max) $errors[] = "$label maksimal $max karakter.";
        $in[$k] = $v;
    }
    if ($in['app_name'] !== '' && mb_strlen($in['app_name']) < 2) $errors[] = 'Nama aplikasi minimal 2 karakter.';
    if ($in['music_youtube'] !== '') {
        $pv = parse_video_url($in['music_youtube']);
        if (!$pv || $pv['platform'] !== 'youtube') $errors[] = 'Link musik harus berupa link video YouTube yang valid.';
        else $in['music_youtube'] = $pv['url'];
    }
    $in['music_on'] = !empty($_POST['music_on']) ? '1' : '0';

    // ---- unggahan: 4 foto login + 1 musik ----
    $baru = [];   // kunci => nama file baru
    for ($i = 1; $i <= 4; $i++) {
        $f = simpan_persegi($_FILES["img_$i"] ?? [], $e1, LOGIN_DIR, 640, 3 * 1024 * 1024, 'l', "Foto $i");
        if ($e1) $errors[] = $e1;
        if ($f) $baru["polaroid_img_$i"] = $f;
    }
    $m = simpan_audio($_FILES['musik'] ?? [], $e2);
    if ($e2) $errors[] = $e2;
    if ($m) $baru['music_file'] = $m;

    if ($errors) {
        foreach ($baru as $k => $f) hapus_file($k === 'music_file' ? MUSIK_DIR : LOGIN_DIR, $f);
    } else {
        $up  = db()->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
        $del = db()->prepare('DELETE FROM pengaturan WHERE kunci = ?');
        foreach ($in as $k => $v) {
            if ($k === 'music_on') { $up->execute([$k, $v]); continue; }
            if ($v === '' || $v === $defaults[$k]) $del->execute([$k]); else $up->execute([$k, $v]);
        }
        // gambar & musik: ganti / hapus
        $targets = ['music_file' => MUSIK_DIR, 'polaroid_img_1' => LOGIN_DIR, 'polaroid_img_2' => LOGIN_DIR, 'polaroid_img_3' => LOGIN_DIR, 'polaroid_img_4' => LOGIN_DIR];
        foreach ($targets as $k => $dir) {
            $flag = $k === 'music_file' ? 'hapus_musik' : 'hapus_' . str_replace('polaroid_', '', $k);
            $lama = setting($k);
            if (isset($baru[$k])) {
                $up->execute([$k, $baru[$k]]);
                hapus_file($dir, $lama);
            } elseif (!empty($_POST[$flag])) {
                $del->execute([$k]);
                hapus_file($dir, $lama);
            }
        }
        flash('success', 'Pengaturan tersimpan.');
        redirect('admin/pengaturan.php');
    }
}
$val = fn(string $k) => $_POST[$k] ?? setting($k);
$mc = music_config();
$curMusic = setting('music_file');

$pageTitle = 'Pengaturan Tampilan';
$active = 'pengaturan';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($errors): ?>
  <div class="alert alert-error" role="alert"><?= icon('alert', 18) ?><span><?= implode('<br>', array_map('e', $errors)) ?></span></div>
<?php endif; ?>

<div class="settings">
  <form class="stack" method="post" enctype="multipart/form-data" novalidate id="settingsForm">
    <?= csrf_field() ?>

    <section class="panel">
      <div class="panel-head"><h3>Teks halaman masuk</h3><span class="muted small">Kosongkan kolom untuk memakai teks bawaan</span></div>
      <label class="field"><span class="field-label"><?= $fields['app_name'][0] ?></span>
        <input class="input" name="app_name" maxlength="40" value="<?= e($val('app_name')) ?>" placeholder="<?= e($defaults['app_name']) ?>" data-bind="#pvApp,#pvFoot"></label>

      <p class="sep muted">Sisi kiri</p>
      <label class="field"><span class="field-label"><?= $fields['login_headline'][0] ?></span>
        <input class="input" name="login_headline" maxlength="80" value="<?= e($val('login_headline')) ?>" placeholder="<?= e($defaults['login_headline']) ?>" data-bind="#pvHead"></label>
      <label class="field"><span class="field-label"><?= $fields['login_desc'][0] ?></span>
        <textarea class="input" name="login_desc" rows="3" maxlength="200" placeholder="<?= e($defaults['login_desc']) ?>" data-bind="#pvDesc"><?= e($val('login_desc')) ?></textarea></label>

      <p class="sep muted">Kartu formulir</p>
      <label class="field"><span class="field-label"><?= $fields['login_title'][0] ?></span>
        <input class="input" name="login_title" maxlength="60" value="<?= e($val('login_title')) ?>" placeholder="<?= e($defaults['login_title']) ?>" data-bind="#pvTitle"></label>
      <label class="field"><span class="field-label"><?= $fields['login_subtitle'][0] ?></span>
        <input class="input" name="login_subtitle" maxlength="120" value="<?= e($val('login_subtitle')) ?>" placeholder="<?= e($defaults['login_subtitle']) ?>" data-bind="#pvSub"></label>
      <div class="grid-2">
        <label class="field"><span class="field-label"><?= $fields['register_title'][0] ?></span>
          <input class="input" name="register_title" maxlength="60" value="<?= e($val('register_title')) ?>" placeholder="<?= e($defaults['register_title']) ?>"></label>
        <label class="field"><span class="field-label"><?= $fields['register_subtitle'][0] ?></span>
          <input class="input" name="register_subtitle" maxlength="120" value="<?= e($val('register_subtitle')) ?>" placeholder="<?= e($defaults['register_subtitle']) ?>"></label>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>Foto di halaman masuk</h3><span class="muted small">Dipotong persegi otomatis. JPG, PNG, WEBP, maks. 3 MB</span></div>
      <div class="img-grid">
        <?php for ($i = 1; $i <= 4; $i++): $img = login_img($i); ?>
          <div class="img-slot">
            <label class="img-pick" for="img_<?= $i ?>">
              <span class="img-thumb pic-<?= ['', 'a', 'b', 'c', 'd'][$i] ?>" id="slotThumb<?= $i ?>" <?= $img ? 'style="background-image:url(\'' . e($img) . '\')"' : '' ?>></span>
              <span class="img-cap"><?= icon('camera', 15) ?> Ganti foto <?= $i ?></span>
            </label>
            <input type="file" id="img_<?= $i ?>" name="img_<?= $i ?>" accept="image/jpeg,image/png,image/webp" hidden data-pvimg="#slotThumb<?= $i ?>,#pvPic<?= $i ?>">
            <input class="input" name="polaroid_<?= $i ?>" maxlength="24" value="<?= e($val("polaroid_$i")) ?>" placeholder="<?= e($defaults["polaroid_$i"]) ?>" data-bind="#pvPol<?= $i ?>" aria-label="Keterangan foto <?= $i ?>">
            <?php if ($img): ?><label class="check left"><input type="checkbox" name="hapus_<?= $i ?>" value="1"> Pakai gambar bawaan</label><?php endif; ?>
          </div>
        <?php endfor; ?>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>Musik latar</h3><span class="muted small">Diputar di halaman login dan dashboard</span></div>
      <label class="check left big"><input type="checkbox" name="music_on" value="1" <?= $val('music_on') !== '0' ? 'checked' : '' ?>> Aktifkan pemutar musik</label>

      <div class="music-status <?= $mc ? 'ok' : 'warn' ?>">
        <?= icon($mc ? 'music' : 'alert', 18) ?>
        <span>
          <?php if (!$mc): ?>
            <?= setting('music_on') === '0' ? 'Pemutar musik sedang dimatikan.' : 'Belum ada sumber musik. Unggah file MP3 atau tempel link YouTube di bawah.' ?>
          <?php elseif ($mc['type'] === 'youtube'): ?>
            Sumber aktif: <b>YouTube</b> (<?= e($mc['title']) ?>)
          <?php else: ?>
            Sumber aktif: <b>file audio</b> (<?= e($mc['title']) ?>)
          <?php endif; ?>
        </span>
      </div>
      <?php if ($mc && $mc['type'] === 'file'): ?><audio class="audio-prev" controls preload="none" src="<?= e($mc['src']) ?>"></audio><?php endif; ?>

      <label class="field"><span class="field-label"><?= $fields['music_title'][0] ?></span>
        <input class="input" name="music_title" maxlength="60" value="<?= e($val('music_title')) ?>" placeholder="<?= e($defaults['music_title']) ?>"></label>
      <label class="field"><span class="field-label">Unggah file musik (MP3, M4A, OGG, WAV; maks. 20 MB)</span>
        <input class="input file" type="file" name="musik" accept=".mp3,.m4a,.ogg,.wav,audio/*"></label>
      <?php if ($curMusic): ?><label class="check left"><input type="checkbox" name="hapus_musik" value="1"> Hapus file musik yang diunggah</label><?php endif; ?>
      <label class="field"><span class="field-label"><?= $fields['music_youtube'][0] ?> <small class="muted">(dipakai bila tidak ada file)</small></span>
        <input class="input" name="music_youtube" maxlength="200" value="<?= e($val('music_youtube')) ?>" placeholder="https://www.youtube.com/watch?v=..."></label>
      <p class="muted small">Prioritas: file yang diunggah, lalu link YouTube, lalu file di folder <code>assets/music/</code>. Gunakan musik yang Anda punya haknya. Sebagian video YouTube melarang penyematan, jika begitu gunakan file MP3.</p>
    </section>

    <div class="form-actions row sticky-actions">
      <button class="btn btn-primary" type="submit"><?= icon('check', 18) ?> Simpan pengaturan</button>
      <button class="btn btn-ghost" type="submit" name="aksi" value="reset">Kembalikan teks bawaan</button>
      <a class="btn btn-ghost" href="<?= url('login.php') ?>" target="_blank" rel="noopener"><?= icon('eye', 18) ?> Buka halaman login</a>
    </div>
  </form>

  <aside class="preview" aria-label="Pratinjau halaman masuk">
    <span class="muted small">Pratinjau langsung</span>
    <div class="pv">
      <div class="pv-stage">
        <div class="pv-brand"><img src="<?= url('assets/img/logo.png') ?>" alt=""><b id="pvApp"><?= e(app_name()) ?></b></div>
        <div class="pv-pols">
          <?php for ($i = 1; $i <= 4; $i++): $img = login_img($i); ?>
            <figure><i class="pv-pic p<?= $i ?>" id="pvPic<?= $i ?>" <?= $img ? 'style="background-image:url(\'' . e($img) . '\')"' : '' ?>></i><figcaption id="pvPol<?= $i ?>"><?= e(setting("polaroid_$i")) ?></figcaption></figure>
          <?php endfor; ?>
        </div>
        <h4 id="pvHead"><?= e(setting('login_headline')) ?></h4>
        <p id="pvDesc"><?= e(setting('login_desc')) ?></p>
      </div>
      <div class="pv-card">
        <h5 id="pvTitle"><?= e(setting('login_title')) ?></h5>
        <p id="pvSub"><?= e(setting('login_subtitle')) ?></p>
        <i class="pv-input"></i><i class="pv-input"></i><i class="pv-btn"></i>
        <small id="pvFoot"><?= e(app_name()) ?></small>
      </div>
    </div>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
