<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'About · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container hero-grid">
    <div>
      <p class="eyebrow">The studio</p>
      <h1 class="h1">One sketchbook, a great many dogs.</h1>
      <div class="lead mt-24"><?= nl2br(e(setting('about_text', ''))) ?></div>

      <div class="hero-meta">
        <div><strong>Hand</strong>drawn, always</div>
        <div><strong>300</strong> dpi files</div>
        <div><strong>24h</strong> reply on commissions</div>
      </div>
    </div>
    <div class="hero-art" style="aspect-ratio:1/1">
      <img src="<?= url('assets/img/samples/sample-3.svg') ?>" alt="A Fursketch illustration">
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="center" style="margin-bottom:52px">
      <p class="eyebrow">What you get</p>
      <h2 class="h2">Made to be printed, not just looked at</h2>
    </div>
    <div class="steps">
      <div class="step reveal">
        <h3>High resolution</h3>
        <p>Every file is supplied at 300 dpi, large enough to print at A3 or A2 without losing the line quality.</p>
      </div>
      <div class="step reveal">
        <h3>Several formats</h3>
        <p>Usually PNG with a transparent background, a flattened JPG, and a print-ready PDF where it makes sense.</p>
      </div>
      <div class="step reveal">
        <h3>Yours to keep</h3>
        <p>Download links stay live for <?= (int) DOWNLOAD_LINK_DAYS ?> days. Lost yours? Email and it will be re-sent.</p>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container container-narrow center">
    <h2 class="h2">Want your own dog on the wall?</h2>
    <p class="lead mt-16">Send a photo and I will draw them in the same hand as everything else in the shop.</p>
    <p class="mt-24"><a class="btn" href="<?= url('custom.php') ?>">Start a commission</a></p>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
