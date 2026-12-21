<?php
// member_guard.php - only logged-in, active CUSTOMER accounts may use checkout pages.
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/admin/db.php';
require_once __DIR__ . '/checkout_lib.php';

function require_member(PDO $pdo, string $returnTo = 'checkout.php'): array {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php?redirect=' . urlencode($returnTo));   // public user -> login
        exit;
    }
    $st = $pdo->prepare('SELECT user_id, role_id, full_name, email, contact_number, delivery_address, account_status
                         FROM users WHERE user_id = ? LIMIT 1');
    $st->execute([(int) $_SESSION['user_id']]);
    $user = $st->fetch();

    if (!$user || $user['account_status'] !== 'active') {
        session_unset();
        header('Location: login.php');
        exit;
    }
    if ((int) $user['role_id'] !== 1) {   // admin/staff cannot place orders (server-side check)
        http_response_code(403);
        exit('Only customer accounts can use checkout. <a href="index.html">Back to store</a>');
    }
    return $user;
}
