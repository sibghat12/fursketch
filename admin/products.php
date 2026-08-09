<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

/* ---------- actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle' && $id) {
        $p = one('SELECT * FROM products WHERE id = ?', [$id]);
        if ($p) {
            update('products', ['is_active' => $p['is_active'] ? 0 : 1], 'id = ?', [$id]);
            flash($p['is_active'] ? 'Hidden from the shop.' : 'Now live in the shop.');
        }
    }

    if ($action === 'feature' && $id) {
        $p = one('SELECT * FROM products WHERE id = ?', [$id]);
        if ($p) {
            update('products', ['is_featured' => $p['is_featured'] ? 0 : 1], 'id = ?', [$id]);
            flash('Featured list updated.');
        }
    }

    if ($action === 'delete' && $id) {
        $p = one('SELECT * FROM products WHERE id = ?', [$id]);
        if ($p) {
            // keep the artwork file — past buyers may still be downloading it
            q('DELETE FROM products WHERE id = ?', [$id]);
            flash('Illustration deleted. Existing download links still work.');
        }
    }

    redirect('admin/products.php' . (isset($_POST['back']) ? '?' . $_POST['back'] : ''));
}

/* ---------- listing ---------- */
$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'all';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$where  = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[]  = '(p.title LIKE ? OR p.slug LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($filter === 'live')      { $where[] = 'p.is_active = 1'; }
if ($filter === 'hidden')    { $where[] = 'p.is_active = 0'; }
if ($filter === 'featured')  { $where[] = 'p.is_featured = 1'; }
if ($filter === 'no-file')   { $where[] = "(p.file_path IS NULL OR p.file_path = '')"; }

$whereSql = implode(' AND ', $where);
$total    = (int) scalar('SELECT COUNT(*) FROM products p WHERE ' . $whereSql, $params);
$pages    = max(1, (int) ceil($total / $perPage));
$page     = min($page, $pages);

$products = all(
    'SELECT p.*, c.name AS category_name FROM products p
       LEFT JOIN categories c ON c.id = p.category_id
      WHERE ' . $whereSql . '
      ORDER BY p.created_at DESC
      LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
    $params
);

$back = http_build_query(array_filter(['q' => $search, 'filter' => $filter, 'page' => $page]));

admin_header('Illustrations', $total . ' item' . ($total === 1 ? '' : 's') . ' in the catalogue');
?>

<a class="btn" href="<?= admin_url('product-edit.php') ?>" data-page-action>+ Add illustration</a>

<div class="toolbar">
  <div class="tabs">
    <?php foreach ([
        'all' => 'All', 'live' => 'Live', 'hidden' => 'Hidden',
        'featured' => 'Featured', 'no-file' => 'Missing file',
    ] as $key => $label): ?>
      <a class="<?= $filter === $key ? 'is-active' : '' ?>"
         href="<?= admin_url('products.php?filter=' . $key . ($search ? '&q=' . urlencode($search) : '')) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" class="flex gap-8 right">
    <input type="hidden" name="filter" value="<?= e($filter) ?>">
    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search title…">
    <button class="btn btn-sm btn-outline" type="submit">Search</button>
  </form>
</div>

<div class="card card-flush">
  <?php if (!$products): ?>
    <div class="empty">
      <p>Nothing here yet.</p>
      <p class="mt-16"><a class="btn" href="<?= admin_url('product-edit.php') ?>">Add your first illustration</a></p>
    </div>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr>
          <th></th><th>Title</th><th>Collection</th><th class="num">Price</th>
          <th class="num">Sold</th><th>Status</th><th>File</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><img class="thumb" src="<?= e(product_image($p)) ?>" alt=""></td>
          <td>
            <div class="row-title"><?= e($p['title']) ?></div>
            <div class="row-sub">/<?= e($p['slug']) ?></div>
          </td>
          <td class="small"><?= e($p['category_name'] ?: '—') ?></td>
          <td class="num">
            <?php if ($p['sale_price'] !== null && (float) $p['sale_price'] > 0): ?>
              <span class="muted" style="text-decoration:line-through"><?= money($p['price']) ?></span><br>
              <?= money($p['sale_price']) ?>
            <?php else: ?>
              <?= money($p['price']) ?>
            <?php endif; ?>
          </td>
          <td class="num"><?= (int) $p['sales_count'] ?></td>
          <td>
            <span class="badge <?= $p['is_active'] ? 'badge-green' : '' ?>"><?= $p['is_active'] ? 'Live' : 'Hidden' ?></span>
            <?php if ($p['is_featured']): ?><span class="badge badge-ink">★</span><?php endif; ?>
          </td>
          <td>
            <?php if (!empty($p['file_path'])): ?>
              <span class="badge badge-green">Ready</span>
            <?php else: ?>
              <span class="badge badge-red">None</span>
            <?php endif; ?>
          </td>
          <td class="num">
            <div class="flex gap-8" style="justify-content:flex-end">
              <a class="btn btn-sm btn-outline" href="<?= admin_url('product-edit.php?id=' . (int) $p['id']) ?>">Edit</a>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="btn btn-sm btn-outline" type="submit"><?= $p['is_active'] ? 'Hide' : 'Publish' ?></button>
              </form>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="linkish" type="submit"
                        data-confirm="Delete “<?= e($p['title']) ?>”? This cannot be undone.">Delete</button>
              </form>
            </div>
          </td>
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
         href="<?= admin_url('products.php?' . http_build_query(array_filter(['q' => $search, 'filter' => $filter, 'page' => $i]))) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
<?php endif; ?>

<?php admin_footer(); ?>
