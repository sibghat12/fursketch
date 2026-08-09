<?php
require __DIR__ . '/includes/bootstrap.php';

$categories = all('SELECT * FROM categories ORDER BY sort_order');

$catSlug = trim($_GET['category'] ?? '');
$search  = trim($_GET['q'] ?? '');
$sort    = $_GET['sort'] ?? 'newest';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;

$where  = ['p.is_active = 1'];
$params = [];

$activeCat = null;
if ($catSlug !== '') {
    $activeCat = one('SELECT * FROM categories WHERE slug = ?', [$catSlug]);
    if ($activeCat) {
        $where[]  = 'p.category_id = ?';
        $params[] = $activeCat['id'];
    }
}
if ($search !== '') {
    $where[]  = '(p.title LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$orderBy = match ($sort) {
    'price-low'  => 'COALESCE(NULLIF(p.sale_price, 0), p.price) ASC',
    'price-high' => 'COALESCE(NULLIF(p.sale_price, 0), p.price) DESC',
    'popular'    => 'p.sales_count DESC, p.created_at DESC',
    'title'      => 'p.title ASC',
    default      => 'p.created_at DESC',
};

$whereSql = implode(' AND ', $where);
$total    = (int) scalar('SELECT COUNT(*) FROM products p WHERE ' . $whereSql, $params);
$pages    = max(1, (int) ceil($total / $perPage));
$page     = min($page, $pages);
$offset   = ($page - 1) * $perPage;

$products = all(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
       FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE ' . $whereSql . '
      ORDER BY ' . $orderBy . '
      LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
    $params
);

/** Build a shop URL keeping the current filters. */
function shop_url(array $overrides = []): string
{
    $params = array_filter(array_merge([
        'category' => $_GET['category'] ?? '',
        'q'        => $_GET['q'] ?? '',
        'sort'     => $_GET['sort'] ?? '',
        'page'     => $_GET['page'] ?? '',
    ], $overrides), fn($v) => $v !== '' && $v !== null);
    return url('shop.php' . ($params ? '?' . http_build_query($params) : ''));
}

$pageTitle = ($activeCat ? $activeCat['name'] . ' — ' : '') . 'Shop · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container">
    <p class="eyebrow">The shop</p>
    <h1 class="h1"><?= $activeCat ? e($activeCat['name']) : 'All illustrations' ?></h1>
    <p class="lead mt-16">
      Every piece is an original hand-drawn illustration, delivered as high-resolution files
      you can print at home or at a print shop.
    </p>

    <!-- filters -->
    <div class="filters mt-32">
      <a class="chip <?= $activeCat ? '' : 'is-active' ?>" href="<?= shop_url(['category' => '', 'page' => '']) ?>">All</a>
      <?php foreach ($categories as $cat): ?>
        <a class="chip <?= ($activeCat && $activeCat['id'] === $cat['id']) ? 'is-active' : '' ?>"
           href="<?= shop_url(['category' => $cat['slug'], 'page' => '']) ?>"><?= e($cat['name']) ?></a>
      <?php endforeach; ?>

      <div class="filters-right">
        <form method="get" action="<?= url('shop.php') ?>" class="flex gap-12 items-center">
          <?php if ($catSlug !== ''): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
          <label class="visually-hidden" for="q">Search</label>
          <input id="q" type="text" name="q" value="<?= e($search) ?>" placeholder="Search…" style="width:170px;padding:9px 12px">
          <label class="visually-hidden" for="sort">Sort by</label>
          <select id="sort" name="sort" style="width:auto;padding:9px 12px" onchange="this.form.submit()">
            <option value="newest"     <?= $sort === 'newest'     ? 'selected' : '' ?>>Newest</option>
            <option value="popular"    <?= $sort === 'popular'    ? 'selected' : '' ?>>Most popular</option>
            <option value="price-low"  <?= $sort === 'price-low'  ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price-high" <?= $sort === 'price-high' ? 'selected' : '' ?>>Price: high to low</option>
            <option value="title"      <?= $sort === 'title'      ? 'selected' : '' ?>>A–Z</option>
          </select>
          <noscript><button class="btn btn-sm" type="submit">Go</button></noscript>
        </form>
      </div>
    </div>

    <?php if (!$products): ?>
      <div class="empty">
        <p class="h3">Nothing here yet.</p>
        <p class="mt-8">Try a different collection, or <a class="link-underline" href="<?= url('shop.php') ?>">see everything</a>.</p>
      </div>
    <?php else: ?>
      <p class="small muted mb-32"><?= $total ?> illustration<?= $total === 1 ? '' : 's' ?></p>

      <div class="grid grid-4">
        <?php foreach ($products as $p): ?>
          <?php include __DIR__ . '/templates/product-card.php'; ?>
        <?php endforeach; ?>
      </div>

      <?php if ($pages > 1): ?>
        <div class="flex gap-12 items-center wrap mt-48" style="justify-content:center">
          <?php if ($page > 1): ?>
            <a class="chip" href="<?= shop_url(['page' => $page - 1]) ?>">← Previous</a>
          <?php endif; ?>
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a class="chip <?= $i === $page ? 'is-active' : '' ?>" href="<?= shop_url(['page' => $i]) ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?>
            <a class="chip" href="<?= shop_url(['page' => $page + 1]) ?>">Next →</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
