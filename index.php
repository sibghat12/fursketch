<?php
require __DIR__ . '/includes/bootstrap.php';

$featured = all(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
       FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.is_active = 1 AND p.is_featured = 1
      ORDER BY p.created_at DESC LIMIT 4'
);
$latest = all(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
       FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.is_active = 1
      ORDER BY p.created_at DESC LIMIT 8'
);
$categories  = all('SELECT * FROM categories ORDER BY sort_order');
$totalPieces = (int) scalar('SELECT COUNT(*) FROM products WHERE is_active = 1');

$pageTitle = SITE_NAME . ' — ' . setting('site_tagline', 'Hand-drawn dog illustrations');
require __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero">
  <div class="container hero-grid">
    <div>
      <p class="eyebrow">Illustration studio · Digital downloads</p>
      <h1 class="display"><?= e(setting('hero_heading', 'Dog illustrations, drawn by hand.')) ?></h1>
      <p class="lead mt-24"><?= e(setting('hero_text', '')) ?></p>

      <div class="hero-actions">
        <a class="btn" href="<?= url('shop.php') ?>">Browse illustrations</a>
        <a class="btn btn-outline" href="<?= url('custom.php') ?>">Commission your dog</a>
      </div>

      <div class="hero-meta">
        <div><strong><?= $totalPieces ?></strong> pieces in the shop</div>
        <div><strong>300</strong> dpi print-ready files</div>
        <div><strong>5–10</strong> days for a custom portrait</div>
      </div>
    </div>

    <div class="hero-art">
      <img src="<?= url('assets/img/hero.svg') ?>" alt="A Fursketch dog illustration" width="800" height="1000">
    </div>
  </div>
</section>

<!-- ================= FEATURED ================= -->
<?php if ($featured): ?>
<section class="section-tight">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow mb-0">Selected work</p>
        <h2 class="h2">Featured illustrations</h2>
      </div>
      <a class="link-underline small" href="<?= url('shop.php') ?>">View everything →</a>
    </div>

    <div class="grid grid-4">
      <?php foreach ($featured as $p): ?>
        <?php include __DIR__ . '/templates/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= HOW IT WORKS ================= -->
<section class="section section-alt mt-48">
  <div class="container">
    <div class="center" style="margin-bottom:56px">
      <p class="eyebrow">How it works</p>
      <h2 class="h2">From screen to wall in three steps</h2>
    </div>

    <div class="steps">
      <div class="step reveal">
        <h3>Choose your illustration</h3>
        <p>Pick something from the shop, or send a photo of your own dog for a custom portrait.</p>
      </div>
      <div class="step reveal">
        <h3>Pay securely with PayPal</h3>
        <p>Checkout is handled by PayPal. Card or PayPal balance — your details never touch this site.</p>
      </div>
      <div class="step reveal">
        <h3>Download and print</h3>
        <p>A private download link arrives by email straight away. Files are 300 dpi and print beautifully up to A2.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= CATEGORIES ================= -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow mb-0">Browse</p>
        <h2 class="h2">By collection</h2>
      </div>
    </div>
    <div class="filters" style="border-bottom:none;margin-bottom:0">
      <?php foreach ($categories as $cat): ?>
        <a class="chip" href="<?= url('shop.php?category=' . urlencode($cat['slug'])) ?>"><?= e($cat['name']) ?></a>
      <?php endforeach; ?>
      <a class="chip" href="<?= url('shop.php') ?>">Everything</a>
    </div>
  </div>
</section>

<!-- ================= LATEST ================= -->
<section class="section-tight">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow mb-0">The shop</p>
        <h2 class="h2">Latest drawings</h2>
      </div>
      <a class="link-underline small" href="<?= url('shop.php') ?>">All illustrations →</a>
    </div>

    <div class="grid grid-4">
      <?php foreach ($latest as $p): ?>
        <?php include __DIR__ . '/templates/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= CUSTOM PORTRAIT BAND ================= -->
<section class="section section-alt">
  <div class="container hero-grid">
    <div>
      <p class="eyebrow">Custom portraits</p>
      <h2 class="h2">Send a photo. Get your dog, drawn.</h2>
      <p class="lead mt-16"><?= e(setting('commission_intro', '')) ?></p>
      <ul class="trust mt-24" style="padding:0">
        <li><span class="tick">—</span> Upload up to three reference photos</li>
        <li><span class="tick">—</span> A quote by email within 24 hours, no obligation</li>
        <li><span class="tick">—</span> Pay only when you are happy with the price</li>
        <li><span class="tick">—</span> Delivered as high-resolution print-ready files</li>
      </ul>
      <div class="hero-actions">
        <a class="btn" href="<?= url('custom.php') ?>">Start a commission</a>
      </div>
    </div>
    <div class="hero-art" style="aspect-ratio:1/1">
      <img src="<?= url('assets/img/samples/sample-4.svg') ?>" alt="Custom dog portrait example">
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
