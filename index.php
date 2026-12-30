<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Simple newsletter form handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter_email'])) {
    $news_email = trim($_POST['newsletter_email']);
    if (verify_csrf() && filter_var($news_email, FILTER_VALIDATE_EMAIL)) {
        set_flash('success', 'Thank you for subscribing to Misarenlo offers!');
    } else {
        set_flash('error', 'Please enter a valid email address.');
    }
    header('Location: index.php');
    exit;
}

$title = "Home";
$crumb = false;
include "includes/header.php";

// Load categories along with one product image from each category
$cat_sql = "SELECT c.id, c.category_name,
                   (SELECT p.image FROM products p WHERE p.category_id = c.id ORDER BY p.id ASC LIMIT 1) AS cat_image
            FROM categories c
            ORDER BY c.id ASC
            LIMIT 4";
$cat_result = mysqli_query($conn, $cat_sql);

// Featured products (first 4 products)
$featured_sql = "SELECT p.*, c.category_name
                 FROM products p
                 JOIN categories c ON p.category_id = c.id
                 ORDER BY p.id ASC
                 LIMIT 4";
$featured_result = mysqli_query($conn, $featured_sql);

// New arrivals (latest 4 products)
$new_sql = "SELECT p.*, c.category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT 4";
$new_result = mysqli_query($conn, $new_sql);
?>
<section class="hero wrap">
  <div>
    <h1>Discover Your Natural Glow</h1>
    <p>Gentle skincare, makeup and hair care for everyday routines, priced for students and delivered to your door.</p>
    <a class="btn" href="shop.php">Shop Now</a>
  </div>
  <img src="assets/images/banners/hero.svg" alt="GlowUp cosmetic bottles">
</section>

<section class="wrap" id="categories">
  <h2>Shop by category</h2>
  <div class="grid">
    <?php while ($cat = mysqli_fetch_assoc($cat_result)): ?>
      <a class="cat" href="shop.php">
        <img src="<?= e(product_img($cat['cat_image'] ?? 'default.svg')) ?>" alt="<?= e($cat['category_name']) ?>">
        <?= e($cat['category_name']) ?>
      </a>
    <?php endwhile; ?>
  </div>
</section>

<section class="wrap">
  <h2>Featured products</h2>
  <div class="grid">
    <?php while ($p = mysqli_fetch_assoc($featured_result)): ?>
      <?php render_product_card($p); ?>
    <?php endwhile; ?>
  </div>
</section>

<section class="wrap">
  <h2>New arrivals</h2>
  <div class="grid">
    <?php while ($p = mysqli_fetch_assoc($new_result)): ?>
      <?php render_product_card($p); ?>
    <?php endwhile; ?>
  </div>
</section>

<section class="wrap">
  <h2>Why choose us</h2>
  <div class="grid">
    <div class="card"><i class="fa-solid fa-leaf"></i><h3>Quality products</h3><p>Carefully selected for daily use.</p></div>
    <div class="card"><i class="fa-solid fa-tag"></i><h3>Affordable prices</h3><p>Good care that fits your budget.</p></div>
    <div class="card"><i class="fa-solid fa-truck"></i><h3>Fast delivery</h3><p>Quick dispatch across Nepal.</p></div>
  </div>
</section>

<?php include "includes/footer.php"; ?>
