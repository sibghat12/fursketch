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
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>

<div class="announcement">
  <strong>New</strong> — Watercolour edition just added · Free proofs on every custom portrait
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
