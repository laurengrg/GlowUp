<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . (is_admin() ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$error = '';
$full_name = '';
$email = '';
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if (!verify_csrf()) {
        $error = 'Invalid form request. Please try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($full_name === '' || $email === '' || $phone === '' || $address === '' || $password === '') {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            // Check if the email already exists
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($check, "s", $email);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);

            if (mysqli_stmt_num_rows($check) > 0) {
                $error = 'An account with this email already exists.';
                mysqli_stmt_close($check);
            } else {
                mysqli_stmt_close($check);

                // Always hash password and force role to 'customer'
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $role = 'customer';

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO users (full_name, email, phone, address, password, role) VALUES (?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "ssssss", $full_name, $email, $phone, $address, $hashed_password, $role);

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    set_flash('success', 'Registration successful! Please log in with your email and password.');
                    header('Location: login.php');
                    exit;
                } else {
                    mysqli_stmt_close($stmt);
                    $error = 'Could not create account. Please try again.';
                }
            }
        }
    }
}

$title = "Register";
$crumb = false;
include "includes/header.php";
?>
<form class="card auth" method="post" action="register.php">
  <h1>Create your account</h1>
  <?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
  <?php endif; ?>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label>Full name
    <input name="full_name" value="<?= e($full_name) ?>" required>
  </label>
  <label>Email
    <input type="email" name="email" value="<?= e($email) ?>" required>
  </label>
  <label>Phone number
    <input type="tel" name="phone" value="<?= e($phone) ?>" required>
  </label>
  <label>Address
    <textarea name="address" required><?= e($address) ?></textarea>
  </label>
  <label>Password
    <input type="password" name="password" minlength="8" required>
  </label>
  <label>Confirm password
    <input type="password" name="confirm_password" minlength="8" required>
  </label>
  <button type="submit" class="btn" name="register">Register</button>
  <p>Already registered? <a href="login.php">Login</a></p>
</form>
<?php include "includes/footer.php"; ?>
