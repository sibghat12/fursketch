<?php
/**
 * Fursketch — one-shot migration runner.
 *
 * Purpose: apply sql/seed_products.sql on the live database from a browser,
 * then delete this file so it can never be re-run or abused.
 *
 * Usage:
 *   https://fursketch.com/run-migration.php?token=1171da399e4b3fdc349d58f4ec797577
 *
 * On success this file removes itself. If it is still present after a
 * successful run something went wrong with unlink() and you should
 * delete it manually via cPanel > File Manager.
 */

require __DIR__ . '/includes/bootstrap.php';

const MIGRATION_TOKEN = '1171da399e4b3fdc349d58f4ec797577';
const MIGRATION_FILE  = __DIR__ . '/sql/seed_products.sql';

header('Content-Type: text/html; charset=utf-8');

$token = $_GET['token'] ?? '';
if (!hash_equals(MIGRATION_TOKEN, (string) $token)) {
    http_response_code(403);
    exit('<pre style="font:14px monospace;padding:24px">Forbidden.</pre>');
}

if (!is_file(MIGRATION_FILE)) {
    http_response_code(500);
    exit('<pre style="font:14px monospace;padding:24px">Migration file not found: sql/seed_products.sql</pre>');
}

$sql = file_get_contents(MIGRATION_FILE);
if ($sql === false || trim($sql) === '') {
    http_response_code(500);
    exit('<pre style="font:14px monospace;padding:24px">Migration file is empty.</pre>');
}

$pdo    = db();
$before = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

try {
    // PDO MySQL runs multi-statement SQL through exec() in one call.
    // The seed file already wraps its writes in START TRANSACTION / COMMIT.
    $pdo->exec($sql);
} catch (Throwable $e) {
    http_response_code(500);
    echo '<pre style="font:14px monospace;padding:24px;color:#b00">';
    echo "Migration FAILED.\n\n";
    echo htmlspecialchars($e->getMessage());
    echo "\n\nThis file has NOT been deleted so you can retry.\n";
    echo '</pre>';
    exit;
}

$after = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

$unlinked = @unlink(__FILE__);

echo '<pre style="font:14px monospace;padding:24px;line-height:1.6">';
echo "Migration OK.\n\n";
echo "Products before: {$before}\n";
echo "Products after:  {$after}\n\n";
if ($unlinked) {
    echo "This file has deleted itself. Nothing else to do.\n\n";
} else {
    echo "WARNING: this file could NOT delete itself.\n";
    echo "Delete /run-migration.php by hand via cPanel > File Manager NOW.\n\n";
}
echo 'Visit <a href="/shop.php">/shop.php</a> to see the new catalogue.';
echo '</pre>';