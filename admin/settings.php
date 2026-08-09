<?php
require __DIR__ . '/includes/auth.php';
$admin = require_admin();
require __DIR__ . '/includes/layout.php';

$errors = [];

$TEXT_FIELDS = [
    'site_tagline'     => ['Tagline',                'Used in the footer and page titles.',            'input'],
    'contact_email'    => ['Contact email',          'Where enquiries and order alerts are sent.',     'input'],
    'instagram_url'    => ['Instagram URL',          'Leave empty to hide the link.',                  'input'],
    'hero_heading'     => ['Homepage headline',      'The big line at the top of the homepage.',       'input'],
    'hero_text'        => ['Homepage intro',         'One or two sentences under the headline.',       'textarea'],
    'about_text'       => ['About page text',        'Your story, in your own words.',                 'textarea'],
    'commission_intro' => ['Commission intro',       'Shown at the top of the custom portrait page.',  'textarea'],
    'commission_note'  => ['Commission reassurance', 'Small print under the commission form.',         'textarea'],
    'licence_text'     => ['Licence summary',        'Shown on the licence page and product pages.',   'textarea'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'text') {
        foreach ($TEXT_FIELDS as $key => $_) {
            set_setting($key, trim($_POST[$key] ?? ''));
        }
        flash('Site text updated.');
        redirect('admin/settings.php');
    }

    if ($action === 'account') {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($name === '')                                $errors[] = 'Enter your name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))  $errors[] = 'Enter a valid email address.';

        $clash = one('SELECT id FROM admins WHERE email = ? AND id <> ?', [$email, $admin['id']]);
        if ($clash)                                      $errors[] = 'Another admin already uses that email.';

        if (!$errors) {
            update('admins', ['name' => $name, 'email' => $email], 'id = ?', [$admin['id']]);
            flash('Account updated.');
            redirect('admin/settings.php');
        }
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $admin['password_hash'])) $errors[] = 'Your current password is not right.';
        if (strlen($new) < 10)                                   $errors[] = 'Use at least 10 characters for the new password.';
        if ($new !== $confirm)                                   $errors[] = 'The two new passwords do not match.';

        if (!$errors) {
            update('admins', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$admin['id']]);
            flash('Password changed.');
            redirect('admin/settings.php');
        }
    }
}

$usingDefaultPassword = password_verify('fursketch123', $admin['password_hash']);

admin_header('Settings', 'Site text and your account');
?>

<?php if ($errors): ?>
  <div class="alert alert-error">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($usingDefaultPassword): ?>
  <div class="alert alert-error">
    You are still signed in with the default password. Change it below before the site goes live.
  </div>
<?php endif; ?>

<div class="grid-2">
  <div>
    <div class="card">
      <h2>Words on the site</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="text">
        <?php foreach ($TEXT_FIELDS as $key => [$label, $help, $type]): ?>
          <div class="field">
            <label for="<?= e($key) ?>"><?= e($label) ?></label>
            <?php if ($type === 'textarea'): ?>
              <textarea id="<?= e($key) ?>" name="<?= e($key) ?>"><?= e(setting($key, '')) ?></textarea>
            <?php else: ?>
              <input id="<?= e($key) ?>" type="text" name="<?= e($key) ?>" value="<?= e(setting($key, '')) ?>">
            <?php endif; ?>
            <p class="help"><?= e($help) ?></p>
          </div>
        <?php endforeach; ?>
        <button class="btn" type="submit">Save site text</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <h2>Your account</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="account">
        <div class="field">
          <label for="name">Name</label>
          <input id="name" type="text" name="name" value="<?= e($admin['name']) ?>" required>
        </div>
        <div class="field">
          <label for="email">Sign-in email</label>
          <input id="email" type="email" name="email" value="<?= e($admin['email']) ?>" required>
        </div>
        <button class="btn btn-sm" type="submit">Save account</button>
      </form>
    </div>

    <div class="card">
      <h2>Change password</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="field">
          <label for="current_password">Current password</label>
          <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
        </div>
        <div class="field">
          <label for="new_password">New password</label>
          <input id="new_password" type="password" name="new_password" required minlength="10" autocomplete="new-password">
          <p class="help">At least 10 characters. A short phrase works well.</p>
        </div>
        <div class="field">
          <label for="confirm_password">Repeat new password</label>
          <input id="confirm_password" type="password" name="confirm_password" required autocomplete="new-password">
        </div>
        <button class="btn btn-sm" type="submit">Change password</button>
      </form>
    </div>

    <div class="card">
      <h2>Technical settings</h2>
      <p class="small muted">
        Database, PayPal keys, currency and download limits live in <code>config/config.php</code> on your
        server — edit that file in cPanel's File Manager.
      </p>
      <div class="small mt-16">
        <?php foreach ([
            'Currency'          => CURRENCY,
            'PayPal mode'       => PAYPAL_MODE,
            'PayPal connected'  => (PAYPAL_CLIENT_ID !== '' && PAYPAL_CLIENT_ID !== 'your-paypal-client-id') ? 'yes' : 'no',
            'Download validity' => DOWNLOAD_LINK_DAYS . ' days',
            'Download limit'    => DOWNLOAD_MAX_TIMES . ' per link',
            'Debug mode'        => DEBUG ? 'ON — turn off when live' : 'off',
            'PHP version'       => PHP_VERSION,
        ] as $k => $v): ?>
          <div class="flex" style="justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line)">
            <span class="muted"><?= e($k) ?></span><span><?= e($v) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php admin_footer(); ?>
