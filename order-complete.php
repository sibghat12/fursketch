<?php
require __DIR__ . '/includes/bootstrap.php';

$token = trim($_GET['token'] ?? '');
$order = $token !== '' ? one('SELECT * FROM orders WHERE access_token = ?', [$token]) : null;

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Order not found · ' . SITE_NAME;
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty">'
       . '<p class="h2">We could not find that order.</p>'
       . '<p class="mt-16">Check the link in your confirmation email, or '
       . '<a class="link-underline" href="' . url('contact.php') . '">get in touch</a>.</p>'
       . '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$items     = all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);
$downloads = all('SELECT * FROM downloads WHERE order_id = ?', [$order['id']]);
$isPaid    = $order['status'] === 'paid';

$pageTitle = 'Order ' . $order['order_number'] . ' · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container container-narrow">
    <p class="eyebrow"><?= $isPaid ? 'Payment received' : 'Order pending' ?></p>
    <h1 class="h1"><?= $isPaid ? 'Thank you — it\'s yours.' : 'Your order is not paid yet.' ?></h1>
    <p class="lead mt-16">
      Order <strong><?= e($order['order_number']) ?></strong>
      <?php if ($isPaid): ?>
        · a copy of this page has been emailed to <?= e($order['customer_email']) ?>.
      <?php endif; ?>
    </p>

    <?php if ($isPaid && $downloads): ?>
      <div class="summary mt-32" style="background:var(--paper)">
        <h2 class="h3 mb-16">Your downloads</h2>
        <?php foreach ($downloads as $d): ?>
          <?php
            $expired  = $d['expires_at'] && strtotime($d['expires_at']) < time();
            $usedUp   = (int) $d['download_count'] >= (int) $d['max_downloads'];
            $disabled = $expired || $usedUp;
          ?>
          <div class="summary-row" style="align-items:center">
            <span>
              <?= e($d['file_name']) ?>
              <span class="small muted">
                · <?= (int) $d['download_count'] ?>/<?= (int) $d['max_downloads'] ?> used
                <?php if ($d['expires_at']): ?> · expires <?= e(date('j M Y', strtotime($d['expires_at']))) ?><?php endif; ?>
              </span>
            </span>
            <?php if ($disabled): ?>
              <span class="small muted"><?= $expired ? 'Link expired' : 'Limit reached' ?></span>
            <?php else: ?>
              <a class="btn btn-sm" href="<?= url('download.php?token=' . urlencode($d['token'])) ?>">Download</a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <p class="small muted mt-16">
          Need a link re-issued? <a class="link-underline" href="<?= url('contact.php') ?>">Email the studio</a>
          from the address you ordered with.
        </p>
      </div>
    <?php elseif ($isPaid): ?>
      <div class="alert alert-info mt-32">
        Your payment is confirmed. This piece is being prepared by hand — the download link
        will be emailed to <?= e($order['customer_email']) ?> as soon as it is ready.
      </div>
    <?php else: ?>
      <div class="alert alert-error mt-32">
        We have not received a payment for this order yet. If you were interrupted at PayPal,
        start again from your <a class="link-underline" href="<?= url('cart.php') ?>">cart</a>.
      </div>
    <?php endif; ?>

    <div class="summary mt-32">
      <h2 class="h3 mb-16">Summary</h2>
      <?php foreach ($items as $item): ?>
        <div class="summary-row"><span><?= e($item['title']) ?></span><span><?= money($item['price']) ?></span></div>
      <?php endforeach; ?>
      <div class="summary-row summary-total"><span>Total paid</span><span><?= money($order['total']) ?></span></div>
      <div class="summary-row small muted" style="border-top:1px solid var(--line);margin-top:12px;padding-top:14px">
        <span>Placed</span><span><?= e(date('j M Y, H:i', strtotime($order['created_at']))) ?></span>
      </div>
    </div>

    <div class="center mt-48">
      <a class="btn btn-outline" href="<?= url('shop.php') ?>">Back to the shop</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
