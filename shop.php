<?php
$title = "Shop";
$crumb = true;
include "includes/header.php";

// Optional simple search by product name or category name (no filters or sorting)
$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $search = '%' . $q . '%';
    $stmt = mysqli_prepare(
        $conn,
        "SELECT p.*, c.category_name
         FROM products p
         JOIN categories c ON p.category_id = c.id
         WHERE p.product_name LIKE ? OR c.category_name LIKE ?
         ORDER BY p.id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ss", $search, $search);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $sql = "SELECT p.*, c.category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            ORDER BY p.id DESC";
    $result = mysqli_query($conn, $sql);
}
?>
<section class="wrap">
  <form class="shop-search" method="get" action="shop.php">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search products..." aria-label="Search products">
    <button type="submit" class="btn">Search</button>
    <?php if ($q !== ''): ?>
      <a class="btn alt" href="shop.php">Clear</a>
    <?php endif; ?>
  </form>

  <?php if (mysqli_num_rows($result) > 0): ?>
    <div class="grid">
      <?php while ($product = mysqli_fetch_assoc($result)): ?>
        <?php render_product_card($product); ?>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="card empty">
      <p>No products found<?php if ($q !== ''): ?> for "<?= e($q) ?>"<?php endif; ?>.</p>
      <a class="btn" href="shop.php">View All Products</a>
    </div>
  <?php endif; ?>
</section>
<?php
if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}
include "includes/footer.php";
?>
