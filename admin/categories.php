<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            flash('Give the collection a name.', 'error');
        } else {
            insert('categories', [
                'name'       => $name,
                'slug'       => unique_slug('categories', $name),
                'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            ]);
            flash('Collection added.');
        }
    }

    if ($action === 'save' && $id) {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            update('categories', [
                'name'       => $name,
                'slug'       => unique_slug('categories', $name, $id),
                'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            ], 'id = ?', [$id]);
            flash('Saved.');
        }
    }

    if ($action === 'delete' && $id) {
        q('UPDATE products SET category_id = NULL WHERE category_id = ?', [$id]);
        q('DELETE FROM categories WHERE id = ?', [$id]);
        flash('Collection removed. Its illustrations are now uncategorised.');
    }

    redirect('admin/categories.php');
}

$categories = all(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
       FROM categories c ORDER BY c.sort_order, c.name'
);

admin_header('Collections', 'How the shop is grouped');
?>

<div class="grid-2">
  <div>
    <?php if (!$categories): ?>
      <div class="card"><div class="empty">No collections yet — add one on the right.</div></div>
    <?php else: ?>
      <?php foreach ($categories as $c): ?>
        <div class="card" style="margin-bottom:14px">
          <div class="flex gap-12 wrap items-center">
            <form method="post" class="flex gap-12 wrap items-center" style="flex:1;min-width:280px">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <div style="flex:1;min-width:170px">
                <span class="label">Name</span>
                <input type="text" name="name" value="<?= e($c['name']) ?>">
              </div>
              <div style="width:100px">
                <span class="label">Order</span>
                <input type="number" name="sort_order" value="<?= (int) $c['sort_order'] ?>">
              </div>
              <div style="align-self:flex-end">
                <button class="btn btn-sm btn-outline" type="submit">Save</button>
              </div>
            </form>
            <form method="post" style="align-self:flex-end">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <button class="linkish" type="submit"
                      data-confirm="Delete “<?= e($c['name']) ?>”? Its illustrations stay, but lose their collection.">Delete</button>
            </form>
          </div>
          <div class="row-sub mt-8">
            <?= (int) $c['product_count'] ?> illustration<?= (int) $c['product_count'] === 1 ? '' : 's' ?>
            · <a href="<?= url('shop.php?category=' . urlencode($c['slug'])) ?>" target="_blank">/<?= e($c['slug']) ?> ↗</a>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Add a collection</h2>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="field">
        <label for="name">Name</label>
        <input id="name" type="text" name="name" placeholder="Line Portraits" required>
      </div>
      <div class="field">
        <label for="sort_order">Sort order</label>
        <input id="sort_order" type="number" name="sort_order" value="<?= count($categories) + 1 ?>">
        <p class="help">Lower numbers appear first in the menu and on the shop page.</p>
      </div>
      <button class="btn btn-block" type="submit">Add collection</button>
    </form>
  </div>
</div>

<?php admin_footer(); ?>
