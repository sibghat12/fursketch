<?php
require __DIR__ . '/includes/bootstrap.php';

$token = trim($_GET['token'] ?? '');
$c     = $token !== '' ? one('SELECT * FROM commissions WHERE pay_token = ?', [$token]) : null;

if (!$c) {
    http_response_code(404);
    $pageTitle = 'Commission not found · ' . SITE_NAME;
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty">'
       . '<p class="h2">That link is not valid.</p>'
       . '<p class="mt-16">Check the link in your email, or '
       . '<a class="link-underline" href="' . url('contact.php') . '">get in touch</a>.</p>'
       . '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$paidOrder  = one('SELECT * FROM orders WHERE commission_id = ? AND status = ? ORDER BY id DESC', [$c['id'], 'paid']);
$downloads  = $paidOrder ? all('SELECT * FROM downloads WHERE order_id = ?', [$paidOrder['id']]) : [];
$needsPay   = $c['status'] === 'quoted' && $c['quote_amount'] !== null && !$paidOrder;
$paypalReady = defined('PAYPAL_CLIENT_ID') && PAYPAL_CLIENT_ID !== '' && PAYPAL_CLIENT_ID !== 'your-paypal-client-id';

$STATUS_LABEL = [
    'new'         => ['Received',        'Your request is in. A quote will arrive by email within 24 hours.'],
    'quoted'      => ['Quote ready',     'Here is your quote. Nothing is charged until you approve it below.'],
    'paid'        => ['Paid',            'Thank you. Drawing has started — expect your files in 5–10 days.'],
    'in_progress' => ['Being drawn',     'Your portrait is on the desk right now.'],
    'delivered'   => ['Delivered',       'Your artwork is ready to download below.'],
    'cancelled'   => ['Cancelled',       'This commission was cancelled. Get in touch if that is a surprise.'],
];
[$statusLabel, $statusText] = $STATUS_LABEL[$c['status']] ?? ['In progress', ''];

$pageTitle = 'Commission ' . $c['reference'] . ' · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container container-narrow">
    <p class="eyebrow">Commission <?= e($c['reference']) ?></p>
    <h1 class="h1"><?= e($statusLabel) ?></h1>
    <p class="lead mt-16"><?= e($statusText) ?></p>

    <!-- what was requested -->
    <div class="summary mt-32" style="background:var(--paper)">
      <h2 class="h3 mb-16">Your request</h2>
      <div class="spec-list" style="border-top:none">
        <div><span class="k">Dog</span><span><?= e($c['pet_name'] ?: '—') ?><?= $c['pet_breed'] ? ' · ' . e($c['pet_breed']) : '' ?></span></div>
        <div><span class="k">Style</span><span><?= e(ucfirst(str_replace('-', ' ', (string) $c['style']))) ?></span></div>
        <div><span class="k">Crop</span><span><?= e(ucfirst(str_replace('-', ' ', (string) $c['size']))) ?></span></div>
        <div><span class="k">Background</span><span><?= e(ucfirst((string) $c['background'])) ?></span></div>
        <div><span class="k">Dogs in frame</span><span><?= (int) $c['pets_count'] ?></span></div>
        <div><span class="k">Requested</span><span><?= e(date('j M Y', strtotime($c['created_at']))) ?></span></div>
      </div>

      <?php
      $photos = array_filter([$c['photo_1'], $c['photo_2'], $c['photo_3']]);
      if ($photos): ?>
        <div class="flex gap-12 wrap mt-24">
          <?php foreach ($photos as $photo): ?>
            <img src="<?= e(url($photo)) ?>" alt="Reference photo"
                 style="width:96px;height:96px;object-fit:cover;border:1px solid var(--line)">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- the quote -->
    <?php if ($needsPay): ?>
      <div class="summary mt-32">
        <h2 class="h3 mb-16">Your quote</h2>
        <?php if ($c['quote_message']): ?>
          <p style="color:var(--ink-2)"><?= nl2br(e($c['quote_message'])) ?></p>
        <?php endif; ?>
        <div class="summary-row summary-total"><span>Total</span><span><?= money($c['quote_amount']) ?></span></div>

        <div id="commission-error" class="alert alert-error mt-16" style="display:none"></div>

        <?php if ($paypalReady): ?>
          <div id="paypal-buttons" class="mt-24"></div>
          <p class="small muted mt-16" style="text-align:center">
            Secure payment via PayPal. Card payments accepted — no PayPal account needed.
          </p>
        <?php else: ?>
          <div class="alert alert-info mt-16">PayPal is not configured on this site yet.</div>
        <?php endif; ?>
      </div>
    <?php elseif ($c['quote_amount'] !== null): ?>
      <div class="summary mt-32">
        <div class="summary-row summary-total"><span>Agreed price</span><span><?= money($c['quote_amount']) ?></span></div>
        <?php if ($paidOrder): ?>
          <p class="small muted mt-16">Paid <?= e(date('j M Y', strtotime((string) $paidOrder['paid_at']))) ?>
            · order <?= e($paidOrder['order_number']) ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- finished artwork -->
    <?php if ($downloads): ?>
      <div class="summary mt-32" style="background:var(--paper)">
        <h2 class="h3 mb-16">Your artwork</h2>
        <?php foreach ($downloads as $d): ?>
          <?php
            $expired = $d['expires_at'] && strtotime($d['expires_at']) < time();
            $usedUp  = (int) $d['download_count'] >= (int) $d['max_downloads'];
          ?>
          <div class="summary-row" style="align-items:center">
            <span><?= e($d['file_name']) ?>
              <span class="small muted">· <?= (int) $d['download_count'] ?>/<?= (int) $d['max_downloads'] ?> used</span>
            </span>
            <?php if ($expired || $usedUp): ?>
              <span class="small muted"><?= $expired ? 'Link expired' : 'Limit reached' ?></span>
            <?php else: ?>
              <a class="btn btn-sm" href="<?= url('download.php?token=' . urlencode($d['token'])) ?>">Download</a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <p class="small muted mt-32">
      Questions about this commission? <a class="link-underline" href="<?= url('contact.php') ?>">Email the studio</a>
      and quote <?= e($c['reference']) ?>.
    </p>
  </div>
</section>

<?php if ($needsPay && $paypalReady): ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= rawurlencode(PAYPAL_CLIENT_ID) ?>&currency=<?= rawurlencode(CURRENCY) ?>&intent=capture&disable-funding=credit"></script>
<script>
(function () {
  var CSRF  = <?= json_encode(csrf_token()) ?>;
  var TOKEN = <?= json_encode($c['pay_token']) ?>;
  var errEl = document.getElementById('commission-error');

  function showError(msg) { errEl.textContent = msg; errEl.style.display = 'block'; }

  paypal.Buttons({
    style: { layout: 'vertical', shape: 'rect', color: 'black', label: 'paypal', height: 48 },
    createOrder: function () {
      return fetch('<?= url('api/paypal-create.php') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: CSRF, type: 'commission', pay_token: TOKEN })
      }).then(function (r) { return r.json(); })
        .then(function (d) { if (!d.ok) { throw new Error(d.error); } return d.id; });
    },
    onApprove: function (data) {
      return fetch('<?= url('api/paypal-capture.php') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: CSRF, orderID: data.orderID })
      }).then(function (r) { return r.json(); })
        .then(function (d) { if (!d.ok) { throw new Error(d.error); } window.location = d.redirect; });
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
