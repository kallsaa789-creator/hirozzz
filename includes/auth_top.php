<?php /** Layout halaman masuk/daftar dengan animasi. Variabel: $pageTitle */ ?>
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
</head>
<body class="auth-body">
<canvas id="bgCanvas" aria-hidden="true"></canvas>
<div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>

<div class="auth-wrap">
  <section class="auth-stage" aria-hidden="true">
    <div class="auth-brand">
      <img class="brand-logo" src="<?= url('assets/img/logo.png') ?>" alt="">
      <span class="brand-name"><?= e(app_name()) ?></span>
    </div>
    <div class="polaroids" id="polaroids">
<?php foreach ([1 => 26, 2 => 40, 3 => 18, 4 => 34] as $i => $depth): $img = login_img($i); ?>
      <figure class="polaroid p<?= $i ?>" data-depth="<?= $depth ?>"><div class="pic <?= $img ? '' : 'pic-' . ['', 'a', 'b', 'c', 'd'][$i] ?>"><?php if ($img): ?><img src="<?= e($img) ?>" alt=""><?php endif; ?></div><figcaption><?= e(setting("polaroid_$i")) ?></figcaption></figure>
<?php endforeach; ?>
    </div>
    <div class="auth-copy">
      <h2><?= e(setting('login_headline')) ?></h2>
      <p><?= e(setting('login_desc')) ?></p>
    </div>
  </section>

  <section class="auth-panel">
    <div class="auth-card">
      <img class="auth-card-logo" src="<?= url('assets/img/logo.png') ?>" alt="<?= e(app_name()) ?>">
