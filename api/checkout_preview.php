<?php
// api/checkout_preview.php - JSON endpoint used by checkout.php (Fetch/AJAX).
// Receives the browser cart, prices it from the database and returns the order summary.
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../admin/db.php';
require_once __DIR__ . '/../checkout_lib.php';

header('Content-Type: application/json; charset=utf-8');

function out(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false, 'message' => 'POST only.']);
if (empty($_SESSION['user_id']) || (int) ($_SESSION['role_id'] ?? 0) !== 1) {
    out(401, ['ok' => false, 'message' => 'Please log in to continue.']);
}
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf_token'], $token)) {
    out(403, ['ok' => false, 'message' => 'Your session expired. Please refresh the page.']);
}

$body = json_decode(file_get_contents('php://input'), true);
try {
    $cart   = parse_cart(is_array($body) ? ($body['items'] ?? []) : []);
    $priced = price_cart($pdo, $cart, false);
    out(200, ['ok' => true] + $priced);
} catch (CheckoutException $e) {
    out(422, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('checkout_preview: ' . $e->getMessage());
    out(500, ['ok' => false, 'message' => 'Something went wrong. Please try again.']);
}
