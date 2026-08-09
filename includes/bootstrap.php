<?php
/**
 * Fursketch — bootstrap. Every page starts with:
 *     require __DIR__ . '/includes/bootstrap.php';
 */

define('ROOT_PATH', dirname(__DIR__));

/* --- configuration --- */
if (!is_file(ROOT_PATH . '/config/config.php')) {
    die('<pre style="font:14px monospace;padding:24px">Fursketch is not configured yet.

Copy   config/config.sample.php   to   config/config.php
and fill in your database + PayPal details.</pre>');
}
require ROOT_PATH . '/config/config.php';

/* --- error reporting --- */
if (defined('DEBUG') && DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

date_default_timezone_set('UTC');

/* --- session --- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_name('fursketch');
    session_start();
}

/* --- libraries --- */
require ROOT_PATH . '/includes/db.php';
require ROOT_PATH . '/includes/functions.php';
require ROOT_PATH . '/includes/cart.php';

/* --- a few security headers --- */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
