<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$admin_id = (int)$_SESSION['user_id'];
$store_file = __DIR__ . '/../includes/store.json';

// Default store information
$store_info = [
    'store_name' => 'Misarenlo',
    'store_email' => 'hello@Misarenlo.example',
    'store_phone' => '01-5559838',
    'store_address' => 'New Road, Kathmandu'
];
if (file_exists($store_file)) {
    $saved = json_decode(file_get_contents($store_file), true);
    if (is_array($saved)) {
        $store_info = array_merge($store_info, $saved);
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid form request. Please try again.';
    } elseif (isset($_POST['save_profile'])) {
        $name = trim($_POST['admin_name'] ?? '');
        $email = trim($_POST['admin_email'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid name and email address.';
        } else {
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($check, "si", $email, $admin_id);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $exists = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);

            if ($exists) {
                $error = 'Another account already uses this email.';
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, email = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssi", $name, $email, $admin_id);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    mysqli_stmt_close($stmt);
                    set_flash('success', 'Admin profile updated.');
                    header('Location: settings.php');
                    exit;
                }
                mysqli_stmt_close($stmt);
                $error = 'Could not update profile.';
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($current === '' || strlen($new_pass) < 8 || $new_pass !== $confirm) {
            $error = 'New password must be at least 8 characters and match confirmation.';
        } else {
            $stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $admin_id);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$row || !password_verify($current, $row['password'])) {
                $error = 'Current password is incorrect.';
            } else {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $u_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($u_stmt, "si", $hashed, $admin_id);
                if (mysqli_stmt_execute($u_stmt)) {
                    mysqli_stmt_close($u_stmt);
                    set_flash('success', 'Password changed successfully.');
                    header('Location: settings.php');
                    exit;
                }
                mysqli_stmt_close($u_stmt);
                $error = 'Could not change password.';
            }
        }
    } elseif (isset($_POST['save_store'])) {
        $store_info = [
            'store_name' => trim($_POST['store_name'] ?? 'Misarenlo'),
            'store_email' => trim($_POST['store_email'] ?? ''),
            'store_phone' => trim($_POST['store_phone'] ?? ''),
            'store_address' => trim($_POST['store_address'] ?? '')
        ];
        if (file_put_contents($store_file, json_encode($store_info, JSON_PRETTY_PRINT)) !== false) {
            set_flash('success', 'Store information saved.');
            header('Location: settings.php');
            exit;
        }
        $error = 'Could not save store information.';
    }
}

// Fetch latest admin account info
$stmt = mysqli_prepare($conn, "SELECT full_name, email FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);
$admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$title = "Settings";
include "includes/header.php";
?>
<?php if ($error !== ''): ?>
  <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<form class="card" method="post" action="settings.php">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <h3>Admin profile</h3>
  <label>Name
    <input name="admin_name" value="<?= e($admin['full_name']) ?>" required>
  </label>
  <label>Email
    <input type="email" name="admin_email" value="<?= e($admin['email']) ?>" required>
  </label>
  <button type="submit" class="btn" name="save_profile">Save Changes</button>
</form>

<form class="card" method="post" action="settings.php">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <h3>Change password</h3>
  <label>Current password
    <input type="password" name="current_password" required>
  </label>
  <label>New password
    <input type="password" name="new_password" minlength="8" required>
  </label>
  <label>Confirm password
    <input type="password" name="confirm_password" minlength="8" required>
  </label>
  <button type="submit" class="btn" name="change_password">Change password</button>
</form>

<form class="card" method="post" action="settings.php">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <h3>Store information</h3>
  <label>Store name
    <input name="store_name" value="<?= e($store_info['store_name']) ?>" required>
  </label>
  <label>Email
    <input type="email" name="store_email" value="<?= e($store_info['store_email']) ?>" required>
  </label>
  <label>Phone
    <input name="store_phone" value="<?= e($store_info['store_phone']) ?>" required>
  </label>
  <label>Address
    <input name="store_address" value="<?= e($store_info['store_address']) ?>" required>
  </label>
  <button type="submit" class="btn" name="save_store">Save Changes</button>
</form>
<?php include "includes/footer.php"; ?>
