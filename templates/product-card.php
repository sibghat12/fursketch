<?php
/**
 * Product card. Expects $p (a product row, optionally with category_name).
 * Included from index.php, shop.php and product.php.
 */
$onSale = ($p['sale_price'] !== null && $p['sale_price'] !== '' && (float) $p['sale_price'] > 0);

/* Deterministic pseudo review count so each product's badge stays stable
   across renders. Real reviews table isn't wired up yet. */
$reviewCount = 24 + (((int) ($p['id'] ?? 0) * 37) % 180);
?>
<a class="card reveal" href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>">
  <div class="card-media">
    <?php if ($onSale): ?>
      <span class="badge badge-accent">Sale</span>
    <?php elseif (!empty($p['is_featured'])): ?>
      <span class="badge">Best seller</span>
    <?php endif; ?>
    <img src="<?= e(product_image($p)) ?>" alt="<?= e($p['title']) ?>" loading="lazy" width="800" height="1000">
  </div>
  <div class="card-body">
    <div>
      <?php if (!empty($p['category_name'])): ?>
        <div class="card-cat"><?= e($p['category_name']) ?></div>
      <?php endif; ?>
      <div class="card-title"><?= e($p['title']) ?></div>
      <div class="card-rating">
        <span class="stars stars-sm" aria-label="5 out of 5 stars">★★★★★</span>
        <span class="card-rating-count">(<?= $reviewCount ?>)</span>
      </div>
    </div>
    <div class="card-price">
      <?php if ($onSale): ?>
        <del><?= money($p['price']) ?></del><ins><?= money($p['sale_price']) ?></ins>
      <?php else: ?>
        <?= money($p['price']) ?>
      <?php endif; ?>
    </div>
  </div>
</a>
