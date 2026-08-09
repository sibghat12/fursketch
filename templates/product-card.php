<?php
/**
 * Product card. Expects $p (a product row, optionally with category_name).
 * Included from index.php, shop.php and product.php.
 */
$onSale = ($p['sale_price'] !== null && $p['sale_price'] !== '' && (float) $p['sale_price'] > 0);
?>
<a class="card reveal" href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>">
  <div class="card-media">
    <?php if ($onSale): ?>
      <span class="badge badge-accent">Sale</span>
    <?php elseif (!empty($p['is_featured'])): ?>
      <span class="badge">Featured</span>
    <?php endif; ?>
    <img src="<?= e(product_image($p)) ?>" alt="<?= e($p['title']) ?>" loading="lazy" width="800" height="1000">
  </div>
  <div class="card-body">
    <div>
      <?php if (!empty($p['category_name'])): ?>
        <div class="card-cat"><?= e($p['category_name']) ?></div>
      <?php endif; ?>
      <div class="card-title"><?= e($p['title']) ?></div>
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
