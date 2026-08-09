<?php
/**
 * Fursketch — order creation, payment confirmation and digital delivery.
 * Shared by the shop checkout and the custom-commission payment page.
 */

/**
 * Create a pending order from the current cart.
 * Prices come from the database, never from the browser.
 */
function create_cart_order(string $name, string $email): ?array
{
    $items = cart_items();
    if (!$items) {
        return null;
    }

    $orderId = insert('orders', [
        'order_number'   => make_reference('FS'),
        'customer_name'  => $name,
        'customer_email' => $email,
        'total'          => cart_total(),
        'currency'       => CURRENCY,
        'status'         => 'pending',
        'access_token'   => random_token(24),
        'created_at'     => now(),
    ]);

    foreach ($items as $item) {
        insert('order_items', [
            'order_id'   => $orderId,
            'product_id' => $item['id'],
            'title'      => $item['title'],
            'price'      => $item['unit_price'],
            'qty'        => 1,
        ]);
    }

    return one('SELECT * FROM orders WHERE id = ?', [$orderId]);
}

/** Create a pending order for an approved commission quote. */
function create_commission_order(array $commission): ?array
{
    if ($commission['quote_amount'] === null || (float) $commission['quote_amount'] <= 0) {
        return null;
    }

    $orderId = insert('orders', [
        'order_number'   => make_reference('FC'),
        'customer_name'  => $commission['customer_name'],
        'customer_email' => $commission['customer_email'],
        'total'          => (float) $commission['quote_amount'],
        'currency'       => CURRENCY,
        'status'         => 'pending',
        'commission_id'  => $commission['id'],
        'access_token'   => random_token(24),
        'created_at'     => now(),
    ]);

    insert('order_items', [
        'order_id'   => $orderId,
        'product_id' => null,
        'title'      => 'Custom portrait — ' . ($commission['pet_name'] ?: 'your dog') . ' (' . $commission['reference'] . ')',
        'price'      => (float) $commission['quote_amount'],
        'qty'        => 1,
    ]);

    return one('SELECT * FROM orders WHERE id = ?', [$orderId]);
}

/**
 * Mark an order paid, build its download links and email the buyer.
 * Safe to call twice — it will not duplicate downloads.
 */
function complete_order(array $order, array $summary): array
{
    if ($order['status'] === 'paid') {
        return $order;
    }

    update('orders', [
        'status'            => 'paid',
        'paid_at'           => now(),
        'paypal_capture_id' => $summary['capture_id'] ?? null,
    ], 'id = ?', [$order['id']]);

    $expires = date('Y-m-d H:i:s', time() + DOWNLOAD_LINK_DAYS * 86400);

    /* ---- shop products ---- */
    foreach (all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]) as $item) {
        if (empty($item['product_id'])) {
            continue;
        }
        $product = one('SELECT * FROM products WHERE id = ?', [$item['product_id']]);
        if (!$product) {
            continue;
        }
        update('products', ['sales_count' => (int) $product['sales_count'] + 1], 'id = ?', [$product['id']]);

        if (!empty($product['file_path'])) {
            insert('downloads', [
                'order_id'      => $order['id'],
                'order_item_id' => $item['id'],
                'product_id'    => $product['id'],
                'token'         => random_token(24),
                'file_path'     => $product['file_path'],
                'file_name'     => $product['file_name'] ?: ($product['slug'] . '.zip'),
                'max_downloads' => DOWNLOAD_MAX_TIMES,
                'expires_at'    => $expires,
                'created_at'    => now(),
            ]);
        }
    }

    /* ---- commission ---- */
    if (!empty($order['commission_id'])) {
        $commission = one('SELECT * FROM commissions WHERE id = ?', [$order['commission_id']]);
        if ($commission) {
            update('commissions', [
                'status'  => 'paid',
                'paid_at' => now(),
            ], 'id = ?', [$commission['id']]);

            // If the artwork is already uploaded, release it right away.
            if (!empty($commission['final_file'])) {
                insert('downloads', [
                    'order_id'      => $order['id'],
                    'commission_id' => $commission['id'],
                    'token'         => random_token(24),
                    'file_path'     => $commission['final_file'],
                    'file_name'     => $commission['final_file_name'] ?: 'fursketch-portrait.zip',
                    'max_downloads' => DOWNLOAD_MAX_TIMES,
                    'expires_at'    => $expires,
                    'created_at'    => now(),
                ]);
            }
        }
    }

    $order = one('SELECT * FROM orders WHERE id = ?', [$order['id']]);
    send_order_email($order);
    notify_admin_of_order($order);

    return $order;
}

/** Release a finished commission file to a customer who has already paid. */
function release_commission_file(array $commission): void
{
    $order = one('SELECT * FROM orders WHERE commission_id = ? AND status = ? ORDER BY id DESC',
                 [$commission['id'], 'paid']);
    if (!$order || empty($commission['final_file'])) {
        return;
    }
    $exists = one('SELECT id FROM downloads WHERE commission_id = ? AND file_path = ?',
                  [$commission['id'], $commission['final_file']]);
    if ($exists) {
        return;
    }

    insert('downloads', [
        'order_id'      => $order['id'],
        'commission_id' => $commission['id'],
        'token'         => random_token(24),
        'file_path'     => $commission['final_file'],
        'file_name'     => $commission['final_file_name'] ?: 'fursketch-portrait.zip',
        'max_downloads' => DOWNLOAD_MAX_TIMES,
        'expires_at'    => date('Y-m-d H:i:s', time() + DOWNLOAD_LINK_DAYS * 86400),
        'created_at'    => now(),
    ]);

    update('commissions', ['status' => 'delivered', 'delivered_at' => now()], 'id = ?', [$commission['id']]);
    send_order_email($order, 'Your portrait is ready');
}

/** Email the buyer their receipt and download links. */
function send_order_email(array $order, string $subjectPrefix = 'Your order'): bool
{
    $items     = all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);
    $downloads = all('SELECT * FROM downloads WHERE order_id = ?', [$order['id']]);

    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr><td style="padding:8px 0;border-bottom:1px solid #E8E4DF">' . e($item['title']) . '</td>'
               . '<td style="padding:8px 0;border-bottom:1px solid #E8E4DF;text-align:right">'
               . e(money($item['price'])) . '</td></tr>';
    }

    $links = '';
    foreach ($downloads as $d) {
        $links .= '<p style="margin:0 0 10px"><a href="' . url('download.php?token=' . urlencode($d['token']))
                . '" style="color:#A8502A">Download ' . e($d['file_name']) . '</a></p>';
    }
    if (!$links) {
        $links = '<p style="color:#7A736D">Your artwork is being prepared — the download link will follow shortly.</p>';
    }

    $body = '<p>Thank you, ' . e($order['customer_name'] ?: 'and hello') . '.</p>'
          . '<p>Your order <strong>' . e($order['order_number']) . '</strong> is confirmed.</p>'
          . '<table style="width:100%;border-collapse:collapse;margin:20px 0">' . $rows
          . '<tr><td style="padding:12px 0"><strong>Total</strong></td>'
          . '<td style="padding:12px 0;text-align:right"><strong>' . e(money($order['total'])) . '</strong></td></tr>'
          . '</table>'
          . '<h3 style="font-size:15px;letter-spacing:.1em;text-transform:uppercase;color:#7A736D">Your downloads</h3>'
          . $links
          . '<p style="color:#7A736D;font-size:13px">Links stay live for ' . (int) DOWNLOAD_LINK_DAYS
          . ' days and can be used ' . (int) DOWNLOAD_MAX_TIMES . ' times. '
          . 'You can also re-open your receipt here: <a href="'
          . url('order-complete.php?token=' . urlencode((string) $order['access_token'])) . '">view order</a>.</p>';

    return send_mail($order['customer_email'], $subjectPrefix . ' · ' . $order['order_number'], $body);
}

/** Let the studio know money came in. */
function notify_admin_of_order(array $order): void
{
    send_mail(
        setting('contact_email', SITE_EMAIL),
        'New paid order ' . $order['order_number'] . ' — ' . money($order['total']),
        '<p><strong>' . e($order['customer_name']) . '</strong> (' . e($order['customer_email']) . ')'
        . ' just paid ' . e(money($order['total'])) . '.</p>'
        . '<p><a href="' . url('admin/order-view.php?id=' . (int) $order['id']) . '">Open the order in the admin panel</a></p>'
    );
}
