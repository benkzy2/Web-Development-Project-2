<?php
// ============================================================================
// admin_products.php - BorneoKraf Admin Catalog, Stock, Image & Audit Manager
// ============================================================================

// // Guard: Require active Admin session, load $pdo, and initialize CSRF token
require_once __DIR__ . '/admin_guard.php';
$admin = require_admin($pdo);

$errors = [];
$successMessage = '';

// // Query: Load craft categories for form dropdowns and catalog filtering
$categories = $pdo->query('
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
')->fetchAll();

$validCategoryIds = array_map(static fn($c) => (int) $c['category_id'], $categories);

// // Audit Helper: Record admin mutations in audit_logs with IP address
function record_admin_audit(
    PDO $pdo,
    int $adminUserId,
    string $actionType,
    string $entityType,
    int $entityId,
    ?string $oldValue,
    ?string $newValue
): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $pdo->prepare('
        INSERT INTO audit_logs
            (admin_user_id, action_type, entity_type, entity_id, old_value, new_value, ip_address)
        VALUES
            (:admin_user_id, :action_type, :entity_type, :entity_id, :old_value, :new_value, :ip_address)
    ');
    $stmt->execute([
        'admin_user_id' => $adminUserId,
        'action_type'   => $actionType,
        'entity_type'   => $entityType,
        'entity_id'     => $entityId,
        'old_value'     => $oldValue,
        'new_value'     => $newValue,
        'ip_address'    => $ip,
    ]);
}

// // Image Upload Helper: Validate JPG/PNG/WebP (<= 2 MB) and rename on server
function handle_product_image_upload(string $fieldName, array &$errors, ?string $fallbackPath = null): ?string
{
    // // No file chosen -> keep existing/entered path
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $fallbackPath !== null && $fallbackPath !== '' ? $fallbackPath : null;
    }

    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Image upload failed (upload error code ' . (int) $file['error'] . ').';
        return $fallbackPath;
    }

    // // Rule: Product image max 2 MB
    $maxBytes = 2 * 1024 * 1024;
    if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
        $errors[] = 'Product image must be larger than 0 bytes and at most 2 MB.';
        return $fallbackPath;
    }

    // // Rule: Product image must be JPG, PNG, or WebP (verified by MIME + extension)
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $allowedMimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file((string) $file['tmp_name']) ?: '';

    if (!isset($allowedMimeToExt[$detectedMime])) {
        $errors[] = 'Product image must be a valid JPG, PNG, or WebP file.';
        return $fallbackPath;
    }

    $validExtsForMime = $detectedMime === 'image/jpeg'
        ? ['jpg', 'jpeg']
        : [$allowedMimeToExt[$detectedMime]];

    if (!in_array($ext, $validExtsForMime, true)) {
        $errors[] = 'Product image file extension does not match its image format.';
        return $fallbackPath;
    }

    // // Server Rename: Generate unique safe filename under uploads/products/
    $targetExt = $ext === 'jpeg' ? 'jpg' : $ext;
    $uploadDir = __DIR__ . '/uploads/products';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $errors[] = 'Unable to create product upload directory on server.';
        return $fallbackPath;
    }

    $serverFilename = 'prod_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $targetExt;
    $destination = $uploadDir . '/' . $serverFilename;

    if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
        $errors[] = 'Failed to save uploaded product image on server.';
        return $fallbackPath;
    }

    return 'uploads/products/' . $serverFilename;
}

// ============================================================================
// // POST Handler: CSRF Check + Create / Update / Delete Product Actions
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // // Security: Verify CSRF token on every state-changing admin request
    if (!verify_admin_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        // // Action 1: Create Product
        if ($action === 'create_product') {
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $productName = trim($_POST['product_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $priceRaw = trim($_POST['price'] ?? '');
            $stockRaw = trim($_POST['stock'] ?? '');
            $imagePathInput = trim($_POST['image_path'] ?? '');
            $availability = $_POST['availability'] ?? 'available';

            // // Validation: Category & Name (3-100 chars) & Description (20-1000 chars)
            if (!in_array($categoryId, $validCategoryIds, true)) {
                $errors[] = 'Please select a valid category.';
            }
            if ($productName === '' || mb_strlen($productName) < 3 || mb_strlen($productName) > 100) {
                $errors[] = 'Product name must be between 3 and 100 characters.';
            }
            if ($description === '' || mb_strlen($description) < 20 || mb_strlen($description) > 1000) {
                $errors[] = 'Description must be between 20 and 1000 characters.';
            }

            // // Validation: Price (> 0 up to 99,999.99, max 2 decimals) & Stock (0-9,999)
            if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $priceRaw) || (float) $priceRaw <= 0 || (float) $priceRaw > 99999.99) {
                $errors[] = 'Price must be above RM0.00 up to RM99,999.99 with at most 2 decimal places.';
            }
            if (!preg_match('/^\d+$/', $stockRaw) || (int) $stockRaw < 0 || (int) $stockRaw > 9999) {
                $errors[] = 'Stock must be a whole number from 0 to 9,999.';
            }
            if (!in_array($availability, ['available', 'unavailable'], true)) {
                $errors[] = 'Invalid availability status.';
            }
            if (mb_strlen($imagePathInput) > 255) {
                $errors[] = 'Image path must not exceed 255 characters.';
            }

            $finalImagePath = handle_product_image_upload(
                'product_image',
                $errors,
                $imagePathInput !== '' ? $imagePathInput : null
            );

            if (empty($errors)) {
                $priceVal = number_format(round((float) $priceRaw, 2), 2, '.', '');
                $stockVal = (int) $stockRaw;

                // // Business Rule: Zero stock cannot stay marked available
                if ($stockVal === 0) {
                    $availability = 'unavailable';
                }

                try {
                    $stmt = $pdo->prepare('
                        INSERT INTO products
                            (category_id, product_name, description, price, stock, image_path, availability)
                        VALUES
                            (:category_id, :product_name, :description, :price, :stock, :image_path, :availability)
                    ');
                    $stmt->execute([
                        'category_id'  => $categoryId,
                        'product_name' => $productName,
                        'description'  => $description,
                        'price'        => $priceVal,
                        'stock'        => $stockVal,
                        'image_path'   => $finalImagePath,
                        'availability' => $availability,
                    ]);
                    $newId = (int) $pdo->lastInsertId();

                    // // Audit: Log product creation
                    record_admin_audit(
                        $pdo,
                        (int) $admin['user_id'],
                        'product_created',
                        'product',
                        $newId,
                        null,
                        json_encode([
                            'product_name' => $productName,
                            'category_id'  => $categoryId,
                            'price'        => $priceVal,
                            'stock'        => $stockVal,
                            'availability' => $availability,
                            'image_path'   => $finalImagePath,
                        ])
                    );

                    $successMessage = 'New product added successfully.';
                } catch (PDOException $e) {
                    // // Rule: Product name must be unique within its category
                    $errors[] = 'Could not create product: product name must be unique within its category.';
                }
            }

        // // Action 2: Update Product Price, Stock, Availability, or Image
        } elseif ($action === 'update_product') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            $priceRaw = trim($_POST['price'] ?? '');
            $stockRaw = trim($_POST['stock'] ?? '');
            $availability = $_POST['availability'] ?? 'available';

            if ($productId <= 0) {
                $errors[] = 'Invalid product ID.';
            }
            if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $priceRaw) || (float) $priceRaw <= 0 || (float) $priceRaw > 99999.99) {
                $errors[] = 'Price must be above RM0.00 up to RM99,999.99 with at most 2 decimal places.';
            }
            if (!preg_match('/^\d+$/', $stockRaw) || (int) $stockRaw < 0 || (int) $stockRaw > 9999) {
                $errors[] = 'Stock must be a whole number from 0 to 9,999.';
            }
            if (!in_array($availability, ['available', 'unavailable'], true)) {
                $errors[] = 'Invalid availability status.';
            }

            if (empty($errors)) {
                $findStmt = $pdo->prepare('
                    SELECT product_id, product_name, price, stock, image_path, availability
                    FROM products
                    WHERE product_id = :product_id
                    LIMIT 1
                ');
                $findStmt->execute(['product_id' => $productId]);
                $existing = $findStmt->fetch();

                if (!$existing) {
                    $errors[] = 'Product not found.';
                } else {
                    $updatedImagePath = handle_product_image_upload(
                        'product_image',
                        $errors,
                        $existing['image_path']
                    );

                    if (empty($errors)) {
                        $newPrice = number_format(round((float) $priceRaw, 2), 2, '.', '');
                        $newStock = (int) $stockRaw;
                        if ($newStock === 0) {
                            $availability = 'unavailable';
                        }

                        $oldPrice = number_format((float) $existing['price'], 2, '.', '');
                        $oldStock = (int) $existing['stock'];
                        $oldAvail = (string) $existing['availability'];
                        $oldImage = (string) ($existing['image_path'] ?? '');
                        $newImage = (string) ($updatedImagePath ?? '');

                        $updStmt = $pdo->prepare('
                            UPDATE products
                            SET price = :price,
                                stock = :stock,
                                image_path = :image_path,
                                availability = :availability
                            WHERE product_id = :product_id
                        ');
                        $updStmt->execute([
                            'price'        => $newPrice,
                            'stock'        => $newStock,
                            'image_path'   => $updatedImagePath,
                            'availability' => $availability,
                            'product_id'   => $productId,
                        ]);

                        // // Audit: Record price, stock, and/or availability/image changes separately
                        if ($oldPrice !== $newPrice) {
                            record_admin_audit(
                                $pdo,
                                (int) $admin['user_id'],
                                'product_price_changed',
                                'product',
                                $productId,
                                $oldPrice,
                                $newPrice
                            );
                        }
                        if ($oldStock !== $newStock) {
                            record_admin_audit(
                                $pdo,
                                (int) $admin['user_id'],
                                'product_stock_changed',
                                'product',
                                $productId,
                                (string) $oldStock,
                                (string) $newStock
                            );
                        }
                        if (
                            $oldPrice === $newPrice &&
                            $oldStock === $newStock &&
                            ($oldAvail !== $availability || $oldImage !== $newImage)
                        ) {
                            record_admin_audit(
                                $pdo,
                                (int) $admin['user_id'],
                                'product_updated',
                                'product',
                                $productId,
                                json_encode(['availability' => $oldAvail, 'image_path' => $oldImage]),
                                json_encode(['availability' => $availability, 'image_path' => $newImage])
                            );
                        }

                        $successMessage = 'Updated "' . $existing['product_name'] . '".';
                    }
                }
            }

        // // Action 3: Delete Product (safe against foreign-key references)
        } elseif ($action === 'delete_product') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            if ($productId <= 0) {
                $errors[] = 'Invalid product ID for deletion.';
            } else {
                $findStmt = $pdo->prepare('
                    SELECT product_id, product_name, price, stock, availability
                    FROM products
                    WHERE product_id = :product_id
                    LIMIT 1
                ');
                $findStmt->execute(['product_id' => $productId]);
                $existing = $findStmt->fetch();

                if (!$existing) {
                    $errors[] = 'Product not found.';
                } else {
                    try {
                        $delStmt = $pdo->prepare('DELETE FROM products WHERE product_id = :product_id');
                        $delStmt->execute(['product_id' => $productId]);

                        // // Audit: Log product deletion
                        record_admin_audit(
                            $pdo,
                            (int) $admin['user_id'],
                            'product_deleted',
                            'product',
                            $productId,
                            json_encode($existing),
                            null
                        );

                        $successMessage = 'Deleted "' . $existing['product_name'] . '".';
                    } catch (PDOException $e) {
                        $errors[] = 'Cannot delete this product because it is referenced by existing orders or carts. Set its availability to Unavailable instead.';
                    }
                }
            }
        }
    }
}

// ============================================================================
// // Query: Load Filtered Products + Recent Audit Logs for Display
// ============================================================================
$filterCat = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : 0;
$searchQuery = trim($_GET['q'] ?? '');

$whereClauses = [];
$params = [];
if ($filterCat > 0) {
    $whereClauses[] = 'p.category_id = :category_id';
    $params['category_id'] = $filterCat;
}
if ($searchQuery !== '') {
    $whereClauses[] = 'p.product_name LIKE :q';
    $params['q'] = '%' . $searchQuery . '%';
}
$whereSql = $whereClauses ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$prodStmt = $pdo->prepare("
    SELECT p.product_id, p.category_id, p.product_name, p.description,
           p.price, p.stock, p.image_path, p.availability, c.category_name
    FROM products p
    INNER JOIN categories c ON c.category_id = p.category_id
    $whereSql
    ORDER BY p.product_id ASC
");
$prodStmt->execute($params);
$products = $prodStmt->fetchAll();

$auditStmt = $pdo->query('
    SELECT a.audit_id, a.action_type, a.entity_type, a.entity_id,
           a.old_value, a.new_value, a.created_at, u.full_name AS admin_name
    FROM audit_logs a
    INNER JOIN users u ON u.user_id = a.admin_user_id
    ORDER BY a.audit_id DESC
    LIMIT 15
');
$recentAudits = $auditStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Products &amp; Stock — BorneoKraf Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <!-- // Top Banner -->
  <div class="announcement" role="region" aria-label="Announcement">
    <p class="announcement-content">
      <span class="announcement-symbol" aria-hidden="true">&#10022;</span>
      BORNEOKRAF ADMIN WORKSPACE &middot; INVENTORY &amp; CATALOG CONTROL
      <span class="announcement-symbol" aria-hidden="true">&#10022;</span>
    </p>
  </div>

  <!-- // Header & Admin Navigation -->
  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="admin_dashboard.php">
        <span class="brand-mark" aria-hidden="true">B<span>&middot;</span></span>
        <span class="brand-name">Borneo<span>Kraf</span></span>
      </a>

      <nav class="primary-nav" aria-label="Admin navigation">
        <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
        <a class="nav-link active" href="admin_products.php">Products &amp; Stock</a>
        <a class="nav-link" href="admin_orders.php">Orders</a>
        <a class="nav-link" href="admin_users.php">Members</a>
        <a class="nav-link" href="logout.php">Log Out</a>
      </nav>

      <div class="header-actions">
        <span class="header-note">ADMIN <span>&bull; <?= e_admin($admin['full_name']) ?></span></span>
      </div>
    </div>
  </header>

  <main class="section-wrap admin-main">
    <!-- // Page Title & Sub-navigation -->
    <div class="admin-header-bar">
      <div class="admin-title-group">
        <p class="eyebrow eyebrow-dark"><span class="eyebrow-line"></span>ADMINISTRATION &amp; INVENTORY</p>
        <h1>Products &amp; <em>Stock</em></h1>
        <p class="admin-subtitle">Manage catalog pricing, stock counts, availability, and audit history.</p>
      </div>

      <nav class="admin-nav-pills" aria-label="Quick admin navigation">
        <a class="admin-nav-link" href="admin_dashboard.php">Dashboard</a>
        <a class="admin-nav-link is-active" href="admin_products.php">Products &amp; Stock</a>
        <a class="admin-nav-link" href="admin_orders.php">Orders</a>
        <a class="admin-nav-link" href="admin_users.php">Members</a>
      </nav>
    </div>

    <!-- // Feedback Banners (Errors & Success) -->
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

    <!-- // Create Product Form -->
    <section class="admin-panel" style="margin-bottom: 24px;" aria-label="Add new product">
      <h2>Add New Product</h2>
      <form method="POST" action="admin_products.php" enctype="multipart/form-data" class="admin-filter-panel">
        <input type="hidden" name="csrf_token" value="<?= e_admin($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="create_product">

        <label class="admin-field">
          <span>Product Name (3–100 chars)</span>
          <input type="text" name="product_name" minlength="3" maxlength="100" required placeholder="e.g. Sarawak Rattan Basket">
        </label>

        <label class="admin-field">
          <span>Category</span>
          <select name="category_id" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['category_id'] ?>"><?= e_admin($cat['category_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="admin-field">
          <span>Price (RM, &gt; 0 to 99,999.99)</span>
          <input type="number" name="price" step="0.01" min="0.01" max="99999.99" required placeholder="85.00">
        </label>

        <label class="admin-field">
          <span>Stock (0–9,999)</span>
          <input type="number" name="stock" step="1" min="0" max="9999" required value="10">
        </label>

        <label class="admin-field">
          <span>Availability</span>
          <select name="availability">
            <option value="available">available</option>
            <option value="unavailable">unavailable</option>
          </select>
        </label>

        <label class="admin-field">
          <span>Image Upload (JPG/PNG/WebP, max 2 MB)</span>
          <input type="file" name="product_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </label>

        <label class="admin-field">
          <span>Or Image Path</span>
          <input type="text" name="image_path" maxlength="255" placeholder="uploads/products/sample.jpg">
        </label>

        <label class="admin-field" style="grid-column: 1 / -1;">
          <span>Description (20–1000 chars)</span>
          <input type="text" name="description" minlength="20" maxlength="1000" required placeholder="Detailed description of the handcrafted Sarawak item (at least 20 characters)">
        </label>

        <div class="admin-actions">
          <button type="submit" class="button button-dark">Add Product</button>
        </div>
      </form>
    </section>

    <!-- // Catalog Filter Bar & Product Table -->
    <section class="admin-panel" style="margin-bottom: 24px;" aria-label="Catalog list">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
        <h2 style="margin:0;">All Products (<?= count($products) ?>)</h2>
        <form method="GET" action="admin_products.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
          <input type="search" name="q" value="<?= e_admin($searchQuery) ?>" placeholder="Search product name..." style="height:36px; padding:0 10px;">
          <select name="category_id" style="height:36px; padding:0 10px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['category_id'] ?>" <?= $filterCat === (int) $cat['category_id'] ? 'selected' : '' ?>>
                <?= e_admin($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="button button-dark">Filter</button>
          <a href="admin_products.php" class="button button-light">Reset</a>
        </form>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Product</th>
              <th>Category</th>
              <th>Price (RM)</th>
              <th>Stock</th>
              <th>Availability</th>
              <th>Image Upload</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($products)): ?>
              <tr><td colspan="8">No products match your filter.</td></tr>
            <?php else: ?>
              <?php foreach ($products as $prod): ?>
                <?php $pid = (int) $prod['product_id']; ?>
                <tr>
                  <td><?= $pid ?></td>
                  <td>
                    <strong><?= e_admin($prod['product_name']) ?></strong><br>
                    <small><?= e_admin($prod['description']) ?></small>
                  </td>
                  <td><?= e_admin($prod['category_name']) ?></td>
                  <td>
                    <!-- // Inline Update Form bound to row inputs via form="upd-form-..." -->
                    <form method="POST" action="admin_products.php" enctype="multipart/form-data" id="upd-form-<?= $pid ?>" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= e_admin($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="action" value="update_product">
                      <input type="hidden" name="product_id" value="<?= $pid ?>">
                      <input type="number" name="price" step="0.01" min="0.01" max="99999.99" value="<?= e_admin(number_format((float) $prod['price'], 2, '.', '')) ?>" style="width:90px; height:34px; padding:0 6px;">
                    </form>
                  </td>
                  <td>
                    <input type="number" name="stock" form="upd-form-<?= $pid ?>" step="1" min="0" max="9999" value="<?= (int) $prod['stock'] ?>" style="width:72px; height:34px; padding:0 6px;">
                    <?php if ((int) $prod['stock'] <= 10): ?>
                      <span class="stock-pill <?= (int) $prod['stock'] <= 3 ? 'is-critical' : '' ?>">Low</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <select name="availability" form="upd-form-<?= $pid ?>" style="height:34px; padding:0 6px;">
                      <option value="available" <?= $prod['availability'] === 'available' ? 'selected' : '' ?>>available</option>
                      <option value="unavailable" <?= $prod['availability'] === 'unavailable' ? 'selected' : '' ?>>unavailable</option>
                    </select>
                  </td>
                  <td>
                    <input type="file" name="product_image" form="upd-form-<?= $pid ?>" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="max-width:155px; font-size:12px;">
                    <?php if (!empty($prod['image_path'])): ?>
                      <br><small><?= e_admin((string) $prod['image_path']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td style="white-space:nowrap;">
                    <button type="submit" form="upd-form-<?= $pid ?>" class="button button-dark" style="padding:6px 12px; font-size:12px;">Save</button>
                    <form method="POST" action="admin_products.php" style="display:inline;" onsubmit="return confirm('Delete this product?');">
                      <input type="hidden" name="csrf_token" value="<?= e_admin($_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="action" value="delete_product">
                      <input type="hidden" name="product_id" value="<?= $pid ?>">
                      <button type="submit" class="button button-light" style="padding:6px 12px; font-size:12px;">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- // Recent Audit Logs Table -->
    <section class="admin-panel" aria-label="Recent audit logs">
      <h2>Recent Audit Logs</h2>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>Admin</th>
              <th>Action</th>
              <th>Target</th>
              <th>Old Value</th>
              <th>New Value</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentAudits)): ?>
              <tr><td colspan="6">No audit entries recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($recentAudits as $log): ?>
                <tr>
                  <td><?= e_admin($log['created_at']) ?></td>
                  <td><?= e_admin($log['admin_name']) ?></td>
                  <td><?= e_admin($log['action_type']) ?></td>
                  <td><?= e_admin($log['entity_type'] . ' #' . $log['entity_id']) ?></td>
                  <td><?= e_admin((string) ($log['old_value'] ?? '-')) ?></td>
                  <td><?= e_admin((string) ($log['new_value'] ?? '-')) ?></td>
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
    <span>BorneoKraf Admin Products</span>
  </footer>
</body>
</html>