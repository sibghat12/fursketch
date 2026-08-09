<?php
/**
 * Creates a PayPal order.
 * The total is worked out here on the server from the database —
 * nothing about the price comes from the browser.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/paypal.php';
require dirname(__DIR__) . '/includes/orders.php';

header('Content-Type: application/json');

function fail(string $message, int $code = 400): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('POST only', 405);
}

$input = json_decode(file_get_contents('php://input') ?: '', true) ?: [];

if (!hash_equals(csrf_token(), (string) ($input['csrf'] ?? ''))) {
    fail('Your session expired. Please refresh the page and try again.', 419);
}

$type = $input['type'] ?? 'cart';

/* ------------------------------------------------------------------ */
/* Custom commission payment                                           */
/* ------------------------------------------------------------------ */
if ($type === 'commission') {
    $payToken   = trim((string) ($input['pay_token'] ?? ''));
    $commission = one('SELECT * FROM commissions WHERE pay_token = ?', [$payToken]);

    if (!$commission)                                     fail('That payment link is not valid.');
    if ($commission['status'] === 'paid'
        || $commission['status'] === 'delivered')         fail('This commission has already been paid.');
    if ($commission['quote_amount'] === null)             fail('This commission has not been quoted yet.');

    $order = create_commission_order($commission);
    if (!$order) {
        fail('Could not start the payment.');
    }

    $error = null;
    $ppId  = paypal_create_order(
        [['name' => 'Custom portrait — ' . ($commission['pet_name'] ?: 'your dog'), 'amount' => (float) $order['total']]],
        $order['order_number'],
        $error
    );
    if (!$ppId) {
        fail($error ?: 'PayPal could not start the payment.');
    }

    update('orders', ['paypal_order_id' => $ppId], 'id = ?', [$order['id']]);
    echo json_encode(['ok' => true, 'id' => $ppId]);
    exit;
}

/* ------------------------------------------------------------------ */
/* Normal shop checkout                                                */
/* ------------------------------------------------------------------ */
$name  = trim((string) ($input['name'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));

if ($name === '')                                   fail('Please enter your name.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL))     fail('Please enter a valid email address.');
if (!cart_items())                                  fail('Your cart is empty.');

$order = create_cart_order($name, $email);
if (!$order) {
    fail('Your cart is empty.');
}

$lines = [];
foreach (all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]) as $item) {
    $lines[] = ['name' => $item['title'], 'amount' => (float) $item['price']];
}

$error = null;
$ppId  = paypal_create_order($lines, $order['order_number'], $error);
if (!$ppId) {
    fail($error ?: 'PayPal could not start the payment.');
}

update('orders', ['paypal_order_id' => $ppId], 'id = ?', [$order['id']]);

echo json_encode(['ok' => true, 'id' => $ppId]);
