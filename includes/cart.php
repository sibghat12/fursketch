<?php
/**
 * Fursketch — shopping cart.
 * The cart lives in the session and only ever stores product IDs + quantity.
 * Prices are always re-read from the database, so a customer can never
 * tamper with what they are charged.
 */

function cart_items_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_add(int $productId, int $qty = 1): void
{
    $product = one('SELECT id, is_active FROM products WHERE id = ?', [$productId]);
    if (!$product || (int) $product['is_active'] !== 1) {
        return;
    }
    // Digital files: one licence per order is enough, so quantity stays at 1.
    $_SESSION['cart'][$productId] = 1;
}

function cart_remove(int $productId): void
{
    unset($_SESSION['cart'][$productId]);
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

function cart_count(): int
{
    return count(cart_items_raw());
}

/** Full cart contents with live prices from the database. */
function cart_items(): array
{
    $ids = array_keys(cart_items_raw());
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $rows  = all(
        'SELECT id, title, slug, price, sale_price, preview_image, file_name, file_size
           FROM products
          WHERE id IN (' . $marks . ') AND is_active = 1',
        $ids
    );

    $items = [];
    foreach ($rows as $row) {
        $unit = ($row['sale_price'] !== null && $row['sale_price'] !== '' && (float) $row['sale_price'] > 0)
            ? (float) $row['sale_price']
            : (float) $row['price'];
        $row['unit_price'] = $unit;
        $row['qty']        = 1;
        $row['line_total'] = $unit;
        $items[]           = $row;
    }
    return $items;
}

function cart_subtotal(): float
{
    $total = 0.0;
    foreach (cart_items() as $item) {
        $total += (float) $item['line_total'];
    }
    return round($total, 2);
}

function cart_total(): float
{
    // Digital products: no shipping, no tax by default.
    return cart_subtotal();
}
