<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = trim($_GET['slug'] ?? '');
$p = one(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
       FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.slug = ? AND p.is_active = 1',
    [$slug]
);

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Not found · ' . SITE_NAME;
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty">'
       . '<p class="h2">That illustration isn\'t here.</p>'
       . '<p class="mt-16"><a class="btn mt-16" href="' . url('shop.php') . '">Back to the shop</a></p>'
       . '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$onSale = ($p['sale_price'] !== null && $p['sale_price'] !== '' && (float) $p['sale_price'] > 0);
$price  = $onSale ? (float) $p['sale_price'] : (float) $p['price'];
$inCart = array_key_exists((int) $p['id'], cart_items_raw());

$related = all(
    'SELECT p.*, c.name AS category_name FROM products p
       LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.is_active = 1 AND p.id <> ?
        AND (p.category_id = ? OR ? IS NULL)
      ORDER BY p.created_at DESC LIMIT 4',
    [$p['id'], $p['category_id'], $p['category_id']]
);

$pageTitle = $p['title'] . ' · ' . SITE_NAME;
$pageDesc  = excerpt($p['description'], 155);
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container">
    <p class="small muted mb-32">
      <a class="link-underline" href="<?= url('shop.php') ?>">Shop</a>
      <?php if ($p['category_name']): ?>
        &nbsp;/&nbsp;<a class="link-underline" href="<?= url('shop.php?category=' . urlencode($p['category_slug'])) ?>"><?= e($p['category_name']) ?></a>
      <?php endif; ?>
      &nbsp;/&nbsp;<span><?= e($p['title']) ?></span>
    </p>

    <div class="product-layout">
      <figure class="product-figure" style="margin:0">
        <img src="<?= e(product_image($p)) ?>" alt="<?= e($p['title']) ?>" width="800" height="1000">
      </figure>

      <div class="product-side">
        <?php if ($p['category_name']): ?>
          <p class="eyebrow mb-0"><?= e($p['category_name']) ?></p>
        <?php endif; ?>
        <h1 class="h1" style="font-size:clamp(1.7rem,3vw,2.4rem);margin-top:10px"><?= e($p['title']) ?></h1>

        <div class="price-row">
          <span class="price-now"><?= money($price) ?></span>
          <?php if ($onSale): ?><span class="price-was"><?= money($p['price']) ?></span><?php endif; ?>
        </div>

        <?php if ($p['description']): ?>
          <p style="color:var(--ink-2)"><?= nl2br(e($p['description'])) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= url('cart.php') ?>" class="mt-24" data-once>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
          <?php if ($inCart): ?>
            <a class="btn btn-block" href="<?= url('cart.php') ?>">In your cart — view cart</a>
          <?php else: ?>
            <button class="btn btn-block" type="submit">Add to cart — <?= money($price) ?></button>
          <?php endif; ?>
        </form>
        <a class="btn btn-outline btn-block mt-8" href="<?= url('custom.php') ?>" style="margin-top:10px">Want your own dog drawn?</a>

        <ul class="trust mt-24" style="padding:0">
          <li><span class="tick">✓</span> Instant download after payment</li>
          <li><span class="tick">✓</span> 300 dpi, print-ready to A2</li>
          <li><span class="tick">✓</span> Secure PayPal checkout</li>
          <li><span class="tick">✓</span> Personal-use licence included</li>
        </ul>

        <div class="spec-list">
          <?php if ($p['formats']): ?>
            <div><span class="k">File formats</span><span><?= e($p['formats']) ?></span></div>
          <?php endif; ?>
          <?php if ($p['dimensions']): ?>
            <div><span class="k">Dimensions</span><span><?= e($p['dimensions']) ?></span></div>
          <?php endif; ?>
          <?php if ($p['file_size']): ?>
            <div><span class="k">File size</span><span><?= e(filesize_human($p['file_size'])) ?></span></div>
          <?php endif; ?>
          <div><span class="k">Delivery</span><span>Email link, immediately</span></div>
          <div><span class="k">Licence</span><span><a class="link-underline" href="<?= url('licence.php') ?>">Personal use</a></span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2 class="h2">You might also like</h2></div>
      <a class="link-underline small" href="<?= url('shop.php') ?>">All illustrations →</a>
    </div>
    <div class="grid grid-4">
      <?php foreach ($related as $p): ?>
        <?php include __DIR__ . '/templates/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
