<?php
// ============================================================================
// api/admin_analytics.php - Filtered KPIs, Chart.js Series & Low-Stock Endpoint
// ============================================================================

// // Guard: Enforce active Admin session and load $pdo
require_once __DIR__ . '/../admin_guard.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$admin = require_admin($pdo);

// // Allowed Statuses: Whitelist order_status filter values
$allowedStatuses = [
    'pending_payment',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
    'failed',
];

$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');
$categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : null;
$orderStatus = trim($_GET['order_status'] ?? '');

// // Validation: Date format (YYYY-MM-DD) and order_status whitelist
if ($startDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid start_date format. Use YYYY-MM-DD.']);
    exit;
}

if ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid end_date format. Use YYYY-MM-DD.']);
    exit;
}

if ($orderStatus !== '' && !in_array($orderStatus, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid order_status filter.']);
    exit;
}

try {
    // // Filter Builder: Active/non-cancelled/non-failed orders by default
    $orderWhere = ["o.order_status NOT IN ('cancelled', 'failed')"];
    $orderParams = [];

    if ($startDate !== '') {
        $orderWhere[] = 'DATE(o.created_at) >= :start_date';
        $orderParams['start_date'] = $startDate;
    }
    if ($endDate !== '') {
        $orderWhere[] = 'DATE(o.created_at) <= :end_date';
        $orderParams['end_date'] = $endDate;
    }
    if ($orderStatus !== '') {
        $orderWhere[] = 'o.order_status = :order_status';
        $orderParams['order_status'] = $orderStatus;
    }

    $orderWhereSql = 'WHERE ' . implode(' AND ', $orderWhere);

    // // KPI 1: Total sales, transaction count, and average order value
    $salesStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(o.total_amount), 0.00) AS total_sales,
            COUNT(o.order_id) AS total_transactions,
            COALESCE(AVG(o.total_amount), 0.00) AS average_order_value
        FROM orders o
        $orderWhereSql
    ");
    $salesStmt->execute($orderParams);
    $salesKpi = $salesStmt->fetch();

    // // KPI 2: Registered customer member count
    $membersStmt = $pdo->query("
        SELECT COUNT(u.user_id) AS total_members
        FROM users u
        INNER JOIN roles r ON r.role_id = u.role_id
        WHERE r.role_name = 'Customer'
    ");
    $totalMembers = (int) ($membersStmt->fetch()['total_members'] ?? 0);

    // // KPI 3: Product count and low-stock count (<= 10 units)
    $prodWhere = [];
    $prodParams = [];
    if ($categoryId !== null && $categoryId > 0) {
        $prodWhere[] = 'p.category_id = :category_id';
        $prodParams['category_id'] = $categoryId;
    }
    $prodWhereSql = $prodWhere ? ('WHERE ' . implode(' AND ', $prodWhere)) : '';

    $prodStatsStmt = $pdo->prepare("
        SELECT
            COUNT(p.product_id) AS total_products,
            SUM(CASE WHEN p.stock <= 10 THEN 1 ELSE 0 END) AS low_stock_count
        FROM products p
        $prodWhereSql
    ");
    $prodStatsStmt->execute($prodParams);
    $prodStats = $prodStatsStmt->fetch();

    // // Chart 1 Data: Sales over time
    $overTimeStmt = $pdo->prepare("
        SELECT
            DATE(o.created_at) AS sale_date,
            COALESCE(SUM(o.total_amount), 0.00) AS daily_sales,
            COUNT(o.order_id) AS order_count
        FROM orders o
        $orderWhereSql
        GROUP BY DATE(o.created_at)
        ORDER BY sale_date ASC
    ");
    $overTimeStmt->execute($orderParams);
    $salesOverTime = $overTimeStmt->fetchAll();

    // // Chart 2 Data: Sales by category
    $catParams = [];
    if ($startDate !== '') $catParams['start_date'] = $startDate;
    if ($endDate !== '') $catParams['end_date'] = $endDate;
    if ($orderStatus !== '') $catParams['order_status'] = $orderStatus;
    if ($categoryId !== null && $categoryId > 0) $catParams['category_id'] = $categoryId;

    $catStmt = $pdo->prepare("
        SELECT
            c.category_id,
            c.category_name,
            COALESCE(SUM(oi.line_total), 0.00) AS category_sales,
            COALESCE(SUM(oi.quantity), 0) AS units_sold
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.category_id
        LEFT JOIN order_items oi ON oi.product_id = p.product_id
        LEFT JOIN orders o ON o.order_id = oi.order_id
            AND o.order_status NOT IN ('cancelled', 'failed')
            " . ($startDate !== '' ? 'AND DATE(o.created_at) >= :start_date ' : '') . "
            " . ($endDate !== '' ? 'AND DATE(o.created_at) <= :end_date ' : '') . "
            " . ($orderStatus !== '' ? 'AND o.order_status = :order_status ' : '') . "
        " . ($categoryId !== null && $categoryId > 0 ? 'WHERE c.category_id = :category_id' : '') . "
        GROUP BY c.category_id, c.category_name
        ORDER BY category_sales DESC, c.category_name ASC
    ");
    $catStmt->execute($catParams);
    $salesByCategory = $catStmt->fetchAll();

    // // Chart 3 Data: Orders grouped by order_status
    $statusWhere = [];
    $statusParams = [];
    if ($startDate !== '') {
        $statusWhere[] = 'DATE(o.created_at) >= :start_date';
        $statusParams['start_date'] = $startDate;
    }
    if ($endDate !== '') {
        $statusWhere[] = 'DATE(o.created_at) <= :end_date';
        $statusParams['end_date'] = $endDate;
    }
    $statusWhereSql = $statusWhere ? ('WHERE ' . implode(' AND ', $statusWhere)) : '';

    $statusStmt = $pdo->prepare("
        SELECT
            o.order_status,
            COUNT(o.order_id) AS status_count
        FROM orders o
        $statusWhereSql
        GROUP BY o.order_status
        ORDER BY o.order_status ASC
    ");
    $statusStmt->execute($statusParams);
    $ordersByStatus = $statusStmt->fetchAll();

    // // Table Data: Low-stock products (stock <= 10)
    $lowStockStmt = $pdo->prepare("
        SELECT
            p.product_id,
            p.product_name,
            c.category_name,
            p.price,
            p.stock,
            p.availability
        FROM products p
        INNER JOIN categories c ON c.category_id = p.category_id
        WHERE p.stock <= 10
        " . ($categoryId !== null && $categoryId > 0 ? 'AND p.category_id = :category_id' : '') . "
        ORDER BY p.stock ASC, p.product_name ASC
        LIMIT 10
    ");
    $lowStockStmt->execute($prodParams);
    $lowStockProducts = $lowStockStmt->fetchAll();

    echo json_encode([
        'ok' => true,
        'admin_name' => $admin['full_name'],
        'kpis' => [
            'total_sales' => number_format((float) $salesKpi['total_sales'], 2, '.', ''),
            'total_transactions' => (int) $salesKpi['total_transactions'],
            'average_order_value' => number_format((float) $salesKpi['average_order_value'], 2, '.', ''),
            'total_members' => $totalMembers,
            'total_products' => (int) ($prodStats['total_products'] ?? 0),
            'low_stock_count' => (int) ($prodStats['low_stock_count'] ?? 0),
        ],
        'charts' => [
            'sales_over_time' => $salesOverTime,
            'sales_by_category' => $salesByCategory,
            'orders_by_status' => $ordersByStatus,
        ],
        'low_stock_products' => $lowStockProducts,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to load analytics data.']);
}