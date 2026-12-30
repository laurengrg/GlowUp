<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
$search_query = trim($_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Misarenlo') ?> | Misarenlo</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="nav wrap">
  <a href="index.php">Misarenlo</a>
  <button class="menu" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
  <nav class="links">
    <a href="index.php">Home</a>
    <a href="shop.php">Shop</a>
    <a href="index.php#categories">Categories</a>
    <a href="about.php">About Us</a>
    <a href="contact.php">Contact</a>
  </nav>
  <form class="search" action="shop.php" method="get">
    <input type="search" name="q" value="<?= e($search_query) ?>" placeholder="Search products" aria-label="Search products">
  </form>
  <div class="icons">
    <?php if (is_logged_in()): ?>
      <?php if (is_admin()): ?>
        <a href="admin/dashboard.php" title="Admin Panel" aria-label="Admin Panel"><i class="fa-solid fa-gauge"></i></a>
      <?php endif; ?>
      <a href="profile.php" title="My Profile (<?= e($_SESSION['user_name']) ?>)" aria-label="My Profile"><i class="fa-regular fa-user"></i></a>
      <a href="logout.php" title="Logout" aria-label="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
    <?php else: ?>
      <a href="login.php" title="Login" aria-label="Login"><i class="fa-regular fa-user"></i></a>
    <?php endif; ?>
    <a href="cart.php" title="Shopping Cart" aria-label="Cart"><i class="fa-solid fa-bag-shopping"></i><b><?= cart_count() ?></b></a>
  </div>
</header>
<main>
<?php if (!empty($crumb)): ?>
<div class="title"><h1><?= e($title) ?></h1><p><a href="index.php">Home</a> / <?= e($title) ?></p></div>
<?php endif; ?>
<div class="wrap"><?php show_flash(); ?></div>
