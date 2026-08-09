<?php
require __DIR__ . '/includes/auth.php';
require_admin();

/* CSV export happens before any HTML is sent. */
if (($_GET['export'] ?? '') === 'csv') {
    $rows = all('SELECT email, created_at FROM subscribers ORDER BY id DESC');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="fursketch-subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['email', 'subscribed_at']);
    foreach ($rows as $row) {
        fputcsv($out, [$row['email'], $row['created_at']]);
    }
    fclose($out);
    exit;
}

require __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        q('DELETE FROM subscribers WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        flash('Removed.');
    }
    redirect('admin/subscribers.php');
}

$subs = all('SELECT * FROM subscribers ORDER BY id DESC LIMIT 500');

admin_header('Subscribers', count($subs) . ' on the list');
?>

<?php if ($subs): ?>
  <a class="btn btn-outline" href="<?= admin_url('subscribers.php?export=csv') ?>" data-page-action>Export CSV</a>
<?php endif; ?>

<div class="card card-flush">
  <?php if (!$subs): ?>
    <div class="empty">Nobody has signed up yet. The form in the site footer feeds this list.</div>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>Email</th><th>Joined</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($subs as $s): ?>
        <tr>
          <td><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></td>
          <td class="small"><?= e(date('j M Y', strtotime($s['created_at']))) ?></td>
          <td class="num">
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
              <button class="linkish" type="submit" data-confirm="Remove <?= e($s['email']) ?>?">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php admin_footer(); ?>
