<?php
require __DIR__ . '/includes/bootstrap.php';

$items = cart_items();
if (!$items) {
    flash('Your cart is empty.', 'info');
    redirect('cart.php');
}
$total       = cart_total();
$paypalReady = defined('PAYPAL_CLIENT_ID') && PAYPAL_CLIENT_ID !== '' && PAYPAL_CLIENT_ID !== 'your-paypal-client-id';

$pageTitle = 'Checkout · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container">
    <p class="eyebrow">Almost there</p>
    <h1 class="h1">Checkout</h1>

    <div class="product-layout mt-32" style="grid-template-columns:1fr 1fr">
      <div>
        <h2 class="h3 mb-16">Where should the files go?</h2>
        <p class="small muted mb-32">Your download links are emailed here the moment the payment clears.</p>

        <div id="checkout-error" class="alert alert-error" style="display:none"></div>

        <form id="buyer-form" autocomplete="on">
          <div class="field">
            <label for="buyer-name">Your name <span class="required">*</span></label>
            <input id="buyer-name" name="name" type="text" required placeholder="Jane Miller">
          </div>
          <div class="field">
            <label for="buyer-email">Email address <span class="required">*</span></label>
            <input id="buyer-email" name="email" type="email" required placeholder="you@example.com">
            <p class="help">Double-check this — it is where your artwork is sent.</p>
          </div>
          <label class="option" style="display:block">
            <input type="checkbox" id="buyer-terms" checked>
            <span class="option-title">I accept the
              <a class="link-underline" href="<?= url('licence.php') ?>" target="_blank">licence and terms</a></span>
          </label>
        </form>

        <div class="mt-32">
          <h2 class="h3 mb-16">Pay</h2>
          <?php if ($paypalReady): ?>
            <div id="paypal-buttons"></div>
            <p class="small muted mt-16">
              You will be taken to PayPal to approve the payment. You can pay by card there too —
              a PayPal account is not required.
            </p>
          <?php else: ?>
            <div class="alert alert-info">
              PayPal is not configured yet. Add your <code>PAYPAL_CLIENT_ID</code> and
              <code>PAYPAL_CLIENT_SECRET</code> to <code>config/config.php</code> to enable checkout.
            </div>
          <?php endif; ?>
        </div>
      </div>

      <aside>
        <div class="summary">
          <h2 class="h3 mb-16">Your order</h2>
          <?php foreach ($items as $item): ?>
            <div class="summary-row">
              <span style="max-width:70%"><?= e($item['title']) ?></span>
              <span><?= money($item['unit_price']) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="summary-row"><span>Delivery</span><span>Digital — free</span></div>
          <div class="summary-row summary-total"><span>Total</span><span><?= money($total) ?></span></div>

          <ul class="trust mt-24" style="padding:0">
            <li><span class="tick">✓</span> Instant download links by email</li>
            <li><span class="tick">✓</span> Payment handled entirely by PayPal</li>
            <li><span class="tick">✓</span> No card details are stored on this site</li>
          </ul>

          <p class="small mt-24"><a class="link-underline" href="<?= url('cart.php') ?>">← Back to cart</a></p>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php if ($paypalReady): ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= rawurlencode(PAYPAL_CLIENT_ID) ?>&currency=<?= rawurlencode(CURRENCY) ?>&intent=capture&disable-funding=credit"></script>
<script>
(function () {
  var CSRF  = <?= json_encode(csrf_token()) ?>;
  var errEl = document.getElementById('checkout-error');

  function showError(msg) {
    errEl.textContent = msg;
    errEl.style.display = 'block';
    errEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  function buyer() {
    return {
      name:  document.getElementById('buyer-name').value.trim(),
      email: document.getElementById('buyer-email').value.trim(),
      terms: document.getElementById('buyer-terms').checked
    };
  }
  function valid(b) {
    if (!b.name)  { showError('Please enter your name.'); return false; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(b.email)) { showError('Please enter a valid email address.'); return false; }
    if (!b.terms) { showError('Please accept the licence and terms to continue.'); return false; }
    errEl.style.display = 'none';
    return true;
  }

  paypal.Buttons({
    style: { layout: 'vertical', shape: 'rect', color: 'black', label: 'paypal', height: 48 },

    onClick: function (data, actions) {
      return valid(buyer()) ? actions.resolve() : actions.reject();
    },

    createOrder: function () {
      var b = buyer();
      return fetch('<?= url('api/paypal-create.php') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: CSRF, name: b.name, email: b.email })
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { throw new Error(d.error || 'Could not start the payment.'); }
        return d.id;
      });
    },

    onApprove: function (data) {
      return fetch('<?= url('api/paypal-capture.php') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: CSRF, orderID: data.orderID })
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { throw new Error(d.error || 'The payment could not be confirmed.'); }
        window.location = d.redirect;
      });
    },

    onError: function (err) {
      console.error(err);
      showError('Something went wrong with the payment. Nothing has been charged — please try again.');
    }
  }).render('#paypal-buttons');
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
