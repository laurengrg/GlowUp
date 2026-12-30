<?php
// Shared helper functions for sessions, security, login checks, and display

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Safely escape output before printing HTML (prevents XSS)
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Format a number as Nepali Rupees
function rs($amount) {
    return 'Rs. ' . number_format((float)$amount);
}

// Get the image path for a product (falls back to default.svg)
function product_img($image, $base = '') {
    $file = trim((string)$image);
    if ($file === '') {
        $file = 'default.svg';
    }
    return $base . 'assets/images/products/' . rawurlencode(basename($file));
}

// Check if a product has a valid discount price lower than the regular price
function has_discount($product) {
    return !empty($product['discount_price'])
        && (float)$product['discount_price'] > 0
        && (float)$product['discount_price'] < (float)$product['price'];
}

// Return the actual selling price (discount_price if valid, else price)
function selling_price($product) {
    if (has_discount($product)) {
        return (float)$product['discount_price'];
    }
    return (float)$product['price'];
}

// Return the discount percentage (e.g., 17 for 17% off)
function discount_percent($product) {
    if (!has_discount($product)) {
        return 0;
    }
    return (int)round(100 - ((float)$product['discount_price'] * 100 / (float)$product['price']));
}

// Render one product card (reuses existing CSS classes)
function render_product_card($p) {
    $final_price = selling_price($p);
    $stock = (int)$p['quantity'];
    ?>
    <article class="card product">
      <a href="product-details.php?id=<?= (int)$p['id'] ?>">
        <img src="<?= e(product_img($p['image'])) ?>" alt="<?= e($p['product_name']) ?>">
      </a>
      <small><?= e($p['category_name']) ?></small>
      <h3><?= e($p['product_name']) ?></h3>
      <p class="price">
        <?= rs($final_price) ?>
        <?php if (has_discount($p)): ?>
          <del><?= rs($p['price']) ?></del>
          <em><?= discount_percent($p) ?>% off</em>
        <?php endif; ?>
      </p>
      <div class="row">
        <?php if ($stock > 0): ?>
          <form action="cart.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" class="btn" name="add_to_cart">Add to Cart</button>
          </form>
        <?php else: ?>
          <span class="badge">Out of Stock</span>
        <?php endif; ?>
        <a class="btn alt" href="product-details.php?id=<?= (int)$p['id'] ?>">View Details</a>
      </div>
    </article>
    <?php
}

// Generate or return the CSRF token stored in the user's session
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Check whether a submitted POST form has a valid CSRF token
function verify_csrf() {
    $posted = $_POST['csrf_token'] ?? '';
    $saved = $_SESSION['csrf_token'] ?? '';
    return is_string($posted) && is_string($saved) && $saved !== '' && hash_equals($saved, $posted);
}

// Store a one-time message to show after redirecting
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Display and clear the one-time flash message
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'] === 'error' ? 'error' : 'success';
        $message = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);
        echo '<div class="alert ' . e($type) . '">' . e($message) . '</div>';
    }
}

// Check if a user is logged in
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

// Check if the logged-in user is an admin
function is_admin() {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

// Require login for customer-only pages (like checkout and profile)
function require_login($redirect_to = 'login.php') {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        header('Location: ' . $redirect_to);
        exit;
    }
}

// Require admin login for pages inside /admin
function require_admin() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in as an administrator.');
        header('Location: ../login.php');
        exit;
    }
    if (!is_admin()) {
        set_flash('error', 'Access denied. Administrators only.');
        header('Location: ../index.php');
        exit;
    }
}

// Count total number of items in the session cart
function cart_count() {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $count += max(0, (int)$qty);
    }
    return $count;
}
?>
