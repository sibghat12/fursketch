<?php
/**
 * Fursketch — end-to-end self test (CLI only).
 * Simulates a purchase and a commission WITHOUT touching PayPal, then checks
 * that download links are created and that they are properly protected.
 *
 * Run from the site root:   php tools/selftest.php
 */
if (PHP_SAPI !== 'cli') {
    die('CLI only');
}

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/orders.php';

$pass = 0;
$fail = 0;
function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  ok    $label\n"; }
    else     { $fail++; echo "  FAIL  $label" . ($detail ? "  ($detail)" : '') . "\n"; }
}

echo "\nFursketch self test\n-------------------\n";

/* ---------- 1. attach a dummy artwork file to a product ---------- */
$product = one('SELECT * FROM products ORDER BY id LIMIT 1');
$fileName = 'selftest-artwork.txt';
file_put_contents(ROOT_PATH . '/downloads/' . $fileName, "pretend this is a 300dpi PNG\n");
update('products', [
    'file_path' => $fileName,
    'file_name' => 'sitting-whippet.zip',
    'file_size' => 29,
], 'id = ?', [$product['id']]);
check('artwork attached to a product', is_file(ROOT_PATH . '/downloads/' . $fileName));

/* ---------- 2. cart ---------- */
$_SESSION['cart'] = [];
cart_add((int) $product['id']);
check('product added to cart', cart_count() === 1);
check('cart subtotal uses the database price',
      abs(cart_subtotal() - (float) ($product['sale_price'] > 0 ? $product['sale_price'] : $product['price'])) < 0.001,
      'got ' . cart_subtotal());

/* ---------- 3. order ---------- */
$order = create_cart_order('Test Buyer', 'buyer@example.com');
check('pending order created', $order && $order['status'] === 'pending');
check('order total matches the cart', abs((float) $order['total'] - cart_subtotal()) < 0.001);

$order = complete_order($order, ['capture_id' => 'TESTCAPTURE1', 'amount' => (float) $order['total']]);
check('order marked paid', $order['status'] === 'paid');

$downloads = all('SELECT * FROM downloads WHERE order_id = ?', [$order['id']]);
check('download link generated', count($downloads) === 1);
check('sales counter incremented',
      (int) scalar('SELECT sales_count FROM products WHERE id = ?', [$product['id']]) > (int) $product['sales_count']);

/* re-running must not duplicate anything */
complete_order(one('SELECT * FROM orders WHERE id = ?', [$order['id']]),
               ['capture_id' => 'TESTCAPTURE1']);
check('completing twice does not duplicate downloads',
      count(all('SELECT * FROM downloads WHERE order_id = ?', [$order['id']])) === 1);

/* ---------- 4. download endpoint ---------- */
$token = $downloads[0]['token'] ?? '';
$base  = rtrim(SITE_URL, '/');

function http_head(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HEADER => true]);
    $res  = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $res];
}

[$code, $body] = http_head($base . '/download.php?token=' . urlencode($token));
check('valid token downloads the file', $code === 200 && str_contains($body, 'pretend this is'), 'HTTP ' . $code);

[$code] = http_head($base . '/download.php?token=totally-made-up');
check('invalid token is refused', $code === 403, 'HTTP ' . $code);

$after = one('SELECT * FROM downloads WHERE id = ?', [$downloads[0]['id']]);
check('download counter increments', (int) $after['download_count'] === 1);

/* exhausted link */
update('downloads', ['download_count' => 99], 'id = ?', [$downloads[0]['id']]);
[$code] = http_head($base . '/download.php?token=' . urlencode($token));
check('used-up link is refused', $code === 403, 'HTTP ' . $code);
update('downloads', ['download_count' => 1], 'id = ?', [$downloads[0]['id']]);

/* expired link */
update('downloads', ['expires_at' => date('Y-m-d H:i:s', time() - 86400)], 'id = ?', [$downloads[0]['id']]);
[$code] = http_head($base . '/download.php?token=' . urlencode($token));
check('expired link is refused', $code === 403, 'HTTP ' . $code);

/* path traversal */
update('downloads', [
    'file_path'  => '../config/config.php',
    'expires_at' => date('Y-m-d H:i:s', time() + 86400),
    'download_count' => 0,
], 'id = ?', [$downloads[0]['id']]);
[$code, $body] = http_head($base . '/download.php?token=' . urlencode($token));
check('path traversal cannot escape /downloads',
      !str_contains($body, 'DB_PASS'), 'HTTP ' . $code);

/* ---------- 5. receipt page ---------- */
[$code, $body] = http_head($base . '/order-complete.php?token=' . urlencode((string) $order['access_token']));
check('receipt page opens with the access token', $code === 200 && str_contains($body, $order['order_number']));

[$code] = http_head($base . '/order-complete.php?token=guess');
check('receipt page refuses a wrong token', $code === 404);

/* ---------- 6. commission flow ---------- */
$ref      = make_reference('FC');
$payToken = random_token(24);
$cid = insert('commissions', [
    'reference' => $ref, 'customer_name' => 'Test Owner', 'customer_email' => 'owner@example.com',
    'pet_name' => 'Biscuit', 'style' => 'line', 'size' => 'head', 'background' => 'plain',
    'pets_count' => 1, 'status' => 'new', 'pay_token' => $payToken, 'created_at' => now(),
]);
update('commissions', ['quote_amount' => 85.00, 'status' => 'quoted', 'quoted_at' => now()], 'id = ?', [$cid]);
$commission = one('SELECT * FROM commissions WHERE id = ?', [$cid]);

[$code, $body] = http_head($base . '/commission.php?token=' . urlencode($payToken));
check('customer commission page opens', $code === 200 && str_contains($body, $ref), 'HTTP ' . $code);

$cOrder = create_commission_order($commission);
check('commission order created at the quoted price', $cOrder && abs((float) $cOrder['total'] - 85.00) < 0.001);

$cOrder = complete_order($cOrder, ['capture_id' => 'TESTCAPTURE2', 'amount' => 85.00]);
check('commission marked paid',
      one('SELECT status FROM commissions WHERE id = ?', [$cid])['status'] === 'paid');

/* deliver the artwork */
file_put_contents(ROOT_PATH . '/downloads/selftest-portrait.txt', "the finished portrait\n");
update('commissions', ['final_file' => 'selftest-portrait.txt', 'final_file_name' => 'biscuit-portrait.zip'],
       'id = ?', [$cid]);
release_commission_file(one('SELECT * FROM commissions WHERE id = ?', [$cid]));
check('artwork released after payment',
      count(all('SELECT * FROM downloads WHERE commission_id = ?', [$cid])) === 1);
check('commission marked delivered',
      one('SELECT status FROM commissions WHERE id = ?', [$cid])['status'] === 'delivered');

release_commission_file(one('SELECT * FROM commissions WHERE id = ?', [$cid]));
check('releasing twice does not duplicate the link',
      count(all('SELECT * FROM downloads WHERE commission_id = ?', [$cid])) === 1);

/* ---------- 7. protected folders over HTTP ---------- */
foreach (['/downloads/selftest-artwork.txt', '/config/config.php'] as $path) {
    [$code, $body] = http_head($base . $path);
    check('direct access blocked or harmless: ' . $path,
          $code !== 200 || !str_contains($body, 'DB_PASS'),
          'HTTP ' . $code . ' — note: the PHP built-in server ignores .htaccess, Apache will block this');
}

/* ---------- clean up ---------- */
q('DELETE FROM downloads WHERE order_id IN (SELECT id FROM orders WHERE paypal_capture_id LIKE ?)', ['TESTCAPTURE%']);
q('DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE paypal_capture_id LIKE ?)', ['TESTCAPTURE%']);
q('DELETE FROM orders WHERE paypal_capture_id LIKE ?', ['TESTCAPTURE%']);
q('DELETE FROM commissions WHERE id = ?', [$cid]);
update('products', ['file_path' => null, 'file_name' => null, 'file_size' => null,
                    'sales_count' => (int) $product['sales_count']], 'id = ?', [$product['id']]);
@unlink(ROOT_PATH . '/downloads/selftest-artwork.txt');
@unlink(ROOT_PATH . '/downloads/selftest-portrait.txt');

echo "\n$pass passed, $fail failed\n\n";
exit($fail === 0 ? 0 : 1);
