<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);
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
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product) {
    set_flash('error', 'Product not found.');
    header('Location: products.php');
    exit;
}

// Check whether this product appears in any past orders
$check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM order_items WHERE product_id = ?");
mysqli_stmt_bind_param($check_stmt, "i", $id);
mysqli_stmt_execute($check_stmt);
$order_ref_count = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt))['total'];
mysqli_stmt_close($check_stmt);

$sample_images = ['1.svg', '2.svg', '3.svg', '4.svg', '5.svg', '6.svg', '7.svg', '8.svg', 'default.svg'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid form request. Please try again.');
        header('Location: products.php');
        exit;
    }

    if ($order_ref_count > 0) {
        set_flash('error', 'Cannot delete this product because it is already part of existing order history.');
        header('Location: products.php');
        exit;
    }

    $del_stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
    mysqli_stmt_bind_param($del_stmt, "i", $id);
    if (mysqli_stmt_execute($del_stmt)) {
        mysqli_stmt_close($del_stmt);
        // Remove custom uploaded image file if it is not a built-in sample SVG
        if (!in_array($product['image'], $sample_images, true)) {
            $img_path = __DIR__ . '/../assets/images/products/' . basename($product['image']);
            if (is_file($img_path)) {
                unlink($img_path);
            }
        }
        set_flash('success', 'Product deleted successfully.');
    } else {
        mysqli_stmt_close($del_stmt);
        set_flash('error', 'Could not delete product.');
    }
    header('Location: products.php');
    exit;
}

$title = "Delete Product";
include "includes/header.php";
?>
<div class="card" style="max-width:560px">
  <img class="thumb-preview" src="<?= e(product_img($product['image'], '../')) ?>" alt="<?= e($product['product_name']) ?>">
  <h2><?= e($product['product_name']) ?></h2>
  <p>Category: <?= e($product['category_name']) ?> | Price: <?= rs(selling_price($product)) ?> | Stock: <?= (int)$product['quantity'] ?></p>

  <?php if ($order_ref_count > 0): ?>
    <div class="alert error">
      This product cannot be deleted because it appears in <strong><?= $order_ref_count ?></strong> order item record(s). Keeping it preserves customer order history.
    </div>
    <a class="btn alt" href="products.php">Back to Products</a>
  <?php else: ?>
    <p>Are you sure you want to permanently delete this product? This action cannot be undone.</p>
    <form method="post" action="delete-product.php" class="row">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
      <button type="submit" class="btn danger" name="confirm_delete">Yes, Delete Product</button>
      <a class="btn alt" href="products.php">Cancel</a>
    </form>
  <?php endif; ?>
</div>
<?php include "includes/footer.php"; ?>
