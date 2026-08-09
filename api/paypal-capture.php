<?php
/**
 * Captures the money and only then marks the order paid,
 * builds the download links and emails the buyer.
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

$ppOrderId = trim((string) ($input['orderID'] ?? ''));
if ($ppOrderId === '') {
    fail('Missing PayPal order id.');
}

$order = one('SELECT * FROM orders WHERE paypal_order_id = ?', [$ppOrderId]);
if (!$order) {
    fail('We could not find that order.');
}

/* Already handled (e.g. the buyer double-clicked) — just send them on. */
if ($order['status'] === 'paid') {
    echo json_encode([
        'ok'       => true,
        'redirect' => url('order-complete.php?token=' . urlencode((string) $order['access_token'])),
    ]);
    exit;
}

$error   = null;
$capture = paypal_capture_order($ppOrderId, $error);
if (!$capture) {
    fail($error ?: 'The payment was not completed.');
}

$summary = paypal_capture_summary($capture);

/* Make sure PayPal took the amount we actually asked for. */
if ($summary['amount'] === null || abs($summary['amount'] - (float) $order['total']) > 0.01) {
    update('orders', ['notes' => 'Amount mismatch: PayPal captured ' . json_encode($summary['amount'])],
           'id = ?', [$order['id']]);
    fail('The payment amount did not match this order. Please contact us — nothing will be lost.');
}

/* Prefer the verified PayPal email if the buyer left it blank. */
if (empty($order['customer_email']) && !empty($summary['email'])) {
    update('orders', ['customer_email' => $summary['email']], 'id = ?', [$order['id']]);
    $order['customer_email'] = $summary['email'];
}

$order = complete_order($order, $summary);

if (empty($order['commission_id'])) {
    cart_clear();
}

echo json_encode([
    'ok'       => true,
    'redirect' => url('order-complete.php?token=' . urlencode((string) $order['access_token'])),
]);
