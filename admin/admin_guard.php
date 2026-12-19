<?php
// ============================================================================
// admin_guard.php - Session Check, Admin Role Guard, CSRF & Escaping Helper
// ============================================================================

// // Session: Start session if not already active and load database connection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// // Request Helper: Detect AJAX / JSON requests for clean JSON error responses
function admin_is_json_request(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    return str_contains($accept, 'application/json')
        || strtolower($xhr) === 'xmlhttprequest'
        || str_contains(strtolower($contentType), 'application/json');
}

// // Rejection Helper: Return JSON or redirect/403 when unauthenticated/unauthorized
function admin_reject(int $statusCode, string $message): never
{
    if (admin_is_json_request()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $message]);
        exit;
    }

    if ($statusCode === 401) {
        header('Location: login.php');
        exit;
    }

    http_response_code(403);
    exit('Access denied: Administrator privileges are required.');
}

// // Guard: Verify active session, active account_status, and Admin role
function require_admin(PDO $pdo): array
{
    if (empty($_SESSION['user_id'])) {
        admin_reject(401, 'Authentication required.');
    }

    $stmt = $pdo->prepare('
        SELECT u.user_id, u.role_id, u.full_name, u.email, u.account_status, r.role_name
        FROM users u
        INNER JOIN roles r ON r.role_id = u.role_id
        WHERE u.user_id = :user_id
        LIMIT 1
    ');
    $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
    $admin = $stmt->fetch();

    if (!$admin || $admin['account_status'] !== 'active') {
        admin_reject(401, 'Account is inactive or not found.');
    }

    if ((int) $admin['role_id'] !== 2 && strtolower((string) $admin['role_name']) !== 'admin') {
        admin_reject(403, 'Forbidden: Admin access only.');
    }

    // // CSRF: Generate per-session token if missing
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $admin;
}

// // CSRF Helper: Timing-safe token comparison
function verify_admin_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// // Escape Helper: Prevent XSS in HTML output
function e_admin(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}