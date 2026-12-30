<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$error = '';
$edit_user = null;
$current_admin_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid form request. Please try again.');
        header('Location: users.php');
        exit;
    }

    // CREATE user
    if (isset($_POST['add_user'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $role = ($_POST['role'] ?? 'customer') === 'admin' ? 'admin' : 'customer';
        $password = $_POST['password'] ?? '';

        if ($full_name === '' || $email === '' || $phone === '' || $address === '' || $password === '') {
            $error = 'All fields including password are required to add a user.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } else {
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($check, "s", $email);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $exists = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);

            if ($exists) {
                $error = 'A user with this email already exists.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO users (full_name, email, phone, address, password, role) VALUES (?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "ssssss", $full_name, $email, $phone, $address, $hashed, $role);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    set_flash('success', 'User added successfully!');
                    header('Location: users.php');
                    exit;
                }
                mysqli_stmt_close($stmt);
                $error = 'Could not add user.';
            }
        }
    }

    // UPDATE user
    if (isset($_POST['update_user'])) {
        $uid = (int)($_POST['user_id'] ?? 0);
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $role = ($_POST['role'] ?? 'customer') === 'admin' ? 'admin' : 'customer';
        $password = $_POST['password'] ?? '';

        // Prevent admin from accidentally demoting their own account
        if ($uid === $current_admin_id) {
            $role = 'admin';
        }

        if ($uid <= 0 || $full_name === '' || $email === '' || $phone === '' || $address === '') {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($password !== '' && strlen($password) < 8) {
            $error = 'New password must be at least 8 characters long.';
        } else {
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($check, "si", $email, $uid);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $exists = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);

            if ($exists) {
                $error = 'Another user already uses this email address.';
            } else {
                if ($password !== '') {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, role = ?, password = ? WHERE id = ?"
                    );
                    mysqli_stmt_bind_param($stmt, "ssssssi", $full_name, $email, $phone, $address, $role, $hashed, $uid);
                } else {
                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, role = ? WHERE id = ?"
                    );
                    mysqli_stmt_bind_param($stmt, "sssssi", $full_name, $email, $phone, $address, $role, $uid);
                }

                if (mysqli_stmt_execute($stmt)) {
                    if ($uid === $current_admin_id) {
                        $_SESSION['user_name'] = $full_name;
                        $_SESSION['user_email'] = $email;
                    }
                    mysqli_stmt_close($stmt);
                    set_flash('success', 'User updated successfully!');
                    header('Location: users.php');
                    exit;
                }
                mysqli_stmt_close($stmt);
                $error = 'Could not update user.';
            }
        }
        $edit_user = ['id' => $uid, 'full_name' => $full_name, 'email' => $email, 'phone' => $phone, 'address' => $address, 'role' => $role];
    }

    // DELETE user (prevent deleting self or users with order history)
    if (isset($_POST['delete_user'])) {
        $uid = (int)($_POST['user_id'] ?? 0);

        if ($uid === $current_admin_id) {
            set_flash('error', 'You cannot delete your own administrator account.');
        } else {
            $check = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM orders WHERE user_id = ?");
            mysqli_stmt_bind_param($check, "i", $uid);
            mysqli_stmt_execute($check);
            $order_count = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($check))['total'];
            mysqli_stmt_close($check);

            if ($order_count > 0) {
                set_flash('error', 'Cannot delete this user because they have ' . $order_count . ' order(s) in order history.');
            } else {
                $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $uid);
                if (mysqli_stmt_execute($stmt)) {
                    set_flash('success', 'User deleted successfully.');
                } else {
                    set_flash('error', 'Could not delete user.');
                }
                mysqli_stmt_close($stmt);
            }
        }
        header('Location: users.php');
        exit;
    }
}

// Load user into edit form when clicking Edit
if ($edit_user === null && isset($_GET['action']) && $_GET['action'] === 'edit') {
    $edit_id = (int)($_GET['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "SELECT id, full_name, email, phone, address, role FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Optional search
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $search = '%' . $q . '%';
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, full_name, email, phone, address, role, created_at
         FROM users
         WHERE full_name LIKE ? OR email LIKE ?
         ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ss", $search, $search);
    mysqli_stmt_execute($stmt);
    $users_result = mysqli_stmt_get_result($stmt);
} else {
    $users_result = mysqli_query(
        $conn,
        "SELECT id, full_name, email, phone, address, role, created_at
         FROM users
         ORDER BY id DESC"
    );
}

$title = "Users";
include "includes/header.php";
?>
<?php if ($error !== ''): ?>
  <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<form class="card" method="post" action="users.php">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <?php if ($edit_user): ?>
    <h3>Edit user #<?= (int)$edit_user['id'] ?></h3>
    <input type="hidden" name="user_id" value="<?= (int)$edit_user['id'] ?>">
  <?php else: ?>
    <h3>Add new user</h3>
  <?php endif; ?>

  <label>Full name
    <input name="full_name" value="<?= e($edit_user['full_name'] ?? '') ?>" required>
  </label>
  <label>Email
    <input type="email" name="email" value="<?= e($edit_user['email'] ?? '') ?>" required>
  </label>
  <label>Phone
    <input name="phone" value="<?= e($edit_user['phone'] ?? '') ?>" required>
  </label>
  <label>Address
    <textarea name="address" rows="2" required><?= e($edit_user['address'] ?? '') ?></textarea>
  </label>
  <label>Role
    <select name="role" <?= ($edit_user && (int)$edit_user['id'] === $current_admin_id) ? 'disabled' : '' ?>>
      <option value="customer" <?= ($edit_user['role'] ?? 'customer') === 'customer' ? 'selected' : '' ?>>Customer</option>
      <option value="admin" <?= ($edit_user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>
    <?php if ($edit_user && (int)$edit_user['id'] === $current_admin_id): ?>
      <input type="hidden" name="role" value="admin">
      <small>You cannot change your own role.</small>
    <?php endif; ?>
  </label>
  <label>Password <?php if ($edit_user): ?><small>(Leave blank to keep current password)</small><?php endif; ?>
    <input type="password" name="password" minlength="8" <?= $edit_user ? '' : 'required' ?>>
  </label>
  <div class="row">
    <?php if ($edit_user): ?>
      <button type="submit" class="btn" name="update_user">Update User</button>
      <a class="btn alt" href="users.php">Cancel</a>
    <?php else: ?>
      <button type="submit" class="btn" name="add_user">Add User</button>
    <?php endif; ?>
  </div>
</form>

<div class="row" style="justify-content:space-between">
  <h2>All registered users</h2>
  <form class="inline-search" method="get" action="users.php">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search user" aria-label="Search user">
    <button type="submit" class="btn alt">Search</button>
    <?php if ($q !== ''): ?>
      <a href="users.php">Clear</a>
    <?php endif; ?>
  </form>
</div>

<div class="scroll">
  <table>
    <tr>
      <th>ID</th>
      <th>Full name</th>
      <th>Email</th>
      <th>Phone</th>
      <th>Role</th>
      <th>Registered</th>
      <th>Actions</th>
    </tr>
    <?php if (mysqli_num_rows($users_result) === 0): ?>
      <tr><td colspan="7">No users found.</td></tr>
    <?php else: ?>
      <?php while ($u = mysqli_fetch_assoc($users_result)): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><?= e($u['full_name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['phone']) ?></td>
          <td><span class="badge"><?= e(ucfirst($u['role'])) ?></span></td>
          <td><?= e(date('Y-m-d', strtotime($u['created_at']))) ?></td>
          <td>
            <div class="actions">
              <a href="users.php?action=edit&id=<?= (int)$u['id'] ?>">Edit</a>
              <?php if ((int)$u['id'] !== $current_admin_id): ?>
                <form class="inline-form" method="post" action="users.php" onsubmit="return confirm('Delete this user?');">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <button type="submit" class="link-btn" name="delete_user">Delete</button>
                </form>
              <?php else: ?>
                <small>(You)</small>
              <?php endif; ?>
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
