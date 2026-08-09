<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

$id      = (int) ($_GET['id'] ?? 0);
$product = $id ? one('SELECT * FROM products WHERE id = ?', [$id]) : null;
if ($id && !$product) {
    flash('That illustration no longer exists.', 'error');
    redirect('admin/products.php');
}

$categories = all('SELECT * FROM categories ORDER BY sort_order');
$errors     = [];

$form = [
    'title'       => $product['title']       ?? '',
    'category_id' => $product['category_id'] ?? '',
    'description' => $product['description'] ?? '',
    'price'       => $product['price']       ?? '',
    'sale_price'  => $product['sale_price']  ?? '',
    'dimensions'  => $product['dimensions']  ?? '4000 x 5000 px, 300 dpi',
    'formats'     => $product['formats']     ?? 'PNG, JPG, PDF',
    'is_featured' => (int) ($product['is_featured'] ?? 0),
    'is_active'   => (int) ($product['is_active']   ?? 1),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $form['title']       = trim($_POST['title'] ?? '');
    $form['category_id'] = $_POST['category_id'] ?? '';
    $form['description'] = trim($_POST['description'] ?? '');
    $form['price']       = trim($_POST['price'] ?? '');
    $form['sale_price']  = trim($_POST['sale_price'] ?? '');
    $form['dimensions']  = trim($_POST['dimensions'] ?? '');
    $form['formats']     = trim($_POST['formats'] ?? '');
    $form['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    $form['is_active']   = isset($_POST['is_active']) ? 1 : 0;

    if ($form['title'] === '')                       $errors[] = 'Give the illustration a title.';
    if (!is_numeric($form['price']) || $form['price'] < 0) $errors[] = 'Enter a price (a number, e.g. 14.00).';
    if ($form['sale_price'] !== '' && (!is_numeric($form['sale_price']) || $form['sale_price'] < 0)) {
        $errors[] = 'The sale price must be a number, or left empty.';
    }
    if ($form['sale_price'] !== '' && is_numeric($form['price'])
        && (float) $form['sale_price'] >= (float) $form['price']) {
        $errors[] = 'The sale price should be lower than the normal price.';
    }

    /* ---- preview image ---- */
    $previewPath = $product['preview_image'] ?? null;
    if (!empty($_FILES['preview']['name'])) {
        $err   = null;
        $saved = save_image($_FILES['preview'], 'previews', $err);
        if ($saved) {
            if (!empty($_POST['watermark'])) {
                $wm = make_preview($saved, strtoupper(SITE_NAME));
                $previewPath = $wm ?: $saved;
            } else {
                $previewPath = $saved;
            }
        } elseif ($err) {
            $errors[] = 'Preview image: ' . $err;
        }
    }

    /* ---- artwork file (the thing the buyer downloads) ---- */
    $filePath = $product['file_path'] ?? null;
    $fileName = $product['file_name'] ?? null;
    $fileSize = $product['file_size'] ?? null;
    if (!empty($_FILES['artwork']['name'])) {
        $err   = null;
        $saved = save_artwork($_FILES['artwork'], $err);
        if ($saved) {
            $filePath = $saved['file_path'];
            $fileName = $saved['file_name'];
            $fileSize = $saved['file_size'];
        } elseif ($err) {
            $errors[] = 'Artwork file: ' . $err;
        }
    }

    if (!$errors) {
        $data = [
            'category_id'   => $form['category_id'] !== '' ? (int) $form['category_id'] : null,
            'title'         => $form['title'],
            'description'   => $form['description'],
            'price'         => (float) $form['price'],
            'sale_price'    => $form['sale_price'] !== '' ? (float) $form['sale_price'] : null,
            'preview_image' => $previewPath,
            'file_path'     => $filePath,
            'file_name'     => $fileName,
            'file_size'     => $fileSize,
            'dimensions'    => $form['dimensions'],
            'formats'       => $form['formats'],
            'is_featured'   => $form['is_featured'],
            'is_active'     => $form['is_active'],
        ];

        if ($product) {
            $data['slug'] = unique_slug('products', $form['title'], (int) $product['id']);
            update('products', $data, 'id = ?', [$product['id']]);
            flash('Saved.');
            redirect('admin/product-edit.php?id=' . (int) $product['id']);
        }

        $data['slug']        = unique_slug('products', $form['title']);
        $data['created_at']  = now();
        $data['sales_count'] = 0;
        $newId = insert('products', $data);
        flash('Illustration added.');
        redirect('admin/product-edit.php?id=' . $newId);
    }
}

admin_header($product ? 'Edit illustration' : 'Add illustration',
             $product ? $product['title'] : 'A new piece for the shop');
?>

<div class="breadcrumb"><a href="<?= admin_url('products.php') ?>">← All illustrations</a></div>

<?php if ($errors): ?>
  <div class="alert alert-error">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="grid-2">
    <div>
      <div class="card">
        <h2>Details</h2>
        <div class="field">
          <label for="title">Title *</label>
          <input id="title" type="text" name="title" value="<?= e($form['title']) ?>" required placeholder="Sitting Whippet">
        </div>
        <div class="field">
          <label for="description">Description</label>
          <textarea id="description" name="description" placeholder="A sentence or two about the piece — how it was drawn, what it suits."><?= e($form['description']) ?></textarea>
          <p class="help">Shown on the product page. Plain text; line breaks are kept.</p>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="price">Price (<?= e(CURRENCY) ?>) *</label>
            <input id="price" type="number" step="0.01" min="0" name="price" value="<?= e($form['price']) ?>" required placeholder="14.00">
          </div>
          <div class="field">
            <label for="sale_price">Sale price (optional)</label>
            <input id="sale_price" type="number" step="0.01" min="0" name="sale_price" value="<?= e($form['sale_price']) ?>" placeholder="leave empty for none">
          </div>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="dimensions">Dimensions</label>
            <input id="dimensions" type="text" name="dimensions" value="<?= e($form['dimensions']) ?>">
          </div>
          <div class="field">
            <label for="formats">File formats</label>
            <input id="formats" type="text" name="formats" value="<?= e($form['formats']) ?>">
          </div>
        </div>
      </div>

      <div class="card">
        <h2>The file your customer downloads</h2>
        <?php if (!empty($product['file_path'])): ?>
          <div class="alert alert-success">
            Current file: <strong><?= e($product['file_name']) ?></strong>
            (<?= e(filesize_human($product['file_size'])) ?>). Upload a new one to replace it.
          </div>
        <?php else: ?>
          <div class="alert alert-error">
            No file attached yet — a buyer would pay and receive nothing. Add one before publishing.
          </div>
        <?php endif; ?>
        <div class="field">
          <label for="artwork">Artwork file</label>
          <input id="artwork" type="file" name="artwork" accept=".jpg,.jpeg,.png,.webp,.pdf,.svg,.zip,.ai,.psd,.eps">
          <p class="help">
            Stored outside the public folder and only served through a paid download link.
            A ZIP is ideal when the piece has several formats. Server upload limit:
            <?= e(ini_get('upload_max_filesize')) ?>.
          </p>
        </div>
      </div>
    </div>

    <div>
      <div class="card">
        <h2>Preview image</h2>
        <img src="<?= e(product_image($product)) ?>" alt=""
             style="width:100%;border:1px solid var(--line);border-radius:6px;background:var(--paper-2)">
        <div class="field mt-16">
          <label for="preview">Replace preview</label>
          <input id="preview" type="file" name="preview" accept="image/*">
          <p class="help">This is the public image. Use a web-sized version, not the full-resolution artwork.</p>
        </div>
        <label class="check">
          <input type="checkbox" name="watermark" value="1" checked>
          <span>Add a Fursketch watermark to the preview</span>
        </label>
      </div>

      <div class="card">
        <h2>Publishing</h2>
        <div class="field">
          <label for="category_id">Collection</label>
          <select id="category_id" name="category_id">
            <option value="">— none —</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <label class="check mb-16">
          <input type="checkbox" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>>
          <span>Live in the shop</span>
        </label>
        <label class="check">
          <input type="checkbox" name="is_featured" value="1" <?= $form['is_featured'] ? 'checked' : '' ?>>
          <span>Show on the homepage</span>
        </label>

        <button class="btn btn-block mt-24" type="submit"><?= $product ? 'Save changes' : 'Add illustration' ?></button>
        <?php if ($product): ?>
          <a class="btn btn-outline btn-block mt-8" style="margin-top:8px" target="_blank"
             href="<?= url('product.php?slug=' . urlencode($product['slug'])) ?>">View on the site ↗</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</form>

<?php admin_footer(); ?>
