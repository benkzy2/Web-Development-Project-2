<?php
// ============================================================================
// admin_users.php - BorneoKraf Admin Member Directory & Account Status Control
// ============================================================================

// // Guard: Require active Admin session, load $pdo, and initialize CSRF token
require_once __DIR__ . '/admin_guard.php';
$admin = require_admin($pdo);

$errors = [];
$successMessage = '';

// // Allowed Statuses: Matches account_status values in users table
$allowedStatuses = ['active', 'suspended'];

// ============================================================================
// // POST Handler: Validate CSRF & Update User Account Status with Audit Log
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // // Security: Verify CSRF token before modifying any account status
    if (!verify_admin_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $targetUserId = (int) ($_POST['target_user_id'] ?? 0);
        $newStatus = trim($_POST['account_status'] ?? '');

        if ($targetUserId <= 0) {
            $errors[] = 'Invalid user ID.';
        } elseif (!in_array($newStatus, $allowedStatuses, true)) {
            $errors[] = 'Invalid account status selected.';
        } elseif ($targetUserId === (int) $admin['user_id'] && $newStatus !== 'active') {
            // // Business Rule: Prevent self-lockout of the currently signed-in admin
            $errors[] = 'You cannot suspend your own currently active admin account.';
        } else {
            // // Query: Fetch target user before updating status
            $findStmt = $pdo->prepare('
                SELECT user_id, full_name, email, account_status
                FROM users
                WHERE user_id = :user_id
                LIMIT 1
            ');
            $findStmt->execute(['user_id' => $targetUserId]);
            $targetUser = $findStmt->fetch();

            if (!$targetUser) {
                $errors[] = 'User account not found.';
            } else {
                $oldStatus = (string) $targetUser['account_status'];
                if ($oldStatus !== $newStatus) {
                    // // Update: Persist new account_status
                    $updStmt = $pdo->prepare('
                        UPDATE users
                        SET account_status = :account_status
                        WHERE user_id = :user_id
                    ');
                    $updStmt->execute([
                        'account_status' => $newStatus,
                        'user_id'        => $targetUserId,
                    ]);

                    // // Audit: Log account status change in audit_logs
                    $auditStmt = $pdo->prepare('
                        INSERT INTO audit_logs
                            (admin_user_id, action_type, entity_type, entity_id, old_value, new_value, ip_address)
                        VALUES
                            (:admin_user_id, :action_type, :entity_type, :entity_id, :old_value, :new_value, :ip_address)
                    ');
                    $auditStmt->execute([
                        'admin_user_id' => (int) $admin['user_id'],
                        'action_type'   => 'user_status_changed',
                        'entity_type'   => 'user',
                        'entity_id'     => $targetUserId,
                        'old_value'     => $oldStatus,
                        'new_value'     => $newStatus,
                        'ip_address'    => $_SERVER['REMOTE_ADDR'] ?? null,
                    ]);

                    $successMessage = 'Updated ' . $targetUser['full_name'] . ' (' . $targetUser['email'] . ') status to "' . $newStatus . '".';
                } else {
                    $successMessage = $targetUser['full_name'] . ' is already "' . $newStatus . '".';
                }
            }
        }
    }
}

// ============================================================================
// // Query: Load Roles & Filtered User Accounts
// ============================================================================
$roles = $pdo->query('
    SELECT role_id, role_name
    FROM roles
    ORDER BY role_id ASC
')->fetchAll();

$roleFilter = isset($_GET['role_id']) && $_GET['role_id'] !== '' ? (int) $_GET['role_id'] : 0;
$statusFilter = trim($_GET['status'] ?? '');
$searchTerm = trim($_GET['q'] ?? '');

$whereClauses = [];
$params = [];

if ($roleFilter > 0) {
    $whereClauses[] = 'u.role_id = :role_id';
    $params['role_id'] = $roleFilter;
}
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $whereClauses[] = 'u.account_status = :account_status';
    $params['account_status'] = $statusFilter;
}
if ($searchTerm !== '') {
    $whereClauses[] = '(u.full_name LIKE :q OR u.email LIKE :q OR u.contact_number LIKE :q)';
    $params['q'] = '%' . $searchTerm . '%';
}

$whereSql = $whereClauses ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$usersStmt = $pdo->prepare("
    SELECT u.user_id, u.role_id, u.full_name, u.email, u.contact_number,
           u.delivery_address, u.account_status, u.created_at, r.role_name
    FROM users u
    INNER JOIN roles r ON r.role_id = u.role_id
    $whereSql
    ORDER BY u.user_id ASC
");
$usersStmt->execute($params);
$members = $usersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Members &amp; Users — BorneoKraf Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <!-- // Top Banner -->
  <div class="announcement" role="region" aria-label="Announcement">
    <p class="announcement-content">
      <span class="announcement-symbol" aria-hidden="true">&#10022;</span>
      BORNEOKRAF ADMIN WORKSPACE &middot; MEMBER DIRECTORY &amp; ACCOUNT STATUS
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
        <a class="nav-link" href="admin_orders.php">Orders</a>
        <a class="nav-link active" href="admin_users.php">Members</a>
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
        <p class="eyebrow eyebrow-dark"><span class="eyebrow-line"></span>ADMINISTRATION &amp; ACCOUNTS</p>
        <h1>Registered <em>Members</em></h1>
        <p class="admin-subtitle">View, search, filter, and manage member account status.</p>
      </div>

      <nav class="admin-nav-pills" aria-label="Quick admin navigation">
        <a class="admin-nav-link" href="admin_dashboard.php">Dashboard</a>
        <a class="admin-nav-link" href="admin_products.php">Products &amp; Stock</a>
        <a class="admin-nav-link" href="admin_orders.php">Orders</a>
        <a class="admin-nav-link is-active" href="admin_users.php">Members</a>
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

    <!-- // Filter Form & Member Directory Table -->
    <section class="admin-panel" aria-label="Member accounts">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
        <h2 style="margin:0;">Accounts (<?= count($members) ?>)</h2>
        <form method="GET" action="admin_users.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
          <input type="search" name="q" value="<?= e_admin($searchTerm) ?>" placeholder="Search name, email, phone..." style="height:36px; padding:0 10px;">
          <select name="role_id" style="height:36px; padding:0 10px;">
            <option value="">All Roles</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= (int) $r['role_id'] ?>" <?= $roleFilter === (int) $r['role_id'] ? 'selected' : '' ?>>
                <?= e_admin($r['role_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <select name="status" style="height:36px; padding:0 10px;">
            <option value="">All Statuses</option>
            <?php foreach ($allowedStatuses as $st): ?>
              <option value="<?= e_admin($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                <?= e_admin($st) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="button button-dark">Filter</button>
          <a href="admin_users.php" class="button button-light">Reset</a>
        </form>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Member</th>
              <th>Role</th>
              <th>Contact &amp; Delivery Address</th>
              <th>Status</th>
              <th>Joined</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($members)): ?>
              <tr><td colspan="7">No matching member accounts found.</td></tr>
            <?php else: ?>
              <?php foreach ($members as $m): ?>
                <?php $mid = (int) $m['user_id']; ?>
                <tr>
                  <td><?= $mid ?></td>
                  <td>
                    <strong><?= e_admin($m['full_name']) ?></strong><br>
                    <small><?= e_admin($m['email']) ?></small>
                  </td>
                  <td><?= e_admin($m['role_name']) ?></td>
                  <td>
                    <?= e_admin($m['contact_number']) ?><br>
                    <small><?= e_admin($m['delivery_address']) ?></small>
                  </td>
                  <td><?= e_admin($m['account_status']) ?></td>
                  <td><?= e_admin($m['created_at']) ?></td>
                  <td>
                    <!-- // Status Update Form -->
                    <form method="POST" action="admin_users.php" style="display:flex; gap:6px; align-items:center;">
                      <input type="hidden" name="csrf_token" value="<?= e_admin($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="target_user_id" value="<?= $mid ?>">
                      <select name="account_status" style="height:34px; padding:0 6px;">
                        <?php foreach ($allowedStatuses as $st): ?>
                          <option value="<?= e_admin($st) ?>" <?= $m['account_status'] === $st ? 'selected' : '' ?>>
                            <?= e_admin($st) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="button button-dark" style="padding:6px 12px; font-size:12px;">Save</button>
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
    <span>BorneoKraf Admin Members</span>
  </footer>
</body>
</html>