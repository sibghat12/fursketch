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
$categories  = all('SELECT * FROM categories ORDER BY sort_order LIMIT 4');
$totalPieces = (int) scalar('SELECT COUNT(*) FROM products WHERE is_active = 1');
$firstProduct = $featured[0] ?? ($latest[0] ?? null);

/* Static, curated testimonials. */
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

/* Map each category slug to a lifestyle backdrop for the category tiles.
   Falls back to a generic backdrop if the slug isn't known. */
$catImages = [
    'line-portraits' => 'assets/img/lifestyle/single-frame.jpg',
    'watercolour'    => 'assets/img/lifestyle/workspace.jpg',
    'breed-studies'  => 'assets/img/lifestyle/dog-window.jpg',
    'printable-sets' => 'assets/img/lifestyle/gallery-wall.jpg',
];

$pageTitle = SITE_NAME . ' — ' . setting('site_tagline', 'Hand-drawn dog illustrations');
require __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO — full-bleed image, dark overlay ================= -->
<section class="hero-full">
  <div class="hero-full-image">
    <img src="<?= url('assets/img/lifestyle/hero.jpg') ?>" alt="A framed illustration caught in evening light">
  </div>
  <div class="container hero-full-content">
    <p class="eyebrow">Illustration studio · Est. 2024</p>
    <h1 class="display">
      Dogs, drawn <em>slowly</em>, delivered by email.
    </h1>
    <p class="lead">
      A small studio of considered watercolour and line work.
      Instant digital downloads, plus signed custom portraits of your own dog.
    </p>

    <div class="hero-full-actions">
      <a class="btn btn-primary" href="<?= url('shop.php') ?>">Browse the shop</a>
      <a class="btn" href="<?= url('custom.php') ?>">Commission a portrait →</a>
    </div>

    <div class="hero-badge-row">
      <span>Instant download</span>
      <span>300 dpi, print-ready to A2</span>
      <span>Free proofs on every commission</span>
      <span>1,200+ pet parents since 2024</span>
    </div>
  </div>
</section>

<!-- ================= CREDENTIALS strip ================= -->
<section class="credentials">
  <div class="container credentials-inner">
    <span class="stars">★★★★★</span>
    <span>4.9 average from 380+ reviews</span>
    <span>1,200+ portraits drawn</span>
    <span>Shipped as files, framed by you</span>
  </div>
</section>

<!-- ================= BEST SELLERS ================= -->
<?php if ($featured): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div class="section-head-copy">
        <p class="eyebrow mb-0">Best sellers</p>
        <h2 class="h2">Loved this month</h2>
        <p class="lead mt-16">The four pieces most people took home. Each prints beautifully at A4 through A2 and arrives the moment you check out.</p>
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

<!-- ================= EDITORIAL SPLIT — meet the artist ================= -->
<section class="section section-alt">
  <div class="container split">
    <div class="split-image split-image-tall">
      <img src="<?= url('assets/img/lifestyle/workspace.jpg') ?>" alt="Watercolour palette, brushes and paper on a studio bench">
    </div>
    <div class="split-body">
      <p class="eyebrow">Inside the studio</p>
      <h2 class="h1">One studio, one pencil, one very patient terrier.</h2>
      <p class="lead mt-24"><?= e(setting('about_text', 'Fursketch began with one scruffy terrier and a sketchbook. Every illustration is drawn by hand, then finished digitally so it prints beautifully at any size.')) ?></p>
      <p class="mt-16" style="color:var(--ink-2)">Every piece begins on paper before it becomes a file. Custom portraits go through a proof step so you can steer the drawing before it is finalised — nothing is charged until you are happy with the result.</p>

      <div class="split-stats">
        <div>
          <strong>1,200+</strong>
          <span>Portraits drawn</span>
        </div>
        <div>
          <strong>4.9<span class="stars stars-sm" style="margin-left:6px">★★★★★</span></strong>
          <span>Average rating</span>
        </div>
        <div>
          <strong>5&ndash;10<span style="font-size:.7em;color:var(--muted);margin-left:6px">days</span></strong>
          <span>Turnaround, average</span>
        </div>
      </div>

      <div class="hero-full-actions">
        <a class="btn" href="<?= url('about.php') ?>">Read the studio story</a>
      </div>
    </div>
  </div>
</section>

<!-- ================= DIVIDER — brush texture with italic quote ================= -->
<section class="divider-band">
  <img src="<?= url('assets/img/lifestyle/brush.jpg') ?>" alt="A watercolour brush bleeding into paper">
  <p class="divider-band-text">
    &ldquo;Every dog gets the same brush, the same paper, and about as long as it takes to make a good cup of tea.&rdquo;
  </p>
</section>

<!-- ================= CATEGORY TILES with lifestyle backdrops ================= -->
<section class="section-tight">
  <div class="container">
    <div class="section-head">
      <div class="section-head-copy">
        <p class="eyebrow mb-0">The collections</p>
        <h2 class="h2">Browse by feel</h2>
      </div>
      <a class="link-underline small" href="<?= url('shop.php') ?>">All illustrations →</a>
    </div>
  </div>
  <div class="cat-tiles">
    <?php foreach ($categories as $cat):
      $img = $catImages[$cat['slug']] ?? 'assets/img/lifestyle/gallery-wall.jpg';
    ?>
      <a class="cat-tile" href="<?= url('shop.php?category=' . urlencode($cat['slug'])) ?>">
        <img src="<?= url($img) ?>" alt="<?= e($cat['name']) ?> collection">
        <span class="cat-tile-label">
          <span><?= e($cat['name']) ?></span>
          <span class="cat-tile-arrow">→</span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= WALL BANNER — gallery wall backdrop with CTA ================= -->
<?php if ($firstProduct): ?>
<section class="wall">
  <div class="wall-bg">
    <img src="<?= url('assets/img/lifestyle/gallery-wall.jpg') ?>" alt="Framed prints on a wall">
  </div>
  <div class="container wall-content">
    <p class="eyebrow">On the wall</p>
    <h2 class="h1">In the homes of a<br>thousand-odd dog people.</h2>
    <p class="lead mt-24" style="max-width:52ch">
      Files download at 300 dpi so they print sharp anywhere from A5 up to A2.
      Frame the way you like, in a room you love.
    </p>
    <div class="hero-full-actions">
      <a class="btn btn-primary" href="<?= url('shop.php') ?>">Choose an illustration</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= HOW IT WORKS ================= -->
<section class="section">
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
        <p>A private link arrives by email straight away. Files are 300 dpi and print beautifully up to A2.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= TESTIMONIALS ================= -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <div class="section-head-copy">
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
<?php if ($latest): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div class="section-head-copy">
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
<?php endif; ?>

<!-- ================= COMMISSION SPLIT ================= -->
<section class="section section-alt">
  <div class="container split">
    <div class="split-body">
      <p class="eyebrow">Custom portraits</p>
      <h2 class="h1">Send a photo.<br>Get your dog, drawn.</h2>
      <p class="lead mt-24"><?= e(setting('commission_intro', 'Send a photo of your dog and I will draw them. Portraits take 5–10 days and arrive as high-resolution files ready to print.')) ?></p>
      <ul class="trust mt-32" style="padding:0">
        <li><span class="tick">◆</span> Upload up to three reference photos</li>
        <li><span class="tick">◆</span> A quote by email within 24 hours, no obligation</li>
        <li><span class="tick">◆</span> Pay only when you are happy with the price</li>
        <li><span class="tick">◆</span> Delivered as high-resolution print-ready files</li>
      </ul>
      <div class="hero-full-actions">
        <a class="btn btn-primary" href="<?= url('custom.php') ?>">Start a commission</a>
        <span class="small muted" style="align-self:center">Usually replied to within a day.</span>
      </div>
    </div>
    <div class="split-image split-image-tall">
      <img src="<?= url('assets/img/lifestyle/dog-window.jpg') ?>" alt="A dog looking out through a wooden window frame">
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
