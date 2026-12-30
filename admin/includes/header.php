<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

// Protect every admin page so guests and customers cannot enter
require_admin();

$nav_items = [
    'dashboard' => 'Dashboard',
    'products' => 'Products',
    'categories' => 'Categories',
    'users' => 'Users',
    'orders' => 'Orders',
    'settings' => 'Settings'
];
$active_page = $active_page ?? strtolower($title ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Admin') ?> | Misarenlo Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500&display=swap">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin">
<aside class="side">
  <!-- <img class="logo" src="../assets/images/logo/logo.svg" alt="GlowUp"> -->
   Misarenlo
  <button class="menu" aria-label="Open menu">☰</button>
  <nav class="links">
    <?php foreach ($nav_items as $file => $label): ?>
      <a href="<?= e($file) ?>.php" class="<?= $title === $label ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="../index.php">View store</a>
    <a href="../logout.php" class="danger">Logout</a>
  </nav>
</aside>
<main class="content">
<header class="top">
  <h1><?= e($title ?? 'Admin') ?></h1>
  <a href="settings.php"><?= e($_SESSION['user_name'] ?? 'Admin') ?></a>
</header>
<?php show_flash(); ?>
