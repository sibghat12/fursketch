<?php
/** Admin chrome. Set $title before including; call admin_footer() at the end. */

function admin_header(string $title, string $sub = ''): void
{
    $admin      = current_admin();
    $newOrders  = (int) scalar('SELECT COUNT(*) FROM orders WHERE status = ?', ['paid']);
    $newComms   = (int) scalar('SELECT COUNT(*) FROM commissions WHERE status = ?', ['new']);
    $newMsgs    = (int) scalar('SELECT COUNT(*) FROM messages WHERE is_read = 0');
    $here       = basename($_SERVER['SCRIPT_NAME'] ?? '');

    $nav = [
        'Shop' => [
            ['index.php',       'Dashboard',   null,       ['index.php']],
            ['products.php',    'Illustrations', null,     ['products.php', 'product-edit.php']],
            ['categories.php',  'Collections', null,       ['categories.php']],
            ['orders.php',      'Orders',      $newOrders, ['orders.php', 'order-view.php']],
        ],
        'Studio' => [
            ['commissions.php', 'Commissions', $newComms,  ['commissions.php', 'commission-view.php']],
            ['messages.php',    'Messages',    $newMsgs,   ['messages.php']],
            ['subscribers.php', 'Subscribers', null,       ['subscribers.php']],
        ],
        'Site' => [
            ['settings.php',    'Settings',    null,       ['settings.php']],
        ],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · <?= e(SITE_NAME) ?> admin</title>
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= admin_url('assets/admin.css') ?>">
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <a class="logo" href="<?= admin_url('index.php') ?>">Fur<span>sketch</span></a>
    <?php foreach ($nav as $group => $links): ?>
      <h4><?= e($group) ?></h4>
      <nav>
        <?php foreach ($links as [$file, $label, $count, $match]): ?>
          <a href="<?= admin_url($file) ?>" class="<?= in_array($here, $match, true) ? 'is-active' : '' ?>">
            <span><?= e($label) ?></span>
            <?php if ($count): ?><span class="pill"><?= (int) $count ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endforeach; ?>

    <div class="foot">
      <div><?= e($admin['name'] ?? '') ?></div>
      <a href="<?= url('index.php') ?>" target="_blank">View site ↗</a>
      <a href="<?= admin_url('logout.php') ?>">Sign out</a>
    </div>
  </aside>

  <main class="main">
    <div class="page-head">
      <div>
        <h1><?= e($title) ?></h1>
        <?php if ($sub !== ''): ?><div class="sub"><?= e($sub) ?></div><?php endif; ?>
      </div>
      <div id="page-actions" class="flex gap-8 wrap"></div>
    </div>

    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
  </main>
</div>
<script>
/* Move any [data-page-action] buttons up into the header row. */
document.querySelectorAll('[data-page-action]').forEach(function (el) {
  document.getElementById('page-actions').appendChild(el);
});
/* Confirm destructive actions */
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('click', function (e) {
    if (!confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); }
  });
});
</script>
</body>
</html>
<?php
}
