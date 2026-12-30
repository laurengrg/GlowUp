<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Make sure the cart array always exists in the session
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle all cart POST actions (add, increase, decrease, update, remove)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid form request. Please try again.');
        header('Location: cart.php');
        exit;
    }

    // 1. Add a product to the cart
    if (isset($_POST['add_to_cart'])) {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));

        $stmt = mysqli_prepare($conn, "SELECT product_name, quantity FROM products WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $product = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$product) {
            set_flash('error', 'Product not found.');
        } elseif ((int)$product['quantity'] <= 0) {
            set_flash('error', 'Sorry, this product is out of stock.');
        } else {
            $available = (int)$product['quantity'];
            $current_qty = (int)($_SESSION['cart'][$product_id] ?? 0);
            $new_qty = min($available, $current_qty + $qty);
            $_SESSION['cart'][$product_id] = $new_qty;
            set_flash('success', $product['product_name'] . ' added to your cart.');
        }
        header('Location: cart.php');
        exit;
    }

    // 2. Increase or decrease one item's quantity
    if (isset($_POST['change_qty'])) {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $direction = $_POST['change_qty'];

        if (isset($_SESSION['cart'][$product_id])) {
            $stmt = mysqli_prepare($conn, "SELECT quantity FROM products WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $product = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$product) {
                unset($_SESSION['cart'][$product_id]);
            } else {
                $available = (int)$product['quantity'];
                $new_qty = (int)$_SESSION['cart'][$product_id];
                if ($direction === 'inc') {
                    $new_qty = min($available, $new_qty + 1);
                } elseif ($direction === 'dec') {
                    $new_qty = $new_qty - 1;
                }
                if ($new_qty <= 0) {
                    unset($_SESSION['cart'][$product_id]);
                    set_flash('success', 'Item removed from cart.');
                } else {
                    $_SESSION['cart'][$product_id] = $new_qty;
                }
            }
        }
        header('Location: cart.php');
        exit;
    }

    // 3. Remove one item from the cart
    if (isset($_POST['remove_item'])) {
        $product_id = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$product_id]);
        set_flash('success', 'Item removed from cart.');
        header('Location: cart.php');
        exit;
    }

    // 4. Clear entire cart
    if (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
        set_flash('success', 'Your cart has been cleared.');
        header('Location: cart.php');
        exit;
    }
}

// Fetch current database details for every product in the cart
$cart_items = [];
$cart_total = 0;

foreach ($_SESSION['cart'] as $product_id => $qty) {
    $product_id = (int)$product_id;
    $qty = (int)$qty;
    if ($product_id <= 0 || $qty <= 0) {
        unset($_SESSION['cart'][$product_id]);
        continue;
    }

    $stmt = mysqli_prepare($conn, "SELECT id, product_name, price, discount_price, quantity, image FROM products WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Remove item if deleted or out of stock
    if (!$product || (int)$product['quantity'] <= 0) {
        unset($_SESSION['cart'][$product_id]);
        continue;
    }

    // Keep cart quantity within available stock
    if ($qty > (int)$product['quantity']) {
        $qty = (int)$product['quantity'];
        $_SESSION['cart'][$product_id] = $qty;
    }

    $unit_price = selling_price($product);
    $subtotal = $unit_price * $qty;
    $cart_total += $subtotal;

    $cart_items[] = [
        'product' => $product,
        'qty' => $qty,
        'unit_price' => $unit_price,
        'subtotal' => $subtotal
    ];
}

$title = "Shopping Cart";
$crumb = true;
include "includes/header.php";
?>
<section class="wrap">
  <?php if (empty($cart_items)): ?>
    <div class="card empty">
      <h2>Your cart is empty</h2>
      <p>Add some cosmetic essentials from our shop to get started.</p>
      <a class="btn" href="shop.php">Continue Shopping</a>
    </div>
  <?php else: ?>
    <div class="scroll">
      <table>
        <tr>
          <th>Product</th>
          <th>Unit price</th>
          <th>Quantity</th>
          <th>Subtotal</th>
          <th>Action</th>
        </tr>
        <?php foreach ($cart_items as $item): $p = $item['product']; ?>
          <tr>
            <td>
              <img src="<?= e(product_img($p['image'])) ?>" alt="<?= e($p['product_name']) ?>">
              <a href="product-details.php?id=<?= (int)$p['id'] ?>"><?= e($p['product_name']) ?></a>
            </td>
            <td><?= rs($item['unit_price']) ?></td>
            <td>
              <div class="qty-controls">
                <form class="inline-form" method="post" action="cart.php">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn alt sm" name="change_qty" value="dec" aria-label="Decrease quantity">-</button>
                </form>
                <span><?= (int)$item['qty'] ?></span>
                <form class="inline-form" method="post" action="cart.php">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn alt sm" name="change_qty" value="inc" aria-label="Increase quantity" <?= $item['qty'] >= (int)$p['quantity'] ? 'disabled' : '' ?>>+</button>
                </form>
              </div>
              <br><small>Stock: <?= (int)$p['quantity'] ?></small>
            </td>
            <td><?= rs($item['subtotal']) ?></td>
            <td>
              <form class="inline-form" method="post" action="cart.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn danger sm" name="remove_item">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>

    <div class="card summary">
      <h3>Cart total: <?= rs($cart_total) ?></h3>
      <div class="row">
        <a class="btn alt" href="shop.php">Continue Shopping</a>
        <form class="inline-form" method="post" action="cart.php" onsubmit="return confirm('Clear all items from your cart?');">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn danger" name="clear_cart">Clear Cart</button>
        </form>
        <a class="btn" href="checkout.php">Proceed to Checkout</a>
      </div>
    </div>
  <?php endif; ?>
</section>
<?php include "includes/footer.php"; ?>
