<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    if (!verify_csrf()) {
        $error = 'Invalid form request. Please try again.';
    } else {
        $product_name = trim($_POST['product_name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $discount_raw = trim($_POST['discount_price'] ?? '');
        $discount_price = ($discount_raw !== '' && (float)$discount_raw > 0) ? (float)$discount_raw : null;
        $quantity = (int)($_POST['quantity'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $image_name = 'default.svg';

        // Basic validation
        if ($product_name === '' || $category_id <= 0 || $price <= 0 || $quantity < 0) {
            $error = 'Please enter a valid product name, category, price, and stock quantity.';
        } elseif ($discount_price !== null && $discount_price >= $price) {
            $error = 'Discount price must be less than the regular price.';
        } else {
            // Confirm selected category exists
            $c_stmt = mysqli_prepare($conn, "SELECT id FROM categories WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($c_stmt, "i", $category_id);
            mysqli_stmt_execute($c_stmt);
            mysqli_stmt_store_result($c_stmt);
            $cat_exists = mysqli_stmt_num_rows($c_stmt) > 0;
            mysqli_stmt_close($c_stmt);

            if (!$cat_exists) {
                $error = 'Selected category does not exist.';
            }
        }

        // Handle optional image upload
        if ($error === '' && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload failed. Please try again.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = 'Image size must be 2MB or smaller.';
            } elseif (!in_array($ext, $allowed_ext, true)) {
                $error = 'Only JPG, JPEG, PNG, WEBP, and GIF images are allowed.';
            } elseif (@getimagesize($file['tmp_name']) === false) {
                $error = 'Uploaded file is not a valid image.';
            } else {
                $upload_dir = __DIR__ . '/../assets/images/products/';
                $new_name = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_name)) {
                    $image_name = $new_name;
                } else {
                    $error = 'Could not save uploaded image.';
                }
            }
        }

        // Insert new product into MySQL
        if ($error === '') {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO products (product_name, category_id, price, discount_price, quantity, description, image)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "siddiss", $product_name, $category_id, $price, $discount_price, $quantity, $description, $image_name);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                set_flash('success', 'Product added successfully!');
                header('Location: products.php');
                exit;
            } else {
                mysqli_stmt_close($stmt);
                $error = 'Could not save product to the database.';
            }
        }
    }
}

$title = "Add Product";
include "includes/header.php";
?>
<?php if ($error !== ''): ?>
  <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>
<?php $p = null; include "includes/product-form.php"; ?>
<?php include "includes/footer.php"; ?>
