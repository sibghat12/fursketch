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
$categories = all('SELECT * FROM categories ORDER BY sort_order LIMIT 6');

$testimonials = [
    [
        'quote'   => 'Arrived within minutes of paying. Printed at A3 and it looks like an original painting — Mum cried when she opened the frame.',
        'name'    => 'Hannah M.',
        'context' => 'Bought Golden Wash',
        'stars'   => 5,
    ],
    [
        'quote'   => 'I sent three blurry phone shots of Otto and asked for something we could hang in the hall. What came back was better than the photos deserved.',
        'name'    => 'Daniel & Otto',
        'context' => 'Commissioned portrait',
        'stars'   => 5,
    ],
    [
        'quote'   => 'Quiet, considered work. This isn\'t a print factory — you can feel someone actually looked at the reference.',
        'name'    => 'Ruth K.',
        'context' => 'Three pieces bought',
        'stars'   => 5,
    ],
];

$pageTitle = SITE_NAME . ' — ' . setting('site_tagline', 'Hand-drawn dog illustrations');
require __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO — small centered text, no image ================= -->
<section class="hero-simple">
  <div class="container">
    <p class="eyebrow">Illustration studio · Est. 2024</p>
    <h1 class="display">
      Dog illustrations, <em>drawn by hand</em>.
    </h1>
    <p class="lead">
      Instant digital downloads and signed custom portraits.
      Print-ready files delivered to your inbox in minutes.
    </p>

    <div class="hero-simple-actions">
      <a class="btn" href="<?= url('shop.php') ?>">Shop illustrations</a>
      <a class="btn btn-light" href="<?= url('custom.php') ?>">Custom portrait</a>
    </div>

    <?php if ($categories): ?>
    <div class="pill-row">
      <a class="pill is-active" href="<?= url('shop.php') ?>">All</a>
      <?php foreach ($categories as $cat): ?>
        <a class="pill" href="<?= url('shop.php?category=' . urlencode($cat['slug'])) ?>"><?= e($cat['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ================= VALUE STRIP ================= -->
<section class="value-strip">
  <div class="container value-strip-inner">
    <div class="value-item">
      <span class="value-item-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v14m0 0l-5-5m5 5l5-5M4 21h16"/></svg>
      </span>
      <div>
        <strong>Instant download</strong>
        <span>Files arrive by email</span>
      </div>
    </div>
    <div class="value-item">
      <span class="value-item-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="1"/><path d="M3 9h18M9 3v18"/></svg>
      </span>
      <div>
        <strong>Print-ready</strong>
        <span>300 dpi up to A2</span>
      </div>
    </div>
    <div class="value-item">
      <span class="value-item-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
      </span>
      <div>
        <strong>Free proofs</strong>
        <span>On every commission</span>
      </div>
    </div>
    <div class="value-item">
      <span class="value-item-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
      </span>
      <div>
        <strong>4.9 · 380 reviews</strong>
        <span>1,200+ pet parents</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= FEATURED PRODUCTS ================= -->
<?php if ($featured): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div class="section-head-copy">
        <p class="eyebrow mb-0">Featured</p>
        <h2 class="h2">Best sellers</h2>
      </div>
      <a class="link-underline small" href="<?= url('shop.php') ?>">View all →</a>
    </div>

    <div class="grid grid-4">
      <?php foreach ($featured as $p): ?>
        <?php include __DIR__ . '/templates/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= LATEST ================= -->
<?php if ($latest): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <div class="section-head-copy">
        <p class="eyebrow mb-0">New in</p>
        <h2 class="h2">Latest illustrations</h2>
      </div>
      <a class="link-underline small" href="<?= url('shop.php') ?>">Shop all →</a>
    </div>

    <div class="grid grid-4">
      <?php foreach ($latest as $p): ?>
        <?php include __DIR__ . '/templates/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= HOW IT WORKS ================= -->
<section class="section">
  <div class="container">
    <div class="section-head" style="justify-content:flex-start">
      <div class="section-head-copy">
        <p class="eyebrow mb-0">How it works</p>
        <h2 class="h2">Three steps to a print</h2>
      </div>
    </div>

    <div class="steps">
      <div class="step">
        <span class="step-num">1</span>
        <h3>Choose your illustration</h3>
        <p>Pick from the shop, or send a photo for a custom portrait.</p>
      </div>
      <div class="step">
        <span class="step-num">2</span>
        <h3>Pay securely with PayPal</h3>
        <p>Card or PayPal balance. Your details never touch this site.</p>
      </div>
      <div class="step">
        <span class="step-num">3</span>
        <h3>Download &amp; print</h3>
        <p>A private link arrives by email. 300 dpi, ready to print at A2.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= TESTIMONIALS ================= -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <div class="section-head-copy">
        <p class="eyebrow mb-0">Reviews</p>
        <h2 class="h2">What buyers say</h2>
      </div>
      <span class="small muted">
        <span class="stars">★★★★★</span>
        &nbsp;4.9 from 380+ reviews
      </span>
    </div>

    <div class="grid grid-3">
      <?php foreach ($testimonials as $t): ?>
        <blockquote class="testimonial">
          <span class="stars"><?= str_repeat('★', (int) $t['stars']) . str_repeat('☆', 5 - (int) $t['stars']) ?></span>
          <p class="testimonial-quote">&ldquo;<?= e($t['quote']) ?>&rdquo;</p>
          <footer class="testimonial-foot">
            <span class="testimonial-name"><?= e($t['name']) ?></span>
            <span class="testimonial-context"><?= e($t['context']) ?></span>
          </footer>
        </blockquote>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= NEWSLETTER ================= -->
<section class="newsletter-section">
  <div class="container">
    <p class="eyebrow">Studio notes</p>
    <h2 class="h2">New illustrations, occasionally.</h2>
    <p class="lead">No noise. Just a short email when new drawings go up in the shop.</p>
    <form class="newsletter-inline" method="post" action="<?= url('subscribe.php') ?>">
      <?= csrf_field() ?>
      <label class="visually-hidden" for="nl-hero-email">Email address</label>
      <input id="nl-hero-email" type="email" name="email" placeholder="you@example.com" required>
      <button class="btn btn-sm" type="submit">Join</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
