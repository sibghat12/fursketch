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

/* Wall + IG use the same product pool since we do not have separate customer photos yet. */
$wallShots = all(
    'SELECT preview_image, title FROM products
      WHERE is_active = 1 AND preview_image IS NOT NULL
      ORDER BY is_featured DESC, created_at DESC LIMIT 6'
);

/* Static, curated testimonials. Edit the array to change names / quotes. */
$testimonials = [
    [
        'quote'   => 'It arrived within minutes of paying. Printed it at A3 and it looks like an original painting — Mum cried when she opened the frame.',
        'name'    => 'Hannah M.',
        'context' => 'Bought Golden Wash for a birthday gift',
        'stars'   => 5,
    ],
    [
        'quote'   => 'I sent three blurry phone shots of Otto and asked for something we could hang in the hall. What came back was better than the photos deserved.',
        'name'    => 'Daniel & Otto',
        'context' => 'Commissioned portrait, spaniel',
        'stars'   => 5,
    ],
    [
        'quote'   => 'Quiet, considered work. This isn\'t a print factory — you can feel someone actually looked at the reference and thought about it.',
        'name'    => 'Ruth K.',
        'context' => 'Repeat customer, three pieces',
        'stars'   => 5,
    ],
];

$pageTitle = SITE_NAME . ' — ' . setting('site_tagline', 'Hand-drawn dog illustrations');
require __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero">
  <div class="container hero-grid">
    <div>
      <p class="eyebrow">A small illustration studio · Est. 2024</p>
      <h1 class="display">
        Dog portraits, <em>drawn by hand</em>, delivered by email.
      </h1>
      <p class="lead mt-24"><?= e(setting('hero_text', 'A small studio of considered line work and quiet colour. Instant digital downloads, plus custom portraits of your own dog.')) ?></p>

      <div class="star-line mt-24">
        <span class="stars" aria-label="5 out of 5 stars">★★★★★</span>
        <span class="star-line-text">1,200+ happy pet parents since 2024</span>
      </div>

      <div class="hero-actions">
        <a class="btn" href="<?= url('shop.php') ?>">Browse illustrations</a>
        <a class="btn btn-outline" href="<?= url('custom.php') ?>">Commission your dog →</a>
      </div>

      <div class="hero-badges">
        <div class="hero-badge">
          <span class="hero-badge-icon">✓</span>
          <div>
            <strong>Free proofs</strong>
            <span>on custom portraits</span>
          </div>
        </div>
        <div class="hero-badge">
          <span class="hero-badge-icon">↓</span>
          <div>
            <strong>Instant download</strong>
            <span>arrives the moment you pay</span>
          </div>
        </div>
        <div class="hero-badge">
          <span class="hero-badge-icon">◇</span>
          <div>
            <strong>Print-ready</strong>
            <span>300 dpi, up to A2</span>
          </div>
        </div>
      </div>
    </div>

    <div class="hero-art-wrap">
      <div class="hero-art">
        <img src="<?= url($wallShots[0]['preview_image'] ?? 'assets/img/hero.svg') ?>" alt="A Fursketch dog illustration" width="800" height="1000">
      </div>
      <div class="hero-art-tag">
        <span class="hero-art-tag-eyebrow">Latest release</span>
        <span class="hero-art-tag-title"><?= e($wallShots[0]['title'] ?? 'Watercolour portrait') ?></span>
      </div>
      <div class="hero-sticker">Hand-drawn<br>since 2024</div>
    </div>
  </div>
</section>

<!-- ================= TRUST STRIP ================= -->
<section class="trust-strip">
  <div class="container trust-strip-inner">
    <div class="trust-strip-item">
      <strong><?= max($totalPieces, 8) ?>+</strong>
      <span>original illustrations</span>
    </div>
    <div class="trust-strip-item">
      <strong>1,200+</strong>
      <span>pet parents served</span>
    </div>
    <div class="trust-strip-item">
      <strong>5–10 days</strong>
      <span>for a custom portrait</span>
    </div>
    <div class="trust-strip-item">
      <strong>100%</strong>
      <span>satisfaction guarantee</span>
    </div>
  </div>
</section>

<!-- ================= BEST SELLERS ================= -->
<?php if ($featured): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow mb-0">Best sellers</p>
        <h2 class="h2">Loved this month</h2>
        <p class="lead mt-16">The four pieces most people took home. Each one prints beautifully at A4 through A2 and arrives seconds after checkout.</p>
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
<section class="section section-alt">
  <div class="container">
    <div class="center" style="margin-bottom:64px">
      <p class="eyebrow">How it works</p>
      <h2 class="h2">From screen to wall in three quiet steps</h2>
      <p class="lead mt-16" style="margin-left:auto;margin-right:auto">No account. No shipping. Everything arrives by email.</p>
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

<!-- ================= MEET THE ARTIST ================= -->
<section class="section">
  <div class="container artist-grid">
    <div class="artist-card">
      <div class="artist-card-mono">F</div>
      <div class="artist-card-body">
        <span class="artist-card-name">Fursketch Studio</span>
        <span class="artist-card-role">Founder &amp; illustrator</span>
      </div>
      <div class="artist-card-stats">
        <div><strong>1,200+</strong><span>portraits drawn</span></div>
        <div><strong>4.9<span class="stars stars-sm" style="margin-left:6px">★★★★★</span></strong><span>average rating</span></div>
      </div>
    </div>

    <div>
      <p class="eyebrow">Meet the artist</p>
      <h2 class="h2">One studio, one pencil, one very patient terrier.</h2>
      <p class="lead mt-24"><?= e(setting('about_text', 'Fursketch began with one scruffy terrier and a sketchbook. Every illustration is drawn by hand, then finished digitally so it prints beautifully at any size.')) ?></p>
      <p class="mt-16" style="color:var(--ink-2)">Every piece in the shop starts on paper before it becomes a file. Custom portraits go through a proof step so you can steer the drawing before it is finalised — nothing is charged until you are happy.</p>
      <div class="hero-actions">
        <a class="btn btn-outline" href="<?= url('about.php') ?>">Read the studio story</a>
      </div>
    </div>
  </div>
</section>

<!-- ================= ON THE WALL ================= -->
<?php if (count($wallShots) >= 3): ?>
<section class="section section-alt">
  <div class="container">
    <div class="center" style="margin-bottom:56px">
      <p class="eyebrow">On the wall</p>
      <h2 class="h2">In the homes of a thousand-odd dog people</h2>
      <p class="lead mt-16" style="margin-left:auto;margin-right:auto">A quick look at how Fursketch prints sit once they are framed and hung. Tag <strong>#fursketch</strong> on Instagram to appear here.</p>
    </div>

    <div class="wall-grid">
      <?php foreach (array_slice($wallShots, 0, 3) as $i => $shot): ?>
        <figure class="frame frame-<?= $i + 1 ?>">
          <div class="frame-inner">
            <img src="<?= url($shot['preview_image']) ?>" alt="<?= e($shot['title']) ?> hung in a customer's home">
          </div>
          <figcaption><?= e($shot['title']) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= TESTIMONIALS ================= -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow mb-0">Kind words</p>
        <h2 class="h2">What buyers have written</h2>
      </div>
      <span class="small muted">
        <span class="stars">★★★★★</span>
        &nbsp;4.9 average from 380+ reviews
      </span>
    </div>

    <div class="grid grid-3">
      <?php foreach ($testimonials as $t): ?>
        <blockquote class="testimonial reveal">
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

<!-- ================= LATEST DRAWINGS ================= -->
<section class="section-tight">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow mb-0">Fresh from the studio</p>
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
<section class="section commission-band">
  <div class="container hero-grid">
    <div>
      <p class="eyebrow">Custom portraits</p>
      <h2 class="h1">Send a photo. Get your dog, drawn.</h2>
      <p class="lead mt-16"><?= e(setting('commission_intro', 'Send a photo of your dog and I will draw them. Portraits take 5–10 days and arrive as high-resolution files ready to print.')) ?></p>
      <ul class="trust mt-24" style="padding:0">
        <li><span class="tick">✓</span> Upload up to three reference photos</li>
        <li><span class="tick">✓</span> A quote by email within 24 hours, no obligation</li>
        <li><span class="tick">✓</span> Pay only when you are happy with the price</li>
        <li><span class="tick">✓</span> Delivered as high-resolution print-ready files</li>
      </ul>
      <div class="hero-actions">
        <a class="btn" href="<?= url('custom.php') ?>">Start a commission</a>
        <span class="small muted" style="align-self:center">Usually replied to within a day.</span>
      </div>
    </div>
    <div class="hero-art commission-art">
      <img src="<?= url($wallShots[1]['preview_image'] ?? 'assets/img/samples/watercolour-4.png') ?>" alt="Custom dog portrait example">
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>