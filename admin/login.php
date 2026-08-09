<?php
require __DIR__ . '/includes/auth.php';

if (current_admin()) {
    redirect('admin/index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (admin_login_blocked()) {
        $error = 'Too many failed attempts. Please wait ten minutes and try again.';
    } else {
        $admin = one('SELECT * FROM admins WHERE email = ?', [$email]);
        if ($admin && password_verify($password, $admin['password_hash'])) {
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                update('admins', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$admin['id']]);
            }
            admin_login_succeeded((int) $admin['id']);
            $to = $_SESSION['admin_redirect'] ?? '';
            unset($_SESSION['admin_redirect']);
            redirect($to && str_contains($to, '/admin/') ? $to : 'admin/index.php');
        }
        admin_login_failed();
        $error = 'That email and password do not match.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign in · <?= e(SITE_NAME) ?> admin</title>
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= admin_url('assets/admin.css') ?>">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post">
    <?= csrf_field() ?>
    <a class="logo" href="<?= url('index.php') ?>">Fur<span>sketch</span></a>
    <p class="muted small" style="text-align:center;margin-bottom:26px">Studio admin</p>

    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="field">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input id="password" type="password" name="password" required autocomplete="current-password">
    </div>
    <button class="btn btn-block" type="submit">Sign in</button>

    <p class="small muted mt-24" style="text-align:center">
      <a href="<?= url('index.php') ?>">← Back to the shop</a>
    </p>
  </form>
</div>
</body>
</html>
