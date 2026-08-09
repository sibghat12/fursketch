<?php
require __DIR__ . '/includes/bootstrap.php';
http_response_code(404);
$pageTitle = 'Page not found · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container center">
    <p class="eyebrow">404</p>
    <h1 class="display">This page has wandered off.</h1>
    <p class="lead mt-24" style="margin-left:auto;margin-right:auto">
      Nothing here — but there are plenty of dogs a click away.
    </p>
    <div class="hero-actions" style="justify-content:center">
      <a class="btn" href="<?= url('shop.php') ?>">Browse illustrations</a>
      <a class="btn btn-outline" href="<?= url('index.php') ?>">Go home</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
