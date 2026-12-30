<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$allowed_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

// Handle status update POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid form request. Please try again.');
    } else {
        $order_id = (int)($_POST['order_id'] ?? 0);
        $new_status = $_POST['order_status'] ?? '';

        if ($order_id > 0 && in_array($new_status, $allowed_statuses, true)) {
            $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);
            if (mysqli_stmt_execute($stmt)) {
                set_flash('success', 'Order #' . $order_id . ' status updated to ' . $new_status . '.');
            } else {
                set_flash('error', 'Could not update order status.');
            }
            mysqli_stmt_close($stmt);
        } else {
            set_flash('error', 'Invalid order or status selected.');
        }
    }
    header('Location: orders.php');
    exit;
}

// Fetch all orders with customer name and email
$orders_result = mysqli_query(
    $conn,
    "SELECT o.*, u.full_name, u.email
     FROM orders o
     JOIN users u ON o.user_id = u.id
     ORDER BY o.created_at DESC, o.id DESC"
);

$title = "Orders";
include "includes/header.php";
?>
<div class="scroll">
  <table>
    <tr>
      <th>Order ID</th>
      <th>Customer</th>
      <th>Date</th>
      <th>Total</th>
      <th>Payment</th>
      <th>Details</th>
      <th>Status</th>
    </tr>
    <?php if (mysqli_num_rows($orders_result) === 0): ?>
      <tr><td colspan="7">No orders have been placed yet.</td></tr>
    <?php else: ?>
      <?php while ($o = mysqli_fetch_assoc($orders_result)):
        // Load items belonging to this order
        $oi_stmt = mysqli_prepare(
            $conn,
            "SELECT oi.quantity, oi.price, p.product_name
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?"
        );
        mysqli_stmt_bind_param($oi_stmt, "i", $o['id']);
        mysqli_stmt_execute($oi_stmt);
        $items_result = mysqli_stmt_get_result($oi_stmt);
      ?>
        <tr>
          <td>#<?= (int)$o['id'] ?></td>
          <td>
            <?= e($o['full_name']) ?><br>
            <small><?= e($o['email']) ?></small>
          </td>
          <td><?= e(date('Y-m-d', strtotime($o['created_at']))) ?></td>
          <td><?= rs($o['total_amount']) ?></td>
          <td><?= e($o['payment_method']) ?></td>
          <td>
            <details>
              <summary>View details</summary>
              <p style="margin-top:.4rem">
                <strong>Phone:</strong> <?= e($o['phone']) ?><br>
                <strong>Address:</strong> <?= e($o['delivery_address']) ?>
              </p>
              <ul class="order-items">
                <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                  <li>
                    <?= e($item['product_name']) ?> &times; <?= (int)$item['quantity'] ?>
                    (<?= rs($item['price']) ?> each = <?= rs($item['price'] * $item['quantity']) ?>)
                  </li>
                <?php endwhile; ?>
              </ul>
            </details>
          </td>
          <td>
            <form method="post" action="orders.php" class="row">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <select name="order_status" aria-label="Order status">
                <?php foreach ($allowed_statuses as $s): ?>
                  <option value="<?= e($s) ?>" <?= $s === $o['order_status'] ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn sm" name="update_status">Update</button>
            </form>
          </td>
        </tr>
      <?php mysqli_stmt_close($oi_stmt); endwhile; ?>
    <?php endif; ?>
  </table>
</div>
<?php include "includes/footer.php"; ?>
