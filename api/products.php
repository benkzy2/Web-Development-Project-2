<?php
// api/products.php - STAND-IN product feed so the storefront cart uses real database product IDs.
// Only use this if Khairunnisa/Wayu have not pushed their own api/products.php.
require_once __DIR__ . '/../admin/db.php';
header('Content-Type: application/json; charset=utf-8');

$rows = $pdo->query("
    SELECT p.product_id AS id, p.product_name AS name, c.category_name AS category,
           p.price, p.stock, p.availability, p.description, p.image_path
    FROM products p
    JOIN categories c ON c.category_id = p.category_id
    ORDER BY p.product_id
")->fetchAll();

foreach ($rows as &$r) {
    $r['id']    = (int) $r['id'];
    $r['price'] = (float) $r['price'];
    $r['stock'] = (int) $r['stock'];
    $r['image'] = $r['image_path'] ? './' . ltrim($r['image_path'], '/') : '';
    unset($r['image_path']);
}
echo json_encode(['products' => $rows]);
