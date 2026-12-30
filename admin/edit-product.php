<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$p) {
    set_flash('error', 'Product not found.');
    header('Location: products.php');
    exit;
}

$error = '';
$sample_images = ['1.svg', '2.svg', '3.svg', '4.svg', '5.svg', '6.svg', '7.svg', '8.svg', 'default.svg'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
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
        $image_name = $p['image'];
        $old_image = $p['image'];
        $uploaded_new = false;

        if ($product_name === '' || $category_id <= 0 || $price <= 0 || $quantity < 0) {
            $error = 'Please enter a valid product name, category, price, and stock quantity.';
        } elseif ($discount_price !== null && $discount_price >= $price) {
            $error = 'Discount price must be less than the regular price.';
        }

        // Check if a replacement image was uploaded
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
                    $uploaded_new = true;
                } else {
                    $error = 'Could not save uploaded image.';
                }
            }
        }

        if ($error === '') {
            $u_stmt = mysqli_prepare(
                $conn,
                "UPDATE products
                 SET product_name = ?, category_id = ?, price = ?, discount_price = ?, quantity = ?, description = ?, image = ?
                 WHERE id = ?"
            );
            mysqli_stmt_bind_param($u_stmt, "siddissi", $product_name, $category_id, $price, $discount_price, $quantity, $description, $image_name, $id);
            if (mysqli_stmt_execute($u_stmt)) {
                mysqli_stmt_close($u_stmt);
                // Clean up previous custom uploaded image if replaced
                if ($uploaded_new && !in_array($old_image, $sample_images, true)) {
                    $old_path = __DIR__ . '/../assets/images/products/' . basename($old_image);
                    if (is_file($old_path)) {
                        unlink($old_path);
                    }
                }
                set_flash('success', 'Product updated successfully!');
                header('Location: products.php');
                exit;
            } else {
                mysqli_stmt_close($u_stmt);
                $error = 'Could not update product.';
            }
        }

        // Keep typed values in the form if validation failed
        $p['product_name'] = $product_name;
        $p['category_id'] = $category_id;
        $p['price'] = $price;
        $p['discount_price'] = $discount_price;
        $p['quantity'] = $quantity;
        $p['description'] = $description;
    }
}

$title = "Edit Product";
include "includes/header.php";
?>
<?php if ($error !== ''): ?>
  <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>
<?php include "includes/product-form.php"; ?>
<?php include "includes/footer.php"; ?>
