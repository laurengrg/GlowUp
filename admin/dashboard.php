<?php
$title = "Dashboard";
include "includes/header.php";

// Count totals using simple SQL COUNT() and SUM() queries
$total_products = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM products"))['total'];
$total_users = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users"))['total'];
$total_orders = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders"))['total'];
$total_revenue = (float)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount), 0) AS total FROM orders WHERE order_status != 'Cancelled'"))['total'];

// Order counts per status for a simple CSS-only bar chart
$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
$status_counts = [];
$max_count = 1;
foreach ($statuses as $st) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status = ?");
    mysqli_stmt_bind_param($stmt, "s", $st);
    mysqli_stmt_execute($stmt);
    $cnt = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    mysqli_stmt_close($stmt);
    $status_counts[$st] = $cnt;
    if ($cnt > $max_count) {
        $max_count = $cnt;
    }
}

// Recent orders (latest 5)
$recent_orders = mysqli_query(
    $conn,
    "SELECT o.id, o.total_amount, o.order_status, o.created_at, u.full_name
     FROM orders o
     JOIN users u ON o.user_id = u.id
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT 5"
);

// Recent users (latest 5 — never select passwords)
$recent_users = mysqli_query(
    $conn,
    "SELECT full_name, email, role, created_at
     FROM users
     ORDER BY created_at DESC, id DESC
     LIMIT 5"
);
?>
<div class="grid">
  <div class="card"><p>Total Products</p><h2><?= $total_products ?></h2></div>
  <div class="card"><p>Total Users</p><h2><?= $total_users ?></h2></div>
  <div class="card"><p>Total Orders</p><h2><?= $total_orders ?></h2></div>
  <div class="card"><p>Total Revenue</p><h2><?= rs($total_revenue) ?></h2></div>
</div>



<h2>Recent orders</h2>
<div class="scroll">
  <table>
    <tr><th>ID</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr>
    <?php if (mysqli_num_rows($recent_orders) === 0): ?>
      <tr><td colspan="5">No orders yet.</td></tr>
    <?php else: ?>
      <?php while ($o = mysqli_fetch_assoc($recent_orders)): ?>
        <tr>
          <td>#<?= (int)$o['id'] ?></td>
          <td><?= e($o['full_name']) ?></td>
          <td><?= e(date('Y-m-d', strtotime($o['created_at']))) ?></td>
          <td><?= rs($o['total_amount']) ?></td>
          <td><span class="badge"><?= e($o['order_status']) ?></span></td>
        </tr>
      <?php endwhile; ?>
    <?php endif; ?>
  </table>
</div>

<h2>Recent users</h2>
<div class="scroll">
  <table>
    <tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr>
    <?php while ($u = mysqli_fetch_assoc($recent_users)): ?>
      <tr>
        <td><?= e($u['full_name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e(ucfirst($u['role'])) ?></td>
        <td><?= e(date('Y-m-d', strtotime($u['created_at']))) ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php include "includes/footer.php"; ?>
