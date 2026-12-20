<?php
// receipt.php - receipt for ONE order. Only the member who owns the order can open it.
require_once __DIR__ . '/member_guard.php';
require_once __DIR__ . '/checkout_layout.php';

$user    = require_member($pdo, 'order_history.php');
$orderId = (int) ($_GET['order'] ?? 0);

// Ownership check in SQL: a member can never read another member's receipt (broken-authorization protection)
$st = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1');
$st->execute([$orderId, $user['user_id']]);
$order = $st->fetch();
if (!$order) {
    http_response_code(404);
    page_head('Receipt not found');
    echo '<h1>Receipt not found</h1><p>We could not find that order. <a href="order_history.php">Back to my orders</a></p>';
    page_foot();
    exit;
}

$st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY order_item_id');
$st->execute([$orderId]);
$items = $st->fetchAll();

$st = $pdo->prepare('SELECT * FROM transactions WHERE order_id = ? ORDER BY transaction_id DESC LIMIT 1');
$st->execute([$orderId]);
$txn = $st->fetch();

$isNew = isset($_GET['new']);
$mailSent = $isNew ? ($_SESSION['mail_sent'] ?? false) : null;
if ($isNew) unset($_SESSION['mail_sent']);

page_head('Receipt ' . $order['order_number']);
?>
<?php if ($isNew): ?>
  <div class="alert ok" role="status">
    Thank you! Your order has been placed.
    <?= $mailSent ? 'A confirmation email has been sent to ' . e($user['email']) . '.'
                  : 'Your order is saved, but we could not send the confirmation email right now.' ?>
  </div>
  <script>try { localStorage.removeItem('BorneoKraf-cart'); } catch (e) {}</script>
<?php endif; ?>

<h1>Receipt</h1>
<section class="card">
  <p><strong>Order number:</strong> <?= e($order['order_number']) ?><br>
     <strong>Date:</strong> <?= e($order['created_at']) ?><br>
     <strong>Status:</strong> <span class="badge <?= e($order['order_status']) ?>"><?= e(status_label($order['order_status'])) ?></span></p>
  <p><strong>Deliver to:</strong><br><?= e($order['delivery_name']) ?><br><?= e($order['delivery_contact']) ?><br><?= nl2br(e($order['delivery_address'])) ?></p>
  <?php if ($txn): ?>
  <p><strong>Payment:</strong> <?= e(method_label($txn['payment_method'])) ?> &middot; ref <?= e($txn['transaction_reference']) ?> &middot; <?= e(ucfirst($txn['payment_status'])) ?></p>
  <?php endif; ?>

  <div style="overflow-x:auto">
  <table>
    <thead><tr><th>Item</th><th class="num">Unit price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr><td><?= e($it['product_name_snapshot']) ?></td>
          <td class="num">RM<?= number_format((float) $it['unit_price'], 2) ?></td>
          <td class="num"><?= (int) $it['quantity'] ?></td>
          <td class="num">RM<?= number_format((float) $it['line_total'], 2) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <table class="totals" style="max-width:320px;margin-left:auto">
    <tr><td>Subtotal</td><td class="num">RM<?= number_format((float) $order['subtotal'], 2) ?></td></tr>
    <tr><td>Delivery</td><td class="num">RM<?= number_format((float) $order['delivery_fee'], 2) ?></td></tr>
    <tr class="grand"><td>Total</td><td class="num">RM<?= number_format((float) $order['total_amount'], 2) ?></td></tr>
  </table>
</section>
<p class="no-print">
  <button class="btn" type="button" onclick="window.print()">Print receipt</button>
  <a class="btn ghost" href="order_history.php">My orders</a>
</p>
<?php page_foot();
