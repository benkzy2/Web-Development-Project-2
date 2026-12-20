<?php
// mailer.php - order confirmation email.
// Tries PHP mail(); free hosts (e.g. Heliohost) or XAMPP often cannot send, so a copy is
// ALWAYS saved in mail_outbox/ as evidence for the testing report. A mail failure never cancels an order.

function send_order_email(string $to, string $customerName, array $order, array $items, array $txn): bool {
    $body  = "Hello $customerName,\r\n\r\nThank you for shopping at BorneoKraf. Your order has been received.\r\n\r\n";
    $body .= "Order number : {$order['order_number']}\r\n";
    $body .= "Date         : {$order['created_at']}\r\n";
    $body .= "Status       : " . status_label($order['order_status']) . "\r\n";
    $body .= "Payment      : " . method_label($txn['payment_method']) . " (ref {$txn['transaction_reference']})\r\n\r\n";
    $body .= "Items\r\n";
    foreach ($items as $it) {
        $body .= sprintf("- %s x %d @ RM%s = RM%s\r\n", $it['product_name_snapshot'], $it['quantity'],
                         number_format((float) $it['unit_price'], 2), number_format((float) $it['line_total'], 2));
    }
    $body .= sprintf("\r\nSubtotal : RM%s\r\nDelivery : RM%s\r\nTotal    : RM%s\r\n\r\n",
                     number_format((float) $order['subtotal'], 2),
                     number_format((float) $order['delivery_fee'], 2),
                     number_format((float) $order['total_amount'], 2));
    $body .= "Deliver to: {$order['delivery_name']}, {$order['delivery_address']}\r\n\r\n";
    $body .= "This is a demo store. No real payment was taken.\r\n";

    $subject = 'BorneoKraf order ' . $order['order_number'] . ' confirmation';

    // Evidence copy (protected from web access)
    $dir = __DIR__ . '/mail_outbox';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    if (!file_exists($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    $safeName = preg_replace('/[^A-Za-z0-9_-]/', '', $order['order_number']);
    @file_put_contents($dir . '/' . $safeName . '.txt', "To: $to\r\nSubject: $subject\r\n\r\n$body");

    $headers = "From: BorneoKraf <no-reply@borneokraf.example>\r\nContent-Type: text/plain; charset=UTF-8";
    return (bool) @mail($to, $subject, $body, $headers);
}
