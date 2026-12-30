<?php
$title = "Products";
include "includes/header.php";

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
    $result = mysqli_query(
        $conn,
        "SELECT p.*, c.category_name
         FROM products p
         JOIN categories c ON p.category_id = c.id
         ORDER BY p.id DESC"
    );
}
?>
<h2>Product management</h2>
<div class="row" style="justify-content:space-between">
  <form class="inline-search" method="get" action="products.php">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search product" aria-label="Search product">
    <button type="submit" class="btn alt">Search</button>
    <?php if ($q !== ''): ?>
      <a href="products.php">Clear</a>
    <?php endif; ?>
  </form>
  <a class="btn" href="add-product.php">Add New Product</a>
</div>

<div class="scroll">
  <table>
    <tr>
      <th>ID</th>
      <th>Image</th>
      <th>Name</th>
      <th>Category</th>
      <th>Price</th>
      <th>Stock</th>
      <th>Status</th>
      <th>Actions</th>
    </tr>
    <?php if (mysqli_num_rows($result) === 0): ?>
      <tr><td colspan="8">No products found.</td></tr>
    <?php else: ?>
      <?php while ($p = mysqli_fetch_assoc($result)):
        $stock = (int)$p['quantity'];
        if ($stock <= 0) {
            $status_label = 'Out of Stock';
            $status_class = 'out';
        } elseif ($stock <= 5) {
            $status_label = 'Low Stock';
            $status_class = 'low';
        } else {
            $status_label = 'In Stock';
            $status_class = '';
        }
      ?>
        <tr>
          <td><?= (int)$p['id'] ?></td>
          <td><img src="<?= e(product_img($p['image'], '../')) ?>" alt="<?= e($p['product_name']) ?>"></td>
          <td><?= e($p['product_name']) ?></td>
          <td><?= e($p['category_name']) ?></td>
          <td>
            <?= rs(selling_price($p)) ?>
            <?php if (has_discount($p)): ?>
              <br><small><del><?= rs($p['price']) ?></del></small>
            <?php endif; ?>
          </td>
          <td><?= $stock ?></td>
          <td><span class="badge <?= $status_class ?>"><?= $status_label ?></span></td>
          <td>
            <div class="actions">
              <a href="../product-details.php?id=<?= (int)$p['id'] ?>" target="_blank">View</a>
              <a href="edit-product.php?id=<?= (int)$p['id'] ?>">Edit</a>
              <a class="danger" href="delete-product.php?id=<?= (int)$p['id'] ?>">Delete</a>
            </div>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php endif; ?>
  </table>
</div>
<?php
if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}
include "includes/footer.php";
?>
