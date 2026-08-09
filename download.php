<?php
/**
 * Serves a purchased file.
 * Files live in /downloads which is blocked by .htaccess, so this script
 * is the only way in — and only with a valid, unexpired token.
 */
require __DIR__ . '/includes/bootstrap.php';

$token = trim($_GET['token'] ?? '');

function download_error(string $heading, string $detail): void
{
    http_response_code(403);
    $pageTitle = 'Download unavailable · ' . SITE_NAME;
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty">'
       . '<p class="h2">' . e($heading) . '</p>'
       . '<p class="mt-16">' . e($detail) . '</p>'
       . '<p class="mt-24"><a class="btn" href="' . url('contact.php') . '">Ask for a new link</a></p>'
       . '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$d = $token !== '' ? one('SELECT * FROM downloads WHERE token = ?', [$token]) : null;
if (!$d) {
    download_error('That download link is not valid.', 'Please use the link from your confirmation email.');
}

$order = one('SELECT * FROM orders WHERE id = ?', [$d['order_id']]);
if (!$order || $order['status'] !== 'paid') {
    download_error('This order is not marked as paid.', 'If you have paid, get in touch and it will be sorted straight away.');
}

if ($d['expires_at'] && strtotime($d['expires_at']) < time()) {
    download_error('This link has expired.', 'Links stay live for ' . (int) DOWNLOAD_LINK_DAYS . ' days. Ask and a fresh one will be issued.');
}

if ((int) $d['download_count'] >= (int) $d['max_downloads']) {
    download_error('This link has been used the maximum number of times.', 'Email the studio and a new link will be sent.');
}

/* Resolve the file safely — never trust a stored path to stay inside the folder. */
$baseDir = realpath(ROOT_PATH . '/downloads');
$file    = realpath($baseDir . '/' . basename((string) $d['file_path']));

if ($baseDir === false || $file === false || !str_starts_with($file, $baseDir) || !is_file($file)) {
    download_error('The file is missing.', 'This looks like a problem on our side — please let us know and it will be re-uploaded.');
}

update('downloads', ['download_count' => (int) $d['download_count'] + 1], 'id = ?', [$d['id']]);

$name = $d['file_name'] !== '' ? $d['file_name'] : basename($file);

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
header('Content-Length: ' . filesize($file));
header('Content-Transfer-Encoding: binary');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

readfile($file);
exit;
