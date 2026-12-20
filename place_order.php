<?php
// place_order.php - processes the order in ONE database transaction.
// Any failure (stock, rules, payment decline, error) rolls everything back:
// no partial order, no wrong stock.
require_once __DIR__ . '/member_guard.php';
require_once __DIR__ . '/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: checkout.php'); exit; }

$user = require_member($pdo, 'checkout.php');

function back_with_error(string $msg): void {
    $_SESSION['checkout_error'] = $msg;
    header('Location: checkout.php');
    exit;
}

if (!csrf_ok()) back_with_error('Your session expired. Please try again.');

// ---------- 1. Validate delivery + payment fields (server-side) ----------
$name    = trim($_POST['delivery_name'] ?? '');
$contact = preg_replace('/[\s-]/', '', $_POST['delivery_contact'] ?? '');
$address = trim($_POST['delivery_address'] ?? '');
$method  = $_POST['payment_method'] ?? '';
$errors  = [];

if (!preg_match('/^[\p{L} .@\/\'-]{3,100}$/u', $name)) {
    $errors[] = 'Full name must be 3–100 characters: letters, spaces and \' - . @ / only.';
}
if (!preg_match('/^(?:0|\+60)1\d{8,9}$/', $contact)) {
    $errors[] = 'Contact number must be a Malaysian mobile number, e.g. 0128765432.';
}
$addrLen = mb_strlen($address);
if ($addrLen < 10 || $addrLen > 200 || !preg_match('/\b\d{5}\s+[A-Za-z]/', $address)) {
    $errors[] = 'Address must be 10–200 characters and include a 5-digit postcode followed by the city.';
}
if (!in_array($method, ['demo_card', 'online_banking', 'cash_on_delivery'], true)) {
    $errors[] = 'Please choose a payment method.';
}

$pan = '';
if ($method === 'demo_card') {
    $pan = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    if (strlen($pan) !== 16 || !luhn_ok($pan)) $errors[] = 'Card number is not valid.';
    $exp = trim($_POST['card_expiry'] ?? '');
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $exp, $m)) {
        $errors[] = 'Card expiry must be in MM/YY format.';
    } else {
        $expiresAt = mktime(0, 0, 0, (int) $m[1] + 1, 1, 2000 + (int) $m[2]);   // first day after expiry month
        if ($expiresAt <= time()) $errors[] = 'This card has expired.';
    }
    if (!preg_match('/^\d{3}$/', $_POST['card_cvv'] ?? '')) $errors[] = 'CVV must be 3 digits.';
}
if ($method === 'online_banking') {
    $banks = ['Maybank2u', 'CIMB Clicks', 'Public Bank', 'RHB Now', 'Bank Islam'];
    if (!in_array($_POST['bank'] ?? '', $banks, true)) $errors[] = 'Please choose a bank.';
}
if ($errors) back_with_error(implode(' ', $errors));

// ---------- 2. The transaction ----------
$orderId = 0;
try {
    $cart = parse_cart($_POST['cart_json'] ?? '');

    $pdo->beginTransaction();

    // Lock the product rows so two buyers cannot take the last unit at the same time.
    $priced = price_cart($pdo, $cart, true);
    if ($priced['problems']) throw new CheckoutException(implode(' ', $priced['problems']));

    $total = $priced['total_cents'];
    if ($method === 'cash_on_delivery' && $total > COD_MAX_CENTS) {
        throw new CheckoutException('Cash on delivery is only available for orders up to RM' . number_format(COD_MAX_CENTS / 100) . '.');
    }

    // Simulated payment gateway
    if ($method === 'demo_card' && $pan === DECLINE_TEST_CARD) {
        throw new CheckoutException('Payment declined by the bank (demo). No order was created and nothing was charged.');
    }
    $paid = ($method !== 'cash_on_delivery');

    $orderNumber = 'BK' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $txnRef      = 'TXN' . date('ymdHis') . strtoupper(bin2hex(random_bytes(2)));

    // Cart -> Pending Payment
    $pdo->prepare('INSERT INTO orders (user_id, order_number, delivery_name, delivery_contact, delivery_address,
                                       subtotal, delivery_fee, total_amount, order_status)
                   VALUES (?,?,?,?,?,?,?,?,\'pending_payment\')')
        ->execute([$user['user_id'], $orderNumber, $name, $contact, $address,
                   dec($priced['subtotal_cents']), dec($priced['delivery_cents']), dec($total)]);
    $orderId = (int) $pdo->lastInsertId();

    $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name_snapshot, unit_price, quantity, line_total)
                              VALUES (?,?,?,?,?,?)');
    $dropStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?');
    foreach ($priced['lines'] as $l) {
        $insItem->execute([$orderId, $l['id'], $l['name'], dec($l['unit_cents']), $l['qty'], dec($l['line_cents'])]);
        // Atomic guard: succeeds only if enough stock is still there.
        $dropStock->execute([$l['qty'], $l['id'], $l['qty']]);
        if ($dropStock->rowCount() !== 1) {
            throw new CheckoutException($l['name'] . ' has just sold out. Please update your bag.');
        }
    }

    // Payment record
    $pdo->prepare('INSERT INTO transactions (order_id, transaction_reference, payment_method, amount, payment_status)
                   VALUES (?,?,?,?,?)')
        ->execute([$orderId, $txnRef, $method, dec($total), $paid ? 'successful' : 'pending']);

    // Pending Payment -> Confirmed (only when paid; cash on delivery stays pending)
    if ($paid) {
        $pdo->prepare('UPDATE orders SET order_status = \'confirmed\' WHERE order_id = ? AND order_status = \'pending_payment\'')
            ->execute([$orderId]);
    }

    // Mark the member's saved cart (if one exists) as converted
    $pdo->prepare('UPDATE carts SET cart_status = \'converted\' WHERE user_id = ? AND cart_status = \'active\'')
        ->execute([$user['user_id']]);

    $pdo->commit();
} catch (CheckoutException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    back_with_error($e->getMessage());
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('place_order failed: ' . $e->getMessage());   // logged, never shown to the user
    back_with_error('Something went wrong while placing your order. Nothing was charged. Please try again.');
}

// ---------- 3. After commit: email (a failure here must NOT undo the order) ----------
$_SESSION['mail_sent'] = false;
try {
    $o = $pdo->prepare('SELECT * FROM orders WHERE order_id = ?');           $o->execute([$orderId]);           $order = $o->fetch();
    $i = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');      $i->execute([$orderId]);           $items = $i->fetchAll();
    $t = $pdo->prepare('SELECT * FROM transactions WHERE order_id = ?');     $t->execute([$orderId]);           $txn   = $t->fetch();
    $_SESSION['mail_sent'] = send_order_email($user['email'], $user['full_name'], $order, $items, $txn);
} catch (Throwable $e) {
    error_log('order email failed: ' . $e->getMessage());
}

header('Location: receipt.php?order=' . $orderId . '&new=1');
exit;
