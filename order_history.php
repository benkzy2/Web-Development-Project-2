<?php
// order_history.php - the member's own orders: status filter, pagination, link to each receipt.
require_once __DIR__ . '/member_guard.php';
require_once __DIR__ . '/checkout_layout.php';

$user = require_member($pdo, 'order_history.php');

$statuses = ['pending_payment', 'confirmed', 'processing', 'completed', 'cancelled', 'failed'];
$filter   = $_GET['status'] ?? '';
if (!in_array($filter, $statuses, true)) $filter = '';

$perPage = 8;
$page    = max(1, (int) ($_GET['page'] ?? 1));

$where  = 'WHERE o.user_id = ?';
$params = [$user['user_id']];
if ($filter !== '') { $where .= ' AND o.order_status = ?'; $params[] = $filter; }

$st = $pdo->prepare("SELECT COUNT(*) FROM orders o $where");
$st->execute($params);
$totalRows = (int) $st->fetchColumn();
$pages  = max(1, (int) ceil($totalRows / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

// JOIN + aggregate (SUM/COUNT) + GROUP BY on live data
$sql = "SELECT o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at,
               COUNT(oi.order_item_id) AS product_lines, COALESCE(SUM(oi.quantity), 0) AS units
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.order_id
        $where
        GROUP BY o.order_id, o.order_number, o.total_amount, o.order_status, o.created_at
        ORDER BY o.created_at DESC, o.order_id DESC
        LIMIT " . (int) $perPage . " OFFSET " . (int) $offset;
$st = $pdo->prepare($sql);
$st->execute($params);
$orders = $st->fetchAll();

$st = $pdo->prepare('SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE user_id = ? AND order_status IN (\'confirmed\',\'processing\',\'completed\')');
$st->execute([$user['user_id']]);
$spent = (float) $st->fetchColumn();

page_head('My orders');
?>
<h1>My orders</h1>
<p class="muted">Total spent on confirmed, processing and completed orders: <strong>RM<?= number_format($spent, 2) ?></strong></p>

<form method="GET" class="card no-print" style="display:flex;gap:.6rem;align-items:end;flex-wrap:wrap">
  <div><label for="status">Filter by status</label>
    <select id="status" name="status">
      <option value="">All statuses</option>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= e($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
      <?php endforeach; ?>
    </select></div>
  <button class="btn" type="submit">Apply</button>
</form>

<section class="card" style="overflow-x:auto">
<?php if (!$orders): ?>
  <p>No orders found. <a href="index.html">Start shopping</a>.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Order</th><th>Date</th><th class="num">Items</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><?= e($o['order_number']) ?></td>
        <td><?= e(substr($o['created_at'], 0, 16)) ?></td>
        <td class="num"><?= (int) $o['units'] ?></td>
        <td class="num">RM<?= number_format((float) $o['total_amount'], 2) ?></td>
        <td><span class="badge <?= e($o['order_status']) ?>"><?= e(status_label($o['order_status'])) ?></span></td>
        <td><a href="receipt.php?order=<?= (int) $o['order_id'] ?>">View receipt</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <a class="<?= $p === $page ? 'cur' : '' ?>" href="?page=<?= $p ?><?= $filter !== '' ? '&status=' . urlencode($filter) : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</section>
<?php page_foot();
