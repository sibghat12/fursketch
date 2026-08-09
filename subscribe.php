<?php
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();

$email = trim($_POST['email'] ?? '');
$back  = $_SERVER['HTTP_REFERER'] ?? url('index.php');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('That email address does not look right.', 'error');
    redirect($back);
}

if (!one('SELECT id FROM subscribers WHERE email = ?', [$email])) {
    insert('subscribers', ['email' => $email, 'created_at' => now()]);
}

flash('You are on the list. Thank you.');
redirect($back);
