<?php
/**
 * Fursketch — PayPal REST API v2 (no Composer, no SDK, just cURL).
 *
 * Flow used on the site:
 *   1. Browser loads PayPal's Smart Buttons script.
 *   2. Button click -> POST to api/paypal-create.php -> paypal_create_order()
 *      The AMOUNT IS CALCULATED ON THE SERVER, never sent from the browser.
 *   3. Buyer approves in the PayPal popup.
 *   4. Browser POSTs to api/paypal-capture.php -> paypal_capture_order()
 *      Only when PayPal says COMPLETED is the order marked paid.
 */

function paypal_base_url(): string
{
    return PAYPAL_MODE === 'live'
        ? 'https://api-m.paypal.com'
        : 'https://api-m.sandbox.paypal.com';
}

/** OAuth2 access token (cached in the session for its lifetime). */
function paypal_token(): ?string
{
    if (!empty($_SESSION['pp_token']) && ($_SESSION['pp_token_expires'] ?? 0) > time() + 60) {
        return $_SESSION['pp_token'];
    }

    $ch = curl_init(paypal_base_url() . '/v1/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_USERPWD        => PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET,
        CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        CURLOPT_TIMEOUT        => 30,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code !== 200) {
        error_log('PayPal token error ' . $code . ': ' . $body);
        return null;
    }

    $data = json_decode((string) $body, true);
    if (empty($data['access_token'])) {
        return null;
    }

    $_SESSION['pp_token']         = $data['access_token'];
    $_SESSION['pp_token_expires'] = time() + (int) ($data['expires_in'] ?? 3000);

    return $data['access_token'];
}

/** Low-level authenticated request. Returns [httpCode, decodedBody]. */
function paypal_request(string $method, string $path, ?array $payload = null): array
{
    $token = paypal_token();
    if (!$token) {
        return [0, ['error' => 'Could not authenticate with PayPal. Check your client ID and secret in config.php.']];
    }

    $ch = curl_init(paypal_base_url() . $path);
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
    ];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 45,
    ];
    if ($payload !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($payload);
    }
    curl_setopt_array($ch, $opts);

    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$code, json_decode((string) $body, true) ?: []];
}

/**
 * Create a PayPal order.
 * @param array  $lines  [['name'=>..,'amount'=>float], ...]
 * @param string $ref    your own reference (order number / commission ref)
 */
function paypal_create_order(array $lines, string $ref, ?string &$error = null): ?string
{
    $total = 0.0;
    $items = [];
    foreach ($lines as $line) {
        $amount = round((float) $line['amount'], 2);
        $total += $amount;
        $items[] = [
            'name'        => mb_substr((string) $line['name'], 0, 127),
            'quantity'    => '1',
            'unit_amount' => ['currency_code' => CURRENCY, 'value' => number_format($amount, 2, '.', '')],
            'category'    => 'DIGITAL_GOODS',
        ];
    }
    $total = round($total, 2);
    if ($total <= 0) {
        $error = 'Nothing to pay for.';
        return null;
    }

    $payload = [
        'intent'         => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => $ref,
            'custom_id'    => $ref,
            'description'  => mb_substr(SITE_NAME . ' — digital illustration', 0, 127),
            'amount'       => [
                'currency_code' => CURRENCY,
                'value'         => number_format($total, 2, '.', ''),
                'breakdown'     => [
                    'item_total' => ['currency_code' => CURRENCY, 'value' => number_format($total, 2, '.', '')],
                ],
            ],
            'items' => $items,
        ]],
        'application_context' => [
            'brand_name'          => SITE_NAME,
            'shipping_preference' => 'NO_SHIPPING',
            'user_action'         => 'PAY_NOW',
        ],
    ];

    [$code, $data] = paypal_request('POST', '/v2/checkout/orders', $payload);
    if ($code !== 201 || empty($data['id'])) {
        $error = $data['message'] ?? 'PayPal could not start the payment.';
        error_log('PayPal create error ' . $code . ': ' . json_encode($data));
        return null;
    }
    return $data['id'];
}

/**
 * Capture the money. Returns the PayPal response only if it really completed.
 */
function paypal_capture_order(string $paypalOrderId, ?string &$error = null): ?array
{
    [$code, $data] = paypal_request('POST', '/v2/checkout/orders/' . rawurlencode($paypalOrderId) . '/capture', []);

    if (!in_array($code, [200, 201], true) || ($data['status'] ?? '') !== 'COMPLETED') {
        $error = $data['message'] ?? 'The payment was not completed.';
        error_log('PayPal capture error ' . $code . ': ' . json_encode($data));
        return null;
    }
    return $data;
}

/** Pull the useful bits out of a capture response. */
function paypal_capture_summary(array $capture): array
{
    $unit    = $capture['purchase_units'][0] ?? [];
    $payment = $unit['payments']['captures'][0] ?? [];
    $payer   = $capture['payer'] ?? [];

    return [
        'capture_id' => $payment['id'] ?? null,
        'amount'     => isset($payment['amount']['value']) ? (float) $payment['amount']['value'] : null,
        'currency'   => $payment['amount']['currency_code'] ?? CURRENCY,
        'email'      => $payer['email_address'] ?? null,
        'name'       => trim(($payer['name']['given_name'] ?? '') . ' ' . ($payer['name']['surname'] ?? '')),
    ];
}
