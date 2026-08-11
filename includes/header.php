<?php
/** Shared site header. Set $pageTitle / $pageDesc before including. */
$pageTitle = $pageTitle ?? SITE_NAME . ' — ' . setting('site_tagline', 'Dog illustrations');
$pageDesc  = $pageDesc  ?? 'Hand-drawn dog illustrations as instant digital downloads, plus custom portraits of your own dog.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,400;0,9..144,500;1,9..144,300;1,9..144,400&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: date('YmdHi') ?>">
</head>
<body>

<div class="topbar">
  <div class="container topbar-inner">
    <a class="topbar-item" href="mailto:<?= e(setting('contact_email', SITE_EMAIL)) ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
      <?= e(setting('contact_email', SITE_EMAIL)) ?>
    </a>
    <span class="topbar-tagline"><?= e(setting('site_tagline', 'Hand-drawn dog illustrations')) ?></span>
    <a class="topbar-item" href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('contact_phone', '+1 555 010 4242'))) ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012 4.2 2 2 0 014 2h3a2 2 0 012 1.7c.1.9.3 1.7.6 2.5a2 2 0 01-.5 2.1L7.9 9.6a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.5c.8.3 1.6.5 2.5.6a2 2 0 011.7 2z"/></svg>
      <?= e(setting('contact_phone', '+1 555 010 4242')) ?>
    </a>
  </div>
</div>

<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= url('index.php') ?>">Fur<span>sketch</span></a>

    <button class="nav-toggle" aria-label="Menu" aria-expanded="false" data-nav-toggle>
      <span></span><span></span><span></span>
    </button>

    <nav class="nav" data-nav>
      <a href="<?= url('shop.php') ?>" class="<?= is_page('shop.php') || is_page('product.php') ? 'is-active' : '' ?>">Shop</a>
      <a href="<?= url('custom.php') ?>" class="<?= is_page('custom.php') ? 'is-active' : '' ?>">Custom portrait</a>
      <a href="<?= url('about.php') ?>" class="<?= is_page('about.php') ? 'is-active' : '' ?>">About</a>
      <a href="<?= url('contact.php') ?>" class="<?= is_page('contact.php') ? 'is-active' : '' ?>">Contact</a>
      <a href="<?= url('cart.php') ?>" class="cart-link <?= is_page('cart.php') ? 'is-active' : '' ?>">
        Cart <?php if (cart_count()): ?><span class="cart-count"><?= cart_count() ?></span><?php endif; ?>
      </a>
    </nav>
  </div>
</header>

<main>
<?php foreach (flashes() as $f): ?>
  <div class="container" style="padding-top:24px">
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
  </div>
<?php endforeach; ?>
