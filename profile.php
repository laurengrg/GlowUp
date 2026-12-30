<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Only logged-in users can view and update their own profile
require_login('login.php');

$user_id = (int)$_SESSION['user_id'];
$error = '';

// Handle profile update form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verify_csrf()) {
        $error = 'Invalid form request. Please try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($full_name === '' || $phone === '' || $address === '') {
            $error = 'Please fill in your name, phone number, and address.';
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssi", $full_name, $phone, $address, $user_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['user_name'] = $full_name;
                mysqli_stmt_close($stmt);
                set_flash('success', 'Your profile has been updated.');
                header('Location: profile.php');
                exit;
            } else {
                mysqli_stmt_close($stmt);
                $error = 'Could not update your profile. Please try again.';
            }
        }
    }
}

// Fetch the logged-in user's details
$stmt = mysqli_prepare($conn, "SELECT full_name, email, phone, address, role, created_at FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_res);
mysqli_stmt_close($stmt);

// Fetch only this customer's orders
$o_stmt = mysqli_prepare(
    $conn,
    "SELECT id, total_amount, delivery_address, phone, payment_method, order_status, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC"
);
mysqli_stmt_bind_param($o_stmt, "i", $user_id);
mysqli_stmt_execute($o_stmt);
$orders_result = mysqli_stmt_get_result($o_stmt);

$title = "My Profile";
$crumb = true;
include "includes/header.php";
?>
<section class="wrap split">
  <div class="card">
    <h2><?= e($user['full_name']) ?></h2>
    <p>
      <?= e($user['email']) ?><br>
      <?= e($user['phone']) ?><br>
      <?= e($user['address']) ?>
    </p>
    <p><small>Member since <?= e(date('Y-m-d', strtotime($user['created_at']))) ?></small></p>
    <?php if ($error !== ''): ?>
      <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>
    <details <?= $error !== '' ? 'open' : '' ?>>
      <summary class="btn">Edit Profile</summary>
      <form method="post" action="profile.php" style="margin-top:1rem">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Full name
          <input name="full_name" value="<?= e($user['full_name']) ?>" required>
        </label>
        <label>Email
          <input type="email" value="<?= e($user['email']) ?>" disabled>
        </label>
        <label>Phone
          <input name="phone" value="<?= e($user['phone']) ?>" required>
        </label>
        <label>Address
          <textarea name="address" rows="3" required><?= e($user['address']) ?></textarea>
        </label>
        <button type="submit" class="btn" name="update_profile">Save changes</button>
      </form>
    </details>
    <p style="margin-top:1rem"><a href="logout.php">Logout</a></p>
  </div>

  <div>
    <h2>My Orders</h2>
    <?php if (mysqli_num_rows($orders_result) === 0): ?>
      <div class="card empty">
        <p>You have not placed any orders yet.</p>
        <a class="btn" href="shop.php">Start Shopping</a>
      </div>
    <?php else: ?>
      <div class="scroll">
        <table>
          <tr>
            <th>Order ID</th>
            <th>Date</th>
            <th>Total</th>
            <th>Status</th>
            <th>Items</th>
          </tr>
          <?php while ($o = mysqli_fetch_assoc($orders_result)):
            $oi_stmt = mysqli_prepare(
                $conn,
                "SELECT oi.quantity, oi.price, p.product_name
                 FROM order_items oi
                 JOIN products p ON oi.product_id = p.id
                 WHERE oi.order_id = ?"
            );
            mysqli_stmt_bind_param($oi_stmt, "i", $o['id']);
            mysqli_stmt_execute($oi_stmt);
            $oi_res = mysqli_stmt_get_result($oi_stmt);
          ?>
            <tr>
              <td>#<?= (int)$o['id'] ?></td>
              <td><?= e(date('Y-m-d', strtotime($o['created_at']))) ?></td>
              <td><?= rs($o['total_amount']) ?></td>
              <td><span class="badge"><?= e($o['order_status']) ?></span></td>
              <td>
                <details>
                  <summary>View</summary>
                  <ul class="order-items">
                    <?php while ($oi = mysqli_fetch_assoc($oi_res)): ?>
                      <li><?= e($oi['product_name']) ?> &times; <?= (int)$oi['quantity'] ?> (<?= rs($oi['price']) ?>)</li>
                    <?php endwhile; ?>
                  </ul>
                  <small>Delivery: <?= e($o['delivery_address']) ?><br>Phone: <?= e($o['phone']) ?></small>
                </details>
              </td>
            </tr>
          <?php mysqli_stmt_close($oi_stmt); endwhile; ?>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
mysqli_stmt_close($o_stmt);
include "includes/footer.php";
?>
