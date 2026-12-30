<?php
// Reusable form for both add-product.php and edit-product.php
// $p = null means Add mode, $p = array means Edit mode
$p = $p ?? null;
$cat_list_result = mysqli_query($conn, "SELECT id, category_name FROM categories ORDER BY category_name ASC");
$selected_cat = $p ? (int)$p['category_id'] : 0;
?>
<form class="card" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <?php if ($p): ?>
    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
  <?php endif; ?>

  <label>Product name
    <input name="product_name" value="<?= e($p['product_name'] ?? '') ?>" required>
  </label>

  <label>Category
    <select name="category_id" required>
      <option value="">-- Select category --</option>
      <?php while ($cat = mysqli_fetch_assoc($cat_list_result)): ?>
        <option value="<?= (int)$cat['id'] ?>" <?= $selected_cat === (int)$cat['id'] ? 'selected' : '' ?>>
          <?= e($cat['category_name']) ?>
        </option>
      <?php endwhile; ?>
    </select>
  </label>

  <label>Price (Rs.)
    <input type="number" step="0.01" min="1" name="price" value="<?= e($p['price'] ?? '') ?>" required>
  </label>

  <label>Discount price (Rs.) <small>(Optional — leave empty for no discount)</small>
    <input type="number" step="0.01" min="0" name="discount_price" value="<?= e(($p && $p['discount_price'] !== null) ? $p['discount_price'] : '') ?>">
  </label>

  <label>Stock quantity
    <input type="number" min="0" name="quantity" value="<?= e($p['quantity'] ?? 0) ?>" required>
  </label>

  <label>Description
    <textarea name="description" rows="4"><?= e($p['description'] ?? '') ?></textarea>
  </label>

  <label>Product image <small>(JPG, PNG, WEBP, GIF — max 2MB)</small>
    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.gif,image/*">
    <?php if ($p && !empty($p['image'])): ?>
      <img class="thumb-preview" src="<?= e(product_img($p['image'], '../')) ?>" alt="Current image">
      <br><small>Leave empty to keep the current image.</small>
    <?php endif; ?>
  </label>

  <div class="row">
    <button type="submit" class="btn" name="<?= $p ? 'update_product' : 'save_product' ?>">
      <?= $p ? 'Update Product' : 'Save Product' ?>
    </button>
    <a class="btn alt" href="products.php">Cancel</a>
  </div>
</form>
