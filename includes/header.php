<?php
/** Layout bagian atas (sidebar + topbar). Variabel: $pageTitle, $active */
$u = current_user();
$pageTitle = $pageTitle ?? 'Beranda';
$active = $active ?? '';
$menu = is_admin()
    ? [
        ['admin/index.php',          'dashboard', 'Dashboard',            'grid'],
        ['admin/kegiatan.php',       'kegiatan',  'Kelola Kegiatan',      'image'],
        ['admin/kegiatan_form.php',  'tambah',    'Tambah Kegiatan',      'plus'],
        ['admin/postingan.php',      'postingan', 'Kelola Postingan',     'link'],
        ['user/video.php',           'video',     'Video & Postingan',    'video'],
        ['admin/users.php',          'users',     'Kelola Pengguna',      'users'],
        ['admin/pengaturan.php',     'pengaturan','Pengaturan Tampilan',  'settings'],
        ['user/index.php',           'galeri',    'Lihat Galeri',         'eye'],
        ['profile.php',              'profil',    'Profil Saya',          'user'],
    ]
    : [
        ['user/index.php',           'galeri',    'Galeri Kegiatan', 'image'],
        ['user/video.php',           'video',     'Video & Postingan', 'video'],
        ['profile.php',              'profil',    'Profil Saya',     'user'],
    ];
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · <?= e(app_name()) ?></title>
<link rel="icon" type="image/png" href="<?= url('assets/img/favicon-64.png') ?>">
<link rel="apple-touch-icon" href="<?= url('assets/img/favicon.png') ?>">
<meta name="theme-color" content="#0a1b3d">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body class="app-body">
<div class="app">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url(home_for($u['role'])) ?>">
      <img class="brand-logo" src="<?= url('assets/img/logo.png') ?>" alt="Hiroz">
      <span class="brand-name"><?= e(app_name()) ?></span>
    </a>
    <nav class="nav" aria-label="Menu utama">
      <?php foreach ($menu as [$href, $key, $label, $ico]): ?>
        <a class="nav-item<?= $active === $key ? ' is-active' : '' ?>" href="<?= url($href) ?>">
          <?= icon($ico, 19) ?><span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-user">
      <a href="<?= url('profile.php') ?>" title="Profil saya"><?= avatar($u) ?></a>
      <div class="side-user-info">
        <strong><?= e($u['nama']) ?></strong>
        <span class="role-badge role-<?= e($u['role']) ?>"><?= $u['role'] === 'admin' ? 'Admin' : 'User' ?></span>
      </div>
      <a class="icon-btn" href="<?= url('logout.php') ?>" title="Keluar" aria-label="Keluar"><?= icon('logout', 18) ?></a>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" id="menuBtn" aria-label="Buka menu"><?= icon('menu', 22) ?></button>
      <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
      <span class="topbar-date"><?= tgl_indo(date('Y-m-d')) ?></span>
      <a class="topbar-me" href="<?= url('profile.php') ?>" title="Profil saya"><?= avatar($u, 'sm') ?></a>
    </header>
    <main class="content">
<?php if ($flash): ?>
      <div class="toast toast-<?= e($flash['type']) ?>" role="status">
        <?= icon($flash['type'] === 'success' ? 'check' : 'alert', 18) ?>
        <span><?= e($flash['msg']) ?></span>
        <button class="toast-x" aria-label="Tutup"><?= icon('x', 16) ?></button>
      </div>
<?php endif; ?>
