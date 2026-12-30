<?php
$title = "Product Details";
$crumb = true;
include "includes/header.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;

if ($id > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT p.*, c.category_name
         FROM products p
         JOIN categories c ON p.category_id = c.id
         WHERE p.id = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

if (!$product): ?>
  <section class="wrap">
    <div class="card empty">
      <h2>Product not found</h2>
      <p>The product you are looking for does not exist or may have been removed.</p>
      <a class="btn" href="shop.php">Back to Shop</a>
    </div>
  </section>
<?php
    include "includes/footer.php";
    exit;
endif;

$stock = (int)$product['quantity'];
$final_price = selling_price($product);

// Fetch up to 4 related products
$rel_stmt = mysqli_prepare(
    $conn,
    "SELECT p.*, c.category_name
     FROM products p
     JOIN categories c ON p.category_id = c.id
     WHERE p.id != ?
     ORDER BY p.id ASC
     LIMIT 4"
);
mysqli_stmt_bind_param($rel_stmt, "i", $id);
mysqli_stmt_execute($rel_stmt);
$related_result = mysqli_stmt_get_result($rel_stmt);
?>
<section class="wrap two">
  <div>
    <img id="main-img" class="big" src="<?= e(product_img($product['image'])) ?>" alt="<?= e($product['product_name']) ?>">
    <div class="thumbs">
      <img src="<?= e(product_img($product['image'])) ?>" alt="<?= e($product['product_name']) ?> view 1">
      <img src="assets/images/banners/hero.svg" alt="<?= e($product['product_name']) ?> view 2">
      <img src="assets/images/banners/about.svg" alt="<?= e($product['product_name']) ?> view 3">
    </div>
  </div>
  <div>
    <small><?= e($product['category_name']) ?></small>
    <h2><?= e($product['product_name']) ?></h2>
    <p class="price">
      <?= rs($final_price) ?>
      <?php if (has_discount($product)): ?>
        <del><?= rs($product['price']) ?></del>
        <em><?= discount_percent($product) ?>% off</em>
      <?php endif; ?>
    </p>
    <p><?= nl2br(e($product['description'] ?: 'A gentle everyday cosmetic essential.')) ?></p>
    <p>Available: <strong><?= $stock ?></strong> in stock</p>

    <?php if ($stock > 0): ?>
      <form action="cart.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
        <label>Quantity
          <input type="number" name="quantity" value="1" min="1" max="<?= $stock ?>" required>
        </label>
        <button type="submit" class="btn" name="add_to_cart">Add to Cart</button>
      </form>
    <?php else: ?>
      <p><span class="badge">Out of Stock</span></p>
    <?php endif; ?>

    <h3>Product information</h3>
    <ul>
      <li>Category: <?= e($product['category_name']) ?></li>
      <li>Suitable for daily use</li>
      <li>Patch test before first use</li>
      <li>Store in a cool, dry place</li>
    </ul>
  </div>
</section>

<section class="wrap">
  <h2>Related products</h2>
  <div class="grid">
    <?php while ($rel = mysqli_fetch_assoc($related_result)): ?>
      <?php render_product_card($rel); ?>
    <?php endwhile; ?>
  </div>
</section>
<?php
mysqli_stmt_close($rel_stmt);
include "includes/footer.php";
?>
