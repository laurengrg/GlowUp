<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Customer must be logged in to place an order
require_login('login.php');

$user_id = (int)$_SESSION['user_id'];

// Load the logged-in user's details for pre-filling the checkout form
$user_stmt = mysqli_prepare($conn, "SELECT full_name, email, phone, address FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_result);
mysqli_stmt_close($user_stmt);

if (!$user) {
    header('Location: logout.php');
    exit;
}

$order_success_id = null;
$error = '';
$phone = $user['phone'];
$delivery_address = $user['address'];

// Read current cart items from DB for summary display
$cart_items = [];
$cart_total = 0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $pid => $qty) {
        $pid = (int)$pid;
        $qty = (int)$qty;
        if ($pid <= 0 || $qty <= 0) {
            continue;
        }
        $stmt = mysqli_prepare($conn, "SELECT id, product_name, price, discount_price, quantity FROM products WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $pid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $p = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($p && (int)$p['quantity'] >= $qty) {
            $price = selling_price($p);
            $subtotal = $price * $qty;
            $cart_total += $subtotal;
            $cart_items[] = [
                'id' => (int)$p['id'],
                'name' => $p['product_name'],
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $subtotal
            ];
        }
    }
}

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!verify_csrf()) {
        $error = 'Invalid form request. Please try again.';
    } else {
        $phone = trim($_POST['phone'] ?? '');
        $delivery_address = trim($_POST['delivery_address'] ?? '');
        $payment_method = 'Cash on Delivery';

        if (empty($_SESSION['cart'])) {
            $error = 'Your cart is empty.';
        } elseif ($phone === '' || $delivery_address === '') {
            $error = 'Please enter both your phone number and delivery address.';
        } else {
            // Use a database transaction so the order, order items, and stock updates succeed together
            mysqli_begin_transaction($conn);
            try {
                $server_items = [];
                $server_total = 0;

                // Re-read each product from DB on the server and lock stock rows
                foreach ($_SESSION['cart'] as $pid => $qty) {
                    $pid = (int)$pid;
                    $qty = (int)$qty;
                    if ($pid <= 0 || $qty <= 0) {
                        continue;
                    }

                    $p_stmt = mysqli_prepare($conn, "SELECT id, product_name, price, discount_price, quantity FROM products WHERE id = ? FOR UPDATE");
                    mysqli_stmt_bind_param($p_stmt, "i", $pid);
                    mysqli_stmt_execute($p_stmt);
                    $p_res = mysqli_stmt_get_result($p_stmt);
                    $prod = mysqli_fetch_assoc($p_res);
                    mysqli_stmt_close($p_stmt);

                    if (!$prod) {
                        throw new Exception('One of the products in your cart is no longer available.');
                    }
                    if ((int)$prod['quantity'] < $qty) {
                        throw new Exception('Not enough stock available for ' . $prod['product_name'] . '.');
                    }

                    $unit_price = selling_price($prod);
                    $server_total += $unit_price * $qty;
                    $server_items[] = [
                        'product_id' => (int)$prod['id'],
                        'quantity' => $qty,
                        'price' => $unit_price
                    ];
                }

                if (empty($server_items)) {
                    throw new Exception('Your cart is empty.');
                }

                // 1. Insert the order
                $status = 'Pending';
                $o_stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO orders (user_id, total_amount, delivery_address, phone, payment_method, order_status)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($o_stmt, "idssss", $user_id, $server_total, $delivery_address, $phone, $payment_method, $status);
                if (!mysqli_stmt_execute($o_stmt)) {
                    mysqli_stmt_close($o_stmt);
                    throw new Exception('Could not save your order.');
                }
                $new_order_id = mysqli_insert_id($conn);
                mysqli_stmt_close($o_stmt);

                // 2. Insert each item and reduce product stock
                $item_stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)"
                );
                $stock_stmt = mysqli_prepare(
                    $conn,
                    "UPDATE products SET quantity = quantity - ? WHERE id = ?"
                );

                foreach ($server_items as $si) {
                    mysqli_stmt_bind_param($item_stmt, "iiid", $new_order_id, $si['product_id'], $si['quantity'], $si['price']);
                    if (!mysqli_stmt_execute($item_stmt)) {
                        throw new Exception('Could not save order items.');
                    }

                    mysqli_stmt_bind_param($stock_stmt, "ii", $si['quantity'], $si['product_id']);
                    if (!mysqli_stmt_execute($stock_stmt)) {
                        throw new Exception('Could not update product stock.');
                    }
                }
                mysqli_stmt_close($item_stmt);
                mysqli_stmt_close($stock_stmt);

                // Everything succeeded -> save changes and clear cart
                mysqli_commit($conn);
                $_SESSION['cart'] = [];
                $order_success_id = $new_order_id;
                $cart_items = [];
                $cart_total = 0;
            } catch (Exception $ex) {
                mysqli_rollback($conn);
                $error = $ex->getMessage();
            }
        }
    }
}

$title = "Checkout";
$crumb = true;
include "includes/header.php";
?>
<section class="wrap">
  <?php if ($order_success_id !== null): ?>
    <div class="card empty">
      <h2>Order placed successfully!</h2>
      <p>Thank you, <?= e($user['full_name']) ?>. Your order ID is <strong>#<?= (int)$order_success_id ?></strong>.</p>
      <p>Payment method: <strong>Cash on Delivery</strong></p>
      <div class="row" style="justify-content:center">
        <a class="btn" href="profile.php">View My Orders</a>
        <a class="btn alt" href="shop.php">Continue Shopping</a>
      </div>
    </div>
  <?php elseif (empty($cart_items)): ?>
    <div class="card empty">
      <h2>Your cart is empty</h2>
      <p>Please add products to your cart before checking out.</p>
      <a class="btn" href="shop.php">Go to Shop</a>
    </div>
  <?php else: ?>
    <?php if ($error !== ''): ?>
      <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>
    <form class="two" method="post" action="checkout.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="card">
        <h2>Delivery details</h2>
        <label>Full name
          <input value="<?= e($user['full_name']) ?>" disabled>
        </label>
        <label>Email address
          <input type="email" value="<?= e($user['email']) ?>" disabled>
        </label>
        <label>Phone number
          <input type="tel" name="phone" value="<?= e($phone) ?>" required>
        </label>
        <label>Delivery address
          <textarea name="delivery_address" rows="3" required><?= e($delivery_address) ?></textarea>
        </label>
        <h3>Payment method</h3>
        <label class="check">
          <input type="radio" name="payment_method" value="Cash on Delivery" checked> Cash on Delivery
        </label>
      </div>

      <div class="card summary">
        <h2>Order summary</h2>
        <?php foreach ($cart_items as $item): ?>
          <p><?= e($item['name']) ?> &times; <?= (int)$item['qty'] ?> — <strong><?= rs($item['subtotal']) ?></strong></p>
        <?php endforeach; ?>
        <hr style="border:0;border-top:1px solid var(--blush);margin:1rem 0">
        <h3>Total amount: <?= rs($cart_total) ?></h3>
        <p class="note">Pay in cash when your order is delivered.</p>
        <button type="submit" class="btn" name="place_order">Place Order</button>
      </div>
    </form>
  <?php endif; ?>
</section>
<?php include "includes/footer.php"; ?>
