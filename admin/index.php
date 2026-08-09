<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

$monthStart = date('Y-m-01 00:00:00');

$revenueAll   = (float) (scalar('SELECT SUM(total) FROM orders WHERE status = ?', ['paid']) ?? 0);
$revenueMonth = (float) (scalar('SELECT SUM(total) FROM orders WHERE status = ? AND paid_at >= ?', ['paid', $monthStart]) ?? 0);
$ordersPaid   = (int) scalar('SELECT COUNT(*) FROM orders WHERE status = ?', ['paid']);
$ordersMonth  = (int) scalar('SELECT COUNT(*) FROM orders WHERE status = ? AND paid_at >= ?', ['paid', $monthStart]);
$openComms    = (int) scalar('SELECT COUNT(*) FROM commissions WHERE status IN (?,?,?)', ['new', 'quoted', 'in_progress']);
$liveProducts = (int) scalar('SELECT COUNT(*) FROM products WHERE is_active = 1');
$noFile       = (int) scalar('SELECT COUNT(*) FROM products WHERE is_active = 1 AND (file_path IS NULL OR file_path = ?)', ['']);

$recentOrders = all(
    'SELECT * FROM orders WHERE status = ? ORDER BY paid_at DESC, id DESC LIMIT 8',
    ['paid']
);
$recentComms = all('SELECT * FROM commissions ORDER BY id DESC LIMIT 6');
$topProducts = all('SELECT title, slug, sales_count FROM products WHERE sales_count > 0 ORDER BY sales_count DESC LIMIT 5');

/* setup checklist */
$checks = [];
$checks[] = [
    'PayPal is connected',
    defined('PAYPAL_CLIENT_ID') && PAYPAL_CLIENT_ID !== '' && PAYPAL_CLIENT_ID !== 'your-paypal-client-id',
    'Add your client ID and secret in config/config.php',
];
$checks[] = [
    'PayPal is in LIVE mode',
    defined('PAYPAL_MODE') && PAYPAL_MODE === 'live',
    'Still in sandbox — switch PAYPAL_MODE to "live" when you are ready to take real money',
];
$checks[] = [
    'Debug mode is off',
    !(defined('DEBUG') && DEBUG),
    'Set DEBUG to false in config/config.php once the site is live',
];
$checks[] = [
    'Every live illustration has a file to deliver',
    $noFile === 0,
    $noFile . ' live illustration(s) have no artwork file attached — buyers would get nothing',
];
$checks[] = [
    'Admin password has been changed',
    !password_verify('fursketch123', current_admin()['password_hash']),
    'You are still using the default password — change it in Settings',
];

admin_header('Dashboard', 'A quick look at how the studio is doing');
?>

<div class="stat-grid">
  <div class="stat">
    <div class="k">Revenue · all time</div>
    <div class="v"><?= money($revenueAll) ?></div>
    <div class="n"><?= $ordersPaid ?> paid order<?= $ordersPaid === 1 ? '' : 's' ?></div>
  </div>
  <div class="stat">
    <div class="k">Revenue · <?= date('F') ?></div>
    <div class="v"><?= money($revenueMonth) ?></div>
    <div class="n"><?= $ordersMonth ?> this month</div>
  </div>
  <div class="stat">
    <div class="k">Open commissions</div>
    <div class="v"><?= $openComms ?></div>
    <div class="n"><a href="<?= admin_url('commissions.php') ?>">Manage →</a></div>
  </div>
  <div class="stat">
    <div class="k">Live illustrations</div>
    <div class="v"><?= $liveProducts ?></div>
    <div class="n"><a href="<?= admin_url('products.php') ?>">Manage →</a></div>
  </div>
</div>

<div class="grid-2">
  <div>
    <div class="card card-flush">
      <div style="padding:20px 22px 0"><h2>Recent paid orders</h2></div>
      <?php if (!$recentOrders): ?>
        <div class="empty">No paid orders yet. They will appear here the moment PayPal confirms one.</div>
      <?php else: ?>
        <table class="table" style="margin-top:14px">
          <thead><tr><th>Order</th><th>Customer</th><th>Paid</th><th class="num">Total</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td class="row-title"><?= e($o['order_number']) ?></td>
              <td>
                <div><?= e($o['customer_name'] ?: '—') ?></div>
                <div class="row-sub"><?= e($o['customer_email']) ?></div>
              </td>
              <td class="row-sub"><?= $o['paid_at'] ? e(date('j M Y', strtotime($o['paid_at']))) : '—' ?></td>
              <td class="num"><?= money($o['total']) ?></td>
              <td class="num"><a class="btn btn-sm btn-outline" href="<?= admin_url('order-view.php?id=' . (int) $o['id']) ?>">Open</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="card card-flush">
      <div style="padding:20px 22px 0"><h2>Latest commission requests</h2></div>
      <?php if (!$recentComms): ?>
        <div class="empty">No commission requests yet.</div>
      <?php else: ?>
        <table class="table" style="margin-top:14px">
          <thead><tr><th>Ref</th><th>Customer</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($recentComms as $c): ?>
            <tr>
              <td class="row-title"><?= e($c['reference']) ?></td>
              <td>
                <div><?= e($c['customer_name']) ?></div>
                <div class="row-sub"><?= e($c['pet_name'] ?: 'unnamed dog') ?> · <?= e($c['style']) ?></div>
              </td>
              <td><span class="badge <?= $c['status'] === 'new' ? 'badge-amber' : ($c['status'] === 'delivered' ? 'badge-green' : '') ?>"><?= e($c['status']) ?></span></td>
              <td class="num"><a class="btn btn-sm btn-outline" href="<?= admin_url('commission-view.php?id=' . (int) $c['id']) ?>">Open</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="card">
      <h2>Before you go live</h2>
      <?php foreach ($checks as [$label, $ok, $hint]): ?>
        <div style="display:flex;gap:10px;padding:9px 0;border-bottom:1px solid var(--line)">
          <span style="color:<?= $ok ? 'var(--green)' : 'var(--amber)' ?>"><?= $ok ? '✓' : '!' ?></span>
          <span>
            <div style="font-size:.9rem"><?= e($label) ?></div>
            <?php if (!$ok): ?><div class="row-sub"><?= e($hint) ?></div><?php endif; ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <h2>Best sellers</h2>
      <?php if (!$topProducts): ?>
        <p class="muted small">Nothing sold yet.</p>
      <?php else: ?>
        <?php foreach ($topProducts as $tp): ?>
          <div class="flex items-center" style="padding:8px 0;border-bottom:1px solid var(--line)">
            <span style="font-size:.9rem"><?= e($tp['title']) ?></span>
            <span class="right badge"><?= (int) $tp['sales_count'] ?> sold</span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2>Quick actions</h2>
      <div class="flex gap-8 wrap">
        <a class="btn btn-sm" href="<?= admin_url('product-edit.php') ?>">Add illustration</a>
        <a class="btn btn-sm btn-outline" href="<?= admin_url('commissions.php') ?>">Quote a commission</a>
        <a class="btn btn-sm btn-outline" href="<?= admin_url('settings.php') ?>">Edit site text</a>
      </div>
    </div>
  </div>
</div>

<?php admin_footer(); ?>
