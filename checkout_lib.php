<?php
// checkout_lib.php - Shared checkout rules (Member 6: Checkout & Payment)
// All money is handled in integer cents to avoid floating-point errors.

const DELIVERY_FEE_CENTS        = 1000;   // RM10.00 delivery fee
const FREE_DELIVERY_OVER_CENTS  = 25000;  // free delivery when subtotal is over RM250 (matches storefront banner)
const MAX_QTY_PER_PRODUCT       = 10;     // business rule: max 10 units of one product per order
const MAX_PRODUCTS_PER_ORDER    = 20;     // business rule: max 20 different products per order
const COD_MAX_CENTS             = 50000;  // business rule: cash on delivery only up to RM500
const DECLINE_TEST_CARD         = '4000000000000002'; // demo card that is always declined

class CheckoutException extends Exception {}

if (!function_exists('e')) {
    function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
}

function cents_to_rm(int $cents): string {
    return 'RM' . number_format($cents / 100, 2);
}

function dec(int $cents): string {          // value for a DECIMAL column
    return number_format($cents / 100, 2, '.', '');
}

function status_label(string $status): string {
    $labels = [
        'pending_payment' => 'Pending Payment',
        'confirmed'       => 'Confirmed',
        'processing'      => 'Processing',
        'completed'       => 'Completed',
        'cancelled'       => 'Cancelled',
        'failed'          => 'Failed',
    ];
    return $labels[$status] ?? $status;
}

function method_label(string $method): string {
    $labels = [
        'demo_card'        => 'Demo credit/debit card',
        'online_banking'   => 'Online banking (demo)',
        'cash_on_delivery' => 'Cash on delivery',
    ];
    return $labels[$method] ?? $method;
}

// Turns the browser cart (JSON string or array) into [product_id => quantity].
// Only whole numbers >= 1 are accepted; duplicates are merged.
function parse_cart($input): array {
    $data = is_string($input) ? json_decode($input, true) : $input;
    if (!is_array($data)) return [];
    $cart = [];
    foreach ($data as $row) {
        if (!is_array($row)) continue;
        $id  = $row['id'] ?? $row['product_id'] ?? null;
        $qty = $row['quantity'] ?? null;
        if (is_string($id)  && ctype_digit($id))  $id  = (int) $id;
        if (is_string($qty) && ctype_digit($qty)) $qty = (int) $qty;
        if (!is_int($id) || !is_int($qty) || $id < 1 || $qty < 1) {
            throw new CheckoutException('Your bag contains an invalid item. Please review your bag.');
        }
        $cart[$id] = ($cart[$id] ?? 0) + $qty;
    }
    ksort($cart);   // fixed order = consistent row locking, avoids deadlocks
    return $cart;
}

// Prices the cart from the DATABASE (never from the browser) and checks every rule.
// $lock = true adds FOR UPDATE, so call it inside a transaction at checkout.
function price_cart(PDO $pdo, array $cart, bool $lock = false): array {
    if (!$cart) throw new CheckoutException('Your bag is empty.');
    if (count($cart) > MAX_PRODUCTS_PER_ORDER) {
        throw new CheckoutException('An order can contain at most ' . MAX_PRODUCTS_PER_ORDER . ' different products.');
    }

    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT product_id, product_name, price, stock, availability
            FROM products WHERE product_id IN ($placeholders) ORDER BY product_id"
         . ($lock ? ' FOR UPDATE' : '');
    $st = $pdo->prepare($sql);
    $st->execute($ids);

    $found = [];
    foreach ($st->fetchAll() as $row) $found[(int) $row['product_id']] = $row;

    $lines = [];
    $problems = [];
    $subtotal = 0;
    foreach ($cart as $id => $qty) {
        if (!isset($found[$id])) { $problems[] = 'An item in your bag no longer exists.'; continue; }
        $p = $found[$id];
        $name  = $p['product_name'];
        $stock = (int) $p['stock'];
        if ($p['availability'] !== 'available' || $stock < 1) {
            $problems[] = "$name is no longer available."; continue;
        }
        if ($qty > MAX_QTY_PER_PRODUCT) {
            $problems[] = 'You can buy at most ' . MAX_QTY_PER_PRODUCT . " units of $name per order."; continue;
        }
        if ($qty > $stock) {
            $problems[] = "Only $stock of $name left in stock."; continue;
        }
        $unit = (int) round(((float) $p['price']) * 100);
        $line = $unit * $qty;
        $subtotal += $line;
        $lines[] = ['id' => $id, 'name' => $name, 'unit_cents' => $unit, 'qty' => $qty, 'line_cents' => $line];
    }

    $delivery = ($subtotal > 0 && $subtotal <= FREE_DELIVERY_OVER_CENTS) ? DELIVERY_FEE_CENTS : 0;
    return [
        'lines'          => $lines,
        'problems'       => $problems,
        'subtotal_cents' => $subtotal,
        'delivery_cents' => $delivery,
        'total_cents'    => $subtotal + $delivery,
    ];
}

// Luhn checksum for the demo card number.
function luhn_ok(string $digits): bool {
    $sum = 0; $alt = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $n = (int) $digits[$i];
        if ($alt) { $n *= 2; if ($n > 9) $n -= 9; }
        $sum += $n; $alt = !$alt;
    }
    return $sum % 10 === 0;
}
