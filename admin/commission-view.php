<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

$id = (int) ($_GET['id'] ?? 0);
$c  = $id ? one('SELECT * FROM commissions WHERE id = ?', [$id]) : null;
if (!$c) {
    flash('That commission does not exist.', 'error');
    redirect('admin/commissions.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    /* ---- send a quote ---- */
    if ($action === 'quote') {
        $amount  = trim($_POST['quote_amount'] ?? '');
        $message = trim($_POST['quote_message'] ?? '');

        if (!is_numeric($amount) || (float) $amount <= 0) {
            $errors[] = 'Enter the amount you want to charge, e.g. 85.00';
        } else {
            if (empty($c['pay_token'])) {
                update('commissions', ['pay_token' => random_token(24)], 'id = ?', [$c['id']]);
                $c = one('SELECT * FROM commissions WHERE id = ?', [$c['id']]);
            }
            update('commissions', [
                'quote_amount'  => (float) $amount,
                'quote_message' => $message,
                'status'        => 'quoted',
                'quoted_at'     => now(),
            ], 'id = ?', [$c['id']]);

            send_mail(
                $c['customer_email'],
                'Your portrait quote · ' . $c['reference'],
                '<p>Hello ' . e($c['customer_name']) . ',</p>'
                . '<p>Here is the quote for ' . e($c['pet_name'] ?: 'your dog') . ':</p>'
                . '<p style="font-size:28px;margin:16px 0">' . e(money((float) $amount)) . '</p>'
                . ($message !== '' ? '<p style="white-space:pre-wrap">' . e($message) . '</p>' : '')
                . '<p style="margin-top:24px"><a href="' . url('commission.php?token=' . urlencode((string) $c['pay_token']))
                . '" style="background:#14110F;color:#fff;padding:13px 24px;display:inline-block;text-decoration:none">'
                . 'View and approve your quote</a></p>'
                . '<p style="color:#7A736D;font-size:13px">Nothing is charged until you approve it.</p>'
            );

            flash('Quote sent to ' . $c['customer_email'] . '.');
            redirect('admin/commission-view.php?id=' . (int) $c['id']);
        }
    }

    /* ---- change status ---- */
    if ($action === 'status') {
        $new = $_POST['status'] ?? '';
        if (in_array($new, ['new', 'quoted', 'paid', 'in_progress', 'delivered', 'cancelled'], true)) {
            update('commissions', ['status' => $new], 'id = ?', [$c['id']]);
            flash('Status updated.');
            redirect('admin/commission-view.php?id=' . (int) $c['id']);
        }
    }

    /* ---- upload the finished artwork ---- */
    if ($action === 'artwork') {
        $err   = null;
        $saved = save_artwork($_FILES['artwork'] ?? [], $err);
        if (!$saved) {
            $errors[] = $err ?: 'Could not save that file.';
        } else {
            update('commissions', [
                'final_file'      => $saved['file_path'],
                'final_file_name' => $saved['file_name'],
            ], 'id = ?', [$c['id']]);
            $c = one('SELECT * FROM commissions WHERE id = ?', [$c['id']]);

            $paidOrder = one('SELECT * FROM orders WHERE commission_id = ? AND status = ?', [$c['id'], 'paid']);
            if ($paidOrder) {
                release_commission_file($c);
                flash('Artwork uploaded and the download link has been emailed to the customer.');
            } else {
                flash('Artwork uploaded. It will be released automatically once the customer pays.');
            }
            redirect('admin/commission-view.php?id=' . (int) $c['id']);
        }
    }

    /* ---- private notes ---- */
    if ($action === 'notes') {
        update('commissions', ['admin_notes' => trim($_POST['admin_notes'] ?? '')], 'id = ?', [$c['id']]);
        flash('Note saved.');
        redirect('admin/commission-view.php?id=' . (int) $c['id']);
    }
}

$orders    = all('SELECT * FROM orders WHERE commission_id = ? ORDER BY id DESC', [$c['id']]);
$paidOrder = null;
foreach ($orders as $o) {
    if ($o['status'] === 'paid') { $paidOrder = $o; break; }
}
$photos  = array_filter([$c['photo_1'], $c['photo_2'], $c['photo_3']]);
$payLink = $c['pay_token'] ? url('commission.php?token=' . urlencode($c['pay_token'])) : null;

admin_header('Commission ' . $c['reference'],
             $c['customer_name'] . ' · ' . date('j F Y', strtotime($c['created_at'])));
?>

<div class="breadcrumb"><a href="<?= admin_url('commissions.php') ?>">← All commissions</a></div>

<?php if ($errors): ?>
  <div class="alert alert-error">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="grid-2">
  <div>
    <div class="card">
      <h2>The brief</h2>
      <div class="small">
        <?php foreach ([
            'Dog'           => ($c['pet_name'] ?: '—') . ($c['pet_breed'] ? ' · ' . $c['pet_breed'] : ''),
            'Style'         => ucfirst(str_replace('-', ' ', (string) $c['style'])),
            'Crop'          => ucfirst(str_replace('-', ' ', (string) $c['size'])),
            'Background'    => ucfirst((string) $c['background']),
            'Dogs in frame' => (string) (int) $c['pets_count'],
        ] as $k => $v): ?>
          <div class="flex" style="justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--line)">
            <span class="muted"><?= e($k) ?></span><span><?= e($v) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if ($c['notes']): ?>
        <p class="mt-16" style="white-space:pre-wrap"><?= e($c['notes']) ?></p>
      <?php endif; ?>
    </div>

    <?php if ($photos): ?>
      <div class="card">
        <h2>Reference photos</h2>
        <div class="flex gap-12 wrap">
          <?php foreach ($photos as $photo): ?>
            <a href="<?= e(url($photo)) ?>" target="_blank">
              <img src="<?= e(url($photo)) ?>" alt="Reference photo"
                   style="width:150px;height:150px;object-fit:cover;border:1px solid var(--line);border-radius:6px">
            </a>
          <?php endforeach; ?>
        </div>
        <p class="help mt-8">Click to open full size.</p>
      </div>
    <?php endif; ?>

    <div class="card">
      <h2>Send a quote</h2>
      <?php if ($c['quote_amount'] !== null): ?>
        <div class="alert alert-info">
          Quoted <strong><?= money($c['quote_amount']) ?></strong>
          on <?= $c['quoted_at'] ? e(date('j M Y', strtotime($c['quoted_at']))) : '—' ?>.
          Sending again replaces it and emails the customer a fresh link.
        </div>
      <?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="quote">
        <div class="field-row">
          <div class="field">
            <label for="quote_amount">Amount (<?= e(CURRENCY) ?>)</label>
            <input id="quote_amount" type="number" step="0.01" min="1" name="quote_amount"
                   value="<?= e($c['quote_amount']) ?>" placeholder="85.00" required>
          </div>
          <div class="field" style="align-self:end">
            <button class="btn btn-block" type="submit">
              <?= $c['quote_amount'] !== null ? 'Re-send quote' : 'Send quote' ?>
            </button>
          </div>
        </div>
        <div class="field">
          <label for="quote_message">Message to the customer</label>
          <textarea id="quote_message" name="quote_message"
                    placeholder="What is included, how long it will take, anything you need from them."><?= e($c['quote_message']) ?></textarea>
        </div>
      </form>
    </div>

    <div class="card">
      <h2>Deliver the finished artwork</h2>
      <?php if ($c['final_file']): ?>
        <div class="alert alert-success">
          Uploaded: <strong><?= e($c['final_file_name']) ?></strong>
          <?= $paidOrder ? ' — released to the customer.' : ' — waiting for payment before release.' ?>
        </div>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="artwork">
        <div class="field">
          <label for="artwork">Final file</label>
          <input id="artwork" type="file" name="artwork" required
                 accept=".jpg,.jpeg,.png,.webp,.pdf,.svg,.zip,.ai,.psd,.eps">
          <p class="help">A ZIP with all formats is usually best. Stored privately and only served through a paid link.</p>
        </div>
        <button class="btn" type="submit">Upload<?= $paidOrder ? ' &amp; send to customer' : '' ?></button>
      </form>
    </div>

    <div class="card">
      <h2>Private notes</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="notes">
        <textarea name="admin_notes" placeholder="Only you can see this."><?= e($c['admin_notes']) ?></textarea>
        <button class="btn btn-sm mt-8" type="submit">Save note</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <h2>Status</h2>
      <p><span class="badge <?= in_array($c['status'], ['paid', 'delivered'], true) ? 'badge-green' : ($c['status'] === 'cancelled' ? 'badge-red' : 'badge-amber') ?>">
        <?= e(str_replace('_', ' ', $c['status'])) ?></span></p>
      <form method="post" class="mt-16">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="status">
        <select name="status">
          <?php foreach ([
              'new' => 'Awaiting quote', 'quoted' => 'Quoted', 'paid' => 'Paid',
              'in_progress' => 'Being drawn', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled',
          ] as $k => $label): ?>
            <option value="<?= $k ?>" <?= $c['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-block mt-8" type="submit">Update status</button>
      </form>
    </div>

    <div class="card">
      <h2>Customer</h2>
      <p class="small">
        <strong><?= e($c['customer_name']) ?></strong><br>
        <a href="mailto:<?= e($c['customer_email']) ?>"><?= e($c['customer_email']) ?></a>
      </p>
      <?php if ($payLink): ?>
        <div class="field mt-16">
          <span class="label">Their private link</span>
          <input type="text" value="<?= e($payLink) ?>" readonly onclick="this.select()">
          <p class="help">Shows the brief, the quote and the PayPal button.</p>
        </div>
        <a class="btn btn-sm btn-outline btn-block" href="<?= e($payLink) ?>" target="_blank">Open it ↗</a>
      <?php endif; ?>
    </div>

    <?php if ($orders): ?>
      <div class="card">
        <h2>Payments</h2>
        <?php foreach ($orders as $o): ?>
          <div class="flex items-center" style="padding:7px 0;border-bottom:1px solid var(--line)">
            <a class="small" href="<?= admin_url('order-view.php?id=' . (int) $o['id']) ?>"><?= e($o['order_number']) ?></a>
            <span class="right small"><?= money($o['total']) ?>
              <span class="badge <?= $o['status'] === 'paid' ? 'badge-green' : 'badge-amber' ?>"><?= e($o['status']) ?></span>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php admin_footer(); ?>
