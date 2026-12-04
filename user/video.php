<?php
require_once __DIR__ . '/../config/config.php';
$u = require_login();

$pf = $_GET['p'] ?? '';
$where = ''; $args = [];
if (in_array($pf, ['youtube', 'tiktok'], true)) { $where = 'WHERE platform = ?'; $args[] = $pf; }

$st = db()->prepare("SELECT COUNT(*) FROM postingan $where"); $st->execute($args);
$total = (int) $st->fetchColumn();
$pg = paginate($total, (int) ($_GET['page'] ?? 1), 9);
$st = db()->prepare("SELECT * FROM postingan $where ORDER BY created_at DESC, id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();

$auto = (int) ($_GET['play'] ?? 0); // buka otomatis dari halaman admin

$pageTitle = 'Video & Postingan';
$active = 'video';
require __DIR__ . '/../includes/header.php';
?>
<div class="tabs" role="tablist">
  <a class="tab<?= $pf === '' ? ' is-active' : '' ?>" href="<?= url('user/video.php') ?>">Semua</a>
  <a class="tab<?= $pf === 'youtube' ? ' is-active' : '' ?>" href="<?= url('user/video.php?p=youtube') ?>"><?= icon('youtube', 16) ?> YouTube</a>
  <a class="tab<?= $pf === 'tiktok' ? ' is-active' : '' ?>" href="<?= url('user/video.php?p=tiktok') ?>"><?= icon('tiktok', 16) ?> TikTok</a>
  <?php if (is_admin()): ?><a class="btn btn-primary btn-sm tabs-end" href="<?= url('admin/postingan_form.php') ?>"><?= icon('plus', 16) ?> Tambah postingan</a><?php endif; ?>
</div>

<?php if (!$rows): ?>
  <section class="panel empty">
    <?= icon('video', 44) ?>
    <h3>Belum ada postingan video</h3>
    <p><?= is_admin() ? 'Tambahkan link YouTube atau TikTok pertama Anda.' : 'Admin belum menambahkan video.' ?></p>
    <?php if (is_admin()): ?><a class="btn btn-primary" href="<?= url('admin/postingan_form.php') ?>"><?= icon('plus', 18) ?> Tambah postingan</a><?php endif; ?>
  </section>
<?php else: ?>
  <section class="vgrid">
  <?php foreach ($rows as $i => $v): $thumb = video_thumb($v); $emb = embed_url($v); ?>
    <article class="vcard rv" style="--d:<?= round(min($i, 8) * .07, 2) ?>s">
      <?php if ($emb): ?>
        <button type="button" class="vthumb vt-<?= $v['platform'] === 'youtube' ? 'yt' : 'tt' ?>" data-video
                data-embed="<?= e($emb) ?>" data-platform="<?= e($v['platform']) ?>" data-title="<?= e($v['judul']) ?>" data-url="<?= e($v['url']) ?>"
                <?= $auto === (int) $v['id'] ? 'data-autoplay="1"' : '' ?> aria-label="Putar <?= e($v['judul']) ?>">
          <?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt="" loading="lazy"><?php endif; ?>
          <span class="vplay"><?= icon('play', 26) ?></span>
          <?= platform_badge($v['platform']) ?>
        </button>
      <?php else: ?>
        <a class="vthumb vt-tt" href="<?= e($v['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Buka di TikTok">
          <span class="vplay"><?= icon('link', 24) ?></span>
          <?= platform_badge($v['platform']) ?>
        </a>
      <?php endif; ?>
      <div class="vbody">
        <h3><?= e($v['judul']) ?></h3>
        <?php if ($v['deskripsi']): ?><p><?= e(excerpt($v['deskripsi'], 120)) ?></p><?php endif; ?>
        <div class="vmeta">
          <span><?= icon('calendar', 15) ?><?= tgl_indo($v['created_at'], true) ?></span>
          <a href="<?= e($v['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 15) ?> Buka link</a>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
  </section>
  <?= pagination_html($pg) ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
