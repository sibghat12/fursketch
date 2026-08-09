<?php
require __DIR__ . '/includes/bootstrap.php';

/* ---------- actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $id = (int) ($_POST['product_id'] ?? 0);
        cart_add($id);
        flash('Added to your cart.');
        redirect('cart.php');
    }

    if ($action === 'remove') {
        cart_remove((int) ($_POST['product_id'] ?? 0));
        flash('Removed from your cart.');
        redirect('cart.php');
    }

    if ($action === 'clear') {
        cart_clear();
        flash('Your cart is empty again.');
        redirect('cart.php');
    }
}

$items    = cart_items();
$subtotal = cart_subtotal();

$pageTitle = 'Your cart · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container">
    <p class="eyebrow">Checkout</p>
    <h1 class="h1">Your cart</h1>

    <?php if (!$items): ?>
      <div class="empty">
        <p class="h3">There is nothing in your cart yet.</p>
        <p class="mt-16"><a class="btn mt-16" href="<?= url('shop.php') ?>">Browse illustrations</a></p>
      </div>
    <?php else: ?>
      <div class="product-layout mt-32" style="grid-template-columns:1.4fr .6fr">
        <div>
          <table class="table">
            <thead>
              <tr>
                <th>Illustration</th>
                <th class="num">Price</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
              <tr>
                <td>
                  <div class="cart-line">
                    <a href="<?= url('product.php?slug=' . urlencode($item['slug'])) ?>">
                      <img class="cart-thumb" src="<?= e(product_image($item)) ?>" alt="<?= e($item['title']) ?>">
                    </a>
                    <div>
                      <a class="card-title" href="<?= url('product.php?slug=' . urlencode($item['slug'])) ?>"><?= e($item['title']) ?></a>
                      <div class="small muted mt-8">Digital download · delivered by email</div>
                    </div>
                  </div>
                </td>
                <td class="num"><?= money($item['unit_price']) ?></td>
                <td class="num">
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="link-underline small muted"
                            style="background:none;border:none;cursor:pointer;padding:0">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>

          <div class="flex gap-16 wrap mt-24">
            <a class="link-underline small" href="<?= url('shop.php') ?>">← Keep browsing</a>
            <form method="post" style="margin-left:auto">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="clear">
              <button type="submit" class="link-underline small muted"
                      style="background:none;border:none;cursor:pointer;padding:0">Empty cart</button>
            </form>
          </div>
        </div>

        <aside>
          <div class="summary">
            <h2 class="h3 mb-16">Summary</h2>
            <div class="summary-row"><span>Items</span><span><?= count($items) ?></span></div>
            <div class="summary-row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
            <div class="summary-row"><span>Delivery</span><span>Digital — free</span></div>
            <div class="summary-row summary-total"><span>Total</span><span><?= money($subtotal) ?></span></div>
            <a class="btn btn-block mt-24" href="<?= url('checkout.php') ?>">Continue to checkout</a>
            <p class="small muted mt-16" style="text-align:center">Secure payment via PayPal</p>
          </div>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
