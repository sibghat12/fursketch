<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

$status  = $_GET['status'] ?? 'open';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$where  = ['1 = 1'];
$params = [];
if ($status === 'open') {
    $where[] = 'status IN (?,?,?)';
    array_push($params, 'new', 'quoted', 'in_progress');
} elseif (in_array($status, ['new', 'quoted', 'paid', 'in_progress', 'delivered', 'cancelled'], true)) {
    $where[]  = 'status = ?';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);

$total = (int) scalar('SELECT COUNT(*) FROM commissions WHERE ' . $whereSql, $params);
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);

$rows = all(
    'SELECT * FROM commissions WHERE ' . $whereSql . ' ORDER BY id DESC LIMIT ' . $perPage
    . ' OFFSET ' . (($page - 1) * $perPage),
    $params
);

admin_header('Commissions', $total . ' request' . ($total === 1 ? '' : 's'));
?>

<div class="toolbar">
  <div class="tabs">
    <?php foreach ([
        'open' => 'Open', 'new' => 'Awaiting quote', 'quoted' => 'Quoted',
        'paid' => 'Paid', 'in_progress' => 'Being drawn', 'delivered' => 'Delivered',
        'cancelled' => 'Cancelled', 'all' => 'All',
    ] as $key => $label): ?>
      <a class="<?= $status === $key ? 'is-active' : '' ?>"
         href="<?= admin_url('commissions.php?status=' . $key) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card card-flush">
  <?php if (!$rows): ?>
    <div class="empty">Nothing here. New commission requests land in “Awaiting quote”.</div>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th></th><th>Ref</th><th>Customer</th><th>Brief</th><th>Requested</th><th>Status</th><th class="num">Quote</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td>
            <?php if ($c['photo_1']): ?>
              <img class="thumb" src="<?= e(url($c['photo_1'])) ?>" alt="">
            <?php endif; ?>
          </td>
          <td class="row-title"><?= e($c['reference']) ?></td>
          <td>
            <div><?= e($c['customer_name']) ?></div>
            <div class="row-sub"><?= e($c['customer_email']) ?></div>
          </td>
          <td class="small">
            <?= e($c['pet_name'] ?: 'unnamed') ?><?= $c['pet_breed'] ? ' · ' . e($c['pet_breed']) : '' ?><br>
            <span class="muted"><?= e(str_replace('-', ' ', (string) $c['style'])) ?> ·
              <?= e(str_replace('-', ' ', (string) $c['size'])) ?> ·
              <?= (int) $c['pets_count'] ?> dog<?= (int) $c['pets_count'] === 1 ? '' : 's' ?></span>
          </td>
          <td class="small"><?= e(date('j M Y', strtotime($c['created_at']))) ?></td>
          <td>
            <span class="badge <?= match ($c['status']) {
                'new'                 => 'badge-amber',
                'paid', 'delivered'   => 'badge-green',
                'cancelled'           => 'badge-red',
                default               => '',
            } ?>"><?= e(str_replace('_', ' ', $c['status'])) ?></span>
          </td>
          <td class="num"><?= $c['quote_amount'] !== null ? money($c['quote_amount']) : '—' ?></td>
          <td class="num"><a class="btn btn-sm btn-outline" href="<?= admin_url('commission-view.php?id=' . (int) $c['id']) ?>">Open</a></td>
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
         href="<?= admin_url('commissions.php?status=' . urlencode($status) . '&page=' . $i) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
<?php endif; ?>

<?php admin_footer(); ?>
