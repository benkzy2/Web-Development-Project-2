<?php
// ============================================================================
// admin_orders.php - BorneoKraf Admin Order Management, State Machine & Audit
// ============================================================================

// // Guard: Require active Admin session, load $pdo, and initialize CSRF token
require_once __DIR__ . '/admin_guard.php';
$admin = require_admin($pdo);

// // Order Flow States: Matches required lifecycle & terminal states in schema
$allowedStatuses = [
    'pending_payment',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
    'failed',
];

// // State Machine Rules: Explicitly define valid next statuses from each current state
// // Rejects invalid jumps (e.g., completed -> pending_payment or cancelled -> processing)
$allowedTransitions = [
    'pending_payment' => ['pending_payment', 'confirmed', 'cancelled', 'failed'],
    'confirmed'       => ['confirmed', 'processing', 'cancelled'],
    'processing'      => ['processing', 'completed', 'cancelled'],
    'completed'       => ['completed'],
    'cancelled'       => ['cancelled'],
    'failed'          => ['failed'],
];

$errors = [];
$successMessage = '';

// ============================================================================
// // POST Handler: Validate CSRF & Enforce Valid Order Status Transitions
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // // Security: Verify CSRF token before modifying any order
    if (!verify_admin_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $newStatus = trim($_POST['order_status'] ?? '');

        if ($orderId <= 0) {
            $errors[] = 'Invalid order ID.';
        } elseif (!in_array($newStatus, $allowedStatuses, true)) {
            $errors[] = 'Invalid order status value.';
        } else {
            // // Query: Fetch current order state before validating transition
            $findStmt = $pdo->prepare('
                SELECT order_id, order_number, order_status
                FROM orders
                WHERE order_id = :order_id
                LIMIT 1
            ');
            $findStmt->execute(['order_id' => $orderId]);
            $order = $findStmt->fetch();

            if (!$order) {
                $errors[] = 'Order not found.';
            } else {
                $oldStatus = (string) $order['order_status'];
                $validNextStatuses = $allowedTransitions[$oldStatus] ?? [];

                // // Business Rule: Reject invalid order status transitions on the server
                if (!in_array($newStatus, $validNextStatuses, true)) {
                    $errors[] = 'Invalid status transition from "' . $oldStatus . '" to "' . $newStatus . '".';
                } elseif ($oldStatus !== $newStatus) {
                    // // Update: Persist valid order status change
                    $updStmt = $pdo->prepare('
                        UPDATE orders
                        SET order_status = :order_status
                        WHERE order_id = :order_id
                    ');
                    $updStmt->execute([
                        'order_status' => $newStatus,
                        'order_id'     => $orderId,
                    ]);

                    // // Audit: Record order_status_changed entry in audit_logs
                    $auditStmt = $pdo->prepare('
                        INSERT INTO audit_logs
                            (admin_user_id, action_type, entity_type, entity_id, old_value, new_value, ip_address)
                        VALUES
                            (:admin_user_id, :action_type, :entity_type, :entity_id, :old_value, :new_value, :ip_address)
                    ');
                    $auditStmt->execute([
                        'admin_user_id' => (int) $admin['user_id'],
                        'action_type'   => 'order_status_changed',
                        'entity_type'   => 'order',
                        'entity_id'     => $orderId,
                        'old_value'     => $oldStatus,
                        'new_value'     => $newStatus,
                        'ip_address'    => $_SERVER['REMOTE_ADDR'] ?? null,
                    ]);

                    $successMessage = 'Order #' . $order['order_number'] . ' updated from "' . $oldStatus . '" to "' . $newStatus . '".';
                } else {
                    $successMessage = 'Order #' . $order['order_number'] . ' is already "' . $newStatus . '".';
                }
            }
        }
    }
}

// ============================================================================
// // Query: Load Filtered Orders, Line Items (order_items), and Transactions
// ============================================================================
$statusFilter = trim($_GET['status'] ?? '');
$whereSql = '';
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $whereSql = 'WHERE o.order_status = :status';
    $params['status'] = $statusFilter;
}

$ordersStmt = $pdo->prepare("
    SELECT o.order_id, o.order_number, o.delivery_name, o.delivery_contact,
           o.delivery_address, o.subtotal, o.delivery_fee, o.total_amount,
           o.order_status, o.created_at, u.full_name AS customer_name, u.email AS customer_email
    FROM orders o
    INNER JOIN users u ON u.user_id = o.user_id
    $whereSql
    ORDER BY o.created_at DESC, o.order_id DESC
");
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll();

// // Group order_items and transactions by order_id for clear inspection
$itemsByOrder = [];
$txByOrder = [];

if (!empty($orders)) {
    $orderIds = array_map(static fn($o) => (int) $o['order_id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemsStmt = $pdo->prepare("
        SELECT order_item_id, order_id, product_id, product_name_snapshot,
               unit_price, quantity, line_total
        FROM order_items
        WHERE order_id IN ($placeholders)
        ORDER BY order_item_id ASC
    ");
    $itemsStmt->execute($orderIds);
    foreach ($itemsStmt->fetchAll() as $row) {
        $itemsByOrder[(int) $row['order_id']][] = $row;
    }

    $txStmt = $pdo->prepare("
        SELECT transaction_id, order_id, transaction_reference,
               payment_method, amount, payment_status, transaction_date
        FROM transactions
        WHERE order_id IN ($placeholders)
        ORDER BY transaction_id DESC
    ");
    $txStmt->execute($orderIds);
    foreach ($txStmt->fetchAll() as $txRow) {
        $txByOrder[(int) $txRow['order_id']][] = $txRow;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Orders &amp; Transactions — BorneoKraf Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <!-- // Top Banner -->
  <div class="announcement" role="region" aria-label="Announcement">
    <p class="announcement-content">
      <span class="announcement-symbol" aria-hidden="true">&#10022;</span>
      BORNEOKRAF ADMIN WORKSPACE &middot; ORDER FULFILLMENT &amp; TRANSACTIONS
      <span class="announcement-symbol" aria-hidden="true">&#10022;</span>
    </p>
  </div>

  <!-- // Header & Navigation -->
  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="admin_dashboard.php">
        <span class="brand-mark" aria-hidden="true">B<span>&middot;</span></span>
        <span class="brand-name">Borneo<span>Kraf</span></span>
      </a>

      <nav class="primary-nav" aria-label="Admin navigation">
        <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
        <a class="nav-link" href="admin_products.php">Products &amp; Stock</a>
        <a class="nav-link active" href="admin_orders.php">Orders</a>
        <a class="nav-link" href="admin_users.php">Members</a>
        <a class="nav-link" href="logout.php">Log Out</a>
      </nav>

      <div class="header-actions">
        <span class="header-note">ADMIN <span>&bull; <?= e_admin($admin['full_name']) ?></span></span>
      </div>
    </div>
  </header>

  <main class="section-wrap admin-main">
    <!-- // Page Heading & Quick Pills -->
    <div class="admin-header-bar">
      <div class="admin-title-group">
        <p class="eyebrow eyebrow-dark"><span class="eyebrow-line"></span>ADMINISTRATION &amp; FULFILLMENT</p>
        <h1>Customer <em>Orders</em></h1>
        <p class="admin-subtitle">Inspect order items, payment transactions, and advance valid order statuses.</p>
      </div>

      <nav class="admin-nav-pills" aria-label="Quick admin navigation">
        <a class="admin-nav-link" href="admin_dashboard.php">Dashboard</a>
        <a class="admin-nav-link" href="admin_products.php">Products &amp; Stock</a>
        <a class="admin-nav-link is-active" href="admin_orders.php">Orders</a>
        <a class="admin-nav-link" href="admin_users.php">Members</a>
      </nav>
    </div>

    <!-- // Feedback Banners -->
    <?php if (!empty($errors)): ?>
      <div class="admin-panel" style="border-left: 4px solid #a65d3e; margin-bottom: 18px;">
        <strong>Please fix the following:</strong>
        <ul style="margin: 8px 0 0 18px;">
          <?php foreach ($errors as $err): ?>
            <li><?= e_admin($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($successMessage !== ''): ?>
      <div class="admin-panel" style="border-left: 4px solid #344638; margin-bottom: 18px;">
        <?= e_admin($successMessage) ?>
      </div>
    <?php endif; ?>

    <!-- // Orders Filter & Table -->
    <section class="admin-panel" aria-label="Orders list">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
        <h2 style="margin:0;">Orders (<?= count($orders) ?>)</h2>
        <form method="GET" action="admin_orders.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
          <select name="status" style="height:36px; padding:0 10px;">
            <option value="">All Statuses</option>
            <?php foreach ($allowedStatuses as $st): ?>
              <option value="<?= e_admin($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                <?= e_admin($st) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="button button-dark">Filter</button>
          <a href="admin_orders.php" class="button button-light">Reset</a>
        </form>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer &amp; Delivery</th>
              <th>Items &amp; Totals (RM)</th>
              <th>Transactions</th>
              <th>Current Status</th>
              <th>Update Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($orders)): ?>
              <tr><td colspan="6">No orders found.</td></tr>
            <?php else: ?>
              <?php foreach ($orders as $ord): ?>
                <?php
                  $oid = (int) $ord['order_id'];
                  $currentSt = (string) $ord['order_status'];
                  $nextOptions = $allowedTransitions[$currentSt] ?? [$currentSt];
                  $ordItems = $itemsByOrder[$oid] ?? [];
                  $ordTxs = $txByOrder[$oid] ?? [];
                ?>
                <tr>
                  <td>
                    <strong><?= e_admin($ord['order_number']) ?></strong><br>
                    <small><?= e_admin($ord['created_at']) ?></small>
                  </td>
                  <td>
                    <strong><?= e_admin($ord['customer_name']) ?></strong> (<?= e_admin($ord['customer_email']) ?>)<br>
                    <small>Ship to: <?= e_admin($ord['delivery_name']) ?> &middot; <?= e_admin($ord['delivery_contact']) ?></small><br>
                    <small><?= e_admin($ord['delivery_address']) ?></small>
                  </td>
                  <td>
                    <?php if (!empty($ordItems)): ?>
                      <ul style="margin:0 0 6px 16px; padding:0;">
                        <?php foreach ($ordItems as $item): ?>
                          <li>
                            <?= e_admin($item['product_name_snapshot']) ?> &times; <?= (int) $item['quantity'] ?>
                            (RM <?= e_admin(number_format((float) $item['line_total'], 2, '.', '')) ?>)
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php else: ?>
                      <small>No line items recorded.</small><br>
                    <?php endif; ?>
                    <small>
                      Subtotal: RM <?= e_admin(number_format((float) $ord['subtotal'], 2, '.', '')) ?> |
                      Fee: RM <?= e_admin(number_format((float) $ord['delivery_fee'], 2, '.', '')) ?><br>
                      <strong>Total: RM <?= e_admin(number_format((float) $ord['total_amount'], 2, '.', '')) ?></strong>
                    </small>
                  </td>
                  <td>
                    <?php if (!empty($ordTxs)): ?>
                      <?php foreach ($ordTxs as $tx): ?>
                        <div style="margin-bottom:4px;">
                          <small>
                            <strong><?= e_admin($tx['transaction_reference']) ?></strong><br>
                            <?= e_admin($tx['payment_method']) ?> &middot; <?= e_admin($tx['payment_status']) ?>
                            (RM <?= e_admin(number_format((float) $tx['amount'], 2, '.', '')) ?>)
                          </small>
                        </div>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <small>No transaction yet</small>
                    <?php endif; ?>
                  </td>
                  <td><?= e_admin($currentSt) ?></td>
                  <td>
                    <!-- // Status Form: Only offers valid next transitions for this order -->
                    <form method="POST" action="admin_orders.php" style="display:flex; gap:6px; align-items:center;">
                      <input type="hidden" name="csrf_token" value="<?= e_admin($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="order_id" value="<?= $oid ?>">
                      <select name="order_status" style="height:34px; padding:0 6px;">
                        <?php foreach ($nextOptions as $nextSt): ?>
                          <option value="<?= e_admin($nextSt) ?>" <?= $currentSt === $nextSt ? 'selected' : '' ?>>
                            <?= e_admin($nextSt) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="button button-dark" style="padding:6px 12px; font-size:12px;">Update</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <!-- // Footer -->
  <footer class="site-footer">
    <a class="brand footer-brand" href="admin_dashboard.php">
      <span class="brand-mark" aria-hidden="true">B</span></span>
      <span class="brand-name">Borneo<span>Kraf</span></span>
    </a>
    <p>Handcrafted heritage from Borneo, curated for everyday living.</p>
    <span>BorneoKraf Admin Orders</span>
  </footer>
</body>
</html>