<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

$status  = $_GET['status'] ?? 'all';
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$where  = ['1 = 1'];
$params = [];
if (in_array($status, ['paid', 'pending', 'refunded', 'cancelled'], true)) {
    $where[]  = 'status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $where[]  = '(order_number LIKE ? OR customer_email LIKE ? OR customer_name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$whereSql = implode(' AND ', $where);

$total = (int) scalar('SELECT COUNT(*) FROM orders WHERE ' . $whereSql, $params);
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);

$orders = all(
    'SELECT * FROM orders WHERE ' . $whereSql . ' ORDER BY id DESC LIMIT ' . $perPage
    . ' OFFSET ' . (($page - 1) * $perPage),
    $params
);

$revenue = (float) (scalar('SELECT SUM(total) FROM orders WHERE status = ?', ['paid']) ?? 0);

admin_header('Orders', $total . ' order' . ($total === 1 ? '' : 's') . ' · ' . money($revenue) . ' collected all time');
?>

<div class="toolbar">
  <div class="tabs">
    <?php foreach (['all' => 'All', 'paid' => 'Paid', 'pending' => 'Unpaid', 'refunded' => 'Refunded', 'cancelled' => 'Cancelled'] as $key => $label): ?>
      <a class="<?= $status === $key ? 'is-active' : '' ?>"
         href="<?= admin_url('orders.php?status=' . $key . ($search ? '&q=' . urlencode($search) : '')) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" class="flex gap-8 right">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Order no. or email…">
    <button class="btn btn-sm btn-outline" type="submit">Search</button>
  </form>
</div>

<div class="card card-flush">
  <?php if (!$orders): ?>
    <div class="empty">No orders here yet.</div>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>Order</th><th>Customer</th><th>Type</th><th>Date</th><th>Status</th><th class="num">Total</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td class="row-title"><?= e($o['order_number']) ?></td>
          <td>
            <div><?= e($o['customer_name'] ?: '—') ?></div>
            <div class="row-sub"><?= e($o['customer_email']) ?></div>
          </td>
          <td class="small"><?= $o['commission_id'] ? 'Commission' : 'Shop' ?></td>
          <td class="small"><?= e(date('j M Y, H:i', strtotime($o['created_at']))) ?></td>
          <td>
            <span class="badge <?= match ($o['status']) {
                'paid'      => 'badge-green',
                'pending'   => 'badge-amber',
                'refunded',
                'cancelled' => 'badge-red',
                default     => '',
            } ?>"><?= e($o['status']) ?></span>
          </td>
          <td class="num"><?= money($o['total']) ?></td>
          <td class="num"><a class="btn btn-sm btn-outline" href="<?= admin_url('order-view.php?id=' . (int) $o['id']) ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php if ($pages > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a class="<?= $i === $page ? 'is-active' : '' ?>"
         href="<?= admin_url('orders.php?' . http_build_query(array_filter(['status' => $status, 'q' => $search, 'page' => $i]))) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
<?php endif; ?>

<?php admin_footer(); ?>
