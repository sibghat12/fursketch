<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

$id    = (int) ($_GET['id'] ?? 0);
$order = $id ? one('SELECT * FROM orders WHERE id = ?', [$id]) : null;
if (!$order) {
    flash('That order does not exist.', 'error');
    redirect('admin/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $new = $_POST['status'] ?? '';
        if (in_array($new, ['pending', 'paid', 'refunded', 'cancelled'], true)) {
            update('orders', ['status' => $new] + ($new === 'paid' && !$order['paid_at'] ? ['paid_at' => now()] : []),
                   'id = ?', [$order['id']]);
            flash('Order marked as ' . $new . '.');
        }
    }

    if ($action === 'resend') {
        send_order_email(one('SELECT * FROM orders WHERE id = ?', [$order['id']]));
        flash('Confirmation email re-sent to ' . $order['customer_email'] . '.');
    }

    if ($action === 'extend') {
        q('UPDATE downloads SET expires_at = ?, download_count = 0 WHERE order_id = ?',
          [date('Y-m-d H:i:s', time() + DOWNLOAD_LINK_DAYS * 86400), $order['id']]);
        flash('Download links reset and extended by ' . DOWNLOAD_LINK_DAYS . ' days.');
    }

    if ($action === 'notes') {
        update('orders', ['notes' => trim($_POST['notes'] ?? '')], 'id = ?', [$order['id']]);
        flash('Note saved.');
    }

    redirect('admin/order-view.php?id=' . (int) $order['id']);
}

$items      = all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);
$downloads  = all('SELECT * FROM downloads WHERE order_id = ?', [$order['id']]);
$commission = $order['commission_id'] ? one('SELECT * FROM commissions WHERE id = ?', [$order['commission_id']]) : null;

admin_header('Order ' . $order['order_number'],
             date('j F Y, H:i', strtotime($order['created_at'])) . ' · ' . $order['customer_email']);
?>

<div class="breadcrumb"><a href="<?= admin_url('orders.php') ?>">← All orders</a></div>

<div class="grid-2">
  <div>
    <div class="card card-flush">
      <div style="padding:20px 22px 0"><h2>Items</h2></div>
      <table class="table" style="margin-top:12px">
        <thead><tr><th>Item</th><th class="num">Price</th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr><td><?= e($item['title']) ?></td><td class="num"><?= money($item['price']) ?></td></tr>
          <?php endforeach; ?>
          <tr>
            <td class="row-title">Total</td>
            <td class="num row-title"><?= money($order['total']) ?> <?= e($order['currency']) ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="card card-flush">
      <div style="padding:20px 22px 0" class="flex items-center">
        <h2 style="margin:0">Download links</h2>
        <?php if ($downloads): ?>
          <form method="post" class="right">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="extend">
            <button class="btn btn-sm btn-outline" type="submit">Reset &amp; extend</button>
          </form>
        <?php endif; ?>
      </div>
      <?php if (!$downloads): ?>
        <div class="empty">
          No download links on this order.
          <?php if ($commission): ?>
            <br>Upload the finished artwork on the
            <a href="<?= admin_url('commission-view.php?id=' . (int) $commission['id']) ?>">commission page</a> to release it.
          <?php endif; ?>
        </div>
      <?php else: ?>
        <table class="table" style="margin-top:12px">
          <thead><tr><th>File</th><th class="num">Used</th><th>Expires</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($downloads as $d): ?>
            <tr>
              <td><?= e($d['file_name']) ?></td>
              <td class="num"><?= (int) $d['download_count'] ?>/<?= (int) $d['max_downloads'] ?></td>
              <td class="small"><?= $d['expires_at'] ? e(date('j M Y', strtotime($d['expires_at']))) : '—' ?></td>
              <td class="num">
                <a class="btn btn-sm btn-outline" target="_blank"
                   href="<?= url('download.php?token=' . urlencode($d['token'])) ?>">Test</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2>Private note</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="notes">
        <textarea name="notes" placeholder="Anything worth remembering about this order."><?= e($order['notes']) ?></textarea>
        <button class="btn btn-sm mt-8" type="submit">Save note</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <h2>Status</h2>
      <p><span class="badge <?= $order['status'] === 'paid' ? 'badge-green' : ($order['status'] === 'pending' ? 'badge-amber' : 'badge-red') ?>">
        <?= e($order['status']) ?></span></p>
      <form method="post" class="mt-16">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="status">
        <div class="field">
          <label for="status">Change status</label>
          <select id="status" name="status">
            <?php foreach (['pending' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded', 'cancelled' => 'Cancelled'] as $k => $label): ?>
              <option value="<?= $k ?>" <?= $order['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="help">Refunds must also be issued inside PayPal — this only records it here.</p>
        </div>
        <button class="btn btn-sm" type="submit">Update</button>
      </form>
    </div>

    <div class="card">
      <h2>Customer</h2>
      <p class="small">
        <strong><?= e($order['customer_name'] ?: '—') ?></strong><br>
        <a href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a>
      </p>
      <form method="post" class="mt-16">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend">
        <button class="btn btn-sm btn-outline btn-block" type="submit">Re-send confirmation email</button>
      </form>
      <p class="small mt-16">
        <a href="<?= url('order-complete.php?token=' . urlencode((string) $order['access_token'])) ?>" target="_blank">
          Open the customer's receipt page ↗</a>
      </p>
    </div>

    <div class="card">
      <h2>Payment</h2>
      <div class="small">
        <div class="flex" style="justify-content:space-between;padding:5px 0"><span class="muted">PayPal order</span><span><?= e($order['paypal_order_id'] ?: '—') ?></span></div>
        <div class="flex" style="justify-content:space-between;padding:5px 0"><span class="muted">Capture ID</span><span><?= e($order['paypal_capture_id'] ?: '—') ?></span></div>
        <div class="flex" style="justify-content:space-between;padding:5px 0"><span class="muted">Paid at</span><span><?= $order['paid_at'] ? e(date('j M Y, H:i', strtotime($order['paid_at']))) : '—' ?></span></div>
      </div>
      <?php if ($commission): ?>
        <p class="small mt-16">
          Commission <a href="<?= admin_url('commission-view.php?id=' . (int) $commission['id']) ?>"><?= e($commission['reference']) ?></a>
        </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php admin_footer(); ?>
