<?php
// checkout_layout.php - shared page header/footer for checkout, receipt and order history.
function page_head(string $title): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> — BorneoKraf</title>
  <link rel="stylesheet" href="css/checkout.css">
</head>
<body>
<header class="ck-header">
  <a class="ck-brand" href="index.html">Borneo<span>Kraf</span></a>
  <nav>
    <a href="index.html">Shop</a>
    <a href="order_history.php">My orders</a>
    <a href="profile.php">Profile</a>
    <a href="logout.php">Log out</a>
  </nav>
</header>
<main class="ck-main">
<?php }

function page_foot(): void { ?>
</main>
<footer class="ck-footer">Demo store &middot; no real payment is taken &middot; &copy; BorneoKraf</footer>
</body>
</html>
<?php }
