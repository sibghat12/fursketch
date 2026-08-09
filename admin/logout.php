<?php
require __DIR__ . '/includes/auth.php';

unset($_SESSION['admin_id'], $_SESSION['admin_seen']);
session_regenerate_id(true);
flash('You are signed out.');
redirect('admin/login.php');
